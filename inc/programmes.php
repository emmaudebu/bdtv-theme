<?php
/**
 * Programmes: pages that show a YouTube playlist.
 *
 * A page becomes a programme when it has a playlist ID. The
 * "Programme" template renders the playlist; the "Programmes"
 * template lists every programme.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_PLAYLIST_META = '_bdtv_playlist_id';

add_action(
	'init',
	function () {
		register_post_meta(
			'page',
			BDTV_PLAYLIST_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'bdtv_sanitize_playlist_id',
				'auth_callback'     => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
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
		add_meta_box( 'bdtv-playlist', __( 'Programme playlist', 'bdtv' ), 'bdtv_playlist_meta_box', 'page', 'side' );
	}
);

/**
 * Meta box markup.
 *
 * @param WP_Post $post Page.
 */
function bdtv_playlist_meta_box( $post ) {
	wp_nonce_field( 'bdtv_playlist', 'bdtv_playlist_nonce' );
	printf(
		'<p><label for="bdtv_playlist_id">%s</label></p><input class="widefat" id="bdtv_playlist_id" name="bdtv_playlist_id" value="%s" placeholder="PL…"><p class="description">%s</p>',
		esc_html__( 'YouTube playlist ID or URL', 'bdtv' ),
		esc_attr( get_post_meta( $post->ID, BDTV_PLAYLIST_META, true ) ),
		esc_html__( 'Use with the Programme template.', 'bdtv' )
	);
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['bdtv_playlist_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bdtv_playlist_nonce'] ), 'bdtv_playlist' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		$id = bdtv_sanitize_playlist_id( wp_unslash( $_POST['bdtv_playlist_id'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( $id ) {
			update_post_meta( $post_id, BDTV_PLAYLIST_META, $id );
		} else {
			delete_post_meta( $post_id, BDTV_PLAYLIST_META );
		}
	}
);

/**
 * Published programme pages, alphabetical.
 *
 * @return WP_Post[]
 */
function bdtv_get_programmes() {
	return get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => BDTV_PLAYLIST_META,
					'compare' => '!=',
					'value'   => '',
				),
			),
		)
	);
}

/**
 * Cover image for a programme: featured image, else its newest video.
 *
 * @param WP_Post $page Programme page.
 * @return string URL or ''.
 */
function bdtv_programme_cover( $page ) {
	if ( has_post_thumbnail( $page ) ) {
		return (string) get_the_post_thumbnail_url( $page, 'medium_large' );
	}
	$videos = bdtv_get_playlist_videos( get_post_meta( $page->ID, BDTV_PLAYLIST_META, true ), 1 );
	return ( ! is_wp_error( $videos ) && $videos ) ? $videos[0]['thumb'] : '';
}
