<?php
/**
 * Normalized publish payload DTO passed to every provider adapter.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Publish_Payload {

	public string $text = '';
	public string $title = '';
	public string $link_url = '';

	/**
	 * List of normalized media items: [ ['type' => 'image'|'video', 'url' => string, 'path' => string, 'alt' => string, 'mime' => string] ]
	 *
	 * @var array<int, array<string, string>>
	 */
	public array $media = array();

	public string $schedule_mode = 'shareNow';
	public string $scheduled_at = '';
	public bool $is_draft = false;

	/**
	 * Provider/network-specific metadata (e.g. facebook, instagram, pinterest, google, youtube, tiktok).
	 *
	 * @var array<string, mixed>
	 */
	public array $network_meta = array();

	public int $wp_post_id = 0;
	public int $social_post_id = 0;
	public string $action = 'publish';

	/**
	 * @var array<string, mixed>
	 */
	public array $rule = array();

	/**
	 * @param array<string, mixed> $args Initial field map.
	 */
	public function __construct( array $args = array() ) {
		foreach ( $args as $key => $val ) {
			if ( property_exists( $this, $key ) ) {
				$this->$key = $val;
			}
		}
	}

	/**
	 * First image media item, if present.
	 *
	 * @return array<string, string>|null
	 */
	public function first_image(): ?array {
		foreach ( $this->media as $item ) {
			if ( ( $item['type'] ?? 'image' ) === 'image' && ! empty( $item['url'] ) ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * First video media item, if present.
	 *
	 * @return array<string, string>|null
	 */
	public function first_video(): ?array {
		foreach ( $this->media as $item ) {
			if ( ( $item['type'] ?? '' ) === 'video' && ! empty( $item['url'] ) ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * Convert to array for logging/dry-run inspection.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'text'          => $this->text,
			'title'         => $this->title,
			'link_url'      => $this->link_url,
			'media'         => $this->media,
			'schedule_mode' => $this->schedule_mode,
			'scheduled_at'  => $this->scheduled_at,
			'is_draft'      => $this->is_draft,
			'network_meta'  => $this->network_meta,
			'wp_post_id'    => $this->wp_post_id,
			'action'        => $this->action,
		);
	}
}
