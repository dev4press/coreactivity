<?php

namespace Dev4Press\Plugin\CoreActivity\Admin;

use Dev4Press\Plugin\CoreActivity\Basic\DB;
use Dev4Press\Plugin\CoreActivity\Log\Activity;
use Dev4Press\v56\Core\Admin\GetBack as BaseGetBack;
use Dev4Press\v56\Core\Quick\Sanitize;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GetBack extends BaseGetBack {
	protected function process() : void {
		parent::process();

		if ( ! empty( $this->a()->panel ) ) {
			if ( $this->is_bulk_action() ) {
				if ( $this->a()->panel == 'events' ) {
					$this->bulk_panel_events();
				} else if ( $this->a()->panel == 'logs' ) {
					$this->bulk_panel_logs();
				}
			} else {
				if ( $this->a()->panel == 'dashboard' ) {
					$this->action_dashboard();
				} else if ( $this->a()->panel == 'logs' ) {
					$this->action_logs();
				}
			}
		}

		/**
		 * Fires after the built-in admin GET handlers return.
		 *
		 * @param string $page The current admin page slug.
		 * @param Plugin $admin The CoreActivity admin controller.
		 */
		do_action( 'coreactivity_admin_getback_handler', $this->p(), $this->a() );
	}

	private function action_dashboard() : void {
		$action = $this->get_single_action();

		if ( in_array( $action, array( 'disable-logging', 'enable-logging' ) ) ) {
			check_admin_referer( 'coreactivity-' . $action );

			$value = $action == 'enable-logging';

			coreactivity_change_logging_status( $value );

			wp_redirect( $this->a()->current_url() );
			exit;
		}
	}

	private function action_logs() : void {
		$action = $this->get_single_action();

		if ( $action == 'do-not-log' ) {
			if ( ! current_user_can( is_multisite() ? 'manage_network_options' : 'manage_options' ) ) {
				wp_die( esc_html__( 'You are not allowed to change logging exceptions.', 'coreactivity' ) );
			}

			$object_type = Sanitize::_get_slug( 'object-type' );
			$object_name = isset( $_GET['object-name'] ) ? Sanitize::text( wp_unslash( $_GET['object-name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput

			$allowed_types = array( 'plugin', 'theme', 'option', 'cron', 'sitemeta', 'notification', 'post-meta', 'user-meta', 'term-meta', 'comment-meta' );
			if ( ! empty( $object_name ) && in_array( $object_type, $allowed_types, true ) ) {
				check_admin_referer( 'coreactivity-do-not-log-' . $object_type . '-' . $object_name );

				$option = 'exceptions_' . $object_type . '_list';

				$list = coreactivity_settings()->get( $option );

				if ( ! in_array( $object_name, $list ) ) {
					$list[] = $object_name;

					coreactivity_settings()->set( $option, $list, 'settings', true );
				}
			}

			wp_redirect( $this->a()->current_url() );
			exit;
		}
	}

	private function bulk_panel_events() : void {
		check_admin_referer( 'bulk-events' );

		$action = $this->get_bulk_action();

		if ( $action != '' ) {
			$ids = Sanitize::_get_ids( 'event' );

			if ( ! empty( $ids ) ) {
				if ( $action == 'enable' || $action == 'disable' ) {
					$new = $action == 'enable' ? 'active' : 'inactive';

					foreach ( $ids as $event_id ) {
						DB::i()->change_event_status( $event_id, $new );
					}
				} else if ( str_starts_with( $action, 'notifications' ) ) {
					$elements = explode( '-', substr( $action, 14 ) );

					if ( count( $elements ) == 2 ) {
						$notification = $elements[0];
						$status       = $elements[1];

						if ( in_array( $notification, array( 'instant', 'daily', 'weekly' ), true ) && in_array( $status, array( 'on', 'off' ), true ) ) {
							foreach ( $ids as $event_id ) {
								Activity::i()->event_notification_toggle( $event_id, $notification, $status );
							}
						}
					}
				}
			}

			wp_redirect( $this->a()->current_url() . '&message=events-updated' );
			exit;
		}
	}

	private function bulk_panel_logs() : void {
		check_admin_referer( 'bulk-logs' );

		if ( is_multisite() && is_network_admin() ? ! current_user_can( 'manage_network_options' ) : ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to delete logs.', 'coreactivity' ) );
		}

		$action = $this->get_bulk_action();

		if ( $action != '' ) {
			$ids = Sanitize::_get_ids( 'log' );

			if ( ! empty( $ids ) ) {
				if ( $action == 'delete' ) {
					$blog_id = is_multisite() && ! is_network_admin() ? get_current_blog_id() : null;
					DB::i()->delete_log_entries( $ids, $blog_id );

					wp_redirect( $this->a()->current_url() . '&message=delete-completed' );
					exit;
				}
			}

			wp_redirect( $this->a()->current_url() );
			exit;
		}
	}
}
