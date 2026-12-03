<?php
/**
 * YouTube Data API client.
 *
 * Every request costs 1 quota unit. A playlist is one playlistItems call
 * plus one videos call for durations and descriptions, cached together.
 * The old plugin used search.list (100 units) uncached on every view.
 *
 * Video shape: { id, title, published, thumb, thumb_large, description,
 * duration (seconds), live (live|upcoming|none), channel, views }. Views
 * are only fetched for Shorts (inc/shorts.php); elsewhere they are 0.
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
 * Cache wrapper for YouTube responses.
 *
 * @param string   $key      Cache key.
 * @param int      $ttl      Seconds.
 * @param callable $callback Returns a value or WP_Error.
 * @return mixed|WP_Error
 */
function bdtv_youtube_cached( $key, $ttl, $callback, $refresh = false ) {
	return bdtv_cached( BDTV_YT_CACHE_PREFIX, $key, $ttl, $callback, array( 'bdtv_no_key' ), $refresh );
}

// Refresh playlists every 15 minutes in the background, before their
// 30-minute cache expires, so visitors never wait on the API.
add_filter(
	'cron_schedules',
	function ( $schedules ) {
		$schedules['bdtv_quarter_hour'] = array(
			'interval' => 15 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 15 minutes', 'bdtv' ),
		);
		return $schedules;
	}
);
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'bdtv_warm_youtube' ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'bdtv_quarter_hour', 'bdtv_warm_youtube' );
		}
	}
);
add_action(
	'bdtv_warm_youtube',
	function () {
		if ( '' === bdtv_option( 'api_key' ) ) {
			return;
		}
		bdtv_get_playlist( bdtv_uploads_playlist_id(), 30 * MINUTE_IN_SECONDS, true );
		foreach ( bdtv_get_programmes() as $programme ) {
			bdtv_get_playlist( (string) get_post_meta( $programme->ID, BDTV_PLAYLIST_META, true ), 30 * MINUTE_IN_SECONDS, true );
		}
	}
);
add_action(
	'switch_theme',
	function () {
		wp_clear_scheduled_hook( 'bdtv_warm_youtube' );
	}
);

/**
 * Remove every cached YouTube response.
 */
function bdtv_youtube_flush() {
	bdtv_cache_flush( BDTV_YT_CACHE_PREFIX );
}

/**
 * ISO 8601 duration (PT1H2M3S) to seconds.
 *
 * @param string $iso Duration.
 * @return int
 */
function bdtv_parse_duration( $iso ) {
	if ( ! preg_match( '/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', (string) $iso, $m ) ) {
		return 0;
	}
	return ( (int) ( $m[1] ?? 0 ) ) * 86400 + ( (int) ( $m[2] ?? 0 ) ) * 3600 + ( (int) ( $m[3] ?? 0 ) ) * 60 + (int) ( $m[4] ?? 0 );
}

/**
 * Build a video array from a videos.list item.
 *
 * @param array $item API item with snippet and contentDetails.
 * @return array
 */
function bdtv_youtube_video_from_item( $item ) {
	$snippet = $item['snippet'] ?? array();
	$thumbs  = $snippet['thumbnails'] ?? array();
	$large   = $thumbs['maxres'] ?? $thumbs['standard'] ?? $thumbs['high'] ?? $thumbs['medium'] ?? $thumbs['default'] ?? array( 'url' => '' );
	$small   = $thumbs['high'] ?? $thumbs['medium'] ?? $thumbs['default'] ?? $large;

	return array(
		'id'          => $item['id'],
		'title'       => (string) ( $snippet['title'] ?? '' ),
		'published'   => (string) ( $snippet['publishedAt'] ?? '' ),
		'thumb'       => $small['url'],
		'thumb_large' => $large['url'],
		'description' => (string) ( $snippet['description'] ?? '' ),
		'duration'    => bdtv_parse_duration( $item['contentDetails']['duration'] ?? '' ),
		'live'        => (string) ( $snippet['liveBroadcastContent'] ?? 'none' ),
		'channel'     => (string) ( $snippet['channelId'] ?? '' ),
		'views'       => (int) ( $item['statistics']['viewCount'] ?? 0 ),
	);
}

/**
 * Fetch full details for up to 50 video IDs, in the given order.
 *
 * @param string[] $ids  Video IDs.
 * @param string   $part Parts to fetch; add statistics for view counts.
 * @return array[]|WP_Error
 */
