<?php
/**
 * Fallback template: post archives, blog and search.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section">
	<div class="container">
		<h1 class="page-title">
			<?php
			if ( is_search() ) {
				/* translators: %s: search query. */
				printf( esc_html__( 'Search: %s', 'bdtv' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				echo wp_kses_post( get_the_archive_title() );
			} else {
				echo esc_html( get_the_title( (int) get_option( 'page_for_posts' ) ) ?: __( 'Latest', 'bdtv' ) );
			}
			?>
		</h1>

		<?php if ( have_posts() ) : ?>
			<ul class="post-list">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="post-list__item">
						<a href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
							<?php endif; ?>
							<span class="post-list__title"><?php the_title(); ?></span>
						</a>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found.', 'bdtv' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
