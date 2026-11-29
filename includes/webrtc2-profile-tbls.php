<?php
/**
 * Prepare tables for Profile: tbl_users, tbl_contact.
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
 * Prepare table for Profile: tbl_users.
 *
 * @param int $id User ID.
 * @return void
 */
function webrtc2_tbl_users( $id ) {
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	WP_Filesystem();
	global $wp_filesystem;

	$plugin_dir_path = plugin_dir_path( __DIR__ );
	$plugin_dir_url  = plugins_url( '/', __DIR__ );
	?>
	<div class="caption_tbl">
		<h4><?php esc_html_e( 'Registered users', 'wp-webrtc2' ); ?></h4>
	</div>
	<div class="head_tbl">
		<h4>#</h4>
		<h4><?php esc_html_e( 'Name', 'wp-webrtc2' ); ?></h4>
		<h4><?php esc_html_e( 'Role', 'wp-webrtc2' ); ?></h4>
		<h4><?php esc_html_e( 'Land', 'wp-webrtc2' ); ?></h4>
	</div>
	<div class="body_tbl" id="users_tbody">
		<?php
		$hostid_data = get_userdata( $id );
		if ( ! $hostid_data ) {
			return;
		}

		$val_users = get_option( 'webrtc2_main_settings' );
		$val_users = isset( $val_users['enabled_for'] ) ? $val_users['enabled_for'] : 'registered';

		if ( 'registered' === $val_users ) {
			$users = get_users();
		} else {
			$users = get_users( array( 'role' => $val_users ) );
		}

		$users_list = (string) get_user_meta( $hostid_data->ID, 'сontacts_group', true );
		$arr_users  = explode( ';', $users_list );

		foreach ( $users as $user ) {
			if ( ! isset( $user->roles[0] ) || 'administrator' === $user->roles[0] ) {
				continue;
			}
			// When the administrator adjusts the user profile.
			if ( (int) $user->ID === (int) $id ) {
				continue;
			}

			if ( $hostid_data->user_login !== $user->user_login && ! in_array( $user->user_login, $arr_users, true ) ) {
				$avatar       = get_avatar( $user->ID, 20 );
				$user_country = (string) get_user_meta( $user->ID, 'user_country_code', true );
				$user_city    = (string) get_user_meta( $user->ID, 'user_city', true );
				?>
				<div class="tbody_fields">
					<input type="checkbox" name="users_site">
					<div style="display: flex;flex-direction: row;flex:2;">
						<?php echo wp_kses_post( $avatar ); ?>
						<label><?php echo esc_html( ' ' . $user->user_login ); ?></label>
					</div>
					<div style="display: flex;flex-direction: row;flex:2;">
						<label><?php echo esc_html( $user->roles[0] ); ?></label>
					</div>
					<?php
					if ( is_dir( $plugin_dir_path ) ) {
						$dir  = $wp_filesystem->find_folder( $plugin_dir_path . 'images/flags/' );
						$file = trailingslashit( $dir ) . $user_country . '.gif';

						if ( '' !== $user_country && $wp_filesystem->exists( $file ) ) {
							$path_img = set_url_scheme( $plugin_dir_url, 'https' ) . 'images/flags/' . $user_country . '.gif';
							?>
							<div>
								<img src="<?php echo esc_url( $path_img ); ?>" alt="<?php echo esc_attr( $user_country ); ?>">
								<label title="<?php echo esc_attr( 'City:' . $user_city ); ?>"><?php echo esc_html( $user_country ); ?></label>
							</div>
							<?php
						} else {
							?>
							<div>
								<label title="<?php echo esc_attr( 'City:' . $user_city ); ?>">-</label>
							</div>
							<?php
						}
					} else {
						?>
						<label>-</label>
						<?php
					}
					?>
				</div>
				<?php
			}
		}
		?>
	</div>
	<div class="foot_tbl">
		<input type="text" id="fld_users_search" placeholder="<?php esc_attr_e( 'Name...', 'wp-webrtc2' ); ?>">
		<input type="button" class="btn" id="btn_users_search" onClick="webrtc2_search_user_profile()" value="<?php esc_attr_e( 'Search', 'wp-webrtc2' ); ?>">
	</div>
	<?php
}

