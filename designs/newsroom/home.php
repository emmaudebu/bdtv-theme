<?php
/**
 * Financial Newsroom homepage: lead broadcast with a rail (on air,
 * schedule, most recent), the latest stories, a section per flagship
 * programme and an A–Z of programmes. Stories are the channel's videos.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

$latest     = bdtv_get_latest_videos( 17 );
$live       = bdtv_get_live_video();
$on_air     = bdtv_schedule_on_air();
$upcoming   = bdtv_schedule_upcoming( 5 );
$flagships  = array_slice( bdtv_get_programmes( true ), 0, 3 );
$programmes = bdtv_get_programmes();
$latest     = is_wp_error( $latest ) ? array() : $latest;

// Lead with the live broadcast, else the newest upload.
$featured = $live;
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

$schedule_url = bdtv_page_url( 'program-schedules' ) ?: bdtv_page_url( 'programmes' );
$kicker       = $featured ? ( bdtv_video_programme( $featured['id'] ) ?: get_bloginfo( 'name' ) ) : '';
$actions      = '';
if ( $featured ) {
	$actions = sprintf(
		'<button class="btn btn-primary" type="button" data-bdtv-play>%s%s</button><a class="btn btn-outline" href="%s">%s</a>',
		bdtv_icon( 'play' ),
		esc_html__( 'Watch with Sound', 'bdtv' ),
		esc_url( bdtv_channel_url() ),
		esc_html__( 'All Videos', 'bdtv' )
	);
}
?>

<div class="shell nx-home">

	<?php $with_queue = 'queue' === bdtv_hero_layout() && $featured; ?>
	<section class="nx-lead<?php echo $with_queue ? ' nx-lead--queue' : ''; ?>" id="live-stage" aria-label="<?php esc_attr_e( 'Lead broadcast', 'bdtv' ); ?>">
		<div class="nx-lead__main">
			<?php
			bdtv_stage(
				$featured,
				array(
					'class'     => 'stage--news',
					'live'      => (bool) $live,
					'meta'      => implode( ' · ', array_filter( array( $kicker, $featured ? bdtv_date_short( $featured['published'] ) : '' ) ) ),
					'meta_side' => $live ? __( 'Live now', 'bdtv' ) : __( 'Latest broadcast', 'bdtv' ),
					'actions'   => $actions,
					'autoplay'  => true,
				)
			);
			?>
		</div>

		<?php if ( $with_queue ) : ?>
			<?php
			// "Player with Up Next" layout: the queue sits beside the player
			// and the on-air / schedule / most-recent rail moves underneath.
			get_template_part(
				'template-parts/up-next',
				null,
				array(
					'queue' => array_merge( array( $featured ), array_slice( $latest, 0, 9 ) ),
					'total' => bdtv_get_upload_count(),
				)
			);
			?>
	</section>
		<?php endif; ?>

		<aside class="nx-rail<?php echo $with_queue ? ' nx-rail--row' : ''; ?>" aria-label="<?php esc_attr_e( 'On BDTV', 'bdtv' ); ?>">
			<div class="nx-onair<?php echo $on_air ? ' is-on' : ''; ?>">
				<span class="nx-label">
					<?php if ( $on_air ) : ?>
						<span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'On Air Now', 'bdtv' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Off Air', 'bdtv' ); ?>
					<?php endif; ?>
				</span>
				<?php if ( $on_air ) : ?>
					<p class="nx-onair__title"><?php echo esc_html( $on_air['title'] ); ?></p>
					<p class="nx-onair__time"><?php echo esc_html( bdtv_schedule_range( $on_air ) ); ?></p>
				<?php else : ?>
					<p class="nx-onair__title"><?php esc_html_e( 'Catch up on demand', 'bdtv' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $upcoming['entries'] ) : ?>
				<div class="nx-rail__block">
					<h2 class="nx-label"><?php echo esc_html( $upcoming['label'] ); ?></h2>
					<ol class="nx-schedule">
						<?php foreach ( $upcoming['entries'] as $entry ) : ?>
							<li class="<?php echo 'on-air' === ( $entry['status'] ?? '' ) ? 'is-on-air' : ''; ?>">
								<span class="nx-schedule__time"><?php echo esc_html( $entry['start'] ); ?></span>
								<span class="nx-schedule__title">
									<?php if ( $entry['url'] ) : ?>
										<a href="<?php echo esc_url( $entry['url'] ); ?>"><?php echo esc_html( $entry['title'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $entry['title'] ); ?>
									<?php endif; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
					<?php if ( $schedule_url ) : ?>
						<a class="link-arrow" href="<?php echo esc_url( $schedule_url ); ?>"><?php esc_html_e( 'Full schedule', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $latest ) : ?>
				<div class="nx-rail__block">
					<h2 class="nx-label"><?php esc_html_e( 'Most Recent', 'bdtv' ); ?></h2>
					<?php foreach ( array_slice( $latest, 0, 5 ) as $i => $video ) : ?>
						<?php get_template_part( 'template-parts/story', null, array( 'video' => $video, 'variant' => 'headline', 'number' => $i + 1 ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</aside>
	<?php if ( ! $with_queue ) : ?>
	</section>
	<?php endif; ?>

	<?php if ( count( $latest ) > 5 ) : ?>
		<section class="nx-section" aria-labelledby="nx-latest">
			<header class="nx-section__head">
				<h2 id="nx-latest"><?php esc_html_e( 'Latest', 'bdtv' ); ?></h2>
				<a class="link-arrow" href="<?php echo esc_url( bdtv_channel_url() ); ?>"><?php esc_html_e( 'All videos', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</header>
			<div class="nx-grid">
				<?php foreach ( array_slice( $latest, 5, 8 ) as $video ) : ?>
					<?php get_template_part( 'template-parts/story', null, array( 'video' => $video ) ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php foreach ( $flagships as $flagship ) : ?>
		<?php
		$videos = bdtv_programme_videos( $flagship, 5 );
		if ( is_wp_error( $videos ) || ! $videos ) {
			continue;
		}
		$title = get_the_title( $flagship );
		?>
		<section class="nx-section" aria-labelledby="nx-<?php echo esc_attr( $flagship->post_name ); ?>">
			<header class="nx-section__head">
				<h2 id="nx-<?php echo esc_attr( $flagship->post_name ); ?>"><a href="<?php echo esc_url( get_permalink( $flagship ) ); ?>"><?php echo esc_html( $title ); ?></a></h2>
				<?php $airtime = bdtv_programme_airtime( $flagship ); ?>
				<?php if ( $airtime ) : ?>
					<span class="nx-section__meta"><?php echo esc_html( $airtime ); ?></span>
				<?php endif; ?>
				<?php /* translators: %s: programme. */ ?>
				<a class="link-arrow" href="<?php echo esc_url( get_permalink( $flagship ) ); ?>"><?php echo esc_html( sprintf( __( 'More from %s', 'bdtv' ), $title ) ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</header>
			<div class="nx-feature">
				<?php get_template_part( 'template-parts/story', null, array( 'video' => $videos[0], 'variant' => 'lead', 'kicker' => $title, 'programme' => $flagship ) ); ?>
				<div class="nx-feature__list">
					<?php foreach ( array_slice( $videos, 1, 4 ) as $video ) : ?>
						<?php get_template_part( 'template-parts/story', null, array( 'video' => $video, 'variant' => 'compact', 'kicker' => $title, 'programme' => $flagship ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<?php if ( $programmes ) : ?>
		<section class="nx-section" aria-labelledby="nx-programmes">
			<header class="nx-section__head">
				<h2 id="nx-programmes"><?php esc_html_e( 'Programmes A–Z', 'bdtv' ); ?></h2>
				<a class="link-arrow" href="<?php echo esc_url( bdtv_page_url( 'programmes' ) ); ?>"><?php esc_html_e( 'The line-up', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			</header>
			<?php
			$sorted = $programmes;
			usort(
				$sorted,
				function ( $a, $b ) {
					return strcasecmp( get_the_title( $a ), get_the_title( $b ) );
				}
			);
			?>
			<ul class="nx-az">
				<?php foreach ( $sorted as $programme ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $programme ) ); ?>"><?php echo esc_html( get_the_title( $programme ) ); ?></a>
						<?php $airtime = bdtv_programme_airtime( $programme ); ?>
						<?php if ( $airtime ) : ?>
							<span><?php echo esc_html( $airtime ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

</div>
