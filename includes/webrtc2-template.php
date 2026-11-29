<?php
/**
 * Removes unnecessary content from the video chat page.
 * Choose stun server for user video chat.
 * Used for WebRTC2 (client Java).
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
 * Used for client application: Java client.
 *
 * Since the client application works on mobile devices with a small screen,
 * all unnecessary content is removed from the video chat page and only the shortcode remains.
 *
 * @return void
 */
function webrtc2_build_template_blank() {
	$theme = wp_get_theme();
	?>
	<body>
	<?php
	// https://wordpress.org.
	if ( 'Twenty Twenty-Three' !== $theme->get( 'Name' ) ) {
		$webrtc2_videochat = new WebRTC2_Shortcode();
		$webrtc2_videochat->webrtc2_shortcode();
	}
	wp_footer();
	?>
	</body>
	</html>
	<?php
	exit;
}

/**
 * Choose stun server name for user video chat.
 *
 * @return string STUN server URI.
 */
function webrtc2_choose_stun() {
	$val         = get_option( 'webrtc2_main_settings' );
	$stun_server = ( isset( $val['stun_server'] ) && '' !== $val['stun_server'] ) ? $val['stun_server'] : '';

	$cur_user_id = get_current_user_id();

	if ( '' === $stun_server && 0 !== $cur_user_id ) {
		$user_time_zone = get_user_meta( $cur_user_id, 'time_zone', true );

		if ( ! empty( $user_time_zone ) && is_string( $user_time_zone ) ) {
			// Plugin will choose itself.
			return webrtc2_receive_stun( $user_time_zone );
		} else {
			return 'stun:stun1.l.google.com:19302';
		}
	}

	return $stun_server;
}

/**
 * Receive data of stun server name.
 *
 * @param string $user_time_zone User timezone string (e.g., 'Europe/Minsk').
 * @return string STUN server URI.
 */
function webrtc2_receive_stun( $user_time_zone ) {
	global $wpdb;

	$table_name     = $wpdb->prefix . 'webrtc2_stun_servers';
	$user_time_zone = explode( '/', $user_time_zone );

	// Checking the time zone.
	// If the user's timezone is not in the Stun server table,
	// then add here the nearest time zone, which is in the table.
	switch ( $user_time_zone[0] ) {
		case 'Atlantic':
			$time_zone = 'America';
			break;
		case 'Indian':
			$time_zone = 'Africa';
			break;
		default:
			$time_zone = $user_time_zone[0];
	}

	$like_timezone = '%' . $wpdb->esc_like( $time_zone ) . '%';
	$like_failed   = '%' . $wpdb->esc_like( 'failed' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$result = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT server_name, port, time_delay FROM %i WHERE timezone LIKE %s AND response NOT LIKE %s',
			$table_name,
			$like_timezone,
			$like_failed
		),
		ARRAY_A
	);

	if ( ! empty( $result ) ) {
		$data = array();
		foreach ( $result as $value ) {
			$data[ $value['server_name'] . ':' . $value['port'] ] = (int) $value['time_delay'];
		}
		uasort( $data, 'webrtc2_cmp_stun_delay' );

		return 'stun:' . array_key_first( $data );
	}

	return 'stun:stun1.l.google.com:19302';
}

/**
 * Helper function for uasort().
 *
 * @param int $a First delay value.
 * @param int $b Second delay value.
 * @return int Comparison result (-1, 0, or 1).
 */
function webrtc2_cmp_stun_delay( $a, $b ) {
	if ( $a === $b ) {
		return 0;
	}

	return ( $a < $b ) ? -1 : 1;
}
