<?php

namespace Dev4Press\Plugin\CoreActivity\Log;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WhoIs {
	private function __construct() {
	}

	/** @deprecated 3.0 Use self::i() instead. */
	public static function instance() : static {
		return static::i();
	}

	public static function i() : static {
		static $instance = null;

		if ( ! isset( $instance ) ) {
			$instance = new WhoIs();
		}

		return $instance;
	}

	public function get( $ip ) : string {
		$result = $this->get_from_server( 'whois.iana.org', $ip );

		preg_match( '/whois:\s*([\w.]*)/si', $result, $output );

		if ( ! empty( $output ) ) {
			$server = $output[1];

			return $this->get_from_server( $server, $ip );
		}

		return $result;
	}

	private function get_from_server( $server, $ip ) : string {
		$result = '';
		$server = trim( $server );

		if ( ! empty( $server ) ) {
			$f = fsockopen( $server, 43, $err_no, $err_str, 10 );

			if ( $f ) {
				fputs( $f, $ip . PHP_EOL );

				stream_set_blocking( $f, true );
				stream_set_timeout( $f, 5 );
				$deadline = microtime( true ) + 10;
				$max_size = 1024 * 1024;

				while ( ! feof( $f ) && strlen( $result ) < $max_size && microtime( true ) < $deadline ) {
					$remaining = max( 1, (int) ceil( $deadline - microtime( true ) ) );
					stream_set_timeout( $f, min( 5, $remaining ) );
					$chunk = fread( $f, min( 8192, $max_size - strlen( $result ) ) );
					$status = stream_get_meta_data( $f );
					if ( $chunk === false || $chunk === '' || $status['timed_out'] ) {
						break;
					}
					$result .= $chunk;
				}

				fclose( $f );
			}
		}

		return $result;
	}
}
