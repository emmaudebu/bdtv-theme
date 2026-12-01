<?php
/**
 * Video thumbnail with shade, hover play button and badges (duration,
 * LIVE, NEW). Shared by video cards and newsroom stories.
 *
 * @package BDTV
 *
 * @var array $args { video: array, large: bool }
 */

defined( 'ABSPATH' ) || exit;

$video    = $args['video'];
$live     = 'live' === $video['live'];
$duration = bdtv_duration( $video['duration'] );
$fresh    = ! $live && strtotime( $video['published'] ) > time() - DAY_IN_SECONDS;
?>
<span class="vmedia">
	<img src="<?php echo esc_url( empty( $args['large'] ) ? $video['thumb'] : $video['thumb_large'] ); ?>" alt="" loading="lazy" width="480" height="270">
	<span class="vmedia__shade" aria-hidden="true"></span>
	<span class="vmedia__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<?php if ( $fresh ) : ?>
		<span class="vmedia__new"><?php esc_html_e( 'New', 'bdtv' ); ?></span>
	<?php endif; ?>
	<?php if ( $live ) : ?>
		<span class="vmedia__badge vmedia__badge--live"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
	<?php elseif ( $duration ) : ?>
		<span class="vmedia__badge"><?php echo esc_html( $duration ); ?></span>
	<?php endif; ?>
</span>
