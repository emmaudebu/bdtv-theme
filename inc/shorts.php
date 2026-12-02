<?php
/**
 * YouTube Shorts: a row on the homepage, a /shorts page and a full-screen
 * vertical viewer (main.js), switched on and off in Settings → BDTV.
 *
 * YouTube keeps a channel's Shorts in a playlist of their own: the uploads
 * playlist ID with UUSH in place of UU. Up to 200 are fetched with their
 * view counts and cached for an hour. Shorts stay out of Latest and the
 * homepage player, even with the row switched off.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_SHORTS_MAX = 200;

/**
 * Where the homepage row can sit.
 *
 * @return array<string,string>
 */
function bdtv_shorts_positions() {
	return array(
		'latest'     => __( 'After Latest', 'bdtv' ),
		'programmes' => __( 'After the programmes', 'bdtv' ),
		'footer'     => __( 'Above the footer', 'bdtv' ),
	);
}

/**
 * Homepage row order.
 *
 * @return array<string,string>
 */
function bdtv_shorts_orders() {
	return array(
		'popular' => __( 'Most viewed', 'bdtv' ),
		'newest'  => __( 'Newest', 'bdtv' ),
	);
}

/**
 * Shorts settings.
 *
 * @return array{enabled:bool,count:int,position:string,order:string}
 */
function bdtv_shorts_settings() {
	$settings = wp_parse_args(
		(array) get_option( 'bdtv_shorts', array() ),
		array(
			'enabled'  => true,
			'count'    => 12,
			'position' => 'latest',
			'order'    => 'popular',
		)
	);
	return array(
		'enabled'  => (bool) $settings['enabled'],
		'count'    => min( 24, max( 4, (int) $settings['count'] ) ),
		'position' => isset( bdtv_shorts_positions()[ $settings['position'] ] ) ? $settings['position'] : 'latest',
		'order'    => isset( bdtv_shorts_orders()[ $settings['order'] ] ) ? $settings['order'] : 'popular',
	);
}

/**
 * Whether Shorts are shown on the site.
 *
 * @return bool
 */
function bdtv_shorts_enabled() {
	return bdtv_shorts_settings()['enabled'];
}

/**
 * The Shorts page.
 *
 * @param string $video_id Open this Short in the viewer.
 * @return string
 */
function bdtv_shorts_url( $video_id = '' ) {
	$url = home_url( '/shorts/' );
	return $video_id ? add_query_arg( 'v', $video_id, $url ) : $url;
}

/**
 * The channel's Shorts playlist ID (UC… becomes UUSH…).
 *
 * @return string
 */
function bdtv_shorts_playlist_id() {
	return 'UUSH' . substr( bdtv_option( 'channel_id' ), 2 );
}

/**
 * The channel's Shorts, newest first, with view counts.
 *
 * @param bool $refresh Fetch even if cached.
 * @return array[]
 */
function bdtv_get_shorts( $refresh = false ) {
	$playlist_id = bdtv_shorts_playlist_id();
	$shorts      = bdtv_youtube_cached(
		"shorts:$playlist_id",
		HOUR_IN_SECONDS,
		function () use ( $playlist_id ) {
			$shorts = array();
			$page   = '';
			do {
				$body = bdtv_youtube_request(
					'playlistItems',
					array_filter(
						array(
							'part'       => 'contentDetails',
							'playlistId' => $playlist_id,
							'maxResults' => 50,
							'pageToken'  => $page,
						)
					)
				);
				if ( is_wp_error( $body ) ) {
					// A channel that has never posted a Short has no Shorts playlist.
					return ( ! $shorts && false !== stripos( $body->get_error_message(), 'cannot be found' ) ) ? array() : $body;
				}
				$ids    = wp_list_pluck( wp_list_pluck( (array) ( $body['items'] ?? array() ), 'contentDetails' ), 'videoId' );
				$videos = bdtv_youtube_videos( $ids, 'snippet,contentDetails,statistics' );
				if ( is_wp_error( $videos ) ) {
					return $videos;
				}
				foreach ( $videos as $video ) {
					// Descriptions are not shown, and 200 of them would bloat the cache.
					unset( $video['description'] );
					$shorts[] = $video;
				}
				$page = (string) ( $body['nextPageToken'] ?? '' );
			} while ( '' !== $page && count( $shorts ) < BDTV_SHORTS_MAX );
			return $shorts;
		},
		$refresh
	);
	return is_array( $shorts ) ? $shorts : array();
}

/**
 * IDs of the channel's Shorts, as keys.
 *
 * @return array<string,int>
 */
function bdtv_short_ids() {
	return array_flip( wp_list_pluck( bdtv_get_shorts(), 'id' ) );
}

/**
 * The Shorts for the homepage row, in the order chosen in Settings.
 *
 * @return array[]
 */
