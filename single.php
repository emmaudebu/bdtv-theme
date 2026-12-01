<?php
/**
 * Article: header, lead image, prose and related coverage.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$category = get_the_category();
	$author   = get_the_author();
	$bio      = get_the_author_meta( 'description' );
	// Link to the broadcast if the post mentions one of our videos.
	$video_id = preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:watch\?v=|embed/|live/)|youtu\.be/)([\w-]{11})#', get_the_content(), $m ) ? $m[1] : '';
	$related  = get_posts(
		array(
			'post__not_in'        => array( get_the_ID() ),
			'posts_per_page'      => 3,
			'category__in'        => $category ? array( $category[0]->term_id ) : array(),
			'ignore_sticky_posts' => true,
		)
	);
	if ( count( $related ) < 3 ) {
		$related = array_merge(
			$related,
			get_posts(
				array(
					'post__not_in'        => array_merge( array( get_the_ID() ), wp_list_pluck( $related, 'ID' ) ),
					'posts_per_page'      => 3 - count( $related ),
					'ignore_sticky_posts' => true,
				)
			)
		);
	}
	?>
	<a class="back-link" href="<?php echo esc_url( bdtv_blog_url() ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Back to Insights', 'bdtv' ); ?></a>

	<div class="article-layout">
		<article <?php post_class( 'article' ); ?>>
			<header class="article__head">
				<div class="meta-row">
					<?php if ( $category ) : ?>
						<a class="badge badge-accent badge-soft font-bold uppercase" href="<?php echo esc_url( get_category_link( $category[0] ) ); ?>"><?php echo esc_html( $category[0]->name ); ?></a>
					<?php endif; ?>
					<?php /* translators: 1: date, 2: minutes. */ ?>
					<span class="t-mono-sm muted"><?php echo esc_html( strtoupper( sprintf( __( '%1$s · %2$d min read', 'bdtv' ), bdtv_date_short( get_post_time( 'U', true ) ), bdtv_read_minutes() ) ) ); ?></span>
				</div>
				<h1 class="t-headline-lg"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="t-body-lg muted"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<div class="byline">
					<div class="byline__author">
						<div class="avatar avatar-placeholder" aria-hidden="true"><div class="w-9 rounded-full bg-neutral text-neutral-content"><span class="text-xs font-bold"><?php echo esc_html( bdtv_initials( $author ) ); ?></span></div></div>
						<div>
							<span class="t-title-md"><?php echo esc_html( $author ); ?></span>
							<?php if ( $bio ) : ?>
								<span class="byline__bio"><?php echo esc_html( wp_trim_words( $bio, 12 ) ); ?></span>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( $video_id ) : ?>
						<a class="btn btn-primary" href="<?php echo esc_url( bdtv_channel_url( $video_id ) ); ?>"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Watch Broadcast Segment', 'bdtv' ); ?></a>
					<?php endif; ?>
				</div>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="article__figure">
					<?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?>
					<?php $caption = get_the_post_thumbnail_caption(); ?>
					<?php if ( $caption ) : ?>
						<figcaption><?php echo esc_html( $caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="prose"><?php the_content(); ?></div>
		</article>

		<?php if ( $related ) : ?>
			<aside class="panel related" aria-labelledby="related-heading">
				<h2 class="t-title-lg serif panel__head" id="related-heading"><?php esc_html_e( 'Related Coverage', 'bdtv' ); ?></h2>
				<?php foreach ( $related as $item ) : ?>
					<?php $item_cat = get_the_category( $item->ID ); ?>
					<a class="related__item" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
						<?php if ( $item_cat ) : ?>
							<span class="eyebrow"><?php echo esc_html( $item_cat[0]->name ); ?></span>
						<?php endif; ?>
						<span class="t-title-md"><?php echo esc_html( get_the_title( $item ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
