<?php
/**
 * Premium Streaming homepage: cinematic live hero, today's line-up,
 * then rows of episodes per programme.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$latest    = bdtv_get_latest_videos( 13 );
$live      = bdtv_get_live_video();
$on_air    = $live ? bdtv_schedule_on_air() : null;
$upcoming  = bdtv_schedule_upcoming( 6 );
$flagships = array_slice( bdtv_get_programmes( true ), 0, 3 );

// Feature the live broadcast, else the newest upload.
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
}

$programme = $featured ? bdtv_video_programme( $featured['id'] ) : '';
$actions   = '';
if ( $featured ) {
	$actions = sprintf(
		'<button class="btn btn-primary btn-lg rounded-full" type="button" data-bdtv-play>%s%s</button><a class="btn btn-lg rounded-full sx-hero__secondary" href="%s">%s</a>',
		bdtv_icon( 'play' ),
		esc_html__( 'Watch with Sound', 'bdtv' ),
		esc_url( bdtv_channel_url() ),
		esc_html__( 'Browse Channel', 'bdtv' )
	);
}
$schedule_url = bdtv_page_url( 'program-schedules' ) ?: bdtv_page_url( 'programmes' );
?>

<section class="sx-hero" id="live-stage" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" aria-label="<?php esc_attr_e( 'Now playing', 'bdtv' ); ?>"<?php echo $featured ? ' style="--sx-backdrop: url(\'' . esc_url( $featured['thumb_large'] ) . '\')"' : ''; ?>>
	<div class="sx-hero__ambient" aria-hidden="true"></div>
	<div class="shell sx-hero__inner">
		<?php
		bdtv_stage(
			$featured,
			array(
				'class'     => 'stage--hero',
				'live'      => (bool) $live,
				'meta'      => implode( ' · ', array_filter( array( $programme ?: get_bloginfo( 'name' ), $featured ? bdtv_date_short( $featured['published'] ) : '' ) ) ),
				'meta_side' => '',
				'on_air'    => $on_air ? strtoupper( __( 'On Air', 'bdtv' ) ) . ' · ' . bdtv_schedule_range( $on_air ) : '',
				'actions'   => $actions,
				'autoplay'  => true,
			)
		);
		?>
	</div>
</section>

<?php if ( $upcoming['entries'] ) : ?>
	<section class="shell sx-lineup" aria-labelledby="lineup-heading">
		<div class="sx-lineup__head">
			<h2 class="sx-lineup__title" id="lineup-heading"><?php echo esc_html( $upcoming['label'] ); ?></h2>
			<?php if ( $schedule_url ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( $schedule_url ); ?>"><?php esc_html_e( 'Full schedule', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
		</div>
		<ol class="sx-lineup__list">
			<?php foreach ( $upcoming['entries'] as $entry ) : ?>
				<?php $status = $entry['status'] ?? ''; ?>
				<li class="sx-slot<?php echo $status ? ' sx-slot--' . esc_attr( $status ) : ''; ?>">
					<span class="sx-slot__time">
						<?php echo esc_html( $entry['start'] ); ?>
						<?php if ( 'on-air' === $status ) : ?>
							<span class="badge badge-primary badge-sm font-bold uppercase"><?php esc_html_e( 'On Air', 'bdtv' ); ?></span>
						<?php elseif ( 'next' === $status ) : ?>
							<span class="badge badge-sm badge-soft font-bold uppercase"><?php esc_html_e( 'Next', 'bdtv' ); ?></span>
						<?php endif; ?>
					</span>
					<span class="sx-slot__title">
						<?php if ( $entry['url'] ) : ?>
							<a href="<?php echo esc_url( $entry['url'] ); ?>"><?php echo esc_html( $entry['title'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $entry['title'] ); ?>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
<?php endif; ?>

<div class="sx-rows">
	<?php
	if ( ! is_wp_error( $latest ) ) {
		get_template_part(
			'template-parts/row',
			null,
			array(
				'id'     => 'latest',
				'kicker' => __( 'On demand', 'bdtv' ),
				'title'  => __( 'Latest from BDTV', 'bdtv' ),
				'link'   => bdtv_channel_url(),
				'videos' => array_slice( $latest, 0, 12 ),
			)
		);
	}

	foreach ( $flagships as $flagship ) {
		$videos = bdtv_programme_videos( $flagship, 12 );
		if ( is_wp_error( $videos ) ) {
			continue;
		}
		get_template_part(
			'template-parts/row',
			null,
			array(
				'id'     => $flagship->post_name,
				'kicker' => bdtv_programme_airtime( $flagship ),
				'title'  => get_the_title( $flagship ),
				'link'      => get_permalink( $flagship ),
				'videos'    => $videos,
				'programme' => $flagship,
			)
		);
	}

	get_template_part(
		'template-parts/row',
		null,
		array(
			'id'     => 'shows',
			'kicker' => __( 'The line-up', 'bdtv' ),
			'title'  => __( 'Every Show', 'bdtv' ),
			'link'   => bdtv_page_url( 'programmes' ),
			'shows'  => bdtv_get_programmes(),
		)
	);
	?>
</div>
