<?php
namespace AOFP\Benchmark;

if ( 'cli' !== PHP_SAPI || 'tests-wordpress' !== getenv( 'WORDPRESS_DB_NAME' ) ) {
	exit( 1 );
}

function request( $case, $mode, $page, $comparison, $prefix, $state ) {
	$context = stream_context_create(
		[
			'http' => [
				'header'          => [
					'Host: localhost:' . (int) ( getenv( 'AOFP_PORT' ) ?: 8889 ),
					"X-AOFP-Redis: $prefix",
					"X-AOFP-Case: $case",
					"X-AOFP-Mode: $mode",
					"X-AOFP-Comparison: $comparison",
					"X-AOFP-Page: $page",
				],
				'follow_location' => 0,
				'timeout'         => 15,
			],
		]
	);
	$start   = hrtime( true );
	$html    = file_get_contents( 'http://127.0.0.1/?lang=en', false, $context );
	$elapsed = ( hrtime( true ) - $start ) / 1e6;
	if ( ! preg_match( '/<!--aofp (.+?) -->/', (string) $html, $matches ) ) {
		throw new \RuntimeException( 'No measurement received. Check the site container log.' );
	}
	$data = json_decode( $matches[1], true, 512, JSON_THROW_ON_ERROR );
	$enabled = 'cache' === $comparison || 'on' === $mode;
	$id = $enabled ? "bench-{$page}_en_US" : "bench-$page";
	if ( $enabled !== $data['enabled'] || ( 'on' === $mode ) !== $data['priming'] || 'en' !== $data['language'] || $id !== $data['page'] ) {
		throw new \RuntimeException( 'Unexpected plugin state, language or options page ID.' );
	}
	if ( $data['cpu_ms'] < 0 || $data['peak_bytes'] < max( 0, $data['net_bytes'] ) ) {
		throw new \RuntimeException( 'Invalid CPU or memory sample.' );
	}
	$observed = $data['state'] ?? 'default';
	if ( $state !== $observed || 0 > ( $data['commands'] ?? 0 ) ) {
		throw new \RuntimeException( 'Unexpected Redis cache state or command count.' );
	}
	$data['http_ms'] = $elapsed;
	return $data;
}

function percentile( $samples, $fraction ) {
	sort( $samples, SORT_NUMERIC );
	return round( $samples[ (int) ceil( count( $samples ) * $fraction ) - 1 ], 3 );
}

$comparison = $argv[2] ?? 'plugin';
$iterations = (int) $argv[1];

$cases = [ 'control', 'post', 'translated', 'missing', 'mixed', 'repeat' ];
$states = getenv( 'AOFP_REDIS' ) ? [ 'cold', 'warm' ] : [ 'default' ];
$rows  = [];
for ( $i = -5; $i < $iterations; ++$i ) {
	foreach ( $cases as $case ) {
		$page_number = 1 + ( abs( $i ) * 37 ) % 100;
		foreach ( $i % 2 ? [ 'on', 'off' ] : [ 'off', 'on' ] as $variant ) {
			$prefix = getenv( 'AOFP_REDIS' ) ? bin2hex( random_bytes( 12 ) ) : '';
			foreach ( $states as $state ) {
				$pair[ $state ][ $variant ] = request( $case, $variant, $page_number, $comparison, $prefix, $state );
			}
		}
		foreach ( $states as $state ) {
			foreach ( $pair[ $state ] as $sample ) {
				if ( $pair[ $states[0] ]['on']['related'] !== $sample['related'] ) {
					throw new \RuntimeException( 'Relationship IDs differ across requests.' );
				}
			}
			if ( $i >= 0 ) {
				$key = 'default' === $state ? $case : "$case-$state";
				$rows[ $key ][] = $pair[ $state ];
			}
		}
	}
}

foreach ( $rows as $case => $pairs ) {
	$summary = [
		'case'  => $case,
		'pairs' => $iterations,
		'comparison' => $comparison,
	];
	$metrics = [ 'http_ms', 'fields_ms', 'queries', 'cpu_ms', 'cpu_user_ms', 'cpu_system_ms', 'peak_bytes', 'net_bytes' ];
	if ( isset( $pairs[0]['on']['redis'] ) ) {
		$summary['redis'] = $pairs[0]['on']['redis'];
		$summary['predis'] = $pairs[0]['on']['predis'];
		$metrics = array_merge( $metrics, [ 'commands', 'hits', 'misses' ] );
	}
	foreach ( $metrics as $metric ) {
		$on    = array_column( array_column( $pairs, 'on' ), $metric );
		$off   = array_column( array_column( $pairs, 'off' ), $metric );
		$delta = array_map( static fn( $a, $b ) => $a - $b, $on, $off );
		foreach ( [
			'off'   => $off,
			'on'    => $on,
			'delta' => $delta,
		] as $key => $samples ) {
			$summary[ $metric ][ $key ] = [
				'p50' => percentile( $samples, 0.50 ),
				'p95' => percentile( $samples, 0.95 ),
			];
		}
	}
	echo json_encode( $summary, JSON_THROW_ON_ERROR ) . PHP_EOL;
}
if ( false === file_put_contents( __DIR__ . '/../_output/samples.json.part', json_encode( $rows, JSON_THROW_ON_ERROR ) ) ) {
	throw new \RuntimeException( 'Could not save benchmark samples.' );
}
