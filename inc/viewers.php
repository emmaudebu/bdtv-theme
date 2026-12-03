<?php
/**
 * Audience figures for the player's control bar: how many people are
 * watching a live stream right now, or a video's total views. They come
 * from YouTube (concurrentViewers and viewCount), cached for a minute and
 * fetched by main.js from /wp-json/bdtv/v1/audience/{id}; live streams
 * refresh every minute while the page is open. Settings → BDTV → Homepage
 * player layout → Show views switches them off (bdtv_show_viewers()).
 *
 * Only this channel's videos are looked up, so the endpoint cannot be used
 * to spend the API quota on other videos.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a video is one of the channel's the site already knows about:
 * the newest uploads, a programme playlist, or one opened on the Channel
 * page (cached by bdtv_get_video()).
 *
 * @param string $video_id Video ID.
 * @return bool
 */
function bdtv_audience_allowed( $video_id ) {
	if ( ! preg_match( '/^[\w-]{11}$/', $video_id ) ) {
		return false;
	}
	$playlists = array( bdtv_uploads_playlist_id() );
	foreach ( bdtv_get_programmes() as $programme ) {
		$playlists[] = (string) get_post_meta( $programme->ID, BDTV_PLAYLIST_META, true );
	}
	foreach ( array_filter( $playlists ) as $playlist_id ) {
		$playlist = bdtv_get_playlist( $playlist_id );
		if ( ! is_wp_error( $playlist ) && in_array( $video_id, wp_list_pluck( $playlist['videos'], 'id' ), true ) ) {
			return true;
		}
	}
	$opened = get_transient( BDTV_YT_CACHE_PREFIX . md5( "video:$video_id" ) );
	return is_array( $opened ) && ! empty( $opened['id'] );
}

/**
 * A video's audience.
 *
 * @param string $video_id Video ID.
 * @return array{live:bool,watching:int|null,views:int}|null
 */
function bdtv_video_audience( $video_id ) {
	$audience = bdtv_youtube_cached(
		"audience:$video_id",
		MINUTE_IN_SECONDS,
		function () use ( $video_id ) {
			$body = bdtv_youtube_request(
				'videos',
				array(
					'part' => 'snippet,statistics,liveStreamingDetails',
					'id'   => $video_id,
				)
			);
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			$item = $body['items'][0] ?? null;
			if ( ! $item ) {
				return new WP_Error( 'bdtv_no_video', 'Video not found' );
			}
			$live = 'live' === ( $item['snippet']['liveBroadcastContent'] ?? '' );
			return array(
				'live'     => $live,
				// YouTube hides the live count on some streams.
				'watching' => $live && isset( $item['liveStreamingDetails']['concurrentViewers'] ) ? (int) $item['liveStreamingDetails']['concurrentViewers'] : null,
				'views'    => (int) ( $item['statistics']['viewCount'] ?? 0 ),
			);
		}
	);
	return is_array( $audience ) && isset( $audience['views'] ) ? $audience : null;
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'bdtv/v1',
			'/audience/(?P<id>[\w-]{11})',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $request ) {
					$video_id = (string) $request['id'];
					if ( ! bdtv_show_viewers() || ! bdtv_audience_allowed( $video_id ) ) {
						return new WP_Error( 'bdtv_unknown_video', __( 'Unknown video.', 'bdtv' ), array( 'status' => 404 ) );
					}
					$audience = bdtv_video_audience( $video_id );
					if ( ! $audience ) {
						return new WP_Error( 'bdtv_no_audience', __( 'Audience figures are unavailable.', 'bdtv' ), array( 'status' => 503 ) );
					}
					$response = rest_ensure_response( $audience );
					$response->header( 'Cache-Control', 'public, max-age=60' );
					return $response;
				},
			)
		);
	}
);
