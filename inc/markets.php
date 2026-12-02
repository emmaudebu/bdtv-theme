<?php
/**
 * Market strip: TradingView's ticker tape of NGX stocks. The symbols are set
 * in Settings → BDTV → Market strip; the widget loads from TradingView and
 * fetches its own prices.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_TICKER_TAPE_SRC = 'https://widgets.tradingview-widget.com/w/en/tv-ticker-tape.js';

/**
 * Default symbols: NGX-listed companies, as EXCHANGE:SYMBOL.
 *
 * @return string Comma-separated.
 */
function bdtv_market_default_symbols() {
	return 'NSENG:NGXGROUP,NSENG:ZENITHBANK,NSENG:FIRSTHOLDCO,NSENG:UBA,NSENG:DANGREF,NSENG:MTNN,NSENG:DANGCEM,NSENG:GTCO,NSENG:ACCESSCORP,NSENG:OANDO,NSENG:ARADEL,NSENG:JAIZBANK,NSENG:UNILEVER,NSENG:FCMB,NSENG:BUACEMENT,NSENG:FIDELITYBK,NSENG:PZ,NSENG:WEMABANK,NSENG:SEPLAT,NSENG:BUAFOODS,NSENG:NB,NSENG:MAYBAKER,NSENG:STANBIC,NSENG:TRANSCORP,NSENG:TOTAL';
}

/**
 * Clean a symbol list typed in the settings: EXCHANGE:SYMBOL entries,
 * upper case, no duplicates, comma-separated.
 *
 * @param string $raw Typed list (commas, spaces or new lines).
 * @return string
 */
function bdtv_sanitize_market_symbols( $raw ) {
	$symbols = array();
	foreach ( preg_split( '/[\s,]+/', strtoupper( (string) $raw ) ) as $symbol ) {
		if ( preg_match( '/^[A-Z0-9_]+:[A-Z0-9._&!-]+$/', $symbol ) ) {
			$symbols[ $symbol ] = true;
		}
	}
	return implode( ',', array_keys( $symbols ) );
}

/**
 * Symbols to show, or '' when the strip is switched off.
 *
 * @return string
 */
function bdtv_market_symbols() {
	$settings = bdtv_market_settings();
	return $settings['enabled'] ? $settings['symbols'] : '';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( '' !== bdtv_market_symbols() ) {
			wp_enqueue_script_module( 'bdtv-ticker-tape', BDTV_TICKER_TAPE_SRC, array(), null );
		}
	}
);

// The previous strip cached Yahoo Finance quotes; clear them once.
add_action(
	'admin_init',
	function () {
		if ( '2' !== get_option( 'bdtv_market_version' ) ) {
			bdtv_cache_flush( 'bdtv_mk_' );
			update_option( 'bdtv_market_version', '2', false );
		}
	}
);
