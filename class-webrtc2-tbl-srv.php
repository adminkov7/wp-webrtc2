<?php
/**
 * Description: Creating a table of stun servers in the admin panel.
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
class WebRTC2_Tbl_Srv extends WP_List_Table {
	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'plural'   => 'stun_servers',
				'singular' => 'stun_server',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Renders extra controls (filter radio buttons) in the top table navigation.
	 *
	 * @param string $which The location of the extra table nav markup: 'top' or 'bottom'.
	 * @return void
	 */
	public function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		global $wpdb;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_filter = isset( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : 'srv_all';

		// Fetch all counts in a single query instead of 4 separate queries.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$counts = $wpdb->get_row(
			"SELECT
				COUNT(*) AS srv_all,
				SUM( CASE WHEN time_delay != '' AND response NOT LIKE '%failed%' THEN 1 ELSE 0 END ) AS srv_live,
				SUM( CASE WHEN response LIKE '%failed%' THEN 1 ELSE 0 END ) AS srv_failed,
				SUM( CASE WHEN country = '' THEN 1 ELSE 0 END ) AS srv_undefined
			FROM {$wpdb->prefix}webrtc2_stun_servers",
			ARRAY_A
		);

		$filters = array(
			'srv_all'       => array(
				'label' => __( 'All servers', 'wp-webrtc2' ),
				'count' => isset( $counts['srv_all'] ) ? (int) $counts['srv_all'] : 0,
				'style' => 'margin-left:80px;',
			),
			'srv_live'      => array(
				'label' => __( 'Live servers', 'wp-webrtc2' ),
				'count' => isset( $counts['srv_live'] ) ? (int) $counts['srv_live'] : 0,
				'style' => 'margin-left:20px;',
			),
			'srv_failed'    => array(
				'label' => __( 'Failed servers', 'wp-webrtc2' ),
				'count' => isset( $counts['srv_failed'] ) ? (int) $counts['srv_failed'] : 0,
				'style' => 'margin-left:20px;',
			),
			'srv_undefined' => array(
				'label' => __( 'Undefined', 'wp-webrtc2' ),
				'count' => isset( $counts['srv_undefined'] ) ? (int) $counts['srv_undefined'] : 0,
				'style' => 'margin-left:20px;',
			),
		);

		if ( ! array_key_exists( $current_filter, $filters ) ) {
			$current_filter = 'srv_all';
		}

		foreach ( $filters as $id => $item ) {
			printf(
				'<input id="%1$s" name="result" type="radio" style="%2$s" %3$s onclick="stun_srv(this.id)">' .
				'<label for="%1$s" style="cursor:pointer;"> %4$s (%5$d)</label>',
				esc_attr( $id ),
				esc_attr( $item['style'] ),
				checked( $current_filter, $id, false ),
				esc_html( $item['label'] ),
				esc_html( $item['count'] )
			);
		}
	}

	/**
	 * [no_items description]
	 */
	public function no_items() {
		$prm_search = get_option( 'webrtc2_search_srv' );
		if ( '' === $prm_search ) {
			echo esc_html__( 'No items found.', 'wp-webrtc2' );
		} else {
			echo esc_html__( 'No results were found for this filter value:', 'wp-webrtc2' ) . ' <b>' . esc_html( $prm_search ) . '</b>';
			update_option( 'webrtc2_search_srv', '' );
		}
	}

	/**
	 * Prepare the items for the table to process
	 */
	public function prepare_items() {
		if ( ! empty( $_POST ) ) {
			$nonce  = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
			$action = 'bulk-' . $this->_args['plural'];

			if ( ! wp_verify_nonce( $nonce, $action ) ) {
				wp_die( esc_html__( 'class-webrtc2-tbl-srv::prepare_items() Security check failed.', 'wp-webrtc2' ) );
			}
		}

		// default...
		$data = $this->webrtc2_table_data();
		$this->process_bulk_action();

		if ( isset( $_POST['s'] ) ) {
			$search_query = sanitize_text_field( wp_unslash( $_POST['s'] ) );

			if ( '' !== $search_query ) {
				// search...
				update_option( 'webrtc2_search_srv', $search_query );
				$data = $this->webrtc2_table_data( $search_query );
			} else {
				// reset search...
				update_option( 'webrtc2_search_srv', '' );
				$data = $this->webrtc2_table_data();
			}
		} elseif ( '' !== get_option( 'webrtc2_search_srv', '' ) ) {
			// paged into search...
			$data = $this->webrtc2_table_data( get_option( 'webrtc2_search_srv' ) );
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
	 * Get the table data.
	 *
	 * @param string $search Search query.
	 * @return array<int, array<string, mixed>>
	 */
	private function webrtc2_table_data( $search = '' ) {
		global $wpdb;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$result_srv  = isset( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : 'srv_all';
		$table_name  = $wpdb->prefix . 'webrtc2_stun_servers';
		$like_failed = '%' . $wpdb->esc_like( 'failed' ) . '%';
		$like_search = '%' . $wpdb->esc_like( $search ) . '%';

		if ( ! empty( $search ) ) {
			switch ( $result_srv ) {
				case 'srv_live':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `time_delay` != %s AND `response` NOT LIKE %s AND ( `timezone` LIKE %s OR `server_name` LIKE %s OR `ip_address` LIKE %s )',
							$table_name,
							'',
							$like_failed,
							$like_search,
							$like_search,
							$like_search
						),
						ARRAY_A
					);
					break;

				case 'srv_failed':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `response` LIKE %s AND ( `timezone` LIKE %s OR `server_name` LIKE %s OR `ip_address` LIKE %s )',
							$table_name,
							$like_failed,
							$like_search,
							$like_search,
							$like_search
						),
						ARRAY_A
					);
					break;

				case 'srv_undefined':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `country` = %s AND ( `timezone` LIKE %s OR `server_name` LIKE %s OR `ip_address` LIKE %s )',
							$table_name,
							'',
							$like_search,
							$like_search,
							$like_search
						),
						ARRAY_A
					);
					break;

				case 'srv_all':
				default:
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `timezone` LIKE %s OR `server_name` LIKE %s OR `ip_address` LIKE %s',
							$table_name,
							$like_search,
							$like_search,
							$like_search
						),
						ARRAY_A
					);
					break;
			}
		} else {
			switch ( $result_srv ) {
				case 'srv_live':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `time_delay` != %s AND `response` NOT LIKE %s',
							$table_name,
							'',
							$like_failed
						),
						ARRAY_A
					);
					break;

				case 'srv_failed':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `response` LIKE %s',
							$table_name,
							$like_failed
						),
						ARRAY_A
					);
					break;

				case 'srv_undefined':
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i WHERE `country` = %s',
							$table_name,
							''
						),
						ARRAY_A
					);
					break;

				case 'srv_all':
				default:
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->get_results(
						$wpdb->prepare(
							'SELECT * FROM %i',
							$table_name
						),
						ARRAY_A
					);
					break;
			}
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
			'update' => __( 'Update', 'wp-webrtc2' ),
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
				wp_die( esc_html__( 'class-webrtc2-tbl-srv: Security check failed.', 'wp-webrtc2' ) );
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
						"DELETE FROM {$wpdb->prefix}webrtc2_stun_servers WHERE `id` IN ($placeholders)",
						$ids
					)
				);
				break;

			case 'report':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->get_results(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						"SELECT * FROM {$wpdb->prefix}webrtc2_stun_servers WHERE `id` IN ($placeholders)",
						$ids
					),
					ARRAY_A
				);

				if ( ! empty( $result ) ) {
					$report_token = md5( wp_json_encode( $ids ) . wp_rand() );
					set_transient( 'webrtc2_report_stun_' . $report_token, $result, 5 * MINUTE_IN_SECONDS );

					$report_url = add_query_arg(
						array(
							'action'    => 'webrtc2_generate_report_stun',
							'report_id' => $report_token,
							'_wpnonce'  => wp_create_nonce( 'webrtc2_report_stun_action' ),
						),
						admin_url( 'admin-post.php' )
					);

					echo '<script>window.open(' . wp_json_encode( esc_url_raw( $report_url ) ) . ', "_blank");</script>';
				}
				break;

			case 'update':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->get_results(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						"SELECT * FROM {$wpdb->prefix}webrtc2_stun_servers WHERE `id` IN ($placeholders)",
						$ids
					),
					ARRAY_A
				);

				if ( ! empty( $result ) ) {
					$this->webrtc2_update_tbl( $result, 'manually' );
				}
				break;
		}
	}

	/**
	 * Update fields of tbl webrtc2_stun_servers.
	 *
	 * @param array<int, array<string, mixed>> $result Selected records of tbl.
	 * @param string                           $repeat Update mode ('auto', 'manually', or 'no').
	 * @return void
	 */
	public function webrtc2_update_tbl( $result, $repeat ) {
		global $wpdb;

		$val           = get_option( 'webrtc2_main_settings' );
		$whois_service = isset( $val['whois_service'] ) ? sanitize_text_field( $val['whois_service'] ) : 'none';
		$table_name    = $wpdb->prefix . 'webrtc2_stun_servers';
		$stun_client   = new WebRTC2_Stun_Client();
		$tz            = wp_timezone();

		foreach ( $result as $record ) {
			$record_id     = absint( $record['id'] );
			$response_prev = isset( $record['response'] ) ? (string) $record['response'] : '';

			$arr = webrtc2_who_is( $record['server_name'], $whois_service );

			// A necessary pause, otherwise the WHO-IS service will choke.
			usleep( 360000 );

			$is_valid_ipv4 = ! empty( $arr['ip_address'] ) && false !== filter_var( $arr['ip_address'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 );

			if ( $is_valid_ipv4 ) {
				$stun_client->create_socket();
				try {
					$stun_client->set_server_addr( $record_id, $arr['ip_address'], (int) $record['port'] );
					$response = $stun_client->get_public_ip();
				} finally {
					$stun_client->close_socket();
				}

				$response_add = $response['ip'] . ': ' . $response['port'];

				if ( 'no' !== $repeat ) {
					$response_add .= '<br>repeat: ' . esc_html( $repeat );
				}

				// If both current and previous checks failed, accumulate failed days.
				if ( str_contains( (string) $response['ip'], 'failed' ) && str_contains( $response_prev, 'failed' ) ) {
					$prev_failed_days = 1;
					if ( preg_match( '/failed days:\s*(\d+)/', $response_prev, $matches ) ) {
						$prev_failed_days = max( 1, (int) $matches[1] );
					}

					$failed_days = 0;
					if ( ! empty( $record['check_date'] ) ) {
						try {
							$date1       = ( new DateTimeImmutable( $record['check_date'], $tz ) )->setTime( 0, 0 );
							$date2       = ( new DateTimeImmutable( 'now', $tz ) )->setTime( 0, 0 );
							$failed_days = (int) $date1->diff( $date2 )->days;
						} catch ( Exception $e ) {
							$failed_days = 0;
						}
					}

					$sum_days      = $prev_failed_days + $failed_days;
					$response_add .= '<br>failed days: ' . $sum_days;
				}

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table_name,
					array(
						'ip_address' => $arr['ip_address'],
						'provider'   => isset( $arr['provider'] ) ? $arr['provider'] : '',
						'country'    => isset( $arr['country'] ) ? $arr['country'] : '',
						'timezone'   => isset( $arr['timezone'] ) ? $arr['timezone'] : '',
						'check_date' => current_time( 'mysql' ),
						'response'   => $response_add,
						'time_delay' => $response['time_delay'],
					),
					array( 'id' => $record_id ),
					array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
					array( '%d' )
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table_name,
					array(
						'ip_address' => "<span style='color:red;'>failed</span>",
						'provider'   => "<span style='color:red;'>failed</span>",
						'country'    => "<span style='color:red;'>failed</span>",
						'timezone'   => "<span style='color:red;'>failed</span>",
						'check_date' => current_time( 'mysql' ),
						'response'   => '',
						'time_delay' => '',
					),
					array( 'id' => $record_id ),
					array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
					array( '%d' )
				);
			}
		}
	}

	/**
	 * Compiles STUN servers entries on the fly to output a horizontal A4 layout optimized for print or PDF export.
	 *
	 * @return void
	 */
	public function webrtc2_create_report_stun() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-webrtc2' ) );
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'webrtc2_report_stun_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-webrtc2' ) );
		}

		$report_token = isset( $_GET['report_id'] ) ? sanitize_key( wp_unslash( $_GET['report_id'] ) ) : '';
		$result       = get_transient( 'webrtc2_report_stun_' . $report_token );

		if ( ! $result || ! is_array( $result ) ) {
			wp_die( esc_html__( 'The report has expired or the data was not found. Please regenerate the report.', 'wp-webrtc2' ) );
		}

		delete_transient( 'webrtc2_report_stun_' . $report_token );

		$allowed_columns = array(
			'id',
			'server_name',
			'port',
			'ip_address',
			'provider',
			'country',
			'timezone',
			'check_date',
			'response',
			'time_delay',
		);

		$tbody = '';

		foreach ( $result as $tr_value ) {
			$row_data = (array) $tr_value;
			$td       = '';
			$i        = 0;

			foreach ( $allowed_columns as $key ) {
				$td_value = isset( $row_data[ $key ] ) ? (string) $row_data[ $key ] : '';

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
					<th class='td1'>Server name</th>
					<th class='td2'>Port</th>
					<th class='td3'>IP address</th>
					<th class='td4'>Provider</th>
					<th class='td5'>Country</th>
					<th class='td6'>Time zone</th>
					<th class='td7'>Check date</th>
					<th class='td8'>Response</th>
					<th class='td9'>Time delay</th>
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
			<title><?php echo esc_html__( 'Report of WP-WebRTC2: stun servers', 'wp-webrtc2' ); ?></title>
			<?php
			wp_register_style( 'webrtc2-report-stun-css', false, array(), '2.0.0' );
			wp_enqueue_style( 'webrtc2-report-stun-css' );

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
				.td0 { width: 5%; } .td1 { width: 15%; } .td2 { width: 6%; } .td3 { width: 11%; } .td4 { width: 11%; }
				.td5 { width: 12%; } .td6 { width: 11%; } .td7 { width: 11%; } .td8 { width: 9%; } .td9 { width: 9%; }
				tr:nth-child(even) { background-color: #f9f9f9; }
				footer { margin-top: 30px; border-top: 1px solid #dcdcde; padding-top: 10px; font-size: 11px; color: #646970; }
				@media print { .report-actions { display: none; } tr { page-break-inside: avoid; } thead { display: table-header-group; } }
			';
			wp_add_inline_style( 'webrtc2-report-stun-css', $custom_css );
			wp_print_styles( array( 'webrtc2-report-stun-css' ) );
			?>
		</head>
		<body>
			<div class="report-actions">
				<button class="btn-print" onclick="window.print();">🖨️ <?php echo esc_html__( 'Print / Save as PDF', 'wp-webrtc2' ); ?></button>
			</div>
			<h1><?php echo esc_html__( 'Report of WP-WebRTC2: stun servers', 'wp-webrtc2' ); ?> (<?php echo esc_html( current_time( 'mysql' ) ); ?>)</h1>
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
			'cb'          => '<input type="checkbox" />',
			'id'          => __( '№', 'wp-webrtc2' ),
			'server_name' => __( 'Server name', 'wp-webrtc2' ),
			'port'        => __( 'Port', 'wp-webrtc2' ),
			'ip_address'  => __( 'IP address', 'wp-webrtc2' ),
			'provider'    => __( 'Provider', 'wp-webrtc2' ),
			'country'     => __( 'Country', 'wp-webrtc2' ),
			'timezone'    => __( 'Time zone', 'wp-webrtc2' ),
			'check_date'  => __( 'Check date', 'wp-webrtc2' ),
			'response'    => __( 'Response', 'wp-webrtc2' ),
			'time_delay'  => __( 'Time delay', 'wp-webrtc2' ),
		);

		return $columns;
	}

	/**
	 * Outputs custom column widths for the STUN servers list table.
	 *
	 * @return void
	 */
	public function print_column_styles() {
		$widths = array(
			'cb'          => '1.5%',
			'id'          => '5%',
			'server_name' => '12%',
			'port'        => '6%',
			'ip_address'  => '10%',
			'provider'    => '12%',
			'country'     => '11%',
			'timezone'    => '12%',
			'check_date'  => '10%',
			'response'    => '11%',
			'time_delay'  => '9%',
		);

		$css = '';
		foreach ( $widths as $column => $width ) {
			$css .= sprintf(
				'.wp-list-table.stun_servers .column-%s { width: %s; } ',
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
	 * @return Array
	 */
	public function get_hidden_columns() {
		$hidden_cols = array();

		return $hidden_cols;
	}

	/**
	 * Define the sortable columns
	 *
	 * @return Array
	 */
	public function get_sortable_columns() {
		$sortable_columns = array(
			'id'          => array( 'id', true ),
			'server_name' => array( 'server_name', true ),
			'port'        => array( 'port', true ),
			'ip_address'  => array( 'ip_address', true ),
			'provider'    => array( 'provider', true ),
			'country'     => array( 'country', true ),
			'timezone'    => array( 'timezone', true ),
			'check_date'  => array( 'check_date', true ),
			'response'    => array( 'response', true ),
			'time_delay'  => array( 'time_delay', true ),
		);
		return $sortable_columns;
	}

	/**
	 * Define what data to show on each column of the table.
	 *
	 * @param  array<string, mixed> $item        Data.
	 * @param  string               $column_name Current column name.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		global $wp_filesystem;

		switch ( $column_name ) {
			case 'id':
			case 'server_name':
			case 'port':
			case 'ip_address':
			case 'provider':
			case 'timezone':
			case 'check_date':
			case 'response':
				return wp_kses(
					(string) $item[ $column_name ],
					array(
						'span' => array( 'style' => true ),
						'br'   => array(),
					)
				);

			case 'country':
				$val = (string) $item[ $column_name ];
				if ( false !== strpos( $val, 'failed' ) ) {
					return wp_kses(
						$val,
						array(
							'span' => array( 'style' => true ),
						)
					);
				}

				$plugin_dir = plugin_dir_path( __FILE__ );
				$dir_flags  = $wp_filesystem->find_folder( $plugin_dir . 'images/flags/' );
				$data       = explode( '<br>', $val );
				$code       = isset( $data[0] ) ? trim( $data[0] ) : '';
				$file       = trailingslashit( $dir_flags ) . $code . '.gif';

				if ( '' !== $code && '' !== $dir_flags && $wp_filesystem->exists( $file ) ) {
					$path_img = set_url_scheme( plugins_url( '/images/flags/', __FILE__ ), 'https' ) . $code . '.gif';
					$img_flag = '<img src="' . esc_url( $path_img ) . '" alt="' . esc_attr( $code ) . '"> ';
				} else {
					$img_flag = '';
				}

				return $img_flag . wp_kses( $val, array( 'br' => array() ) );

			case 'time_delay':
				if ( '' !== $item[ $column_name ] ) {
					return esc_html( $item[ $column_name ] . ' msec' );
				}
				return '';

			default:
				return '';
		}
	}
}
