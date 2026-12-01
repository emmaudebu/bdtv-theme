<?php
/**
 * Programme card.
 *
 * Variants: "show" (cover, badge, airtime, actions; flagship lineup),
 * "brief" (text only; homepage) and "compact" (cover and title; all shows).
 *
 * @package BDTV
 *
 * @var array $args { programme: WP_Post, variant: string, lead: bool }
 */

defined( 'ABSPATH' ) || exit;

$programme = $args['programme'];
$variant   = $args['variant'] ?? 'compact';
$url       = get_permalink( $programme );
$airtime   = bdtv_programme_airtime( $programme );
$excerpt   = has_excerpt( $programme ) ? get_the_excerpt( $programme ) : '';
$title     = get_the_title( $programme );

if ( 'brief' === $variant ) : ?>
	<a class="show-brief" href="<?php echo esc_url( $url ); ?>">
		<?php if ( $airtime ) : ?>
			<span class="eyebrow"><?php echo esc_html( $airtime ); ?></span>
		<?php endif; ?>
		<h3 class="t-title-lg serif"><?php echo esc_html( $title ); ?></h3>
		<?php if ( $excerpt ) : ?>
			<p class="muted"><?php echo esc_html( $excerpt ); ?></p>
		<?php endif; ?>
	</a>
	<?php
	return;
endif;

$cover = bdtv_programme_cover( $programme, 'show' === $variant );
$badge = (string) get_post_meta( $programme->ID, '_bdtv_badge', true );

if ( 'compact' === $variant ) :
	?>
	<a class="card" href="<?php echo esc_url( $url ); ?>">
		<span class="card__thumb">
			<?php if ( $cover ) : ?>
				<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy" width="480" height="270">
			<?php endif; ?>
		</span>
		<span class="card__body">
			<?php if ( $airtime ) : ?>
				<span class="eyebrow"><?php echo esc_html( $airtime ); ?></span>
			<?php endif; ?>
			<span class="card__title"><?php echo esc_html( $title ); ?></span>
			<?php if ( $excerpt ) : ?>
				<span class="card__desc"><?php echo esc_html( $excerpt ); ?></span>
			<?php endif; ?>
			<?php $playlist = bdtv_get_playlist( (string) get_post_meta( $programme->ID, BDTV_PLAYLIST_META, true ) ); ?>
			<?php if ( ! is_wp_error( $playlist ) && $playlist['total'] ) : ?>
				<?php /* translators: %s: number of episodes. */ ?>
				<span class="card__count"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( sprintf( _n( '%s episode', '%s episodes', $playlist['total'], 'bdtv' ), number_format_i18n( $playlist['total'] ) ) ); ?></span>
			<?php endif; ?>
		</span>
	</a>
	<?php
	return;
endif;

$latest = bdtv_programme_videos( $programme, 1 );
$latest = ( ! is_wp_error( $latest ) && $latest ) ? $latest[0] : null;
$lead   = ! empty( $args['lead'] );
?>
<article class="show">
	<div>
		<a class="show__cover" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( $cover ) : ?>
				<img src="<?php echo esc_url( $cover ); ?>" alt="" loading="lazy" width="640" height="360">
			<?php endif; ?>
			<?php if ( $badge ) : ?>
				<span class="badge font-bold uppercase <?php echo $lead ? 'badge-primary' : 'badge-neutral'; ?>"><?php echo esc_html( $badge ); ?></span>
			<?php endif; ?>
		</a>
		<div class="show__body">
			<?php if ( $airtime ) : ?>
				<span class="eyebrow"><?php echo esc_html( $airtime ); ?></span>
			<?php endif; ?>
			<h2 class="t-headline-md"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h2>
			<?php if ( $excerpt ) : ?>
				<p class="muted"><?php echo esc_html( $excerpt ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<footer class="show__actions">
		<?php if ( $lead ) : ?>
			<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/#live-stage' ) ); ?>"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Watch Live', 'bdtv' ); ?></a>
		<?php elseif ( $latest ) : ?>
			<a class="btn btn-outline" href="<?php echo esc_url( bdtv_programme_watch_url( $programme ) ); ?>"><?php echo bdtv_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Latest Episode', 'bdtv' ); ?></a>
		<?php endif; ?>
		<a class="text-link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Past Episodes', 'bdtv' ); ?></a>
	</footer>
</article>
