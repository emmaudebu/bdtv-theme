<?php
/**
 * Market strip: editor-entered rates plus live USD/NGN and Brent.
 *
 * Live quotes come from Yahoo Finance's public chart endpoint, cached for
 * ten minutes. If it fails, the last good quote is shown, and with none
 * the item is left out.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_MARKET_CACHE_PREFIX = 'bdtv_mk_';

/**
 * Latest price and previous close for a Yahoo Finance symbol.
 *
 * @param string $symbol e.g. NGN=X.
 * @return array{price:float,previous:float}|WP_Error
 */
function bdtv_market_quote( $symbol ) {
	return bdtv_cached(
		BDTV_MARKET_CACHE_PREFIX,
		"quote:$symbol",
		10 * MINUTE_IN_SECONDS,
		function () use ( $symbol ) {
			$response = wp_remote_get(
				'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode( $symbol ) . '?range=1d&interval=1d',
				array(
					'timeout'    => 6,
					'user-agent' => 'Mozilla/5.0 (compatible; BDTV/' . BDTV_VERSION . '; +' . home_url( '/' ) . ')',
				)
			);
			if ( is_wp_error( $response ) ) {
				return $response;
			}
			$meta = json_decode( wp_remote_retrieve_body( $response ), true )['chart']['result'][0]['meta'] ?? null;
			if ( ! isset( $meta['regularMarketPrice'], $meta['chartPreviousClose'] ) ) {
				return new WP_Error( 'bdtv_market', 'No quote for ' . $symbol );
			}
			return array(
				'price'    => (float) $meta['regularMarketPrice'],
				'previous' => (float) $meta['chartPreviousClose'],
			);
		}
	);
}

/**
 * Items for the strip.
 *
 * @return array[] Each { label, value, change, trend: up|down|note }.
 */
function bdtv_market_items() {
	$settings = bdtv_market_settings();
	$items    = array();

	$manual = array(
		'CBN MPR' => array( $settings['mpr_value'], $settings['mpr_change'] ),
		'NGX ASI' => array( $settings['asi_value'], $settings['asi_change'] ),
	);
	foreach ( $manual as $label => list( $value, $change ) ) {
		if ( '' === $value ) {
			continue;
		}
		$trend   = 0 === strpos( $change, '+' ) ? 'up' : ( preg_match( '/^[-−]/u', $change ) ? 'down' : 'note' );
		$items[] = compact( 'label', 'value', 'change', 'trend' );
	}

	if ( ! $settings['live'] ) {
		return $items;
	}
	$live = array(
		'USD/NGN' => array( 'NGN=X', '' ),
		'BRENT'   => array( 'BZ=F', '$' ),
	);
	foreach ( $live as $label => list( $symbol, $currency ) ) {
		$quote = bdtv_market_quote( $symbol );
		if ( is_wp_error( $quote ) || ! $quote['previous'] ) {
			continue;
		}
		$pct     = ( $quote['price'] - $quote['previous'] ) / $quote['previous'] * 100;
		$items[] = array(
			'label'  => $label,
			'value'  => $currency . number_format( $quote['price'], 2 ),
			'change' => sprintf( '%+.2f%%', $pct ),
			'trend'  => $pct < 0 ? 'down' : 'up',
		);
	}
	return $items;
}
