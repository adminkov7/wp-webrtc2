<?php
/**
 * Plugin Name:  WP-WebRTC2
 * Plugin URI:   https://wordpress.org/plugins/wp-webrtc2/
 * Description:  Designed for video communication WebRTC.
 * Version:      2.0.0
 * Requires PHP: 8.0
 * Author:       Oleg Klenitsky
 * Author URI:   https://www.adminkov.bcr.by/
 * License: GPLv2 or later
 * License URI: https://gnu.org
 * Text Domain:  wp-webrtc2
 * Initiation:   Dedicated to granddaughter Arina Akrushko.
 *
 * @category Class
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

if ( isset( $_COOKIE['webrtc2_client'] ) && 'WP-WebRTC2-client' === sanitize_text_field( wp_unslash( $_COOKIE['webrtc2_client'] ) ) ) {
	$_SERVER['HTTP_USER_AGENT'] = 'WP-WebRTC2-client';
}

/**
 * Check and Send email from site.
 */
require_once __DIR__ . '/includes/webrtc2-mail.php';

/**
 * Create tables in the DB :prefix_webrtc2_countries, prefix_webrtc2_call_statistics, prefix_webrtc2_stun_servers.
 */
require_once __DIR__ . '/settings/webrtc2-create-tables.php';

/**
 * Contains reference data to populate the table prefix_webrtc2_countries in DB.
 */
require_once __DIR__ . '/settings/webrtc2-stun-servers.php';

/**
 * Contains reference data to populate the table prefix_webrtc2_stun_servers in DB.
 */
require_once __DIR__ . '/settings/webrtc2-countries.php';

if ( ! class_exists( 'WebRTC2_Core' ) ) {
	/**
	 * Used to create an administrative control panel for the plugin.
	 */
	require_once __DIR__ . '/class-webrtc2-core.php';

	$webrtc2_core = new WebRTC2_Core();
}

if ( ! class_exists( 'WebRTC2_Shortcode' ) ) {
	/**
	 * Used to creates a short code [webrtc2].
	 */
	require_once __DIR__ . '/class-webrtc2-shortcode.php';

	$webrtc2_shortcode = new WebRTC2_Shortcode();
}

if ( ! class_exists( 'WebRTC2_Tbl_Stat' ) ) {
	/**
	 * Creating a table of user call statistics.
	 */
	require_once __DIR__ . '/class-webrtc2-tbl-stat.php';
}

if ( ! class_exists( 'WebRTC2_Tbl_Srv' ) ) {
	/**
	 * Creating a table of stun servers.
	 */
	require_once __DIR__ . '/class-webrtc2-tbl-srv.php';
}

if ( ! class_exists( 'WebRTC2_Stun_Client' ) ) {
	/**
	 * Creates client of stun server.
	 */
	require_once __DIR__ . '/class-webrtc2-stun-client.php';
}

/**
 * Removes the header and footer, displays only shortcode content.
 */
require_once __DIR__ . '/includes/webrtc2-template.php';

/**
 * Prepare tables for Profile: tbl_users, tbl_contact.
 */
require_once __DIR__ . '/includes/webrtc2-profile-tbls.php';

/**
 * Takes the IP of the visitor. Returns an array of information about IP.
 */
require_once __DIR__ . '/includes/webrtc2-ip-info.php';

/**
 * Register javascripts, css for backend.
 */
