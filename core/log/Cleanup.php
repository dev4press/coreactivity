<?php

namespace Dev4Press\Plugin\CoreActivity\Log;

use Dev4Press\Plugin\CoreActivity\Basic\DB;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cleanup {
	private function __construct() {
	}

	/** @deprecated 3.0 Use self::i() instead. */
	public static function instance() : static {
		return static::i();
	}

	public static function i() : static {
		static $instance = null;

		if ( ! isset( $instance ) ) {
			$instance = new Cleanup();
		}

		return $instance;
	}

	public function cleanup_log( $when, $what ) {
		$interval = substr( $when, 0, 1 );
		$value    = absint( substr( $when, 1 ) );
		$keep_key = 'keep-log-' . ( $interval == 'd' ? 'days' : 'months' );

		$data = array(
			$keep_key      => $value,
			'events-count' => count( $what ),
			'removed-logs' => $this->cleanup( $interval, $value, $what ),
		);

		/**
		 * Fires after a manual log cleanup.
		 *
		 * @param array $data Retention period, selected event count, and number of removed logs.
		 */
		do_action( 'coreactivity_cleanup_completed', $data );
	}

	public function auto_cleanup_log() {
		$data = array(
			'keep-log-months' => coreactivity_settings()->get( 'auto_cleanup_period' ),
		);

		$data['removed-logs'] = $this->cleanup( 'm', $data['keep-log-months'] );

		/**
		 * Fires after an automatic log cleanup.
		 *
		 * @param array $data Retention period in months and number of removed logs.
		 */
		do_action( 'coreactivity_cleanup_auto_completed', $data );
	}

	private function cleanup( $interval, $value, $events = null ) : int {
		$sql   = "DELETE FROM " . DB::i()->logs;
		$where = array();

		if ( $value > 0 ) {
			$where[] = DB::i()->prepare( "logged < DATE_SUB(NOW(), INTERVAL %d " . ( $interval == 'd' ? 'DAY' : 'MONTH' ) . ")", $value );
		}

		if ( is_array( $events ) && ! empty( $events ) ) {
			$where[] = 'event_id IN (' . DB::i()->prepare_in_list( $events, '%d' ) . ')';
		}

		if ( ! empty( $where ) ) {
			$sql .= " WHERE " . join( " AND ", $where );
		}

		$rows = DB::i()->query( $sql );

		DB::i()->remove_log_meta_orphans();

		return is_numeric( $rows ) ? absint( $rows ) : 0;
	}
}
