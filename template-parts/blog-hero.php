<?php
/**
 * Insights hero: the page title centred over a soft colour mesh, then the
 * lead story as a large card (text beside its picture) with the next
 * stories as framed portraits stepping down on either side. A side story
 * comes to the middle when picked; the arrows beside the dots, a swipe or
 * the dots move along, and it moves on by itself (main.js).
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type string    $eyebrow Small label above the title.
 *     @type string    $title   Page title.
 *     @type string    $lede    Line under the title.
 *     @type WP_Post[] $stories The lead story first, then the next ones.
 * }
 */

defined( 'ABSPATH' ) || exit;

$stories = $args['stories'] ?? array();
if ( ! $stories ) {
	return;
}
?>
<section class="blog-hero" aria-labelledby="blog-hero-title" aria-roledescription="carousel" data-bdtv-storyflow>
	<div class="blog-hero__mesh" aria-hidden="true">
		<span></span><span></span><span></span><span></span>
	</div>

	<header class="blog-hero__head">
		<span class="blog-hero__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></span>
		<h1 class="blog-hero__title" id="blog-hero-title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( ! empty( $args['lede'] ) ) : ?>
			<p class="blog-hero__lede"><?php echo esc_html( $args['lede'] ); ?></p>
		<?php endif; ?>
	</header>

	<div class="blog-hero__stage">
		<ul class="blog-hero__deck" data-sf-deck>
			<?php foreach ( $stories as $i => $story ) : ?>
				<?php
				$url      = get_permalink( $story );
				$category = get_the_category( $story->ID );
				$author   = get_the_author_meta( 'display_name', $story->post_author );
				$minutes  = bdtv_read_minutes( $story );
				?>
				<li class="story-slide" data-sf-item>
					<article class="story-card">
						<div class="story-card__text">
							<div class="story-card__kicker">
								<?php if ( 0 === $i ) : ?>
									<span class="story-card__lead"><?php esc_html_e( 'Lead story', 'bdtv' ); ?></span>
								<?php endif; ?>
								<?php if ( $category ) : ?>
									<span class="story-card__cat"><?php echo esc_html( $category[0]->name ); ?></span>
								<?php endif; ?>
							</div>
							<h2 class="story-card__title"><a href="<?php echo esc_url( $url ); ?>" tabindex="-1"><?php echo esc_html( get_the_title( $story ) ); ?></a></h2>
							<p class="story-card__dek"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $story ) ), 30 ) ); ?></p>
							<ul class="story-card__chips">
								<li class="story-card__author"><?php echo bdtv_avatar( $author ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $author ); ?></li>
								<li><?php echo esc_html( bdtv_date_short( get_post_time( 'U', true, $story ) ) ); ?></li>
								<?php /* translators: %d: minutes. */ ?>
								<li><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'bdtv' ), $minutes ) ); ?></li>
							</ul>
							<a class="btn btn-primary rounded-full story-card__cta" href="<?php echo esc_url( $url ); ?>" tabindex="-1"><?php esc_html_e( 'Read the story', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
						</div>
						<a class="story-card__media" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( get_the_title( $story ) ); ?>" draggable="false" data-sf-pick>
							<?php if ( has_post_thumbnail( $story ) ) : ?>
								<?php echo get_the_post_thumbnail( $story, 'large', array( 'alt' => '', 'draggable' => 'false', 'loading' => $i > 3 ? 'lazy' : 'eager' ) ); ?>
							<?php else : ?>
								<span class="story-card__placeholder"></span>
							<?php endif; ?>
							<span class="story-card__caption">
								<strong><?php echo esc_html( $category ? $category[0]->name : __( 'Insights', 'bdtv' ) ); ?></strong>
								<?php /* translators: %s: author name. */ ?>
								<span><?php echo esc_html( sprintf( __( 'By %s', 'bdtv' ), $author ) ); ?></span>
							</span>
						</a>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>

	</div>

	<div class="blog-hero__controls">
		<button class="blog-hero__arrow" type="button" data-sf-prev aria-label="<?php esc_attr_e( 'Previous story', 'bdtv' ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<div class="blog-hero__dots" role="group" aria-label="<?php esc_attr_e( 'Choose a story', 'bdtv' ); ?>">
			<?php foreach ( $stories as $i => $story ) : ?>
				<?php /* translators: 1: position, 2: title. */ ?>
				<button class="blog-hero__dot" type="button" data-sf-dot aria-label="<?php echo esc_attr( sprintf( __( 'Story %1$d: %2$s', 'bdtv' ), $i + 1, get_the_title( $story ) ) ); ?>"><span></span></button>
			<?php endforeach; ?>
		</div>
		<button class="blog-hero__arrow" type="button" data-sf-next aria-label="<?php esc_attr_e( 'Next story', 'bdtv' ); ?>"><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</div>
</section>
