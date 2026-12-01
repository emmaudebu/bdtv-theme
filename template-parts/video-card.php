<?php
/**
 * Video card: thumbnail, show and time, two-line title.
 *
 * Opens the video on the Channel page, in a programme's watch page, or
 * (mode "select") plays it in this page's player.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array   $video        Video.
 *     @type string  $mode         link (default) or select.
 *     @type string  $eyebrow      Show label; defaults to the video's programme.
 *     @type bool    $eyebrow_date Hide the show label, e.g. on the show's own page.
 *     @type WP_Post $programme    Open in this programme's watch page.
 *     @type bool    $desc         Show a short summary.
 *     @type bool    $large        Use the large thumbnail.
 * }
 */

defined( 'ABSPATH' ) || exit;

$video   = $args['video'];
$mode    = $args['mode'] ?? 'link';
$show    = $args['eyebrow'] ?? ( empty( $args['eyebrow_date'] ) ? bdtv_video_programme( $video['id'] ) : '' );
$when    = bdtv_time_ago( $video['published'] );
$summary = empty( $args['desc'] ) ? '' : bdtv_video_summary( $video['description'], 140 );
$tag     = 'select' === $mode ? 'button' : 'a';
$url     = empty( $args['programme'] ) ? bdtv_channel_url( $video['id'] ) : bdtv_programme_watch_url( $args['programme'], $video['id'] );
?>
<<?php echo tag_escape( $tag ); ?> class="vcard"
	<?php if ( 'select' === $mode ) : ?>
		type="button"<?php echo bdtv_video_data_attrs( $video, implode( ' · ', array_filter( array( $show, bdtv_date_short( $video['published'] ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php else : ?>
		href="<?php echo esc_url( $url ); ?>"
	<?php endif; ?>
>
	<?php get_template_part( 'template-parts/video-media', null, array( 'video' => $video, 'large' => ! empty( $args['large'] ) ) ); ?>
	<span class="vcard__body">
		<?php if ( $show || $when ) : ?>
			<span class="vcard__meta">
				<?php if ( $show ) : ?>
					<span class="vcard__show"><?php echo esc_html( $show ); ?></span>
				<?php endif; ?>
				<?php if ( $when ) : ?>
					<time datetime="<?php echo esc_attr( $video['published'] ); ?>"><?php echo esc_html( $when ); ?></time>
				<?php endif; ?>
			</span>
		<?php endif; ?>
		<span class="vcard__title"><?php echo esc_html( $video['title'] ); ?></span>
		<?php if ( $summary ) : ?>
			<span class="vcard__desc"><?php echo esc_html( $summary ); ?></span>
		<?php endif; ?>
	</span>
</<?php echo tag_escape( $tag ); ?>>
