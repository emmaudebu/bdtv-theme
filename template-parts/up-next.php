<?php
/**
 * Up Next panel: the video playing, then what follows. Items play in the
 * page's player and the queue plays through in order.
 *
 * @package BDTV
 *
 * @var array $args {
 *     @type array[] $queue  Videos; the first is the one playing.
 *     @type int     $total  Count shown in the badge.
 *     @type string  $source Label under the heading, e.g. Latest uploads.
 * }
 */

defined( 'ABSPATH' ) || exit;

$queue = $args['queue'] ?? array();
if ( ! $queue ) {
	return;
}
$total = (int) ( $args['total'] ?? 0 );

$meta_for = function ( $video ) {
	return implode( ' · ', array_filter( array( bdtv_video_programme( $video['id'] ) ?: get_bloginfo( 'name' ), bdtv_date_short( $video['published'] ) ) ) );
};
?>
<aside class="panel playlist up-next" aria-labelledby="up-next-heading">
	<div class="panel__head">
		<div>
			<h2 class="t-title-lg serif" id="up-next-heading"><?php esc_html_e( 'Up Next', 'bdtv' ); ?></h2>
			<span class="playlist__count" data-bdtv-queue-source><?php echo esc_html( $args['source'] ?? __( 'Latest uploads', 'bdtv' ) ); ?></span>
		</div>
		<span class="count" data-bdtv-queue-count<?php echo $total ? '' : ' hidden'; ?>><?php echo esc_html( number_format_i18n( $total ) ); ?></span>
	</div>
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
