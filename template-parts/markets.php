<?php
/**
 * Market figures: editor-entered rates and live quotes.
 *
 * @package BDTV
 *
 * @var array $args { class: string }
 */

defined( 'ABSPATH' ) || exit;

$markets = bdtv_market_items();
if ( ! $markets ) {
	return;
}
?>
<ul class="markets <?php echo esc_attr( $args['class'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'Markets', 'bdtv' ); ?>">
	<?php foreach ( $markets as $item ) : ?>
		<li class="markets__item">
			<span class="markets__label"><?php echo esc_html( $item['label'] ); ?></span>
			<span class="markets__value"><?php echo esc_html( $item['value'] ); ?></span>
			<?php if ( '' !== $item['change'] ) : ?>
				<span class="markets__change markets__change--<?php echo esc_attr( $item['trend'] ); ?>"><?php echo esc_html( $item['change'] ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
