<?php
/**
 * Buffer GraphQL API provider (https://api.buffer.com).
 *
 * Connects via Personal API Key and supports OAuth token resolution filters.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Buffer implements RWSP_Provider_Interface {

	const GRAPHQL_ENDPOINT = 'https://api.buffer.com';

	public function get_slug(): string {
		return 'buffer';
	}

	public function get_label(): string {
		return __( 'Buffer', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'hub';
	}

	public function get_description(): string {
		return __( 'Publish and queue posts across Facebook, Instagram, LinkedIn, Google Business Profile, Pinterest, X, Threads, Bluesky, Mastodon, TikTok, and YouTube via Buffer GraphQL API.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://publish.buffer.com/settings/api';
	}

	public function get_capabilities(): array {
		return array(
			'scheduling'     => true,
			'queue'          => true,
			'draft'          => true,
			'multi_image'    => true,
			'video'          => true,
			'first_comment'  => true,
			'boards'         => true,
			'presign_upload' => false,
		);
	}

	public function get_connection_fields(): array {
		return array(
			array(
				'name'        => 'api_key',
				'label'       => __( 'Buffer Personal API Key', 'royal-post2social' ),
				'type'        => 'password',
				'required'    => true,
				'placeholder' => __( 'Paste your Buffer API Key', 'royal-post2social' ),
				'help'        => __( 'Generate a Personal API Key from Buffer Settings -> API.', 'royal-post2social' ),
			),
		);
	}

	public function connect( array $credentials ) {
		$api_key = trim( (string) ( $credentials['api_key'] ?? '' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'empty_api_key', __( 'Please enter a valid Buffer Personal API Key.', 'royal-post2social' ) );
		}

		$acct_res = self::graphql_with_token(
			'query { account { id email name organizations { id name } } }',
			$api_key
		);

		if ( is_wp_error( $acct_res ) ) {
			return $acct_res;
		}

		$info = $acct_res['account'] ?? array();
		$name = (string) ( $info['name'] ?? $info['email'] ?? __( 'Buffer Account', 'royal-post2social' ) );

		return array(
			'label'          => $name,
			'auth_type'      => 'api_key',
			'credentials'    => array( 'api_key' => $api_key ),
			'remote_user_id' => (string) ( $info['id'] ?? '' ),
			'remote_email'   => (string) ( $info['email'] ?? '' ),
			'meta'           => array(
				'organizations' => is_array( $info['organizations'] ?? null ) ? $info['organizations'] : array(),
			),
		);
	}

	public function test_connection( array $account ) {
		$res = self::graphql_for_account( $account, 'query { account { id email name organizations { id name } } }' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'success' => true,
			'message' => sprintf(
				/* translators: %s: Buffer account name or email */
				__( 'Connected to Buffer account: %s', 'royal-post2social' ),
				(string) ( $res['account']['name'] ?? $res['account']['email'] ?? __( 'Active', 'royal-post2social' ) )
			),
		);
	}

	public function sync_channels( array $account ) {
		$acct_data = self::graphql_for_account( $account, 'query { account { id email name organizations { id name } } }' );
		if ( is_wp_error( $acct_data ) ) {
			return $acct_data;
		}

		$acct_info = $acct_data['account'] ?? array();
		$orgs      = isset( $acct_info['organizations'] ) && is_array( $acct_info['organizations'] ) ? $acct_info['organizations'] : array();
		if ( empty( $orgs ) ) {
			return new WP_Error( 'buffer_no_org', __( 'No Buffer organizations found for this account.', 'royal-post2social' ) );
		}

		if ( ! empty( $account['id'] ) ) {
			RWSP_Accounts::update_fields(
				(int) $account['id'],
				array(
					'remote_user_id' => (string) ( $acct_info['id'] ?? $account['remote_user_id'] ?? '' ),
					'remote_email'   => (string) ( $acct_info['email'] ?? $account['remote_email'] ?? '' ),
					'meta_merge'     => array( 'organizations' => $orgs ),
				)
			);
		}

		$normalized = array();
		foreach ( $orgs as $org ) {
			$org_id = (string) ( $org['id'] ?? '' );
			if ( '' === $org_id ) {
				continue;
			}

			$gql = sprintf(
				'query { channels(input: { organizationId: %s }) { id name displayName service type avatar isQueuePaused } }',
				wp_json_encode( $org_id )
			);

			$ch_data = self::graphql_for_account( $account, $gql );
			if ( is_wp_error( $ch_data ) ) {
				return $ch_data;
			}

			$channels = isset( $ch_data['channels'] ) && is_array( $ch_data['channels'] ) ? $ch_data['channels'] : array();
			foreach ( $channels as $ch ) {
				if ( empty( $ch['id'] ) ) {
					continue;
				}
				$ch_id   = (string) $ch['id'];
				$service = self::normalize_service( (string) ( $ch['service'] ?? '' ) );
				$boards  = array();

				if ( 'pinterest' === $service ) {
					$boards = self::fetch_pinterest_boards( $account, $ch_id );
				}

				$normalized[] = array(
					'remote_channel_id' => $ch_id,
					'network'           => $service,
					'name'              => (string) ( $ch['displayName'] ?? $ch['name'] ?? $ch_id ),
					'handle'            => (string) ( $ch['name'] ?? '' ),
					'avatar_url'        => (string) ( $ch['avatar'] ?? '' ),
					'profile_url'       => '',
					'channel_type'      => (string) ( $ch['type'] ?? '' ),
					'meta'              => array(
						'raw_service'     => strtolower( (string) ( $ch['service'] ?? '' ) ),
						'org_id'          => $org_id,
						'org_name'        => (string) ( $org['name'] ?? '' ),
						'is_queue_paused' => ! empty( $ch['isQueuePaused'] ),
						'boards'          => $boards,
					),
				);
			}
		}

		return $normalized;
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$input = self::build_create_post_input( $channel, $payload );

		$mutation = 'mutation CreatePost($input: CreatePostInput!) {
			createPost(input: $input) {
				__typename
				... on PostActionSuccess {
					post {
						id
						status
						dueAt
					}
				}
				... on MutationError {
					message
				}
			}
		}';

		$data = self::graphql_for_account( $account, $mutation, array( 'input' => $input ) );

		if ( is_wp_error( $data ) ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => $data->get_error_message(),
				'raw_response'   => null,
			);
		}

		$created = $data['createPost'] ?? null;
		if ( is_array( $created ) && 'PostActionSuccess' === ( $created['__typename'] ?? '' ) && ! empty( $created['post']['id'] ) ) {
			return array(
				'success'        => true,
				'remote_post_id' => (string) $created['post']['id'],
				'remote_url'     => '',
				'scheduled_for'  => (string) ( $created['post']['dueAt'] ?? '' ),
				'error'          => '',
				'raw_response'   => $created,
			);
		}

		$err = is_array( $created ) && ! empty( $created['message'] )
			? (string) $created['message']
			: __( 'Unexpected response from Buffer createPost.', 'royal-post2social' );

		return array(
			'success'        => false,
			'remote_post_id' => '',
			'remote_url'     => '',
			'scheduled_for'  => '',
			'error'          => $err,
			'raw_response'   => $created,
		);
	}

	/**
	 * Build Buffer CreatePostInput GraphQL payload.
	 *
	 * @param array<string, mixed> $channel Channel record.
	 * @return array<string, mixed>
	 */
	public static function build_create_post_input( array $channel, RWSP_Publish_Payload $payload ): array {
		$mode = RWSP_DB::normalize_schedule_mode( $payload->schedule_mode );

		$input = array(
			'text'           => $payload->text,
			'channelId'      => (string) $channel['remote_channel_id'],
			'schedulingType' => 'automatic',
			'mode'           => 'addToQueue',
		);

		if ( $payload->is_draft || 'draft' === $mode ) {
			$input['mode']        = 'addToQueue';
			$input['saveToDraft'] = true;
		} elseif ( 'shareNext' === $mode ) {
			$input['mode'] = 'shareNext';
		} elseif ( 'shareNow' === $mode ) {
			$input['mode'] = 'shareNow';
		} elseif ( '' !== $payload->scheduled_at ) {
			$ts = strtotime( $payload->scheduled_at );
			if ( $ts && $ts > time() ) {
				$input['mode']  = 'customScheduled';
				$input['dueAt'] = gmdate( 'Y-m-d\TH:i:s.000\Z', $ts );
			} else {
				$input['mode'] = 'shareNow';
			}
		}

		// Build media assets list (Buffer AssetInput @oneOf: each entry has exactly one of image, video, or document).
		$assets = array();
		$video  = $payload->first_video();
		if ( $video && RWSP_Media::is_https_url( $video['url'] ) ) {
			$assets[] = array(
				'video' => array( 'url' => $video['url'] ),
			);
		} else {
			foreach ( $payload->media as $item ) {
				if ( count( $assets ) >= 10 ) {
					break;
				}
				if ( ( $item['type'] ?? 'image' ) === 'image' && ! empty( $item['url'] ) && RWSP_Media::is_https_url( $item['url'] ) ) {
					$img = array( 'url' => $item['url'] );
					$alt = trim( (string) ( $item['alt'] ?? '' ) );
					if ( '' !== $alt ) {
						$img['metadata'] = array( 'altText' => mb_substr( $alt, 0, 200 ) );
					}
					$assets[] = array( 'image' => $img );
				}
			}
		}

		if ( ! empty( $assets ) ) {
			$input['assets'] = $assets;
		}

		if ( ! empty( $payload->network_meta['buffer'] ) && is_array( $payload->network_meta['buffer'] ) ) {
			$input['metadata'] = $payload->network_meta['buffer'];
		}

		return $input;
	}

	/**
	 * Fetch Pinterest boards for a Buffer Pinterest channel.
	 *
	 * @param array<string, mixed> $account Account row.
	 * @return array<int, array{serviceId:string, name:string}>
	 */
	private static function fetch_pinterest_boards( array $account, string $channel_id ): array {
		$gql = sprintf(
			'query { channel(input: { id: %s }) { metadata { ... on PinterestMetadata { boards { serviceId name } } } } }',
			wp_json_encode( $channel_id )
		);

		$res = self::graphql_for_account( $account, $gql );
		if ( is_wp_error( $res ) ) {
			return array();
		}

		$boards = $res['channel']['metadata']['boards'] ?? array();
		if ( ! is_array( $boards ) ) {
			return array();
		}

		$out = array();
		foreach ( $boards as $b ) {
			if ( empty( $b['serviceId'] ) ) {
				continue;
			}
			$out[] = array(
				'serviceId' => (string) $b['serviceId'],
				'name'      => (string) ( $b['name'] ?? $b['serviceId'] ),
			);
		}
		return $out;
	}

	/**
	 * Execute a GraphQL request for an account with optional OAuth token resolution & 401 refresh.
	 *
	 * @param array<string, mixed> $account   Account row.
	 * @param string               $query     GraphQL query/mutation.
	 * @param array<string, mixed> $variables GraphQL variables.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function graphql_for_account( array $account, string $query, array $variables = array() ) {
		$token = self::resolve_token( $account, false );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$res = self::graphql_with_token( $query, $token, $variables );
		if ( is_wp_error( $res ) && 'buffer_401' === $res->get_error_code() && 'oauth' === ( $account['auth_type'] ?? '' ) ) {
			$fresh = self::resolve_token( $account, true, $token );
			if ( is_wp_error( $fresh ) ) {
				return $fresh;
			}
			$res = self::graphql_with_token( $query, $fresh, $variables );
		}

		return $res;
	}

	/**
	 * Resolve a valid Bearer token for an account (API key natively; OAuth via filter).
	 *
	 * @param array<string, mixed> $account        Account row.
	 * @param bool                 $force_refresh  Force refresh on 401.
	 * @param string               $rejected_token Previously rejected token.
	 * @return string|WP_Error
	 */
	private static function resolve_token( array $account, bool $force_refresh = false, string $rejected_token = '' ) {
		if ( 'oauth' === ( $account['auth_type'] ?? '' ) ) {
			$resolved = apply_filters( 'rwsp_buffer_resolve_oauth_token', null, $account, $force_refresh, $rejected_token );
			if ( is_string( $resolved ) && '' !== $resolved ) {
				return $resolved;
			}
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			return new WP_Error( 'oauth_unavailable', __( 'Buffer OAuth token is unavailable. Please reconnect this account.', 'royal-post2social' ) );
		}

		$key = trim( (string) ( $account['credentials']['api_key'] ?? '' ) );
		if ( '' === $key ) {
			return new WP_Error( 'missing_api_key', __( 'Buffer API Key is missing.', 'royal-post2social' ) );
		}
		return $key;
	}

	/**
	 * Execute a raw GraphQL call against Buffer using WP HTTP API.
	 *
	 * @param string               $query     GraphQL query.
	 * @param string               $token     Bearer token.
	 * @param array<string, mixed> $variables Variables.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function graphql_with_token( string $query, string $token, array $variables = array() ) {
		$token = trim( $token );
		if ( '' === $token ) {
			return new WP_Error( 'no_token', __( 'Buffer API token is missing.', 'royal-post2social' ) );
		}

		$payload = array( 'query' => $query );
		if ( ! empty( $variables ) ) {
			$payload['variables'] = $variables;
		}

		$response = wp_remote_post(
			self::GRAPHQL_ENDPOINT,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$raw     = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $raw, true );

		if ( 401 === $code ) {
			return new WP_Error( 'buffer_401', __( 'Buffer authorization expired or invalid (HTTP 401).', 'royal-post2social' ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'buffer_429', __( 'Buffer API rate limit exceeded (HTTP 429). Please retry shortly.', 'royal-post2social' ) );
		}
		if ( 200 !== $code ) {
			return new WP_Error(
				'buffer_http_' . $code,
				sprintf(
					/* translators: 1: HTTP status code, 2: response snippet */
					__( 'Buffer HTTP %1$d: %2$s', 'royal-post2social' ),
					$code,
					mb_substr( (string) $raw, 0, 260 )
				)
			);
		}
		if ( ! is_array( $decoded ) ) {
			return new WP_Error( 'buffer_bad_json', __( 'Invalid JSON response from Buffer.', 'royal-post2social' ) );
		}
		if ( ! empty( $decoded['errors'] ) && is_array( $decoded['errors'] ) ) {
			$msgs = array();
			foreach ( $decoded['errors'] as $err ) {
				if ( ! empty( $err['message'] ) ) {
					$msgs[] = (string) $err['message'];
				}
			}
			return new WP_Error( 'buffer_graphql', implode( ' | ', $msgs ) ?: __( 'Buffer GraphQL error.', 'royal-post2social' ) );
		}
		if ( ! isset( $decoded['data'] ) || ! is_array( $decoded['data'] ) ) {
			return new WP_Error( 'buffer_no_data', __( 'Buffer returned no data.', 'royal-post2social' ) );
		}

		return $decoded['data'];
	}

	/**
	 * Normalize Buffer service slug to plugin canonical network key.
	 */
	private static function normalize_service( string $service ): string {
		$s = strtolower( trim( $service ) );
		if ( false !== strpos( $s, 'google' ) ) {
			return 'google_business';
		}
		if ( 'x' === $s || 'twitter' === $s ) {
			return 'twitter';
		}
		return $s ?: 'facebook';
	}
}
