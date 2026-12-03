<?php
/**
 * Site designs: Premium Streaming and Financial Newsroom.
 *
 * The live design is chosen in Settings → BDTV. Administrators can
 * preview the other one with ?design=streaming|newsroom (remembered in a
 * cookie until they exit), from the bar shown at the bottom of the page.
 *
 * Each design has its own header, homepage and footer under designs/,
 * its own daisyUI themes ({prefix}-light|warm|dark) and its own fonts.
 * Other templates are shared and styled per design via the body class.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_DESIGN_COOKIE = 'bdtv_design_preview';

/**
 * Available designs.
 *
 * @return array<string,array{label:string,prefix:string,mode:string,description:string}>
 */
function bdtv_designs() {
	return array(
		'streaming' => array(
			'label'       => __( 'Premium Streaming', 'bdtv' ),
			'prefix'      => 'stream',
			'mode'        => 'dark',
			'description' => __( 'Cinematic and video-first: a wide live player with rows of episodes per programme, like a streaming app. Starts in dark mode.', 'bdtv' ),
		),
		'newsroom'  => array(
			'label'       => __( 'Financial Newsroom', 'bdtv' ),
			'prefix'      => 'news',
			'mode'        => 'light',
			'description' => __( 'Authoritative and information-rich: a newspaper masthead, serif headlines, ruled columns and a dense story grid. Starts in light mode.', 'bdtv' ),
		),
	);
}

/**
 * The design in use for this request.
 *
 * @return string streaming|newsroom
 */
function bdtv_design() {
	static $design = null;
	if ( null !== $design ) {
		return $design;
	}
	$designs = bdtv_designs();
	$design  = (string) get_option( 'bdtv_design', 'streaming' );
	if ( ! isset( $designs[ $design ] ) ) {
		$design = 'streaming';
	}
	$preview = bdtv_design_preview();
	if ( $preview ) {
		$design = $preview;
	}
	return $design;
}

/**
 * The design an administrator is previewing, or ''.
 *
 * @return string
 */
function bdtv_design_preview() {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch for admins.
	$requested = sanitize_key( wp_unslash( $_GET['design'] ?? ( $_COOKIE[ BDTV_DESIGN_COOKIE ] ?? '' ) ) );
	return isset( bdtv_designs()[ $requested ] ) && get_option( 'bdtv_design', 'streaming' ) !== $requested ? $requested : '';
}

