<?php
/**
 * Zernio Unified Social API v1 provider (https://zernio.com/api/v1).
 *
 * Supports workspace profile verification, channel sync, Pinterest boards,
 * automatic presigned media upload for local/non-public files, scheduling, and publishing.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Zernio implements RWSP_Provider_Interface {

	const BASE_URL = 'https://zernio.com/api/v1';

	public function get_slug(): string {
		return 'zernio';
	}

	public function get_label(): string {
		return __( 'Zernio', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'hub';
	}

	public function get_description(): string {
		return __( 'Publish and schedule across 15+ social networks via Zernio Unified Social API v1 with automatic media presign upload.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://zernio.com/dashboard/api-keys';
	}

	public function get_capabilities(): array {
		return array(
			'scheduling'     => true,
			'queue'          => false,
			'draft'          => true,
			'multi_image'    => true,
			'video'          => true,
			'first_comment'  => true,
			'boards'         => true,
			'presign_upload' => true,
		);
	}

	public function get_connection_fields(): array {
		return array(
			array(
				'name'        => 'api_key',
				'label'       => __( 'Zernio API Key', 'royal-post2social' ),
				'type'        => 'password',
				'required'    => true,
				'placeholder' => __( 'Paste your Zernio API Key', 'royal-post2social' ),
				'help'        => __( 'Copy an active API key from Zernio Dashboard -> API Keys.', 'royal-post2social' ),
			),
			array(
				'name'        => 'profile_id',
				'label'       => __( 'Workspace Profile ID (Optional)', 'royal-post2social' ),
				'type'        => 'text',
				'required'    => false,
				'placeholder' => __( 'Leave blank to auto-detect default workspace', 'royal-post2social' ),
			),
		);
	}

	public function connect( array $credentials ) {
		$api_key    = trim( (string) ( $credentials['api_key'] ?? '' ) );
		$profile_id = trim( (string) ( $credentials['profile_id'] ?? '' ) );

		if ( '' === $api_key ) {
			return new WP_Error( 'empty_api_key', __( 'Please enter a valid Zernio API Key.', 'royal-post2social' ) );
		}

		$res = self::api_request( 'GET', '/profiles', $api_key );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$profiles = $res['profiles'] ?? ( $res['data'] ?? array() );
		if ( ! is_array( $profiles ) ) {
			$profiles = array();
		}

		$selected = null;
		if ( '' !== $profile_id ) {
			foreach ( $profiles as $p ) {
				if ( ! is_array( $p ) ) {
					continue;
				}
				$pid = self::extract_scalar( $p['_id'] ?? $p['id'] ?? null );
				if ( $pid === $profile_id ) {
					$selected = $p;
					break;
				}
			}
		} elseif ( ! empty( $profiles[0] ) && is_array( $profiles[0] ) ) {
			$selected = $profiles[0];
		}

		$resolved_profile_id = '' !== $profile_id
			? $profile_id
			: (string) ( self::extract_scalar( $selected['_id'] ?? $selected['id'] ?? null ) ?? '' );
		$resolved_name       = (string) ( self::extract_scalar( $selected['name'] ?? null, array( 'name', 'title' ) ) ?? __( 'Zernio Workspace', 'royal-post2social' ) );

		return array(
			'label'          => $resolved_name,
			'auth_type'      => 'api_key',
			'credentials'    => array(
				'api_key'    => $api_key,
				'profile_id' => $resolved_profile_id,
			),
			'remote_user_id' => $resolved_profile_id,
			'remote_email'   => '',
			'meta'           => array(
				'profile_id' => $resolved_profile_id,
			),
		);
	}

	public function test_connection( array $account ) {
		$api_key = trim( (string) ( $account['credentials']['api_key'] ?? '' ) );
		$res     = self::api_request( 'GET', '/profiles', $api_key );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'success' => true,
			'message' => __( 'Zernio API connection verified successfully.', 'royal-post2social' ),
		);
	}

	public function sync_channels( array $account ) {
		$api_key    = trim( (string) ( $account['credentials']['api_key'] ?? '' ) );
		$profile_id = trim( (string) ( $account['credentials']['profile_id'] ?? '' ) );

		$endpoint = '/accounts';
		if ( '' !== $profile_id ) {
			$endpoint = add_query_arg( 'profileId', $profile_id, $endpoint );
		}

		$res = self::api_request( 'GET', $endpoint, $api_key );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$accounts   = $res['accounts'] ?? ( $res['data'] ?? array() );
		$normalized = array();

		if ( ! is_array( $accounts ) ) {
			return $normalized;
		}

		foreach ( $accounts as $acc ) {
			if ( ! is_array( $acc ) ) {
				continue;
			}
			$remote_id = self::extract_scalar( $acc['_id'] ?? $acc['id'] ?? $acc['accountId'] ?? null, array( '_id', 'id', 'accountId' ) );
			if ( ! $remote_id ) {
				continue;
			}

			$raw_platform = strtolower( (string) ( self::extract_scalar( $acc['platform'] ?? null, array( 'platform', 'name' ) ) ?? 'facebook' ) );
			$network      = self::map_platform( $raw_platform, $acc );
			$name         = self::extract_scalar( $acc['displayName'] ?? null, array( 'displayName', 'name' ) )
				?? self::extract_scalar( $acc['name'] ?? null, array( 'name' ) )
				?? self::extract_scalar( $acc['username'] ?? null, array( 'username', 'handle' ) )
				?? ucfirst( $raw_platform );

			$boards = array();
			if ( 'pinterest' === $network ) {
				$boards = self::fetch_pinterest_boards( $api_key, $remote_id );
			}

			$normalized[] = array(
				'remote_channel_id' => $remote_id,
				'network'           => $network,
				'name'              => $name,
				'handle'            => (string) ( self::extract_scalar( $acc['username'] ?? null, array( 'username', 'handle' ) ) ?? '' ),
				'avatar_url'        => (string) ( self::extract_scalar( $acc['profilePicture'] ?? null, array( 'url', 'src', 'href' ) ) ?? '' ),
				'profile_url'       => (string) ( self::extract_scalar( $acc['profileUrl'] ?? $acc['url'] ?? null, array( 'url', 'href' ) ) ?? '' ),
				'channel_type'      => (string) ( self::extract_scalar( $acc['accountType'] ?? null, array( 'type', 'name' ) ) ?? $raw_platform ),
				'is_active'         => array_key_exists( 'isActive', $acc ) ? (bool) $acc['isActive'] : true,
				'meta'              => array(
					'zernio_platform'   => $raw_platform,
					'zernio_profile_id' => (string) ( self::extract_scalar( $acc['profileId'] ?? null ) ?? $profile_id ),
					'boards'            => $boards,
				),
			);
		}

		return $normalized;
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$api_key = trim( (string) ( $account['credentials']['api_key'] ?? '' ) );
		if ( '' === $api_key ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => __( 'Zernio API key is missing.', 'royal-post2social' ),
				'raw_response'   => null,
			);
		}

		$zernio_platform = (string) ( $channel['meta']['zernio_platform'] ?? self::map_network_to_zernio( (string) $channel['network'] ) );
		$platform_entry  = array(
			'platform'  => $zernio_platform,
			'accountId' => (string) $channel['remote_channel_id'],
		);

		if ( ! empty( $payload->network_meta['zernio'] ) && is_array( $payload->network_meta['zernio'] ) ) {
			$platform_entry['platformSpecificData'] = $payload->network_meta['zernio'];
		}

		$body = array(
			'content'   => $payload->text,
			'platforms' => array( $platform_entry ),
		);

		// Prepare media items (presign local/non-public files automatically).
		$media_items = array();
		foreach ( $payload->media as $item ) {
			$prepared = self::prepare_media_item( $api_key, $item );
			if ( $prepared ) {
				$media_items[] = $prepared;
			}
		}
		if ( ! empty( $media_items ) ) {
			$body['mediaItems'] = $media_items;
		}

		$mode = RWSP_DB::normalize_schedule_mode( $payload->schedule_mode );
		if ( $payload->is_draft || 'draft' === $mode ) {
			$body['isDraft'] = true;
		} elseif ( '' !== $payload->scheduled_at ) {
			$ts = strtotime( $payload->scheduled_at );
			if ( $ts && $ts > time() ) {
				$body['scheduledFor'] = gmdate( 'Y-m-d\TH:i:s\Z', $ts );
				$body['timezone']     = wp_timezone_string();
			} else {
				$body['publishNow'] = true;
			}
		} else {
			$body['publishNow'] = true;
		}

		$res = self::api_request( 'POST', '/posts', $api_key, $body, 45 );
		if ( is_wp_error( $res ) ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => $res->get_error_message(),
				'raw_response'   => null,
			);
		}

		$post_obj  = is_array( $res['post'] ?? null ) ? $res['post'] : ( is_array( $res['data'] ?? null ) ? $res['data'] : $res );
		$remote_id = (string) ( self::extract_scalar( $post_obj['_id'] ?? $post_obj['id'] ?? $res['_id'] ?? $res['id'] ?? null, array( '_id', 'id', '$oid' ) ) ?? '' );

		return array(
			'success'        => true,
			'remote_post_id' => $remote_id,
			'remote_url'     => '',
			'scheduled_for'  => (string) ( $body['scheduledFor'] ?? '' ),
			'error'          => '',
			'raw_response'   => $res,
		);
	}

	/**
	 * Fetch Pinterest boards for a connected Zernio Pinterest account.
	 *
	 * @return array<int, array{serviceId:string, name:string}>
	 */
	private static function fetch_pinterest_boards( string $api_key, string $account_id ): array {
		$res = self::api_request( 'GET', '/accounts/' . rawurlencode( $account_id ) . '/pinterest-boards', $api_key );
		if ( is_wp_error( $res ) ) {
			return array();
		}
		$boards = $res['boards'] ?? ( $res['data'] ?? array() );
		if ( ! is_array( $boards ) ) {
			return array();
		}
		$out = array();
		foreach ( $boards as $b ) {
			$id = self::extract_scalar( $b['id'] ?? $b['_id'] ?? null );
			if ( ! $id ) {
				continue;
			}
			$out[] = array(
				'serviceId' => $id,
				'name'      => (string) ( self::extract_scalar( $b['name'] ?? null, array( 'name' ) ) ?? $id ),
			);
		}
		return $out;
	}

	/**
	 * Prepare a media item for Zernio `mediaItems[]`, using presigned upload for local/private URLs.
	 *
	 * @param array<string, string> $item Media item.
	 * @return array{type:string, url:string}|null
	 */
	private static function prepare_media_item( string $api_key, array $item ): ?array {
		$type = ( 'video' === strtolower( (string) ( $item['type'] ?? 'image' ) ) ) ? 'video' : 'image';
		$url  = trim( (string) ( $item['url'] ?? '' ) );
		$path = trim( (string) ( $item['path'] ?? '' ) );

		if ( '' === $url && '' === $path ) {
			return null;
		}

		if ( ( '' === $url || RWSP_Media::is_non_public_url( $url ) ) && '' !== $path && is_file( $path ) && is_readable( $path ) ) {
			$uploaded_url = self::upload_via_presign( $api_key, $path, $type );
			if ( $uploaded_url ) {
				return array(
					'type' => $type,
					'url'  => $uploaded_url,
				);
			}
		}

		return '' !== $url ? array( 'type' => $type, 'url' => $url ) : null;
	}

	/**
	 * Upload local file via Zernio `POST /v1/media/presign` then `PUT uploadUrl`.
	 */
	private static function upload_via_presign( string $api_key, string $disk_path, string $fallback_type ): ?string {
		$filename = basename( $disk_path );
		$size     = filesize( $disk_path );
		$ft       = wp_check_filetype( $filename );
		$mime     = ! empty( $ft['type'] ) ? (string) $ft['type'] : ( 'video' === $fallback_type ? 'video/mp4' : 'image/jpeg' );

		$payload = array(
			'filename'    => $filename,
			'contentType' => $mime,
		);
		if ( false !== $size ) {
			$payload['size'] = (int) $size;
		}

		$presign = self::api_request( 'POST', '/media/presign', $api_key, $payload, 30 );
		if ( is_wp_error( $presign ) ) {
			return null;
		}

		$upload_url = (string) ( $presign['uploadUrl'] ?? '' );
		$public_url = (string) ( $presign['publicUrl'] ?? '' );
		if ( '' === $upload_url || '' === $public_url ) {
			return null;
		}

		$bytes = RWSP_Media::read_local_file_bytes( $disk_path );
		if ( null === $bytes ) {
			return null;
		}

		$put = wp_remote_request(
			$upload_url,
			array(
				'method'  => 'PUT',
				'timeout' => 60,
				'headers' => array(
					'Content-Type' => $mime,
				),
				'body'    => $bytes,
			)
		);

		if ( is_wp_error( $put ) ) {
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $put );
		return ( $code >= 200 && $code < 300 ) ? $public_url : null;
	}

	/**
	 * Execute a Zernio REST API v1 request via WP HTTP API.
	 *
	 * @param array<string, mixed>|null $body Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function api_request( string $method, string $path, string $api_key, ?array $body = null, int $timeout = 25 ) {
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => $timeout,
			'headers' => array(
				'Authorization' => 'Bearer ' . trim( $api_key ),
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
		);

		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( self::BASE_URL . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$decoded = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 401 === $code ) {
			return new WP_Error( 'zernio_401', __( 'Invalid or expired Zernio API key (HTTP 401).', 'royal-post2social' ) );
		}
		if ( 403 === $code ) {
			return new WP_Error( 'zernio_403', __( 'Access forbidden by Zernio API (HTTP 403). Verify API key permissions.', 'royal-post2social' ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'zernio_429', __( 'Zernio API rate limit exceeded (HTTP 429). Please retry shortly.', 'royal-post2social' ) );
		}
		if ( ( $code < 200 || $code >= 300 ) && 207 !== $code ) {
			$msg = is_array( $decoded ) ? ( $decoded['error'] ?? $decoded['message'] ?? '' ) : '';
			if ( is_array( $msg ) ) {
				$msg = wp_json_encode( $msg );
			}
			return new WP_Error(
				'zernio_http_' . $code,
				'' !== (string) $msg
					? (string) $msg
					: sprintf(
						/* translators: %d: HTTP status code */
						__( 'Zernio API error (HTTP %d).', 'royal-post2social' ),
						$code
					)
			);
		}

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Map Zernio platform string to canonical plugin network key.
	 *
	 * @param array<string, mixed> $account Zernio account payload.
	 */
	private static function map_platform( string $platform, array $account = array() ): string {
		$p = strtolower( trim( $platform ) );
		if ( 'linkedin' === $p ) {
			$type = strtolower( (string) ( self::extract_scalar( $account['accountType'] ?? $account['type'] ?? null, array( 'type', 'name' ) ) ?? '' ) );
			$url  = strtolower( (string) ( self::extract_scalar( $account['profileUrl'] ?? $account['url'] ?? null, array( 'url' ) ) ?? '' ) );
			if ( false !== strpos( $type, 'org' ) || false !== strpos( $type, 'company' ) || false !== strpos( $url, '/company/' ) ) {
				return 'linkedin_company';
			}
			return 'linkedin_personal';
		}

		$map = array(
			'facebook'       => 'facebook',
			'fb'             => 'facebook',
			'instagram'      => 'instagram',
			'ig'             => 'instagram',
			'twitter'        => 'twitter',
			'x'              => 'twitter',
			'pinterest'      => 'pinterest',
			'tiktok'         => 'tiktok',
			'youtube'        => 'youtube',
			'threads'        => 'threads',
			'googlebusiness' => 'google_business',
			'google_business' => 'google_business',
			'gmb'            => 'google_business',
			'bluesky'        => 'bluesky',
			'mastodon'       => 'mastodon',
			'reddit'         => 'reddit',
			'telegram'       => 'telegram',
			'discord'        => 'discord',
			'slack'          => 'slack',
		);

		return $map[ $p ] ?? $p;
	}

	private static function map_network_to_zernio( string $network ): string {
		$map = array(
			'x'                 => 'twitter',
			'linkedin_company'  => 'linkedin',
			'linkedin_personal' => 'linkedin',
			'google_business'   => 'googlebusiness',
		);
		$n = strtolower( trim( $network ) );
		return $map[ $n ] ?? $n;
	}

	/**
	 * Safely extract a scalar string from possibly nested API fields.
	 *
	 * @param mixed              $value       Raw value.
	 * @param array<int, string> $nested_keys Candidate nested keys.
	 */
	private static function extract_scalar( $value, array $nested_keys = array( '_id', 'id', 'url', 'name', 'value' ) ): ?string {
		if ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
			$str = trim( (string) $value );
			return '' !== $str ? $str : null;
		}
		if ( is_array( $value ) ) {
			foreach ( $nested_keys as $k ) {
				if ( isset( $value[ $k ] ) && ( is_string( $value[ $k ] ) || is_int( $value[ $k ] ) || is_float( $value[ $k ] ) ) ) {
					$str = trim( (string) $value[ $k ] );
					if ( '' !== $str ) {
						return $str;
					}
				}
			}
		}
		return null;
	}
}
