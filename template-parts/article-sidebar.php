<?php
/**
 * Article sidebar: search, BDTV on air, popular articles, latest videos,
 * Shorts, categories, follow links and the newsroom contact, then any
 * widgets in the Article sidebar area.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$current = get_the_ID();
$live    = bdtv_get_live_video();
$latest  = bdtv_get_latest_videos( 5 );
$latest  = is_wp_error( $latest ) ? array() : $latest;
$on_air  = bdtv_schedule_on_air();
$feature = $live ?: ( $latest[0] ?? null );
$popular = get_posts(
	array(
		'post__not_in'        => array( $current ),
		'posts_per_page'      => 5,
		'orderby'             => array(
			'comment_count' => 'DESC',
			'date'          => 'DESC',
		),
		'ignore_sticky_posts' => true,
	)
);
$cats    = get_categories(
	array(
		'orderby' => 'count',
		'order'   => 'DESC',
		'number'  => 10,
		'exclude' => array( (int) get_option( 'default_category' ) ),
	)
);
$shorts  = bdtv_shorts_enabled() ? array_slice( bdtv_home_shorts(), 0, 3 ) : array();
$social  = bdtv_social_links();
$labels  = bdtv_social_labels();
$contact = bdtv_page_url( 'contact-us' );
?>
<aside class="post-sidebar" aria-label="<?php esc_attr_e( 'More from BDTV', 'bdtv' ); ?>">

	<form class="side-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="sr-only" for="side-search"><?php esc_html_e( 'Search Insights', 'bdtv' ); ?></label>
		<?php echo bdtv_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input id="side-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search Insights…', 'bdtv' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>">
		<input type="hidden" name="post_type" value="post">
	</form>

	<?php if ( $feature ) : ?>
		<a class="side-live" href="<?php echo esc_url( bdtv_channel_url( $live ? '' : $feature['id'] ) ); ?>" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" style="--side-img: url('<?php echo esc_url( $feature['thumb_large'] ); ?>')">
			<span class="side-live__label">
				<?php if ( $live ) : ?>
					<span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Live now', 'bdtv' ); ?>
				<?php elseif ( $on_air ) : ?>
					<span class="side-live__dot" aria-hidden="true"></span><?php esc_html_e( 'On air now', 'bdtv' ); ?>
				<?php else : ?>
					<?php echo bdtv_icon( 'tv' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Watch BDTV', 'bdtv' ); ?>
				<?php endif; ?>
			</span>
			<span class="side-live__title"><?php echo esc_html( $on_air && ! $live ? $on_air['title'] : $feature['title'] ); ?></span>
			<span class="side-live__cta">
				<span class="side-live__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<?php echo esc_html( $live ? __( 'Watch the live stream', 'bdtv' ) : __( 'Watch the latest broadcast', 'bdtv' ) ); ?>
			</span>
		</a>
	<?php endif; ?>

	<?php if ( $popular ) : ?>
		<section class="side-card" aria-labelledby="side-popular">
			<h2 class="side-card__title" id="side-popular"><?php echo bdtv_icon( 'trend' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Popular in Insights', 'bdtv' ); ?></h2>
			<ol class="side-popular">
				<?php foreach ( $popular as $i => $item ) : ?>
					<?php $item_cat = get_the_category( $item->ID ); ?>
					<li>
						<a class="side-popular__item" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
							<span class="side-popular__rank"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<span class="side-popular__text">
								<?php if ( $item_cat ) : ?>
									<span class="side-popular__cat"><?php echo esc_html( $item_cat[0]->name ); ?></span>
								<?php endif; ?>
								<span class="side-popular__title"><?php echo esc_html( get_the_title( $item ) ); ?></span>
								<span class="side-popular__meta"><?php echo esc_html( bdtv_date_short( get_post_time( 'U', true, $item ) ) ); ?></span>
							</span>
							<?php if ( has_post_thumbnail( $item ) ) : ?>
								<?php echo get_the_post_thumbnail( $item, 'thumbnail', array( 'class' => 'side-popular__thumb', 'alt' => '', 'loading' => 'lazy' ) ); ?>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php if ( $latest ) : ?>
		<section class="side-card" aria-labelledby="side-videos">
			<h2 class="side-card__title" id="side-videos"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Latest videos', 'bdtv' ); ?></h2>
			<ul class="side-videos">
				<?php foreach ( array_slice( $latest, $live ? 0 : 1, 4 ) as $video ) : ?>
					<li>
						<a class="side-video" href="<?php echo esc_url( bdtv_channel_url( $video['id'] ) ); ?>">
							<span class="side-video__thumb">
								<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="160" height="90">
								<?php $length = bdtv_duration( $video['duration'] ); ?>
								<?php if ( $length && 'live' !== $video['live'] ) : ?>
									<span class="side-video__time"><?php echo esc_html( $length ); ?></span>
								<?php endif; ?>
							</span>
							<span class="side-video__text">
								<span class="side-video__title"><?php echo esc_html( $video['title'] ); ?></span>
								<span class="side-video__meta"><?php echo esc_html( bdtv_time_ago( $video['published'] ) ); ?></span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<a class="side-card__more" href="<?php echo esc_url( bdtv_channel_url() ); ?>"><?php esc_html_e( 'All videos', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</section>
	<?php endif; ?>

	<?php if ( $shorts ) : ?>
		<section class="side-card" aria-labelledby="side-shorts">
			<h2 class="side-card__title" id="side-shorts"><?php echo bdtv_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Shorts', 'bdtv' ); ?></h2>
			<ul class="side-shorts" data-bdtv-shorts>
				<?php foreach ( $shorts as $short ) : ?>
					<li><?php get_template_part( 'template-parts/short-card', null, array( 'video' => $short ) ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="side-card__more" href="<?php echo esc_url( bdtv_shorts_url() ); ?>"><?php esc_html_e( 'All Shorts', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		</section>
	<?php endif; ?>

	<?php if ( $cats ) : ?>
		<section class="side-card" aria-labelledby="side-topics">
			<h2 class="side-card__title" id="side-topics"><?php echo bdtv_icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Topics', 'bdtv' ); ?></h2>
			<ul class="side-topics">
				<?php foreach ( $cats as $cat ) : ?>
					<li>
						<a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?><span><?php echo esc_html( number_format_i18n( $cat->count ) ); ?></span></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( $social ) : ?>
		<section class="side-card" aria-labelledby="side-follow">
			<h2 class="side-card__title" id="side-follow"><?php esc_html_e( 'Follow BDTV', 'bdtv' ); ?></h2>
			<ul class="side-follow">
				<?php foreach ( $social as $network => $url ) : ?>
					<li>
						<a class="side-follow__link side-follow__link--<?php echo esc_attr( $network ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">
							<?php echo bdtv_icon( $network ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $labels[ $network ] ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( $contact ) : ?>
		<a class="side-tip" href="<?php echo esc_url( $contact ); ?>">
			<span class="side-tip__icon" aria-hidden="true"><?php echo bdtv_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span>
				<strong><?php esc_html_e( 'Got a story?', 'bdtv' ); ?></strong>
				<span><?php esc_html_e( 'Tips, data and interview requests reach the BDTV newsroom.', 'bdtv' ); ?></span>
			</span>
			<?php echo bdtv_icon( 'arrow', 'side-tip__go' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	<?php endif; ?>

	<?php dynamic_sidebar( 'article' ); ?>
</aside>
