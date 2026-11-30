<?php
/**
 * Programme card.
 *
 * @package BDTV
 *
 * @var array $args { programme: WP_Post }
 */

defined( 'ABSPATH' ) || exit;

$programme = $args['programme'];
$cover     = bdtv_programme_cover( $programme );
?>
<a class="programme-card" href="<?php echo esc_url( get_permalink( $programme ) ); ?>">
	<span class="programme-card__thumb">
		<?php if ( $cover ) : ?>
			<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy" width="480" height="360">
		<?php endif; ?>
	</span>
	<span class="programme-card__title"><?php echo esc_html( get_the_title( $programme ) ); ?></span>
</a>
