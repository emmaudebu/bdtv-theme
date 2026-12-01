<?php
/**
 * Template Name: About
 *
 * Hero with a mosaic of recent broadcasts, live YouTube figures, the
 * page content (who we are, mission, vision, focus), flagship shows and
 * a partnership call to action.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$stats     = bdtv_get_channel_stats();
	$latest    = bdtv_get_latest_videos( 3 );
	$latest    = is_wp_error( $latest ) ? array() : $latest;
	$flagships = array_slice( bdtv_get_programmes( true ), 0, 3 );
	$contact   = bdtv_page_url( 'contact-us' );
	?>

	<section class="about-hero" aria-labelledby="about-title">
		<div class="about-hero__text">
			<span class="eyebrow"><?php the_title(); ?></span>
			<h1 class="t-display" id="about-title"><?php bloginfo( 'name' ); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="about-hero__lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
			<div class="about-hero__actions">
				<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/#live-stage' ) ); ?>"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
				<?php if ( $contact ) : ?>
					<a class="btn btn-outline" href="<?php echo esc_url( $contact ); ?>"><?php esc_html_e( 'Partner with us', 'bdtv' ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $latest ) : ?>
			<div class="about-mosaic" aria-hidden="true">
				<?php foreach ( $latest as $i => $video ) : ?>
					<figure class="about-mosaic__item">
						<img src="<?php echo esc_url( 0 === $i ? $video['thumb_large'] : $video['thumb'] ); ?>" alt="" loading="<?php echo 0 === $i ? 'eager' : 'lazy'; ?>" width="640" height="360">
					</figure>
				<?php endforeach; ?>
				<span class="badge badge-primary font-bold uppercase about-mosaic__badge"><span class="sx-live__dot"></span><?php esc_html_e( 'On air daily', 'bdtv' ); ?></span>
			</div>
		<?php endif; ?>
	</section>

	<?php if ( $stats ) : ?>
		<section class="about-stats" aria-label="<?php esc_attr_e( 'BDTV on YouTube', 'bdtv' ); ?>">
			<?php if ( null !== $stats['subscribers'] ) : ?>
				<div class="about-stat">
					<strong><?php echo esc_html( bdtv_compact_number( $stats['subscribers'] ) ); ?></strong>
					<span><?php esc_html_e( 'YouTube subscribers', 'bdtv' ); ?></span>
				</div>
			<?php endif; ?>
			<div class="about-stat">
				<strong><?php echo esc_html( bdtv_compact_number( $stats['views'] ) ); ?></strong>
				<span><?php esc_html_e( 'Video views', 'bdtv' ); ?></span>
			</div>
			<div class="about-stat">
				<strong><?php echo esc_html( number_format_i18n( $stats['videos'] ) ); ?></strong>
				<span><?php esc_html_e( 'Videos published', 'bdtv' ); ?></span>
			</div>
			<?php if ( $stats['since'] ) : ?>
				<div class="about-stat">
					<strong><?php echo esc_html( $stats['since'] ); ?></strong>
					<span><?php esc_html_e( 'On YouTube since', 'bdtv' ); ?></span>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<div class="about-content">
		<?php the_content(); ?>
	</div>

	<?php if ( $flagships ) : ?>
		<section class="section" aria-labelledby="about-shows">
			<?php
			bdtv_section_head(
				array(
					'eyebrow'   => __( 'On BDTV', 'bdtv' ),
					'title'     => __( 'Our Flagship Shows', 'bdtv' ),
					'id'        => 'about-shows',
					'link'      => bdtv_page_url( 'programmes' ),
					'link_text' => __( 'All programmes', 'bdtv' ),
				)
			);
			?>
			<div class="grid-3">
				<?php foreach ( $flagships as $programme ) : ?>
					<?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme ) ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="about-cta" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" aria-labelledby="about-cta-title">
		<div>
			<span class="eyebrow"><?php esc_html_e( 'Partnerships', 'bdtv' ); ?></span>
			<h2 class="t-headline-lg" id="about-cta-title"><?php esc_html_e( 'Partner with BusinessDay Television', 'bdtv' ); ?></h2>
			<p><?php esc_html_e( 'Contact BDTV for partnership and event coverage.', 'bdtv' ); ?></p>
		</div>
		<div class="about-cta__actions">
			<?php if ( $contact ) : ?>
				<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $contact ); ?>"><?php esc_html_e( 'Contact Us', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
			<a class="btn btn-lg about-cta__secondary" href="<?php echo esc_url( bdtv_page_url( 'programmes' ) ); ?>"><?php esc_html_e( 'Explore Programmes', 'bdtv' ); ?></a>
		</div>
	</section>
	<?php
endwhile;

get_footer();
