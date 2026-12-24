<?php
/**
 * Mastodon REST API direct provider.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Mastodon implements RWSP_Provider_Interface {

	public function get_slug(): string {
		return 'mastodon';
	}

	public function get_label(): string {
		return __( 'Mastodon', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'direct_token';
	}

	public function get_description(): string {
		return __( 'Publish statuses with media directly to any Mastodon instance using an access token.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://docs.joinmastodon.org/client/token/';
	}

	public function get_capabilities(): array {
		return array(
			'scheduling'     => true,
			'queue'          => false,
			'draft'          => false,
			'multi_image'    => true,
			'video'          => false,
			'first_comment'  => false,
			'boards'         => false,
			'presign_upload' => false,
		);
	}

	public function get_connection_fields(): array {
		return array(
			array(
				'name'        => 'instance_url',
				'label'       => __( 'Mastodon Instance URL', 'royal-post2social' ),
				'type'        => 'url',
				'required'    => true,
				'placeholder' => 'https://mastodon.social',
			),
			array(
				'name'        => 'access_token',
				'label'       => __( 'Access Token', 'royal-post2social' ),
				'type'        => 'password',
				'required'    => true,
				'placeholder' => __( 'Paste your Mastodon application access token', 'royal-post2social' ),
				'help'        => __( 'Create an app in Mastodon Preferences -> Development with write:statuses and write:media scopes.', 'royal-post2social' ),
			),
		);
	}

	private static function normalize_instance( string $url ): string {
		$url = rtrim( trim( $url ), '/' );
		if ( '' !== $url && 0 !== strpos( $url, 'http://' ) && 0 !== strpos( $url, 'https://' ) ) {
			$url = 'https://' . $url;
		}
		return $url;
	}

	public function connect( array $credentials ) {
		$instance = self::normalize_instance( (string) ( $credentials['instance_url'] ?? '' ) );
		$token    = trim( (string) ( $credentials['access_token'] ?? '' ) );

		if ( '' === $instance || '' === $token ) {
			return new WP_Error( 'missing_fields', __( 'Instance URL and Access Token are required.', 'royal-post2social' ) );
		}

		$res = wp_remote_get(
			$instance . '/api/v1/accounts/verify_credentials',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Accept'        => 'application/json',
				),
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( $code < 200 || $code >= 300 || empty( $json['id'] ) ) {
			return new WP_Error( 'mastodon_auth_failed', (string) ( $json['error'] ?? __( 'Invalid Mastodon instance URL or access token.', 'royal-post2social' ) ) );
		}

		$username = (string) ( $json['acct'] ?? $json['username'] ?? '' );
		$display  = (string) ( $json['display_name'] ?: '@' . $username );

		return array(
			'label'          => $display,
			'auth_type'      => 'direct',
			'credentials'    => array(
				'instance_url' => $instance,
				'access_token' => $token,
			),
			'remote_user_id' => (string) $json['id'],
			'meta'           => array(
				'username'    => $username,
				'profile_url' => (string) ( $json['url'] ?? '' ),
				'avatar_url'  => (string) ( $json['avatar'] ?? '' ),
			),
		);
	}

	public function test_connection( array $account ) {
		$res = $this->connect( $account['credentials'] ?? array() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'success' => true,
			'message' => sprintf(
				/* translators: %s: Mastodon account name */
				__( 'Connected to Mastodon account: %s', 'royal-post2social' ),
				(string) $res['label']
			),
		);
	}

	public function sync_channels( array $account ) {
		$meta = $account['meta'] ?? array();
		return array(
			array(
				'remote_channel_id' => (string) ( $account['remote_user_id'] ?: $account['id'] ),
				'network'           => 'mastodon',
				'name'              => (string) $account['label'],
				'handle'            => ! empty( $meta['username'] ) ? '@' . ltrim( (string) $meta['username'], '@' ) : '',
				'avatar_url'        => (string) ( $meta['avatar_url'] ?? '' ),
				'profile_url'       => (string) ( $meta['profile_url'] ?? '' ),
				'channel_type'      => 'profile',
				'meta'              => $meta,
			),
		);
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$instance = self::normalize_instance( (string) ( $account['credentials']['instance_url'] ?? '' ) );
		$token    = trim( (string) ( $account['credentials']['access_token'] ?? '' ) );

		$media_ids = array();
		foreach ( array_slice( $payload->media, 0, 4 ) as $item ) {
			if ( ( $item['type'] ?? 'image' ) !== 'image' ) {
				continue;
			}
			$mid = self::upload_media( $instance, $token, $item, $payload->title );
			if ( $mid ) {
				$media_ids[] = $mid;
			}
		}

		$body = array(
			'status'     => mb_substr( $payload->text, 0, 500 ),
			'visibility' => 'public',
		);

		if ( ! empty( $media_ids ) ) {
			$body['media_ids'] = $media_ids;
		}

		if ( '' !== $payload->scheduled_at ) {
			$ts = strtotime( $payload->scheduled_at );
			if ( $ts && $ts > ( time() + 300 ) ) {
				$body['scheduled_at'] = gmdate( 'Y-m-d\TH:i:s\Z', $ts );
			}
		}

		$res = wp_remote_post(
			$instance . '/api/v1/statuses',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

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

		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( $code >= 200 && $code < 300 && ! empty( $json['id'] ) ) {
			return array(
				'success'        => true,
				'remote_post_id' => (string) $json['id'],
				'remote_url'     => (string) ( $json['url'] ?? '' ),
				'scheduled_for'  => (string) ( $json['scheduled_at'] ?? '' ),
				'error'          => '',
				'raw_response'   => $json,
			);
		}

		return array(
			'success'        => false,
			'remote_post_id' => '',
			'remote_url'     => '',
			'scheduled_for'  => '',
			'error'          => (string) ( $json['error'] ?? __( 'Mastodon status publish failed.', 'royal-post2social' ) ),
			'raw_response'   => $json,
		);
	}

	/**
	 * Upload an image to Mastodon via multipart/form-data using WP HTTP API.
	 *
	 * @param array<string, string> $item Media item.
	 */
	private static function upload_media( string $instance, string $token, array $item, string $fallback_alt ): ?string {
		$data = RWSP_Media::read_media_bytes( $item );
		if ( null === $data ) {
			return null;
		}

		$boundary = '----RWSPBoundary' . wp_generate_password( 16, false, false );
		$filename = $data['filename'];
		$mime     = $data['mime'];
		$alt      = mb_substr( (string) ( $item['alt'] ?: $fallback_alt ), 0, 200 );

		$body  = "--{$boundary}\r\n";
		$body .= "Content-Disposition: form-data; name=\"file\"; filename=\"{$filename}\"\r\n";
		$body .= "Content-Type: {$mime}\r\n\r\n";
		$body .= $data['bytes'] . "\r\n";
		if ( '' !== $alt ) {
			$body .= "--{$boundary}\r\n";
			$body .= "Content-Disposition: form-data; name=\"description\"\r\n\r\n";
			$body .= $alt . "\r\n";
		}
		$body .= "--{$boundary}--\r\n";

		$res = wp_remote_post(
			$instance . '/api/v2/media',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'multipart/form-data; boundary=' . $boundary,
					'Accept'        => 'application/json',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $res ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		return ( $code >= 200 && $code < 300 && ! empty( $json['id'] ) ) ? (string) $json['id'] : null;
	}
}