// Remember (or clear) an admin's preview choice.
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['design'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$requested = sanitize_key( wp_unslash( $_GET['design'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$live      = (string) get_option( 'bdtv_design', 'streaming' );
		$expires   = isset( bdtv_designs()[ $requested ] ) && $requested !== $live ? time() + DAY_IN_SECONDS : time() - HOUR_IN_SECONDS;
		setcookie( BDTV_DESIGN_COOKIE, $requested, $expires, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}
);

/**
 * Theme name prefix for the current design, e.g. stream.
 *
 * @return string
 */
function bdtv_design_prefix() {
	return bdtv_designs()[ bdtv_design() ]['prefix'];
}

/**
 * The dark theme for always-dark areas (player, market strip, footer).
 *
 * @return string
 */
function bdtv_dark_theme() {
	return bdtv_design_prefix() . '-dark';
}

/**
 * Load a part from the current design's folder.
 *
 * @param string $name Part name, e.g. home.
 * @param array  $args Arguments.
 */
function bdtv_design_part( $name, $args = array() ) {
	get_template_part( 'designs/' . bdtv_design() . '/' . $name, null, $args );
}

/**
 * Homepage player layout: grid (text beside the player), stacked
 * (player, then centred text) or queue (player with an Up Next list).
 *
 * @return array<string,string> Layout => label.
 */
function bdtv_hero_layouts() {
	return array(
		'grid'    => __( 'Side by side', 'bdtv' ),
		'stacked' => __( 'Stacked & centred', 'bdtv' ),
		'queue'   => __( 'Player with Up Next', 'bdtv' ),
	);
}

/**
 * The default homepage player layout (Settings → BDTV). Visitors can
 * switch on the homepage; their choice is kept in their browser.
 *
 * @return string grid|stacked|queue
 */
function bdtv_hero_layout() {
	$layout = (string) get_option( 'bdtv_hero_layout', 'grid' );
	return isset( bdtv_hero_layouts()[ $layout ] ) ? $layout : 'grid';
}

/**
 * Where the mini player docks when a playing video scrolls out of view.
 *
 * @return array<string,string> Choice => label.
 */
function bdtv_floating_choices() {
	return array(
		'right' => __( 'Bottom right', 'bdtv' ),
		'left'  => __( 'Bottom left', 'bdtv' ),
		'off'   => __( 'Off', 'bdtv' ),
	);
}

/**
 * The mini player setting (Settings → BDTV).
 *
 * @return string right|left|off
 */
function bdtv_floating_player() {
	$choice = (string) get_option( 'bdtv_floating_player', 'right' );
	return isset( bdtv_floating_choices()[ $choice ] ) ? $choice : 'right';
}

/**
 * Whether the mini player carries on when a visitor opens another page.
 *
 * @return bool
 */
function bdtv_mini_persist() {
	return 'off' !== get_option( 'bdtv_mini_persist', 'on' );
}

/**
 * Whether the player's control bar shows how many are watching a live
 * stream, or a video's views (inc/viewers.php).
 *
 * @return bool
 */
function bdtv_show_viewers() {
	return 'off' !== get_option( 'bdtv_show_viewers', 'on' );
}

/**
 * The homepage player layout on phones (under 768px wide), where the
 * switch is hidden; set separately in Settings → BDTV.
 *
 * @return string grid|stacked|queue
 */
function bdtv_hero_layout_mobile() {
	$layout = (string) get_option( 'bdtv_hero_layout_mobile', 'grid' );
	return isset( bdtv_hero_layouts()[ $layout ] ) ? $layout : 'grid';
}

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'design-' . bdtv_design();
		return $classes;
	}
);

/**
 * Google Fonts for the current design.
 *
 * @return string
 */
function bdtv_fonts_url() {
	$families = 'newsroom' === bdtv_design()
		? 'family=Inter:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=Spline+Sans+Mono:wght@500'
		: 'family=Inter:wght@400;500;600;700;800&family=Spline+Sans+Mono:wght@500';
	return 'https://fonts.googleapis.com/css2?' . $families . '&display=swap';
}

// Admin bar at the bottom of the page while previewing a design.
add_action(
	'wp_footer',
	function () {
		$preview = bdtv_design_preview();
		if ( ! $preview ) {
			return;
		}
		$designs = bdtv_designs();
		$live    = (string) get_option( 'bdtv_design', 'streaming' );
		$publish = wp_nonce_url( admin_url( 'admin-post.php?action=bdtv_publish_design&design=' . $preview ), 'bdtv_publish_design' );
		?>
		<div class="design-preview" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" role="region" aria-label="<?php esc_attr_e( 'Design preview', 'bdtv' ); ?>">
			<span>
				<?php
				/* translators: 1: previewed design, 2: live design. */
				printf( esc_html__( 'Previewing %1$s. Visitors see %2$s.', 'bdtv' ), '<strong>' . esc_html( $designs[ $preview ]['label'] ) . '</strong>', esc_html( $designs[ $live ]['label'] ) );
				?>
			</span>
			<a class="btn btn-sm btn-primary" href="<?php echo esc_url( $publish ); ?>"><?php esc_html_e( 'Make this the live design', 'bdtv' ); ?></a>
			<a class="btn btn-sm btn-ghost" href="<?php echo esc_url( add_query_arg( 'design', 'exit' ) ); ?>"><?php esc_html_e( 'Exit preview', 'bdtv' ); ?></a>
		</div>
		<?php
	}
);

add_action(
	'admin_post_bdtv_publish_design',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bdtv' ), 403 );
		}
		check_admin_referer( 'bdtv_publish_design' );
		$design = sanitize_key( wp_unslash( $_GET['design'] ?? '' ) );
		if ( isset( bdtv_designs()[ $design ] ) ) {
			update_option( 'bdtv_design', $design );
		}
		setcookie( BDTV_DESIGN_COOKIE, '', time() - HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		wp_safe_redirect( wp_get_referer() ? remove_query_arg( 'design', wp_get_referer() ) : home_url( '/' ) );
		exit;
	}
);
