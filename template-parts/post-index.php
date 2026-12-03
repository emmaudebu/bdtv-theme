<?php
/**
 * Insights listing: header, lead story, category tabs and post grid. The
 * posts page opens with the story hero instead (template-parts/blog-hero).
 *
 * @package BDTV
 *
 * @var array $args { eyebrow, title, lede, lead: bool, hero: bool }
 */

defined( 'ABSPATH' ) || exit;

$lead_post = null;
if ( ! empty( $args['lead'] ) && have_posts() ) {
	the_post();
	$lead_post = get_post();
}

$categories = get_categories(
	array(
		'orderby' => 'count',
		'order'   => 'DESC',
		'number'  => 4,
		'exclude' => array( (int) get_option( 'default_category' ) ),
	)
);
$current_cat = is_category() ? get_queried_object_id() : 0;

$has_hero = $lead_post && ! empty( $args['hero'] );
if ( $has_hero ) {
	// The lead story, then the next six: enough for the carousel to wrap out of sight.
	get_template_part(
		'template-parts/blog-hero',
		null,
		array_merge(
			$args,
			array(
				'stories' => array_merge(
					array( $lead_post ),
					get_posts(
						array(
							'post__not_in'        => array( $lead_post->ID ),
							'posts_per_page'      => 6,
							'ignore_sticky_posts' => true,
						)
					)
				),
			)
		)
	);
	$lead_post = null;
}
?>

<?php if ( ! $has_hero ) : ?>
<header class="page-head">
	<span class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></span>
	<h1 class="t-headline-lg"><?php echo esc_html( $args['title'] ); ?></h1>
	<?php if ( ! empty( $args['lede'] ) ) : ?>
		<p class="page-head__lede"><?php echo esc_html( $args['lede'] ); ?></p>
	<?php endif; ?>
</header>
<?php endif; ?>

<?php if ( $lead_post ) : ?>
	<?php $category = get_the_category( $lead_post ); ?>
	<section class="feature feature--story" aria-label="<?php esc_attr_e( 'Featured story', 'bdtv' ); ?>">
		<div class="feature__media">
			<?php if ( has_post_thumbnail( $lead_post ) ) : ?>
				<?php echo get_the_post_thumbnail( $lead_post, 'large', array( 'alt' => '' ) ); ?>
			<?php endif; ?>
			<span class="badge badge-primary font-bold uppercase"><?php esc_html_e( 'Lead Story', 'bdtv' ); ?></span>
		</div>
		<div class="feature__body">
			<div class="feature__text">
				<div class="meta-row">
					<?php if ( $category ) : ?>
						<span class="eyebrow"><?php echo esc_html( $category[0]->name ); ?></span>
					<?php endif; ?>
					<?php /* translators: 1: date, 2: minutes. */ ?>
					<span class="t-mono-sm muted"><?php echo esc_html( sprintf( __( '%1$s · %2$d min read', 'bdtv' ), bdtv_date_short( get_post_time( 'U', true, $lead_post ) ), bdtv_read_minutes( $lead_post ) ) ); ?></span>
				</div>
				<h2 class="t-headline-md"><a href="<?php echo esc_url( get_permalink( $lead_post ) ); ?>"><?php echo esc_html( get_the_title( $lead_post ) ); ?></a></h2>
				<p class="muted"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $lead_post ) ) ); ?></p>
			</div>
			<div class="feature__actions feature__actions--split">
				<?php /* translators: %s: author name. */ ?>
				<span class="muted"><?php echo esc_html( sprintf( __( 'By %s', 'bdtv' ), get_the_author_meta( 'display_name', $lead_post->post_author ) ) ); ?></span>
				<a class="btn btn-primary" href="<?php echo esc_url( get_permalink( $lead_post ) ); ?>"><?php esc_html_e( 'Read Full Brief', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</div>
		</div>
	</section>
<?php endif; ?>

<section class="section" aria-labelledby="all-articles-heading">
	<div class="archive-head">
		<h2 class="t-headline-md" id="all-articles-heading"><?php esc_html_e( 'Latest News & Dispatches', 'bdtv' ); ?></h2>
		<?php if ( $categories && ! is_search() ) : ?>
			<nav class="tabs tabs-box" aria-label="<?php esc_attr_e( 'Article categories', 'bdtv' ); ?>">
				<a class="tab" href="<?php echo esc_url( bdtv_blog_url() ); ?>"<?php echo $current_cat ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'All Stories', 'bdtv' ); ?></a>
				<?php foreach ( $categories as $category ) : ?>
					<a class="tab" href="<?php echo esc_url( get_category_link( $category ) ); ?>"<?php echo $current_cat === $category->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $category->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="grid-3">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/post-card' );
			endwhile;
			?>
		</div>
		<?php
		$pages = paginate_links(
			array(
				'type'      => 'array',
				'prev_text' => __( 'Newer', 'bdtv' ),
				'next_text' => __( 'Older', 'bdtv' ),
			)
		);
		if ( $pages ) :
			?>
			<nav class="pagination" aria-label="<?php esc_attr_e( 'Pages', 'bdtv' ); ?>">
				<div class="join">
					<?php
					foreach ( $pages as $link ) {
						// paginate_links() marks the current page with the "current" class.
						echo str_replace( 'page-numbers', 'join-item btn btn-sm page-numbers', $link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</nav>
			<?php
		endif;
		?>
	<?php elseif ( ! $lead_post ) : ?>
		<p class="notice"><?php esc_html_e( 'No stories here yet.', 'bdtv' ); ?></p>
	<?php endif; ?>
</section>
