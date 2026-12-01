<?php
/**
 * Streaming row item: the standard video card.
 *
 * @package BDTV
 *
 * @var array $args { video: array, programme: WP_Post (open in its watch page) }
 */

defined( 'ABSPATH' ) || exit;

get_template_part(
	'template-parts/video-card',
	null,
	array(
		'video'        => $args['video'],
		'programme'    => $args['programme'] ?? null,
		'eyebrow_date' => ! empty( $args['programme'] ),
	)
);
