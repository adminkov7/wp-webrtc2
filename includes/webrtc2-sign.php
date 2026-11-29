<?php
/**
 * Execute functions of signaling server.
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
 * Validate Browser name.
 *
 * @param  string $browser_name Browser name.
 * @return string Validated browser name.
 */
function webrtc2_validate_browser_name( $browser_name ) {
	if ( false !== strpos( $browser_name, 'version' ) || false !== strpos( $browser_name, 'WP-WebRTC2-client' ) ) {
		return $browser_name;
	}

	return '';
}

/**
 * Validate state of videochat.
 *
 * @param  string $state Start or Stop.
 * @return string Validated state.
 */
function webrtc2_validate_state( $state ) {
	if ( 'start' === $state || 'stop' === $state ) {
		return $state;
	}

	return '';
}

/**
 * Validate command of signaling.
 *
 * @param  string $cmd Unique command identifier of signaling.
 * @return string Validated command.
 */
function webrtc2_validate_cmd( $cmd ) {
	$arr_cmd = array( 'cmd0', 'cmd1', 'cmd2', 'cmd3', 'cmd6', 'cmd7', 'cmd8', 'cmd9', 'cmd10' );
	if ( in_array( $cmd, $arr_cmd, true ) ) {
		return $cmd;
	}

	return '';
}

/**
 * Validate Msg (Strip HTML and PHP tags from a string).
 * Limits the length of the input string.
 *
 * @param  string $msg Message of user.
 * @return string Validated message.
 */
function webrtc2_validate_msg( $msg ) {
	$msg = wp_strip_all_tags( $msg );

	if ( 256 < mb_strlen( $msg ) ) {
		$msg = mb_substr( $msg, 0, 256 );
	}

	return $msg;
}

/**
 * Validate Type SDP.
 *
 * @param  string $type_sdp Type SDP.
 * @return string Validated Type SDP.
 */
function webrtc2_validate_type_sdp( $type_sdp ) {
	if ( 'offer' === $type_sdp || 'answer' === $type_sdp ) {
		return $type_sdp;
	}

	return '';
}

/**
 * Validate HTTP_USER_AGENT.
 *
 * @param  string $user_agent HTTP_USER_AGENT.
 * @return string Validated HTTP_USER_AGENT.
 */
function webrtc2_validate_browser( $user_agent ) {
	$allowed_agents = array(
		'WP-WebRTC2-client',
		' OPR/',
		' Firefox/',
		' Edg/',
		' YaBrowser/',
		' Chrome/',
		'Apache-HttpClient',
	);

	foreach ( $allowed_agents as $agent ) {
		if ( false !== strpos( $user_agent, $agent ) ) {
			return $user_agent;
		}
	}

	return 'invalid browser';
}

/**
 * Validate User login.
 *
 * @param  string $login User login.
 * @return string Validated user login.
 */
function webrtc2_validate_login( $login ) {
	if ( ( validate_username( $login ) && username_exists( $login ) ) || 'cancel' === $login ) {
		return $login;
	}

	return '';
}

/**
 * Validate user IP.
 *
 * @return string Validated User IP.
 */
