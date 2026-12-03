<?php
/**
 * The BDTV control room: a top-level admin screen for the theme settings
 * registered in inc/settings.php. One form saves every section; the
 * sections are tabs when JavaScript runs and a single page when not.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_ADMIN_PAGE = 'bdtv-theme';

/**
 * URL of the settings screen.
 *
 * @param string $tab Optional section to open, e.g. "schedule".
 * @return string
 */
function bdtv_settings_url( $tab = '' ) {
	return admin_url( 'admin.php?page=' . BDTV_ADMIN_PAGE ) . ( $tab ? '#' . $tab : '' );
}

/**
 * Whether the current admin screen is the control room.
 *
 * @return bool
 */
function bdtv_is_admin_page() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'toplevel_page_' . BDTV_ADMIN_PAGE === $screen->id;
}

/**
 * Sections of the screen, in order.
 *
 * @return array<string,array{label:string,hint:string,icon:string}>
 */
function bdtv_admin_sections() {
	return array(
		'design'   => array(
			'label' => __( 'Site design', 'bdtv' ),
			'hint'  => __( 'Look and feel', 'bdtv' ),
			'icon'  => 'dashicons-art',
		),
		'player'   => array(
			'label' => __( 'Homepage player', 'bdtv' ),
			'hint'  => __( 'Layouts by screen', 'bdtv' ),
			'icon'  => 'dashicons-video-alt3',
		),
		'youtube'  => array(
			'label' => __( 'YouTube', 'bdtv' ),
			'hint'  => __( 'API and channel', 'bdtv' ),
			'icon'  => 'dashicons-youtube',
		),
		'shorts'   => array(
			'label' => __( 'Shorts', 'bdtv' ),
			'hint'  => __( 'Row and viewer', 'bdtv' ),
			'icon'  => 'dashicons-smartphone',
		),
		'markets'  => array(
			'label' => __( 'Market strip', 'bdtv' ),
			'hint'  => __( 'Ticker tape', 'bdtv' ),
			'icon'  => 'dashicons-chart-line',
		),
		'schedule' => array(
			'label' => __( 'Broadcast schedule', 'bdtv' ),
			'hint'  => __( 'Weekly line-up', 'bdtv' ),
			'icon'  => 'dashicons-calendar-alt',
		),
		'contact'  => array(
			'label' => __( 'Contact and social', 'bdtv' ),
			'hint'  => __( 'Details and profiles', 'bdtv' ),
			'icon'  => 'dashicons-email-alt',
		),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'BDTV Control Room', 'bdtv' ),
			__( 'BDTV', 'bdtv' ),
			'manage_options',
			BDTV_ADMIN_PAGE,
			'bdtv_settings_page',
			'dashicons-video-alt2',
			3
		);
	}
);

// The screen used to live under Settings; keep old links working.
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( 'options-general.php' === $pagenow && BDTV_ADMIN_PAGE === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( bdtv_settings_url() );
			exit;
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_' . BDTV_ADMIN_PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bdtv-admin-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_enqueue_style( 'bdtv-admin', BDTV_URI . '/assets/css/admin.css', array( 'dashicons' ), BDTV_VERSION );
		wp_enqueue_script( 'bdtv-admin', BDTV_URI . '/assets/js/admin.js', array(), BDTV_VERSION, true );
		wp_enqueue_script_module( 'bdtv-ticker-tape', BDTV_TICKER_TAPE_SRC, array(), null );
		wp_localize_script(
			'bdtv-admin',
			'bdtvAdmin',
			array(
				'unsaved' => __( 'You have unsaved changes', 'bdtv' ),
				'saved'   => __( 'All changes saved', 'bdtv' ),
				'show'    => __( 'Show', 'bdtv' ),
				'hide'    => __( 'Hide', 'bdtv' ),
				'empty'   => __( 'No programmes', 'bdtv' ),
				/* translators: %d: number of programmes in a day. */
				'entries' => __( '%d programmes', 'bdtv' ),
				'entry'   => __( '1 programme', 'bdtv' ),
			)
		);
	}
);

// A clean canvas: other plugins' notices and the footer credit stay off this screen.
add_action(
	'in_admin_header',
	function () {
		if ( bdtv_is_admin_page() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'network_admin_notices' );
			remove_all_actions( 'user_admin_notices' );
		}
	},
	1000
);

add_filter(
	'admin_body_class',
	function ( $classes ) {
		return bdtv_is_admin_page() ? $classes . ' bdtv-admin-screen' : $classes;
	}
);

add_filter(
	'admin_footer_text',
	function ( $text ) {
		return bdtv_is_admin_page() ? '' : $text;
	}
);

add_filter(
	'update_footer',
	function ( $text ) {
		return bdtv_is_admin_page() ? '' : $text;
	},
	20
);

/**
 * A figure for the overview, or a dash when it is unknown.
 *
 * @param int|null $number Figure.
 * @return string
 */
