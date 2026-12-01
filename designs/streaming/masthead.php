<?php
/**
 * Premium Streaming: slim market strip and a frosted sticky header.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$watch = is_front_page() ? '#live-stage' : home_url( '/#live-stage' );
?>
<div class="sx-strip" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>">
	<div class="shell sx-strip__inner">
		<?php get_template_part( 'template-parts/markets' ); ?>
		<span class="sx-strip__date"><?php echo esc_html( 'Lagos · ' . bdtv_lagos_now()->format( 'D j M' ) ); ?></span>
	</div>
</div>

<header class="sx-header" data-bdtv-header>
	<div class="shell sx-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bdtv_logo(); ?></a>

		<nav class="sx-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'bdtv' ); ?>">
			<?php bdtv_nav_links( 'sx-nav__link' ); ?>
		</nav>

		<div class="sx-header__actions">
			<?php bdtv_colour_switch( 'mode-switch--header' ); ?>
			<a class="btn btn-primary btn-sm rounded-full sx-live" href="<?php echo esc_url( $watch ); ?>"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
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
