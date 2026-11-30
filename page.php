<?php
/**
 * Default page template.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class(); ?>>
		<header class="page-head">
			<span class="eyebrow"><?php bloginfo( 'name' ); ?></span>
			<h1 class="t-display"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-head__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</header>
		<div class="prose"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;

get_footer();
