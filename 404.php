<?php
/**
 * Not found.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<header class="page-head">
	<span class="eyebrow">404</span>
	<h1 class="t-display"><?php esc_html_e( 'Page not found', 'bdtv' ); ?></h1>
	<p class="page-head__lede"><?php esc_html_e( 'That page has moved or no longer exists.', 'bdtv' ); ?></p>
	<p class="page-head__actions">
		<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the homepage', 'bdtv' ); ?></a>
		<a class="btn btn--secondary" href="<?php echo esc_url( bdtv_channel_url() ); ?>"><?php esc_html_e( 'Browse the Channel', 'bdtv' ); ?></a>
	</p>
</header>
<?php
get_footer();
