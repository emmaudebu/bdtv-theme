<?php
/**
 * Homepage player layout switch for visitors. The choice is saved in the
 * browser and applied before paint; Settings → BDTV sets the default.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$icons = array(
	'grid'    => 'grid',
	'stacked' => 'stack',
	'queue'   => 'queue',
);
?>
<div class="hero-switch" role="group" aria-label="<?php esc_attr_e( 'Player layout', 'bdtv' ); ?>">
	<span class="hero-switch__label" aria-hidden="true"><?php esc_html_e( 'Layout', 'bdtv' ); ?></span>
	<div class="join">
		<?php foreach ( bdtv_hero_layouts() as $layout => $label ) : ?>
			<button class="btn btn-sm btn-square join-item" type="button" data-bdtv-hero="<?php echo esc_attr( $layout ); ?>" aria-pressed="<?php echo bdtv_hero_layout() === $layout ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $label ); ?>">
				<?php echo bdtv_icon( $icons[ $layout ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="sr-only"><?php echo esc_html( $label ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>
</div>
