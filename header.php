<?php
/**
 * Site header.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$ticker = bdtv_option( 'ticker' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'bdtv' ); ?></a>

<header class="site-header">
	<div class="container site-header__inner">
		<div class="site-brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a class="site-brand__name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
			<?php endif; ?>
		</div>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-bdtv-nav-toggle>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'bdtv' ); ?></span>
			<span class="nav-toggle__bar" aria-hidden="true"></span>
		</button>

		<nav class="primary-nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Main', 'bdtv' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'fallback_cb'    => 'bdtv_menu_fallback',
				)
			);
			?>
		</nav>

		<a class="button button--live" href="<?php echo esc_url( home_url( '/#watch' ) ); ?>"><?php esc_html_e( 'Watch live', 'bdtv' ); ?></a>
	</div>

	<?php if ( $ticker ) : ?>
		<div class="ticker">
			<tv-ticker-tape symbols="<?php echo esc_attr( $ticker ); ?>" item-size="compact" show-hover></tv-ticker-tape>
		</div>
	<?php endif; ?>
</header>

<main id="main" class="site-main">
