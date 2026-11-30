<?php
/**
 * Not found.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section">
	<div class="container container--narrow">
		<h1 class="page-title"><?php esc_html_e( 'Page not found', 'bdtv' ); ?></h1>
		<p><?php esc_html_e( 'That page has moved or no longer exists.', 'bdtv' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the homepage', 'bdtv' ); ?></a></p>
	</div>
</section>
<?php
get_footer();
