<?php
/**
 * Programmes: pages that show a YouTube playlist.
 *
 * A page becomes a programme when it has a playlist ID. Its description
 * is the page excerpt. Flagship programmes lead the homepage, the
 * Programmes page and the Channel archive tabs.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_PLAYLIST_META = '_bdtv_playlist_id';

/**
 * Programme meta fields: key => [label, type, help].
 *
 * @return array<string,array>
 */
function bdtv_programme_fields() {
	return array(
		BDTV_PLAYLIST_META => array( __( 'YouTube playlist ID or URL', 'bdtv' ), 'text', __( 'Use with the Programme template.', 'bdtv' ) ),
		'_bdtv_featured'   => array( __( 'Flagship programme', 'bdtv' ), 'checkbox', __( 'Shown first on the homepage, Programmes and Channel.', 'bdtv' ) ),
		'_bdtv_badge'      => array( __( 'Badge', 'bdtv' ), 'text', __( 'Short label on the cover, e.g. Flagship Live.', 'bdtv' ) ),
		'_bdtv_airtime'    => array( __( 'Airtime', 'bdtv' ), 'text', __( 'Leave empty to work it out from the schedule.', 'bdtv' ) ),
		'_bdtv_desk'       => array( __( 'Show desk', 'bdtv' ), 'textarea', __( 'Where and how the show is produced.', 'bdtv' ) ),
		'_bdtv_hosts'      => array( __( 'Hosts', 'bdtv' ), 'textarea', __( 'One per line: Name | Role', 'bdtv' ) ),
	);
}

add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );

		foreach ( bdtv_programme_fields() as $key => list( , $type ) ) {
			register_post_meta(
				'page',
				$key,
				array(
					'type'              => 'checkbox' === $type ? 'boolean' : 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => BDTV_PLAYLIST_META === $key ? 'bdtv_sanitize_playlist_id' : ( 'textarea' === $type ? 'sanitize_textarea_field' : ( 'checkbox' === $type ? 'rest_sanitize_boolean' : 'sanitize_text_field' ) ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_pages' );
					},
				)
			);
		}
	}
);

/**
 * Accept a playlist ID or any YouTube URL containing list=.
 *
 * @param string $value Raw input.
 * @return string
 */
function bdtv_sanitize_playlist_id( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/[?&]list=([\w-]+)/', $value, $m ) ) {
		$value = $m[1];
	}
	return preg_match( '/^[\w-]{10,64}$/', $value ) ? $value : '';
}

add_action(
	'add_meta_boxes_page',
	function () {
		add_meta_box( 'bdtv-playlist', __( 'Programme', 'bdtv' ), 'bdtv_programme_meta_box', 'page', 'side' );
	}
);

/**
 * Meta box markup.
 *
 * @param WP_Post $post Page.
 */