function bdtv_youtube_videos( $ids, $part = 'snippet,contentDetails' ) {
	if ( ! $ids ) {
		return array();
	}
	$body = bdtv_youtube_request(
		'videos',
		array(
			'part' => $part,
			'id'   => implode( ',', array_slice( $ids, 0, 50 ) ),
		)
	);
	if ( is_wp_error( $body ) ) {
		return $body;
	}

	$by_id = array();
	foreach ( (array) ( $body['items'] ?? array() ) as $item ) {
		$by_id[ $item['id'] ] = bdtv_youtube_video_from_item( $item );
	}
	// Private and deleted videos are missing from the response.
	return array_values( array_filter( array_map( function ( $id ) use ( $by_id ) {
		return $by_id[ $id ] ?? null;
	}, $ids ) ) );
}

/**
 * A playlist's newest 50 videos and its total size.
 *
 * @param string $playlist_id Playlist ID.
 * @param int    $ttl         Cache lifetime in seconds.
 * @param bool   $refresh     Fetch even if cached.
 * @return array{total:int,videos:array[]}|WP_Error
 */
function bdtv_get_playlist( $playlist_id, $ttl = 30 * MINUTE_IN_SECONDS, $refresh = false ) {
	return bdtv_youtube_cached(
		"playlist:$playlist_id",
		$ttl,
		function () use ( $playlist_id ) {
			$body = bdtv_youtube_request(
				'playlistItems',
				array(
					'part'       => 'contentDetails',
					'playlistId' => $playlist_id,
					'maxResults' => 50,
				)
			);
			if ( is_wp_error( $body ) ) {
				return $body;
			}

			$ids    = wp_list_pluck( wp_list_pluck( (array) ( $body['items'] ?? array() ), 'contentDetails' ), 'videoId' );
			$videos = bdtv_youtube_videos( $ids );
			if ( is_wp_error( $videos ) ) {
				return $videos;
			}
			return array(
				'total'  => (int) ( $body['pageInfo']['totalResults'] ?? count( $videos ) ),
				'videos' => $videos,
			);
		},
		$refresh
	);
}

/**
 * Videos in a playlist, newest first, without scheduled streams.
 *
 * @param string $playlist_id Playlist ID.
 * @param int    $max         1–50.
 * @param int    $ttl         Cache lifetime in seconds.
 * @return array[]|WP_Error
 */
function bdtv_get_playlist_videos( $playlist_id, $max = 12, $ttl = 30 * MINUTE_IN_SECONDS ) {
	$playlist = bdtv_get_playlist( $playlist_id, $ttl );
	if ( is_wp_error( $playlist ) ) {
		return $playlist;
	}
	$videos = array_filter(
		$playlist['videos'],
		function ( $video ) {
			return 'upcoming' !== $video['live'];
		}
	);
	return array_slice( array_values( $videos ), 0, max( 1, (int) $max ) );
}

/**
 * The channel's uploads playlist ID (UC… becomes UU…).
 *
 * @return string
 */
function bdtv_uploads_playlist_id() {
	return 'UU' . substr( bdtv_option( 'channel_id' ), 2 );
}

/**
 * Latest uploads on the channel: a running live stream first, then the
 * newest uploads, without Shorts (they have a row of their own).
 *
 * @param int $max 1–24.
 * @return array[]|WP_Error
 */
function bdtv_get_latest_videos( $max = 12 ) {
	$videos = bdtv_get_playlist_videos( bdtv_uploads_playlist_id(), 50, 15 * MINUTE_IN_SECONDS );
	if ( is_wp_error( $videos ) ) {
		return $videos;
	}
	$shorts = bdtv_short_ids();
	$live   = bdtv_get_live_video();
	$videos = array_filter(
		$videos,
		function ( $video ) use ( $shorts, $live ) {
			return ! isset( $shorts[ $video['id'] ] ) && ! ( $live && $live['id'] === $video['id'] );
		}
	);
	// The stream leads every list, with its current details (the cached
	// uploads may still have it as upcoming, or lower down).
	if ( $live ) {
		array_unshift( $videos, $live );
	}
	return array_slice( array_values( $videos ), 0, max( 1, (int) $max ) );
}

/**
 * Total number of uploads on the channel.
 *
 * @return int
 */
function bdtv_get_upload_count() {
	$playlist = bdtv_get_playlist( bdtv_uploads_playlist_id(), 15 * MINUTE_IN_SECONDS );
	return is_wp_error( $playlist ) ? 0 : $playlist['total'];
}

