<?php

use Dev4Press\Plugin\CoreActivity\Basic\DB;
use Dev4Press\Plugin\CoreActivity\Log\Activity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enable or disable the main CoreActivity logging switch.
 *
 * @param bool $status TRUE will enable logging and FALSE will disable logging.
 *
 * @return void
 */
function coreactivity_change_logging_status( bool $status ) : void {
	coreactivity_settings()->set( 'main_events_log_switch', $status, 'settings', true );
}

/**
 * Change the status of the event. It will activate or deactivate the event.
 *
 * @param string $component name of the component
 * @param string $event     name of the event
 * @param string $status    status for the event ('active', 'inactive')
 *
 * @return bool TRUE if the status has been changed, FALSE if the event is not found or the status is not valid.
 */
function coreactivity_change_event_status( string $component, string $event, string $status ) : bool {
	if ( ! in_array( $status, array( 'active', 'inactive' ) ) ) {
		return false;
	}

	$event_id = Activity::i()->get_event_id( $component, $event );

	if ( $event_id == 0 ) {
		return false;
	}

	DB::i()->change_event_status( $event_id, $status );

	return true;
}

function coreactivity_print_array( $input ) : string {
	$render = array();

	foreach ( $input as $key => $value ) {
		$render[] = esc_html( $key ) . ': ' . esc_html( is_scalar( $value ) ? $value : wp_json_encode( $value ) );
	}

	return join( '<br/>', $render );
}

function coreactivity_view_dialog_tabs() : array {
	/**
	 * Filters the tabs in the log entry dialog.
	 *
	 * @param array $tabs Tab definitions keyed by slug, each with a label and icon.
	 */
	return apply_filters( 'coreactivity_log_dialog_tabs', array(
		'info'     => array(
			'label' => __( 'Data', 'coreactivity' ),
			'icon'  => 'ui-calendar-pen',
		),
		'meta'     => array(
			'label' => __( 'Meta', 'coreactivity' ),
			'icon'  => 'ui-newspaper',
		),
		'location' => array(
			'label' => __( 'Location', 'coreactivity' ),
			'icon'  => 'ui-location-map',
		),
		'device'   => array(
			'label' => __( 'Device', 'coreactivity' ),
			'icon'  => 'ui-tablet',
		),
	) );
}

function coreactivity_get_user_by( $field, $value ) : object|bool {
	$userdata = WP_User::get_data_by( $field, $value );

	if ( ! $userdata ) {
		return false;
	}

	$userdata->ID = absint( $userdata->ID ?? 0 );

	return $userdata;
}