function webrtc2_enqueue_scripts_backend() {
	$_request_uri = webrtc2_validate_uri();

	if ( stristr( $_request_uri, 'user-edit.php' ) ||
		stristr( $_request_uri, 'profile.php' ) ||
		stristr( $_request_uri, 'webrtc2_overview' ) ||
		stristr( $_request_uri, 'webrtc2_settings' ) ||
		stristr( $_request_uri, 'page=webrtc2_statistic' ) ||
		stristr( $_request_uri, 'page=webrtc2_servers' ) ) {
		wp_enqueue_style( 'webrtc2-backend-css', plugins_url( '/css/webrtc2-backend.css', __FILE__ ), false, 'v1.7', 'all' );
	}
	if ( stristr( $_request_uri, 'user-edit.php' ) ||
		stristr( $_request_uri, 'profile.php' ) ||
		stristr( $_request_uri, 'webrtc2_settings' ) ||
		stristr( $_request_uri, 'page=webrtc2_statistic' ) ||
		stristr( $_request_uri, 'page=webrtc2_servers' ) ) {
		wp_enqueue_script( 'webrtc2-chart', plugins_url( '/chart/chart.umd.js', __FILE__ ), array(), 'v1.36', true );
		wp_enqueue_script( 'webrtc2-backend-js', plugins_url( '/js/webrtc2-backend.js', __FILE__ ), array(), 'v1.7', true );
	}
	$webrtc2_ajax_url = admin_url( 'admin-ajax.php' );
	$webrtc2_nonce    = wp_create_nonce( 'webrtc2' );
	?>
	<script type='text/javascript'>
		var webrtc2_url_ajax  = "<?php echo esc_html( $webrtc2_ajax_url ); ?>";
		var webrtc2_nonce     = "<?php echo esc_html( $webrtc2_nonce ); ?>";
	</script>
	<?php
}
add_action( 'admin_enqueue_scripts', 'webrtc2_enqueue_scripts_backend' );

/**
 * Register javascripts, css for frontend.
 */
