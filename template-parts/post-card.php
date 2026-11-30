<?php
/**
 * Post card for Insights. Use inside the loop.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$category = get_the_category();
$eyebrow  = implode( ' · ', array_filter( array( $category ? $category[0]->name : '', bdtv_date_short( get_post_time( 'U', true ) ) ) ) );
?>
<a class="card card--post" href="<?php the_permalink(); ?>">
	<span>
		<span class="card__thumb">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
			<?php endif; ?>
		</span>
		<span class="card__body card__body--roomy">
			<span class="eyebrow"><?php echo esc_html( $eyebrow ); ?></span>
			<span class="card__title card__title--serif"><?php the_title(); ?></span>
			<span class="card__desc"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></span>
		</span>
	</span>
	<span class="card__foot">
		<?php /* translators: %d: minutes. */ ?>
		<span class="t-mono-sm"><?php echo esc_html( sprintf( _n( '%d min read', '%d min read', bdtv_read_minutes(), 'bdtv' ), bdtv_read_minutes() ) ); ?></span>
		<span class="text-link"><?php esc_html_e( 'Read More', 'bdtv' ); ?></span>
	</span>
</a>
