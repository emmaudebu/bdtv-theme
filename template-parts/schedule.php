<?php
/**
 * Weekly schedule with day tabs. Today's tab opens first.
 *
 * @package BDTV
 *
 * @var array $args { heading_tag: string }
 */

defined( 'ABSPATH' ) || exit;

$schedule = bdtv_get_schedule();
$days     = array_filter( bdtv_schedule_days(), function ( $day ) use ( $schedule ) {
	return (bool) $schedule[ $day ];
}, ARRAY_FILTER_USE_KEY );

if ( ! $days ) {
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<p class="notice">%s</p>', esc_html__( 'Add the broadcast schedule in Settings → BDTV.', 'bdtv' ) );
	}
	return;
}

$today    = bdtv_schedule_today();
$selected = isset( $days[ $today ] ) ? $today : key( $days );
$next     = bdtv_schedule_next_start( $schedule[ $today ] );
?>
<div class="schedule" data-bdtv-tabs>
	<div class="tabs tabs-box" role="tablist" aria-label="<?php esc_attr_e( 'Schedule days', 'bdtv' ); ?>">
		<?php foreach ( $days as $day => $label ) : ?>
			<button class="tab" type="button" role="tab" id="sched-tab-<?php echo esc_attr( $day ); ?>" aria-controls="sched-panel-<?php echo esc_attr( $day ); ?>" aria-selected="<?php echo $day === $selected ? 'true' : 'false'; ?>"<?php echo $day === $selected ? '' : ' tabindex="-1"'; ?>>
				<span class="tab__long"><?php echo esc_html( $label ); ?></span>
				<span class="tab__short" aria-hidden="true"><?php echo esc_html( mb_substr( $label, 0, 3 ) ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>

	<?php foreach ( $days as $day => $label ) : ?>
		<div class="schedule__panel" role="tabpanel" id="sched-panel-<?php echo esc_attr( $day ); ?>" aria-labelledby="sched-tab-<?php echo esc_attr( $day ); ?>" tabindex="0"<?php echo $day === $selected ? '' : ' hidden'; ?>>
			<?php foreach ( $schedule[ $day ] as $entry ) : ?>
				<?php $status = $day === $today ? bdtv_schedule_status( $entry, $next ) : ''; ?>
				<div class="schedule__row<?php echo 'on-air' === $status ? ' is-on-air' : ''; ?>">
					<span class="schedule__time"><?php echo esc_html( bdtv_schedule_range( $entry ) ); ?></span>
					<span class="schedule__title">
						<?php if ( $entry['url'] ) : ?>
							<a href="<?php echo esc_url( $entry['url'] ); ?>"><?php echo esc_html( $entry['title'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $entry['title'] ); ?>
						<?php endif; ?>
					</span>
					<span class="schedule__note"><?php echo esc_html( $entry['note'] ); ?></span>
					<span class="schedule__status">
						<?php
						if ( 'on-air' === $status ) {
							esc_html_e( 'On Air', 'bdtv' );
						} elseif ( 'next' === $status ) {
							esc_html_e( 'Up Next', 'bdtv' );
						}
						?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>
</div>