function bdtv_admin_figure( $number ) {
	return null === $number ? '—' : bdtv_compact_number( (int) $number );
}

/**
 * Render the control room.
 */
function bdtv_settings_page() {
	$market   = bdtv_market_settings();
	$shorts   = bdtv_shorts_settings();
	$social   = (array) get_option( 'bdtv_social', array() );
	$schedule = (array) get_option( 'bdtv_schedule', array() );
	$details  = bdtv_contact_details();
	$stats    = bdtv_admin_channel_stats();
	$design   = get_option( 'bdtv_design', 'streaming' );
	$designs  = bdtv_designs();
	$layouts  = bdtv_hero_layouts();
	$now      = bdtv_lagos_now();
	$today    = strtolower( $now->format( 'D' ) );
	$messages = bdtv_admin_message_count();

	$tiles = array(
		array(
			'label' => __( 'Subscribers', 'bdtv' ),
			'value' => bdtv_admin_figure( $stats['subscribers'] ?? null ),
			'icon'  => 'dashicons-groups',
		),
		array(
			'label' => __( 'Videos on YouTube', 'bdtv' ),
			'value' => bdtv_admin_figure( $stats['videos'] ?? null ),
			'icon'  => 'dashicons-format-video',
		),
		array(
			'label' => __( 'Total views', 'bdtv' ),
			'value' => bdtv_admin_figure( $stats['views'] ?? null ),
			'icon'  => 'dashicons-visibility',
		),
		array(
			'label' => __( 'Programmes', 'bdtv' ),
			'value' => bdtv_admin_figure( count( bdtv_get_programmes() ) ),
			'icon'  => 'dashicons-playlist-video',
			'url'   => bdtv_page_url( 'programmes' ),
		),
		array(
			'label' => __( 'Messages', 'bdtv' ),
			'value' => bdtv_admin_figure( $messages ),
			'icon'  => 'dashicons-email-alt',
			'url'   => admin_url( 'edit.php?post_type=bdtv_message' ),
		),
	);

	$layout_hints = array(
		'grid'    => __( 'Title and buttons beside the player.', 'bdtv' ),
		'stacked' => __( 'A wide player with the title and buttons centred beneath it.', 'bdtv' ),
		'queue'   => __( 'The player with an Up Next list of the latest uploads beside it.', 'bdtv' ),
	);
	?>
	<div class="wrap bx">
		<h1 class="screen-reader-text"><?php esc_html_e( 'BDTV Control Room', 'bdtv' ); ?></h1>

		<?php if ( isset( $_GET['settings-updated'] ) || isset( $_GET['cache-cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="bx-toast" role="status" data-bx-toast>
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php echo isset( $_GET['cache-cleared'] ) ? esc_html__( 'Cache cleared. Fresh videos load on the next visit.', 'bdtv' ) : esc_html__( 'Settings saved. Your changes are live.', 'bdtv' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			</div>
		<?php endif; ?>

		<?php
		bdtv_admin_hero(
			__( 'Control Room', 'bdtv' ),
			__( 'Everything that shapes the BusinessDay TV website, in one place. Changes go live as soon as you save.', 'bdtv' ),
			sprintf(
				'<a class="bx-btn bx-btn--glass" href="%1$s" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>%2$s</a><button class="bx-btn bx-btn--glass" type="submit" form="bx-flush"><span class="dashicons dashicons-update" aria-hidden="true"></span>%3$s</button>',
				esc_url( home_url( '/' ) ),
				esc_html__( 'View site', 'bdtv' ),
				esc_html__( 'Clear cache', 'bdtv' )
			)
		);
		bdtv_admin_tiles( $tiles );
		?>

		<form class="bx-shell" method="post" action="options.php" data-bx-form>
			<?php settings_fields( 'bdtv' ); ?>

			<nav class="bx-nav" aria-label="<?php esc_attr_e( 'Settings sections', 'bdtv' ); ?>">
				<?php foreach ( bdtv_admin_sections() as $id => $section ) : ?>
					<a class="bx-nav__item" href="#<?php echo esc_attr( $id ); ?>" data-bx-tab="<?php echo esc_attr( $id ); ?>">
						<span class="bx-nav__icon dashicons <?php echo esc_attr( $section['icon'] ); ?>" aria-hidden="true"></span>
						<span class="bx-nav__text">
							<strong><?php echo esc_html( $section['label'] ); ?></strong>
							<small><?php echo esc_html( $section['hint'] ); ?></small>
						</span>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="bx-panels">

				<section class="bx-panel" id="design" data-bx-panel aria-labelledby="bx-design-title">
					<header class="bx-panel__head">
						<h2 id="bx-design-title"><?php esc_html_e( 'Site design', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'Choose the design visitors see. Content, videos and settings are shared, so you can switch at any time. Preview opens the site in that design for you only.', 'bdtv' ); ?></p>
					</header>
					<div class="bx-choices bx-choices--2">
						<?php foreach ( $designs as $key => $item ) : ?>
							<label class="bx-choice">
								<input class="bx-choice__input" type="radio" name="bdtv_design" value="<?php echo esc_attr( $key ); ?>" <?php checked( $design, $key ); ?>>
								<span class="bx-mock bx-mock--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
									<i class="bx-mock__bar"></i>
									<i class="bx-mock__hero"><b></b><b></b><b></b></i>
									<i class="bx-mock__row"><b></b><b></b><b></b><b></b></i>
								</span>
								<span class="bx-choice__body">
									<span class="bx-choice__title"><?php echo esc_html( $item['label'] ); ?><span class="bx-choice__check dashicons dashicons-yes" aria-hidden="true"></span></span>
									<span class="bx-choice__text"><?php echo esc_html( $item['description'] ); ?></span>
									<a class="bx-link" href="<?php echo esc_url( add_query_arg( 'design', $key, home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'bdtv' ); ?><span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span></a>
								</span>
							</label>
						<?php endforeach; ?>
					</div>

					<div class="bx-card bx-festive">
						<span class="bx-festive__art" aria-hidden="true">&#127877;</span>
						<div class="bx-field">
							<span class="bx-label" id="bx-festive-label"><?php esc_html_e( 'Christmas decorations', 'bdtv' ); ?></span>
							<p class="bx-help"><?php esc_html_e( 'A Santa hat on the header logo, Santa peeking over it now and then, and a little snow. Auto shows them from 1 December to 6 January.', 'bdtv' ); ?></p>
						</div>
						<div class="bx-segment" role="radiogroup" aria-labelledby="bx-festive-label">
							<?php foreach ( bdtv_festive_choices() as $key => $label ) : ?>
								<label class="bx-segment__item">
									<input type="radio" name="bdtv_festive" value="<?php echo esc_attr( $key ); ?>" <?php checked( bdtv_festive_setting(), $key ); ?>>
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</section>

				<section class="bx-panel" id="player" data-bx-panel aria-labelledby="bx-player-title">
					<header class="bx-panel__head">
						<h2 id="bx-player-title"><?php esc_html_e( 'Homepage player layout', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'How the live player, its title and buttons are arranged at the top of the homepage. Set one layout for computers and tablets and another for phones.', 'bdtv' ); ?></p>
					</header>
					<h3 class="bx-group-title"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><?php esc_html_e( 'Computers and tablets', 'bdtv' ); ?></h3>
					<p class="bx-group-text"><?php esc_html_e( 'Visitors can switch with the buttons above the player and their choice is remembered; this one is used until they do.', 'bdtv' ); ?></p>
					<div class="bx-choices bx-choices--3">
						<?php foreach ( $layouts as $key => $label ) : ?>
							<label class="bx-choice">
								<input class="bx-choice__input" type="radio" name="bdtv_hero_layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( bdtv_hero_layout(), $key ); ?>>
								<span class="bx-diagram bx-diagram--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
									<i class="v"></i><i class="t"></i><i class="t"></i><i class="b"></i>
									<?php if ( 'queue' === $key ) : ?>
										<i class="q"></i><i class="q"></i><i class="q"></i><i class="q"></i>
									<?php endif; ?>
								</span>
								<span class="bx-choice__body">
									<span class="bx-choice__title"><?php echo esc_html( $label ); ?><span class="bx-choice__check dashicons dashicons-yes" aria-hidden="true"></span></span>
									<span class="bx-choice__text"><?php echo esc_html( $layout_hints[ $key ] ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>

					<h3 class="bx-group-title"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php esc_html_e( 'In the player', 'bdtv' ); ?></h3>
					<label class="bx-card bx-switch-row">
						<span>
							<strong><?php esc_html_e( 'Show views', 'bdtv' ); ?></strong>
							<small><?php esc_html_e( 'How many people are watching a live stream right now, or a video\'s total views, in the bar under the picture. Never shown in the mini player.', 'bdtv' ); ?></small>
						</span>
						<input type="hidden" name="bdtv_show_viewers" value="off">
						<input class="bx-switch" type="checkbox" role="switch" name="bdtv_show_viewers" value="on" <?php checked( bdtv_show_viewers() ); ?>>
					</label>

					<h3 class="bx-group-title"><span class="dashicons dashicons-format-video" aria-hidden="true"></span><?php esc_html_e( 'Mini player', 'bdtv' ); ?></h3>
					<p class="bx-group-text"><?php esc_html_e( 'When a playing video scrolls out of view, keep it playing in a small window in a corner, with buttons to go back to it or close it. Applies to every player on the site. On phones it spans the bottom of the screen.', 'bdtv' ); ?></p>
					<div class="bx-choices bx-choices--3">
						<?php foreach ( bdtv_floating_choices() as $key => $label ) : ?>
							<label class="bx-choice">
								<input class="bx-choice__input" type="radio" name="bdtv_floating_player" value="<?php echo esc_attr( $key ); ?>" <?php checked( bdtv_floating_player(), $key ); ?>>
								<span class="bx-screen bx-screen--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
									<i class="t"></i><i class="t s"></i><i class="t"></i><i class="t s"></i><b class="m"></b>
								</span>
								<span class="bx-choice__body">
									<span class="bx-choice__title"><?php echo esc_html( $label ); ?><span class="bx-choice__check dashicons dashicons-yes" aria-hidden="true"></span></span>
									<span class="bx-choice__text"><?php echo 'off' === $key ? esc_html__( 'The player stays where it is on the page.', 'bdtv' ) : esc_html__( 'The video keeps playing in a corner while visitors read on.', 'bdtv' ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
					<label class="bx-card bx-switch-row">
						<span>
							<strong><?php esc_html_e( 'Keep playing on other pages', 'bdtv' ); ?></strong>
							<small><?php esc_html_e( 'When a visitor opens another page while a video is playing, it carries on in the mini player from the same moment (live streams rejoin live). A page with its own player of the same video picks up where it left off.', 'bdtv' ); ?></small>
						</span>
						<input type="hidden" name="bdtv_mini_persist" value="off">
						<input class="bx-switch" type="checkbox" role="switch" name="bdtv_mini_persist" value="on" <?php checked( bdtv_mini_persist() ); ?>>
					</label>

					<h3 class="bx-group-title"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><?php esc_html_e( 'Phones', 'bdtv' ); ?></h3>
					<p class="bx-group-text"><?php esc_html_e( 'Screens under 768px wide. The switch is hidden on phones, so everyone sees this layout.', 'bdtv' ); ?></p>
					<div class="bx-choices bx-choices--3">
						<?php
						$phone_layouts = array(
							'grid'    => array( __( 'Player, then text', 'bdtv' ), __( 'Title, description and buttons left-aligned under the player.', 'bdtv' ) ),
							'stacked' => array( __( 'Player, then centred text', 'bdtv' ), __( 'Title, description and buttons centred under the player.', 'bdtv' ) ),
							'queue'   => array( __( 'Player with Up Next', 'bdtv' ), __( 'The player and its title, then the Up Next list of latest uploads.', 'bdtv' ) ),
						);
						foreach ( $phone_layouts as $key => $phone ) :
							?>
							<label class="bx-choice">
								<input class="bx-choice__input" type="radio" name="bdtv_hero_layout_mobile" value="<?php echo esc_attr( $key ); ?>" <?php checked( bdtv_hero_layout_mobile(), $key ); ?>>
								<span class="bx-phone-stage" aria-hidden="true">
									<span class="bx-phone bx-phone--<?php echo esc_attr( $key ); ?>">
										<i class="v"></i><i class="t"></i><i class="t s"></i><i class="b"></i>
										<?php if ( 'queue' === $key ) : ?>
											<i class="q"></i><i class="q"></i><i class="q"></i>
										<?php endif; ?>
									</span>
								</span>
								<span class="bx-choice__body">
									<span class="bx-choice__title"><?php echo esc_html( $phone[0] ); ?><span class="bx-choice__check dashicons dashicons-yes" aria-hidden="true"></span></span>
									<span class="bx-choice__text"><?php echo esc_html( $phone[1] ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="bx-panel" id="youtube" data-bx-panel aria-labelledby="bx-youtube-title">
					<header class="bx-panel__head">
						<h2 id="bx-youtube-title"><?php esc_html_e( 'YouTube', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'Every video, playlist and live broadcast on the site comes from this channel. Saving a new key or channel refreshes the videos.', 'bdtv' ); ?></p>
					</header>
					<div class="bx-card">
						<div class="bx-field">
							<label class="bx-label" for="bdtv_api"><?php esc_html_e( 'YouTube Data API key', 'bdtv' ); ?></label>
							<?php if ( defined( 'BDTV_YOUTUBE_API_KEY' ) ) : ?>
								<p class="bx-note"><span class="dashicons dashicons-lock" aria-hidden="true"></span><?php esc_html_e( 'Set in wp-config.php (BDTV_YOUTUBE_API_KEY).', 'bdtv' ); ?></p>
							<?php else : ?>
								<div class="bx-input-group">
									<input class="bx-input bx-input--mono" type="password" autocomplete="off" spellcheck="false" id="bdtv_api" name="bdtv_api" value="<?php echo esc_attr( get_option( 'bdtv_api', '' ) ); ?>" placeholder="AIza…">
									<button class="bx-btn bx-btn--ghost" type="button" data-bx-reveal="bdtv_api"><?php esc_html_e( 'Show', 'bdtv' ); ?></button>
								</div>
								<?php if ( '' === get_option( 'bdtv_api', '' ) && '' !== bdtv_option( 'api_key' ) ) : ?>
									<p class="bx-help"><?php esc_html_e( 'Empty: using the key saved by the old YouTube gallery plugin.', 'bdtv' ); ?></p>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="bx-field">
							<label class="bx-label" for="bdtv_channel_id"><?php esc_html_e( 'Channel ID', 'bdtv' ); ?></label>
							<div class="bx-input-group">
								<input class="bx-input bx-input--mono" id="bdtv_channel_id" name="bdtv_channel_id" spellcheck="false" value="<?php echo esc_attr( bdtv_option( 'channel_id' ) ); ?>">
								<a class="bx-btn bx-btn--ghost" href="<?php echo esc_url( 'https://www.youtube.com/channel/' . bdtv_option( 'channel_id' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'bdtv' ); ?><span class="dashicons dashicons-external" aria-hidden="true"></span></a>
							</div>
						</div>
						<div class="bx-callout<?php echo $stats ? ' is-ok' : ' is-warn'; ?>">
							<span class="dashicons <?php echo $stats ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>" aria-hidden="true"></span>
							<?php if ( $stats ) : ?>
								<?php /* translators: 1: number of videos, 2: year the channel started. */ ?>
								<p><?php echo esc_html( sprintf( __( 'Connected. %1$s videos on the channel since %2$s.', 'bdtv' ), number_format_i18n( $stats['videos'] ), $stats['since'] ) ); ?></p>
							<?php else : ?>
								<p><?php esc_html_e( 'The channel could not be reached. Check the API key and channel ID, then save.', 'bdtv' ); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</section>

				<section class="bx-panel" id="shorts" data-bx-panel aria-labelledby="bx-shorts-title">
					<header class="bx-panel__head">
						<h2 id="bx-shorts-title"><?php esc_html_e( 'Shorts', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'The channel\'s YouTube Shorts: a row of portrait cards on the homepage, a Shorts page with every one, and a full-screen viewer that visitors swipe or scroll through. Shorts are always kept out of Latest and the homepage player.', 'bdtv' ); ?></p>
					</header>
					<label class="bx-card bx-switch-row">
						<span>
							<strong><?php esc_html_e( 'Show Shorts', 'bdtv' ); ?></strong>
							<small>
								<?php
								$short_list = bdtv_get_shorts();
								echo esc_html(
									$short_list
										/* translators: 1: number of Shorts, 2: date of the newest. */
										? sprintf( _n( '%1$s Short on the channel, the newest from %2$s. Off hides the row, the Shorts page and its menu link.', '%1$s Shorts on the channel, the newest from %2$s. Off hides the row, the Shorts page and its menu link.', count( $short_list ), 'bdtv' ), number_format_i18n( count( $short_list ) ), bdtv_date_short( $short_list[0]['published'] ) )
										: __( 'No Shorts found on the channel yet. Off hides the row, the Shorts page and its menu link.', 'bdtv' )
								);
								?>
							</small>
						</span>
						<input class="bx-switch" type="checkbox" role="switch" name="bdtv_shorts[enabled]" value="1" <?php checked( $shorts['enabled'] ); ?>>
					</label>

					<h3 class="bx-group-title"><span class="dashicons dashicons-layout" aria-hidden="true"></span><?php esc_html_e( 'Place on the homepage', 'bdtv' ); ?></h3>
					<div class="bx-choices bx-choices--3">
						<?php
						$position_hints = array(
							'latest'     => __( 'Straight after the latest videos, before the programme sections.', 'bdtv' ),
							'programmes' => __( 'After the programme sections, before the full line-up.', 'bdtv' ),
							'footer'     => __( 'Last on the page, just above the footer.', 'bdtv' ),
						);
						foreach ( bdtv_shorts_positions() as $key => $label ) :
							?>
							<label class="bx-choice">
								<input class="bx-choice__input" type="radio" name="bdtv_shorts[position]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $shorts['position'], $key ); ?>>
								<span class="bx-page bx-page--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
									<i class="h"></i><i class="r"></i><b class="s"></b><i class="r"></i><i class="r"></i><i class="f"></i>
								</span>
								<span class="bx-choice__body">
									<span class="bx-choice__title"><?php echo esc_html( $label ); ?><span class="bx-choice__check dashicons dashicons-yes" aria-hidden="true"></span></span>
									<span class="bx-choice__text"><?php echo esc_html( $position_hints[ $key ] ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>

					<div class="bx-card bx-grid-2">
						<div class="bx-field">
							<span class="bx-label" id="bx-shorts-order"><?php esc_html_e( 'Homepage order', 'bdtv' ); ?></span>
							<div class="bx-segment" role="radiogroup" aria-labelledby="bx-shorts-order">
								<?php foreach ( bdtv_shorts_orders() as $key => $label ) : ?>
									<label class="bx-segment__item">
										<input type="radio" name="bdtv_shorts[order]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $shorts['order'], $key ); ?>>
										<span><?php echo esc_html( $label ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="bx-help"><?php esc_html_e( 'Most viewed keeps the row strong between uploads. The Shorts page always lists the newest first.', 'bdtv' ); ?></p>
						</div>
						<div class="bx-field">
							<label class="bx-label" for="bdtv_shorts_count"><?php esc_html_e( 'Shorts in the row', 'bdtv' ); ?></label>
							<select class="bx-input" id="bdtv_shorts_count" name="bdtv_shorts[count]">
								<?php foreach ( array( 6, 8, 10, 12, 16, 20, 24 ) as $count ) : ?>
									<option value="<?php echo esc_attr( (string) $count ); ?>" <?php selected( $shorts['count'], $count ); ?>><?php echo esc_html( number_format_i18n( $count ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="bx-help">
								<?php
								printf(
									/* translators: %s: link to the Shorts page. */
									esc_html__( 'The rest are on the %s.', 'bdtv' ),
									'<a href="' . esc_url( bdtv_shorts_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Shorts page', 'bdtv' ) . '</a>'
								);
								?>
							</p>
						</div>
					</div>
				</section>

				<section class="bx-panel" id="markets" data-bx-panel aria-labelledby="bx-markets-title">
					<header class="bx-panel__head">
						<h2 id="bx-markets-title"><?php esc_html_e( 'Market strip', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'The ticker tape across the top of every page: live prices from TradingView, which updates them itself. Hovering a symbol shows its chart.', 'bdtv' ); ?></p>
					</header>
					<label class="bx-card bx-switch-row">
						<span>
							<strong><?php esc_html_e( 'Show the ticker tape', 'bdtv' ); ?></strong>
							<small><?php esc_html_e( 'Loads TradingView\'s widget on every page.', 'bdtv' ); ?></small>
						</span>
						<input class="bx-switch" type="checkbox" role="switch" name="bdtv_market[enabled]" value="1" <?php checked( $market['enabled'] ); ?>>
					</label>
					<div class="bx-card">
						<div class="bx-field">
							<label class="bx-label" for="bdtv_market_symbols"><?php esc_html_e( 'Symbols', 'bdtv' ); ?></label>
							<textarea class="bx-input bx-input--mono" rows="5" spellcheck="false" id="bdtv_market_symbols" name="bdtv_market[symbols]"><?php echo esc_textarea( str_replace( ',', ', ', $market['symbols'] ) ); ?></textarea>
							<p class="bx-help">
								<?php esc_html_e( 'EXCHANGE:SYMBOL, separated by commas, in the order they scroll. NGX stocks use NSENG, e.g. NSENG:MTNN. Find others on tradingview.com. Leave it empty to restore the default list.', 'bdtv' ); ?>
							</p>
						</div>
						<div class="bx-tape" aria-label="<?php esc_attr_e( 'Preview', 'bdtv' ); ?>">
							<span class="bx-checks__title"><?php esc_html_e( 'Preview', 'bdtv' ); ?></span>
							<tv-ticker-tape symbols="<?php echo esc_attr( $market['symbols'] ); ?>" item-size="compact" show-hover transparent theme="dark"></tv-ticker-tape>
						</div>
					</div>
				</section>

				<section class="bx-panel" id="schedule" data-bx-panel aria-labelledby="bx-schedule-title">
					<header class="bx-panel__head">
						<h2 id="bx-schedule-title"><?php esc_html_e( 'Broadcast schedule', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'Drives Today on BDTV, the On Air badge and the Schedule page. One programme per line, times in WAT. The note and link are optional; lines that cannot be read are dropped when you save.', 'bdtv' ); ?></p>
					</header>
					<div class="bx-format">
						<span class="bx-format__label"><?php esc_html_e( 'Format', 'bdtv' ); ?></span>
						<code><b>08:00-11:00</b> | <b>BDTV Breakfast Show</b> | <i>Newspaper Review · Big Story</i> | <i>/programmes/business-morning/</i></code>
					</div>
					<div class="bx-card bx-days" data-bx-days>
						<div class="bx-days__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Days', 'bdtv' ); ?>">
							<?php foreach ( bdtv_schedule_days() as $day => $label ) : ?>
								<?php $count = count( array_filter( preg_split( '/\R/', (string) ( $schedule[ $day ] ?? '' ) ) ) ); ?>
								<button class="bx-day<?php echo $day === $today ? ' is-today' : ''; ?>" type="button" role="tab" id="bx-day-<?php echo esc_attr( $day ); ?>" aria-controls="bx-day-panel-<?php echo esc_attr( $day ); ?>" aria-selected="<?php echo $day === $today ? 'true' : 'false'; ?>" data-bx-day="<?php echo esc_attr( $day ); ?>">
									<span class="bx-day__name"><?php echo esc_html( $label ); ?></span>
									<span class="bx-day__count" data-bx-day-count><?php echo esc_html( $count ? sprintf( /* translators: %d: number of programmes. */ _n( '%d programme', '%d programmes', $count, 'bdtv' ), $count ) : __( 'No programmes', 'bdtv' ) ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
						<?php foreach ( bdtv_schedule_days() as $day => $label ) : ?>
							<div class="bx-days__panel" role="tabpanel" id="bx-day-panel-<?php echo esc_attr( $day ); ?>" aria-labelledby="bx-day-<?php echo esc_attr( $day ); ?>" data-bx-day-panel="<?php echo esc_attr( $day ); ?>">
								<label class="bx-label" for="bdtv_schedule_<?php echo esc_attr( $day ); ?>">
									<?php echo esc_html( $label ); ?>
									<?php if ( $day === $today ) : ?>
										<span class="bx-pill"><?php esc_html_e( 'Today', 'bdtv' ); ?></span>
									<?php endif; ?>
								</label>
								<textarea class="bx-input bx-input--code" rows="12" spellcheck="false" id="bdtv_schedule_<?php echo esc_attr( $day ); ?>" name="bdtv_schedule[<?php echo esc_attr( $day ); ?>]"><?php echo esc_textarea( $schedule[ $day ] ?? '' ); ?></textarea>
							</div>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="bx-panel" id="contact" data-bx-panel aria-labelledby="bx-contact-title">
					<header class="bx-panel__head">
						<h2 id="bx-contact-title"><?php esc_html_e( 'Contact and social', 'bdtv' ); ?></h2>
						<p><?php esc_html_e( 'Shown on the Contact page, with a map for the address, and in the footer. Leave a field empty to hide it.', 'bdtv' ); ?></p>
					</header>
					<div class="bx-card">
						<h3 class="bx-card__title"><?php esc_html_e( 'Public details', 'bdtv' ); ?></h3>
						<div class="bx-row">
							<div class="bx-field">
								<label class="bx-label" for="bdtv_details_email"><?php esc_html_e( 'Public email', 'bdtv' ); ?></label>
								<input class="bx-input" type="email" id="bdtv_details_email" name="bdtv_contact_details[email]" value="<?php echo esc_attr( $details['email'] ); ?>">
							</div>
							<div class="bx-field">
								<label class="bx-label" for="bdtv_details_phone"><?php esc_html_e( 'Phone number', 'bdtv' ); ?></label>
								<input class="bx-input" id="bdtv_details_phone" name="bdtv_contact_details[phone]" value="<?php echo esc_attr( $details['phone'] ); ?>">
							</div>
						</div>
						<div class="bx-field">
							<label class="bx-label" for="bdtv_details_address"><?php esc_html_e( 'Office address', 'bdtv' ); ?></label>
							<textarea class="bx-input" rows="2" id="bdtv_details_address" name="bdtv_contact_details[address]"><?php echo esc_textarea( $details['address'] ); ?></textarea>
						</div>
						<div class="bx-field">
							<label class="bx-label" for="bdtv_contact_email"><?php esc_html_e( 'Contact form recipient', 'bdtv' ); ?></label>
							<input class="bx-input" type="email" id="bdtv_contact_email" name="bdtv_contact_email" value="<?php echo esc_attr( get_option( 'bdtv_contact_email', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
							<p class="bx-help"><?php esc_html_e( 'Messages are also kept under Messages in the admin menu.', 'bdtv' ); ?></p>
						</div>
					</div>
					<div class="bx-card">
						<h3 class="bx-card__title"><?php esc_html_e( 'Social profiles', 'bdtv' ); ?></h3>
						<?php
						$social_icons = array(
							'facebook'  => 'dashicons-facebook-alt',
							'x'         => 'dashicons-twitter',
							'instagram' => 'dashicons-instagram',
							'linkedin'  => 'dashicons-linkedin',
							'youtube'   => 'dashicons-youtube',
						);
						?>
						<div class="bx-social">
							<?php foreach ( bdtv_social_labels() as $network => $label ) : ?>
								<div class="bx-field">
									<label class="bx-label" for="bdtv_social_<?php echo esc_attr( $network ); ?>"><?php echo esc_html( $label ); ?></label>
									<div class="bx-input-icon">
										<span class="dashicons <?php echo esc_attr( $social_icons[ $network ] ); ?>" aria-hidden="true"></span>
										<input class="bx-input" type="url" id="bdtv_social_<?php echo esc_attr( $network ); ?>" name="bdtv_social[<?php echo esc_attr( $network ); ?>]" value="<?php echo esc_attr( $social[ $network ] ?? '' ); ?>" placeholder="<?php echo 'youtube' === $network ? esc_attr__( 'Defaults to the channel', 'bdtv' ) : 'https://'; ?>">
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</section>

				<div class="bx-savebar" data-bx-savebar>
					<span class="bx-savebar__state" data-bx-state><span class="bx-savebar__dot" aria-hidden="true"></span><span data-bx-state-text><?php esc_html_e( 'All changes saved', 'bdtv' ); ?></span></span>
					<button class="bx-btn bx-btn--primary" type="submit"><?php esc_html_e( 'Save changes', 'bdtv' ); ?></button>
				</div>
			</div>
		</form>

		<form id="bx-flush" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
			<input type="hidden" name="action" value="bdtv_flush_cache">
			<?php wp_nonce_field( 'bdtv_flush_cache' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Messages received through the contact form.
 *
 * @return int
 */
function bdtv_admin_message_count() {
	$counts = wp_count_posts( 'bdtv_message' );
	return (int) ( $counts->publish ?? 0 ) + (int) ( $counts->private ?? 0 );
}

/**
 * Channel figures for the admin, or null without a key or connection.
 *
 * @return array|null
 */
function bdtv_admin_channel_stats() {
	return '' !== bdtv_option( 'api_key' ) ? bdtv_get_channel_stats() : null;
}

/**
 * The dark header shared by the Dashboard and the control room: brand,
 * greeting on Lagos time, actions and on-air / YouTube / design status.
 *
 * @param string $tag     Label beside the logo.
 * @param string $lede    Line under the greeting.
 * @param string $actions Button markup, already escaped.
 */
function bdtv_admin_hero( $tag, $lede, $actions ) {
	$now     = bdtv_lagos_now();
	$hour    = (int) $now->format( 'G' );
	$on_air  = bdtv_schedule_on_air();
	$stats   = bdtv_admin_channel_stats();
	$designs = bdtv_designs();
	$design  = get_option( 'bdtv_design', 'streaming' );

	if ( $hour < 12 ) {
		$greeting = __( 'Good morning', 'bdtv' );
	} elseif ( $hour < 17 ) {
		$greeting = __( 'Good afternoon', 'bdtv' );
	} else {
		$greeting = __( 'Good evening', 'bdtv' );
	}
	$greeting .= ', ' . wp_get_current_user()->display_name;
	?>
	<header class="bx-hero">
		<div class="bx-hero__glow" aria-hidden="true"></div>
		<div class="bx-hero__top">
			<div class="bx-hero__brand">
				<?php bdtv_logo( 'bx-hero__logo' ); ?>
				<span class="bx-hero__tag"><?php echo esc_html( $tag ); ?></span>
			</div>
			<div class="bx-hero__actions">
				<?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller. ?>
			</div>
		</div>

		<div class="bx-hero__body">
			<div>
				<p class="bx-hero__eyebrow"><?php echo esc_html( $now->format( 'l, j F' ) ); ?> · <?php echo esc_html( $now->format( 'H:i' ) ); ?> WAT</p>
				<h2 class="bx-hero__title"><?php echo esc_html( $greeting ); ?></h2>
				<p class="bx-hero__lede"><?php echo esc_html( $lede ); ?></p>
			</div>
			<div class="bx-hero__status">
				<div class="bx-status<?php echo $on_air ? ' is-live' : ''; ?>">
					<span class="bx-status__dot" aria-hidden="true"></span>
					<span>
						<small><?php echo $on_air ? esc_html__( 'On air now', 'bdtv' ) : esc_html__( 'Off air', 'bdtv' ); ?></small>
						<strong><?php echo $on_air ? esc_html( $on_air['title'] ) : esc_html__( 'Nothing scheduled', 'bdtv' ); ?></strong>
					</span>
				</div>
				<div class="bx-status<?php echo $stats ? ' is-ok' : ' is-warn'; ?>">
					<span class="bx-status__dot" aria-hidden="true"></span>
					<span>
						<small><?php esc_html_e( 'YouTube', 'bdtv' ); ?></small>
						<strong><?php echo $stats ? esc_html__( 'Connected', 'bdtv' ) : esc_html__( 'Not connected', 'bdtv' ); ?></strong>
					</span>
				</div>
				<div class="bx-status is-ok">
					<span class="bx-status__dot" aria-hidden="true"></span>
					<span>
						<small><?php esc_html_e( 'Design', 'bdtv' ); ?></small>
						<strong><?php echo esc_html( $designs[ $design ]['label'] ?? '' ); ?></strong>
					</span>
				</div>
			</div>
		</div>
	</header>
	<?php
}

/**
 * Row of figure tiles.
 *
 * @param array[] $tiles Each { label, value, icon, url? }.
 */
function bdtv_admin_tiles( $tiles ) {
	?>
	<ul class="bx-tiles">
		<?php foreach ( $tiles as $tile ) : ?>
			<li class="bx-tile">
				<span class="bx-tile__icon dashicons <?php echo esc_attr( $tile['icon'] ); ?>" aria-hidden="true"></span>
				<strong class="bx-tile__value"><?php echo esc_html( $tile['value'] ); ?></strong>
				<span class="bx-tile__label">
					<?php if ( ! empty( $tile['url'] ) ) : ?>
						<a href="<?php echo esc_url( $tile['url'] ); ?>"><?php echo esc_html( $tile['label'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $tile['label'] ); ?>
					<?php endif; ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
