<?php
/**
 * Streaming programme poster: cover with the show name over a shade.
 *
 * @package BDTV
 *
 * @var array $args { programme: WP_Post }
 */

defined( 'ABSPATH' ) || exit;

$programme = $args['programme'];
$cover     = bdtv_programme_cover( $programme );
$airtime   = bdtv_programme_airtime( $programme );
$badge     = (string) get_post_meta( $programme->ID, '_bdtv_badge', true );
?>
<a class="show-tile" href="<?php echo esc_url( get_permalink( $programme ) ); ?>">
	<?php if ( $cover ) : ?>
		<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy" width="480" height="270">
	<?php endif; ?>
	<span class="show-tile__shade" aria-hidden="true"></span>
	<?php if ( $badge ) : ?>
		<span class="show-tile__badge"><?php echo esc_html( $badge ); ?></span>
	<?php endif; ?>
	<span class="show-tile__text">
		<span class="show-tile__name"><?php echo esc_html( get_the_title( $programme ) ); ?></span>
		<?php if ( $airtime ) : ?>
			<span class="show-tile__time"><?php echo esc_html( $airtime ); ?></span>
		<?php endif; ?>
	</span>
</a>
