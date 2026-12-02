<?php
/**
 * Shorts page hero: the most-watched Shorts fanned out like a hand of
 * cards. The one in the middle is lifted and ringed, its title and views
 * beneath; the rest step back on either side. It moves on by itself, and
 * visitors swipe, use the arrows or pick a side card (main.js). The middle
 * card opens in the Shorts viewer.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array $shorts Shorts, most viewed first.
 * }
 */

defined( 'ABSPATH' ) || exit;

$shorts = $args['shorts'] ?? array();
if ( ! $shorts ) {
	return;
}
$total = count( $shorts );
$GLOBALS['bdtv_shorts_cards'] = true;
?>
<section class="shorts-hero" aria-labelledby="shorts-hero-title" aria-roledescription="carousel" data-bdtv-coverflow style="--hero-img: url('<?php echo esc_url( $shorts[0]['thumb_large'] ); ?>')">
	<div class="shorts-hero__glow" aria-hidden="true"></div>

	<header class="shorts-hero__head">
		<div>
			<span class="eyebrow"><?php esc_html_e( 'The news in a minute', 'bdtv' ); ?></span>
			<h1 class="shorts-hero__title" id="shorts-hero-title"><?php esc_html_e( 'BDTV Shorts', 'bdtv' ); ?></h1>
		</div>
		<div class="shorts-hero__aside">
			<span class="shorts-hero__count" aria-hidden="true"><b data-cf-index>01</b><span>/<?php echo esc_html( str_pad( (string) $total, 2, '0', STR_PAD_LEFT ) ); ?></span></span>
			<div class="shorts-hero__nav">
				<button class="btn btn-circle btn-sm" type="button" data-cf-prev aria-label="<?php esc_attr_e( 'Previous Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button class="btn btn-circle btn-sm" type="button" data-cf-next aria-label="<?php esc_attr_e( 'Next Short', 'bdtv' ); ?>"><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</div>
	</header>

	<ul class="shorts-hero__deck" data-bdtv-shorts data-cf-deck>
		<?php foreach ( $shorts as $i => $short ) : ?>
			<?php $meta = implode( ' • ', array( bdtv_shorts_views( $short['views'] ), bdtv_time_ago( $short['published'] ) ) ); ?>
			<li class="shorts-hero__item" data-cf-item data-meta="<?php echo esc_attr( $meta ); ?>">
				<a class="shorts-hero__card" href="<?php echo esc_url( 'https://www.youtube.com/shorts/' . $short['id'] ); ?>" data-bdtv-short="<?php echo esc_attr( $short['id'] ); ?>" data-title="<?php echo esc_attr( $short['title'] ); ?>" data-views="<?php echo esc_attr( bdtv_shorts_views( $short['views'] ) ); ?>" aria-label="<?php echo esc_attr( $short['title'] ); ?>">
					<img src="<?php echo esc_url( $short['thumb_large'] ); ?>" alt="" width="405" height="720"<?php echo $i > 4 ? ' loading="lazy"' : ''; ?>>
					<span class="shorts-hero__play" aria-hidden="true"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php $first = $shorts[0]; ?>
	<div class="shorts-hero__caption" aria-live="polite">
		<h2 class="shorts-hero__name" data-cf-title><?php echo esc_html( $first['title'] ); ?></h2>
		<p class="shorts-hero__meta" data-cf-meta><?php echo esc_html( implode( ' • ', array( bdtv_shorts_views( $first['views'] ), bdtv_time_ago( $first['published'] ) ) ) ); ?></p>
	</div>
</section>
