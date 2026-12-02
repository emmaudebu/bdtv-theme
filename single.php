<?php
/**
 * Article: a headline block with byline and share buttons, then the lead
 * image and the story beside a sidebar (template-parts/article-sidebar),
 * both starting level: a share rail, tags, the author, previous and next
 * stories and the comments. More from Insights closes the page.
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
	$minutes  = bdtv_read_minutes();
	$comments = (int) get_comments_number();
	$tags     = get_the_tags();
	$prev     = get_previous_post();
	$next     = get_next_post();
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
	<div class="read-progress" aria-hidden="true"><span data-bdtv-read-progress></span></div>

	<article <?php post_class( 'post' ); ?> data-bdtv-article>
		<header class="post-head">
			<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'bdtv' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bdtv' ); ?></a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( bdtv_blog_url() ); ?>"><?php esc_html_e( 'Insights', 'bdtv' ); ?></a>
				<?php if ( $category ) : ?>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( get_category_link( $category[0] ) ); ?>"><?php echo esc_html( $category[0]->name ); ?></a>
				<?php endif; ?>
			</nav>

			<div class="post-head__kicker">
				<?php if ( $category ) : ?>
					<a class="post-head__cat" href="<?php echo esc_url( get_category_link( $category[0] ) ); ?>"><?php echo esc_html( $category[0]->name ); ?></a>
				<?php endif; ?>
				<?php /* translators: %d: minutes. */ ?>
				<span class="post-head__read"><?php echo bdtv_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'bdtv' ), $minutes ) ); ?></span>
			</div>

			<h1 class="post-head__title"><?php the_title(); ?></h1>

			<?php if ( has_excerpt() ) : ?>
				<p class="post-head__dek"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>

			<div class="post-head__bar">
				<div class="post-byline">
					<?php echo bdtv_avatar( $author, 'post-byline__avatar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="post-byline__text">
						<span class="post-byline__name"><?php echo esc_html( $author ); ?></span>
						<span class="post-byline__meta">
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
							<?php if ( get_the_modified_time( 'U' ) - get_the_time( 'U' ) > DAY_IN_SECONDS ) : ?>
								<?php /* translators: %s: date. */ ?>
								<span><?php echo esc_html( sprintf( __( 'Updated %s', 'bdtv' ), get_the_modified_date( 'j M Y' ) ) ); ?></span>
							<?php endif; ?>
							<?php if ( comments_open() || $comments ) : ?>
								<a href="#comments"><?php echo bdtv_icon( 'comment' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( number_format_i18n( $comments ) ); ?></a>
							<?php endif; ?>
						</span>
					</div>
				</div>
				<?php bdtv_share_buttons(); ?>
			</div>
		</header>

		<div class="post-layout">
			<div class="post-main">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="post-figure">
						<?php the_post_thumbnail( 'large', array( 'alt' => '', 'fetchpriority' => 'high' ) ); ?>
						<?php $caption = get_the_post_thumbnail_caption(); ?>
						<?php if ( $caption ) : ?>
							<figcaption><?php echo esc_html( $caption ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<div class="post-body">
					<div class="post-rail">
						<span class="post-rail__label"><?php esc_html_e( 'Share', 'bdtv' ); ?></span>
						<?php bdtv_share_buttons( 'share--rail' ); ?>
					</div>
					<div class="prose prose--article"><?php the_content(); ?></div>
				</div>

				<?php
				wp_link_pages(
					array(
						'before' => '<nav class="post-pages" aria-label="' . esc_attr__( 'Pages', 'bdtv' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>

				<?php if ( $video_id ) : ?>
					<a class="post-watch" href="<?php echo esc_url( bdtv_channel_url( $video_id ) ); ?>" style="--watch-img: url('<?php echo esc_url( 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg' ); ?>')">
						<span class="post-watch__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span>
							<span class="post-watch__kicker"><?php esc_html_e( 'On BDTV', 'bdtv' ); ?></span>
							<span class="post-watch__title"><?php esc_html_e( 'Watch the broadcast segment', 'bdtv' ); ?></span>
						</span>
						<?php echo bdtv_icon( 'arrow', 'post-watch__go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>

				<footer class="post-foot">
					<?php if ( $tags ) : ?>
						<ul class="post-tags" aria-label="<?php esc_attr_e( 'Tags', 'bdtv' ); ?>">
							<?php foreach ( $tags as $tag ) : ?>
								<li><a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>"><?php echo bdtv_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $tag->name ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="post-foot__share">
						<span><?php esc_html_e( 'Found this useful? Share it.', 'bdtv' ); ?></span>
						<?php bdtv_share_buttons(); ?>
					</div>
				</footer>

				<section class="author-box" aria-label="<?php esc_attr_e( 'About the author', 'bdtv' ); ?>">
					<?php echo bdtv_avatar( $author, 'author-box__avatar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<span class="author-box__kicker"><?php esc_html_e( 'Written by', 'bdtv' ); ?></span>
						<span class="author-box__name"><?php echo esc_html( $author ); ?></span>
						<p class="author-box__bio"><?php echo esc_html( $bio ?: __( 'Reporting for BusinessDay Television on markets, policy and the people moving Nigeria’s economy.', 'bdtv' ) ); ?></p>
					</div>
				</section>

				<?php if ( $prev || $next ) : ?>
					<nav class="post-nav" aria-label="<?php esc_attr_e( 'More stories', 'bdtv' ); ?>">
						<?php foreach ( array( 'prev' => $prev, 'next' => $next ) as $dir => $item ) : ?>
							<?php if ( ! $item ) : ?>
								<span></span>
								<?php continue; ?>
							<?php endif; ?>
							<a class="post-nav__item post-nav__item--<?php echo esc_attr( $dir ); ?>" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
								<?php if ( has_post_thumbnail( $item ) ) : ?>
									<?php echo get_the_post_thumbnail( $item, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
								<?php endif; ?>
								<span>
									<span class="post-nav__dir">
										<?php echo 'prev' === $dir ? bdtv_icon( 'back' ) . esc_html__( 'Previous story', 'bdtv' ) : esc_html__( 'Next story', 'bdtv' ) . bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</span>
									<span class="post-nav__title"><?php echo esc_html( get_the_title( $item ) ); ?></span>
								</span>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php
				if ( comments_open() || $comments ) {
					comments_template();
				}
				?>
			</div>

			<?php get_template_part( 'template-parts/article-sidebar' ); ?>
		</div>
	</article>

	<?php if ( $related ) : ?>
		<section class="section post-more" aria-labelledby="more-heading">
			<?php
			bdtv_section_head(
				array(
					'eyebrow'   => __( 'Keep reading', 'bdtv' ),
					'title'     => __( 'More from Insights', 'bdtv' ),
					'id'        => 'more-heading',
					'link'      => bdtv_blog_url(),
					'link_text' => __( 'All Insights', 'bdtv' ),
				)
			);
			?>
			<div class="grid-3">
				<?php
				global $post;
				foreach ( $related as $post ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					setup_postdata( $post );
					get_template_part( 'template-parts/post-card' );
				endforeach;
				wp_reset_postdata();
				?>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
