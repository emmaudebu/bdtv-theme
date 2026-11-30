<?php
/**
 * Template Name: Contact
 *
 * Contact form beside the page content (contact details, map).
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<header class="page-head">
		<span class="eyebrow"><?php esc_html_e( 'Contact', 'bdtv' ); ?></span>
		<h1 class="t-display"><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p class="page-head__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</header>

	<div class="split">
		<section class="panel panel--roomy" aria-labelledby="form-heading">
			<h2 class="t-headline-md" id="form-heading"><?php esc_html_e( 'Send a Message', 'bdtv' ); ?></h2>
			<?php bdtv_contact_form(); ?>
		</section>
		<div class="prose prose--aside"><?php the_content(); ?></div>
	</div>
	<?php
endwhile;

get_footer();