/**
 * Prepare table for Profile: tbl_contact.
 *
 * @return void
 */
function webrtc2_tbl_contact() {
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	WP_Filesystem();
	global $wp_filesystem;

	$plugin_dir_path = plugin_dir_path( __DIR__ );
	$plugin_dir_url  = plugins_url( '/', __DIR__ );

	$hostid_data = wp_get_current_user();
	$hostid_role = isset( $hostid_data->roles[0] ) ? $hostid_data->roles[0] : '';

	if ( 'administrator' !== $hostid_role ) {
		$current_user_id = get_current_user_id();
	} else {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP profile user_id parameter.
		$current_user_id = isset( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : get_current_user_id();
	}

	$hostid_data = get_userdata( $current_user_id );
	if ( ! $hostid_data ) {
		return;
	}

	$users_list = (string) get_user_meta( $hostid_data->ID, 'сontacts_group', true );
	?>
	<div class="caption_tbl">
		<h4><?php esc_html_e( 'Contact List', 'wp-webrtc2' ); ?></h4>
	</div>
	<div class="head_tbl">
		<h4>#</h4>
		<h4><?php esc_html_e( 'Name', 'wp-webrtc2' ); ?></h4>
		<h4><?php esc_html_e( 'Role', 'wp-webrtc2' ); ?></h4>
		<h4><?php esc_html_e( 'Land', 'wp-webrtc2' ); ?></h4>
	</div>
	<div class="body_tbl" id="contact_tbody">
		<?php
		if ( 'all_users' !== $users_list && '' !== $users_list ) {
			$users_arr = explode( ';', $users_list );
			foreach ( $users_arr as $user ) {
				if ( '' !== $user && username_exists( $user ) ) {
					$user_data = get_user_by( 'login', $user );
					if ( ! $user_data ) {
						continue;
					}

					$avatar       = get_avatar( $user_data->ID, 20 );
					$user_country = (string) get_user_meta( $user_data->ID, 'user_country_code', true );
					$user_city    = (string) get_user_meta( $user_data->ID, 'user_city', true );
					$user_role    = is_array( $user_data->roles ) ? (string) reset( $user_data->roles ) : '';
					?>
					<div class="tbody_fields">
						<input type="checkbox" name="users_site">
						<div style="display: flex;flex-direction: row;flex:2;">
							<?php echo wp_kses_post( $avatar ); ?>
							<label><?php echo esc_html( ' ' . $user_data->user_login ); ?></label>
						</div>
						<div style="display: flex;flex-direction: row;flex:2;">
							<label><?php echo esc_html( $user_role ); ?></label>
						</div>
						<?php
						if ( is_dir( $plugin_dir_path ) ) {
							$dir  = $wp_filesystem->find_folder( $plugin_dir_path . 'images/flags/' );
							$file = trailingslashit( $dir ) . $user_country . '.gif';

							if ( '' !== $user_country && $wp_filesystem->exists( $file ) ) {
								$path_img = set_url_scheme( $plugin_dir_url, 'https' ) . 'images/flags/' . $user_country . '.gif';
								?>
								<div>
									<img src="<?php echo esc_url( $path_img ); ?>" alt="<?php echo esc_attr( $user_country ); ?>">
									<label title="<?php echo esc_attr( 'City:' . $user_city ); ?>"><?php echo esc_html( $user_country ); ?></label>
								</div>
								<?php
							} else {
								?>
								<div>
									<label title="<?php echo esc_attr( 'City:' . $user_city ); ?>">-</label>
								</div>
								<?php
							}
						} else {
							?>
							<label>-</label>
							<?php
						}
						?>
					</div>
					<?php
				}
			}
		}
		?>
	</div>
	<div class="foot_tbl">
		<input type="text" id="fld_contact_search" placeholder="<?php esc_attr_e( 'Name...', 'wp-webrtc2' ); ?>">
		<input type="button" class="btn" id="btn_contact_search" onClick="webrtc2_search_contact_profile()" value="<?php esc_attr_e( 'Search', 'wp-webrtc2' ); ?>">
	</div>
	<?php
}