function bdtv_programme_meta_box( $post ) {
	wp_nonce_field( 'bdtv_programme', 'bdtv_programme_nonce' );
	foreach ( bdtv_programme_fields() as $key => list( $label, $type, $help ) ) {
		$id    = 'bdtv' . $key;
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p>';
		if ( 'checkbox' === $type ) {
			printf( '<label><input type="checkbox" name="%s" value="1" %s> %s</label>', esc_attr( $id ), checked( (bool) $value, true, false ), esc_html( $label ) );
		} else {
			printf( '<label for="%s"><strong>%s</strong></label><br>', esc_attr( $id ), esc_html( $label ) );
			if ( 'textarea' === $type ) {
				printf( '<textarea class="widefat" rows="3" id="%1$s" name="%1$s">%2$s</textarea>', esc_attr( $id ), esc_textarea( $value ) );
			} else {
				printf( '<input class="widefat" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $id ), esc_attr( $value ) );
			}
		}
		printf( '<br><span class="description">%s</span></p>', esc_html( $help ) );
	}
	printf( '<p class="description">%s</p>', esc_html__( 'The description comes from the page excerpt.', 'bdtv' ) );
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['bdtv_programme_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bdtv_programme_nonce'] ), 'bdtv_programme' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		foreach ( bdtv_programme_fields() as $key => list( , $type ) ) {
			$raw = wp_unslash( $_POST[ 'bdtv' . $key ] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( BDTV_PLAYLIST_META === $key ) {
				$value = bdtv_sanitize_playlist_id( $raw );
			} elseif ( 'checkbox' === $type ) {
				$value = '' !== $raw ? '1' : '';
			} elseif ( 'textarea' === $type ) {
				$value = sanitize_textarea_field( $raw );
			} else {
				$value = sanitize_text_field( $raw );
			}
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}
);

/**
 * Published programme pages: flagships first, then menu order and title.
 *
 * @param bool $featured_only Only flagship programmes.
 * @return WP_Post[]
 */
function bdtv_get_programmes( $featured_only = false ) {
	$meta_query = array(
		array(
			'key'     => BDTV_PLAYLIST_META,
			'compare' => '!=',
			'value'   => '',
		),
	);
	if ( $featured_only ) {
		$meta_query[] = array(
			'key'   => '_bdtv_featured',
			'value' => '1',
		);
	}

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	usort(
		$pages,
		function ( $a, $b ) {
			return (int) (bool) get_post_meta( $b->ID, '_bdtv_featured', true ) - (int) (bool) get_post_meta( $a->ID, '_bdtv_featured', true );
		}
	);
	return $pages;
}

/**
 * A programme's videos.
 *
 * @param WP_Post $page Programme page.
 * @param int     $max  1–24.
 * @return array[]|WP_Error
 */
function bdtv_programme_videos( $page, $max = 12 ) {
	return bdtv_get_playlist_videos( (string) get_post_meta( $page->ID, BDTV_PLAYLIST_META, true ), $max );
}

/**
 * Cover image for a programme: featured image, else its newest video.
 *
 * @param WP_Post $page  Programme page.
 * @param bool    $large Large size for heroes.
 * @return string URL or ''.
 */
function bdtv_programme_cover( $page, $large = false ) {
	if ( has_post_thumbnail( $page ) ) {
		return (string) get_the_post_thumbnail_url( $page, $large ? 'large' : 'medium_large' );
	}
	$videos = bdtv_programme_videos( $page, 1 );
	if ( is_wp_error( $videos ) || ! $videos ) {
		return '';
	}
	return $large ? $videos[0]['thumb_large'] : $videos[0]['thumb'];
}

/**
 * Hosts as [ name, role ] pairs.
 *
 * @param WP_Post $page Programme page.
 * @return array[]
 */
function bdtv_programme_hosts( $page ) {
	$hosts = array();
	foreach ( preg_split( '/\R/', (string) get_post_meta( $page->ID, '_bdtv_hosts', true ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' !== $parts[0] ) {
			$hosts[] = array( $parts[0], $parts[1] ?? '' );
		}
	}
	return $hosts;
}

/**
 * Initials for an avatar, e.g. "Elizabeth Musa" → EM.
 *
 * @param string $name Name.
 * @return string
 */
function bdtv_initials( $name ) {
	$words = preg_split( '/\s+/', trim( $name ) );
	$first = mb_substr( $words[0] ?? '', 0, 1 );
	$last  = count( $words ) > 1 ? mb_substr( end( $words ), 0, 1 ) : '';
	return mb_strtoupper( $first . $last );
}

/*
 * Watch pages: /programmes/{show}/watch/ plays the show's playlist, with
 * the episodes as a queue beside the player. ?v=ID opens one episode.
 */

add_action(
	'init',
	function () {
		add_rewrite_endpoint( 'watch', EP_PAGES );
	}
);

// Refresh rewrite rules once per theme version, so the endpoint works
// without visiting Settings → Permalinks.
add_action(
	'init',
	function () {
		if ( get_option( 'bdtv_rewrite_version' ) !== BDTV_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'bdtv_rewrite_version', BDTV_VERSION );
		}
	},
	99
);

/**
 * Whether this request is a programme's watch page.
 *
 * @return bool
 */
function bdtv_is_watch() {
	global $wp_query;
	return isset( $wp_query->query_vars['watch'] ) && is_page() && '' !== (string) get_post_meta( get_queried_object_id(), BDTV_PLAYLIST_META, true );
}

/**
 * A programme's watch page, optionally opening one episode.
 *
 * @param WP_Post|int $page     Programme page.
 * @param string      $video_id Episode video ID.
 * @return string
 */
function bdtv_programme_watch_url( $page, $video_id = '' ) {
	$url = trailingslashit( get_permalink( $page ) ) . 'watch/';
	return $video_id ? add_query_arg( 'v', $video_id, $url ) : $url;
}

add_filter(
	'template_include',
	function ( $template ) {
		return bdtv_is_watch() ? ( locate_template( 'programme-watch.php' ) ?: $template ) : $template;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( bdtv_is_watch() ) {
			$classes[] = 'is-watch';
		}
		return $classes;
	}
);

add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( bdtv_is_watch() ) {
			/* translators: %s: programme title. */
			$parts['title'] = sprintf( __( 'Watch %s', 'bdtv' ), $parts['title'] );
		}
		return $parts;
	}
);

// /watch/ only exists for programmes; send other pages back to their URL.
add_action(
	'template_redirect',
	function () {
		global $wp_query;
		if ( isset( $wp_query->query_vars['watch'] ) && is_page() && ! bdtv_is_watch() ) {
			wp_safe_redirect( get_permalink( get_queried_object_id() ), 301 );
			exit;
		}
	}
);
