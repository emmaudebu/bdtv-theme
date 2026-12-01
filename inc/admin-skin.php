<?php
/**
 * The BDTV look across wp-admin and the login screen: a BusinessDay
 * colour scheme (the default for everyone), a skin for the core screens,
 * a branded Dashboard header and a branded login page.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

const BDTV_ADMIN_SCHEME = 'bdtv';

add_action(
	'admin_init',
	function () {
		wp_admin_css_color(
			BDTV_ADMIN_SCHEME,
			__( 'BusinessDay', 'bdtv' ),
			BDTV_URI . '/assets/css/admin-colors' . ( is_rtl() ? '-rtl' : '' ) . '.css',
			array( '#0d1017', '#1c212c', '#d7102c', '#ff8a9b' ),
			array(
				'base'    => '#aab0bc',
				'focus'   => '#fff',
				'current' => '#fff',
			)
		);
	}
);

// BusinessDay is the scheme for anyone still on WordPress's default; a
// scheme someone picked under Profile is kept.
add_filter(
	'get_user_option_admin_color',
	function ( $scheme ) {
		return ( ! $scheme || 'modern' === $scheme || 'fresh' === $scheme ) ? BDTV_ADMIN_SCHEME : $scheme;
	}
);

// The block editor picks its accent from a fixed list of core schemes and
// falls back to blue for any other. On editor screens, mark the page as
// Midnight (core's red) ahead of BusinessDay so the editor turns red too.
add_action(
	'in_admin_header',
	function () {
		$screen = get_current_screen();
		if ( BDTV_ADMIN_SCHEME === get_user_option( 'admin_color' ) && $screen && $screen->is_block_editor() ) {
			echo "<script>document.body.className=document.body.className.replace(' admin-color-bdtv',' admin-color-midnight admin-color-bdtv');</script>\n";
		}
	},
	0
);

/**
 * Google Fonts used by the admin and login screens.
 *
 * @return string
 */
function bdtv_admin_fonts_url() {
	return 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		wp_enqueue_style( 'bdtv-admin-fonts', bdtv_admin_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_enqueue_style( 'bdtv-admin-skin', BDTV_URI . '/assets/css/admin-skin.css', array( 'colors', 'bdtv-admin-fonts' ), BDTV_VERSION );
		if ( 'index.php' === $hook ) {
			wp_enqueue_style( 'bdtv-admin', BDTV_URI . '/assets/css/admin.css', array( 'bdtv-admin-skin' ), BDTV_VERSION );
		}
	}
);

/* Login */

add_action(
	'login_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bdtv-admin-fonts', bdtv_admin_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_enqueue_style( 'bdtv-login', BDTV_URI . '/assets/css/login.css', array( 'login', 'bdtv-admin-fonts' ), BDTV_VERSION );
		wp_add_inline_style( 'bdtv-login', sprintf( '.login h1 a{background-image:url("%s")}', esc_url( BDTV_URI . '/assets/img/bdtv-logo.png' ) ) );
	}
);

add_filter(
	'login_headerurl',
	function () {
		return home_url( '/' );
	}
);

add_filter(
	'login_headertext',
	function () {
		return get_bloginfo( 'name' );
	}
);

add_action(
	'login_footer',
	function () {
		printf( '<p class="bdtv-login-credit">%s</p>', esc_html( get_bloginfo( 'name' ) . ' · ' . __( 'Control Room', 'bdtv' ) ) );
	}
);

/* Dashboard: a branded header with figures and shortcuts in place of the welcome panel */

add_action(
	'wp_dashboard_setup',
	function () {
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
		add_action( 'all_admin_notices', 'bdtv_dashboard_header', 1 );
		wp_add_dashboard_widget( 'bdtv_dashboard_uploads', __( 'Latest on YouTube', 'bdtv' ), 'bdtv_dashboard_uploads' );
		wp_add_dashboard_widget( 'bdtv_dashboard_schedule', __( 'Today on BDTV', 'bdtv' ), 'bdtv_dashboard_schedule', null, null, 'side', 'high' );
	}
);

/**
 * Dashboard widget: the newest uploads on the channel.
 */
function bdtv_dashboard_uploads() {
	$videos = bdtv_get_latest_videos( 6 );
	if ( is_wp_error( $videos ) || ! $videos ) {
		printf( '<p class="bx-empty">%s <a href="%s">%s</a></p>', esc_html__( 'Videos could not be loaded.', 'bdtv' ), esc_url( bdtv_settings_url( 'youtube' ) ), esc_html__( 'Check the YouTube settings', 'bdtv' ) );
		return;
	}
	echo '<ul class="bx-uploads">';
	foreach ( $videos as $video ) {
		$meta = array_filter( array( bdtv_time_ago( $video['published'] ), 'live' === $video['live'] ? __( 'Live', 'bdtv' ) : bdtv_duration( $video['duration'] ) ) );
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener"><img src="%2$s" alt="" width="112" height="63" loading="lazy"><span><strong>%3$s</strong><small>%4$s</small></span></a></li>',
			esc_url( 'https://www.youtube.com/watch?v=' . $video['id'] ),
			esc_url( $video['thumb'] ),
			esc_html( $video['title'] ),
			esc_html( implode( ' · ', $meta ) )
		);
	}
	echo '</ul>';
	printf( '<p class="bx-widget-foot"><a href="%s">%s</a></p>', esc_url( bdtv_channel_url() ), esc_html__( 'Open the Channel page', 'bdtv' ) );
}

