<?php
/**
 * Template Name: Programme
 *
 * One show: hero, show desk and recent episodes from its playlist.
 * The description is the page excerpt.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$page     = get_queried_object();
$playlist = (string) get_post_meta( $page->ID, BDTV_PLAYLIST_META, true );
$videos   = $playlist ? bdtv_programme_videos( $page, 12 ) : array();
$latest   = ( ! is_wp_error( $videos ) && $videos ) ? $videos[0] : null;
$cover    = bdtv_programme_cover( $page, true );
$badge    = (string) get_post_meta( $page->ID, '_bdtv_badge', true );
$airtime  = bdtv_programme_airtime( $page );
$desk     = (string) get_post_meta( $page->ID, '_bdtv_desk', true );
$hosts    = bdtv_programme_hosts( $page );
$parent   = $page->post_parent ? get_post( $page->post_parent ) : get_page_by_path( 'programmes' );
$title    = get_the_title( $page );
?>

<?php if ( $parent ) : ?>
	<a class="back-link" href="<?php echo esc_url( get_permalink( $parent ) ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'All Programmes', 'bdtv' ); ?></a>
<?php endif; ?>

<section class="feature feature--show" aria-label="<?php echo esc_attr( $title ); ?>"<?php echo $cover ? ' style="--sx-backdrop: url(\'' . esc_url( $cover ) . '\')"' : ''; ?>>
	<div class="feature__ambient" aria-hidden="true"></div>
	<div class="feature__media">
		<?php if ( $cover ) : ?>
			<img src="<?php echo esc_url( $cover ); ?>" alt="" width="1280" height="720">
		<?php endif; ?>
		<?php if ( $badge ) : ?>
			<span class="badge badge-primary font-bold uppercase"><?php echo esc_html( $badge ); ?></span>
		<?php endif; ?>
	</div>
	<div class="feature__body">
		<div class="feature__text">
			<?php if ( $airtime ) : ?>
				<span class="eyebrow"><?php echo esc_html( $airtime ); ?></span>
			<?php endif; ?>
			<h1 class="t-headline-lg"><?php echo esc_html( $title ); ?></h1>
			<?php if ( has_excerpt( $page ) ) : ?>
				<p class="t-body-lg muted"><?php echo esc_html( get_the_excerpt( $page ) ); ?></p>
			<?php endif; ?>
		</div>
		<div class="feature__actions">
			<?php if ( $latest ) : ?>
				<a class="btn btn-primary" href="<?php echo esc_url( bdtv_channel_url( $latest['id'] ) ); ?>"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Play Latest Episode', 'bdtv' ); ?></a>
			<?php endif; ?>
			<a class="btn btn-outline" href="<?php echo esc_url( bdtv_channel_url() ); ?>"><?php esc_html_e( 'Full Channel Archive', 'bdtv' ); ?></a>
		</div>
	</div>
</section>

<?php if ( $desk || $hosts ) : ?>
	<section class="desk" aria-labelledby="desk-heading">
		<div class="panel">
			<h2 class="t-headline-md" id="desk-heading"><?php esc_html_e( 'Show Desk', 'bdtv' ); ?></h2>
			<?php if ( $desk ) : ?>
				<p class="muted"><?php echo esc_html( $desk ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $hosts ) : ?>
			<div class="desk__hosts">
				<?php foreach ( $hosts as list( $name, $role ) ) : ?>
					<div class="panel host">
						<div class="avatar avatar-placeholder" aria-hidden="true"><div class="w-12 rounded-full bg-neutral text-neutral-content"><span class="font-serif text-lg font-bold"><?php echo esc_html( bdtv_initials( $name ) ); ?></span></div></div>
						<div>
							<h3 class="t-title-md"><?php echo esc_html( $name ); ?></h3>
							<?php if ( $role ) : ?>
								<span class="eyebrow"><?php echo esc_html( $role ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>

<section class="section" aria-labelledby="episodes-heading">
	<?php
	bdtv_section_head(
		array(
			'eyebrow'   => __( 'Episode Archive', 'bdtv' ),
			/* translators: %s: programme title. */
			'title'     => sprintf( __( 'Recent %s Episodes', 'bdtv' ), $title ),
			'id'        => 'episodes-heading',
			'link'      => $playlist ? 'https://www.youtube.com/playlist?list=' . rawurlencode( $playlist ) : '',
			'link_text' => __( 'View all episodes', 'bdtv' ),
		)
	);
	if ( $playlist ) {
		bdtv_video_grid( $videos, array( 'eyebrow_date' => true ) );
	} elseif ( current_user_can( 'edit_page', $page->ID ) ) {
		printf( '<p class="notice">%s</p>', esc_html__( 'Add a YouTube playlist in the Programme box when editing this page.', 'bdtv' ) );
	}
	?>
</section>

<?php
get_footer();
