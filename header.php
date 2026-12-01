<?php
/**
 * Site header: market strip and sticky broadcast navigation.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$markets = bdtv_market_items();
$watch   = is_front_page() ? '#live-stage' : home_url( '/#live-stage' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#190A0A">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bdtv' ); ?></a>

<div class="ticker" data-theme="dark">
	<div class="shell ticker__inner">
		<?php if ( $markets ) : ?>
			<ul class="ticker__items" aria-label="<?php esc_attr_e( 'Markets', 'bdtv' ); ?>">
				<?php foreach ( $markets as $item ) : ?>
					<li class="ticker__item">
						<span class="ticker__label"><?php echo esc_html( $item['label'] ); ?></span>
						<span class="ticker__value"><?php echo esc_html( $item['value'] ); ?></span>
						<?php if ( '' !== $item['change'] ) : ?>
							<span class="ticker__change ticker__change--<?php echo esc_attr( $item['trend'] ); ?>"><?php echo esc_html( $item['change'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<span class="ticker__date"><?php echo esc_html( strtoupper( 'Lagos · ' . bdtv_lagos_now()->format( 'j M Y' ) ) ); ?></span>
	</div>
</div>

<header class="site-header">
	<div class="shell site-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bdtv_logo(); ?></a>

		<nav class="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'bdtv' ); ?>">
			<?php bdtv_nav_links( 'primary-nav__link' ); ?>
		</nav>

		<div class="site-header__actions">
			<?php bdtv_colour_switch( 'mode-switch--header' ); ?>
			<a class="btn btn-primary" href="<?php echo esc_url( $watch ); ?>"><span class="dot" aria-hidden="true"></span><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
			<button class="menu-toggle btn btn-square btn-ghost" type="button" aria-expanded="false" aria-controls="mobile-nav" data-bdtv-menu>
				<span class="screen-reader-text"><?php esc_html_e( 'Toggle navigation menu', 'bdtv' ); ?></span>
				<?php echo bdtv_icon( 'menu', 'menu-toggle__open' ) . bdtv_icon( 'close', 'menu-toggle__close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>

	<nav class="mobile-nav shell" id="mobile-nav" aria-label="<?php esc_attr_e( 'Mobile navigation', 'bdtv' ); ?>" hidden>
		<?php bdtv_nav_links( 'mobile-nav__link' ); ?>
		<?php bdtv_colour_switch( 'mode-switch--drawer' ); ?>
	</nav>
</header>

<main id="main" class="site-main">
	<div class="shell site-content">
