<?php
/**
 * Shorts page hero: a full-width cinematic band with the most-watched
 * Shorts fanned out in 3D. The middle card is lifted, ringed and reflected,
 * its title, views and a Watch button beneath; the band glows with its
 * colours. It moves on by itself (the dots fill as it waits), and visitors
 * swipe, use the arrows or keys, or pick a side card (main.js). The middle
 * card opens in the Shorts viewer.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array $shorts Shorts, most viewed first.
 *     @type int   $total  Shorts on the channel.
 *     @type int   $views  Their views together.
 * }
 */

defined( 'ABSPATH' ) || exit;

$shorts = $args['shorts'] ?? array();
if ( ! $shorts ) {
	return;
}
$count = count( $shorts );
$first = $shorts[0];
$GLOBALS['bdtv_shorts_cards'] = true;

/**
 * "22K views" and "3 weeks ago" for a Short.
 *
 * @param array $short Short.
 * @return string[]
 */
$meta_for = function ( $short ) {
	return array( bdtv_shorts_views( $short['views'] ), bdtv_time_ago( $short['published'] ) );
};
?>
<section class="shorts-hero" aria-labelledby="shorts-hero-title" aria-roledescription="carousel" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" data-bdtv-coverflow>
	<div class="shorts-hero__bg" aria-hidden="true">
		<span class="shorts-hero__glow is-on" data-cf-glow style="background-image: url('<?php echo esc_url( $first['thumb_large'] ); ?>')"></span>
		<span class="shorts-hero__glow" data-cf-glow></span>
		<span class="shorts-hero__aurora shorts-hero__aurora--a"></span>
		<span class="shorts-hero__aurora shorts-hero__aurora--b"></span>
		<span class="shorts-hero__aurora shorts-hero__aurora--c"></span>
		<span class="shorts-hero__dots-bg"></span>
	</div>

	<header class="shorts-hero__head">
		<div class="shorts-hero__intro">
			<span class="shorts-hero__eyebrow"><span class="shorts-hero__pulse" aria-hidden="true"></span><?php esc_html_e( 'The news in a minute', 'bdtv' ); ?></span>
			<h1 class="shorts-hero__title" id="shorts-hero-title"><?php esc_html_e( 'BDTV', 'bdtv' ); ?> <em><?php esc_html_e( 'Shorts', 'bdtv' ); ?></em></h1>
			<p class="shorts-hero__lede"><?php esc_html_e( 'Markets, policy and business stories in under a minute. Tap one to watch, then swipe or scroll for the next.', 'bdtv' ); ?></p>
		</div>
		<div class="shorts-hero__aside">
			<ul class="shorts-hero__stats">
				<?php /* translators: %s: number of Shorts. */ ?>
				<li><?php echo bdtv_icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( sprintf( _n( '%s Short', '%s Shorts', (int) $args['total'], 'bdtv' ), number_format_i18n( (int) $args['total'] ) ) ); ?></li>
				<?php /* translators: %s: view count, e.g. 1.2M. */ ?>
				<li><?php echo bdtv_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( sprintf( __( '%s views', 'bdtv' ), bdtv_compact_number( (int) $args['views'] ) ) ); ?></li>
			</ul>
			<div class="shorts-hero__counter" aria-hidden="true">
				<span class="shorts-hero__counter-label"><?php esc_html_e( 'Most watched', 'bdtv' ); ?></span>
				<span class="shorts-hero__count"><b data-cf-index>01</b><span>/<?php echo esc_html( str_pad( (string) $count, 2, '0', STR_PAD_LEFT ) ); ?></span></span>
			</div>
		</div>
	</header>

	<div class="shorts-hero__stage">
		<button class="shorts-hero__arrow shorts-hero__arrow--prev" type="button" data-cf-prev aria-label="<?php esc_attr_e( 'Previous Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>

		<ul class="shorts-hero__deck" data-bdtv-shorts data-cf-deck>
			<?php foreach ( $shorts as $i => $short ) : ?>
				<li class="shorts-hero__item" data-cf-item data-meta="<?php echo esc_attr( implode( '|', $meta_for( $short ) ) ); ?>" style="--away: <?php echo esc_attr( (string) min( $i, $count - $i ) ); ?>">
					<a class="shorts-hero__card" href="<?php echo esc_url( 'https://www.youtube.com/shorts/' . $short['id'] ); ?>" draggable="false" data-bdtv-short="<?php echo esc_attr( $short['id'] ); ?>" data-title="<?php echo esc_attr( $short['title'] ); ?>" data-views="<?php echo esc_attr( bdtv_shorts_views( $short['views'] ) ); ?>" aria-label="<?php echo esc_attr( $short['title'] ); ?>">
						<img src="<?php echo esc_url( $short['thumb_large'] ); ?>" alt="" width="405" height="720" draggable="false"<?php echo $i > 3 && $i < $count - 3 ? ' loading="lazy"' : ''; ?>>
						<span class="shorts-hero__shine" aria-hidden="true"></span>
						<span class="shorts-hero__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="shorts-hero__rank" aria-hidden="true">#<?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<button class="shorts-hero__arrow shorts-hero__arrow--next" type="button" data-cf-next aria-label="<?php esc_attr_e( 'Next Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		<span class="shorts-hero__floor" aria-hidden="true"></span>
	</div>

	<div class="shorts-hero__caption is-in" aria-live="polite">
		<h2 class="shorts-hero__name" data-cf-title><?php echo esc_html( $first['title'] ); ?></h2>
		<div class="shorts-hero__meta">
			<?php list( $views, $when ) = $meta_for( $first ); ?>
			<span class="shorts-hero__chip"><?php echo bdtv_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-cf-views><?php echo esc_html( $views ); ?></span></span>
			<span class="shorts-hero__chip"><?php echo bdtv_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-cf-when><?php echo esc_html( $when ); ?></span></span>
			<button class="btn btn-primary rounded-full shorts-hero__watch" type="button" data-cf-watch><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Watch now', 'bdtv' ); ?></button>
		</div>
	</div>

	<div class="shorts-hero__dots" role="group" aria-label="<?php esc_attr_e( 'Choose a Short', 'bdtv' ); ?>">
		<?php foreach ( $shorts as $i => $short ) : ?>
			<?php /* translators: 1: position, 2: title. */ ?>
			<button class="shorts-hero__dot" type="button" data-cf-dot="<?php echo esc_attr( (string) $i ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Short %1$d: %2$s', 'bdtv' ), $i + 1, $short['title'] ) ); ?>"><span></span></button>
		<?php endforeach; ?>
	</div>
</section>
