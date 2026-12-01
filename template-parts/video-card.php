<?php
/**
 * Video card. Links to the Channel page, or plays in this page's player.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array  $video   Video.
 *     @type string $mode    link (default) or select.
 *     @type string $eyebrow      Gold label; defaults to programme and date.
 *     @type bool   $eyebrow_date Date only, e.g. on the programme's own page.
 *     @type WP_Post $programme   Open in this programme's watch page.
 *     @type bool   $desc    Show the summary.
 * }
 */

defined( 'ABSPATH' ) || exit;

$video     = $args['video'];
$mode      = $args['mode'] ?? 'link';
$programme = empty( $args['eyebrow_date'] ) ? bdtv_video_programme( $video['id'] ) : '';
$date      = bdtv_date_short( $video['published'] );
$eyebrow   = $args['eyebrow'] ?? implode( ' · ', array_filter( array( $programme, $date ) ) );
$duration  = 'live' === $video['live'] ? __( 'LIVE', 'bdtv' ) : bdtv_duration( $video['duration'] );
$summary   = empty( $args['desc'] ) ? '' : bdtv_video_summary( $video['description'], 140 );
$tag       = 'select' === $mode ? 'button' : 'a';
?>
<<?php echo tag_escape( $tag ); ?> class="card"
	<?php if ( 'select' === $mode ) : ?>
		type="button"<?php echo bdtv_video_data_attrs( $video, $eyebrow ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php else : ?>
		href="<?php echo esc_url( empty( $args['programme'] ) ? bdtv_channel_url( $video['id'] ) : bdtv_programme_watch_url( $args['programme'], $video['id'] ) ); ?>"
	<?php endif; ?>
>
	<span class="card__thumb">
		<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="480" height="270">
		<?php if ( $duration ) : ?>
			<span class="chip<?php echo 'live' === $video['live'] ? ' chip--live' : ''; ?>"><?php echo esc_html( $duration ); ?></span>
		<?php endif; ?>
	</span>
	<span class="card__body">
		<?php if ( $eyebrow ) : ?>
			<span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
		<?php endif; ?>
		<span class="card__title"><?php echo esc_html( $video['title'] ); ?></span>
		<?php if ( $summary ) : ?>
			<span class="card__desc"><?php echo esc_html( $summary ); ?></span>
		<?php endif; ?>
	</span>
</<?php echo tag_escape( $tag ); ?>>
