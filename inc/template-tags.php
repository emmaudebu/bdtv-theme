<?php
/**
 * Rendering helpers.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of a published page by path, or ''.
 *
 * @param string $path Page path, e.g. channel.
 * @return string
 */
function bdtv_page_url( $path ) {
	$page = get_page_by_path( $path );
	return ( $page && 'publish' === $page->post_status ) ? (string) get_permalink( $page ) : '';
}

/**
 * The Channel page, optionally playing a video.
 *
 * @param string $video_id Video ID.
 * @return string
 */
function bdtv_channel_url( $video_id = '' ) {
	$url = bdtv_page_url( 'channel' );
	if ( '' === $url ) {
		return $video_id ? 'https://www.youtube.com/watch?v=' . rawurlencode( $video_id ) : 'https://www.youtube.com/channel/' . bdtv_option( 'channel_id' );
	}
	return $video_id ? add_query_arg( 'v', $video_id, $url ) : $url;
}

/**
 * The posts page (Insights).
 *
 * @return string
 */
function bdtv_blog_url() {
	$page_id = (int) get_option( 'page_for_posts' );
	return $page_id ? (string) get_permalink( $page_id ) : home_url( '/' );
}

/**
 * "14:22" or "1:02:03".
 *
 * @param int $seconds Duration.
 * @return string
 */
function bdtv_duration( $seconds ) {
	$seconds = (int) $seconds;
	if ( $seconds <= 0 ) {
		return '';
	}
	$h = intdiv( $seconds, 3600 );
	$m = intdiv( $seconds % 3600, 60 );
	$s = $seconds % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
}

/**
 * "30/11/26" in Lagos time.
 *
 * @param string|int $time ISO string or timestamp.
 * @return string
 */
function bdtv_date_short( $time ) {
	$ts = is_numeric( $time ) ? (int) $time : strtotime( (string) $time );
	return $ts ? wp_date( 'd/m/y', $ts, new DateTimeZone( 'Africa/Lagos' ) ) : '';
}

/**
 * First paragraph of a YouTube description, without links and hashtags.
 *
 * @param string $text  Description.
 * @param int    $chars Maximum length.
 * @return string
 */
function bdtv_video_summary( $text, $chars = 220 ) {
	$para = trim( (string) preg_split( '/\R\s*\R/', trim( $text ) )[0] );
	$para = trim( preg_replace( array( '#https?://\S+#', '/(^|\s)#\w+/u', '/\s+/' ), array( '', '', ' ' ), $para ) );
	return mb_strlen( $para ) > $chars ? rtrim( mb_substr( $para, 0, $chars - 1 ) ) . '…' : $para;
}

/**
 * Minutes to read a post.
 *
 * @param WP_Post|int|null $post Post.
 * @return int
 */
function bdtv_read_minutes( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Section heading: eyebrow, title and an optional link.
 *
 * @param array $args { eyebrow, title, id, link, link_text, tag }.
 */
function bdtv_section_head( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'eyebrow'   => '',
			'title'     => '',
			'id'        => '',
			'link'      => '',
			'link_text' => '',
			'tag'       => 'h2',
		)
	);
	?>
	<div class="section-head">
		<div class="section-head__text">
			<?php if ( $args['eyebrow'] ) : ?>
				<span class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></span>
			<?php endif; ?>
			<<?php echo tag_escape( $args['tag'] ); ?> class="t-headline-md"<?php echo $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : ''; ?>><?php echo esc_html( $args['title'] ); ?></<?php echo tag_escape( $args['tag'] ); ?>>
		</div>
		<?php if ( $args['link'] ) : ?>
			<a class="link-arrow" href="<?php echo esc_url( $args['link'] ); ?>"><?php echo esc_html( $args['link_text'] ); ?><?php echo bdtv_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Data attributes that let a card or queue item play in the page's player.
 *
 * @param array  $video Video.
 * @param string $meta  Meta line shown above the title.
 * @return string
 */
