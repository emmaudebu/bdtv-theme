<?php
/**
 * Hardening that a theme can safely apply: browser security headers, no
 * XML-RPC, no username discovery, no version disclosure, one login error
 * for every failure and no code editing from wp-admin.
 *
 * Server-level settings (directory listings, PHP in uploads) belong in the
 * web server configuration; see README.md → Security.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

// No theme or plugin code editing from wp-admin: a stolen admin session
// cannot turn into running code. Edits go through Git and WP Pusher.
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

/* Browser security headers */

/**
 * Headers sent with every front-end, admin and login response.
 *
 * Framing is limited to this site and businessday.ng, so the network can
 * still embed BDTV while other sites cannot (clickjacking).
 *
 * @return array<string,string>
 */
function bdtv_security_headers() {
	$headers = array(
		'X-Content-Type-Options'  => 'nosniff',
		'Referrer-Policy'         => 'strict-origin-when-cross-origin',
		'Permissions-Policy'      => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
		'Content-Security-Policy' => "frame-ancestors 'self' https://businessday.ng https://*.businessday.ng",
	);
	if ( is_ssl() ) {
		$headers['Strict-Transport-Security'] = 'max-age=31536000';
	}
	/**
	 * Filters the security headers.
	 *
	 * @param array<string,string> $headers Header name => value.
	 */
	return apply_filters( 'bdtv_security_headers', $headers );
}

/**
 * Send the security headers once.
 */
function bdtv_send_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	foreach ( bdtv_security_headers() as $name => $value ) {
		header( $name . ': ' . $value );
	}
}
add_action( 'send_headers', 'bdtv_send_security_headers' );
add_action( 'admin_init', 'bdtv_send_security_headers' );
add_action( 'login_init', 'bdtv_send_security_headers' );

/* XML-RPC: unused here, and a common route for password guessing (system.multicall) and pingback abuse */

// Refuse XML-RPC requests outright; the filters below cover anything that
// reaches the server class another way.
add_action(
	'init',
	function () {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			status_header( 403 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			exit( 'XML-RPC is disabled on this site.' );
		}
	},
	0
);
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);
remove_action( 'wp_head', 'rsd_link' );

/* Usernames stay private: no user list, author archives or sitemaps for visitors */

add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( ! is_user_logged_in() && preg_match( '#^/wp/v2/users(/|$)#', $request->get_route() ) ) {
			return new WP_Error( 'rest_user_cannot_view', __( 'Sorry, you are not allowed to list users.', 'bdtv' ), array( 'status' => 401 ) );
		}
		return $result;
	},
	10,
	3
);

// ?author=1 redirects to /author/{username}/; author pages are not part of this site.
add_action(
	'template_redirect',
	function () {
		if ( is_user_logged_in() ) {
			return;
		}
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	1
);
add_filter( 'redirect_canonical', fn( $url ) => isset( $_GET['author'] ) && ! is_user_logged_in() ? false : $url ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

add_filter(
	'wp_sitemaps_add_provider',
	fn( $provider, $name ) => 'users' === $name ? false : $provider,
	10,
	2
);

add_filter(
	'oembed_response_data',
	function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);

/* No WordPress version in the page source or feeds */

remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* One message for every failed sign-in, so it never confirms that a username exists */

add_filter(
	'authenticate',
	function ( $user ) {
		if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new WP_Error( 'bdtv_invalid_login', __( '<strong>Error:</strong> The username or password is incorrect.', 'bdtv' ) );
		}
		return $user;
	},
	99
);
