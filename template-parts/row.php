<?php
/**
 * Streaming row: a titled, horizontally scrolling list of tiles.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type string $id     Unique id.
 *     @type string $title  Row title.
 *     @type string $kicker Small label above the title.
 *     @type string $link   "See all" URL.
 *     @type array  $videos Videos (rendered as tiles), or
 *     @type array  $shows  Programme pages (rendered as posters).
 *     @type WP_Post $programme Tiles open in this programme's watch page.
 * }
 */

defined( 'ABSPATH' ) || exit;

$items = $args['videos'] ?? $args['shows'] ?? array();
if ( ! $items ) {
	return;
}
$shows = isset( $args['shows'] );
?>
<section class="row<?php echo $shows ? ' row--shows' : ''; ?>" aria-labelledby="row-<?php echo esc_attr( $args['id'] ); ?>" data-bdtv-row>
	<div class="shell row__head">
		<div>
			<?php if ( ! empty( $args['kicker'] ) ) : ?>
				<span class="row__kicker"><?php echo esc_html( $args['kicker'] ); ?></span>
			<?php endif; ?>
			<h2 class="row__title" id="row-<?php echo esc_attr( $args['id'] ); ?>">
				<?php if ( ! empty( $args['link'] ) ) : ?>
					<a href="<?php echo esc_url( $args['link'] ); ?>"><?php echo esc_html( $args['title'] ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php else : ?>
					<?php echo esc_html( $args['title'] ); ?>
				<?php endif; ?>
			</h2>
		</div>
		<div class="row__nav">
			<button class="btn btn-circle btn-sm" type="button" data-bdtv-row-prev aria-label="<?php esc_attr_e( 'Scroll back', 'bdtv' ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button class="btn btn-circle btn-sm" type="button" data-bdtv-row-next aria-label="<?php esc_attr_e( 'Scroll forward', 'bdtv' ); ?>"><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
	</div>
	<ul class="row__track" data-bdtv-row-track>
		<?php foreach ( $items as $item ) : ?>
			<li class="row__item">
				<?php
				if ( $shows ) {
					get_template_part( 'template-parts/show-tile', null, array( 'programme' => $item ) );
				} else {
					get_template_part( 'template-parts/tile', null, array( 'video' => $item, 'programme' => $args['programme'] ?? null ) );
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
