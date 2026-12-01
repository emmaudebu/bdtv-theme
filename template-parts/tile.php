<?php
/**
 * Streaming video tile: thumbnail, duration and title, for scrolling rows.
 *
 * @package BDTV
 *
 * @var array $args { video: array, meta: string, programme: WP_Post (open in its watch page) }
 */

defined( 'ABSPATH' ) || exit;

$video    = $args['video'];
$live     = 'live' === $video['live'];
$duration = $live ? __( 'LIVE', 'bdtv' ) : bdtv_duration( $video['duration'] );
$meta     = $args['meta'] ?? bdtv_date_short( $video['published'] );
?>
<a class="tile" href="<?php echo esc_url( empty( $args['programme'] ) ? bdtv_channel_url( $video['id'] ) : bdtv_programme_watch_url( $args['programme'], $video['id'] ) ); ?>">
	<span class="tile__thumb">
		<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="480" height="270">
		<span class="tile__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<?php if ( $duration ) : ?>
			<span class="tile__duration<?php echo $live ? ' is-live' : ''; ?>"><?php echo esc_html( $duration ); ?></span>
		<?php endif; ?>
	</span>
	<span class="tile__title"><?php echo esc_html( $video['title'] ); ?></span>
	<?php if ( $meta ) : ?>
		<span class="tile__meta"><?php echo esc_html( $meta ); ?></span>
	<?php endif; ?>
</a>
