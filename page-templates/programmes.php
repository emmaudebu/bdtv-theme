<?php
/**
 * Template Name: Programmes
 *
 * Every page that has a programme playlist.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section">
	<div class="container">
		<h1 class="page-title"><?php the_title(); ?></h1>
		<ul class="programme-grid">
			<?php foreach ( bdtv_get_programmes() as $programme ) : ?>
				<li><?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme ) ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php
get_footer();