/**
 * Dashboard widget: today's line-up with the programme on air marked.
 */
function bdtv_dashboard_schedule() {
	$entries = bdtv_get_schedule()[ bdtv_schedule_today() ] ?? array();
	if ( ! $entries ) {
		printf( '<p class="bx-empty">%s</p>', esc_html__( 'Nothing is scheduled today.', 'bdtv' ) );
	} else {
		$next = bdtv_schedule_next_start( $entries );
		echo '<ol class="bx-lineup">';
		foreach ( $entries as $entry ) {
			$status = bdtv_schedule_status( $entry, $next );
			$badge  = 'on-air' === $status ? __( 'On air', 'bdtv' ) : ( 'next' === $status ? __( 'Next', 'bdtv' ) : '' );
			printf(
				'<li class="%1$s"><span class="bx-lineup__time">%2$s</span><span class="bx-lineup__title">%3$s</span>%4$s</li>',
				esc_attr( $status ? 'is-' . $status : '' ),
				esc_html( $entry['start'] . '–' . $entry['end'] ),
				esc_html( $entry['title'] ),
				$badge ? '<span class="bx-lineup__badge">' . esc_html( $badge ) . '</span>' : ''
			);
		}
		echo '</ol>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<p class="bx-widget-foot"><a href="%s">%s</a></p>', esc_url( bdtv_settings_url( 'schedule' ) ), esc_html__( 'Edit the schedule', 'bdtv' ) );
	}
}

/**
 * Header at the top of the Dashboard.
 */
function bdtv_dashboard_header() {
	$stats    = bdtv_admin_channel_stats();
	$posts    = wp_count_posts( 'post' );
	$pages    = wp_count_posts( 'page' );
	$comments = wp_count_comments();

	$actions = sprintf(
		'<a class="bx-btn bx-btn--glass" href="%1$s" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>%2$s</a><a class="bx-btn bx-btn--glass" href="%3$s"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>%4$s</a>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'View site', 'bdtv' ),
		esc_url( bdtv_settings_url() ),
		esc_html__( 'Control room', 'bdtv' )
	);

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
			'label' => __( 'Published posts', 'bdtv' ),
			'value' => bdtv_admin_figure( (int) $posts->publish ),
			'icon'  => 'dashicons-admin-post',
			'url'   => admin_url( 'edit.php' ),
		),
		array(
			'label' => __( 'Comments to review', 'bdtv' ),
			'value' => bdtv_admin_figure( (int) $comments->moderated ),
			'icon'  => 'dashicons-admin-comments',
			'url'   => admin_url( 'edit-comments.php?comment_status=moderated' ),
		),
		array(
			'label' => __( 'Messages', 'bdtv' ),
			'value' => bdtv_admin_figure( bdtv_admin_message_count() ),
			'icon'  => 'dashicons-email-alt',
			'url'   => admin_url( 'edit.php?post_type=bdtv_message' ),
		),
	);

	$shortcuts = array(
		array( __( 'Write a post', 'bdtv' ), __( 'Blog and news', 'bdtv' ), 'dashicons-edit', admin_url( 'post-new.php' ), current_user_can( 'edit_posts' ) ),
		/* translators: %d: number of published pages. */
		array( __( 'Programmes and pages', 'bdtv' ), sprintf( __( '%d published', 'bdtv' ), (int) $pages->publish ), 'dashicons-playlist-video', admin_url( 'edit.php?post_type=page' ), current_user_can( 'edit_pages' ) ),
		array( __( 'Broadcast schedule', 'bdtv' ), __( 'Weekly line-up', 'bdtv' ), 'dashicons-calendar-alt', bdtv_settings_url( 'schedule' ), current_user_can( 'manage_options' ) ),
		array( __( 'Media library', 'bdtv' ), __( 'Images and files', 'bdtv' ), 'dashicons-format-gallery', admin_url( 'upload.php' ), current_user_can( 'upload_files' ) ),
		array( __( 'Site design', 'bdtv' ), __( 'Streaming or Newsroom', 'bdtv' ), 'dashicons-art', bdtv_settings_url( 'design' ), current_user_can( 'manage_options' ) ),
	);
	?>
	<div class="bx bx--dashboard">
		<?php
		bdtv_admin_hero( __( 'Dashboard', 'bdtv' ), __( 'Here is how BusinessDay TV is doing today. Jump into a task below or open the control room.', 'bdtv' ), $actions );
		bdtv_admin_tiles( $tiles );
		?>
		<nav class="bx-shortcuts" aria-label="<?php esc_attr_e( 'Shortcuts', 'bdtv' ); ?>">
			<?php foreach ( $shortcuts as $shortcut ) : ?>
				<?php
				if ( ! $shortcut[4] ) {
					continue;
				}
				?>
				<a class="bx-shortcut" href="<?php echo esc_url( $shortcut[3] ); ?>">
					<span class="bx-shortcut__icon dashicons <?php echo esc_attr( $shortcut[2] ); ?>" aria-hidden="true"></span>
					<span>
						<strong><?php echo esc_html( $shortcut[0] ); ?></strong>
						<small><?php echo esc_html( $shortcut[1] ); ?></small>
					</span>
					<span class="bx-shortcut__go dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
				</a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
}

/* Footer */

add_filter(
	'admin_footer_text',
	function () {
		return sprintf( '<span class="bx-footer-brand">%s</span>', esc_html( get_bloginfo( 'name' ) ) );
	},
	5
);
