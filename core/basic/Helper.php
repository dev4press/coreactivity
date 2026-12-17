<?php

namespace Dev4Press\Plugin\CoreActivity\Basic;

use WP_Term_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Helper {
	public static function decode_log_meta( $value ) {
		if ( is_string( $value ) && is_serialized( $value ) ) {
			$serialized = trim( $value );

			if ( preg_match( '/(?:^|[;{}])E:[0-9]+:"/', $serialized ) ) {
				return $value;
			}

			return @unserialize( $serialized, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
		}

		return $value;
	}

	public static function get_term_ids_from_taxonomy_term_ids( array $tt_ids ) : array {
		if ( empty( $tt_ids ) ) {
			return array();
		}

		$query = new WP_Term_Query( array(
			'term_taxonomy_id' => $tt_ids,
			'hide_empty'       => false,
			'fields'           => 'ids',
		) );

		return $query->terms;
	}
}
