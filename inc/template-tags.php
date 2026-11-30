<?php
/**
 * Rendering helpers.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Privacy-enhanced embed URL.
 *
 * @param string $video_id YouTube video ID.
 * @param bool   $autoplay Autoplay (muted is not forced; browsers may block).
 * @return string
 */
function bdtv_embed_url( $video_id, $autoplay = false ) {
	return add_query_arg(
		array(
			'rel'      => 0,
			'autoplay' => $autoplay ? 1 : 0,
		),
		'https://www.youtube-nocookie.com/embed/' . rawurlencode( $video_id )
	);
}

/**
 * The page's player. Video cards on the same page play into it.
 *
 * @param array|null $video First video to show.
 * @param bool       $live  Show the LIVE badge.
 */
function bdtv_player( $video, $live = false ) {
	if ( ! $video ) {
		return;
	}
	?>
	<div class="player" data-bdtv-player>
		<div class="player__frame">
			<iframe src="<?php echo esc_url( bdtv_embed_url( $video['id'], $live ) ); ?>" title="<?php echo esc_attr( $video['title'] ); ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>
		</div>
		<p class="player__title">
			<?php if ( $live ) : ?>
				<span class="badge badge--live"><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
			<?php endif; ?>
			<span data-bdtv-player-title><?php echo esc_html( $video['title'] ); ?></span>
		</p>
	</div>
	<?php
}

/**
 * Grid of video cards, or a notice if the feed failed.
 *
 * @param array[]|WP_Error $videos From bdtv_get_playlist_videos().
 */
function bdtv_video_grid( $videos ) {
	if ( is_wp_error( $videos ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			printf( '<p class="notice">%s</p>', esc_html( $videos->get_error_message() ) );
		}
		return;
	}
	if ( ! $videos ) {
		printf( '<p class="notice">%s</p>', esc_html__( 'No videos yet.', 'bdtv' ) );
		return;
	}

	echo '<ul class="video-grid">';
	foreach ( $videos as $video ) {
		echo '<li>';
		get_template_part( 'template-parts/video-card', null, array( 'video' => $video ) );
		echo '</li>';
	}
	echo '</ul>';
}
