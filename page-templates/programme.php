<?php
/**
 * Template Name: Programme
 *
 * A programme page: its playlist in a player plus a grid of episodes.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$playlist = get_post_meta( get_the_ID(), BDTV_PLAYLIST_META, true );
	$videos   = $playlist ? bdtv_get_playlist_videos( $playlist, 24 ) : array();
	?>
	<section class="section">
		<div class="container">
			<h1 class="page-title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="page-lede"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>

			<?php
			if ( ! is_wp_error( $videos ) && $videos ) {
				bdtv_player( $videos[0] );
			}
			?>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<h2 class="section__title"><?php esc_html_e( 'Episodes', 'bdtv' ); ?></h2>
			<?php
			if ( $playlist ) {
				bdtv_video_grid( $videos );
			} elseif ( current_user_can( 'edit_page', get_the_ID() ) ) {
				printf( '<p class="notice">%s</p>', esc_html__( 'Add a YouTube playlist in the Programme playlist box when editing this page.', 'bdtv' ) );
			}
			?>
		</div>
	</section>
	<?php
endwhile;

get_footer();
