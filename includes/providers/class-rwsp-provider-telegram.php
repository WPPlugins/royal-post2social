<?php
/**
 * Telegram Bot API direct provider (https://api.telegram.org).
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Telegram implements RWSP_Provider_Interface {

	public function get_slug(): string {
		return 'telegram';
	}

	public function get_label(): string {
		return __( 'Telegram', 'royal-post2social' );
	}

	public function get_category(): string {
		return 'direct_token';
	}

	public function get_description(): string {
		return __( 'Publish posts with photos and links directly to a Telegram channel or group via Bot API.', 'royal-post2social' );
	}

	public function get_docs_url(): string {
		return 'https://core.telegram.org/bots#how-do-i-create-a-bot';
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
				'name'        => 'bot_token',
				'label'       => __( 'Bot Token', 'royal-post2social' ),
				'type'        => 'password',
				'required'    => true,
				'placeholder' => '123456789:ABCdefGHIjklMNOpqrsTUVwxyz',
				'help'        => __( 'Create a bot via @BotFather and add it as an Administrator to your channel.', 'royal-post2social' ),
			),
			array(
				'name'        => 'chat_id',
				'label'       => __( 'Channel Username or Chat ID', 'royal-post2social' ),
				'type'        => 'text',
				'required'    => true,
				'placeholder' => '@mychannel or -1001234567890',
			),
		);
	}

	public static function normalize_chat_id( string $chat_id ): string {
		$chat_id = rtrim( trim( $chat_id ), '/' );
		if ( preg_match( '#(?:https?://)?(?:www\.)?t\.me/([^/?]+)#i', $chat_id, $m ) ) {
			$u = $m[1];
			if ( 0 !== strpos( $u, '+' ) && 0 !== strpos( $u, 'joinchat' ) ) {
				return '@' . ltrim( $u, '@' );
			}
		}
		if ( is_numeric( $chat_id ) ) {
			return 0 === strpos( $chat_id, '100' ) ? '-' . $chat_id : $chat_id;
		}
		if ( 0 !== strpos( $chat_id, '@' ) && 0 !== strpos( $chat_id, '-' ) ) {
			return '@' . $chat_id;
		}
		return $chat_id;
	}

	public function connect( array $credentials ) {
		$bot_token = trim( (string) ( $credentials['bot_token'] ?? '' ) );
		$chat_id   = self::normalize_chat_id( (string) ( $credentials['chat_id'] ?? '' ) );

		if ( '' === $bot_token || '' === $chat_id ) {
			return new WP_Error( 'missing_fields', __( 'Bot Token and Chat ID are required.', 'royal-post2social' ) );
		}

		$bot_res = wp_remote_get( "https://api.telegram.org/bot{$bot_token}/getMe", array( 'timeout' => 15 ) );
		if ( is_wp_error( $bot_res ) ) {
			return $bot_res;
		}
		$bot_json = json_decode( wp_remote_retrieve_body( $bot_res ), true );
		if ( empty( $bot_json['ok'] ) ) {
			return new WP_Error( 'telegram_bot_invalid', (string) ( $bot_json['description'] ?? __( 'Invalid Telegram Bot Token.', 'royal-post2social' ) ) );
		}

		$bot_username = (string) ( $bot_json['result']['username'] ?? 'bot' );

		$chat_res = wp_remote_post(
			"https://api.telegram.org/bot{$bot_token}/getChat",
			array(
				'timeout' => 15,
				'body'    => array( 'chat_id' => $chat_id ),
			)
		);
		if ( is_wp_error( $chat_res ) ) {
			return $chat_res;
		}
		$chat_json = json_decode( wp_remote_retrieve_body( $chat_res ), true );
		if ( empty( $chat_json['ok'] ) ) {
			return new WP_Error(
				'telegram_chat_invalid',
				sprintf(
					/* translators: 1: Telegram error, 2: bot username */
					__( 'Chat ID access failed: %1$s. Ensure @%2$s is an Administrator of the channel.', 'royal-post2social' ),
					(string) ( $chat_json['description'] ?? __( 'Unknown error', 'royal-post2social' ) ),
					$bot_username
				)
			);
		}

		$chat_data  = is_array( $chat_json['result'] ?? null ) ? $chat_json['result'] : array();
		$chat_title = (string) ( $chat_data['title'] ?? ( ! empty( $chat_data['username'] ) ? '@' . $chat_data['username'] : $chat_id ) );
		$chat_user  = (string) ( $chat_data['username'] ?? '' );

		return array(
			'label'          => $chat_title,
			'auth_type'      => 'direct',
			'credentials'    => array(
				'bot_token' => $bot_token,
				'chat_id'   => $chat_id,
			),
			'remote_user_id' => (string) ( $chat_data['id'] ?? $chat_id ),
			'meta'           => array(
				'bot_username'  => $bot_username,
				'chat_title'    => $chat_title,
				'chat_username' => $chat_user,
				'chat_type'     => (string) ( $chat_data['type'] ?? 'channel' ),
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
				/* translators: %s: Telegram channel title */
				__( 'Telegram channel "%s" verified successfully.', 'royal-post2social' ),
				(string) $res['label']
			),
		);
	}

	public function sync_channels( array $account ) {
		$meta     = $account['meta'] ?? array();
		$chat_id  = (string) ( $account['credentials']['chat_id'] ?? '' );
		$username = (string) ( $meta['chat_username'] ?? '' );

		return array(
			array(
				'remote_channel_id' => (string) ( $account['remote_user_id'] ?: $chat_id ),
				'network'           => 'telegram',
				'name'              => (string) ( $meta['chat_title'] ?? $account['label'] ?? $chat_id ),
				'handle'            => '' !== $username ? '@' . $username : $chat_id,
				'avatar_url'        => '',
				'profile_url'       => '' !== $username ? 'https://t.me/' . $username : '',
				'channel_type'      => (string) ( $meta['chat_type'] ?? 'channel' ),
				'meta'              => $meta,
			),
		);
	}

	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array {
		$bot_token = trim( (string) ( $account['credentials']['bot_token'] ?? '' ) );
		$chat_id   = self::normalize_chat_id( (string) ( $account['credentials']['chat_id'] ?? '' ) );

		$text = $payload->text;
		if ( '' !== $payload->link_url && false === strpos( $text, $payload->link_url ) ) {
			$text .= "\n\n" . $payload->link_url;
		}

		$image    = $payload->first_image();
		$response = null;

		if ( $image && ! empty( $image['url'] ) && ! RWSP_Media::is_non_public_url( $image['url'] ) ) {
			$caption  = mb_strlen( $text ) > 1024 ? mb_substr( $text, 0, 1020 ) . '...' : $text;
			$response = wp_remote_post(
				"https://api.telegram.org/bot{$bot_token}/sendPhoto",
				array(
					'timeout' => 25,
					'body'    => array(
						'chat_id' => $chat_id,
						'photo'   => $image['url'],
						'caption' => $caption,
					),
				)
			);

			$json = ! is_wp_error( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
			if ( is_wp_error( $response ) || empty( $json['ok'] ) ) {
				$response = null; // Fallback to text message.
			}
		}

		if ( null === $response ) {
			$response = wp_remote_post(
				"https://api.telegram.org/bot{$bot_token}/sendMessage",
				array(
					'timeout' => 20,
					'body'    => array(
						'chat_id'                  => $chat_id,
						'text'                     => mb_substr( $text, 0, 4096 ),
						'disable_web_page_preview' => false,
					),
				)
			);
		}

		if ( is_wp_error( $response ) ) {
			return array(
				'success'        => false,
				'remote_post_id' => '',
				'remote_url'     => '',
				'scheduled_for'  => '',
				'error'          => $response->get_error_message(),
				'raw_response'   => null,
			);
		}

		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $json['ok'] ) ) {
			$msg_id   = (string) ( $json['result']['message_id'] ?? '' );
			$username = (string) ( $json['result']['chat']['username'] ?? '' );
			$url      = ( '' !== $username && '' !== $msg_id ) ? "https://t.me/{$username}/{$msg_id}" : '';
			return array(
				'success'        => true,
				'remote_post_id' => $msg_id,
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
			'error'          => (string) ( $json['description'] ?? __( 'Telegram API request failed.', 'royal-post2social' ) ),
			'raw_response'   => $json,
		);
	}
}
