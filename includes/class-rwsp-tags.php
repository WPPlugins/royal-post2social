<?php
/**
 * Dynamic Status Tags, Multilingual Language Detection, and URL Shortener hook engine.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Tags {

	/**
	 * Parse all dynamic tags in a status template for a given WP_Post.
	 */
	public static function parse( string $template, WP_Post $post ): string {
		if ( '' === $template ) {
			return '';
		}

		$post_id = (int) $post->ID;

		$text = preg_replace_callback(
			'/\{([a-zA-Z0-9_:\(\)\-]+)\}/',
			function ( array $matches ) use ( $post, $post_id ): string {
				$token = (string) $matches[1];
				$value = self::resolve_token( $token, $post, $post_id );
				return null === $value ? $matches[0] : (string) $value;
			},
			$template
		);

		/**
		 * Filter resolved status text after tag parsing.
		 *
		 * @param string  $text     Parsed text.
		 * @param string  $template Original template.
		 * @param WP_Post $post     Post object.
		 */
		$text = apply_filters( 'rwsp_status_tags_parsed', (string) $text, $template, $post );

		return trim( (string) $text );
	}

	/**
	 * Resolve a single tag token or return null if unresolved.
	 */
	private static function resolve_token( string $token, WP_Post $post, int $post_id ): ?string {
		// Allow extensions to resolve additional dynamic tag tokens.
		$ext = apply_filters( 'rwsp_resolve_tag_token', null, $token, $post );
		if ( null !== $ext ) {
			return (string) $ext;
		}

		// Excerpt / Content slicing: {excerpt:words(30)}, {content:characters(200)}
		if ( preg_match( '/^(excerpt|content):(words|characters)\((\d+)\)$/', $token, $m ) ) {
			$source = self::get_source_text( $m[1], $post );
			$limit  = max( 1, (int) $m[3] );
			if ( 'words' === $m[2] ) {
				return wp_trim_words( $source, $limit, '...' );
			}
			return self::truncate_chars( $source, $limit );
		}

		// Custom date format: {date(Y-m-d)}
		if ( preg_match( '/^date\(([^)]+)\)$/', $token, $m ) ) {
			return (string) get_the_date( $m[1], $post );
		}

		// Taxonomy formatted: {taxonomy_category:hashtags} / :mentions / :names
		if ( preg_match( '/^taxonomy_([a-zA-Z0-9_\-]+):(hashtags|mentions|names)$/', $token, $m ) ) {
			return self::format_taxonomy_terms( $post_id, $m[1], $m[2] );
		}

		// Plain taxonomy: {taxonomy_category}
		if ( 0 === strpos( $token, 'taxonomy_' ) ) {
			return self::format_taxonomy_terms( $post_id, substr( $token, 9 ), 'names' );
		}

		switch ( $token ) {
			case 'title':
				return html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );

			case 'excerpt':
				return self::get_source_text( 'excerpt', $post );

			case 'content':
				return self::get_source_text( 'content', $post );

			case 'url':
				return self::maybe_shorten_url( (string) get_permalink( $post ), $post );

			case 'short_url':
				return (string) wp_get_shortlink( $post_id );

			case 'sitename':
				return html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );

			case 'date':
				return (string) get_the_date( '', $post );

			case 'author':
				return (string) get_the_author_meta( 'display_name', (int) $post->post_author );

			case 'categories':
				return self::format_taxonomy_terms( $post_id, 'category', 'names' );

			case 'tags':
				return self::format_taxonomy_terms( $post_id, 'post_tag', 'names' );

			case 'hashtags':
				$tags = self::format_taxonomy_terms( $post_id, 'post_tag', 'hashtags' );
				if ( '' !== $tags ) {
					return $tags;
				}
				return self::format_taxonomy_terms( $post_id, 'category', 'hashtags' );

			case 'language_code':
				return self::get_post_language_code( $post_id );

			case 'language':
				return self::get_post_language_name( $post_id );
		}

		return null;
	}

	/**
	 * Detect post language code via Polylang, WPML, or WordPress site locale.
	 */
	public static function get_post_language_code( int $post_id ): string {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$lang = pll_get_post_language( $post_id, 'slug' );
			if ( is_string( $lang ) && '' !== $lang ) {
				return strtolower( $lang );
			}
		}

		if ( has_filter( 'wpml_post_language_details' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public filter hook.
			$details = apply_filters( 'wpml_post_language_details', null, $post_id );
			if ( is_array( $details ) && ! empty( $details['language_code'] ) ) {
				return strtolower( (string) $details['language_code'] );
			}
		}

		$locale = get_locale();
		$parts  = explode( '_', (string) $locale );
		return strtolower( (string) ( $parts[0] ?: 'en' ) );
	}

	/**
	 * Detect human-readable language name for a post.
	 */
	public static function get_post_language_name( int $post_id ): string {
		if ( function_exists( 'pll_get_post_language' ) ) {
			$name = pll_get_post_language( $post_id, 'name' );
			if ( is_string( $name ) && '' !== $name ) {
				return $name;
			}
		}

		if ( has_filter( 'wpml_post_language_details' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public filter hook.
			$details = apply_filters( 'wpml_post_language_details', null, $post_id );
			if ( is_array( $details ) && ! empty( $details['display_name'] ) ) {
				return (string) $details['display_name'];
			}
		}

		return strtoupper( self::get_post_language_code( $post_id ) );
	}

	/**
	 * Return clean plain text excerpt or content for a post.
	 */
	public static function get_source_text( string $type, WP_Post $post ): string {
		$raw = ( 'excerpt' === $type && '' !== trim( (string) $post->post_excerpt ) )
			? (string) $post->post_excerpt
			: (string) $post->post_content;

		$raw = strip_shortcodes( $raw );
		$raw = wp_strip_all_tags( $raw );
		$raw = html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' );
		$raw = preg_replace( '/\s+/u', ' ', $raw );

		return trim( (string) $raw );
	}

	/**
	 * Format taxonomy terms as comma-separated names, #hashtags, or @mentions.
	 */
	public static function format_taxonomy_terms( int $post_id, string $taxonomy, string $mode = 'names' ): string {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}
		$terms = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}

		if ( 'hashtags' === $mode ) {
			$out = array();
			foreach ( $terms as $term ) {
				$clean = preg_replace( '/[^\p{L}\p{N}_]+/u', '', (string) $term );
				if ( '' !== $clean ) {
					$out[] = '#' . $clean;
				}
			}
			return implode( ' ', array_unique( $out ) );
		}

		if ( 'mentions' === $mode ) {
			$out = array();
			foreach ( $terms as $term ) {
				$clean = preg_replace( '/[^\p{L}\p{N}_]+/u', '', (string) $term );
				if ( '' !== $clean ) {
					$out[] = '@' . $clean;
				}
			}
			return implode( ' ', array_unique( $out ) );
		}

		return implode( ', ', array_map( 'strval', $terms ) );
	}

	/**
	 * Shorten a permalink if a URL shortener extension/setting is active.
	 */
	public static function maybe_shorten_url( string $url, WP_Post $post ): string {
		if ( '' === $url ) {
			return '';
		}
		return (string) apply_filters( 'rwsp_shorten_url', $url, $post );
	}

	/**
	 * Multibyte-safe character truncation.
	 */
	public static function truncate_chars( string $text, int $max_chars ): string {
		if ( $max_chars <= 0 || mb_strlen( $text ) <= $max_chars ) {
			return $text;
		}
		return rtrim( mb_substr( $text, 0, max( 1, $max_chars - 3 ) ) ) . '...';
	}

	/**
	 * Return list of clickable tag chips for the Rules UI & `{` autocomplete.
	 *
	 * @return array<string, array<int, array{tag:string, label:string}>>
	 */
	public static function get_tag_chips(): array {
		$groups = array(
			__( 'Core Post', 'royal-post2social' ) => array(
				array( 'tag' => '{title}', 'label' => __( 'Post Title', 'royal-post2social' ) ),
				array( 'tag' => '{excerpt:words(30)}', 'label' => __( 'Excerpt (30 words)', 'royal-post2social' ) ),
				array( 'tag' => '{content:characters(200)}', 'label' => __( 'Content (200 chars)', 'royal-post2social' ) ),
				array( 'tag' => '{url}', 'label' => __( 'Post URL', 'royal-post2social' ) ),
				array( 'tag' => '{short_url}', 'label' => __( 'Short URL', 'royal-post2social' ) ),
				array( 'tag' => '{sitename}', 'label' => __( 'Site Name', 'royal-post2social' ) ),
				array( 'tag' => '{author}', 'label' => __( 'Author Name', 'royal-post2social' ) ),
				array( 'tag' => '{date}', 'label' => __( 'Publish Date', 'royal-post2social' ) ),
			),
			__( 'Taxonomies & Language', 'royal-post2social' ) => array(
				array( 'tag' => '{hashtags}', 'label' => __( 'Auto Hashtags', 'royal-post2social' ) ),
				array( 'tag' => '{categories}', 'label' => __( 'Categories', 'royal-post2social' ) ),
				array( 'tag' => '{tags}', 'label' => __( 'Tags', 'royal-post2social' ) ),
				array( 'tag' => '{taxonomy_category:hashtags}', 'label' => __( 'Category Hashtags', 'royal-post2social' ) ),
				array( 'tag' => '{language}', 'label' => __( 'Post Language', 'royal-post2social' ) ),
				array( 'tag' => '{language_code}', 'label' => __( 'Language Code', 'royal-post2social' ) ),
			),
		);

		return (array) apply_filters( 'rwsp_available_tag_chips', $groups );
	}
}
