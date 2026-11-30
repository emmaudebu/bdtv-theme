<?php
/**
 * Theme supports, menus and assets.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'bdtv', BDTV_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		register_nav_menus(
			array(
				'primary' => __( 'Main navigation', 'bdtv' ),
				'footer'  => __( 'Footer', 'bdtv' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bdtv-main', BDTV_URI . '/assets/css/main.css', array(), BDTV_VERSION );
		wp_enqueue_script( 'bdtv-main', BDTV_URI . '/assets/js/main.js', array(), BDTV_VERSION, array( 'strategy' => 'defer' ) );

		if ( bdtv_option( 'ticker' ) ) {
			wp_enqueue_script( 'bdtv-ticker', 'https://widgets.tradingview-widget.com/w/en/tv-ticker-tape.js', array(), null, array( 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
	}
);

// The TradingView widget ships as an ES module.
add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		return 'bdtv-ticker' === $handle ? str_replace( '<script ', '<script type="module" ', $tag ) : $tag;
	},
	10,
	2
);

/**
 * Menu fallback until menus are assigned: Home, Programmes, About, Contact.
 */
function bdtv_menu_fallback() {
	$links = array( home_url( '/' ) => __( 'Home', 'bdtv' ) );
	foreach ( array( 'programmes', 'program-schedules', 'about-us', 'contact-us' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$links[ get_permalink( $page ) ] = get_the_title( $page );
		}
	}
	echo '<ul class="menu">';
	foreach ( $links as $url => $label ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
	}
	echo '</ul>';
}
