<?php
/**
 * Discord Incoming Webhook direct provider.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Discord implements RWSP_Provider_Interface {

	public function get_slug(): string {
		return 'discord';
	}

	public function get_label(): string {
		return __( 'Discord', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'direct_token';
	}

	public function get_description(): string {
		return __( 'Post rich embeds with images directly to any Discord text channel via Incoming Webhook.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://support.discord.com/hc/en-us/articles/228383668-Intro-to-Webhooks';
	}

	public function get_capabilities(): array {
		return array(
			'scheduling'     => false,
			'queue'          => false,
			'draft'          => false,
			'multi_image'    => false,
			'video'          => false,
			'first_comment'  => false,
			'boards'         => false,
			'presign_upload' => false,
		);
	}

	public function get_connection_fields(): array {
		return array(
			array(
				'name'        => 'webhook_url',
				'label'       => __( 'Discord Webhook URL', 'royal-post2social' ),
				'type'        => 'url',
				'required'    => true,
				'placeholder' => 'https://discord.com/api/webhooks/...',
				'help'        => __( 'In Discord: Channel Settings -> Integrations -> Webhooks -> Copy Webhook URL.', 'royal-post2social' ),
			),
		);
	}

	public function connect( array $credentials ) {
		$webhook = esc_url_raw( trim( (string) ( $credentials['webhook_url'] ?? '' ) ) );
		if ( '' === $webhook || false === strpos( $webhook, 'discord.com/api/webhooks/' ) ) {
			return new WP_Error( 'invalid_webhook', __( 'Please enter a valid Discord Webhook URL.', 'royal-post2social' ) );
		}

		$res = wp_remote_get( $webhook, array( 'timeout' => 15 ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( 200 !== $code || empty( $json['id'] ) ) {
			return new WP_Error( 'discord_invalid', __( 'Could not verify Discord Webhook URL.', 'royal-post2social' ) );
		}

		return array(
			'label'          => (string) ( $json['name'] ?? __( 'Discord Channel', 'royal-post2social' ) ),
			'auth_type'      => 'webhook',
			'credentials'    => array( 'webhook_url' => $webhook ),
			'remote_user_id' => (string) $json['id'],
			'meta'           => array(
				'channel_id' => (string) ( $json['channel_id'] ?? '' ),
				'guild_id'   => (string) ( $json['guild_id'] ?? '' ),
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
				/* translators: %s: Discord webhook name */
				__( 'Discord webhook "%s" is active and valid.', 'royal-post2social' ),
				(string) $res['label']
			),
		);
	}

	public function sync_channels( array $account ) {
		return array(
			array(
				'remote_channel_id' => (string) ( $account['remote_user_id'] ?: $account['id'] ),
				'network'           => 'discord',
				'name'              => (string) $account['label'],
				'handle'            => '',
				'avatar_url'        => '',
				'profile_url'       => '',
				'channel_type'      => 'webhook',
				'meta'              => $account['meta'] ?? array(),
			),
		);
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$webhook = trim( (string) ( $account['credentials']['webhook_url'] ?? '' ) );
		if ( '' === $webhook ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => __( 'Discord webhook URL is missing.', 'royal-post2social' ),
				'raw_response'   => null,
			);
		}

		$embed = array(
			'description' => mb_substr( $payload->text, 0, 2000 ),
			'color'       => 5793266,
		);
		if ( '' !== $payload->title ) {
			$embed['title'] = mb_substr( $payload->title, 0, 256 );
		}
		if ( '' !== $payload->link_url ) {
			$embed['url'] = $payload->link_url;
		}
		$image = $payload->first_image();
		if ( $image && ! empty( $image['url'] ) && ! RWSP_Media::is_non_public_url( $image['url'] ) ) {
			$embed['image'] = array( 'url' => $image['url'] );
		}

		$body = array(
			'embeds' => array( $embed ),
		);

		$url = add_query_arg( 'wait', 'true', $webhook );
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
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

		if ( $code >= 200 && $code < 300 ) {
			return array(
				'success'        => true,
				'remote_post_id' => is_array( $json ) ? (string) ( $json['id'] ?? '' ) : '',
				'remote_url'     => '',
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
			'error'          => is_array( $json ) && ! empty( $json['message'] )
				? (string) $json['message']
				: sprintf(
					/* translators: %d: HTTP status code */
					__( 'Discord HTTP %d', 'royal-post2social' ),
					$code
				),
			'raw_response'   => $json,
		);
	}
}
