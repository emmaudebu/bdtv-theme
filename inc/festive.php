<?php
/**
 * Christmas decorations on every logo: a Santa hat on its corner, Santa
 * leaning out from behind it now and then, and a little snow (bdtv_logo()
 * adds them; assets/css/festive.css draws them, and gives the logos drawn
 * as backgrounds the hat). Shown from 1 December to 6 January (Lagos time)
 * by default; Settings → BDTV → Site design can switch them on or off.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Festive setting choices.
 *
 * @return array<string,string>
 */
function bdtv_festive_choices() {
	return array(
		'auto' => __( 'Auto', 'bdtv' ),
		'on'   => __( 'On', 'bdtv' ),
		'off'  => __( 'Off', 'bdtv' ),
	);
}

/**
 * The festive setting.
 *
 * @return string auto, on or off.
 */
function bdtv_festive_setting() {
	$value = get_option( 'bdtv_festive', 'auto' );
	return isset( bdtv_festive_choices()[ $value ] ) ? $value : 'auto';
}

/**
 * Whether the decorations show today.
 *
 * @return bool
 */
function bdtv_is_festive() {
	$setting = bdtv_festive_setting();
	if ( 'auto' !== $setting ) {
		return 'on' === $setting;
	}
	$day = (int) bdtv_lagos_now()->format( 'nd' );
	// 1 December to 6 January.
	return $day >= 1201 || $day <= 106;
}

/**
 * Print the decorations; bdtv_logo() puts them beside the logo image.
 */
function bdtv_festive_decor() {
	// Flakes: left (%), drift (px), duration (s), delay (s), size (px).
	$flakes = array( array( 8, 6, 4.2, 0, 4 ), array( 22, -5, 5.1, 1.6, 3 ), array( 38, 4, 4.6, 3.1, 5 ), array( 52, -6, 5.6, 0.8, 3 ), array( 66, 5, 4.4, 2.4, 4 ), array( 80, -4, 5.3, 4, 3 ), array( 92, 3, 4.8, 1.2, 4 ) );
	?>
	<span class="festive" aria-hidden="true">
		<svg class="festive__santa" viewBox="0 0 40 44" focusable="false">
			<path d="M8 16Q12 2 26 2q10 1 11 10l-4 2q-2-6-7-6-6 1 6 8z" fill="#d7192d"/>
			<path d="M26 2q10 1 11 10l-4 2q-2-6-7-6z" fill="#a90f22"/>
			<circle cx="36" cy="13" r="3.6" fill="#fff"/>
			<circle cx="20" cy="25" r="9" fill="#f6c7a5"/>
			<rect x="5" y="14" width="30" height="7" rx="3.5" fill="#fff"/>
			<circle cx="14.5" cy="27.5" r="2" fill="#f08f8f" opacity=".75"/>
			<circle cx="25.5" cy="27.5" r="2" fill="#f08f8f" opacity=".75"/>
			<circle cx="16.5" cy="24" r="1.2" fill="#2b1d16"/>
			<circle cx="23.5" cy="24" r="1.2" fill="#2b1d16"/>
			<path d="M9 26q1 14 11 16 10-2 11-16-4 7-11 6-7 1-11-6z" fill="#f1f4f9"/>
			<path d="M14 29.5q3-2.5 6-.6 3-1.9 6 .6-3 2.6-6 1.2-3 1.4-6-1.2z" fill="#fff" stroke="#d9e0ea" stroke-width=".5"/>
			<circle cx="20" cy="28" r="1.7" fill="#e5796c"/>
		</svg>
		<svg class="festive__hat" viewBox="0 0 60 50" focusable="false">
			<path d="M8 36Q12 10 38 5q14-1 16 12l-5 3q-2-8-8-7-9 3 4 23z" fill="#d7192d"/>
			<path d="M38 5q14-1 16 12l-5 3q-2-8-8-7z" fill="#a90f22"/>
			<path d="M8 36Q12 10 38 5q-16 8-18 31z" fill="#ef3348" opacity=".55"/>
			<circle cx="53" cy="19" r="6" fill="#fff"/>
			<circle cx="51.5" cy="17.5" r="2.2" fill="#e9eef5"/>
			<rect x="2" y="32" width="48" height="12" rx="6" fill="#fff"/>
			<rect x="2" y="38" width="48" height="6" rx="3" fill="#e3e9f2"/>
		</svg>
		<span class="festive__snow">
			<?php foreach ( $flakes as list( $x, $drift, $duration, $delay, $size ) ) : ?>
				<i style="--x: <?php echo esc_attr( (string) $x ); ?>%; --drift: <?php echo esc_attr( (string) $drift ); ?>px; --d: <?php echo esc_attr( (string) $duration ); ?>s; --delay: <?php echo esc_attr( (string) $delay ); ?>s; --size: <?php echo esc_attr( (string) $size ); ?>px"></i>
			<?php endforeach; ?>
		</span>
	</span>
	<?php
}

/**
 * Load the decorations' stylesheet while they show.
 */
function bdtv_festive_style() {
	if ( bdtv_is_festive() ) {
		wp_enqueue_style( 'bdtv-festive', BDTV_URI . '/assets/css/festive.css', array(), BDTV_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'bdtv_festive_style', 20 );
add_action( 'admin_enqueue_scripts', 'bdtv_festive_style', 20 );
add_action( 'login_enqueue_scripts', 'bdtv_festive_style', 20 );
