<?php
/**
 * Template Name: Channel
 *
 * Video on demand: player with an Up Next queue, then the archive with a
 * tab for every programme playlist. ?v=ID opens a channel video.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$latest    = bdtv_get_latest_videos( 24 );
$latest    = is_wp_error( $latest ) ? array() : $latest;
$live      = bdtv_get_live_video();
$requested = bdtv_get_video( sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$current   = $requested ?: ( $live ?: ( $latest[0] ?? null ) );
$total     = bdtv_get_upload_count();

/**
 * Meta line for a video: programme or channel name, and date.
 *
 * @param array $video Video.
 * @return string
 */
$meta_for = function ( $video ) {
	return implode( ' · ', array_filter( array( bdtv_video_programme( $video['id'] ) ?: get_bloginfo( 'name' ), bdtv_date_short( $video['published'] ) ) ) );
};

// Up Next: the current video, then the newest uploads after it.
$queue = $current ? array( $current ) : array();
foreach ( $latest as $video ) {
	if ( count( $queue ) >= 5 ) {
		break;
	}
	if ( ! $current || $video['id'] !== $current['id'] ) {
		$queue[] = $video;
	}
}

$tabs = array(
	'all' => array(
		'label'  => __( 'All Clips', 'bdtv' ),
		'videos' => array_slice( $latest, 0, 12 ),
	),
);
// One tab per programme playlist, in the Programmes page order.
foreach ( bdtv_get_programmes() as $programme ) {
	$playlist = bdtv_get_playlist( (string) get_post_meta( $programme->ID, BDTV_PLAYLIST_META, true ) );
	$videos   = bdtv_programme_videos( $programme, 12 );
	if ( ! is_wp_error( $videos ) && $videos ) {
		$tabs[ $programme->post_name ] = array(
			'label'     => get_the_title( $programme ),
			'videos'    => $videos,
			'count'     => is_wp_error( $playlist ) ? count( $videos ) : $playlist['total'],
			'programme' => $programme,
		);
	}
}
?>

