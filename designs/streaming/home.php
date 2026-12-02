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
		if ( $featured ) {
			get_template_part( 'template-parts/hero-switch' );
		}
		?>
		<div class="hero-layout">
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
			// Shown in the "Player with Up Next" layout: the latest uploads beside the player.
			if ( $featured ) {
				get_template_part(
					'template-parts/up-next',
					null,
					array(
						'queue' => array_merge( array( $featured ), is_wp_error( $latest ) ? array() : array_slice( $latest, 0, 9 ) ),
						'total' => bdtv_get_upload_count(),
					)
				);
			}
			?>
		</div>
	</div>
</section>

<?php if ( $upcoming['entries'] ) : ?>
	<?php
	$lagos = bdtv_lagos_now();
	$day   = $upcoming['today'] ? $lagos : $lagos->modify( 'next ' . bdtv_schedule_days()[ $upcoming['day'] ] );
	// Timestamps for a slot today (or on the next scheduled day).
	$stamp = function ( $time ) use ( $day ) {
		return DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $day->format( 'Y-m-d' ) . ' ' . $time, new DateTimeZone( 'Africa/Lagos' ) )->getTimestamp();
	};
	?>
	<section class="shell sx-lineup" aria-labelledby="lineup-heading">
		<div class="sx-lineup__head">
			<div>
				<span class="row__kicker"><?php esc_html_e( 'Broadcast guide', 'bdtv' ); ?></span>
				<h2 class="sx-lineup__title" id="lineup-heading"><?php echo esc_html( $upcoming['label'] ); ?></h2>
			</div>
			<div class="sx-lineup__aside">
				<span class="sx-lineup__clock"><?php echo esc_html( 'Lagos · ' . $lagos->format( 'H:i' ) . ' WAT' ); ?></span>
				<?php if ( $schedule_url ) : ?>
					<a class="link-arrow" href="<?php echo esc_url( $schedule_url ); ?>"><?php esc_html_e( 'Full schedule', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</div>
		<ol class="sx-guide">
			<?php foreach ( $upcoming['entries'] as $entry ) : ?>
				<?php
				$status  = $entry['status'] ?? '';
				$from    = $stamp( $entry['start'] );
				$to      = $stamp( $entry['end'] );
				$minutes = max( 0, (int) round( ( $to - $from ) / 60 ) );
				$tag     = $entry['url'] ? 'a' : 'div';
				?>
				<li class="sx-guide__slot<?php echo $status ? ' is-' . esc_attr( $status ) : ''; ?>">
					<span class="sx-guide__time"><?php echo esc_html( $entry['start'] ); ?></span>
					<span class="sx-guide__node" aria-hidden="true"></span>
					<<?php echo tag_escape( $tag ); ?> class="sx-guide__card"<?php echo $entry['url'] ? ' href="' . esc_url( $entry['url'] ) . '"' : ''; ?>>
						<span class="sx-guide__status">
							<?php if ( 'on-air' === $status ) : ?>
								<span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'On air', 'bdtv' ); ?>
							<?php elseif ( 'next' === $status ) : ?>
								<?php /* translators: %s: time until it starts, e.g. 18 mins. */ ?>
								<?php echo esc_html( sprintf( __( 'Up next · in %s', 'bdtv' ), human_time_diff( time(), $from ) ) ); ?>
							<?php else : ?>
								<?php /* translators: %d: minutes. */ ?>
								<?php echo esc_html( $minutes >= 60 && 0 === $minutes % 60 ? sprintf( _n( '%d hour', '%d hours', $minutes / 60, 'bdtv' ), $minutes / 60 ) : sprintf( __( '%d min', 'bdtv' ), $minutes ) ); ?>
							<?php endif; ?>
						</span>
						<span class="sx-guide__title"><?php echo esc_html( $entry['title'] ); ?></span>
						<span class="sx-guide__range"><?php echo esc_html( $entry['start'] . ' – ' . $entry['end'] ); ?></span>
						<?php if ( $entry['note'] ) : ?>
							<span class="sx-guide__note"><?php echo esc_html( $entry['note'] ); ?></span>
						<?php endif; ?>
						<?php if ( 'on-air' === $status ) : ?>
							<?php $pct = $to > $from ? min( 100, max( 0, ( time() - $from ) / ( $to - $from ) * 100 ) ) : 0; ?>
							<span class="sx-guide__progress" role="progressbar" aria-label="<?php esc_attr_e( 'Programme progress', 'bdtv' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) round( $pct ) ); ?>" data-bdtv-progress data-start="<?php echo esc_attr( (string) $from ); ?>" data-end="<?php echo esc_attr( (string) $to ); ?>">
								<span style="width: <?php echo esc_attr( number_format( $pct, 1, '.', '' ) ); ?>%"></span>
							</span>
							<?php /* translators: %d: minutes. */ ?>
							<span class="sx-guide__left" data-bdtv-progress-left><?php echo esc_html( sprintf( __( '%d min left', 'bdtv' ), max( 0, (int) ceil( ( $to - time() ) / 60 ) ) ) ); ?></span>
						<?php endif; ?>
					</<?php echo tag_escape( $tag ); ?>>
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
	bdtv_shorts_row( 'latest' );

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
	bdtv_shorts_row( 'programmes' );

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
	bdtv_shorts_row( 'footer' );
	?>
</div>
