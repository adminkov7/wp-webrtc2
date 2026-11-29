<?php
/**
 * Deletes the plugin settings from the database of the website.
 *
 * PHP version 8.0.1
 *
 * @category Class
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

webrtc2_uninstall();

/**
 * Delete all options and tables of plugin WP-WebRTC2.
 *
 * @return void
 */
function webrtc2_uninstall() {
	global $wpdb;

	// Delete options.
	delete_option( 'webrtc2_main_settings' );
	delete_option( 'webrtc2_users_online' );
	delete_option( 'webrtc2_users_guests' );
	delete_option( 'webrtc2_ice_candidates' );
	delete_option( 'webrtc2_sdp_offer' );
	delete_option( 'webrtc2_sdp_answer' );
	delete_option( 'webrtc2_autoresponder' );
	delete_option( 'webrtc2_sessions' );

	delete_option( 'webrtc2_search_stat' );
	delete_option( 'webrtc2_search_srv' );

	delete_option( 'whois_service' );

	// Delete custom tables.
	$tables = array(
		$wpdb->prefix . 'webrtc2_countries',
		$wpdb->prefix . 'webrtc2_call_stat',
		$wpdb->prefix . 'webrtc2_stun_servers',
	);

	foreach ( $tables as $table_name ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query(
			$wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	}
}
