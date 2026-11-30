<?php
/**
 * Weekly broadcast schedule, edited in Settings → BDTV.
 *
 * Each day is a list of lines: "08:00-11:00 | Title | Note | /link/".
 * Times are WAT (Africa/Lagos) whatever the site's timezone is.
 *
 * @package BDTV
 */

defined( 'ABSPATH' ) || exit;

/**
 * Day keys and labels, Monday first.
 *
 * @return array<string,string>
 */
function bdtv_schedule_days() {
	return array(
		'mon' => __( 'Monday', 'bdtv' ),
		'tue' => __( 'Tuesday', 'bdtv' ),
		'wed' => __( 'Wednesday', 'bdtv' ),
		'thu' => __( 'Thursday', 'bdtv' ),
		'fri' => __( 'Friday', 'bdtv' ),
		'sat' => __( 'Saturday', 'bdtv' ),
		'sun' => __( 'Sunday', 'bdtv' ),
	);
}

/**
 * Current time in Lagos.
 *
 * @return DateTimeImmutable
 */
function bdtv_lagos_now() {
	return new DateTimeImmutable( 'now', new DateTimeZone( 'Africa/Lagos' ) );
}

/**
 * Parse one schedule line.
 *
 * @param string $line Raw line.
 * @return array{start:string,end:string,title:string,note:string,url:string}|null
 */
function bdtv_schedule_parse_line( $line ) {
	if ( ! preg_match( '/^\s*(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})\s*\|\s*([^|]+?)\s*(?:\|\s*([^|]*?)\s*)?(?:\|\s*(\S*)\s*)?$/u', (string) $line, $m ) ) {
		return null;
	}
	if ( (int) $m[1] > 23 || (int) $m[3] > 24 || (int) $m[2] > 59 || (int) $m[4] > 59 ) {
		return null;
	}
	return array(
		'start' => sprintf( '%02d:%s', $m[1], $m[2] ),
		'end'   => sprintf( '%02d:%s', $m[3], $m[4] ),
		'title' => $m[5],
		'note'  => $m[6] ?? '',
		'url'   => $m[7] ?? '',
	);
}

/**
 * The whole week, each day sorted by start time.
 *
 * @return array<string,array[]>
 */
function bdtv_get_schedule() {
	static $schedule = null;
	if ( null !== $schedule ) {
		return $schedule;
	}

	$raw      = (array) get_option( 'bdtv_schedule', array() );
	$schedule = array();
	foreach ( array_keys( bdtv_schedule_days() ) as $day ) {
		$entries = array_values( array_filter( array_map( 'bdtv_schedule_parse_line', preg_split( '/\R/', (string) ( $raw[ $day ] ?? '' ) ) ) ) );
		usort(
			$entries,
			function ( $a, $b ) {
				return strcmp( $a['start'], $b['start'] );
			}
		);
		$schedule[ $day ] = $entries;
	}
	return $schedule;
}

/**
 * Whether any day has entries.
 *
 * @return bool
 */
function bdtv_has_schedule() {
	return (bool) array_filter( bdtv_get_schedule() );
}

/**
 * Today's key, e.g. mon.
 *
 * @return string
 */
function bdtv_schedule_today() {
	return strtolower( bdtv_lagos_now()->format( 'D' ) );
}

/**
 * Status of an entry today: on-air, next or ''.
 *
 * @param array  $entry   Entry.
 * @param string $next_at Start time of the next programme today.
 * @return string
 */
function bdtv_schedule_status( $entry, $next_at ) {
	$now = bdtv_lagos_now()->format( 'H:i' );
	if ( $entry['start'] <= $now && $now < $entry['end'] ) {
		return 'on-air';
	}
	return $entry['start'] === $next_at ? 'next' : '';
}

/**
 * Start time of the next programme today, or ''.
 *
 * @param array[] $entries Today's entries.
 * @return string
 */
function bdtv_schedule_next_start( $entries ) {
	$now = bdtv_lagos_now()->format( 'H:i' );
	foreach ( $entries as $entry ) {
		if ( $entry['start'] > $now ) {
			return $entry['start'];
		}
	}
	return '';
}

/**
 * What is on now and next: the rest of today, or the next day with a schedule.
 *
 * @param int $max Entries to return.
 * @return array{day:string,label:string,today:bool,entries:array[]}
 */