function webrtc2_scripts_css() {
	global $post;

	if ( ! empty( $post ) && has_shortcode( $post->post_content, 'webrtc2' ) ) {
		$webrtc2_host_id_data = wp_get_current_user();
		if ( 0 === $webrtc2_host_id_data->ID ) {
			return;
		}
		$webrtc2_host_id_data = get_userdata( $webrtc2_host_id_data->ID );
		$webrtc2_host_id_role = implode( ', ', $webrtc2_host_id_data->roles );
		$webrtc2_host_id      = $webrtc2_host_id_data->user_login;

		$val  = get_option( 'webrtc2_main_settings' );
		$val1 = isset( $val['enabled_for'] ) ? $val['enabled_for'] : 'registered';
		$val2 = isset( $val['duration_videochat'] ) ? $val['duration_videochat'] : '0.5';
		$val3 = isset( $val['appearance'] ) ? $val['appearance'] : 'dark';
		$val4 = webrtc2_choose_stun();
		$val5 = isset( $val['turn_server'] ) ? $val['turn_server'] : '';

		$arrs = json_decode( $val5 );

		$urls     = '';
		$turn_usr = '';
		$turn_pwd = '';

		if ( is_array( $arrs ) ) {
			foreach ( $arrs as $arr ) {
				foreach ( $arr as $key => $value ) {
					if ( 'urls' === $key ) {
						$urls = $urls . $value . ';';
					}
					if ( 'username' === $key ) {
						$turn_usr = $value;
					}
					if ( 'credential' === $key ) {
						$turn_pwd = $value;
					}
				}
			}
		}
		if ( 'administrator' === $webrtc2_host_id_role ) {
			// the site administrator is not involved in video-chat for security purposes,
			// in order to prevent his login from being displayed to all other site visitors.
			$webrtc2_host_id = 'no_name';
			?>
			<script type='text/javascript'>
				var webrtc2_host_id = "<?php echo esc_html( $webrtc2_host_id ); ?>";
			</script>
			<?php
		} elseif ( $webrtc2_host_id_role === $val1 || 'registered' === $val1 ) {
			$webrtc2_url      = plugin_dir_url( __FILE__ );
			$webrtc2_ajax_url = admin_url( 'admin-ajax.php' );
			$webrtc2_nonce    = wp_create_nonce( 'webrtc2' );
			?>
			<script type="text/javascript">
				var webrtc2_hostId    = "<?php echo esc_html( $webrtc2_host_id ); ?>";
				var webrtc2_duration  = "<?php echo esc_html( $val2 ); ?>";
				var webrtc2_stun      = "<?php echo esc_html( $val4 ); ?>";
				var webrtc2_turn      = "<?php echo esc_html( $urls ); ?>";
				var webrtc2_turn_usr  = "<?php echo esc_html( $turn_usr ); ?>";
				var webrtc2_turn_pwd  = "<?php echo esc_html( $turn_pwd ); ?>";
				var webrtc2_url       = "<?php echo esc_html( $webrtc2_url ); ?>";
				var webrtc2_url_ajax  = "<?php echo esc_html( $webrtc2_ajax_url ); ?>";
				var webrtc2_nonce     = "<?php echo esc_html( $webrtc2_nonce ); ?>";
			</script>
			<?php
		}
		// Converter html to canvas.
		wp_enqueue_script( 'converter', plugins_url( '/converter/html2canvas.js', __FILE__ ), array(), 'v1.4.1', true );

		// For drawing mathematical formulas on the drawing board.
		wp_enqueue_style( 'katex-math', plugins_url( '/katex/katex.css', __FILE__ ), array(), '0.16.9', 'all' );
		wp_enqueue_script( 'katex-math', plugins_url( '/katex/katex.js', __FILE__ ), array(), '0.16.9', true );

		// For drawing chemical formulas on the drawing board.
		wp_enqueue_script( 'katex-chem', plugins_url( '/katex/mhchem.js', __FILE__ ), array(), '3.3.0', true );

		if ( 'dark' === $val3 ) {
			wp_enqueue_style( 'webrtc2-dark', plugins_url( '/css/webrtc2-dark.css', __FILE__ ), array(), '2.0.0', 'all' );
		}
		if ( 'light' === $val3 ) {
			wp_enqueue_style( 'webrtc2-light', plugins_url( '/css/webrtc2-light.css', __FILE__ ), array(), '2.0.0', 'all' );
		}
		wp_enqueue_script( 'detect', plugins_url( '/parser/detect.js', __FILE__ ), array(), 'v2.2.2', true );
		wp_enqueue_script( 'smoothie', plugins_url( '/chart/smoothie.js', __FILE__ ), array(), 'v1.36', true );
		wp_enqueue_script( 'webrtc2-variables', plugins_url( '/js/webrtc2-variables.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-interface', plugins_url( '/js/webrtc2-interface.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-init', plugins_url( '/js/webrtc2-init.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-sign', plugins_url( '/js/webrtc2-sign.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-service', plugins_url( '/js/webrtc2-service.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-modify', plugins_url( '/js/webrtc2-modify-sdp.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-meter-wrklt', plugins_url( '/js/webrtc2-meter-wrklt.js', __FILE__ ), array(), 'v1.7', true );
		wp_enqueue_script( 'webrtc2-board', plugins_url( '/js/webrtc2-board.js', __FILE__ ), array(), 'v1.7', true );
	}
}
add_action( 'wp_enqueue_scripts', 'webrtc2_scripts_css' );

/**
 * Issues a fresh WordPress nonce for the authenticated desktop client request.
 */
function webrtc2_get_client_nonce() {
	$raw_user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( 'invalid browser' === webrtc2_validate_browser( $raw_user_agent ) ) {
		wp_send_json_error( 'Invalid client', 403 );
	}

	wp_send_json_success(
		array(
			'nonce' => wp_create_nonce( 'webrtc2' ),
		)
	);
}
add_action( 'wp_ajax_nopriv_webrtc2_client_nonce', 'webrtc2_get_client_nonce' );
add_action( 'wp_ajax_webrtc2_client_nonce', 'webrtc2_get_client_nonce' );

/**
 * Generates a one-time auto-login token for the WP-WebRTC2 desktop client.
 */
function webrtc2_get_autologin_token() {
	$raw_user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	if ( 'invalid browser' === webrtc2_validate_browser( $raw_user_agent ) ) {
		wp_send_json_error( 'Invalid client', 403 );
	}

	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'webrtc2' ) ) {
		wp_send_json_error( 'Invalid nonce', 403 );
	}

	$login = isset( $_POST['login'] ) ? sanitize_user( wp_unslash( $_POST['login'] ) ) : '';
	$pwd   = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( '' === $login || '' === $pwd ) {
		wp_send_json_error( 'Empty credentials', 400 );
	}

	$user = wp_authenticate( $login, $pwd );
	if ( is_wp_error( $user ) ) {
		wp_send_json_error( 'Authentication failed', 401 );
	}

	$token = bin2hex( random_bytes( 24 ) );
	set_transient( 'webrtc2_autologin_' . $token, $user->ID, 60 );

	wp_send_json_success( array( 'token' => $token ) );
}
add_action( 'wp_ajax_nopriv_webrtc2_autologin_token', 'webrtc2_get_autologin_token' );
add_action( 'wp_ajax_webrtc2_autologin_token', 'webrtc2_get_autologin_token' );

/**
 * Authenticates the user via one-time token and redirects to the clean chat URL.
 */
function webrtc2_process_autologin() {
	if ( ! isset( $_GET['webrtc2_autologin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$token = sanitize_text_field( wp_unslash( $_GET['webrtc2_autologin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
		return;
	}

	$user_id = get_transient( 'webrtc2_autologin_' . $token );
	delete_transient( 'webrtc2_autologin_' . $token );

	if ( ! $user_id ) {
		return;
	}

	wp_clear_auth_cookie();
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true );

	setcookie( 'webrtc2_client', 'WP-WebRTC2-client', time() + DAY_IN_SECONDS, '/', COOKIE_DOMAIN, is_ssl(), true );
	$_SERVER['HTTP_USER_AGENT'] = 'WP-WebRTC2-client';

	$redirect_url = remove_query_arg( 'webrtc2_autologin' );
	wp_safe_redirect( $redirect_url );
	exit;
}
add_action( 'init', 'webrtc2_process_autologin', 1 );

/**
 * Execute functions of signaling server.
 */
require_once __DIR__ . '/includes/webrtc2-sign.php';
add_action( 'wp_ajax_sign', 'webrtc2_sign' );
// for user agent - 'WP-WebRTC2-client'.
add_action( 'wp_ajax_nopriv_sign', 'webrtc2_sign' );

/**
 * Check of users online, room guests.
 */
require_once __DIR__ . '/includes/webrtc2-sse.php';
add_action( 'wp_ajax_sse', 'webrtc2_sse' );
// for user agent - "WP-WebRTC2-client".
add_action( 'wp_ajax_nopriv_sse', 'webrtc2_sse' );

/**
 * [webrtc2_handle_generate_report description]
 */
function webrtc2_handle_generate_report() {
	if ( ! class_exists( 'WP_List_Table' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	}

	$tbl_stat = new WebRTC2_Tbl_Stat();
	$tbl_stat->webrtc2_create_report_stat();
}
add_action( 'admin_post_webrtc2_generate_report', 'webrtc2_handle_generate_report' );

/**
 * Generate STUN servers report page.
 */
function webrtc2_handle_generate_report_stun() {
	if ( ! class_exists( 'WP_List_Table' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	}

	$tbl_srv = new WebRTC2_Tbl_Srv();
	$tbl_srv->webrtc2_create_report_stun();
}
add_action( 'admin_post_webrtc2_generate_report_stun', 'webrtc2_handle_generate_report_stun' );

// Activation hook.
register_activation_hook( __FILE__, 'webrtc2_activation' );
/**
 * Performed when the plugin is activation.
 * During activation, creates table in the database:
 *
 * Functions: webrtc2_countries, webrtc2_call_stat, webrtc2_stun_servers
 */
function webrtc2_activation() {
	// Create custom tables for plugin.
	webrtc2_create_tables();
}

// Deactivation hook.
register_deactivation_hook( __FILE__, 'webrtc2_deactivation' );
/**
 * Performed when the plugin is deactivation.
 *
 * Delete cron events: webrtc2_truncate, webrtc2_update, webrtc2_update_repeat
 */
function webrtc2_deactivation() {
	// clean up old cron jobs that no longer exist.
	wp_clear_scheduled_hook( 'webrtc2_truncate' );
	wp_clear_scheduled_hook( 'webrtc2_update' );
	wp_clear_scheduled_hook( 'webrtc2_update_repeat' );
}
