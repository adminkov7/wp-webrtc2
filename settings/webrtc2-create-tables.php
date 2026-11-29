<?php
/**
 * Description: Creates tables in the database.
 *
 * PHP version 8.0.1
 *
 * @category Module
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

/**
 * For use dbDelta.
 */
require_once ABSPATH . 'wp-admin/includes/upgrade.php';

/**
 * Create tables: webrtc2_call_statistics.
 */
function webrtc2_create_tables() {
	webrtc2_create_table_countries();
	webrtc2_create_table_call_stat();
	webrtc2_create_table_stun_servers();
}

/**
 * Creates the webrtc2_countries table and populates it with initial data.
 *
 * @return bool True on completion.
 */
function webrtc2_create_table_countries() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'webrtc2_countries';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id int(4) unsigned NOT NULL AUTO_INCREMENT,
		code char(2) NOT NULL,
		name varchar(150) NOT NULL,
		latitude float NOT NULL,
		longitude float NOT NULL,
		PRIMARY KEY  (id)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$count_rows = $wpdb->get_var(
		$wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table_name )
	);

	if ( 0 === (int) $count_rows ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->query(
			$wpdb->prepare( 'INSERT INTO %i (`code`, `name`, `latitude`, `longitude`) VALUES ', $table_name ) . webrtc2_sql_countries()
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	return true;
}

/**
 * Create table: webrtc2_call_stat.
 *
 * @return bool True on completion.
 */
function webrtc2_create_table_call_stat() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'webrtc2_call_stat';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id int(4) unsigned NOT NULL AUTO_INCREMENT,
		session_id varchar(16) NOT NULL,
		user_name varchar(32) NOT NULL,
		role varchar(16) NOT NULL,
		initiator boolean DEFAULT FALSE,
		user_ip varchar(64) NOT NULL,
		country longtext NOT NULL,
		date_start varchar(32) NOT NULL,
		date_stop varchar(32) NOT NULL,
		browser varchar(64) NOT NULL,
		PRIMARY KEY  (id)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	return true;
}

/**
 * Create table: webrtc2_stun_servers.
 *
 * @return bool True on completion.
 */
function webrtc2_create_table_stun_servers() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'webrtc2_stun_servers';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id int(4) unsigned NOT NULL AUTO_INCREMENT,
		server_name varchar(64) NOT NULL,
		port int(6) NOT NULL,
		ip_address varchar(64) NOT NULL,
		provider varchar(128) NOT NULL,
		country longtext NOT NULL,
		timezone varchar(64) NOT NULL,
		check_date varchar(256) NOT NULL,
		response varchar(256) NOT NULL,
		time_delay varchar(32) NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY server_port (server_name,port)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$count_rows = $wpdb->get_var(
		$wpdb->prepare( 'SELECT COUNT(id) FROM %i', $table_name )
	);

	if ( 0 === (int) $count_rows ) {
		$wpdb->query(
			$wpdb->prepare( 'INSERT INTO %i (`server_name`, `port`) VALUES ', $table_name ) . webrtc2_stun_servers()
		);
	}
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

	return true;
}
