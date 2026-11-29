<?php
/**
 * Check of users online, room guests.
 *
 * PHP version 8.0.1
 *
 * @category Module
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Send info of members video-chat to the browser of client.
 *
 * @param string $data1 All users online on page video-chat.
 * @param string $data2 List of guests for each video-chat host.
 * @return void
 */
function webrtc2_send_frontend( $data1, $data2 ) {
	if ( ! headers_sent() ) {
		header( 'Content-Type: text/event-stream' );
		header( 'Cache-Control: no-cache' );
		header( 'Connection: keep-alive' );
		header( 'Access-Control-Expose-Headers: *' );

		echo 'data: ' . esc_html( (string) $data1 );
		echo ';' . wp_json_encode( json_decode( (string) $data2 ), JSON_UNESCAPED_UNICODE );
		echo "\n\n";
	}

	// Check for output_buffering activation.
	if ( 0 !== count( ob_get_status() ) ) {
		ob_flush();
	}
	flush();
}

/**
 * Collecting and saving information about video chat participants.
 *
 * @return void
 */
function webrtc2_sse() {
	$_user_agent     = '';
	$_webrtc2_hostid = '';
	$_webrtc2_nonce  = '';

	if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
		$raw_user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$_user_agent    = webrtc2_validate_browser( $raw_user_agent );
	}

	if ( isset( $_GET['nonce'] ) ) {
		$_webrtc2_nonce = sanitize_text_field( wp_unslash( $_GET['nonce'] ) );
	}

	if ( '' === $_webrtc2_nonce && 'invalid browser' === $_user_agent ) {
		wp_die( 'webrtc2-sse: nonce is empty.' );
	}

	if ( '' !== $_webrtc2_nonce && ! wp_verify_nonce( $_webrtc2_nonce, 'webrtc2' ) ) {
		wp_die( 'webrtc2-sse: nonce is incorrect.' );
	}

	if ( isset( $_GET['webrtc2_hostId'] ) ) {
		$raw_host_id     = sanitize_text_field( wp_unslash( $_GET['webrtc2_hostId'] ) );
		$_webrtc2_hostid = webrtc2_validate_login( $raw_host_id );
	}

	if ( '' !== $_webrtc2_hostid ) {
		$users_online_raw = get_option( 'webrtc2_users_online', '' );
		$users_online     = ( '' !== $users_online_raw ) ? explode( '|', $users_online_raw ) : array();
		$users_guests     = get_option( 'webrtc2_users_guests', '' );

		if ( ! in_array( $_webrtc2_hostid, $users_online, true ) ) {
			$users_online[] = $_webrtc2_hostid;
		}

		$users_online_str = implode( '|', $users_online );
		update_option( 'webrtc2_users_online', $users_online_str );

		webrtc2_send_frontend( $users_online_str, $users_guests );
	}

	wp_die();
}
