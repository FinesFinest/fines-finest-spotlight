<?php
/**
 * Standalone test of the status logic and the daily-check logic. No WordPress needed.
 *
 * Run: php tests/test-status.php
 *
 * @package FinesFinestSpotlight
 */

define( 'ABSPATH', __DIR__ . '/' ); // Only to pass the file guards.
require __DIR__ . '/../fines-finest-spotlight/includes/class-ffspot-query.php';
require __DIR__ . '/../fines-finest-spotlight/includes/class-ffspot-cache.php';

$failures = 0;
$checks   = 0;

/**
 * Compares and reports.
 *
 * @param string $name     Case name.
 * @param mixed  $expected Expected.
 * @param mixed  $actual   Actual.
 */
function check( $name, $expected, $actual ) {
	global $failures, $checks;
	++$checks;
	if ( $expected === $actual ) {
		echo "  ok   $name\n";
	} else {
		++$failures;
		echo "  FAIL $name: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
	}
}

$today     = '2026-11-07';
$yesterday = '2026-11-06';
$tomorrow  = '2026-11-08';

echo "Status: flag only\n";
check( 'flag, no dates -> current', 'current', FFSPOT_Query::status( true, '', '', $today ) );
check( 'no flag, no dates -> archive', 'archive', FFSPOT_Query::status( false, '', '', $today ) );

echo "Status: only From\n";
check( 'from = today -> current', 'current', FFSPOT_Query::status( true, $today, '', $today ) );
check( 'from = yesterday -> current', 'current', FFSPOT_Query::status( true, $yesterday, '', $today ) );
check( 'from = tomorrow -> scheduled', 'scheduled', FFSPOT_Query::status( true, $tomorrow, '', $today ) );
check( 'no flag, from = tomorrow -> archive (flag is the master switch)', 'archive', FFSPOT_Query::status( false, $tomorrow, '', $today ) );
check( 'from far in the past -> current', 'current', FFSPOT_Query::status( true, '2020-01-01', '', $today ) );

echo "Status: only Until\n";
check( 'until = today -> current (last day counts)', 'current', FFSPOT_Query::status( true, '', $today, $today ) );
check( 'until = yesterday -> archive', 'archive', FFSPOT_Query::status( true, '', $yesterday, $today ) );
check( 'until = tomorrow -> current', 'current', FFSPOT_Query::status( true, '', $tomorrow, $today ) );
check( 'no flag, until = tomorrow -> archive', 'archive', FFSPOT_Query::status( false, '', $tomorrow, $today ) );

echo "Status: From and Until\n";
check( 'inside the range -> current', 'current', FFSPOT_Query::status( true, '2026-11-01', '2026-11-30', $today ) );
check( 'today = from -> current', 'current', FFSPOT_Query::status( true, $today, '2026-11-30', $today ) );
check( 'today = until -> current', 'current', FFSPOT_Query::status( true, '2026-11-01', $today, $today ) );
check( 'today = until + 1 -> archive', 'archive', FFSPOT_Query::status( true, '2026-11-01', $yesterday, $today ) );
check( 'today = from - 1 -> scheduled', 'scheduled', FFSPOT_Query::status( true, $tomorrow, '2026-11-30', $today ) );
check( 'one-day season, today -> current', 'current', FFSPOT_Query::status( true, $today, $today, $today ) );
check( 'one-day season, tomorrow -> archive', 'archive', FFSPOT_Query::status( true, $yesterday, $yesterday, $today ) );
check( 'until before from, today after both -> archive', 'archive', FFSPOT_Query::status( true, '2026-11-01', '2026-10-20', $today ) );
check( 'until before from, today before both -> scheduled', 'scheduled', FFSPOT_Query::status( true, '2026-12-01', '2026-11-20', $today ) );
check( 'year boundary: 2026-12-20 to 2027-01-05, today 2027-01-05 -> current', 'current', FFSPOT_Query::status( true, '2026-12-20', '2027-01-05', '2027-01-05' ) );
check( 'year boundary: today 2027-01-06 -> archive', 'archive', FFSPOT_Query::status( true, '2026-12-20', '2027-01-05', '2027-01-06' ) );

