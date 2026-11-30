<?php
/**
 * Video card. Plays in the page's player when there is one,
 * otherwise opens on YouTube.
 *
 * @package BDTV
 *
 * @var array $args { video: { id, title, published, thumb } }
 */

defined( 'ABSPATH' ) || exit;

$video = $args['video'];
$time  = strtotime( $video['published'] );
?>
<a class="video-card" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . rawurlencode( $video['id'] ) ); ?>" data-bdtv-video="<?php echo esc_attr( $video['id'] ); ?>" data-bdtv-embed="<?php echo esc_url( bdtv_embed_url( $video['id'], true ) ); ?>">
	<span class="video-card__thumb">
		<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="480" height="360">
	</span>
	<span class="video-card__title"><?php echo esc_html( $video['title'] ); ?></span>
	<?php if ( $time ) : ?>
		<time class="video-card__date" datetime="<?php echo esc_attr( gmdate( 'c', $time ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $time ) ); ?></time>
	<?php endif; ?>
</a>
