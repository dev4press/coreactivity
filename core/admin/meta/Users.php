<?php

namespace Dev4Press\Plugin\CoreActivity\Admin\Meta;

use Dev4Press\Plugin\CoreActivity\Log\Users as Feature;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Users {
	private array $meta = array(
		'coreactivity_activity' => 'coreactivity_last_activity',
		'coreactivity_login'    => 'coreactivity_last_login',
	);

	private function __construct() {
		add_action( 'current_screen', array( $this, 'current_screen' ) );
	}

	/** @deprecated 3.0 Use self::i() instead. */
	public static function instance() : self {
		return self::i();
	}

	public static function i() : self {
		static $instance = null;

		if ( ! isset( $instance ) ) {
			$instance = new Users();
		}

		return $instance;
	}

	public function current_screen( $screen ) : void {
		if ( $screen->id == 'users' ) {
			add_filter( 'manage_users_columns', array( $this, 'manage_columns' ) );
			add_filter( 'manage_users_sortable_columns', array( $this, 'sortable_columns' ) );
			add_filter( 'user_row_actions', array( $this, 'user_row_actions' ), 10, 2 );
		} else if ( $screen->id == 'users-network' ) {
			add_filter( 'wpmu_users_columns', array( $this, 'manage_columns' ) );
			add_filter( 'manage_users-network_sortable_columns', array( $this, 'sortable_columns' ) );
			add_filter( 'ms_user_row_actions', array( $this, 'user_row_actions' ), 10, 2 );
		}

		if ( $screen->id == 'users' || $screen->id == 'users-network' ) {
			add_filter( 'manage_users_custom_column', array( $this, 'column_values' ), 10, 3 );
			add_filter( 'users_list_table_query_args', array( $this, 'users_query_args' ) );
		}
	}

	public function user_row_actions( $actions, $user_object ) {
		$actions['log'] = "<a class='coreactivity-log' href='" . coreactivity_admin()->panel_url( 'logs', '', 'view=user_id&filter-user_id=' . $user_object->ID ) . "'>" . __( 'Log', 'coreactivity' ) . '</a>';

		/**
		 * Filters the row action links in the Users list.
		 *
		 * @param array $actions Action links keyed by action name.
		 * @param \WP_User $user_object The listed user.
		 */
		return apply_filters( 'coreactivity_users_panel_row_actions', $actions, $user_object );
	}

	public function manage_columns( $columns ) {
		$columns['coreactivity_online']   = __( 'Status', 'coreactivity' );
		$columns['coreactivity_activity'] = __( 'Last Active', 'coreactivity' );
		$columns['coreactivity_login']    = __( 'Last Login', 'coreactivity' );

		/**
		 * Filters the columns in the Users list.
		 *
		 * @param array $columns Column labels keyed by column name.
		 */
		return apply_filters( 'coreactivity_users_panel_columns', $columns );
	}

	public function column_values( $value, $column, $user_id ) {
		switch ( $column ) {
			case 'coreactivity_online':
				if ( Feature::i()->is_user_online( $user_id ) ) {
					return '<div class="coreactivity-user-status __is-online"><i class="dashicons dashicons-yes-alt"></i> <span>' . __( 'Online', 'coreactivity' ) . '</span></div>';
				} else {
					return '<div class="coreactivity-user-status __is-offline"><i class="dashicons dashicons-dismiss"></i> <span>' . __( 'Offline', 'coreactivity' ) . '</span></div>';
				}
			case 'coreactivity_activity':
				$last_activity = Feature::i()->get_user_last_activity( $user_id );

				if ( $last_activity == 0 ) {
					return '/';
				} else {
					$timestamp = coreactivity()->datetime()->timestamp_gmt_to_local( $last_activity );

					return gmdate( 'Y.m.d', $timestamp ) . '<br/>@ ' . gmdate( 'H:i:s', $timestamp );
				}
			case 'coreactivity_login':
				$last_login = Feature::i()->get_user_last_login( $user_id );

				if ( $last_login == 0 ) {
					return '/';
				} else {
					$timestamp = coreactivity()->datetime()->timestamp_gmt_to_local( $last_login );

					return gmdate( 'Y.m.d', $timestamp ) . '<br/>@ ' . gmdate( 'H:i:s', $timestamp );
				}
			default:
				/**
				 * Filters the cell content for a Users list column without a built-in CoreActivity renderer. The suffix is the column name.
				 *
				 * @param string $value The cell content.
				 * @param int $user_id The listed user ID.
				 */
				$value = apply_filters( 'coreactivity_users_panel_value_column_' . $column, $value, $user_id );
				break;
		}

		return $value;
	}

	public function users_query_args( $args ) {
		if ( ! empty( $args['orderby'] ) && in_array( $args['orderby'], array_keys( $this->meta ) ) ) {
			$meta = $this->meta[ $args['orderby'] ];

			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = $meta;
		}

		/**
		 * Filters the Users list query arguments after CoreActivity maps activity sorting to user metadata.
		 *
		 * @param array $args Arguments for the user query.
		 */
		return apply_filters( 'coreactivity_users_panel_query_args', $args );
	}

	public function sortable_columns( $columns ) {
		$columns['coreactivity_activity'] = 'coreactivity_activity';
		$columns['coreactivity_login']    = 'coreactivity_login';

		/**
		 * Filters the sortable columns in the Users list.
		 *
		 * @param array $columns Sort definitions keyed by column name.
		 */
		return apply_filters( 'coreactivity_users_panel_sortable_columns', $columns );
	}
}
