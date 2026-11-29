<?php
/**
 * Check and Send email from site.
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
 * Send email (text_messages data) to $_webrtc2_hostid.
 * In webrtc2-sign.php - (cmd0)
 *
 * @param string $_webrtc2_hostid   Host user login.
 * @param string $_webrtc2_fld_chat Chat messages HTML content.
 * @return void
 */
function webrtc2_mail_text_messages( $_webrtc2_hostid, $_webrtc2_fld_chat ) {
	if ( 'Protocol of chat:<br>' !== $_webrtc2_fld_chat ) {
		$val   = get_option( 'webrtc2_main_settings' );
		$email = isset( $val['email'] ) ? $val['email'] : 'email_php';

		$server_admin_email = isset( $_SERVER['SERVER_ADMIN'] ) ? sanitize_email( wp_unslash( $_SERVER['SERVER_ADMIN'] ) ) : '';
		$server_name        = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';

		$site_url = get_site_url();
		$message  = '<p>From: ' . esc_url( $site_url ) . '</p>';

		$hostid = username_exists( $_webrtc2_hostid );
		if ( ! $hostid ) {
			return;
		}

		$text_messages = get_user_meta( $hostid, 'text_messages', true );
		$host_info     = get_userdata( $hostid );

		if ( '1' === (string) $text_messages && $host_info ) {
			$subject  = 'Text messages of video-chat (' . $server_name . ')';
			$message .= 'Your name in video chat: ' . esc_html( $_webrtc2_hostid ) . '<br>';

			$headers   = array();
			$headers[] = 'MIME-Version: 1.0';
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
			if ( '' !== $server_admin_email ) {
				// The default sender name is WordPress and the default email is wordpress@yoursite.com.
				$headers[] = 'From: no-reply <' . $server_admin_email . '>';
			}

			if ( 'email_php' === $email || 'email_smtp' === $email ) {
				wp_mail( $host_info->user_email, $subject, $message . wp_kses_post( $_webrtc2_fld_chat ), $headers );
			}
		}
	}
}

/**
 * Send email (autoresponder data) to $_webrtc2_guestid from $_webrtc2_hostid.
 * In webrtc2-sign.php - (cmd2)
 *
 * @param string $_webrtc2_hostid  Host user login.
 * @param string $_webrtc2_guestid Guest user login.
 * @param string $_webrtc2_msg     Message text.
 * @param string $date             Message date in MySQL format.
 * @return void
 */
function webrtc2_mail_autoresponder( $_webrtc2_hostid, $_webrtc2_guestid, $_webrtc2_msg, $date ) {
	$val   = get_option( 'webrtc2_main_settings' );
	$email = isset( $val['email'] ) ? $val['email'] : 'email_php';

	$server_admin_email = isset( $_SERVER['SERVER_ADMIN'] ) ? sanitize_email( wp_unslash( $_SERVER['SERVER_ADMIN'] ) ) : '';
	$server_name        = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';

	$site_url = get_site_url();
	$message  = '<p>From: ' . esc_url( $site_url ) . '</p>';

	$guestid = username_exists( $_webrtc2_guestid );
	if ( ! $guestid ) {
		return;
	}

	$autoresponder = get_user_meta( $guestid, 'autoresponder', true );
	$guest_info    = get_userdata( $guestid );

	if ( '1' === (string) $autoresponder && $guest_info ) {
		$subject  = 'Autoresponder of video-chat (' . $server_name . ')';
		$message .= '<p>On your name <b>' . esc_html( $_webrtc2_guestid ) . '</b> received a message from <b>' . esc_html( $_webrtc2_hostid ) . '</b></p>';
		$message .= '<p>[' . esc_html( $date ) . '] ' . esc_html( $_webrtc2_hostid ) . ': ' . esc_html( $_webrtc2_msg ) . '</p>';

		$headers   = array();
		$headers[] = 'MIME-Version: 1.0';
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
		if ( '' !== $server_admin_email ) {
			// The default sender name is WordPress and the default email is wordpress@yoursite.com.
			$headers[] = 'From: no-reply <' . $server_admin_email . '>';
		}

		if ( 'email_php' === $email || 'email_smtp' === $email ) {
			wp_mail( $guest_info->user_email, $subject, $message, $headers );
		}
	}
}

/**
 * Check email service of site.
 * In webrtc2-sign.php - (cmd10)
 *
 * @return void
 */
function webrtc2_mail_check() {
	$val   = get_option( 'webrtc2_main_settings' );
	$email = isset( $val['email'] ) ? $val['email'] : 'email_php';

	$server_admin_email = isset( $_SERVER['SERVER_ADMIN'] ) ? sanitize_email( wp_unslash( $_SERVER['SERVER_ADMIN'] ) ) : '';
	$server_name        = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';

	$site_url = get_site_url();
	$message  = '<p>From: ' . esc_url( $site_url ) . '</p>';
	$to       = get_bloginfo( 'admin_email' );

	$headers   = array();
	$headers[] = 'MIME-Version: 1.0';
	$headers[] = 'Content-Type: text/html; charset=UTF-8';
	if ( '' !== $server_admin_email ) {
		// The default sender name is WordPress and the default email is wordpress@yoursite.com.
		$headers[] = 'From: no-reply <' . $server_admin_email . '>';
	}

	if ( 'email_php' === $email ) {
		$subject  = 'Server check PHP mail() (' . $server_name . ')';
		$message .= '<p style="font-weight: bold;">PHP mail() is ready for work</p>';

		if ( wp_mail( $to, $subject, $message, $headers ) ) {
			echo 'Settings <b>PHP mail()</b> are correct. Check mailbox ' . esc_html( $to );
		} else {
			echo 'PHP mail() failed.';
			echo '<br>server admin email: ' . esc_html( $server_admin_email );
			echo '<br>server_name: ' . esc_html( $server_name );
			echo '<br>site url: ' . esc_url( $site_url );
			echo '<br>admin_email: ' . esc_html( $to );
		}
	}

	if ( 'email_smtp' === $email ) {
		$subject  = 'Server check SMTP (' . $server_name . ')';
		$message .= '<p style="font-weight: bold;">server SMTP is ready for work</p>';

		if ( wp_mail( $to, $subject, $message, $headers ) ) {
			echo 'Settings <b>Mail server</b> are correct. Check mailbox ' . esc_html( $to );
		} else {
			echo 'Mail server failed.';
			echo '<br>server admin email: ' . esc_html( $server_admin_email );
			echo '<br>server_name: ' . esc_html( $server_name );
			echo '<br>site url: ' . esc_url( $site_url );
			echo '<br>admin_email: ' . esc_html( $to );
		}
	}
}