function bdtv_schedule_upcoming( $max = 4 ) {
	$schedule = bdtv_get_schedule();
	$days     = array_keys( $schedule );
	$today    = bdtv_schedule_today();
	$now      = bdtv_lagos_now()->format( 'H:i' );

	$remaining = array_values(
		array_filter(
			$schedule[ $today ],
			function ( $entry ) use ( $now ) {
				return $entry['end'] > $now;
			}
		)
	);
	if ( $remaining ) {
		$next = bdtv_schedule_next_start( $schedule[ $today ] );
		foreach ( $remaining as &$entry ) {
			$entry['status'] = bdtv_schedule_status( $entry, $next );
		}
		return array(
			'day'     => $today,
			'label'   => __( 'Today on BDTV', 'bdtv' ),
			'today'   => true,
			'entries' => array_slice( $remaining, 0, $max ),
		);
	}

	$index = array_search( $today, $days, true );
	for ( $i = 1; $i <= 7; $i++ ) {
		$day = $days[ ( $index + $i ) % 7 ];
		if ( $schedule[ $day ] ) {
			return array(
				'day'     => $day,
				/* translators: %s: weekday, e.g. Monday. */
				'label'   => 1 === $i ? __( 'Tomorrow on BDTV', 'bdtv' ) : sprintf( __( '%s on BDTV', 'bdtv' ), bdtv_schedule_days()[ $day ] ),
				'today'   => false,
				'entries' => array_slice( $schedule[ $day ], 0, $max ),
			);
		}
	}
	return array(
		'day'     => $today,
		'label'   => __( 'Today on BDTV', 'bdtv' ),
		'today'   => true,
		'entries' => array(),
	);
}

/**
 * The live slot right now, if any.
 *
 * @return array|null
 */
function bdtv_schedule_on_air() {
	$now = bdtv_lagos_now()->format( 'H:i' );
	foreach ( bdtv_get_schedule()[ bdtv_schedule_today() ] as $entry ) {
		if ( $entry['start'] <= $now && $now < $entry['end'] ) {
			return $entry;
		}
	}
	return null;
}

/**
 * "08:00 – 11:00 WAT".
 *
 * @param array $entry Entry.
 * @return string
 */
function bdtv_schedule_range( $entry ) {
	return $entry['start'] . ' – ' . $entry['end'] . ' WAT';
}

/**
 * Comparable form of a programme name: "Economy & Markets" → economyandmarkets.
 *
 * @param string $name Name.
 * @return string
 */
function bdtv_schedule_key( $name ) {
	return preg_replace( '/[^a-z0-9]/', '', str_replace( '&', 'and', strtolower( html_entity_decode( $name ) ) ) );
}

/**
 * When a programme airs, e.g. "Mon · Wed · Fri · 11:00 – 12:00 WAT".
 *
 * Uses the page's own airtime if set, otherwise finds schedule entries
 * that link to the page or share its name.
 *
 * @param WP_Post $page Programme page.
 * @return string
 */
function bdtv_programme_airtime( $page ) {
	$override = (string) get_post_meta( $page->ID, '_bdtv_airtime', true );
	if ( '' !== $override ) {
		return $override;
	}

	$path   = untrailingslashit( (string) wp_parse_url( get_permalink( $page ), PHP_URL_PATH ) );
	$name   = bdtv_schedule_key( get_the_title( $page ) );
	$labels = bdtv_schedule_days();
	$slots  = array();
	foreach ( bdtv_get_schedule() as $day => $entries ) {
		foreach ( $entries as $entry ) {
			$entry_path = untrailingslashit( (string) wp_parse_url( $entry['url'], PHP_URL_PATH ) );
			if ( ( '' !== $entry_path && $entry_path === $path ) || bdtv_schedule_key( $entry['title'] ) === $name ) {
				$slots[ bdtv_schedule_range( $entry ) ][] = $day;
			}
		}
	}
	if ( ! $slots ) {
		return '';
	}

	// Most frequent time slot.
	uasort(
		$slots,
		function ( $a, $b ) {
			return count( $b ) - count( $a );
		}
	);
	$range = (string) key( $slots );
	$days  = array_unique( current( $slots ) );

	if ( 7 === count( $days ) ) {
		$when = __( 'Daily', 'bdtv' );
	} elseif ( array( 'mon', 'tue', 'wed', 'thu', 'fri' ) === array_values( $days ) ) {
		$when = __( 'Mon – Fri', 'bdtv' );
	} else {
		$when = implode(
			' · ',
			array_map(
				function ( $day ) use ( $labels ) {
					return mb_substr( $labels[ $day ], 0, 3 );
				},
				$days
			)
		);
	}
	return $when . ' · ' . $range;
}
