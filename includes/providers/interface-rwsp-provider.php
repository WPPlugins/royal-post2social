<?php
/**
 * Unified provider interface implemented by all hubs, OAuth networks, and direct channels.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

interface RWSP_Provider_Interface {

	/**
	 * Unique provider slug (e.g., buffer, zernio, telegram, bluesky).
	 */
	public function get_slug(): string;

	/**
	 * Human-readable provider label.
	 */
	public function get_label(): string;

	/**
	 * Provider category: hub | oauth_direct | direct_token | webhook.
	 */
	public function get_category(): string;

	/**
	 * Short description shown on the Accounts & Channels screen.
	 */
	public function get_description(): string;

	/**
	 * Documentation or API key signup URL.
	 */
	public function get_docs_url(): string;

	/**
	 * Supported capabilities map.
	 *
	 * @return array<string, bool>
	 */
	public function get_capabilities(): array;

	/**
	 * Form field schema for connecting via API keys/tokens/webhooks.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_connection_fields(): array;

	/**
	 * Validate credentials and return account metadata + normalized initial channels.
	 *
	 * @param array<string, mixed> $credentials Submitted form credentials.
	 * @return array<string, mixed>|WP_Error
	 */
	public function connect( array $credentials );

	/**
	 * Verify an existing stored account's credentials/tokens.
	 *
	 * @param array<string, mixed> $account Hydrated account row (with decoded `credentials`).
	 * @return array<string, mixed>|WP_Error
	 */
	public function test_connection( array $account );

	/**
	 * Fetch/sync channels for a stored account.
	 *
	 * @param array<string, mixed> $account Hydrated account row.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function sync_channels( array $account );

	/**
	 * Publish or schedule a normalized payload to a channel.
	 *
	 * @param array<string, mixed> $account Hydrated account row.
	 * @param array<string, mixed> $channel Channel row (with decoded `meta`).
	 * @param RWSP_Publish_Payload $payload Normalized publish payload.
	 * @return array{success:bool, remote_post_id:string, remote_url:string, scheduled_for:string, error:string, raw_response:mixed}
	 */
	public function publish( array $account, array $channel, RWSP_Publish_Payload $payload ): array;
}
