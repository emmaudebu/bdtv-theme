<?php
/**
 * Theme supports, menus, assets and navigation.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'bdtv', BDTV_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 206,
				'width'       => 1026,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'editor-styles' );
		// Both designs' fonts: the design is not known this early.
		add_editor_style( array( 'https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,700&display=swap', 'assets/css/editor.css' ) );

		register_nav_menus(
			array(
				'primary' => __( 'Main navigation', 'bdtv' ),
				'footer'  => __( 'Footer', 'bdtv' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'bdtv-fonts', bdtv_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_enqueue_style( 'bdtv-main', BDTV_URI . '/assets/css/main.css', array(), BDTV_VERSION );
		wp_enqueue_script( 'bdtv-main', BDTV_URI . '/assets/js/main.js', array(), BDTV_VERSION, array( 'strategy' => 'defer' ) );
		wp_localize_script(
			'bdtv-main',
			'bdtvL10n',
			array(
				'copied'     => __( 'Link copied', 'bdtv' ),
				'nowPlaying' => __( 'Now Playing', 'bdtv' ),
				'live'       => __( 'Live', 'bdtv' ),
				'goLive'     => __( 'Go Live', 'bdtv' ),
				/* translators: %d: minutes. */
				'minLeft'    => __( '%d min left', 'bdtv' ),
				'floating'   => bdtv_floating_player(),
				// The Shorts page has its own viewer: no mini player there, and a
				// video carried from the page before waits for the next page.
				'persist'    => bdtv_mini_persist() && ! bdtv_is_shorts_page(),
				'channel'    => bdtv_channel_url(),
				'audience'   => rest_url( 'bdtv/v1/audience/' ),
				'watching'   => __( 'watching now', 'bdtv' ),
				'views'      => __( 'views', 'bdtv' ),
				'view'       => __( 'view', 'bdtv' ),
			)
		);
	}
);

add_filter(
	'wp_resource_hints',
	function ( $urls, $type ) {
		if ( 'preconnect' === $type ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = array(
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			);
		}
		return $urls;
	},
	10,
	2
);

/**
 * Colour modes offered by the header switch.
 *
 * @return array<string,string> Mode => label.
 */
function bdtv_colour_modes() {
	return array(
		'light' => __( 'Light', 'bdtv' ),
		'warm'  => __( 'Warm', 'bdtv' ),
		'dark'  => __( 'Dark', 'bdtv' ),
	);
}

