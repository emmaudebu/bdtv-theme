<?php
/**
 * YouTube Data API client with transient caching.
 *
 * Every call here costs 1 quota unit. The old plugin used search.list
 * (100 units) uncached on every page view; this reads the channel's
 * uploads playlist instead and checks those videos for a live broadcast.
 * If the API fails, the last good response is served.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_YT_CACHE_PREFIX = 'bdtv_yt_';

/**
 * GET a YouTube Data API endpoint.
 *
 * @param string $endpoint e.g. playlistItems.
 * @param array  $args     Query args (the key is added).
 * @return array|WP_Error Decoded body.
 */
function bdtv_youtube_request( $endpoint, $args ) {
	$key = bdtv_option( 'api_key' );
	if ( '' === $key ) {
		return new WP_Error( 'bdtv_no_key', __( 'Add a YouTube API key in Settings → BDTV.', 'bdtv' ) );
	}

	$url      = add_query_arg( array_map( 'rawurlencode', $args + array( 'key' => $key ) ), 'https://www.googleapis.com/youtube/v3/' . $endpoint );
	$response = wp_remote_get( $url, array( 'timeout' => 8 ) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	$code = wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code || ! is_array( $body ) ) {
		$message = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
		return new WP_Error( 'bdtv_youtube_http', $message );
	}
	return $body;
}

/**
 * Cache a callback's result; fall back to the last good value on error.
 *
 * @param string   $key      Cache key.
 * @param int      $ttl      Seconds.
 * @param callable $callback Returns a value or WP_Error.
 * @return mixed|WP_Error
 */
function bdtv_youtube_cached( $key, $ttl, $callback ) {
	$key    = BDTV_YT_CACHE_PREFIX . md5( $key );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}

	$value = $callback();
	if ( is_wp_error( $value ) && 'bdtv_no_key' === $value->get_error_code() ) {
		return $value;
	}
	if ( is_wp_error( $value ) ) {
		$stale = get_option( $key . '_stale' );
		// Retry after a minute rather than hammering a failing API.
		set_transient( $key, false === $stale ? $value : $stale, MINUTE_IN_SECONDS );
		return false === $stale ? $value : $stale;
	}

	set_transient( $key, $value, $ttl );
	update_option( $key . '_stale', $value, false );
	return $value;
}

/**
 * Remove every cached YouTube response.
 */
function bdtv_youtube_flush() {
	global $wpdb;
	$like = $wpdb->esc_like( '_transient_' . BDTV_YT_CACHE_PREFIX ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $wpdb->esc_like( '_transient_timeout_' . BDTV_YT_CACHE_PREFIX ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Videos in a playlist, newest first as YouTube orders them.
 *
 * @param string $playlist_id Playlist ID.
 * @param int    $max         1–50.
 * @return array[]|WP_Error List of { id, title, published, thumb }.
 */
function bdtv_get_playlist_videos( $playlist_id, $max = 12 ) {
	$max = max( 1, min( 50, (int) $max ) );

	return bdtv_youtube_cached(
		"playlist:$playlist_id:$max",
		15 * MINUTE_IN_SECONDS,
		function () use ( $playlist_id, $max ) {
			$body = bdtv_youtube_request(
				'playlistItems',
				array(
					'part'       => 'snippet,contentDetails',
					'playlistId' => $playlist_id,
					'maxResults' => $max,
				)
			);
			if ( is_wp_error( $body ) ) {
				return $body;
			}

			$videos = array();
			foreach ( (array) ( $body['items'] ?? array() ) as $item ) {
				$snippet = $item['snippet'] ?? array();
				// Private and deleted videos have no thumbnails.
				if ( empty( $snippet['thumbnails'] ) ) {
					continue;
				}
				$thumbs   = $snippet['thumbnails'];
				$videos[] = array(
					'id'        => $item['contentDetails']['videoId'],
					'title'     => $snippet['title'],
					'published' => $item['contentDetails']['videoPublishedAt'] ?? $snippet['publishedAt'],
					'thumb'     => ( $thumbs['high'] ?? $thumbs['medium'] ?? $thumbs['default'] )['url'],
				);
			}
			return $videos;
		}
	);
}

/**
 * Latest uploads on the channel.
 *
 * @param int $max 1–50.
 * @return array[]|WP_Error
 */
function bdtv_get_latest_videos( $max = 12 ) {
	// A channel's uploads playlist is its ID with UC swapped for UU.
	return bdtv_get_playlist_videos( 'UU' . substr( bdtv_option( 'channel_id' ), 2 ), $max );
}

/**
 * The broadcast that is live right now, if any.
 *
 * @return array|null { id, title, published, thumb } or null.
 */
function bdtv_get_live_video() {
	$recent = bdtv_get_latest_videos( 10 );
	if ( is_wp_error( $recent ) || ! $recent ) {
		return null;
	}

	$live_id = bdtv_youtube_cached(
		'live:' . implode( ',', wp_list_pluck( $recent, 'id' ) ),
		2 * MINUTE_IN_SECONDS,
		function () use ( $recent ) {
			$body = bdtv_youtube_request(
				'videos',
				array(
					'part' => 'snippet',
					'id'   => implode( ',', wp_list_pluck( $recent, 'id' ) ),
				)
			);
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			foreach ( (array) ( $body['items'] ?? array() ) as $item ) {
				if ( 'live' === ( $item['snippet']['liveBroadcastContent'] ?? '' ) ) {
					return $item['id'];
				}
			}
			return '';
		}
	);

	if ( ! is_string( $live_id ) || '' === $live_id ) {
		return null;
	}
	foreach ( $recent as $video ) {
		if ( $video['id'] === $live_id ) {
			return $video;
		}
	}
	return null;
}
