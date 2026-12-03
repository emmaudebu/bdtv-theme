<?php
/**
 * Insights: the posts page.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$page_id = (int) get_option( 'page_for_posts' );
get_template_part(
	'template-parts/post-index',
	null,
	array(
		'eyebrow' => __( 'News & Editorial Insights', 'bdtv' ),
		'title'   => __( 'Market Briefs & Policy Analysis', 'bdtv' ),
		'lede'    => ( $page_id && has_excerpt( $page_id ) ) ? get_the_excerpt( $page_id ) : __( 'In-depth reporting, broadcast transcripts and commentary from BusinessDay TV’s Lagos newsroom, built for the people who move money and shape policy.', 'bdtv' ),
		'lead'    => ! is_paged(),
		'hero'    => ! is_paged(),
	)
);

get_footer();
