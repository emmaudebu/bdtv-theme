<?php
/**
 * Settings → BDTV: YouTube API key, channel and ticker symbols.
 *
 * The API key keeps the `bdtv_api` option name used by the old
 * BDTV YouTube Live plugin, so an existing key carries over.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_DEFAULT_CHANNEL = 'UCsVZWCV-LutMa89JgR8-KGw';

const BDTV_DEFAULT_TICKER = 'NSENG:GTCO,NSENG:ARADEL,NSENG:ZENITHBANK,NSENG:UBA,NSENG:NGXGROUP,NSENG:FIRSTHOLDCO,NSENG:FIDELITYBK,NSENG:BUACEMENT,NSENG:NESTLE,NSENG:SEPLAT,NSENG:NB,NSENG:GUINNESS';

/**
 * Read a theme setting.
 *
 * @param string $name api_key | channel_id | ticker.
 * @return string
 */
function bdtv_option( $name ) {
	switch ( $name ) {
		case 'api_key':
			// Allows the key to live in wp-config.php instead of the database.
			return defined( 'BDTV_YOUTUBE_API_KEY' ) ? BDTV_YOUTUBE_API_KEY : (string) get_option( 'bdtv_api', '' );
		case 'channel_id':
			return (string) get_option( 'bdtv_channel_id', BDTV_DEFAULT_CHANNEL );
		case 'ticker':
			return (string) get_option( 'bdtv_ticker_symbols', BDTV_DEFAULT_TICKER );
	}
	return '';
}

add_action(
	'admin_init',
	function () {
		register_setting( 'bdtv', 'bdtv_api', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'bdtv', 'bdtv_channel_id', array( 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting(
			'bdtv',
			'bdtv_ticker_symbols',
			array(
				'sanitize_callback' => function ( $value ) {
					$symbols = array_filter( array_map( 'trim', explode( ',', strtoupper( (string) $value ) ) ) );
					return implode( ',', preg_grep( '/^[A-Z0-9_]+:[A-Z0-9_.]+$/', array_unique( $symbols ) ) );
				},
			)
		);
	}
);

add_action( 'update_option_bdtv_api', 'bdtv_youtube_flush' );
add_action( 'update_option_bdtv_channel_id', 'bdtv_youtube_flush' );

add_action(
	'admin_menu',
	function () {
		add_options_page( __( 'BDTV', 'bdtv' ), __( 'BDTV', 'bdtv' ), 'manage_options', 'bdtv-theme', 'bdtv_settings_page' );
	}
);

/**
 * Render the settings page.
 */
function bdtv_settings_page() {
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BDTV settings', 'bdtv' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'bdtv' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bdtv_api"><?php esc_html_e( 'YouTube Data API key', 'bdtv' ); ?></label></th>
					<td>
						<?php if ( defined( 'BDTV_YOUTUBE_API_KEY' ) ) : ?>
							<p><?php esc_html_e( 'Set in wp-config.php (BDTV_YOUTUBE_API_KEY).', 'bdtv' ); ?></p>
						<?php else : ?>
							<input class="regular-text" type="password" autocomplete="off" id="bdtv_api" name="bdtv_api" value="<?php echo esc_attr( get_option( 'bdtv_api', '' ) ); ?>">
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_channel_id"><?php esc_html_e( 'YouTube channel ID', 'bdtv' ); ?></label></th>
					<td><input class="regular-text" id="bdtv_channel_id" name="bdtv_channel_id" value="<?php echo esc_attr( bdtv_option( 'channel_id' ) ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_ticker_symbols"><?php esc_html_e( 'Ticker symbols', 'bdtv' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="3" id="bdtv_ticker_symbols" name="bdtv_ticker_symbols"><?php echo esc_textarea( bdtv_option( 'ticker' ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Comma-separated TradingView symbols, e.g. NSENG:GTCO. Leave empty to hide the ticker.', 'bdtv' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bdtv_flush_youtube">
			<?php wp_nonce_field( 'bdtv_flush_youtube' ); ?>
			<?php submit_button( __( 'Clear YouTube cache', 'bdtv' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_bdtv_flush_youtube',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bdtv' ), 403 );
		}
		check_admin_referer( 'bdtv_flush_youtube' );
		bdtv_youtube_flush();
		wp_safe_redirect( admin_url( 'options-general.php?page=bdtv-theme' ) );
		exit;
	}
);
