<?php
/**
 * Authenticated WordPress REST API endpoints (`rwsp/v1`).
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Rest {

	const NAMESPACE = 'rwsp/v1';

	/**
	 * Register REST routes.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/posts',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_posts' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_post' ),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/calendar',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_calendar_events' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/targets/(?P<id>\d+)/retry',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'retry_target' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);
	}

	public static function check_permission(): bool {
		return RWSP_DB::current_user_can_access( 'rest' );
	}

	public static function get_posts( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$p_table = RWSP_DB::posts_table();
		$t_table = RWSP_DB::targets_table();
		$c_table = RWSP_DB::channels_table();

		$status      = sanitize_key( (string) $request->get_param( 'status' ) );
		$source      = sanitize_key( (string) $request->get_param( 'source' ) );
		$search      = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$search_like = '' !== $search ? '%' . $wpdb->esc_like( $search ) . '%' : '';
		$per_page    = max( 1, min( 100, absint( $request->get_param( 'per_page' ) ?: 20 ) ) );
		$page        = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$offset      = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i
				WHERE (%s = %s OR status = %s)
				AND (%s = %s OR source = %s)
				AND (%s = %s OR (title LIKE %s OR content LIKE %s))
				ORDER BY id DESC LIMIT %d OFFSET %d',
				$p_table,
				$status,
				'',
				$status,
				$source,
				'',
				$source,
				$search_like,
				'',
				$search_like,
				$search_like,
				$per_page,
				$offset
			),
			ARRAY_A
		);
		$rows = is_array( $rows ) ? $rows : array();

		foreach ( $rows as &$row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$targets = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT t.*, c.name AS channel_name FROM %i t LEFT JOIN %i c ON c.id = t.channel_id WHERE t.social_post_id = %d',
					$t_table,
					$c_table,
					(int) $row['id']
				),
				ARRAY_A
			);
			$row['targets'] = is_array( $targets ) ? $targets : array();
		}

		return new WP_REST_Response( array( 'items' => $rows ), 200 );
	}

	public static function create_post( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$result = RWSP_Publisher::create_manual_post( $params );
		return new WP_REST_Response( $result, $result['success'] ? 200 : 422 );
	}

	public static function get_calendar_events( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$year  = absint( $request->get_param( 'year' ) ?: gmdate( 'Y' ) );
		$month = absint( $request->get_param( 'month' ) ?: gmdate( 'n' ) );
		$start = sprintf( '%04d-%02d-01 00:00:00', $year, $month );
		$end   = gmdate( 'Y-m-t 23:59:59', strtotime( $start ) );

		$p_table = RWSP_DB::posts_table();
		$t_table = RWSP_DB::targets_table();
		$c_table = RWSP_DB::channels_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE COALESCE(scheduled_at, created_at) BETWEEN %s AND %s ORDER BY COALESCE(scheduled_at, created_at) ASC',
				$p_table,
				$start,
				$end
			),
			ARRAY_A
		);

		$events = array();
		foreach ( (array) $posts as $p ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$targets = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT t.id, t.network, t.status, t.error_message, c.name AS channel_name FROM %i t LEFT JOIN %i c ON c.id = t.channel_id WHERE t.social_post_id = %d',
					$t_table,
					$c_table,
					(int) $p['id']
				),
				ARRAY_A
			);

			$local_dt = ! empty( $p['scheduled_at'] )
				? get_date_from_gmt( (string) $p['scheduled_at'], 'Y-m-d H:i' )
				: mysql2date( 'Y-m-d H:i', (string) $p['created_at'], false );

			$events[] = array(
				'id'       => (int) $p['id'],
				'title'    => (string) $p['title'],
				'content'  => wp_trim_words( (string) $p['content'], 20 ),
				'status'   => (string) $p['status'],
				'source'   => (string) $p['source'],
				'date'     => substr( $local_dt, 0, 10 ),
				'time'     => substr( $local_dt, 11, 5 ),
				'targets'  => is_array( $targets ) ? $targets : array(),
			);
		}

		return new WP_REST_Response( array( 'events' => $events ), 200 );
	}

	public static function retry_target( WP_REST_Request $request ): WP_REST_Response {
		$id  = absint( $request->get_param( 'id' ) );
		$res = RWSP_Publisher::retry_target( $id, true );
		return new WP_REST_Response( $res, $res['success'] ? 200 : 422 );
	}
}