// Apply the visitor's saved colour mode and homepage player layout before
// first paint, so there is no flash. Themes are named {prefix}-{mode}.
add_action(
	'wp_head',
	function () {
		$design = bdtv_designs()[ bdtv_design() ];
		$config = wp_json_encode(
			array(
				'prefix' => $design['prefix'],
				'mode'   => $design['mode'],
				'modes'  => array_keys( bdtv_colour_modes() ),
				'hero'   => bdtv_hero_layout(),
				'phone'  => bdtv_hero_layout_mobile(),
				'heroes' => array_keys( bdtv_hero_layouts() ),
			)
		);
		// Phones (no switch) always get the phone layout; wider screens get the
		// visitor's saved choice, else the default. main.js repeats this on resize.
		echo "<script>(function(c){var m=c.mode,h=c.hero;try{var s=localStorage.getItem('bdtv-colour-mode');if(c.modes.indexOf(s)>-1)m=s;var l=localStorage.getItem('bdtv-hero-layout');if(c.heroes.indexOf(l)>-1)h=l;}catch(e){}if(window.matchMedia&&matchMedia('(max-width: 767px)').matches)h=c.phone;var d=document.documentElement;d.setAttribute('data-design',c.prefix);d.setAttribute('data-theme',c.prefix+'-'+m);d.setAttribute('data-hero',h);d.setAttribute('data-hero-default',c.hero);d.setAttribute('data-hero-phone',c.phone);})({$config});</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	1
);

/**
 * The light / warm / dark switch.
 *
 * @param string $class Extra class.
 */
function bdtv_colour_switch( $class = '' ) {
	$icons = array(
		'light' => 'sun',
		'warm'  => 'warm',
		'dark'  => 'moon',
	);
	$compact = 'mode-switch--header' === $class;
	$default = bdtv_designs()[ bdtv_design() ]['mode'];
	?>
	<div class="mode-switch join <?php echo esc_attr( $class ); ?><?php echo $compact ? '' : ' w-full'; ?>" role="group" aria-label="<?php esc_attr_e( 'Colour mode', 'bdtv' ); ?>">
		<?php foreach ( bdtv_colour_modes() as $mode => $label ) : ?>
			<button class="btn join-item <?php echo $compact ? 'btn-sm btn-square' : 'flex-1'; ?><?php echo $default === $mode ? ' btn-neutral' : ''; ?>" type="button" data-bdtv-mode="<?php echo esc_attr( $mode ); ?>" aria-pressed="<?php echo $default === $mode ? 'true' : 'false'; ?>" title="<?php echo esc_attr( $label ); ?>">
				<?php echo bdtv_icon( $icons[ $mode ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="<?php echo $compact ? 'sr-only' : ''; ?>"><?php echo esc_html( $label ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>
	<?php
}

// A featured image whose file is missing from uploads (e.g. never copied to
// the server) counts as none on the front end, so templates show their
// no-image look instead of a broken image.
add_filter(
	'has_post_thumbnail',
	function ( $has, $post, $thumbnail_id ) {
		if ( ! $has || is_admin() ) {
			return $has;
		}
		$file = get_attached_file( (int) $thumbnail_id );
		return $file && file_exists( $file );
	},
	10,
	3
);

/**
 * Logo markup: the Customizer logo, else the bundled BusinessDay TV logo.
 * A Customizer logo whose file is missing from uploads (e.g. after a
 * migration that skipped it) falls back too, rather than showing a broken image.
 *
 * @param string $class Image class.
 */
function bdtv_logo( $class = 'brand__logo' ) {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$name    = get_bloginfo( 'name' );
	$file    = $logo_id ? get_attached_file( $logo_id ) : '';
	// At Christmas every logo wears the decorations (inc/festive.php).
	$festive = bdtv_is_festive();
	if ( $festive ) {
		echo '<span class="festive-logo">';
	}
	if ( $file && file_exists( $file ) ) {
		echo wp_get_attachment_image( $logo_id, 'full', false, array( 'class' => $class, 'alt' => $name ) );
	} else {
		printf( '<img class="%s" src="%s" alt="%s" width="1026" height="206">', esc_attr( $class ), esc_url( BDTV_URI . '/assets/img/bdtv-logo.png' ), esc_attr( $name ) );
	}
	if ( $festive ) {
		bdtv_festive_decor();
		echo '</span>';
	}
}

/**
 * Main navigation used until a menu is assigned.
 *
 * @return array[] Each { url, label, current }.
 */
function bdtv_nav_items() {
	$programmes = get_page_by_path( 'programmes' );
	$in_posts   = is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_author() || is_date();
	$in_shows   = $programmes && ( is_page( $programmes->ID ) || in_array( $programmes->ID, get_post_ancestors( get_queried_object_id() ), true ) || is_page_template( 'page-templates/programme.php' ) );

	$items = array(
		array( home_url( '/' ), __( 'Home', 'bdtv' ), is_front_page() ),
		array( bdtv_page_url( 'channel' ), __( 'Channel', 'bdtv' ), is_page( 'channel' ) ),
		array( bdtv_shorts_enabled() ? bdtv_shorts_url() : '', __( 'Shorts', 'bdtv' ), bdtv_is_shorts_page() ),
		array( $programmes ? get_permalink( $programmes ) : '', __( 'Programmes', 'bdtv' ), $in_shows ),
		array( get_option( 'page_for_posts' ) ? bdtv_blog_url() : '', __( 'Insights', 'bdtv' ), $in_posts ),
	);
	return array_filter(
		$items,
		function ( $item ) {
			return '' !== $item[0];
		}
	);
}

/**
 * Print the main navigation links.
 *
 * @param string $class Link class.
 */
function bdtv_nav_links( $class ) {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'items_wrap'     => '%3$s',
				'depth'          => 1,
				'link_class'     => $class,
			)
		);
		return;
	}
	foreach ( bdtv_nav_items() as list( $url, $label, $current ) ) {
		printf( '<a class="%s" href="%s"%s>%s</a>', esc_attr( $class ), esc_url( $url ), $current ? ' aria-current="page"' : '', esc_html( $label ) );
	}
}

// Menus print bare links (no list) and mark the current item for styling.
add_filter(
	'nav_menu_link_attributes',
	function ( $atts, $item, $args ) {
		if ( ! empty( $args->link_class ) ) {
			$atts['class'] = $args->link_class;
			// Custom links (e.g. /blog) get no current classes, so also match by path.
			$path    = untrailingslashit( (string) wp_parse_url( $item->url, PHP_URL_PATH ) );
			$section = false;
			foreach ( bdtv_nav_items() as list( $url, , $current ) ) {
				$section = $section || ( $current && untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) === $path );
			}
			if ( $section || array_intersect( array( 'current-menu-item', 'current-page-ancestor', 'current_page_parent' ), (array) $item->classes ) ) {
				$atts['aria-current'] = 'page';
			}
		}
		return $atts;
	},
	10,
	3
);
add_filter(
	'wp_nav_menu_items',
	function ( $items, $args ) {
		return empty( $args->link_class ) ? $items : wp_kses_post( preg_replace( '#</?li[^>]*>#', '', $items ) );
	},
	10,
	2
);

/**
 * Footer links until a footer menu is assigned.
 *
 * @return array[] Each { url, label }.
 */
function bdtv_footer_items() {
	$items = array( array( home_url( '/' ), __( 'Home', 'bdtv' ) ) );
	foreach ( array( 'channel', 'programmes', 'program-schedules', 'about-us', 'contact-us' ) as $path ) {
		$page = get_page_by_path( $path );
		if ( $page && 'publish' === $page->post_status ) {
			$items[] = array( get_permalink( $page ), get_the_title( $page ) );
		}
	}
	return $items;
}

add_filter(
	'excerpt_length',
	function () {
		return 28;
	}
);
add_filter(
	'excerpt_more',
	function () {
		return '…';
	}
);

// Pages without their own player get a template for the mini player that
// carries a video on from the previous page (main.js).
add_action(
	'wp_footer',
	function () {
		if ( ! bdtv_mini_persist() || ! empty( $GLOBALS['bdtv_stages'] ) || is_admin() || bdtv_is_shorts_page() ) {
			return;
		}
		$placeholder = array(
			'id'          => '',
			'title'       => '',
			'description' => '',
			'duration'    => 0,
			'published'   => '',
			'thumb'       => '',
			'thumb_large' => BDTV_URI . '/assets/img/bdtv-logo.png',
			'live'        => '',
		);
		echo '<template id="bdtv-mini">';
		bdtv_stage(
			$placeholder,
			array(
				'heading'  => 'p',
				'autoplay' => false,
				'class'    => 'stage--mini',
			)
		);
		echo '</template>';
	}
);
