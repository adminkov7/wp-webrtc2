<?php
/**
 * Description: Creating a table of user call statistics in the admin panel.
 *
 * PHP version 8.0.1
 *
 * @category Class
 * @package  WP_WebRTC2
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @license  GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

/**
 * Table of STUN servers.
 */
class WebRTC2_Tbl_Stat extends WP_List_Table {
	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'plural'   => 'call_users',
				'singular' => 'call_user',
				'ajax'     => false,
			)
		);
	}

	/**
	 * [no_items description]
	 */
	public function no_items() {
		$prm_search = get_option( 'webrtc2_search_stat' );
		if ( '' === $prm_search ) {
			echo esc_html__( 'No items found.', 'wp-webrtc2' );
		} else {
			echo esc_html__( 'No results were found for this filter value:', 'wp-webrtc2' ) . ' <b>' . esc_html( $prm_search ) . '</b>';
			update_option( 'webrtc2_search_stat', '' );
		}
	}

	/**
	 * Prepare the items for the table to process
	 */
	public function prepare_items() {
		if ( ! empty( $_POST ) ) {
			$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

			if ( ! wp_verify_nonce( $nonce, 'bulk-call_users' ) ) {
				wp_die( esc_html__( 'class-webrtc2-tbl-stat::prepare_items() Security check failed.', 'wp-webrtc2' ) );
			}
		}

		// default...
		$data = $this->webrtc2_table_data();
		$this->process_bulk_action();

		if ( isset( $_POST['s'] ) ) {
			$search_query = sanitize_text_field( wp_unslash( $_POST['s'] ) );

			if ( '' !== $search_query ) {
				// search...
				update_option( 'webrtc2_search_stat', $search_query );
				$data = $this->webrtc2_table_data( $search_query );
			} else {
				// reset search...
				update_option( 'webrtc2_search_stat', '' );
				$data = $this->webrtc2_table_data();
			}
		} elseif ( '' !== get_option( 'webrtc2_search_stat', '' ) ) {
			// paged into search...
			$data = $this->webrtc2_table_data( get_option( 'webrtc2_search_stat' ) );
		}

		$columns = $this->get_columns();
		$hidden  = $this->get_hidden_columns();

		$sortable = $this->get_sortable_columns();

		$this->_column_headers = $this->get_column_info();

		/* pagination */
		$srv_per_page = $this->get_items_per_page( 'srv_per_page', 10 );
		$current_page = $this->get_pagenum();
		$total_items  = count( $data );

		$data = array_slice( $data, ( ( $current_page - 1 ) * $srv_per_page ), $srv_per_page );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $srv_per_page,
			)
		);

		$this->items = $data;

		$this->print_column_styles();
	}

	/**
	 * Get the table data
	 *
	 * @param string $search Search.
	 * @return Array
	 */
	/**
	 * Get the table data
	 *
	 * @param string $search Search.
	 * @return Array
	 */
	private function webrtc2_table_data( $search = '' ) {
		global $wpdb;

		$sortable = array_keys( $this->get_sortable_columns() );

		$raw_orderby = filter_input( INPUT_GET, 'orderby', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$orderby     = ( is_string( $raw_orderby ) && in_array( $raw_orderby, $sortable, true ) )
			? sanitize_key( $raw_orderby )
			: 'id';

		$raw_order = filter_input( INPUT_GET, 'order', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		$is_asc    = ( is_string( $raw_order ) && 'asc' === strtolower( $raw_order ) );

		if ( ! empty( $search ) ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';

			if ( $is_asc ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->get_results(
					$wpdb->prepare(
						"
						SELECT *
						FROM {$wpdb->prefix}webrtc2_call_stat
						WHERE user_name LIKE %s OR
						`role` LIKE %s OR
						`user_ip` LIKE %s OR
						`browser` LIKE %s
						ORDER BY %i ASC
						",
						$like,
						$like,
						$like,
						$like,
						$orderby
					),
					ARRAY_A
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->get_results(
					$wpdb->prepare(
						"
						SELECT *
						FROM {$wpdb->prefix}webrtc2_call_stat
						WHERE user_name LIKE %s OR
						`role` LIKE %s OR
						`user_ip` LIKE %s OR
						`browser` LIKE %s
						ORDER BY %i DESC
						",
						$like,
						$like,
						$like,
						$like,
						$orderby
					),
					ARRAY_A
				);
			}
		} elseif ( $is_asc ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$result = $wpdb->get_results(
				$wpdb->prepare(
					"
					SELECT *
					FROM {$wpdb->prefix}webrtc2_call_stat
					ORDER BY %i ASC
					",
					$orderby
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$result = $wpdb->get_results(
				$wpdb->prepare(
					"
					SELECT *
					FROM {$wpdb->prefix}webrtc2_call_stat
					ORDER BY %i DESC
					",
					$orderby
				),
				ARRAY_A
			);
		}

		return $result;
	}

	/**
	 * Determines list of bulk actions.
	 *
	 * @return array Bulk actions
	 */
	public function get_bulk_actions() {
		$actions = array(
			'delete' => __( 'Delete', 'wp-webrtc2' ),
			'report' => __( 'Report', 'wp-webrtc2' ),
		);
		return $actions;
	}

	/**
	 * Performs bulk actions.
	 */
	private function process_bulk_action() {
		global $wpdb;

		// Security check.
		if ( isset( $_POST['_wpnonce'] ) && ! empty( $_POST['_wpnonce'] ) ) {
			$nonce  = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
			$action = 'bulk-' . $this->_args['plural'];

			if ( ! wp_verify_nonce( $nonce, $action ) ) {
				wp_die( esc_html__( 'class-webrtc2-tbl-stat::process_bulk_action() Security check failed.', 'wp-webrtc2' ) );
			}
		}

		$ids = isset( $_POST['id'] ) && is_array( $_POST['id'] )
			? array_map( 'absint', wp_unslash( $_POST['id'] ) )
			: array();

		$ids = array_filter( $ids );

		if ( empty( $ids ) ) {
			return;
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		$action = $this->current_action();

		switch ( $action ) {
			case 'delete':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						"DELETE FROM {$wpdb->prefix}webrtc2_call_stat WHERE `id` IN ($placeholders)",
						$ids
					)
				);
				break;

			case 'report':
				$sortable    = array_keys( $this->get_sortable_columns() );
				$raw_orderby = filter_input( INPUT_GET, 'orderby', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
				$orderby     = ( is_string( $raw_orderby ) && in_array( $raw_orderby, $sortable, true ) )
					? sanitize_key( $raw_orderby )
					: 'id';

				$raw_order = filter_input( INPUT_GET, 'order', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
				$is_asc    = ( is_string( $raw_order ) && 'asc' === strtolower( $raw_order ) );

				$query_args   = $ids;
				$query_args[] = $orderby;

				if ( $is_asc ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
							"SELECT * FROM {$wpdb->prefix}webrtc2_call_stat WHERE `id` IN ($placeholders) ORDER BY %i ASC",
							$query_args
						),
						ARRAY_A
					);
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
							"SELECT * FROM {$wpdb->prefix}webrtc2_call_stat WHERE `id` IN ($placeholders) ORDER BY %i DESC",
							$query_args
						),
						ARRAY_A
					);
				}

				if ( ! empty( $result ) ) {
					$report_token = md5( wp_json_encode( $ids ) . wp_rand() );
					set_transient( 'webrtc2_report_' . $report_token, $result, 5 * MINUTE_IN_SECONDS );

					$report_url = add_query_arg(
						array(
							'action'    => 'webrtc2_generate_report',
							'report_id' => $report_token,
							'_wpnonce'  => wp_create_nonce( 'webrtc2_report_action' ),
						),
						admin_url( 'admin-post.php' )
					);

					echo '<script>window.open(' . wp_json_encode( esc_url_raw( $report_url ) ) . ', "_blank");</script>';
				}
				break;
		}
	}

	/**
	 * Compiles log entries on the fly to output a horizontal A4 layout optimized for print or PDF export.
	 *
	 * @return void
	 */
	public function webrtc2_create_report_stat() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-webrtc2' ) );
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'webrtc2_report_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-webrtc2' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$report_token = isset( $_GET['report_id'] ) ? sanitize_key( $_GET['report_id'] ) : '';
		$result       = get_transient( 'webrtc2_report_' . $report_token );

		if ( ! $result || ! is_array( $result ) ) {
			wp_die( esc_html__( 'The report has expired or the data was not found. Please regenerate the report.', 'wp-webrtc2' ) );
		}

		delete_transient( 'webrtc2_report_' . $report_token );

		$allowed_columns = array(
			'id',
			'session_id',
			'user_name',
			'role',
			'initiator',
			'user_ip',
			'country',
			'date_start',
			'date_stop',
			'browser',
		);

		$tbody = '';

		foreach ( $result as $tr_value ) {
			$row_data = (array) $tr_value;
			$td       = '';
			$i        = 0;

			foreach ( $allowed_columns as $key ) {
				$td_value = isset( $row_data[ $key ] ) ? (string) $row_data[ $key ] : '';

				if ( 'initiator' === $key ) {
					if ( '1' === $td_value ) {
						$td_value = 'yes';
					} elseif ( '0' === $td_value ) {
						$td_value = 'no';
					}
				}

				$escaped_td_value = wp_kses(
					$td_value,
					array(
						'span' => array( 'style' => true ),
						'br'   => array(),
						'b'    => array(),
					)
				);

				$td .= sprintf( '<td class="td%d">%s</td>', intval( $i ), $escaped_td_value );
				++$i;
			}
			$tbody .= '<tr>' . $td . '</tr>';
		}

		$table = "<table>
			<thead>
				<tr>
					<th class='td0'>№</th>
					<th class='td1'>Session ID</th>
					<th class='td2'>User name</th>
					<th class='td3'>Role</th>
					<th class='td4'>Initiator</th>
					<th class='td5'>User IP</th>
					<th class='td6'>Country</th>
					<th class='td7'>Date start</th>
					<th class='td8'>Date stop</th>
					<th class='td9'>Browser</th>
				</tr>
			</thead>
			<tbody>{$tbody}</tbody>
		</table>";

		$copyright = 'Belarus, Minsk © ' . current_time( 'Y' ) . '. Developer: Oleg Klenitsky';

		if ( ob_get_length() ) {
			ob_clean();
		}

		?>
		<!doctype html>
		<html lang="en">
		<head>
			<meta charset="utf-8" />
			<meta name="viewport" content="width=device-width, initial-scale=1" />
			<title><?php echo esc_html__( 'Report of WP-WebRTC2: call statistics', 'wp-webrtc2' ); ?></title>
			<?php
			wp_register_style( 'webrtc2-report-css', false, array(), '1.7.4' );
			wp_enqueue_style( 'webrtc2-report-css' );

			$custom_css = '
				@page { size: A4 landscape; margin: 10mm 15mm; }
				body { font-family: -apple-system, sans-serif; color: #333; margin: 20px; font-size: 13px; }
				h1 { font-size: 20px; border-bottom: 2px solid #2271b1; padding-bottom: 10px; margin-bottom: 20px; }
				.report-actions { margin-bottom: 20px; }
				.btn-print { background: #2271b1; color: #fff; border: none; padding: 8px 16px; font-weight: 600; border-radius: 4px; cursor: pointer; font-size: 14px; }
				.btn-print:hover { background: #135e96; }
				table { table-layout: fixed; width: 100%; border-collapse: collapse; }
				th { background-color: #f0f0f1; border: 1px solid #dcdcde; padding: 8px; font-weight: 600; text-align: left; }
				td { border: 1px solid #dcdcde; padding: 8px; word-wrap: break-word; vertical-align: top; }
				.td0 { width: 5%; } .td1 { width: 11%; } .td2 { width: 12%; } .td3 { width: 8%; } .td4 { width: 7%; }
				.td5 { width: 11%; } .td6 { width: 13%; } .td7 { width: 10%; } .td8 { width: 10%; } .td9 { width: 13%; }
				tr:nth-child(even) { background-color: #f9f9f9; }
				footer { margin-top: 30px; border-top: 1px solid #dcdcde; padding-top: 10px; font-size: 11px; color: #646970; }
				@media print { .report-actions { display: none; } tr { page-break-inside: avoid; } thead { display: table-header-group; } }
			';
			wp_add_inline_style( 'webrtc2-report-css', $custom_css );
			wp_print_styles( array( 'webrtc2-report-css' ) );
			?>
		</head>
		<body>
			<div class="report-actions">
				<button class="btn-print" onclick="window.print();">🖨️ <?php echo esc_html__( 'Print / Save as PDF', 'wp-webrtc2' ); ?></button>
			</div>
			<h1><?php echo esc_html__( 'Report of WP-WebRTC2: call statistics', 'wp-webrtc2' ); ?> (<?php echo esc_html( current_time( 'mysql' ) ); ?>)</h1>
			<?php
			echo wp_kses(
				$table,
				array(
					'table' => array(),
					'thead' => array(),
					'tbody' => array(),
					'tr'    => array(),
					'th'    => array( 'class' => true ),
					'td'    => array( 'class' => true ),
					'span'  => array( 'style' => true ),
					'br'    => array(),
					'b'     => array(),
				)
			);
			?>
			<footer>
				<img src="<?php echo esc_url( plugins_url( 'doc/img/BY.gif', __FILE__ ) ); ?>" alt="BY">
				<?php echo esc_html( $copyright ); ?>
			</footer>
		</body>
		</html>
		<?php
		exit;
	}

	/**
	 * Override the parent columns method. Defines the columns to use in your listing table.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		$columns = array(
			'cb'         => '<input type="checkbox" />',
			'id'         => __( '№', 'wp-webrtc2' ),
			'session_id' => __( 'Session ID', 'wp-webrtc2' ),
			'user_name'  => __( 'User name', 'wp-webrtc2' ),
			'role'       => __( 'Role', 'wp-webrtc2' ),
			'initiator'  => __( 'Initiator', 'wp-webrtc2' ),
			'user_ip'    => __( 'User IP', 'wp-webrtc2' ),
			'country'    => __( 'Country', 'wp-webrtc2' ),
			'date_start' => __( 'Date start', 'wp-webrtc2' ),
			'date_stop'  => __( 'Date stop', 'wp-webrtc2' ),
			'browser'    => __( 'Browser', 'wp-webrtc2' ),
		);

		return $columns;
	}

	/**
	 * Outputs custom column widths for the call statistics list table.
	 *
	 * @return void
	 */
	public function print_column_styles() {
		$widths = array(
			'cb'         => '2%',
			'id'         => '5%',
			'session_id' => '10%',
			'user_name'  => '12%',
			'role'       => '7%',
			'initiator'  => '7%',
			'user_ip'    => '11%',
			'country'    => '13%',
			'date_start' => '10%',
			'date_stop'  => '10%',
			'browser'    => '13%',
		);

		$css = '';
		foreach ( $widths as $column => $width ) {
			$css .= sprintf(
				'.wp-list-table.call_users .column-%s { width: %s; } ',
				esc_attr( $column ),
				esc_attr( $width )
			);
		}

		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Fills table cells with data in column cb (column 0).
	 *
	 * @param array<string, mixed> $item Content cell of table.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="id[]" value="%d" />',
			absint( $item['id'] )
		);
	}

	/**
	 * Define which columns are hidden.
	 *
	 * @return array<int, string>
	 */
	public function get_hidden_columns() {
		$hidden_cols = array();

		return $hidden_cols;
	}

	/**
	 * Define the sortable columns.
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'id'         => array( 'id', false ),
			'session_id' => array( 'session_id', false ),
			'user_name'  => array( 'user_name', false ),
			'role'       => array( 'role', false ),
			'initiator'  => array( 'initiator', false ),
			'user_ip'    => array( 'user_ip', false ),
			'country'    => array( 'country', false ),
			'date_start' => array( 'date_start', false ),
			'date_stop'  => array( 'date_stop', false ),
			'browser'    => array( 'browser', false ),
		);

		return $sortable_columns;
	}

	/**
	 * Define what data to show on each column of the table.
	 *
	 * @param array<string, mixed> $item        Data.
	 * @param string               $column_name Current column name.
	 *
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		WP_Filesystem();
		global $wp_filesystem;

		switch ( $column_name ) {
			case 'user_name':
				$login = explode( ' ', (string) $item[ $column_name ] );
				if ( username_exists( $login[0] ) ) {
					$host_id_data   = get_user_by( 'login', $login[0] );
					$host_id_avatar = $host_id_data ? get_avatar( $host_id_data->ID, 20 ) : '';
					return $host_id_avatar . esc_html( $item[ $column_name ] );
				} else {
					return esc_html( $item[ $column_name ] );
				}

			case 'country':
				$plugin_dir = plugin_dir_path( __FILE__ );
				$dir_flags  = $wp_filesystem->find_folder( $plugin_dir . 'images/flags/' );
				$data       = explode( '<br>', (string) $item[ $column_name ] );
				$flag_code  = sanitize_file_name( $data[0] );
				$file       = trailingslashit( $dir_flags ) . $flag_code . '.gif';

				if ( '' !== $flag_code && $wp_filesystem->exists( $file ) ) {
					$path_img = plugins_url( 'images/flags/' . $flag_code . '.gif', __FILE__ );
					$img_flag = '<img src="' . esc_url( $path_img ) . '" alt="' . esc_attr( $flag_code ) . '" /> ';
				} else {
					$img_flag = '';
				}

				return $img_flag . wp_kses( $item[ $column_name ], array( 'br' => array() ) );

			case 'initiator':
				if ( 1 === (int) $item[ $column_name ] ) {
					return 'yes';
				}
				if ( 0 === (int) $item[ $column_name ] ) {
					return 'no';
				}
				return '';

			case 'id':
			case 'session_id':
			case 'role':
			case 'user_ip':
			case 'browser':
				return esc_html( $item[ $column_name ] );

			case 'date_start':
			case 'date_stop':
				if ( '' !== $item[ $column_name ] ) {
					return esc_html( $item[ $column_name ] );
				} else {
					return '';
				}

			default:
				return '';
		}
	}
}