<section class="stage-grid watch" aria-label="<?php esc_attr_e( 'Now playing', 'bdtv' ); ?>">
	<?php
	bdtv_stage(
		$current,
		array(
			'live'  => $live && $current && $live['id'] === $current['id'],
			'meta'  => $current ? $meta_for( $current ) : '',
			'share' => true,
		)
	);
	?>

	<?php if ( $queue ) : ?>
		<aside class="panel playlist" aria-labelledby="up-next-heading">
			<div class="panel__head">
				<div>
					<h2 class="t-title-lg serif" id="up-next-heading"><?php esc_html_e( 'Up Next', 'bdtv' ); ?></h2>
					<span class="playlist__count" data-bdtv-queue-source><?php esc_html_e( 'Latest uploads', 'bdtv' ); ?></span>
				</div>
				<span class="count" data-bdtv-queue-count<?php echo $total ? '' : ' hidden'; ?>><?php echo esc_html( number_format_i18n( $total ) ); ?></span>
			</div>
			<?php // Filled from the selected archive tab; episodes play through in order. ?>
			<div class="queue playlist__list" data-bdtv-queue data-bdtv-playlist aria-live="polite">
				<?php foreach ( $queue as $i => $video ) : ?>
					<button class="queue__item<?php echo 0 === $i ? ' is-current' : ''; ?>" type="button"<?php echo bdtv_video_data_attrs( $video, $meta_for( $video ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo 0 === $i ? ' aria-current="true"' : ''; ?>>
						<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="96" height="54">
						<span class="queue__text">
							<span class="queue__label" data-bdtv-queue-label><?php echo esc_html( 0 === $i ? __( 'Now Playing', 'bdtv' ) : ( 'live' === $video['live'] ? __( 'LIVE', 'bdtv' ) : bdtv_duration( $video['duration'] ) ) ); ?></span>
							<span class="queue__title"><?php echo esc_html( $video['title'] ); ?></span>
						</span>
					</button>
				<?php endforeach; ?>
			</div>
		</aside>
	<?php endif; ?>
</section>

<section class="section" aria-labelledby="archive-heading" data-bdtv-tabs>
	<div class="archive-head">
		<div class="archive-head__row">
			<h2 class="t-headline-md" id="archive-heading"><?php esc_html_e( 'Broadcast Archive', 'bdtv' ); ?></h2>
			<?php if ( $total ) : ?>
				<?php /* translators: %s: number of videos. */ ?>
				<span class="t-mono-sm muted"><?php echo esc_html( sprintf( __( '%s broadcasts', 'bdtv' ), number_format_i18n( $total ) ) ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( count( $tabs ) > 1 ) : ?>
			<div class="chipbar" data-bdtv-chipbar>
				<button class="btn btn-circle btn-sm chipbar__nav chipbar__nav--prev" type="button" data-bdtv-chip-prev tabindex="-1" aria-hidden="true"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<div class="chipbar__track" role="tablist" aria-label="<?php esc_attr_e( 'Programmes', 'bdtv' ); ?>" data-bdtv-chip-track>
					<?php foreach ( array_keys( $tabs ) as $i => $key ) : ?>
						<button class="filter-chip" type="button" role="tab" id="vod-tab-<?php echo esc_attr( $key ); ?>" aria-controls="vod-panel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"<?php echo 0 === $i ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $tabs[ $key ]['label'] ); ?></button>
					<?php endforeach; ?>
				</div>
				<button class="btn btn-circle btn-sm chipbar__nav chipbar__nav--next" type="button" data-bdtv-chip-next tabindex="-1" aria-hidden="true"><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		<?php endif; ?>
	</div>

	<?php foreach ( array_keys( $tabs ) as $i => $key ) : ?>
		<div class="archive-panel" id="vod-panel-<?php echo esc_attr( $key ); ?>" data-queue-title="<?php echo esc_attr( 'all' === $key ? __( 'Latest uploads', 'bdtv' ) : $tabs[ $key ]['label'] ); ?>" data-queue-count="<?php echo esc_attr( number_format_i18n( 'all' === $key ? $total : $tabs[ $key ]['count'] ) ); ?>"<?php echo count( $tabs ) > 1 ? ' role="tabpanel" aria-labelledby="vod-tab-' . esc_attr( $key ) . '"' : ''; ?><?php echo 0 === $i ? '' : ' hidden'; ?>>
			<?php bdtv_video_grid( $tabs[ $key ]['videos'], array( 'mode' => 'select' ) ); ?>
			<p class="archive-panel__more">
				<?php if ( isset( $tabs[ $key ]['programme'] ) ) : ?>
					<a class="btn btn-primary btn-sm" href="<?php echo esc_url( bdtv_programme_watch_url( $tabs[ $key ]['programme'] ) ); ?>"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php /* translators: %s: number of episodes. */ echo esc_html( sprintf( _n( 'Play all %s episode', 'Play all %s episodes', $tabs[ $key ]['count'], 'bdtv' ), number_format_i18n( $tabs[ $key ]['count'] ) ) ); ?></a>
					<a class="link-arrow" href="<?php echo esc_url( get_permalink( $tabs[ $key ]['programme'] ) ); ?>"><?php /* translators: %s: programme. */ echo esc_html( sprintf( __( 'About %s', 'bdtv' ), $tabs[ $key ]['label'] ) ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php else : ?>
					<a class="link-arrow" href="<?php echo esc_url( 'https://www.youtube.com/channel/' . bdtv_option( 'channel_id' ) . '/videos' ); ?>" rel="noopener" target="_blank"><?php esc_html_e( 'Full archive on YouTube', 'bdtv' ); ?><?php echo bdtv_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</p>
		</div>
	<?php endforeach; ?>
</section>

<?php
get_footer();
