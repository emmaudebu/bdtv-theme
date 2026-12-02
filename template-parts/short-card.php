<?php
/**
 * Short card: a portrait thumbnail with the title and views over its foot.
 * Opens the Shorts viewer (main.js); without JavaScript, the Short on YouTube.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array $video Short.
 * }
 */

defined( 'ABSPATH' ) || exit;

$video = $args['video'];
$views = bdtv_shorts_views( $video['views'] );

// The page needs the viewer (printed in the footer).
$GLOBALS['bdtv_shorts_cards'] = true;
?>
<a class="short" href="<?php echo esc_url( 'https://www.youtube.com/shorts/' . $video['id'] ); ?>" data-bdtv-short="<?php echo esc_attr( $video['id'] ); ?>" data-title="<?php echo esc_attr( $video['title'] ); ?>" data-views="<?php echo esc_attr( $views ); ?>">
	<?php // YouTube letterboxes a Short in a landscape thumbnail; the portrait crop shows just the Short. ?>
	<img class="short__img" src="<?php echo esc_url( $video['thumb_large'] ); ?>" alt="" loading="lazy" width="405" height="720">
	<span class="short__badge" aria-hidden="true"><?php echo bdtv_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<span class="short__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<span class="short__body">
		<span class="short__title"><?php echo esc_html( $video['title'] ); ?></span>
		<span class="short__views"><?php echo bdtv_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $views ); ?></span>
	</span>
</a>
