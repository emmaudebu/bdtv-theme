<?php
/**
 * Financial Newsroom: black top bar with the date and markets, then a
 * white masthead with a ruled navigation bar.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$watch = is_front_page() ? '#live-stage' : home_url( '/#live-stage' );
?>
<div class="nx-topbar" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>">
	<div class="shell nx-topbar__inner">
		<span class="nx-topbar__date"><?php echo esc_html( bdtv_lagos_now()->format( 'l, j F Y' ) ); ?> · Lagos</span>
		<?php get_template_part( 'template-parts/markets', null, array( 'class' => 'nx-topbar__markets' ) ); ?>
		<?php bdtv_colour_switch( 'mode-switch--header' ); ?>
	</div>
</div>

<header class="nx-masthead" data-bdtv-header>
	<div class="shell nx-masthead__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bdtv_logo(); ?></a>

		<nav class="nx-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'bdtv' ); ?>">
			<?php bdtv_nav_links( 'nx-nav__link' ); ?>
		</nav>

		<div class="nx-masthead__actions">
			<a class="btn btn-primary btn-sm nx-live" href="<?php echo esc_url( $watch ); ?>"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
			<button class="menu-toggle btn btn-square btn-ghost btn-sm" type="button" aria-expanded="false" aria-controls="mobile-nav" data-bdtv-menu>
				<span class="sr-only"><?php esc_html_e( 'Toggle navigation menu', 'bdtv' ); ?></span>
				<?php echo bdtv_icon( 'menu', 'menu-toggle__open' ) . bdtv_icon( 'close', 'menu-toggle__close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>

	<nav class="mobile-nav shell" id="mobile-nav" aria-label="<?php esc_attr_e( 'Mobile navigation', 'bdtv' ); ?>" hidden>
		<?php bdtv_nav_links( 'mobile-nav__link' ); ?>
		<?php bdtv_colour_switch( 'mode-switch--drawer' ); ?>
	</nav>
</header>
