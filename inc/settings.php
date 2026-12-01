<?php
/**
 * Settings → BDTV: YouTube, market strip, schedule, contact and social links.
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
 * Market strip values typed in by editors.
 *
 * @return array{mpr_value:string,mpr_change:string,asi_value:string,asi_change:string,live:bool}
 */
function bdtv_market_settings() {
	return wp_parse_args(
		(array) get_option( 'bdtv_market', array() ),
		array(
			'mpr_value'  => '',
			'mpr_change' => '',
			'asi_value'  => '',
			'asi_change' => '',
			'live'       => true,
		)
	);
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
					$clean = array( 'live' => ! empty( $value['live'] ) );
					foreach ( array( 'mpr_value', 'mpr_change', 'asi_value', 'asi_change' ) as $field ) {
						$clean[ $field ] = sanitize_text_field( $value[ $field ] ?? '' );
					}
					return $clean;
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
	'update_option_bdtv_market',
	function () {
		bdtv_cache_flush( BDTV_MARKET_CACHE_PREFIX );
	}
);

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
	$market   = bdtv_market_settings();
	$social   = (array) get_option( 'bdtv_social', array() );
	$schedule = (array) get_option( 'bdtv_schedule', array() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'BDTV settings', 'bdtv' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'bdtv' ); ?>

			<h2><?php esc_html_e( 'Site design', 'bdtv' ); ?></h2>
			<p><?php esc_html_e( 'Choose the design visitors see. Content, videos and settings are shared, so you can switch at any time.', 'bdtv' ); ?></p>
			<fieldset class="bdtv-designs">
				<legend class="screen-reader-text"><?php esc_html_e( 'Site design', 'bdtv' ); ?></legend>
				<?php foreach ( bdtv_designs() as $key => $design ) : ?>
					<label class="bdtv-design">
						<input type="radio" name="bdtv_design" value="<?php echo esc_attr( $key ); ?>" <?php checked( get_option( 'bdtv_design', 'streaming' ), $key ); ?>>
						<strong><?php echo esc_html( $design['label'] ); ?></strong>
						<span><?php echo esc_html( $design['description'] ); ?></span>
						<a href="<?php echo esc_url( add_query_arg( 'design', $key, home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'bdtv' ); ?></a>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<style>
				.bdtv-designs { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; max-width: 760px; }
				.bdtv-design { display: grid; gap: 6px; padding: 16px; border: 1px solid #c3c4c7; border-radius: 8px; background: #fff; cursor: pointer; }
				.bdtv-design:has(input:checked) { border-color: #c8102e; box-shadow: 0 0 0 1px #c8102e; }
				.bdtv-design strong { font-size: 15px; }
				.bdtv-design span { color: #50575e; }
				.bdtv-layout-preview { display: grid; gap: 4px; width: 120px; padding: 8px; border-radius: 6px; background: #f0f0f1; }
				.bdtv-layout-preview i { display: block; height: 8px; border-radius: 2px; background: #c3c4c7; }
				.bdtv-layout-preview .v { height: 40px; background: #1d2327; }
				.bdtv-layout-preview--grid { grid-template-columns: 1fr 1.6fr; align-items: center; }
				.bdtv-layout-preview--grid .v { grid-column: 2; grid-row: 1 / span 3; }
				.bdtv-layout-preview--stacked i:not(.v) { width: 70%; margin: 0 auto; }
				.bdtv-layout-preview--queue { grid-template-columns: 1.6fr 1fr; }
				.bdtv-layout-preview--queue .v { grid-row: 1 / span 3; }
				.bdtv-layout-preview--queue .q { grid-column: 2; height: 10px; background: #dcdcde; }
				.bdtv-layout-preview--queue i:last-child { grid-column: 1; width: 70%; }
			</style>

			<h2><?php esc_html_e( 'Default homepage player layout', 'bdtv' ); ?></h2>
			<p><?php esc_html_e( 'How the live player and its title, description and buttons are arranged at the top of the homepage. Visitors can switch layout with the buttons above the player; their choice is remembered in their browser, and this one is used until they do.', 'bdtv' ); ?></p>
			<fieldset class="bdtv-designs">
				<legend class="screen-reader-text"><?php esc_html_e( 'Homepage player layout', 'bdtv' ); ?></legend>
				<?php foreach ( bdtv_hero_layouts() as $key => $label ) : ?>
					<label class="bdtv-design">
						<input type="radio" name="bdtv_hero_layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( bdtv_hero_layout(), $key ); ?>>
						<strong><?php echo esc_html( $label ); ?></strong>
						<span class="bdtv-layout-preview bdtv-layout-preview--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
							<?php if ( 'grid' === $key ) : ?>
								<i></i><i></i><i></i><i class="v"></i>
							<?php elseif ( 'queue' === $key ) : ?>
								<i class="v"></i><i class="q"></i><i class="q"></i><i class="q"></i><i></i>
							<?php else : ?>
								<i class="v"></i><i></i><i></i>
							<?php endif; ?>
						</span>
						<span>
							<?php
							$hints = array(
								'grid'    => __( 'Title and buttons beside the player.', 'bdtv' ),
								'stacked' => __( 'A wide player with the title, description and buttons centred beneath it.', 'bdtv' ),
								'queue'   => __( 'The player with its title below and an Up Next list of the latest uploads beside it, like the Channel page.', 'bdtv' ),
							);
							echo esc_html( $hints[ $key ] );
							?>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<h2><?php esc_html_e( 'YouTube', 'bdtv' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bdtv_api"><?php esc_html_e( 'YouTube Data API key', 'bdtv' ); ?></label></th>
					<td>
						<?php if ( defined( 'BDTV_YOUTUBE_API_KEY' ) ) : ?>
							<p><?php esc_html_e( 'Set in wp-config.php (BDTV_YOUTUBE_API_KEY).', 'bdtv' ); ?></p>
						<?php else : ?>
							<input class="regular-text" type="password" autocomplete="off" id="bdtv_api" name="bdtv_api" value="<?php echo esc_attr( get_option( 'bdtv_api', '' ) ); ?>">
							<?php if ( '' === get_option( 'bdtv_api', '' ) && '' !== bdtv_option( 'api_key' ) ) : ?>
								<p class="description"><?php esc_html_e( 'Empty: using the key saved by the old YouTube gallery plugin.', 'bdtv' ); ?></p>
							<?php endif; ?>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_channel_id"><?php esc_html_e( 'YouTube channel ID', 'bdtv' ); ?></label></th>
					<td><input class="regular-text" id="bdtv_channel_id" name="bdtv_channel_id" value="<?php echo esc_attr( bdtv_option( 'channel_id' ) ); ?>"></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Market strip', 'bdtv' ); ?></h2>
			<p><?php esc_html_e( 'Each figure shows only when it has a value. Start a change with + or - to colour it green or red; any other text (e.g. HOLD) shows in gold.', 'bdtv' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'CBN MPR', 'bdtv' ); ?></th>
					<td>
						<input name="bdtv_market[mpr_value]" value="<?php echo esc_attr( $market['mpr_value'] ); ?>" placeholder="27.50%" aria-label="<?php esc_attr_e( 'CBN MPR value', 'bdtv' ); ?>">
						<input name="bdtv_market[mpr_change]" value="<?php echo esc_attr( $market['mpr_change'] ); ?>" placeholder="HOLD" aria-label="<?php esc_attr_e( 'CBN MPR change', 'bdtv' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'NGX ASI', 'bdtv' ); ?></th>
					<td>
						<input name="bdtv_market[asi_value]" value="<?php echo esc_attr( $market['asi_value'] ); ?>" placeholder="140,250.10" aria-label="<?php esc_attr_e( 'NGX ASI value', 'bdtv' ); ?>">
						<input name="bdtv_market[asi_change]" value="<?php echo esc_attr( $market['asi_change'] ); ?>" placeholder="-0.79%" aria-label="<?php esc_attr_e( 'NGX ASI change', 'bdtv' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Live quotes', 'bdtv' ); ?></th>
					<td><label><input type="checkbox" name="bdtv_market[live]" value="1" <?php checked( $market['live'] ); ?>> <?php esc_html_e( 'Show USD/NGN and Brent (updated every 10 minutes)', 'bdtv' ); ?></label></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Broadcast schedule', 'bdtv' ); ?></h2>
			<p>
				<?php esc_html_e( 'One programme per line, times in WAT:', 'bdtv' ); ?>
				<code>08:00-11:00 | BDTV Breakfast Show | Newspaper Review · Big Story | /programmes/business-morning/</code>
				<br><?php esc_html_e( 'The note and link are optional. Lines that cannot be read are dropped when you save.', 'bdtv' ); ?>
			</p>
			<table class="form-table" role="presentation">
				<?php foreach ( bdtv_schedule_days() as $day => $label ) : ?>
					<tr>
						<th scope="row"><label for="bdtv_schedule_<?php echo esc_attr( $day ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><textarea class="large-text code" rows="5" id="bdtv_schedule_<?php echo esc_attr( $day ); ?>" name="bdtv_schedule[<?php echo esc_attr( $day ); ?>]"><?php echo esc_textarea( $schedule[ $day ] ?? '' ); ?></textarea></td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php esc_html_e( 'Contact and social', 'bdtv' ); ?></h2>
			<?php $details = bdtv_contact_details(); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bdtv_details_email"><?php esc_html_e( 'Public email', 'bdtv' ); ?></label></th>
					<td><input class="regular-text" type="email" id="bdtv_details_email" name="bdtv_contact_details[email]" value="<?php echo esc_attr( $details['email'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_details_phone"><?php esc_html_e( 'Phone number', 'bdtv' ); ?></label></th>
					<td><input class="regular-text" id="bdtv_details_phone" name="bdtv_contact_details[phone]" value="<?php echo esc_attr( $details['phone'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_details_address"><?php esc_html_e( 'Office address', 'bdtv' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="2" id="bdtv_details_address" name="bdtv_contact_details[address]"><?php echo esc_textarea( $details['address'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Shown on the Contact page with a map. Leave a field empty to hide it.', 'bdtv' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bdtv_contact_email"><?php esc_html_e( 'Contact form recipient', 'bdtv' ); ?></label></th>
					<td>
						<input class="regular-text" type="email" id="bdtv_contact_email" name="bdtv_contact_email" value="<?php echo esc_attr( get_option( 'bdtv_contact_email', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Messages are also kept under Messages in the admin menu.', 'bdtv' ); ?></p>
					</td>
				</tr>
				<?php foreach ( bdtv_social_labels() as $network => $label ) : ?>
					<tr>
						<th scope="row"><label for="bdtv_social_<?php echo esc_attr( $network ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><input class="regular-text" type="url" id="bdtv_social_<?php echo esc_attr( $network ); ?>" name="bdtv_social[<?php echo esc_attr( $network ); ?>]" value="<?php echo esc_attr( $social[ $network ] ?? '' ); ?>"<?php echo 'youtube' === $network ? ' placeholder="' . esc_attr__( 'Defaults to the channel above', 'bdtv' ) . '"' : ''; ?>></td>
					</tr>
				<?php endforeach; ?>
			</table>

			<?php submit_button(); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bdtv_flush_cache">
			<?php wp_nonce_field( 'bdtv_flush_cache' ); ?>
			<?php submit_button( __( 'Clear YouTube and market cache', 'bdtv' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_bdtv_flush_cache',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bdtv' ), 403 );
		}
		check_admin_referer( 'bdtv_flush_cache' );
		bdtv_youtube_flush();
		bdtv_cache_flush( BDTV_MARKET_CACHE_PREFIX );
		wp_safe_redirect( admin_url( 'options-general.php?page=bdtv-theme' ) );
		exit;
	}
);
