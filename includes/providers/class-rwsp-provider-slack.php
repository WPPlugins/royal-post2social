<?php
/**
 * Slack Incoming Webhook direct provider.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Slack implements RWSP_Provider_Interface {

	public function get_slug(): string {
		return 'slack';
	}

	public function get_label(): string {
		return __( 'Slack', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'direct_token';
	}

	public function get_description(): string {
		return __( 'Send formatted Block Kit posts and featured images directly to a Slack channel via Incoming Webhook.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://api.slack.com/messaging/webhooks';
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
				'label'       => __( 'Slack Incoming Webhook URL', 'royal-post2social' ),
				'type'        => 'url',
				'required'    => true,
				'placeholder' => 'https://hooks.slack.com/services/...',
				'help'        => __( 'Enable Incoming Webhooks in your Slack App and copy the channel webhook URL.', 'royal-post2social' ),
			),
		);
	}

	public function connect( array $credentials ) {
		$webhook = esc_url_raw( trim( (string) ( $credentials['webhook_url'] ?? '' ) ) );
		if ( '' === $webhook || false === strpos( $webhook, 'hooks.slack.com/' ) ) {
			return new WP_Error( 'invalid_webhook', __( 'Please enter a valid Slack Incoming Webhook URL.', 'royal-post2social' ) );
		}

		return array(
			'label'          => __( 'Slack Channel', 'royal-post2social' ),
			'auth_type'      => 'webhook',
			'credentials'    => array( 'webhook_url' => $webhook ),
			'remote_user_id' => 'slack_' . substr( hash( 'sha256', $webhook ), 0, 12 ),
			'meta'           => array(),
		);
	}

	public function test_connection( array $account ) {
		$webhook = trim( (string) ( $account['credentials']['webhook_url'] ?? '' ) );
		if ( '' === $webhook ) {
			return new WP_Error( 'missing_webhook', __( 'Slack webhook URL is missing.', 'royal-post2social' ) );
		}

		$res = wp_remote_post(
			$webhook,
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'text' => __( 'Royal Post2Social connection test successful.', 'royal-post2social' ),
					)
				),
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = trim( wp_remote_retrieve_body( $res ) );

		if ( 200 === $code && 'ok' === strtolower( $body ) ) {
			return array(
				'success' => true,
				'message' => __( 'Slack test message sent successfully.', 'royal-post2social' ),
			);
		}

		return new WP_Error(
			'slack_error',
			sprintf(
				/* translators: 1: HTTP status code, 2: response body */
				__( 'Slack HTTP %1$d: %2$s', 'royal-post2social' ),
				$code,
				$body
			)
		);
	}

	public function sync_channels( array $account ) {
		return array(
			array(
				'remote_channel_id' => (string) ( $account['remote_user_id'] ?: $account['id'] ),
				'network'           => 'slack',
				'name'              => (string) $account['label'],
				'handle'            => '',
				'avatar_url'        => '',
				'profile_url'       => '',
				'channel_type'      => 'webhook',
				'meta'              => array(),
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
				'error'          => __( 'Slack webhook URL is missing.', 'royal-post2social' ),
				'raw_response'   => null,
			);
		}

		$text = $payload->text;
		if ( '' !== $payload->link_url && false === strpos( $text, $payload->link_url ) ) {
			$text .= "\n" . $payload->link_url;
		}

		$blocks = array(
			array(
				'type' => 'section',
				'text' => array(
					'type' => 'mrkdwn',
					'text' => mb_substr( $text, 0, 2900 ),
				),
			),
		);

		$image = $payload->first_image();
		if ( $image && ! empty( $image['url'] ) && ! RWSP_Media::is_non_public_url( $image['url'] ) ) {
			$blocks[] = array(
				'type'      => 'image',
				'image_url' => $image['url'],
				'alt_text'  => mb_substr( (string) ( $image['alt'] ?: $payload->title ?: __( 'Image', 'royal-post2social' ) ), 0, 200 ),
			);
		}

		$res = wp_remote_post(
			$webhook,
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'text'   => mb_substr( $text, 0, 3000 ),
						'blocks' => $blocks,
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
		$body = trim( wp_remote_retrieve_body( $res ) );

		if ( 200 === $code && 'ok' === strtolower( $body ) ) {
			return array(
				'success'        => true,
				'remote_post_id' => 'slack_' . time(),
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => '',
				'raw_response'   => $body,
			);
		}

		return array(
			'success'        => false,
			'remote_post_id' => '',
			'remote_url'     => '',
			'scheduled_for'  => '',
			'error'          => sprintf(
				/* translators: 1: HTTP status code, 2: response body */
				__( 'Slack HTTP %1$d: %2$s', 'royal-post2social' ),
				$code,
				$body
			),
			'raw_response'   => $body,
		);
	}
}
