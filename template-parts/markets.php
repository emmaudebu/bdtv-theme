<?php
/**
 * Market ticker: editor-entered rates and live quotes, scrolling in a loop.
 * The list is printed twice so the scroll joins up seamlessly; the copy is
 * hidden from assistive technology. Hover or focus pauses it.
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
<div class="ticker <?php echo esc_attr( $args['class'] ?? '' ); ?>" data-bdtv-ticker tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Markets', 'bdtv' ); ?>">
	<span class="ticker__tag" aria-hidden="true"><span class="ticker__dot"></span><?php esc_html_e( 'Markets', 'bdtv' ); ?></span>
	<div class="ticker__viewport">
		<div class="ticker__track">
			<?php foreach ( array( false, true ) as $copy ) : ?>
				<ul class="markets ticker__list"<?php echo $copy ? ' aria-hidden="true"' : ''; ?>>
					<?php foreach ( $markets as $item ) : ?>
						<li class="markets__item">
							<span class="markets__label"><?php echo esc_html( $item['label'] ); ?></span>
							<span class="markets__value"><?php echo esc_html( $item['value'] ); ?></span>
							<?php if ( '' !== $item['change'] ) : ?>
								<span class="markets__change markets__change--<?php echo esc_attr( $item['trend'] ); ?>">
									<?php if ( 'note' !== $item['trend'] ) : ?>
										<span aria-hidden="true"><?php echo 'up' === $item['trend'] ? '▲' : '▼'; ?></span>
										<span class="sr-only"><?php echo 'up' === $item['trend'] ? esc_html__( 'up', 'bdtv' ) : esc_html__( 'down', 'bdtv' ); ?></span>
									<?php endif; ?>
									<?php echo esc_html( 'note' === $item['trend'] ? $item['change'] : ltrim( $item['change'], '+-−' ) ); ?>
								</span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
		</div>
	</div>
</div>
