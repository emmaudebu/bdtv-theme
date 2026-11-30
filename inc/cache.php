<?php
/**
 * Transient cache for remote data, with a stale fallback.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cache a callback's result; serve the last good value when it fails.
 *
 * Errors are cached for a minute so a failing API is not called on
 * every page view. Errors with the code in $no_cache are never cached.
 *
 * @param string   $prefix   Option-name prefix, e.g. bdtv_yt_.
 * @param string   $key      Cache key.
 * @param int      $ttl      Seconds.
 * @param callable $callback Returns a value or WP_Error.
 * @param string[] $no_cache Error codes to return without caching.
 * @param bool     $refresh  Ignore the cached value (scheduled warm-up).
 * @return mixed|WP_Error
 */
function bdtv_cached( $prefix, $key, $ttl, $callback, $no_cache = array(), $refresh = false ) {
	$key    = $prefix . md5( $key );
	$cached = $refresh ? false : get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}

	$value = $callback();
	if ( is_wp_error( $value ) && in_array( $value->get_error_code(), $no_cache, true ) ) {
		return $value;
	}
	if ( is_wp_error( $value ) ) {
		$stale = get_option( $key . '_stale' );
		set_transient( $key, false === $stale ? $value : $stale, MINUTE_IN_SECONDS );
		return false === $stale ? $value : $stale;
	}

	set_transient( $key, $value, $ttl );
	update_option( $key . '_stale', $value, false );
	return $value;
}

/**
 * Delete cached values (not the stale fallbacks) for a prefix.
 *
 * @param string $prefix Option-name prefix.
 */
function bdtv_cache_flush( $prefix ) {
	global $wpdb;
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_' . $prefix ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
		)
	);
}
