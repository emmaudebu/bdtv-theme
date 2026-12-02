<?php
/**
 * Market strip: TradingView's ticker tape (symbols in Settings → BDTV).
 *
 * @package BDTV
 *
 * @var array $args { class: string }
 */

defined( 'ABSPATH' ) || exit;

$symbols = bdtv_market_symbols();
if ( '' === $symbols ) {
	return;
}
?>
<div class="tape <?php echo esc_attr( $args['class'] ?? '' ); ?>">
	<?php // Both designs' strips are dark, in every colour mode. ?>
	<tv-ticker-tape symbols="<?php echo esc_attr( $symbols ); ?>" item-size="compact" show-hover transparent theme="dark"></tv-ticker-tape>
</div>