/**
 * IDs of the ten newest uploads, checked every five minutes (1 unit), so a
 * stream that has just started is found before the uploads list refreshes.
 *
 * @return string[]
 */
function bdtv_newest_upload_ids() {
	$playlist_id = bdtv_uploads_playlist_id();
	$ids         = bdtv_youtube_cached(
		"newest:$playlist_id",
		5 * MINUTE_IN_SECONDS,
		function () use ( $playlist_id ) {
			$body = bdtv_youtube_request(
				'playlistItems',
				array(
					'part'       => 'contentDetails',
					'playlistId' => $playlist_id,
					'maxResults' => 10,
				)
			);
			return is_wp_error( $body ) ? $body : wp_list_pluck( wp_list_pluck( (array) ( $body['items'] ?? array() ), 'contentDetails' ), 'videoId' );
		}
	);
	return is_array( $ids ) ? $ids : array();
}

/**
 * The broadcast that is live right now, if any.
 *
 * Checks the 50 newest uploads every two minutes in one call (1 unit, the
 * same as for five): clips published during a show push the stream down
 * the list, so the top few are not enough.
 *
 * @return array|null Video or null.
 */
function bdtv_get_live_video() {
	$playlist = bdtv_get_playlist( bdtv_uploads_playlist_id(), 15 * MINUTE_IN_SECONDS );
	$cached   = is_wp_error( $playlist ) ? array() : wp_list_pluck( $playlist['videos'], 'id' );
	$ids      = array_slice( array_values( array_unique( array_merge( bdtv_newest_upload_ids(), $cached ) ) ), 0, 50 );
	if ( ! $ids ) {
		return null;
	}

	$live = bdtv_youtube_cached(
		'live:' . implode( ',', $ids ),
		2 * MINUTE_IN_SECONDS,
		function () use ( $ids ) {
			$videos = bdtv_youtube_videos( $ids );
			if ( is_wp_error( $videos ) ) {
				return $videos;
			}
			foreach ( $videos as $video ) {
				if ( 'live' === $video['live'] ) {
					return $video;
				}
			}
			return array();
		}
	);
	return ( is_array( $live ) && $live ) ? $live : null;
}

/**
 * One video by ID, from the uploads cache when possible.
 *
 * @param string $video_id Video ID.
 * @return array|null
 */
function bdtv_get_video( $video_id ) {
	if ( ! preg_match( '/^[\w-]{11}$/', (string) $video_id ) ) {
		return null;
	}
	$latest = bdtv_get_latest_videos( 24 );
	if ( ! is_wp_error( $latest ) ) {
		foreach ( $latest as $video ) {
			if ( $video['id'] === $video_id ) {
				return $video;
			}
		}
	}

	$video = bdtv_youtube_cached(
		"video:$video_id",
		DAY_IN_SECONDS,
		function () use ( $video_id ) {
			$videos = bdtv_youtube_videos( array( $video_id ) );
			return is_wp_error( $videos ) ? $videos : ( $videos[0] ?? array() );
		}
	);
	// Only play this channel's videos, so links cannot feature someone else's.
	if ( ! is_array( $video ) || ! $video || bdtv_option( 'channel_id' ) !== $video['channel'] ) {
		return null;
	}
	return $video;
}

/**
 * Channel statistics, refreshed twice a day.
 *
 * @return array{subscribers:int|null,views:int,videos:int,since:string}|null
 */
function bdtv_get_channel_stats() {
	$stats = bdtv_youtube_cached(
		'channel-stats:' . bdtv_option( 'channel_id' ),
		12 * HOUR_IN_SECONDS,
		function () {
			$body = bdtv_youtube_request(
				'channels',
				array(
					'part' => 'statistics,snippet',
					'id'   => bdtv_option( 'channel_id' ),
				)
			);
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			$item = $body['items'][0] ?? null;
			if ( ! $item ) {
				return new WP_Error( 'bdtv_no_channel', 'Channel not found' );
			}
			$s = $item['statistics'];
			return array(
				// Channels can hide their subscriber count.
				'subscribers' => empty( $s['hiddenSubscriberCount'] ) ? (int) $s['subscriberCount'] : null,
				'views'       => (int) $s['viewCount'],
				'videos'      => (int) $s['videoCount'],
				'since'       => substr( (string) ( $item['snippet']['publishedAt'] ?? '' ), 0, 4 ),
			);
		}
	);
	return is_array( $stats ) ? $stats : null;
}
