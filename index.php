<?php
/**
 * Archives and search results.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_search() ) {
	/* translators: %s: search query. */
	$title = sprintf( __( 'Search: %s', 'bdtv' ), get_search_query() );
	$lede  = '';
} else {
	$title = wp_strip_all_tags( get_the_archive_title() );
	$lede  = wp_strip_all_tags( get_the_archive_description() );
}

get_template_part(
	'template-parts/post-index',
	null,
	array(
		'eyebrow' => __( 'Insights', 'bdtv' ),
		'title'   => $title,
		'lede'    => $lede,
		'lead'    => false,
	)
);

get_footer();
