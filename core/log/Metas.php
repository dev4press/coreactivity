<?php

namespace Dev4Press\Plugin\CoreActivity\Log;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Metas {
	private array $scopes = array( 'post', 'comment', 'term', 'user' );
	private array $previous = array();

	private function __construct() {
		foreach ( $this->scopes as $scope ) {
			add_action( 'added_' . $scope . '_meta', array( $this, 'added_meta' ), 10, 4 );
			add_action( 'deleted_' . $scope . '_meta', array( $this, 'deleted_meta' ), 10, 4 );
			add_action( 'update_' . $scope . '_meta', array( $this, 'update_meta' ), 10, 4 );
			add_action( 'updated_' . $scope . '_meta', array( $this, 'updated_meta' ), 10, 4 );

			$this->previous[ $scope ] = array();
		}
	}

	/** @deprecated 3.0 Use self::i() instead. */
	public static function instance() : static {
		return static::i();
	}

	public static function i() : static {
		static $instance = null;

		if ( ! isset( $instance ) ) {
			$instance = new Metas();
		}

		return $instance;
	}

	private function get_scope( $offset ) {
		$action = current_action();
		$minus  = $offset + 5;

		return substr( $action, $offset, strlen( $action ) - $minus );
	}

	public function added_meta( $mid, $object_id, $meta_key, $meta_value ) {
		$scope = $this->get_scope( 6 );

		/**
		 * Fires after metadata is added. The suffix is the metadata scope, such as post, comment, term, or user.
		 *
		 * @param int $object_id The ID of the object that owns the metadata.
		 * @param string $meta_key The metadata key.
		 * @param mixed $meta_value The metadata value involved in the change.
		 */
		do_action( 'coreactivity_metas_added_' . $scope, $object_id, $meta_key, $meta_value );
	}

	public function deleted_meta( $meta_ids, $object_id, $meta_key, $meta_value ) {
		$scope = $this->get_scope( 8 );

		/**
		 * Fires after metadata is deleted. The suffix is the metadata scope, such as post, comment, term, or user.
		 *
		 * @param int $object_id The ID of the object that owns the metadata.
		 * @param string $meta_key The metadata key.
		 * @param mixed $meta_value The metadata value involved in the change.
		 */
		do_action( 'coreactivity_metas_deleted_' . $scope, $object_id, $meta_key, $meta_value );
	}

	public function update_meta( $meta_id, $object_id, $meta_key, $meta_value ) {
		$scope = $this->get_scope( 7 );

		$this->previous[ $scope ][ $meta_id ] = get_metadata( $scope, $object_id, $meta_key, true );
	}

	public function updated_meta( $meta_id, $object_id, $meta_key, $meta_value ) {
		$scope = $this->get_scope( 8 );

		$old = $this->previous[ $scope ][ $meta_id ] ?? '';

		/**
		 * Fires after metadata is updated. The suffix is the metadata scope, such as post, comment, term, or user.
		 *
		 * @param int $object_id The ID of the object that owns the metadata.
		 * @param string $meta_key The metadata key.
		 * @param mixed $meta_value The metadata value involved in the change.
		 * @param mixed $old The value read before the update, or an empty string if unavailable.
		 */
		do_action( 'coreactivity_metas_updated_' . $scope, $object_id, $meta_key, $meta_value, $old );
	}
}
