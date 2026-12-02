<?php
/**
 * Market strip: editor-entered rates plus live currencies, commodities and
 * indices from Yahoo Finance, shown as a scrolling ticker.
 *
 * Quotes come in one request, refreshed every 15 minutes in the background.
 * If it fails, the last good quotes are shown, and with none the item is
 * left out.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_MARKET_CACHE_PREFIX = 'bdtv_mk_';

/**
 * Live instruments the strip can show: key => [ label, Yahoo symbol, prefix, decimals ].
 *
 * @return array<string,array>
 */
function bdtv_market_instruments() {
	return array(
		'usdngn' => array( 'USD/NGN', 'NGN=X', '₦', 2 ),
		'gbpngn' => array( 'GBP/NGN', 'GBPNGN=X', '₦', 2 ),
		'eurngn' => array( 'EUR/NGN', 'EURNGN=X', '₦', 2 ),
		'brent'  => array( 'BRENT', 'BZ=F', '$', 2 ),
		'wti'    => array( 'WTI', 'CL=F', '$', 2 ),
		'gas'    => array( 'NAT GAS', 'NG=F', '$', 3 ),
		'gold'   => array( 'GOLD', 'GC=F', '$', 2 ),
		'silver' => array( 'SILVER', 'SI=F', '$', 2 ),
		'cocoa'  => array( 'COCOA', 'CC=F', '$', 0 ),
		'btc'    => array( 'BITCOIN', 'BTC-USD', '$', 0 ),
		'sp500'  => array( 'S&P 500', '^GSPC', '', 2 ),
		'dow'    => array( 'DOW', '^DJI', '', 2 ),
		'nasdaq' => array( 'NASDAQ', '^IXIC', '', 2 ),
		'ftse'   => array( 'FTSE 100', '^FTSE', '', 2 ),
		'jse'    => array( 'JSE TOP 40', '^J203.JO', '', 2 ),
	);
}

/**
 * Latest price and previous close for several Yahoo Finance symbols, in
 * one request. Cached for 20 minutes and refreshed every 15 in the
 * background, so visitors never wait on it; on failure the last good
 * quotes are served.
 *
 * @param string[] $symbols e.g. NGN=X.
 * @param bool     $refresh Fetch even if cached.
 * @return array<string,array{price:float,previous:float}>
 */
function bdtv_market_quotes( $symbols, $refresh = false ) {
	sort( $symbols );
	if ( ! $symbols ) {
		return array();
	}
	$quotes = bdtv_cached(
		BDTV_MARKET_CACHE_PREFIX,
		'quotes:' . implode( ',', $symbols ),
		20 * MINUTE_IN_SECONDS,
		function () use ( $symbols ) {
			$response = wp_remote_get(
				add_query_arg(
					array(
						'symbols'  => rawurlencode( implode( ',', $symbols ) ),
						'range'    => '1d',
						'interval' => '1d',
					),
					'https://query1.finance.yahoo.com/v7/finance/spark'
				),
				array(
					'timeout'    => 8,
					'user-agent' => 'Mozilla/5.0 (compatible; BDTV/' . BDTV_VERSION . '; +' . home_url( '/' ) . ')',
				)
			);
			if ( is_wp_error( $response ) ) {
				return $response;
			}
			$quotes = array();
			foreach ( json_decode( wp_remote_retrieve_body( $response ), true )['spark']['result'] ?? array() as $result ) {
				$meta     = $result['response'][0]['meta'] ?? array();
				$previous = $meta['chartPreviousClose'] ?? ( $meta['previousClose'] ?? null );
				if ( isset( $result['symbol'], $meta['regularMarketPrice'] ) && $previous ) {
					$quotes[ $result['symbol'] ] = array(
						'price'    => (float) $meta['regularMarketPrice'],
						'previous' => (float) $previous,
					);
				}
			}
			return $quotes ? $quotes : new WP_Error( 'bdtv_market', 'No quotes' );
		},
		array(),
		$refresh
	);
	return is_array( $quotes ) ? $quotes : array();
}

/**
 * Yahoo symbols for the instruments chosen in Settings → BDTV.
 *
 * @return string[]
 */
function bdtv_market_symbols() {
	$settings    = bdtv_market_settings();
	$instruments = bdtv_market_instruments();
	if ( ! $settings['live'] ) {
		return array();
	}
	return array_values(
		array_map(
			fn( $key ) => $instruments[ $key ][1],
			array_values( array_intersect( (array) $settings['symbols'], array_keys( $instruments ) ) )
		)
	);
}

// Refresh with the YouTube warm-up (every 15 minutes).
add_action(
	'bdtv_warm_youtube',
	function () {
		bdtv_market_quotes( bdtv_market_symbols(), true );
	}
);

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

	$quotes = bdtv_market_quotes( bdtv_market_symbols() );
	foreach ( bdtv_market_instruments() as $key => list( $label, $symbol, $prefix, $decimals ) ) {
		$quote = $quotes[ $symbol ] ?? null;
		if ( ! $quote || ! in_array( $key, (array) $settings['symbols'], true ) ) {
			continue;
		}
		$pct     = ( $quote['price'] - $quote['previous'] ) / $quote['previous'] * 100;
		$items[] = array(
			'label'  => $label,
			'value'  => $prefix . number_format( $quote['price'], $decimals ),
			'change' => sprintf( '%+.2f%%', $pct ),
			'trend'  => $pct < 0 ? 'down' : 'up',
		);
	}
	return $items;
}
