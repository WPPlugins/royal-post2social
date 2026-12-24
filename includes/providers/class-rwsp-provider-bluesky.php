<?php
/**
 * Bluesky AT Protocol direct provider (https://bsky.social).
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Bluesky implements RWSP_Provider_Interface {

	const PDS_BASE = 'https://bsky.social';

	public function get_slug(): string {
		return 'bluesky';
	}

	public function get_label(): string {
		return __( 'Bluesky', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'direct_token';
	}

	public function get_description(): string {
		return __( 'Publish posts with images and clickable link facets directly to Bluesky via AT Protocol.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://bsky.app/settings/app-passwords';
	}

	public function get_capabilities(): array {
		return array(
			'scheduling'     => false,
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
				'name'        => 'identifier',
				'label'       => __( 'Bluesky Handle or Email', 'royal-post2social' ),
				'type'        => 'text',
				'required'    => true,
				'placeholder' => 'yourname.bsky.social',
			),
			array(
				'name'        => 'app_password',
				'label'       => __( 'App Password', 'royal-post2social' ),
				'type'        => 'password',
				'required'    => true,
				'placeholder' => 'xxxx-xxxx-xxxx-xxxx',
				'help'        => __( 'Create an App Password in Bluesky Settings -> Privacy & Security -> App Passwords.', 'royal-post2social' ),
			),
		);
	}

	public function connect( array $credentials ) {
		$identifier   = ltrim( trim( (string) ( $credentials['identifier'] ?? '' ) ), '@' );
		$app_password = trim( (string) ( $credentials['app_password'] ?? '' ) );

		if ( '' === $identifier || '' === $app_password ) {
			return new WP_Error( 'missing_fields', __( 'Bluesky handle and App Password are required.', 'royal-post2social' ) );
		}

		$session = self::create_session( $identifier, $app_password );
		if ( is_wp_error( $session ) ) {
			return $session;
		}

		$handle = (string) ( $session['handle'] ?? $identifier );
		$did    = (string) ( $session['did'] ?? '' );

		return array(
			'label'          => '@' . $handle,
			'auth_type'      => 'direct',
			'credentials'    => array(
				'identifier'   => $identifier,
				'app_password' => $app_password,
			),
			'remote_user_id' => $did,
			'meta'           => array(
				'handle' => $handle,
				'did'    => $did,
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
				/* translators: %s: Bluesky handle */
				__( 'Connected to Bluesky as %s.', 'royal-post2social' ),
				(string) $res['label']
			),
		);
	}

	public function sync_channels( array $account ) {
		$handle = (string) ( $account['meta']['handle'] ?? $account['credentials']['identifier'] ?? '' );
		$did    = (string) ( $account['remote_user_id'] ?: $handle );
		return array(
			array(
				'remote_channel_id' => $did,
				'network'           => 'bluesky',
				'name'              => '@' . ltrim( $handle, '@' ),
				'handle'            => '@' . ltrim( $handle, '@' ),
				'avatar_url'        => '',
				'profile_url'       => 'https://bsky.app/profile/' . rawurlencode( ltrim( $handle, '@' ) ),
				'channel_type'      => 'profile',
				'meta'              => array(
					'did'    => $did,
					'handle' => ltrim( $handle, '@' ),
				),
			),
		);
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$identifier   = trim( (string) ( $account['credentials']['identifier'] ?? '' ) );
		$app_password = trim( (string) ( $account['credentials']['app_password'] ?? '' ) );

		$session = self::create_session( $identifier, $app_password );
		if ( is_wp_error( $session ) ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => $session->get_error_message(),
				'raw_response'   => null,
			);
		}

		$jwt    = (string) ( $session['accessJwt'] ?? '' );
		$did    = (string) ( $session['did'] ?? '' );
		$handle = (string) ( $session['handle'] ?? $identifier );

		$text = $payload->text;
		if ( mb_strlen( $text ) > 300 ) {
			$text = mb_substr( $text, 0, 297 ) . '...';
		}

		$record = array(
			'$type'     => 'app.bsky.feed.post',
			'text'      => $text,
			'createdAt' => gmdate( 'Y-m-d\TH:i:s.000\Z' ),
		);

		$facets = self::extract_facets( $text );
		if ( ! empty( $facets ) ) {
			$record['facets'] = $facets;
		}

		// Upload up to 4 images as blobs.
		$uploaded_images = array();
		foreach ( array_slice( $payload->media, 0, 4 ) as $item ) {
			if ( ( $item['type'] ?? 'image' ) !== 'image' ) {
				continue;
			}
			$blob = self::upload_image_blob( $jwt, $item );
			if ( $blob ) {
				$uploaded_images[] = array(
					'alt'   => mb_substr( (string) ( $item['alt'] ?? $payload->title ), 0, 200 ),
					'image' => $blob,
				);
			}
		}

		if ( ! empty( $uploaded_images ) ) {
			$record['embed'] = array(
				'$type'  => 'app.bsky.embed.images',
				'images' => $uploaded_images,
			);
		}

		$res = wp_remote_post(
			self::PDS_BASE . '/xrpc/com.atproto.repo.createRecord',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $jwt,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'repo'       => $did,
						'collection' => 'app.bsky.feed.post',
						'record'     => $record,
					)
				),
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

		if ( $code >= 200 && $code < 300 && ! empty( $json['uri'] ) ) {
			$uri   = (string) $json['uri'];
			$parts = explode( '/', $uri );
			$rkey  = end( $parts );
			$url   = $rkey ? "https://bsky.app/profile/{$handle}/post/{$rkey}" : '';
			return array(
				'success'        => true,
				'remote_post_id' => $uri,
				'remote_url'     => $url,
				'scheduled_for'  => '',
				'error'          => '',
				'raw_response'   => $json,
			);
		}

		return array(
			'success'        => false,
			'remote_post_id' => '',
			'remote_url'     => '',
			'scheduled_for'  => '',
			'error'          => (string) ( $json['message'] ?? __( 'Bluesky publish failed.', 'royal-post2social' ) ),
			'raw_response'   => $json,
		);
	}

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	private static function create_session( string $identifier, string $app_password ) {
		$res = wp_remote_post(
			self::PDS_BASE . '/xrpc/com.atproto.server.createSession',
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'identifier' => $identifier,
						'password'   => $app_password,
					)
				),
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 200 && $code < 300 && ! empty( $json['accessJwt'] ) ) {
			return $json;
		}
		return new WP_Error(
			'bluesky_auth_failed',
			(string) ( $json['message'] ?? __( 'Invalid Bluesky handle or App Password.', 'royal-post2social' ) )
		);
	}

	/**
	 * Upload image bytes to Bluesky blob storage.
	 *
	 * @param array<string, string> $item Media item.
	 * @return array<string, mixed>|null
	 */
	private static function upload_image_blob( string $jwt, array $item ): ?array {
		$bytes = RWSP_Media::read_media_bytes( $item );
		if ( null === $bytes || strlen( $bytes['bytes'] ) > 975000 ) {
			return null;
		}

		$res = wp_remote_post(
			self::PDS_BASE . '/xrpc/com.atproto.repo.uploadBlob',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $jwt,
					'Content-Type'  => $bytes['mime'],
				),
				'body'    => $bytes['bytes'],
			)
		);

		if ( is_wp_error( $res ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		return ( $code >= 200 && $code < 300 && ! empty( $json['blob'] ) ) ? $json['blob'] : null;
	}

	/**
	 * Extract UTF-8 byte-offset link and hashtag facets for Bluesky rich text.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function extract_facets( string $text ): array {
		$facets = array();

		if ( preg_match_all( '#https?://[^\s\)\]\}>]+#u', $text, $matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches[0] as $m ) {
				$url   = rtrim( $m[0], '.,;:!?' );
				$start = (int) $m[1];
				$end   = $start + strlen( $url );
				$facets[] = array(
					'index'    => array( 'byteStart' => $start, 'byteEnd' => $end ),
					'features' => array(
						array(
							'$type' => 'app.bsky.richtext.facet#link',
							'uri'   => $url,
						),
					),
				);
			}
		}

		if ( preg_match_all( '/(?<=^|\s)(#[\p{L}\p{N}_]+)/u', $text, $matches, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $matches[1] as $m ) {
				$tag   = $m[0];
				$start = (int) $m[1];
				$end   = $start + strlen( $tag );
				$facets[] = array(
					'index'    => array( 'byteStart' => $start, 'byteEnd' => $end ),
					'features' => array(
						array(
							'$type' => 'app.bsky.richtext.facet#tag',
							'tag'   => ltrim( $tag, '#' ),
						),
					),
				);
			}
		}

		return $facets;
	}
}