function webrtc2_validate_ip() {
	$ip = '';

	if ( isset( $_SERVER['HTTP_CLIENT_IP'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
	} elseif ( isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		$forwarded = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		$ip_array  = array_values( array_filter( explode( ',', $forwarded ) ) );
		$ip        = reset( $ip_array );
	} elseif ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	$validated_ip = filter_var( $ip, FILTER_VALIDATE_IP );

	return ( false !== $validated_ip ) ? $validated_ip : '';
}

/**
 * Validate URI.
 *
 * @return string Validated URI.
 */
function webrtc2_validate_uri() {
	if ( ! isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
		return '';
	}

	$request_host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
	$request_uri  = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$request_url  = esc_url_raw( 'https://' . $request_host . $request_uri );

	if ( '' !== $request_url ) {
		return $request_uri;
	}

	return '';
}

/**
 * WebRTC signaling Server.
 *
 * @return void
 */
function webrtc2_sign() {
	if ( PHP_SESSION_ACTIVE === session_status() ) {
		session_write_close();
	}

	$_user_agent       = '';
	$_webrtc2_hostid   = '';
	$_webrtc2_guestid  = '';
	$_webrtc2_sdp      = '';
	$_webrtc2_type_sdp = '';
	$_webrtc2_msg      = '';
	$_webrtc2_fld_chat = '';
	$_webrtc2_cmd      = '';
	$_webrtc2_nonce    = '';
	$_initiator        = false;
	$_state            = '';
	$_browser          = '';

	if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
		$raw_user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$_user_agent    = webrtc2_validate_browser( $raw_user_agent );
	}

	// Cryptographic token tied to a specific action.
	if ( isset( $_POST['nonce'] ) ) {
		$_webrtc2_nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
	}

	if ( '' === $_webrtc2_nonce ) {
		wp_die( 'webrtc2-sign: nonce is empty.' );
	}
	if ( '' !== $_webrtc2_nonce && ! wp_verify_nonce( $_webrtc2_nonce, 'webrtc2' ) ) {
		wp_die( 'webrtc2-sign: nonce is incorrect.' );
	}

	// Video-chat room owner.
	if ( isset( $_POST['webrtc2_hostId'] ) ) {
		$raw_hostid      = sanitize_text_field( wp_unslash( $_POST['webrtc2_hostId'] ) );
		$_webrtc2_hostid = webrtc2_validate_login( $raw_hostid );
	}
	// Guest for webrtc2_hostId of video-chat.
	if ( isset( $_POST['webrtc2_guestId'] ) ) {
		$raw_guestid      = sanitize_text_field( wp_unslash( $_POST['webrtc2_guestId'] ) );
		$_webrtc2_guestid = webrtc2_validate_login( $raw_guestid );
	}
	// SDP (multiline string).
	if ( isset( $_POST['webrtc2_sdp'] ) ) {
		$_webrtc2_sdp = sanitize_textarea_field( wp_unslash( $_POST['webrtc2_sdp'] ) );
	}
	// Type SDP: Offer or Answer.
	if ( isset( $_POST['webrtc2_type_sdp'] ) ) {
		$raw_type_sdp      = sanitize_text_field( wp_unslash( $_POST['webrtc2_type_sdp'] ) );
		$_webrtc2_type_sdp = webrtc2_validate_type_sdp( $raw_type_sdp );
	}
	// Message to save to autoresponder.
	if ( isset( $_POST['webrtc2_msg'] ) ) {
		$raw_msg      = sanitize_textarea_field( wp_unslash( $_POST['webrtc2_msg'] ) );
		$_webrtc2_msg = webrtc2_validate_msg( $raw_msg );
	}
	// Messages of fld_chat (contains HTML tags like <br>).
	if ( isset( $_POST['fld_chat'] ) ) {
		$_webrtc2_fld_chat = wp_kses_post( wp_unslash( $_POST['fld_chat'] ) );
	}
	// Unique command identifier of signaling.
	if ( isset( $_POST['webrtc2_cmd'] ) ) {
		$raw_cmd      = sanitize_text_field( wp_unslash( $_POST['webrtc2_cmd'] ) );
		$_webrtc2_cmd = webrtc2_validate_cmd( $raw_cmd );
	}
	// Initiator of videochat or not.
	if ( isset( $_POST['initiator'] ) ) {
		$raw_initiator = sanitize_text_field( wp_unslash( $_POST['initiator'] ) );
		$_initiator    = filter_var( $raw_initiator, FILTER_VALIDATE_BOOLEAN );
	}
	// Videochat: start or stop.
	if ( isset( $_POST['state'] ) ) {
		$raw_state = sanitize_text_field( wp_unslash( $_POST['state'] ) );
		$_state    = webrtc2_validate_state( $raw_state );
	}
	// Browser name of user.
	if ( false !== strpos( $_user_agent, 'WP-WebRTC2-client' ) ) {
		$_browser = 'WP-WebRTC2-client';
	} elseif ( isset( $_POST['browser'] ) ) {
		$raw_browser = sanitize_text_field( wp_unslash( $_POST['browser'] ) );
		$_browser    = webrtc2_validate_browser_name( $raw_browser );
	}

	$current_time = '[' . current_time( 'H:i:s' ) . ']';

	// Stop of video-chat for $_webrtc2_hostid.
	if ( 'cmd0' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid ) {
			wp_die( 'webrtc2-sign->cmd0: User login is incorrect.' );
		}

		$users_online = get_option( 'webrtc2_users_online', '' );
		if ( '' !== $users_online ) {
			$users_online = explode( '|', $users_online );
			foreach ( $users_online as $key => $value ) {
				if ( $users_online[ $key ] === $_webrtc2_hostid ) {
					unset( $users_online[ $key ] );
				}
			}
			$users_online = implode( '|', $users_online );
			update_option( 'webrtc2_users_online', $users_online );
		}

		$users_guests = get_option( 'webrtc2_users_guests', '' );
		if ( '' !== $users_guests ) {
			$users_guests = json_decode( $users_guests, true );
			if ( is_array( $users_guests ) ) {
				unset( $users_guests[ $_webrtc2_hostid ] );
				if ( '' !== $_webrtc2_guestid ) {
					unset( $users_guests[ $_webrtc2_guestid ] );
				}
				update_option( 'webrtc2_users_guests', wp_json_encode( $users_guests ) );
			}
		}

		$sessions = get_option( 'webrtc2_sessions', '' );
		if ( '' !== $sessions ) {
			$sessions = json_decode( $sessions, true );
			if ( is_array( $sessions ) ) {
				unset( $sessions[ $_webrtc2_hostid ] );
				update_option( 'webrtc2_sessions', wp_json_encode( $sessions ) );
			}
		}

		delete_option( 'webrtc2_ice_' . $_webrtc2_hostid );
		delete_option( 'webrtc2_sdp_offer_' . $_webrtc2_hostid );
		delete_option( 'webrtc2_sdp_answer_' . $_webrtc2_hostid );

		echo esc_html( $current_time . ' server: Clear data video-chat of ' . $_webrtc2_hostid . ' on server.' );

		// Send email (text_messages data) to $_webrtc2_hostid.
		if ( '' !== $_webrtc2_fld_chat && 'Protocol of chat:<br>' !== $_webrtc2_fld_chat ) {
			webrtc2_mail_text_messages( $_webrtc2_hostid, $_webrtc2_fld_chat );
		}
	}

	// Stores current guestId of hostId.
	if ( 'cmd1' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid ) {
			wp_die( 'webrtc2-sign->cmd1: User login is incorrect.' );
		}

		$users_guests = get_option( 'webrtc2_users_guests', '' );
		$users_guests = ( '' !== $users_guests ) ? json_decode( $users_guests, true ) : array();
		if ( ! is_array( $users_guests ) ) {
			$users_guests = array();
		}

		if ( '' !== $_webrtc2_guestid ) {
			$users_guests[ $_webrtc2_hostid ] = $_webrtc2_guestid;
		} else {
			unset( $users_guests[ $_webrtc2_hostid ] );
		}

		update_option( 'webrtc2_users_guests', wp_json_encode( $users_guests ) );

		if ( '' !== $_webrtc2_guestid ) {
			echo esc_html( $current_time . ' server: Stores current guest list of ' . $_webrtc2_hostid . ' on server.' );
		} else {
			echo esc_html( $current_time . ' server: Clear current guest list of ' . $_webrtc2_hostid . ' on server.' );
		}
	}

	// Store msg for guestId to autoresponder.
	if ( 'cmd2' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid || '' === $_webrtc2_guestid ) {
			wp_die( 'webrtc2-sign->cmd2: User login is incorrect.' );
		}

		$autoresponder = get_option( 'webrtc2_autoresponder', '' );
		$autoresponder = ( '' !== $autoresponder ) ? json_decode( $autoresponder, true ) : array();
		if ( ! is_array( $autoresponder ) ) {
			$autoresponder = array();
		}

		// Format MySQL.
		$date = current_time( 'mysql' );

		if ( isset( $autoresponder[ $_webrtc2_guestid ] ) ) {
			// Autoresponder overflow protection.
			$items       = explode( '|', $autoresponder[ $_webrtc2_guestid ] );
			$count_items = count( $items );
			if ( $count_items > 10 ) {
				$items                               = array_slice( $items, $count_items - 10 );
				$autoresponder[ $_webrtc2_guestid ] = implode( '|', $items );
			}
			// Continue.
			$autoresponder[ $_webrtc2_guestid ] .= '[' . $date . '] ' . $_webrtc2_hostid . ': ' . $_webrtc2_msg . '|';
		} else {
			$autoresponder[ $_webrtc2_guestid ] = '[' . $date . '] ' . $_webrtc2_hostid . ': ' . $_webrtc2_msg . '|';
		}

		update_option( 'webrtc2_autoresponder', wp_json_encode( $autoresponder, JSON_UNESCAPED_UNICODE ) );

		echo esc_html( $current_time . ' server: Store msg from ' . $_webrtc2_hostid . ' to ' . $_webrtc2_guestid . ' in autoresponder.' );

		// Send email (autoresponder data) to $_webrtc2_guestid from $_webrtc2_hostid.
		webrtc2_mail_autoresponder( $_webrtc2_hostid, $_webrtc2_guestid, $_webrtc2_msg, $date );
	}

	// Send msg of hostId from autoresponder.
	if ( 'cmd3' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid ) {
			wp_die( 'webrtc2-sign->cmd3: User login is incorrect.' );
		}

		$autoresponder = get_option( 'webrtc2_autoresponder', '' );
		$autoresponder = ( '' !== $autoresponder ) ? json_decode( $autoresponder, true ) : array();

		if ( is_array( $autoresponder ) && isset( $autoresponder[ $_webrtc2_hostid ] ) ) {
			echo esc_html( $autoresponder[ $_webrtc2_hostid ] );
			unset( $autoresponder[ $_webrtc2_hostid ] );

			update_option( 'webrtc2_autoresponder', wp_json_encode( $autoresponder, JSON_UNESCAPED_UNICODE ) );
		} else {
			echo '';
		}
	}

	// Store sdp of hostId.
	if ( 'cmd6' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid ) {
			wp_die( 'webrtc2-sign->cmd6: User login is incorrect.' );
		}

		switch ( $_webrtc2_type_sdp ) {
			case 'offer':
				$name_option = 'webrtc2_sdp_offer_' . $_webrtc2_hostid;
				break;
			case 'answer':
				$name_option = 'webrtc2_sdp_answer_' . $_webrtc2_hostid;
				break;
			default:
				wp_die( 'webrtc2-sign->cmd6: Action state is incorrect.' );
		}

		update_option( $name_option, $_webrtc2_sdp, false );

		echo esc_html( $current_time . ' server: Store ' . $_webrtc2_type_sdp . ' of ' . $_webrtc2_hostid . ' on server.' );
	}

	// Send sdp of guestId.
	if ( 'cmd7' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_guestid ) {
			wp_die( 'webrtc2-sign->cmd7: User login is incorrect.' );
		}

		switch ( $_webrtc2_type_sdp ) {
			case 'offer':
				$name_option = 'webrtc2_sdp_offer_' . $_webrtc2_guestid;
				break;
			case 'answer':
				$name_option = 'webrtc2_sdp_answer_' . $_webrtc2_guestid;
				break;
			default:
				wp_die( 'webrtc2-sign->cmd7: Action state is incorrect.' );
		}

		$sdp_data = get_option( $name_option, '' );
		if ( '' !== $sdp_data ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SDP payload string.
			echo $sdp_data;
		}
	}

	// Store call_stat for $_webrtc2_hostid.
	if ( 'cmd8' === $_webrtc2_cmd ) {
		$val           = get_option( 'webrtc2_main_settings' );
		$duration_stat = isset( $val['duration_stat'] ) ? (int) $val['duration_stat'] : 30;

		if ( 0 === $duration_stat ) {
			wp_die( 'webrtc2-sign->cmd8: duration_stat = 0.' );
		}
		if ( '' === $_webrtc2_hostid || '' === $_webrtc2_guestid ) {
			wp_die( 'webrtc2-sign->cmd8: User login is incorrect.' );
		}
		if ( '' === $_state ) {
			wp_die( 'webrtc2-sign->cmd8: State of videochat is incorrect.' );
		}
		if ( '' === $_browser ) {
			wp_die( 'webrtc2-sign->cmd8: Browser name is incorrect.' );
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'webrtc2_call_stat';

		// Get session ID.
		$sessions = get_option( 'webrtc2_sessions', '' );
		$sessions = ( '' !== $sessions ) ? json_decode( $sessions, true ) : array();
		if ( ! is_array( $sessions ) ) {
			$sessions = array();
		}

		if ( $_initiator ) {
			$session_id = isset( $sessions[ $_webrtc2_hostid ] ) ? (string) $sessions[ $_webrtc2_hostid ] : 'none';
		} else {
			$session_id = isset( $sessions[ $_webrtc2_guestid ] ) ? (string) $sessions[ $_webrtc2_guestid ] : 'none';
		}

		if ( 'start' === $_state ) {
			$host_data  = wp_get_current_user();
			$host_role  = is_array( $host_data->roles ) ? implode( ', ', $host_data->roles ) : '';
			$current_ip = webrtc2_validate_ip();
			$saved_ip   = (string) get_user_meta( $host_data->ID, 'user_ip', true );

			if ( '' !== $current_ip && $current_ip !== $saved_ip ) {
				$whois_service = isset( $val['whois_service'] ) ? esc_attr( $val['whois_service'] ) : 'none';
				$arr           = webrtc2_who_is( $current_ip, $whois_service );

				if ( ! isset( $arr['failed'] ) && isset( $arr['country'] ) ) {
					$arr_country = explode( '<br>', (string) $arr['country'] );

					$tz           = isset( $arr['timezone'] ) ? (string) $arr['timezone'] : '';
					$country_code = isset( $arr_country[0] ) ? trim( $arr_country[0] ) : '';
					$country_name = isset( $arr_country[1] ) ? substr( $arr_country[1], 9 ) : '';
					$region       = isset( $arr_country[2] ) ? substr( $arr_country[2], 8 ) : '';
					$city         = isset( $arr_country[3] ) ? substr( $arr_country[3], 6 ) : '';

					update_user_meta( $host_data->ID, 'time_zone', esc_attr( $tz ) );
					update_user_meta( $host_data->ID, 'user_country_code', esc_attr( $country_code ) );
					update_user_meta( $host_data->ID, 'user_country_name', esc_attr( $country_name ) );
					update_user_meta( $host_data->ID, 'user_region', esc_attr( $region ) );
					update_user_meta( $host_data->ID, 'user_city', esc_attr( $city ) );
					update_user_meta( $host_data->ID, 'user_ip', esc_attr( $current_ip ) );
				} else {
					update_user_meta( $host_data->ID, 'user_ip', esc_attr( $current_ip ) );
				}
			}

			$host_country_code = (string) get_user_meta( $host_data->ID, 'user_country_code', true );
			$host_country_name = (string) get_user_meta( $host_data->ID, 'user_country_name', true );
			$host_region       = (string) get_user_meta( $host_data->ID, 'user_region', true );
			$host_city         = (string) get_user_meta( $host_data->ID, 'user_city', true );
			$host_ip           = ( '' !== $current_ip ) ? $current_ip : (string) get_user_meta( $host_data->ID, 'user_ip', true );

			$values = array(
				'session_id' => $session_id,
				'user_name'  => $_webrtc2_hostid,
				'role'       => $host_role,
				'initiator'  => $_initiator ? 1 : 0,
				'user_ip'    => $host_ip,
				'country'    => $host_country_code .
					'<br>Country: ' . $host_country_name .
					'<br>Region: ' . $host_region .
					'<br>City: ' . $host_city,
				'date_start' => current_time( 'mysql' ),
				'date_stop'  => '',
				'browser'    => $_browser,
			);
			$format = array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert( $table_name, $values, $format );

			echo esc_html( $current_time . ' server: Store call_stat=start of ' . $_webrtc2_hostid );
		} elseif ( 'stop' === $_state ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$id = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE session_id = %s AND user_name = %s',
					$table_name,
					$session_id,
					$_webrtc2_hostid
				)
			);

			if ( null !== $id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table_name,
					array( 'date_stop' => current_time( 'mysql' ) ),
					array( 'id' => (int) $id ),
					array( '%s' ),
					array( '%d' )
				);
			}

			echo esc_html( $current_time . ' server: Store call_stat=stop of ' . $_webrtc2_hostid );
		}
	}

	// Set session ID for initiator of chat & clear stale SDP/ICE for both peers.
	if ( 'cmd9' === $_webrtc2_cmd ) {
		if ( '' === $_webrtc2_hostid ) {
			wp_die( 'webrtc2-sign->cmd9: User login is incorrect.' );
		}

		$sessions = get_option( 'webrtc2_sessions', '' );
		$sessions = ( '' !== $sessions ) ? json_decode( $sessions, true ) : array();
		if ( ! is_array( $sessions ) ) {
			$sessions = array();
		}

		$sessions[ $_webrtc2_hostid ] = wp_rand( 1, 1000000 );
		update_option( 'webrtc2_sessions', wp_json_encode( $sessions ) );

		// Принудительно очищаем старые SDP и ICE обоих участников от предыдущего звонка.
		delete_option( 'webrtc2_ice_' . $_webrtc2_hostid );
		delete_option( 'webrtc2_sdp_offer_' . $_webrtc2_hostid );
		delete_option( 'webrtc2_sdp_answer_' . $_webrtc2_hostid );

		if ( '' !== $_webrtc2_guestid ) {
			delete_option( 'webrtc2_ice_' . $_webrtc2_guestid );
			delete_option( 'webrtc2_sdp_offer_' . $_webrtc2_guestid );
			delete_option( 'webrtc2_sdp_answer_' . $_webrtc2_guestid );
		}

		echo esc_html( $current_time . ' server: Store session ID:' . $sessions[ $_webrtc2_hostid ] . ' of ' . $_webrtc2_hostid . ' on server.' );
	}

	// Check email service of site.
	if ( 'cmd10' === $_webrtc2_cmd ) {
		webrtc2_mail_check();
	}

	wp_die();
}
