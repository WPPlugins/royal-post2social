<?php
/**
 * Media Engine: Featured image, first content image, local path resolution, and media resolution filters.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Media {

	/**
	 * Resolve normalized media items for a WP_Post and rule.
	 *
	 * @param WP_Post              $post               Post object.
	 * @param array<string, mixed> $rule               Rule configuration.
	 * @param string               $network            Target network slug.
	 * @param string               $override_image_url Optional per-post image URL override.
	 * @param string               $override_video_url Optional per-post video URL override.
	 * @return array{media:array<int, array<string, string>>, notes:array<int, string>}
	 */
	public static function resolve_for_post( WP_Post $post, array $rule, string $network, string $override_image_url = '', string $override_video_url = '' ): array {
		$mode  = (string) ( $rule['media_mode'] ?? 'featured_or_first' );
		$notes = array();
		$media = array();

		if ( 'none' === $mode || 'link_preview' === $mode ) {
			return array(
				'media' => array(),
				'notes' => $notes,
			);
		}

		// Allow extensions to customize or override resolved media items.
		$pro_result = apply_filters( 'rwsp_resolve_media_items', null, $post, $rule, $network, $override_image_url, $override_video_url );
		if ( is_array( $pro_result ) && isset( $pro_result['media'] ) ) {
			return $pro_result;
		}

		if ( '' !== $override_image_url ) {
			$media[] = self::build_item_from_url( $override_image_url, get_the_title( $post ), 'image' );
		} else {
			$thumb_id = get_post_thumbnail_id( (int) $post->ID );
			if ( $thumb_id ) {
				$thumb_url = wp_get_attachment_url( $thumb_id );
				$alt       = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
				if ( $thumb_url ) {
					$media[] = self::build_item_from_url( $thumb_url, $alt ?: get_the_title( $post ), 'image', (int) $thumb_id );
				}
			}

			if ( empty( $media ) && 'featured_or_first' === $mode ) {
				$first = self::extract_first_content_image( (string) $post->post_content );
				if ( '' !== $first ) {
					$media[] = self::build_item_from_url( $first, get_the_title( $post ), 'image' );
				}
			}
		}

		return array(
			'media' => $media,
			'notes' => $notes,
		);
	}

	/**
	 * Build a normalized media item array from a URL and optional attachment ID.
	 *
	 * @return array<string, string>
	 */
	public static function build_item_from_url( string $url, string $alt = '', string $type = 'image', int $attachment_id = 0 ): array {
		$path = '';
		if ( $attachment_id > 0 ) {
			$attached = get_attached_file( $attachment_id );
			if ( is_string( $attached ) && is_file( $attached ) ) {
				$path = $attached;
			}
		}
		if ( '' === $path ) {
			$path = self::url_to_local_path( $url );
		}

		$ft   = wp_check_filetype( $path ?: (string) wp_parse_url( $url, PHP_URL_PATH ) );
		$mime = ! empty( $ft['type'] ) ? (string) $ft['type'] : ( 'video' === $type ? 'video/mp4' : 'image/jpeg' );

		return array(
			'type' => $type,
			'url'  => $url,
			'path' => $path,
			'alt'  => html_entity_decode( wp_strip_all_tags( $alt ), ENT_QUOTES, 'UTF-8' ),
			'mime' => $mime,
		);
	}

	/**
	 * Resolve a WordPress uploads URL back to its local disk path when hosted on this site.
	 */
	public static function url_to_local_path( string $url ): string {
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['baseurl'] ) && ! empty( $uploads['basedir'] ) ) {
			$base_url = rtrim( (string) $uploads['baseurl'], '/' );
			$clean    = preg_replace( '#^https?://#i', '', $url );
			$base_no  = preg_replace( '#^https?://#i', '', $base_url );
			if ( 0 === strpos( (string) $clean, (string) $base_no ) ) {
				$rel       = substr( (string) $clean, strlen( (string) $base_no ) );
				$rel       = strtok( $rel, '?' );
				$candidate = wp_normalize_path( rtrim( (string) $uploads['basedir'], '/\\' ) . '/' . ltrim( (string) $rel, '/\\' ) );
				if ( is_file( $candidate ) && is_readable( $candidate ) ) {
					return $candidate;
				}
			}
		}
		return '';
	}

	/**
	 * Read raw binary bytes from a local disk path using WordPress WP_Filesystem.
	 */
	public static function read_local_file_bytes( string $path ): ?string {
		if ( '' === $path || ! is_file( $path ) || ! is_readable( $path ) ) {
			return null;
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem instanceof WP_Filesystem_Base ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
			$bytes = $wp_filesystem->get_contents( $path );
			return is_string( $bytes ) ? $bytes : null;
		}

		if ( ! class_exists( 'WP_Filesystem_Direct' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}

		$direct = new WP_Filesystem_Direct( null );
		$bytes  = $direct->get_contents( $path );
		return is_string( $bytes ) ? $bytes : null;
	}

	/**
	 * Read binary bytes for a media item (prefers local file, falls back to wp_remote_get).
	 *
	 * @param array<string, string> $item Media item.
	 * @return array{bytes:string, mime:string, filename:string}|null
	 */
	public static function read_media_bytes( array $item ): ?array {
		$path = trim( (string) ( $item['path'] ?? '' ) );
		$url  = trim( (string) ( $item['url'] ?? '' ) );

		if ( '' !== $path && is_file( $path ) && is_readable( $path ) ) {
			$bytes = self::read_local_file_bytes( $path );
			if ( is_string( $bytes ) && '' !== $bytes ) {
				$filename = basename( $path );
				$ft       = wp_check_filetype( $filename );
				$mime     = ! empty( $ft['type'] ) ? (string) $ft['type'] : (string) ( $item['mime'] ?? 'image/jpeg' );
				return array(
					'bytes'    => $bytes,
					'mime'     => $mime,
					'filename' => $filename,
				);
			}
		}

		if ( '' !== $url && ! self::is_non_public_url( $url ) ) {
			$res = wp_remote_get( $url, array( 'timeout' => 20 ) );
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
				$bytes = wp_remote_retrieve_body( $res );
				if ( '' !== $bytes ) {
					$url_path = (string) wp_parse_url( $url, PHP_URL_PATH );
					$filename = basename( $url_path ?: 'image.jpg' );
					$mime     = (string) wp_remote_retrieve_header( $res, 'content-type' );
					if ( false !== strpos( $mime, ';' ) ) {
						$mime = trim( explode( ';', $mime )[0] );
					}
					if ( '' === $mime ) {
						$ft   = wp_check_filetype( $filename );
						$mime = ! empty( $ft['type'] ) ? (string) $ft['type'] : 'image/jpeg';
					}
					return array(
						'bytes'    => $bytes,
						'mime'     => $mime,
						'filename' => $filename,
					);
				}
			}
		}

		return null;
	}

	/**
	 * Extract first <img src="..."> URL from post HTML.
	 */
	public static function extract_first_content_image( string $content ): string {
		if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
			return esc_url_raw( $m[1] );
		}
		return '';
	}

	/**
	 * Check whether URL uses HTTPS.
	 */
	public static function is_https_url( string $url ): bool {
		return 0 === stripos( trim( $url ), 'https://' );
	}

	/**
	 * Check whether URL resolves to localhost, .test/.local, or a private/reserved IP.
	 */
	public static function is_non_public_url( string $url ): bool {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host || 'localhost' === $host || '::1' === $host ) {
			return true;
		}
		foreach ( array( '.test', '.local', '.localhost' ) as $suffix ) {
			if ( strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix ) {
				return true;
			}
		}
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return false === filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}
		return false;
	}
}
