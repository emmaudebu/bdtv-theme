<?php
/**
 * BDTV settings: what they hold and how they are saved. The screen
 * itself is in inc/admin.php.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_DEFAULT_CHANNEL = 'UCsVZWCV-LutMa89JgR8-KGw';

/**
 * Read a theme setting.
 *
 * @param string $name api_key | channel_id | contact_email.
 * @return string
 */
function bdtv_option( $name ) {
	switch ( $name ) {
		case 'api_key':
			if ( defined( 'BDTV_YOUTUBE_API_KEY' ) ) {
				return BDTV_YOUTUBE_API_KEY;
			}
			$key = (string) get_option( 'bdtv_api', '' );
			// Fall back to a key saved by the YouTube plugins this theme replaces.
			foreach ( array( 'ayg_general_settings', 'sby_settings' ) as $legacy ) {
				$settings = get_option( $legacy );
				if ( '' === $key && is_array( $settings ) && ! empty( $settings['api_key'] ) ) {
					$key = (string) $settings['api_key'];
				}
			}
			return $key;
		case 'channel_id':
			return (string) get_option( 'bdtv_channel_id', BDTV_DEFAULT_CHANNEL );
		case 'contact_email':
			$email = (string) get_option( 'bdtv_contact_email', '' );
			return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
	}
	return '';
}

// Keep a key that only the replaced YouTube plugins hold in the theme's own
// setting, so removing those plugins (which may delete their options) does
// not take the site's videos down with them.
add_action(
	'admin_init',
	function () {
		if ( defined( 'BDTV_YOUTUBE_API_KEY' ) || '' !== (string) get_option( 'bdtv_api', '' ) ) {
			return;
		}
		$key = bdtv_option( 'api_key' );
		if ( '' !== $key ) {
			update_option( 'bdtv_api', $key, false );
		}
	}
);

/**
 * Public contact details shown on the Contact page.
 *
 * @return array{email:string,phone:string,address:string}
 */
function bdtv_contact_details() {
	return wp_parse_args(
		array_filter( (array) get_option( 'bdtv_contact_details', array() ) ),
		array(
			'email'   => '',
			'phone'   => '',
			'address' => '',
		)
	);
}

/**
 * Market strip settings: on or off, and TradingView symbols.
 *
 * @return array{enabled:bool,symbols:string}
 */
function bdtv_market_settings() {
	$settings = wp_parse_args(
		(array) get_option( 'bdtv_market', array() ),
		array(
			'enabled' => true,
			'symbols' => bdtv_market_default_symbols(),
		)
	);
	// Settings saved by the previous strip held a list of instruments.
	if ( ! is_string( $settings['symbols'] ) || '' === $settings['symbols'] ) {
		$settings['symbols'] = bdtv_market_default_symbols();
	}
	$settings['enabled'] = (bool) $settings['enabled'];
	return $settings;
}

/**
 * Social profile URLs, keyed by network.
 *
 * @return array<string,string>
 */
function bdtv_social_links() {
	$links = wp_parse_args(
		(array) get_option( 'bdtv_social', array() ),
		array(
			'facebook'  => '',
			'x'         => '',
			'instagram' => '',
			'linkedin'  => '',
			'youtube'   => '',
		)
	);
	if ( '' === $links['youtube'] ) {
		$links['youtube'] = 'https://www.youtube.com/channel/' . bdtv_option( 'channel_id' );
	}
	return array_filter( $links );
}

/**
 * Network labels for the social links.
 *
 * @return array<string,string>
 */
function bdtv_social_labels() {
	return array(
		'facebook'  => 'Facebook',
		'x'         => 'X (Twitter)',
		'instagram' => 'Instagram',
		'linkedin'  => 'LinkedIn',
		'youtube'   => 'YouTube',
	);
}

add_action(
	'admin_init',
	function () {
		register_setting( 'bdtv', 'bdtv_api', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'bdtv', 'bdtv_channel_id', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'bdtv', 'bdtv_contact_email', array( 'sanitize_callback' => 'sanitize_email' ) );
		register_setting(
			'bdtv',
			'bdtv_contact_details',
			array(
				'sanitize_callback' => function ( $value ) {
					$value = (array) $value;
					return array(
						'email'   => sanitize_email( $value['email'] ?? '' ),
						'phone'   => sanitize_text_field( $value['phone'] ?? '' ),
						'address' => sanitize_textarea_field( $value['address'] ?? '' ),
					);
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_hero_layout',
			array(
				'sanitize_callback' => function ( $value ) {
					return isset( bdtv_hero_layouts()[ $value ] ) ? $value : 'grid';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_floating_player',
			array(
				'sanitize_callback' => function ( $value ) {
					return isset( bdtv_floating_choices()[ $value ] ) ? $value : 'right';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_mini_persist',
			array(
				'sanitize_callback' => function ( $value ) {
					return 'on' === $value ? 'on' : 'off';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_show_viewers',
			array(
				'sanitize_callback' => function ( $value ) {
					return 'on' === $value ? 'on' : 'off';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_hero_layout_mobile',
			array(
				'sanitize_callback' => function ( $value ) {
					return isset( bdtv_hero_layouts()[ $value ] ) ? $value : 'grid';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_design',
			array(
				'sanitize_callback' => function ( $value ) {
					return isset( bdtv_designs()[ $value ] ) ? $value : 'streaming';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_market',
			array(
				'sanitize_callback' => function ( $value ) {
					$value = (array) $value;
					return array(
						'enabled' => ! empty( $value['enabled'] ),
						'symbols' => bdtv_sanitize_market_symbols( $value['symbols'] ?? '' ),
					);
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_festive',
			array(
				'sanitize_callback' => function ( $value ) {
					return isset( bdtv_festive_choices()[ $value ] ) ? $value : 'auto';
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_shorts',
			array(
				'sanitize_callback' => function ( $value ) {
					$value = (array) $value;
					return array(
						'enabled'  => ! empty( $value['enabled'] ),
						'count'    => min( 24, max( 4, (int) ( $value['count'] ?? 12 ) ) ),
						'position' => isset( bdtv_shorts_positions()[ $value['position'] ?? '' ] ) ? $value['position'] : 'latest',
						'order'    => isset( bdtv_shorts_orders()[ $value['order'] ?? '' ] ) ? $value['order'] : 'popular',
					);
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_social',
			array(
				'sanitize_callback' => function ( $value ) {
					return array_map( 'esc_url_raw', array_intersect_key( (array) $value, bdtv_social_labels() ) );
				},
			)
		);
		register_setting(
			'bdtv',
			'bdtv_schedule',
			array(
				'sanitize_callback' => function ( $value ) {
					$clean = array();
					foreach ( array_keys( bdtv_schedule_days() ) as $day ) {
						$lines = preg_split( '/\R/', (string) ( $value[ $day ] ?? '' ) );
						// Keep only lines that parse, so typos are visible on save.
						$clean[ $day ] = implode( "\n", array_filter( array_map( 'trim', $lines ), 'bdtv_schedule_parse_line' ) );
					}
					return $clean;
				},
			)
		);
	}
);

add_action( 'update_option_bdtv_api', 'bdtv_youtube_flush' );
add_action( 'update_option_bdtv_channel_id', 'bdtv_youtube_flush' );

add_action(
	'admin_post_bdtv_flush_cache',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bdtv' ), 403 );
		}
		check_admin_referer( 'bdtv_flush_cache' );
		bdtv_youtube_flush();
		wp_safe_redirect( add_query_arg( 'cache-cleared', '1', bdtv_settings_url() ) );
		exit;
	}
);
