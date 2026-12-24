<?php
/**
 * Accounts & Channels storage manager backed by custom DB tables and atomic locks.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Accounts {

	/**
	 * Hydrate an account DB row (decodes encrypted credentials and meta JSON).
	 *
	 * @param array<string, mixed>|null $row Raw DB row.
	 * @return array<string, mixed>|null
	 */
	private static function hydrate_account( ?array $row ): ?array {
		if ( ! is_array( $row ) || empty( $row['id'] ) ) {
			return null;
		}
		$row['id']               = (int) $row['id'];
		$row['token_expires_at'] = (int) ( $row['token_expires_at'] ?? 0 );
		$row['credentials']      = RWSP_Crypto::decrypt_array( (string) ( $row['credentials_enc'] ?? '' ) );
		$meta                    = json_decode( (string) ( $row['meta_json'] ?? '' ), true );
		$row['meta']             = is_array( $meta ) ? $meta : array();
		return $row;
	}

	/**
	 * Hydrate a channel DB row.
	 *
	 * @param array<string, mixed>|null $row Raw DB row.
	 * @return array<string, mixed>|null
	 */
	private static function hydrate_channel( ?array $row ): ?array {
		if ( ! is_array( $row ) || empty( $row['id'] ) ) {
			return null;
		}
		$row['id']         = (int) $row['id'];
		$row['account_id'] = (int) $row['account_id'];
		$row['is_active']  = ! empty( $row['is_active'] );
		$meta              = json_decode( (string) ( $row['meta_json'] ?? '' ), true );
		$row['meta']       = is_array( $meta ) ? $meta : array();
		return $row;
	}

	/**
	 * List all connected accounts (optionally filtered by provider).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all( string $provider = '' ): array {
		global $wpdb;

		$table = RWSP_DB::accounts_table();
		if ( '' !== $provider ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare( 'SELECT * FROM %i WHERE provider = %s ORDER BY id ASC', $table, sanitize_key( $provider ) ),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare( 'SELECT * FROM %i ORDER BY provider ASC, id ASC', $table ),
				ARRAY_A
			);
		}

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$hydrated = self::hydrate_account( $row );
				if ( $hydrated ) {
					$out[] = $hydrated;
				}
			}
		}
		return $out;
	}

	/**
	 * Fetch a single account by ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get( int $account_id ): ?array {
		global $wpdb;
		if ( $account_id <= 0 ) {
			return null;
		}
		$table = RWSP_DB::accounts_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $account_id ), ARRAY_A );
		return self::hydrate_account( $row );
	}

	/**
	 * Count existing accounts for a provider.
	 */
	public static function count_by_provider( string $provider ): int {
		global $wpdb;
		$table = RWSP_DB::accounts_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE provider = %s', $table, sanitize_key( $provider ) )
		);
	}

	/**
	 * Create or update an account row safely under a write lock.
	 *
	 * @param array<string, mixed> $data Account attributes (with optional `credentials` and `meta` arrays).
	 */
	public static function save_account( array $data ): int {
		global $wpdb;

		$locked = RWSP_Crypto::acquire_lock( 'accounts_write', 15, 10 );
		try {
			$table = RWSP_DB::accounts_table();
			$now   = current_time( 'mysql' );
			$id    = absint( $data['id'] ?? 0 );

			$record = array(
				'provider'         => sanitize_key( (string) ( $data['provider'] ?? '' ) ),
				'label'            => sanitize_text_field( (string) ( $data['label'] ?? '' ) ),
				'auth_type'        => sanitize_key( (string) ( $data['auth_type'] ?? 'api_key' ) ),
				'remote_user_id'   => sanitize_text_field( (string) ( $data['remote_user_id'] ?? '' ) ),
				'remote_email'     => sanitize_email( (string) ( $data['remote_email'] ?? '' ) ),
				'token_expires_at' => absint( $data['token_expires_at'] ?? 0 ),
				'status'           => sanitize_key( (string) ( $data['status'] ?? 'active' ) ),
				'last_synced_at'   => isset( $data['last_synced_at'] ) ? (string) $data['last_synced_at'] : $now,
				'last_error'       => sanitize_textarea_field( (string) ( $data['last_error'] ?? '' ) ),
				'updated_at'       => $now,
			);

			if ( isset( $data['credentials'] ) && is_array( $data['credentials'] ) ) {
				$record['credentials_enc'] = RWSP_Crypto::encrypt_array( $data['credentials'] );
			}
			if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
				$record['meta_json'] = wp_json_encode( $data['meta'] );
			}

			if ( $id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update( $table, $record, array( 'id' => $id ) );
				return $id;
			}

			$record['created_at'] = $now;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert( $table, $record );
			return (int) $wpdb->insert_id;
		} finally {
			if ( $locked ) {
				RWSP_Crypto::release_lock( 'accounts_write' );
			}
		}
	}

	/**
	 * Atomically update specific fields and/or merge credentials without clobbering concurrent OAuth rotations.
	 *
	 * @param int                  $account_id Account ID.
	 * @param array<string, mixed> $fields     Column updates (optional `credentials_merge` array).
	 */
	public static function update_fields( int $account_id, array $fields ): bool {
		global $wpdb;

		if ( $account_id <= 0 ) {
			return false;
		}

		$locked = RWSP_Crypto::acquire_lock( 'accounts_write', 15, 10 );
		try {
			$existing = self::get( $account_id );
			if ( ! $existing ) {
				return false;
			}

			$update = array( 'updated_at' => current_time( 'mysql' ) );

			if ( isset( $fields['credentials_merge'] ) && is_array( $fields['credentials_merge'] ) ) {
				$merged                    = array_merge( $existing['credentials'], $fields['credentials_merge'] );
				$update['credentials_enc'] = RWSP_Crypto::encrypt_array( $merged );
			} elseif ( isset( $fields['credentials'] ) && is_array( $fields['credentials'] ) ) {
				$update['credentials_enc'] = RWSP_Crypto::encrypt_array( $fields['credentials'] );
			}

			if ( isset( $fields['meta_merge'] ) && is_array( $fields['meta_merge'] ) ) {
				$merged              = array_merge( $existing['meta'], $fields['meta_merge'] );
				$update['meta_json'] = wp_json_encode( $merged );
			} elseif ( isset( $fields['meta'] ) && is_array( $fields['meta'] ) ) {
				$update['meta_json'] = wp_json_encode( $fields['meta'] );
			}

			$allowed = array( 'label', 'auth_type', 'remote_user_id', 'remote_email', 'token_expires_at', 'status', 'last_synced_at', 'last_error' );
			foreach ( $allowed as $col ) {
				if ( array_key_exists( $col, $fields ) ) {
					$update[ $col ] = $fields[ $col ];
				}
			}

			$table = RWSP_DB::accounts_table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return false !== $wpdb->update( $table, $update, array( 'id' => $account_id ) );
		} finally {
			if ( $locked ) {
				RWSP_Crypto::release_lock( 'accounts_write' );
			}
		}
	}

	/**
	 * Connect a new (or update an existing) account via its registered provider and sync its channels.
	 *
	 * @param string               $provider_slug Provider slug.
	 * @param array<string, mixed> $credentials   Submitted credentials.
	 * @param string               $label         Optional custom label.
	 * @param int                  $account_id    Optional existing account ID to update.
	 * @return array{account_id:int, channels_count:int, label:string}|WP_Error
	 */
	public static function connect_via_provider( string $provider_slug, array $credentials, string $label = '', int $account_id = 0 ) {
		$provider = RWSP_Provider_Registry::get( $provider_slug );
		if ( ! $provider ) {
			return new WP_Error( 'unknown_provider', __( 'Selected provider is not registered.', 'royal-post2social' ) );
		}

		$result = $provider->connect( $credentials );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$resolved_label = '' !== trim( $label )
			? sanitize_text_field( $label )
			: (string) ( $result['label'] ?? $provider->get_label() );

		$saved_id = self::save_account(
			array(
				'id'               => $account_id,
				'provider'         => $provider_slug,
				'label'            => $resolved_label,
				'auth_type'        => (string) ( $result['auth_type'] ?? 'api_key' ),
				'credentials'      => is_array( $result['credentials'] ?? null ) ? $result['credentials'] : $credentials,
				'remote_user_id'   => (string) ( $result['remote_user_id'] ?? '' ),
				'remote_email'     => (string) ( $result['remote_email'] ?? '' ),
				'meta'             => is_array( $result['meta'] ?? null ) ? $result['meta'] : array(),
				'token_expires_at' => absint( $result['token_expires_at'] ?? 0 ),
				'status'           => 'active',
				'last_synced_at'   => current_time( 'mysql' ),
				'last_error'       => '',
			)
		);

		$channels_res = self::sync_account_channels( $saved_id );
		if ( is_wp_error( $channels_res ) ) {
			return $channels_res;
		}

		return array(
			'account_id'     => $saved_id,
			'channels_count' => count( $channels_res ),
			'label'          => $resolved_label,
		);
	}

	/**
	 * Sync channels for an account from its provider and upsert into wp_rwsp_channels.
	 *
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public static function sync_account_channels( int $account_id ) {
		global $wpdb;

		$account = self::get( $account_id );
		if ( ! $account ) {
			return new WP_Error( 'account_not_found', __( 'Account not found.', 'royal-post2social' ) );
		}

		$provider = RWSP_Provider_Registry::get( (string) $account['provider'] );
		if ( ! $provider ) {
			return new WP_Error( 'unknown_provider', __( 'Provider for this account is not loaded.', 'royal-post2social' ) );
		}

		$channels = $provider->sync_channels( $account );
		if ( is_wp_error( $channels ) ) {
			self::update_fields(
				$account_id,
				array(
					'last_error' => $channels->get_error_message(),
				)
			);
			return $channels;
		}

		$table        = RWSP_DB::channels_table();
		$now          = current_time( 'mysql' );
		$incoming_ids = array();

		foreach ( $channels as $ch ) {
			$remote_id = (string) ( $ch['remote_channel_id'] ?? '' );
			if ( '' === $remote_id ) {
				continue;
			}
			$incoming_ids[] = $remote_id;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE account_id = %d AND remote_channel_id = %s',
					$table,
					$account_id,
					$remote_id
				)
			);

			$record = array(
				'account_id'        => $account_id,
				'provider'          => (string) $account['provider'],
				'remote_channel_id' => $remote_id,
				'network'           => sanitize_key( (string) ( $ch['network'] ?? 'facebook' ) ),
				'name'              => sanitize_text_field( (string) ( $ch['name'] ?? $remote_id ) ),
				'handle'            => sanitize_text_field( (string) ( $ch['handle'] ?? '' ) ),
				'avatar_url'        => esc_url_raw( (string) ( $ch['avatar_url'] ?? '' ) ),
				'profile_url'       => esc_url_raw( (string) ( $ch['profile_url'] ?? '' ) ),
				'channel_type'      => sanitize_text_field( (string) ( $ch['channel_type'] ?? '' ) ),
				'meta_json'         => wp_json_encode( is_array( $ch['meta'] ?? null ) ? $ch['meta'] : array() ),
				'updated_at'        => $now,
			);

			if ( $existing_id > 0 ) {
				// Preserve admin's local is_active choice on re-sync.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update( $table, $record, array( 'id' => $existing_id ) );
			} else {
				$record['is_active']  = isset( $ch['is_active'] ) ? ( $ch['is_active'] ? 1 : 0 ) : 1;
				$record['created_at'] = $now;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert( $table, $record );
			}
		}

		// Remove channels no longer returned by the remote hub.
		if ( ! empty( $incoming_ids ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_rows = $wpdb->get_results(
				$wpdb->prepare( 'SELECT id, remote_channel_id FROM %i WHERE account_id = %d', $table, $account_id ),
				ARRAY_A
			);
			foreach ( (array) $existing_rows as $existing_row ) {
				if ( ! in_array( (string) $existing_row['remote_channel_id'], $incoming_ids, true ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->delete( $table, array( 'id' => (int) $existing_row['id'] ), array( '%d' ) );
				}
			}
		}

		self::update_fields(
			$account_id,
			array(
				'status'         => 'active',
				'last_synced_at' => $now,
				'last_error'     => '',
			)
		);

		return self::get_channels_by_account( $account_id );
	}

	/**
	 * Delete an account, its channels, and orphaned rules referencing those channels.
	 */
	public static function delete_account( int $account_id ): bool {
		global $wpdb;

		if ( $account_id <= 0 ) {
			return false;
		}

		$channels    = self::get_channels_by_account( $account_id );
		$channel_ids = array_map(
			function ( $c ) {
				return (string) $c['id'];
			},
			$channels
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( RWSP_DB::channels_table(), array( 'account_id' => $account_id ), array( '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = (bool) $wpdb->delete( RWSP_DB::accounts_table(), array( 'id' => $account_id ), array( '%d' ) );

		if ( ! empty( $channel_ids ) ) {
			$rules = RWSP_DB::get_rules();
			foreach ( $rules as $pt => $pt_data ) {
				if ( empty( $pt_data['actions'] ) || ! is_array( $pt_data['actions'] ) ) {
					continue;
				}
				foreach ( $pt_data['actions'] as $action => $act_data ) {
					if ( empty( $act_data['channels'] ) || ! is_array( $act_data['channels'] ) ) {
						continue;
					}
					foreach ( $channel_ids as $cid ) {
						unset( $rules[ $pt ]['actions'][ $action ]['channels'][ $cid ] );
					}
				}
			}
			RWSP_DB::save_rules( $rules );
		}

		return $deleted;
	}

	/**
	 * Get all channels belonging to an account.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_channels_by_account( int $account_id ): array {
		global $wpdb;
		$table = RWSP_DB::channels_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE account_id = %d ORDER BY network ASC, name ASC', $table, $account_id ),
			ARRAY_A
		);

		$out = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$h = self::hydrate_channel( $row );
				if ( $h ) {
					$out[] = $h;
				}
			}
		}
		return $out;
	}

	/**
	 * Get a single channel hydrated with parent account label & status.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_channel( int $channel_id ): ?array {
		global $wpdb;
		if ( $channel_id <= 0 ) {
			return null;
		}
		$ch_table  = RWSP_DB::channels_table();
		$acc_table = RWSP_DB::accounts_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT c.*, a.label AS account_label, a.status AS account_status, a.auth_type AS auth_type
				FROM %i c
				INNER JOIN %i a ON a.id = c.account_id
				WHERE c.id = %d',
				$ch_table,
				$acc_table,
				$channel_id
			),
			ARRAY_A
		);
		return self::hydrate_channel( $row );
	}

	/**
	 * Return all channels indexed by numeric channel ID.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_channels( bool $only_active = true ): array {
		global $wpdb;

		$ch_table  = RWSP_DB::channels_table();
		$acc_table = RWSP_DB::accounts_table();

		if ( $only_active ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT c.*, a.label AS account_label, a.status AS account_status, a.auth_type AS auth_type
					FROM %i c
					INNER JOIN %i a ON a.id = c.account_id
					WHERE c.is_active = %d AND a.status = %s
					ORDER BY c.provider ASC, c.network ASC, c.name ASC',
					$ch_table,
					$acc_table,
					1,
					'active'
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT c.*, a.label AS account_label, a.status AS account_status, a.auth_type AS auth_type
					FROM %i c
					INNER JOIN %i a ON a.id = c.account_id
					ORDER BY c.provider ASC, c.network ASC, c.name ASC',
					$ch_table,
					$acc_table
				),
				ARRAY_A
			);
		}

		$list = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$h = self::hydrate_channel( $row );
				if ( $h ) {
					$list[ (int) $h['id'] ] = $h;
				}
			}
		}
		return $list;
	}

	/**
	 * Toggle an individual channel active/inactive.
	 */
	public static function toggle_channel( int $channel_id ): ?bool {
		global $wpdb;
		$ch = self::get_channel( $channel_id );
		if ( ! $ch ) {
			return null;
		}
		$next = $ch['is_active'] ? 0 : 1;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			RWSP_DB::channels_table(),
			array(
				'is_active'  => $next,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $channel_id ),
			array( '%d', '%s' ),
			array( '%d' )
		);
		return (bool) $next;
	}
}