function bdtv_video_data_attrs( $video, $meta ) {
	$attrs = array(
		'data-bdtv-select' => $video['id'],
		'data-title'       => $video['title'],
		'data-desc'        => bdtv_video_summary( $video['description'], 400 ),
		'data-meta'        => $meta,
		'data-duration'    => bdtv_duration( $video['duration'] ),
		'data-thumb'       => $video['thumb_large'],
		'data-live'        => 'live' === $video['live'] ? '1' : '0',
	);
	$out = '';
	foreach ( $attrs as $name => $value ) {
		$out .= sprintf( ' %s="%s"', $name, esc_attr( $value ) );
	}
	return $out;
}

/**
 * The broadcast player: poster with a play button until clicked.
 *
 * @param array|null $video Video to show.
 * @param array      $args  {
 *     @type bool   $live      Show the LIVE badge.
 *     @type string $heading   Title tag.
 *     @type string $meta      Gold meta line.
 *     @type string $meta_side Right-hand meta (Live Stream / duration).
 *     @type string $on_air    "ON AIR · 08:00 – 11:00 WAT" bar.
 *     @type string $actions   Extra buttons markup.
 *     @type bool   $share     Show a share button.
 *     @type bool   $autoplay  Start playing muted on page load (default true).
 *     @type string $class     Extra classes, e.g. a design's layout variant.
 * }
 */
