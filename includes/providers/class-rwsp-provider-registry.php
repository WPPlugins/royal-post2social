<?php
/**
 * Central registry for all scheduling hubs, OAuth networks, and direct channel providers.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Provider_Registry {

	/**
	 * Registered providers keyed by slug.
	 *
	 * @var array<string, RWSP_Provider_Interface>
	 */
	private static array $providers = array();

	private static bool $initialized = false;

	/**
	 * Register built-in providers and allow extensions to register more.
	 */
	public static function init(): void {
		if ( self::$initialized ) {
			return;
		}
		self::$initialized = true;

		// Scheduling Hubs (API Key).
		self::register( new RWSP_Provider_Buffer() );
		self::register( new RWSP_Provider_Zernio() );

		// Direct Token & Webhook Channels.
		self::register( new RWSP_Provider_Telegram() );
		self::register( new RWSP_Provider_Bluesky() );
		self::register( new RWSP_Provider_Mastodon() );
		self::register( new RWSP_Provider_Discord() );
		self::register( new RWSP_Provider_Slack() );

		/**
		 * Allow extensions to register additional providers or replace existing ones.
		 */
		do_action( 'rwsp_register_providers' );
	}

	/**
	 * Register or replace a provider instance.
	 */
	public static function register( RWSP_Provider_Interface $provider ): void {
		self::$providers[ $provider->get_slug() ] = $provider;
	}

	/**
	 * Get a provider by slug.
	 */
	public static function get( string $slug ): ?RWSP_Provider_Interface {
		self::init();
		return self::$providers[ $slug ] ?? null;
	}

	/**
	 * Return all registered providers.
	 *
	 * @return array<string, RWSP_Provider_Interface>
	 */
	public static function all(): array {
		self::init();
		return self::$providers;
	}

	/**
	 * Return providers grouped by category.
	 *
	 * @return array<string, array<string, RWSP_Provider_Interface>>
	 */
	public static function grouped(): array {
		self::init();
		$groups = array(
			'hub'          => array(),
			'oauth_direct' => array(),
			'direct_token' => array(),
			'webhook'      => array(),
		);
		foreach ( self::$providers as $slug => $provider ) {
			$cat = $provider->get_category();
			if ( ! isset( $groups[ $cat ] ) ) {
				$groups[ $cat ] = array();
			}
			$groups[ $cat ][ $slug ] = $provider;
		}
		return $groups;
	}

	/**
	 * Human-readable network label.
	 */
	public static function get_network_label( string $network ): string {
		$map = array(
			'facebook'          => __( 'Facebook', 'royal-post2social' ),
			'instagram'         => __( 'Instagram', 'royal-post2social' ),
			'linkedin'          => __( 'LinkedIn', 'royal-post2social' ),
			'linkedin_personal' => __( 'LinkedIn (Personal)', 'royal-post2social' ),
			'linkedin_company'  => __( 'LinkedIn (Company)', 'royal-post2social' ),
			'twitter'           => __( 'X (Twitter)', 'royal-post2social' ),
			'x'                 => __( 'X (Twitter)', 'royal-post2social' ),
			'google_business'   => __( 'Google Business Profile', 'royal-post2social' ),
			'googlebusiness'    => __( 'Google Business Profile', 'royal-post2social' ),
			'pinterest'         => __( 'Pinterest', 'royal-post2social' ),
			'threads'           => __( 'Threads', 'royal-post2social' ),
			'bluesky'           => __( 'Bluesky', 'royal-post2social' ),
			'mastodon'          => __( 'Mastodon', 'royal-post2social' ),
			'tiktok'            => __( 'TikTok', 'royal-post2social' ),
			'youtube'           => __( 'YouTube', 'royal-post2social' ),
			'telegram'          => __( 'Telegram', 'royal-post2social' ),
			'discord'           => __( 'Discord', 'royal-post2social' ),
			'slack'             => __( 'Slack', 'royal-post2social' ),
		);
		$map = (array) apply_filters( 'rwsp_network_labels', $map );
		$key = strtolower( trim( $network ) );
		return $map[ $key ] ?? ucfirst( str_replace( '_', ' ', $key ) );
	}

	/**
	 * Brand accent color per network for clean admin badges.
	 */
	public static function get_network_color( string $network ): string {
		$map = array(
			'facebook'          => '#1877F2',
			'instagram'         => '#E1306C',
			'linkedin'          => '#0A66C2',
			'linkedin_personal' => '#0A66C2',
			'linkedin_company'  => '#0A66C2',
			'twitter'           => '#111827',
			'x'                 => '#111827',
			'google_business'   => '#4285F4',
			'googlebusiness'    => '#4285F4',
			'pinterest'         => '#E60023',
			'threads'           => '#111827',
			'bluesky'           => '#0285FF',
			'mastodon'          => '#6364FF',
			'tiktok'            => '#111827',
			'youtube'           => '#FF0000',
			'telegram'          => '#26A5E4',
			'discord'           => '#5865F2',
			'slack'             => '#4A154B',
		);
		$map = (array) apply_filters( 'rwsp_network_colors', $map );
		return $map[ strtolower( trim( $network ) ) ] ?? '#475569';
	}

	/**
	 * Maximum recommended character limit per network (for Composer counters).
	 */
	public static function get_network_char_limit( string $network ): int {
		$map = array(
			'twitter'           => 280,
			'x'                 => 280,
			'bluesky'           => 300,
			'mastodon'          => 500,
			'threads'           => 500,
			'pinterest'         => 500,
			'google_business'   => 1500,
			'instagram'         => 2200,
			'tiktok'            => 2200,
			'linkedin'          => 3000,
			'linkedin_personal' => 3000,
			'linkedin_company'  => 3000,
			'telegram'          => 4096,
			'discord'           => 2000,
			'slack'             => 4000,
			'youtube'           => 5000,
			'facebook'          => 63206,
		);
		return $map[ strtolower( trim( $network ) ) ] ?? 2000;
	}
}
