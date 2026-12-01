<?php
/**
 * Video card: a tall card tinted by its own thumbnail. The picture fades
 * into a blurred copy of itself, with the title and duration, a short
 * summary, show and time chips, and a Watch now button over it.
 *
 * Opens the video on the Channel page, in a programme's watch page, or
 * (mode "select") plays it in this page's player.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array   $video        Video.
 *     @type string  $mode         link (default) or select.
 *     @type string  $eyebrow      Show label; defaults to the video's programme.
 *     @type bool    $eyebrow_date Hide the show chip, e.g. on the show's own page.
 *     @type WP_Post $programme    Open in this programme's watch page.
 * }
 */

defined( 'ABSPATH' ) || exit;

$video    = $args['video'];
$mode     = $args['mode'] ?? 'link';
$show     = $args['eyebrow'] ?? ( empty( $args['eyebrow_date'] ) ? bdtv_video_programme( $video['id'] ) : '' );
$when     = bdtv_time_ago( $video['published'] );
$summary  = bdtv_video_summary( $video['description'], 150 );
$live     = 'live' === $video['live'];
$duration = bdtv_duration( $video['duration'] );
$fresh    = ! $live && strtotime( $video['published'] ) > time() - DAY_IN_SECONDS;
$tag      = 'select' === $mode ? 'button' : 'a';
$url      = empty( $args['programme'] ) ? bdtv_channel_url( $video['id'] ) : bdtv_programme_watch_url( $args['programme'], $video['id'] );
?>
<<?php echo tag_escape( $tag ); ?> class="vcard" style="--vcard-img: url('<?php echo esc_url( $video['thumb'] ); ?>')"
	<?php if ( 'select' === $mode ) : ?>
		type="button"<?php echo bdtv_video_data_attrs( $video, implode( ' · ', array_filter( array( $show, bdtv_date_short( $video['published'] ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php else : ?>
		href="<?php echo esc_url( $url ); ?>"
	<?php endif; ?>
>
	<span class="vcard__backdrop" aria-hidden="true"></span>
	<span class="vcard__media">
		<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" width="480" height="270">
		<?php if ( $live ) : ?>
			<span class="vcard__flag vcard__flag--live"><span class="sx-live__dot" aria-hidden="true"></span><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
		<?php elseif ( $fresh ) : ?>
			<span class="vcard__flag"><?php esc_html_e( 'New', 'bdtv' ); ?></span>
		<?php endif; ?>
	</span>
	<span class="vcard__body">
		<span class="vcard__head">
			<span class="vcard__title"><?php echo esc_html( $video['title'] ); ?></span>
			<?php if ( $duration && ! $live ) : ?>
				<span class="vcard__pill"><?php echo esc_html( $duration ); ?></span>
			<?php endif; ?>
		</span>
		<?php if ( $summary ) : ?>
			<span class="vcard__desc"><?php echo esc_html( $summary ); ?></span>
		<?php endif; ?>
		<?php if ( $show || $when ) : ?>
			<span class="vcard__chips">
				<?php if ( $show ) : ?>
					<span class="vcard__chip"><?php echo bdtv_icon( 'tv' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $show ); ?></span>
				<?php endif; ?>
				<?php if ( $when ) : ?>
					<span class="vcard__chip"><?php echo bdtv_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $when ); ?></span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
		<span class="vcard__cta"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $live ? __( 'Watch live', 'bdtv' ) : __( 'Watch now', 'bdtv' ) ); ?></span>
	</span>
</<?php echo tag_escape( $tag ); ?>>
