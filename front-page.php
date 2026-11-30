<?php
/**
 * Homepage: live stream (or newest upload), latest videos, programmes.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$latest     = bdtv_get_latest_videos( 13 );
$live       = bdtv_get_live_video();
$programmes = bdtv_get_programmes();

// Feature the live broadcast, else the newest upload; the grid shows the next 12.
$featured = $live;
if ( ! is_wp_error( $latest ) ) {
	if ( $live ) {
		$latest = array_values(
			array_filter(
				$latest,
				function ( $video ) use ( $live ) {
					return $video['id'] !== $live['id'];
				}
			)
		);
	} elseif ( $latest ) {
		$featured = array_shift( $latest );
	}
	$latest = array_slice( $latest, 0, 12 );
}
?>

<section class="section section--watch" id="watch">
	<div class="container">
		<?php if ( $featured ) : ?>
			<?php bdtv_player( $featured, (bool) $live ); ?>
		<?php elseif ( is_wp_error( $latest ) && current_user_can( 'manage_options' ) ) : ?>
			<p class="notice"><?php echo esc_html( $latest->get_error_message() ); ?></p>
		<?php endif; ?>
	</div>
</section>

<section class="section">
	<div class="container">
		<h2 class="section__title"><?php esc_html_e( 'Latest', 'bdtv' ); ?></h2>
		<?php bdtv_video_grid( $latest ); ?>
	</div>
</section>

<?php if ( $programmes ) : ?>
	<section class="section">
		<div class="container">
			<h2 class="section__title"><?php esc_html_e( 'Programmes', 'bdtv' ); ?></h2>
			<ul class="programme-grid">
				<?php foreach ( $programmes as $programme ) : ?>
					<li><?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
