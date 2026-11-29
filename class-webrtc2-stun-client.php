<?php
/**
 * Description: Creates client of stun server.
 *
 * PHP version 8.0+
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
 * Creates client of STUN server (RFC 5389 / RFC 3489 compatible).
 */
class WebRTC2_Stun_Client {
	/**
	 * STUN Magic Cookie (RFC 5389).
	 */
	private const MAGIC_COOKIE = 0x2112A442;

	/**
	 * STUN Message Types.
	 */
	private const BINDING_REQUEST  = 0x0001;
	private const BINDING_RESPONSE = 0x0101;

	/**
	 * STUN Attribute Types.
	 */
	private const ATTR_MAPPED_ADDRESS     = 0x0001;
	private const ATTR_XOR_MAPPED_ADDRESS = 0x0020;

	/**
	 * UDP socket instance.
	 *
	 * @var Socket|resource|false|null
	 */
	private $socket = null;

	/**
	 * Database record ID of the STUN server.
	 *
	 * @var int
	 */
	private int $stun_id = 0;

	/**
	 * IPv4 address of the STUN server.
	 *
	 * @var string
	 */
	private string $stun_ip = '';

	/**
	 * UDP port of the STUN server.
	 *
	 * @var int
	 */
	private int $stun_port = 3478;

