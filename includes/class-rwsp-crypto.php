<?php
/**
 * Credential encryption, secret masking, and atomic DB-backed mutex locking.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Crypto {

	/**
	 * Encrypt an associative array into an opaque string using WordPress secure_auth salt.
	 *
	 * @param array<string, mixed> $data Plain credential array.
	 */
	public static function encrypt_array( array $data ): string {
		$json = wp_json_encode( $data );
		if ( ! is_string( $json ) ) {
			return '';
		}
		return self::encrypt_string( $json );
	}

	/**
	 * Decrypt an encrypted JSON string back to an associative array.
	 *
	 * @return array<string, mixed>
	 */
	public static function decrypt_array( string $encoded ): array {
		if ( '' === $encoded ) {
			return array();
		}

		$plain   = self::decrypt_string( $encoded );
		$decoded = json_decode( $plain, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Encrypt a plain string using AES-256-CBC.
	 */
	public static function encrypt_string( string $plain ): string {
		if ( '' === $plain ) {
			return '';
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encoding serialized credentials when OpenSSL is unavailable.
			return 'b64:' . base64_encode( $plain );
		}

		$key    = substr( hash( 'sha256', wp_salt( 'secure_auth' ), true ), 0, 32 );
		$iv_len = openssl_cipher_iv_length( 'AES-256-CBC' );
		if ( ! is_int( $iv_len ) || $iv_len <= 0 ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Fallback encoding when cipher IV length cannot be determined.
			return 'b64:' . base64_encode( $plain );
		}

		try {
			$iv = random_bytes( $iv_len );
		} catch ( \Throwable $e ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Fallback encoding when CSPRNG is unavailable.
			return 'b64:' . base64_encode( $plain );
		}

		$cipher = openssl_encrypt( $plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Fallback encoding when OpenSSL encryption fails.
			return 'b64:' . base64_encode( $plain );
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Encoding binary IV + AES-256-CBC ciphertext for safe DB storage.
		return 'enc:' . base64_encode( $iv . $cipher );
	}

	/**
	 * Decrypt an AES-256-CBC (or fallback base64) encoded string.
	 */
	public static function decrypt_string( string $encoded ): string {
		if ( '' === $encoded ) {
			return '';
		}

		if ( 0 === strpos( $encoded, 'b64:' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding fallback credential storage payload.
			$raw = base64_decode( substr( $encoded, 4 ), true );
			return false !== $raw ? $raw : '';
		}

		if ( 0 === strpos( $encoded, 'enc:' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding binary IV + AES-256-CBC ciphertext from DB storage.
			$raw = base64_decode( substr( $encoded, 4 ), true );
			if ( false === $raw || ! function_exists( 'openssl_decrypt' ) ) {
				return '';
			}

			$key    = substr( hash( 'sha256', wp_salt( 'secure_auth' ), true ), 0, 32 );
			$iv_len = openssl_cipher_iv_length( 'AES-256-CBC' );
			if ( ! is_int( $iv_len ) || strlen( $raw ) <= $iv_len ) {
				return '';
			}

			$iv     = substr( $raw, 0, $iv_len );
			$cipher = substr( $raw, $iv_len );
			$out    = openssl_decrypt( $cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
			return false !== $out ? $out : '';
		}

		// Legacy plain JSON fallback.
		return $encoded;
	}

	/**
	 * Mask a secret string for safe UI display.
	 */
	public static function mask_secret( string $secret ): string {
		$secret = trim( $secret );
		$len    = strlen( $secret );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 8 ) {
			return str_repeat( '*', $len );
		}
		return substr( $secret, 0, 4 ) . str_repeat( '*', min( 12, $len - 8 ) ) . substr( $secret, -4 );
	}

	/**
	 * Redact sensitive keys recursively before writing payloads/responses to logs.
	 *
	 * @param mixed $data Arbitrary payload data.
	 * @return mixed
	 */
	public static function redact_for_log( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		$sensitive = array(
			'access_token',
			'refresh_token',
			'api_key',
			'secret',
			'secret_key',
			'client_secret',
			'bot_token',
			'password',
			'app_password',
			'oauth_token',
			'oauth_token_secret',
			'admin_api_key',
			'integration_token',
			'authorization',
			'license_key',
		);

		$clean = array();
		foreach ( $data as $k => $v ) {
			$lk = strtolower( (string) $k );
			$is_secret = false;
			foreach ( $sensitive as $needle ) {
				if ( false !== strpos( $lk, $needle ) ) {
					$is_secret = true;
					break;
				}
			}

			if ( $is_secret ) {
				$clean[ $k ] = '[REDACTED]';
			} elseif ( is_array( $v ) ) {
				$clean[ $k ] = self::redact_for_log( $v );
			} else {
				$clean[ $k ] = $v;
			}
		}

		return $clean;
	}

	/**
	 * Acquire an atomic MySQL option-level mutex lock with stale lock cleanup.
	 */
	public static function acquire_lock( string $lock_name, int $ttl_seconds = 35, int $wait_seconds = 25 ): bool {
		global $wpdb;

		$option_name = '_rwsp_lock_' . sanitize_key( $lock_name );
		$deadline    = microtime( true ) + max( 0, $wait_seconds );

		while ( true ) {
			$now        = time();
			$expires_at = (string) ( $now + $ttl_seconds );

			if ( isset( $wpdb ) && $wpdb instanceof wpdb && ! empty( $wpdb->options ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
						$option_name,
						$now
					)
				);

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$inserted = (int) $wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
						$option_name,
						$expires_at
					)
				);

				if ( 1 === $inserted ) {
					return true;
				}
			} elseif ( false === get_transient( $option_name ) ) {
				set_transient( $option_name, $expires_at, $ttl_seconds );
				return true;
			}

			if ( microtime( true ) >= $deadline ) {
				return false;
			}

			usleep( 200000 );
		}
	}

	/**
	 * Release a previously acquired mutex lock.
	 */
	public static function release_lock( string $lock_name ): void {
		global $wpdb;

		$option_name = '_rwsp_lock_' . sanitize_key( $lock_name );
		if ( isset( $wpdb ) && $wpdb instanceof wpdb && ! empty( $wpdb->options ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( $wpdb->options, array( 'option_name' => $option_name ), array( '%s' ) );
		} else {
			delete_transient( $option_name );
		}
	}
}
