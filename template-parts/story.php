<?php
/**
 * Newsroom story built from a video: kicker, serif headline, standfirst.
 *
 * Variants: "card" (image on top), "lead" (large image beside the text),
 * "compact" (small image on the right) and "headline" (numbered, text only).
 *
 * @package BDTV
 *
 * @var array $args { video: array, variant: string, number: int, kicker: string, programme: WP_Post }
 */

defined( 'ABSPATH' ) || exit;

$video     = $args['video'];
$variant   = $args['variant'] ?? 'card';
$url       = empty( $args['programme'] ) ? bdtv_channel_url( $video['id'] ) : bdtv_programme_watch_url( $args['programme'], $video['id'] );
$kicker    = $args['kicker'] ?? ( bdtv_video_programme( $video['id'] ) ?: __( 'BDTV', 'bdtv' ) );
$live      = 'live' === $video['live'];
$duration  = bdtv_duration( $video['duration'] );
$time      = strtotime( $video['published'] );
$summary   = in_array( $variant, array( 'card', 'lead' ), true ) ? bdtv_video_summary( $video['description'], 'lead' === $variant ? 260 : 150 ) : '';
$heading   = 'lead' === $variant ? 'h2' : 'h3';
?>
<article class="story story--<?php echo esc_attr( $variant ); ?>">
	<?php if ( 'headline' === $variant ) : ?>
		<span class="story__number" aria-hidden="true"><?php echo esc_html( (string) ( $args['number'] ?? '' ) ); ?></span>
	<?php else : ?>
		<a class="story__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<img src="<?php echo esc_url( 'lead' === $variant ? $video['thumb_large'] : $video['thumb'] ); ?>" alt="" loading="lazy" width="640" height="360">
			<?php if ( $live ) : ?>
				<span class="badge badge-primary badge-sm font-bold uppercase story__flag"><?php esc_html_e( 'Live', 'bdtv' ); ?></span>
			<?php elseif ( $duration ) : ?>
				<span class="story__duration"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $duration ); ?></span>
			<?php endif; ?>
		</a>
	<?php endif; ?>
	<div class="story__body">
		<?php if ( 'headline' !== $variant ) : ?>
			<span class="story__kicker"><?php echo esc_html( $kicker ); ?></span>
		<?php endif; ?>
		<<?php echo tag_escape( $heading ); ?> class="story__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $video['title'] ); ?></a></<?php echo tag_escape( $heading ); ?>>
		<?php if ( $summary ) : ?>
			<p class="story__summary"><?php echo esc_html( $summary ); ?></p>
		<?php endif; ?>
		<?php if ( $time ) : ?>
			<time class="story__time" datetime="<?php echo esc_attr( gmdate( 'c', $time ) ); ?>"><?php echo esc_html( human_time_diff( $time ) ); ?> <?php esc_html_e( 'ago', 'bdtv' ); ?></time>
		<?php endif; ?>
	</div>
</article>