function bdtv_stage( $video, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'live'      => false,
			'heading'   => 'h1',
			'meta'      => '',
			'meta_side' => '',
			'on_air'    => '',
			'actions'   => '',
			'share'     => false,
			'autoplay'  => true,
			'class'     => '',
		)
	);

	if ( ! $video ) {
		?>
		<div class="stage stage--empty" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>">
			<div class="stage__media"><p class="stage__empty"><?php esc_html_e( 'Our video feed is unavailable right now.', 'bdtv' ); ?></p></div>
			<div class="stage__body">
				<a class="btn btn-outline" href="<?php echo esc_url( 'https://www.youtube.com/channel/' . bdtv_option( 'channel_id' ) ); ?>"><?php esc_html_e( 'Watch on YouTube', 'bdtv' ); ?></a>
			</div>
		</div>
		<?php
		return;
	}
	$duration = bdtv_duration( $video['duration'] );
	$GLOBALS['bdtv_stages'] = ( $GLOBALS['bdtv_stages'] ?? 0 ) + 1;
	?>
	<div class="stage<?php echo $args['live'] ? ' is-live' : ''; ?><?php echo $args['class'] ? ' ' . esc_attr( $args['class'] ) : ''; ?>" data-theme="<?php echo esc_attr( bdtv_dark_theme() ); ?>" data-bdtv-player data-video-id="<?php echo esc_attr( $video['id'] ); ?>"<?php echo $args['autoplay'] ? ' data-autoplay' : ''; ?>>
		<div class="stage__screen" data-bdtv-screen>
			<?php // Shown only while docked as the mini player (main.js). ?>
			<div class="stage__mini-head">
				<span class="stage__mini-text">
					<span class="stage__mini-label"><span class="dot" aria-hidden="true"></span><span class="stage__mini-now"><?php esc_html_e( 'Now playing', 'bdtv' ); ?></span><span class="stage__mini-live"><?php esc_html_e( 'Live', 'bdtv' ); ?></span></span>
					<span class="stage__mini-title" data-bdtv-mini-title><?php echo esc_html( $video['title'] ); ?></span>
				</span>
				<button class="stage__mini-btn" type="button" data-bdtv-float-back aria-label="<?php esc_attr_e( 'Back to the video', 'bdtv' ); ?>" title="<?php esc_attr_e( 'Back to the video', 'bdtv' ); ?>">
					<?php echo bdtv_icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<button class="stage__mini-btn" type="button" data-bdtv-float-close aria-label="<?php esc_attr_e( 'Close the mini player', 'bdtv' ); ?>" title="<?php esc_attr_e( 'Close', 'bdtv' ); ?>">
					<?php echo bdtv_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
			<div class="stage__media" data-bdtv-media>
				<img class="stage__poster" data-bdtv-poster src="<?php echo esc_url( $video['thumb_large'] ); ?>" alt="" width="1280" height="720">
				<span class="stage__scrim" aria-hidden="true"></span>
				<div class="stage__badges">
					<?php if ( $args['live'] ) : ?>
						<span class="badge badge-primary font-bold uppercase" role="status"><span class="dot" aria-hidden="true"></span><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
					<?php else : ?>
						<span class="badge badge-accent badge-soft font-bold uppercase"><?php esc_html_e( 'Now Playing', 'bdtv' ); ?></span>
						<?php if ( $duration ) : ?>
							<span class="badge badge-neutral font-mono" data-bdtv-duration><?php echo esc_html( $duration ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
				</div>
				<button class="stage__play" type="button" data-bdtv-play aria-label="<?php echo esc_attr( sprintf( /* translators: %s: video title. */ __( 'Play %s', 'bdtv' ), $video['title'] ) ); ?>">
					<?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<?php if ( $args['on_air'] ) : ?>
					<div class="stage__bar"><span class="t-mono-sm"><?php echo esc_html( $args['on_air'] ); ?></span></div>
				<?php endif; ?>
			</div>

			<?php // BDTV controls sit below the picture: YouTube's terms forbid overlays on the player. ?>
			<div class="controls" data-bdtv-controls hidden>
				<input class="controls__seek range range-primary range-xs w-full" type="range" min="0" max="1000" step="1" value="0" data-bdtv-seek aria-label="<?php esc_attr_e( 'Seek', 'bdtv' ); ?>">
				<div class="controls__row">
					<button class="btn btn-sm btn-circle btn-ghost" type="button" data-bdtv-toggle aria-label="<?php esc_attr_e( 'Pause', 'bdtv' ); ?>" data-label-play="<?php esc_attr_e( 'Play', 'bdtv' ); ?>" data-label-pause="<?php esc_attr_e( 'Pause', 'bdtv' ); ?>">
						<?php echo bdtv_icon( 'pause', 'controls__pause' ) . bdtv_icon( 'play', 'controls__resume' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
					<div class="controls__sound">
						<button class="controls__mute btn btn-sm btn-circle btn-ghost" type="button" data-bdtv-mute aria-label="<?php esc_attr_e( 'Unmute', 'bdtv' ); ?>" data-label-mute="<?php esc_attr_e( 'Mute', 'bdtv' ); ?>" data-label-unmute="<?php esc_attr_e( 'Unmute', 'bdtv' ); ?>">
							<?php echo bdtv_icon( 'volume', 'controls__on' ) . bdtv_icon( 'muted', 'controls__off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="controls__hint"><?php esc_html_e( 'Tap to unmute', 'bdtv' ); ?></span>
							<span class="controls__hint controls__hint--short"><?php esc_html_e( 'Unmute', 'bdtv' ); ?></span>
						</button>
						<input class="controls__volume range range-xs" type="range" min="0" max="100" step="1" value="100" data-bdtv-volume aria-label="<?php esc_attr_e( 'Volume', 'bdtv' ); ?>">
					</div>
					<span class="controls__time" data-bdtv-time><span>0:00</span><span class="controls__length"> / <?php echo esc_html( $duration ?: '0:00' ); ?></span></span>
					<button class="controls__live btn btn-xs btn-primary rounded-full" type="button" data-bdtv-golive>
						<span class="dot" aria-hidden="true"></span><span data-bdtv-live-label><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
					</button>
					<?php // Live: how many are watching now; otherwise total views (main.js, inc/viewers.php). Not in the mini player. ?>
					<?php if ( bdtv_show_viewers() ) : ?>
						<span class="viewers" data-bdtv-viewers hidden>
							<span class="viewers__crowd" aria-hidden="true"><i></i><i></i><i></i></span>
							<span class="viewers__pulse" aria-hidden="true"></span>
							<?php echo bdtv_icon( 'eye', 'viewers__eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<b class="viewers__count" data-bdtv-viewers-count>0</b>
							<span class="viewers__label" data-bdtv-viewers-label></span>
						</span>
					<?php endif; ?>
					<span class="controls__spacer"></span>
					<button class="btn btn-sm btn-circle btn-ghost" type="button" data-bdtv-fullscreen aria-label="<?php esc_attr_e( 'Full screen', 'bdtv' ); ?>" data-label-enter="<?php esc_attr_e( 'Full screen', 'bdtv' ); ?>" data-label-exit="<?php esc_attr_e( 'Exit full screen', 'bdtv' ); ?>">
						<?php echo bdtv_icon( 'expand', 'controls__expand' ) . bdtv_icon( 'collapse', 'controls__collapse' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</button>
				</div>
			</div>
		</div>
		<div class="stage__body">
			<div class="stage__meta">
				<?php // The cover badge hides once the video plays, so repeat it here. ?>
				<span class="badge badge-primary font-bold uppercase stage__live"><span class="dot" aria-hidden="true"></span><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
				<span class="eyebrow" data-bdtv-meta><?php echo esc_html( $args['meta'] ); ?></span>
				<?php if ( $args['share'] ) : ?>
					<button class="btn btn-ghost btn-sm" type="button" data-bdtv-share>
						<?php echo bdtv_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span data-bdtv-share-label><?php esc_html_e( 'Share', 'bdtv' ); ?></span>
					</button>
				<?php elseif ( $args['meta_side'] ) : ?>
					<span class="t-mono-sm muted"><?php echo esc_html( $args['meta_side'] ); ?></span>
				<?php endif; ?>
			</div>
			<<?php echo tag_escape( $args['heading'] ); ?> class="stage__title t-headline-lg" data-bdtv-title><?php echo esc_html( $video['title'] ); ?></<?php echo tag_escape( $args['heading'] ); ?>>
			<?php $summary = bdtv_video_summary( $video['description'], 400 ); ?>
			<p class="stage__desc" data-bdtv-desc<?php echo '' === $summary ? ' hidden' : ''; ?>><?php echo esc_html( $summary ); ?></p>
			<?php if ( $args['actions'] ) : ?>
				<div class="stage__actions"><?php echo $args['actions']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?></div>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Grid of video cards, or a notice if the feed failed.
 *
 * @param array[]|WP_Error $videos Videos.
 * @param array            $args   Passed to template-parts/video-card.
 */
function bdtv_video_grid( $videos, $args = array() ) {
	if ( is_wp_error( $videos ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			printf( '<p class="notice">%s</p>', esc_html( $videos->get_error_message() ) );
		}
		return;
	}
	if ( ! $videos ) {
		printf( '<p class="notice">%s</p>', esc_html__( 'No videos yet.', 'bdtv' ) );
		return;
	}

	echo '<div class="grid-3">';
	foreach ( $videos as $video ) {
		get_template_part( 'template-parts/video-card', null, array( 'video' => $video ) + $args );
	}
	echo '</div>';
}

/**
 * Programme label for a video if it belongs to a flagship's recent episodes.
 *
 * @param string $video_id Video ID.
 * @return string Programme title or ''.
 */
function bdtv_video_programme( $video_id ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( bdtv_get_programmes( true ) as $programme ) {
			$videos = bdtv_programme_videos( $programme, 24 );
			foreach ( is_wp_error( $videos ) ? array() : $videos as $video ) {
				$map[ $video['id'] ] = get_the_title( $programme );
			}
		}
	}
	return $map[ $video_id ] ?? '';
}

/**
 * Short form of a large number: 31,500 → 31.5K, 1,618,076 → 1.6M.
 *
 * @param int $number Number.
 * @return string
 */
function bdtv_compact_number( $number ) {
	foreach ( array( 1000000000 => 'B', 1000000 => 'M', 1000 => 'K' ) as $size => $suffix ) {
		if ( $number >= $size ) {
			return rtrim( rtrim( number_format_i18n( $number / $size, 1 ), '0' ), '.' ) . $suffix;
		}
	}
	return number_format_i18n( $number );
}

/**
 * "3 hours ago" for the past week, then a date ("28 Nov 2026").
 *
 * @param string $published ISO time.
 * @return string
 */
function bdtv_time_ago( $published ) {
	$ts = strtotime( (string) $published );
	if ( ! $ts ) {
		return '';
	}
	if ( time() - $ts < WEEK_IN_SECONDS ) {
		/* translators: %s: time span, e.g. 3 hours. */
		return sprintf( __( '%s ago', 'bdtv' ), human_time_diff( $ts ) );
	}
	return wp_date( 'j M Y', $ts, new DateTimeZone( 'Africa/Lagos' ) );
}
