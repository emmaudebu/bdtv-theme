<?php
/**
 * A programme's watch page (/programmes/{show}/watch/): the player with
 * the show's playlist as a numbered queue. Episodes play one after
 * another; ?v=ID opens a given episode.
 *
 * Loaded through template_include, so it is not a selectable template.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

get_header();

$page     = get_queried_object();
$title    = get_the_title( $page );
$playlist = (string) get_post_meta( $page->ID, BDTV_PLAYLIST_META, true );
$data     = bdtv_get_playlist( $playlist );
$episodes = is_wp_error( $data ) ? array() : array_values(
	array_filter(
		$data['videos'],
		function ( $video ) {
			return 'upcoming' !== $video['live'];
		}
	)
);
$total    = is_wp_error( $data ) ? 0 : $data['total'];

// Open the requested episode if it is in this playlist, else the newest.
$requested = sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$current   = $episodes[0] ?? null;
foreach ( $episodes as $episode ) {
	if ( $episode['id'] === $requested ) {
		$current = $episode;
		break;
	}
}

$meta_for = function ( $video ) use ( $title ) {
	return $title . ' · ' . bdtv_date_short( $video['published'] );
};
$airtime  = bdtv_programme_airtime( $page );
$others   = array_slice(
	array_values(
		array_filter(
			bdtv_get_programmes(),
			function ( $programme ) use ( $page ) {
				return $programme->ID !== $page->ID;
			}
		)
	),
	0,
	6
);
?>

<a class="back-link" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo bdtv_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $title ); ?></a>

<section class="stage-grid watch" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: programme. */ __( 'Watch %s', 'bdtv' ), $title ) ); ?>">
	<?php
	bdtv_stage(
		$current,
		array(
			'class'    => 'stage--watch',
			'live'     => $current && 'live' === $current['live'],
			'meta'     => $current ? $meta_for( $current ) : '',
			'share'    => true,
			'autoplay' => true,
		)
	);
	?>

	<?php if ( $episodes ) : ?>
		<aside class="panel playlist" aria-labelledby="playlist-heading">
			<div class="playlist__head">
				<span class="eyebrow"><?php esc_html_e( 'Playlist', 'bdtv' ); ?></span>
				<h2 class="t-title-lg serif" id="playlist-heading"><?php echo esc_html( $title ); ?></h2>
				<p class="playlist__count">
					<?php
					/* translators: %s: number of episodes. */
					echo esc_html( sprintf( _n( '%s episode', '%s episodes', $total, 'bdtv' ), number_format_i18n( $total ) ) );
					?>
					<?php if ( $airtime ) : ?>
						· <?php echo esc_html( $airtime ); ?>
					<?php endif; ?>
				</p>
			</div>
			<ol class="queue playlist__list" data-bdtv-playlist>
				<?php foreach ( $episodes as $i => $episode ) : ?>
					<?php $is_current = $current && $episode['id'] === $current['id']; ?>
					<li>
						<button class="queue__item<?php echo $is_current ? ' is-current' : ''; ?>" type="button"<?php echo bdtv_video_data_attrs( $episode, $meta_for( $episode ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $is_current ? ' aria-current="true"' : ''; ?>>
							<span class="queue__index" aria-hidden="true"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
							<img src="<?php echo esc_url( $episode['thumb'] ); ?>" alt="" loading="lazy" width="96" height="54">
							<span class="queue__text">
								<span class="queue__label" data-bdtv-queue-label><?php echo esc_html( $is_current ? __( 'Now Playing', 'bdtv' ) : bdtv_duration( $episode['duration'] ) ); ?></span>
								<span class="queue__title"><?php echo esc_html( $episode['title'] ); ?></span>
							</span>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $total > count( $episodes ) ) : ?>
				<a class="link-arrow playlist__more" href="<?php echo esc_url( 'https://www.youtube.com/playlist?list=' . rawurlencode( $playlist ) ); ?>" rel="noopener" target="_blank">
					<?php
					/* translators: %s: number of episodes. */
					echo esc_html( sprintf( __( 'All %s episodes on YouTube', 'bdtv' ), number_format_i18n( $total ) ) );
					?>
					<?php echo bdtv_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</aside>
	<?php endif; ?>
</section>

<section class="watch-about panel panel--roomy" aria-labelledby="about-heading">
	<div>
		<span class="eyebrow"><?php esc_html_e( 'About the show', 'bdtv' ); ?></span>
		<h2 class="t-headline-md" id="about-heading"><?php echo esc_html( $title ); ?></h2>
		<?php if ( $airtime ) : ?>
			<p class="t-mono-sm muted"><?php echo esc_html( $airtime ); ?></p>
		<?php endif; ?>
	</div>
	<?php if ( has_excerpt( $page ) ) : ?>
		<p class="muted"><?php echo esc_html( get_the_excerpt( $page ) ); ?></p>
	<?php endif; ?>
	<p><a class="link-arrow" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php esc_html_e( 'Show page', 'bdtv' ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></p>
</section>

<?php if ( $others ) : ?>
	<section class="section" aria-labelledby="more-shows-heading">
		<?php
		bdtv_section_head(
			array(
				'eyebrow'   => __( 'Keep watching', 'bdtv' ),
				'title'     => __( 'More Programmes', 'bdtv' ),
				'id'        => 'more-shows-heading',
				'link'      => bdtv_page_url( 'programmes' ),
				'link_text' => __( 'All programmes', 'bdtv' ),
			)
		);
		?>
		<div class="grid-3">
			<?php foreach ( $others as $programme ) : ?>
				<?php get_template_part( 'template-parts/programme-card', null, array( 'programme' => $programme ) ); ?>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
