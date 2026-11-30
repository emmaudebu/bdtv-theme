<?php
/**
 * Template Name: Broadcast Schedule
 *
 * The weekly schedule from Settings → BDTV, after any page content.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<header class="page-head">
		<span class="eyebrow"><?php esc_html_e( 'Broadcast Guide', 'bdtv' ); ?></span>
		<h1 class="t-display"><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p class="page-head__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( '' !== trim( get_the_content() ) ) : ?>
		<div class="prose"><?php the_content(); ?></div>
	<?php endif; ?>

	<section aria-label="<?php esc_attr_e( 'Weekly schedule', 'bdtv' ); ?>">
		<?php get_template_part( 'template-parts/schedule' ); ?>
	</section>
	<?php
endwhile;

get_footer();