function bdtv_home_shorts() {
	$settings = bdtv_shorts_settings();
	$shorts   = bdtv_get_shorts();
	if ( 'popular' === $settings['order'] ) {
		usort(
			$shorts,
			function ( $a, $b ) {
				return $b['views'] <=> $a['views'];
			}
		);
	}
	return array_slice( $shorts, 0, $settings['count'] );
}

/**
 * Print the homepage Shorts row if it belongs at this position.
 *
 * @param string $position latest, programmes or footer.
 */
function bdtv_shorts_row( $position ) {
	$settings = bdtv_shorts_settings();
	if ( ! $settings['enabled'] || $position !== $settings['position'] ) {
		return;
	}
	get_template_part( 'template-parts/shorts-row', null, array( 'shorts' => bdtv_home_shorts() ) );
}

/**
 * "12K views".
 *
 * @param int $views View count.
 * @return string
 */
function bdtv_shorts_views( $views ) {
	/* translators: %s: view count, e.g. 12K. */
	return sprintf( _n( '%s view', '%s views', (int) $views, 'bdtv' ), bdtv_compact_number( (int) $views ) );
}

// Refresh in the background before the hour runs out, so visitors never
// wait on the four or so API calls behind the list.
add_action(
	'bdtv_warm_youtube',
	function () {
		if ( '' === bdtv_option( 'api_key' ) || get_transient( 'bdtv_shorts_warm' ) ) {
			return;
		}
		bdtv_get_shorts( true );
		set_transient( 'bdtv_shorts_warm', 1, 45 * MINUTE_IN_SECONDS );
	},
	20
);

/* The /shorts page: a route of its own, so no page has to be created */

add_action(
	'init',
	function () {
		add_rewrite_rule( '^shorts/?$', 'index.php?bdtv_shorts=1', 'top' );
	}
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'bdtv_shorts';
		return $vars;
	}
);

/**
 * Whether this request is the Shorts page.
 *
 * @return bool
 */
function bdtv_is_shorts_page() {
	return (bool) get_query_var( 'bdtv_shorts' );
}

// The route has no posts of its own: not the blog, and no 404.
add_action(
	'parse_query',
	function ( $query ) {
		if ( $query->is_main_query() && $query->get( 'bdtv_shorts' ) ) {
			$query->is_home = false;
			$query->set( 'posts_per_page', 1 );
			$query->set( 'no_found_rows', true );
		}
	}
);
add_filter(
	'pre_handle_404',
	function ( $handled, $query ) {
		return ( $query->get( 'bdtv_shorts' ) && bdtv_shorts_enabled() ) ? true : $handled;
	},
	10,
	2
);
add_action(
	'template_redirect',
	function () {
		if ( bdtv_is_shorts_page() && ! bdtv_shorts_enabled() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}
);
add_filter(
	'template_include',
	function ( $template ) {
		return ( bdtv_is_shorts_page() && bdtv_shorts_enabled() ) ? ( locate_template( 'shorts.php' ) ?: $template ) : $template;
	}
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( bdtv_is_shorts_page() && bdtv_shorts_enabled() ) {
			$parts['title'] = __( 'Shorts', 'bdtv' );
		}
		return $parts;
	}
);
add_filter(
	'body_class',
	function ( $classes ) {
		if ( bdtv_is_shorts_page() ) {
			$classes = array_diff( $classes, array( 'blog' ) );
			$classes[] = 'is-shorts';
		}
		return $classes;
	}
);

// Navigation: Shorts after Channel in the primary menu, unless the menu
// already links to it. The default links (no menu assigned) get it in
// bdtv_nav_items().
add_filter(
	'wp_nav_menu_items',
	function ( $items, $args ) {
		if ( 'primary' !== $args->theme_location || ! bdtv_shorts_enabled() || false !== strpos( $items, '/shorts' ) ) {
			return $items;
		}
		$link    = sprintf(
			'<li class="menu-item"><a class="%s" href="%s"%s>%s</a></li>',
			esc_attr( $args->link_class ?? '' ),
			esc_url( bdtv_shorts_url() ),
			bdtv_is_shorts_page() ? ' aria-current="page"' : '',
			esc_html__( 'Shorts', 'bdtv' )
		);
		$channel = bdtv_page_url( 'channel' );
		$at      = $channel ? strpos( $items, 'href="' . esc_url( $channel ) . '"' ) : false;
		$end     = false === $at ? false : strpos( $items, '</li>', $at );
		return false === $end ? $items . $link : substr_replace( $items, $link, $end + 5, 0 );
	},
	9,
	2
);

// Pages that show Shorts get the viewer (main.js clones it).
add_action(
	'wp_footer',
	function () {
		if ( ! empty( $GLOBALS['bdtv_shorts_cards'] ) ) {
			get_template_part( 'template-parts/shorts-viewer' );
		}
	}
);
