<?php
/**
 * Homepage Shorts row: portrait cards in one scrolling row, headed in the
 * current design's style, with a link to the Shorts page.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array $shorts Shorts.
 * }
 */

defined( 'ABSPATH' ) || exit;

$shorts = $args['shorts'] ?? array();
if ( ! $shorts ) {
	return;
}
$newsroom = 'newsroom' === bdtv_design();
$nav      = sprintf(
	'<div class="row__nav"><button class="btn btn-circle btn-sm" type="button" data-bdtv-row-prev aria-label="%1$s">%2$s</button><button class="btn btn-circle btn-sm" type="button" data-bdtv-row-next aria-label="%3$s">%4$s</button></div>',
	esc_attr__( 'Scroll back', 'bdtv' ),
	bdtv_icon( 'back' ),
	esc_attr__( 'Scroll forward', 'bdtv' ),
	bdtv_icon( 'arrow' )
);
?>
<section class="row row--shorts<?php echo $newsroom ? ' nx-section' : ''; ?>" aria-labelledby="row-shorts" data-bdtv-row>
	<?php if ( $newsroom ) : ?>
		<header class="nx-section__head">
			<h2 id="row-shorts"><a href="<?php echo esc_url( bdtv_shorts_url() ); ?>"><?php esc_html_e( 'Shorts', 'bdtv' ); ?></a></h2>
			<span class="nx-section__meta"><?php esc_html_e( 'The news in a minute', 'bdtv' ); ?></span>
			<a class="link-arrow" href="<?php echo esc_url( bdtv_shorts_url() ); ?>"><?php esc_html_e( 'All Shorts', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php echo $nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</header>
	<?php else : ?>
		<div class="shell row__head">
			<div>
				<span class="row__kicker"><?php esc_html_e( 'The news in a minute', 'bdtv' ); ?></span>
				<h2 class="row__title" id="row-shorts"><a href="<?php echo esc_url( bdtv_shorts_url() ); ?>"><?php esc_html_e( 'BDTV Shorts', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></h2>
			</div>
			<?php echo $nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	<?php endif; ?>
	<ul class="row__track" data-bdtv-row-track data-bdtv-shorts>
		<?php foreach ( $shorts as $short ) : ?>
			<li class="row__item"><?php get_template_part( 'template-parts/short-card', null, array( 'video' => $short ) ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
