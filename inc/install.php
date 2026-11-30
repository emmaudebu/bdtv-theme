<?php
/**
 * One-time migration from the Elementor build, run on theme activation.
 *
 * Programme pages used [automatic_youtube_gallery playlist="…"] inside
 * Elementor data. This copies each playlist ID into the page's
 * programme meta, assigns the theme's page templates and resets the
 * front page's Elementor template so front-page.php renders. Elementor data
 * is left in place and the old template is kept in _bdtv_previous_template,
 * so the switch can be reversed.
 *
 * To run it again: wp eval 'bdtv_install();'
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', 'bdtv_install' );

/**
 * Migrate programme playlists and assign templates.
 */
function bdtv_install() {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
		)
	);

	foreach ( $pages as $page ) {
		$source = $page->post_content . ' ' . get_post_meta( $page->ID, '_elementor_data', true );
		$source = stripslashes( $source );

		$playlist = get_post_meta( $page->ID, BDTV_PLAYLIST_META, true );
		if ( ! $playlist && preg_match( '/\[automatic_youtube_gallery[^\]]*\bplaylist="([\w-]+)"/', $source, $m ) ) {
			$playlist = $m[1];
			update_post_meta( $page->ID, BDTV_PLAYLIST_META, $playlist );
		}

		$template = get_post_meta( $page->ID, '_wp_page_template', true );
		if ( '' !== $template && 'default' !== $template && 0 !== strpos( $template, 'elementor' ) ) {
			continue;
		}
		if ( $playlist ) {
			$new ='page-templates/programme.php';
		} elseif ( 'programmes' === $page->post_name ) {
			$new = 'page-templates/programmes.php';
		} elseif ( (int) get_option( 'page_on_front' ) === $page->ID && '' !== $template && 'default' !== $template ) {
			// Elementor's page templates override front-page.php.
			$new = 'default';
		} else {
			continue;
		}
		if ( $template ) {
			update_post_meta( $page->ID, '_bdtv_previous_template', $template );
		}
		update_post_meta( $page->ID, '_wp_page_template', $new );
	}
}