echo "Today in the site timezone (Europe/Berlin), derived the way wp_date() does it\n";
$berlin = new DateTimeZone( 'Europe/Berlin' );
$utc    = new DateTimeZone( 'UTC' );
$cases  = array(
	array( '2026-11-07 22:59:59', '2026-11-07', 'winter, one second before Berlin midnight' ),
	array( '2026-11-07 23:00:00', '2026-11-08', 'winter, Berlin midnight (UTC+1)' ),
	array( '2026-11-07 23:30:00', '2026-11-08', 'winter, 00:30 in Berlin' ),
	array( '2026-07-15 21:59:59', '2026-07-15', 'summer, one second before Berlin midnight' ),
	array( '2026-07-15 22:00:00', '2026-07-16', 'summer, Berlin midnight (UTC+2)' ),
	array( '2026-10-24 22:30:00', '2026-10-25', 'night of the autumn clock change' ),
);
foreach ( $cases as $case ) {
	$instant     = new DateTimeImmutable( $case[0], $utc );
	$site_today  = $instant->setTimezone( $berlin )->format( 'Y-m-d' );
	check( $case[2] . ' (' . $case[0] . ' UTC)', $case[1], $site_today );
}
$instant    = new DateTimeImmutable( '2026-11-07 23:30:00', $utc );
$site_today = $instant->setTimezone( $berlin )->format( 'Y-m-d' );
$utc_today  = $instant->format( 'Y-m-d' );
check( 'entry starting 2026-11-08 is current at 00:30 Berlin', 'current', FFSPOT_Query::status( true, '2026-11-08', '', $site_today ) );
check( 'same entry would still be scheduled if server time (UTC) were used, which is why wp_date matters', 'scheduled', FFSPOT_Query::status( true, '2026-11-08', '', $utc_today ) );
check( 'entry ending 2026-11-07 is in the archive at 00:30 Berlin', 'archive', FFSPOT_Query::status( true, '', '2026-11-07', $site_today ) );

echo "Date arithmetic\n";
check( '2026-02-28 + 1 (no leap year)', '2026-03-01', FFSPOT_Query::add_days( '2026-02-28', 1 ) );
check( '2028-02-28 + 1 (leap year)', '2028-02-29', FFSPOT_Query::add_days( '2028-02-28', 1 ) );
check( '2026-12-31 + 1', '2027-01-01', FFSPOT_Query::add_days( '2026-12-31', 1 ) );
check( '2026-03-01 - 1', '2026-02-28', FFSPOT_Query::add_days( '2026-03-01', -1 ) );
check( '2026-03-29 + 1 (DST day, must not matter)', '2026-03-30', FFSPOT_Query::add_days( '2026-03-29', 1 ) );

echo "Daily check: did anything change between the last run and today?\n";
check( 'season starts today', true, FFSPOT_Cache::has_change_between( array( array( 'from' => $today, 'until' => '' ) ), $yesterday, $today ) );
check( 'season starts tomorrow -> nothing yet', false, FFSPOT_Cache::has_change_between( array( array( 'from' => $tomorrow, 'until' => '' ) ), $yesterday, $today ) );
check( 'season ended yesterday -> changes today', true, FFSPOT_Cache::has_change_between( array( array( 'from' => '', 'until' => $yesterday ) ), $yesterday, $today ) );
check( 'season ends today -> nothing yet (changes tomorrow)', false, FFSPOT_Cache::has_change_between( array( array( 'from' => '', 'until' => $today ) ), $yesterday, $today ) );
check( 'missed runs: last check 3 days ago, start 2 days ago -> still caught', true, FFSPOT_Cache::has_change_between( array( array( 'from' => '2026-11-05', 'until' => '' ) ), '2026-11-04', $today ) );
check( 'missed runs: last check 3 days ago, end 3 days ago -> caught (change was 2 days ago)', true, FFSPOT_Cache::has_change_between( array( array( 'from' => '', 'until' => '2026-11-04' ) ), '2026-11-04', $today ) );
check( 'already handled: start equals last check -> no second flush', false, FFSPOT_Cache::has_change_between( array( array( 'from' => $yesterday, 'until' => '' ) ), $yesterday, $today ) );
check( 'no dates at all', false, FFSPOT_Cache::has_change_between( array(), $yesterday, $today ) );

echo "\n$checks checks, $failures failures\n";
exit( $failures > 0 ? 1 : 0 );