	/**
	 * Last socket or protocol error description.
	 *
	 * @var string
	 */
	private static string $stun_err = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$stun_err = '';
	}

	/**
	 * Returns last error message.
	 *
	 * @return string
	 */
	public static function get_error(): string {
		return self::$stun_err;
	}

	/**
	 * Sets target STUN server parameters.
	 *
	 * @param int|string $id   Server record ID.
	 * @param string     $ip   Server IPv4 address.
	 * @param int|string $port Server UDP port.
	 * @return void
	 */
	public function set_server_addr( $id, string $ip, $port ): void {
		$this->stun_id   = (int) $id;
		$this->stun_ip   = $ip;
		$this->stun_port = (int) $port;
	}

	/**
	 * Creates non-blocking UDP socket.
	 *
	 * @return bool True on success, false on failure.
	 */
	public function create_socket(): bool {
		if ( ! function_exists( 'socket_create' ) ) {
			self::$stun_err = 'PHP sockets extension is not enabled.';
			return false;
		}

		$this->socket = @socket_create( AF_INET, SOCK_DGRAM, SOL_UDP );

		if ( false === $this->socket ) {
			$err_code       = socket_last_error();
			self::$stun_err = '(Item id=' . $this->stun_id . '), socket_create error=' . $err_code . ', ' . socket_strerror( $err_code );
			return false;
		}

		socket_set_nonblock( $this->socket );
		return true;
	}

	/**
	 * Closes UDP socket safely.
	 *
	 * @return void
	 */
	public function close_socket(): void {
		if ( null !== $this->socket && false !== $this->socket ) {
			@socket_close( $this->socket );
			$this->socket = null;
		}
	}

	/**
	 * Sends STUN Binding Request and parses mapped public IP and port.
	 *
	 * @param int $timeout_sec Timeout in seconds.
	 * @return array{ip: string, port: int|string, date_check: int, time_delay: int|string}
	 */
	public function get_public_ip( int $timeout_sec = 3 ): array {
		$start_time = time();

		if ( null === $this->socket || false === $this->socket ) {
			return $this->build_error_response( 'error_socket', $start_time );
		}

		// Generate 96-bit (12 bytes) random Transaction ID per RFC 5389.
		try {
			$transaction_id = random_bytes( 12 );
		} catch ( Exception $e ) {
			$transaction_id = pack( 'N3', wp_rand(), wp_rand(), wp_rand() );
		}

		// Header: 2 bytes Type + 2 bytes Length (0) + 4 bytes Magic Cookie + 12 bytes Transaction ID.
		$msg = pack( 'nnN', self::BINDING_REQUEST, 0, self::MAGIC_COOKIE ) . $transaction_id;

		$start_ns   = hrtime( true );
		$bytes_sent = @socket_sendto( $this->socket, $msg, strlen( $msg ), 0, $this->stun_ip, $this->stun_port );

		if ( false === $bytes_sent ) {
			$err_code       = socket_last_error( $this->socket );
			self::$stun_err = '(Item id=' . $this->stun_id . '), code error=' . $err_code . ', ' . socket_strerror( $err_code );
			socket_clear_error( $this->socket );
			return $this->build_error_response( 'error_send', $start_time );
		}

		$deadline_ns = $start_ns + ( $timeout_sec * 1_000_000_000 );
		$data        = null;

		while ( true ) {
			$remaining_ns = $deadline_ns - hrtime( true );
			if ( $remaining_ns <= 0 ) {
				break;
			}

			$sec  = intdiv( $remaining_ns, 1_000_000_000 );
			$usec = intdiv( $remaining_ns % 1_000_000_000, 1_000 );

			$read   = array( $this->socket );
			$write  = null;
			$except = null;

			$ready = @socket_select( $read, $write, $except, $sec, $usec );

			if ( false === $ready ) {
				$err_code       = socket_last_error( $this->socket );
				self::$stun_err = '(Item id=' . $this->stun_id . '), code error=' . $err_code . ', ' . socket_strerror( $err_code );
				socket_clear_error( $this->socket );
				break;
			}

			if ( 0 === $ready ) {
				// Timeout reached.
				break;
			}

			$buffer      = '';
			$remote_ip   = '';
			$remote_port = 0;
			$count_bytes = @socket_recvfrom( $this->socket, $buffer, 4096, 0, $remote_ip, $remote_port );

			if ( false === $count_bytes || strlen( $buffer ) < 20 ) {
				continue;
			}

			$header   = unpack( 'nmsg/nlen/Ncookie', substr( $buffer, 0, 8 ) );
			$resp_tid = substr( $buffer, 8, 12 );

			if (
				false === $header ||
				self::BINDING_RESPONSE !== $header['msg'] ||
				$transaction_id !== $resp_tid ||
				( strlen( $buffer ) - 20 ) !== $header['len']
			) {
				continue;
			}

			$data = $buffer;
			break;
		}

		if ( null === $data ) {
			return $this->build_error_response( 'error4', $start_time );
		}

		$time_delay_ms = (int) round( ( hrtime( true ) - $start_ns ) / 1_000_000 );
		$parsed        = $this->parse_attributes( substr( $data, 20 ) );

		if ( null === $parsed ) {
			return $this->build_error_response( 'error0', $start_time );
		}

		if ( isset( $parsed['error'] ) ) {
			return $this->build_error_response( $parsed['error'], $start_time );
		}

		return array(
			'ip'         => $parsed['ip'],
			'port'       => $parsed['port'],
			'date_check' => $start_time,
			'time_delay' => $time_delay_ms,
		);
	}

	/**
	 * Parses STUN response attributes to extract MAPPED-ADDRESS or XOR-MAPPED-ADDRESS.
	 *
	 * @param string $payload Binary attributes payload after the 20-byte STUN header.
	 * @return array{ip?: string, port?: int, error?: string}|null
	 */
	private function parse_attributes( string $payload ): ?array {
		$offset      = 0;
		$total_len   = strlen( $payload );
		$mapped_addr = null;

		while ( $offset + 4 <= $total_len ) {
			$attr_header = unpack( 'ntag/nlen', substr( $payload, $offset, 4 ) );
			if ( false === $attr_header ) {
				return array( 'error' => 'error1' );
			}

			$tag = $attr_header['tag'];
			$len = $attr_header['len'];

			$offset += 4;

			if ( $offset + $len > $total_len ) {
				return array( 'error' => 'error1' );
			}

			$value = substr( $payload, $offset, $len );

			// STUN attributes are padded to a multiple of 4 bytes (RFC 5389 Section 15).
			$padded_len = ( $len + 3 ) & ~3;
			$offset    += $padded_len;

			if ( self::ATTR_XOR_MAPPED_ADDRESS === $tag ) {
				if ( 8 !== $len ) {
					return array( 'error' => 'error2' );
				}
				$addr = unpack( 'Cfirst/Cfamily/nxport/Nxip', $value );
				if ( false === $addr || 0x01 !== $addr['family'] ) {
					return array( 'error' => 'error3' );
				}

				$port = $addr['xport'] ^ ( self::MAGIC_COOKIE >> 16 );
				$ip   = long2ip( $addr['xip'] ^ self::MAGIC_COOKIE );

				if ( false !== $ip ) {
					// XOR-MAPPED-ADDRESS is preferred in RFC 5389; return immediately.
					return array(
						'ip'   => $ip,
						'port' => $port,
					);
				}
			} elseif ( self::ATTR_MAPPED_ADDRESS === $tag ) {
				if ( 8 !== $len ) {
					return array( 'error' => 'error2' );
				}
				$addr = unpack( 'Cfirst/Cfamily/nport/Nip', $value );
				if ( false === $addr || 0x01 !== $addr['family'] ) {
					return array( 'error' => 'error3' );
				}

				$ip = long2ip( $addr['ip'] );
				if ( false !== $ip ) {
					$mapped_addr = array(
						'ip'   => $ip,
						'port' => $addr['port'],
					);
				}
			}
		}

		return $mapped_addr;
	}

	/**
	 * Builds standardized error response array matching table renderer expectations.
	 *
	 * @param string $error_code Error code label.
	 * @param int    $start_time Unix timestamp of check start.
	 * @return array{ip: string, port: string, date_check: int, time_delay: string}
	 */
	private function build_error_response( string $error_code, int $start_time ): array {
		return array(
			'ip'         => "<span style='color:red;'>failed</span>",
			'port'       => "<span style='color:red;'>" . esc_html( $error_code ) . '</span>',
			'date_check' => $start_time,
			'time_delay' => '',
		);
	}
}
