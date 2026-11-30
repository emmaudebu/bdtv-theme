<?php
/**
 * Homepage: live stage and schedule, latest clips, flagship programmes.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$latest    = bdtv_get_latest_videos( 7 );
$live      = bdtv_get_live_video();
$on_air    = $live ? bdtv_schedule_on_air() : null;
$upcoming  = bdtv_schedule_upcoming( 4 );
$flagships = array_slice( bdtv_get_programmes( true ), 0, 3 );

// Feature the live broadcast, else the newest upload; the grid shows the next six.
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
	$latest = array_slice( $latest, 0, 6 );
}

$schedule_url = bdtv_page_url( 'program-schedules' ) ?: bdtv_page_url( 'programmes' );
$actions      = '';
if ( $featured ) {
	$actions = sprintf(
		'<button class="btn btn--primary" type="button" data-bdtv-play>%s%s</button><a class="btn btn--secondary" href="%s">%s</a>',
		bdtv_icon( 'play' ),
		esc_html__( 'Watch with Sound', 'bdtv' ),
		esc_url( bdtv_channel_url() ),
		esc_html__( 'Browse All Clips', 'bdtv' )
	);
}
?>

<section class="stage-grid" id="live-stage" aria-label="<?php esc_attr_e( 'Live broadcast player and schedule', 'bdtv' ); ?>">
	<?php
	bdtv_stage(
		$featured,
		array(
			'live'      => (bool) $live,
			'meta'      => get_bloginfo( 'name' ) . ( $featured ? ' · ' . bdtv_date_short( $featured['published'] ) : '' ),
			'meta_side' => $live ? __( 'Live Stream', 'bdtv' ) : __( 'Latest Broadcast', 'bdtv' ),
			'on_air'    => $on_air ? strtoupper( __( 'On Air', 'bdtv' ) ) . ' · ' . bdtv_schedule_range( $on_air ) : '',
			'actions'   => $actions,
			'autoplay'  => true,
		)
	);
	?>

	<?php if ( $upcoming['entries'] ) : ?>
		<aside class="panel panel--schedule" aria-labelledby="today-heading">
			<div>
				<div class="panel__head">
					<h2 class="t-title-lg serif" id="today-heading"><?php echo esc_html( $upcoming['label'] ); ?></h2>
					<span class="t-mono-sm muted">WAT</span>
				</div>
				<ol class="slots">
					<?php foreach ( $upcoming['entries'] as $entry ) : ?>
						<?php $status = $entry['status'] ?? ''; ?>
						<li class="slot<?php echo 'on-air' === $status ? ' slot--on-air' : ''; ?>">
							<span class="slot__time slot__time--<?php echo esc_attr( $status ?: 'later' ); ?>">
								<?php
								echo esc_html( $entry['start'] );
								if ( 'on-air' === $status ) {
									echo ' · ' . esc_html__( 'On Air', 'bdtv' );
								} elseif ( 'next' === $status ) {
									echo ' · ' . esc_html__( 'Up Next', 'bdtv' );
								}
								?>
								<?php if ( 'on-air' === $status ) : ?>
									<span class="dot dot--crimson" aria-hidden="true"></span>
								<?php endif; ?>
							</span>
							<h3 class="slot__title">
								<?php if ( $entry['url'] ) : ?>
									<a href="<?php echo esc_url( $entry['url'] ); ?>"><?php echo esc_html( $entry['title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $entry['title'] ); ?>
								<?php endif; ?>
							</h3>
							<?php if ( $entry['note'] ) : ?>
								<p class="slot__note"><?php echo esc_html( $entry['note'] ); ?></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
			<?php if ( $schedule_url ) : ?>
				<a class="panel__link" href="<?php echo esc_url( $schedule_url ); ?>"><?php esc_html_e( 'Full Weekly Schedule', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
		</aside>
	<?php endif; ?>
</section>

<section class="section" aria-labelledby="latest-clips-heading">
	<?php
	$count = bdtv_get_upload_count();
	bdtv_section_head(
		array(
			'eyebrow'   => __( 'On-Demand Broadcasts', 'bdtv' ),
			'title'     => __( 'Latest Clips & Market Updates', 'bdtv' ),
			'id'        => 'latest-clips-heading',
			'link'      => bdtv_channel_url(),
			/* translators: %s: number of videos. */
			'link_text' => $count ? sprintf( __( 'View all %s segments', 'bdtv' ), number_format_i18n( $count ) ) : __( 'View all segments', 'bdtv' ),
		)
	);
	bdtv_video_grid( $latest, array( 'desc' => true ) );
	?>
</section>

<?php if ( $flagships ) : ?>
	<section class="section" aria-labelledby="flagship-shows-heading">
		<?php
		bdtv_section_head(
			array(
				'eyebrow'   => __( 'The Lineup', 'bdtv' ),
				'title'     => __( 'Every show. Every story.', 'bdtv' ),
				'id'        => 'flagship-shows-heading',
				'link'      => bdtv_page_url( 'programmes' ),
				'link_text' => __( 'Explore all programmes', 'bdtv' ),
			)
		);
		?>
		<div class="grid-3">
			<?php foreach ( $flagships as $programme ) : ?>
				<?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme, 'variant' => 'brief' ) ); ?>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
