<?php
/**
 * WP-Cron scheduler for processing due scheduled social posts safely with atomic locking.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Scheduler {

	const CRON_HOOK = 'rwsp_process_scheduled_posts';

	/**
	 * Register cron interval and execution hook.
	 */
	public static function init(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'register_cron_intervals' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'process_due_posts' ) );
	}

	/**
	 * Register 5-minute interval.
	 *
	 * @param array<string, array<string, mixed>> $schedules Existing WP cron schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_cron_intervals( array $schedules ): array {
		if ( ! isset( $schedules['rwsp_5min'] ) ) {
			$schedules['rwsp_5min'] = array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every 5 Minutes (Royal Post2Social)', 'royal-post2social' ),
			);
		}
		return $schedules;
	}

	/**
	 * Process all due scheduled social posts (UTC scheduled_at <= now).
	 */
	public static function process_due_posts(): int {
		if ( ! RWSP_Crypto::acquire_lock( 'scheduler_run', 90, 2 ) ) {
			return 0;
		}

		$processed = 0;

		try {
			global $wpdb;

			$p_table = RWSP_DB::posts_table();
			$t_table = RWSP_DB::targets_table();
			$now_utc = gmdate( 'Y-m-d H:i:s' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$due_posts = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE status = %s AND scheduled_at IS NOT NULL AND scheduled_at <= %s ORDER BY scheduled_at ASC LIMIT 20',
					$p_table,
					'scheduled',
					$now_utc
				),
				ARRAY_A
			);

			if ( ! is_array( $due_posts ) || empty( $due_posts ) ) {
				return 0;
			}

			$settings  = RWSP_DB::get_settings();
			$test_mode = ! empty( $settings['test_mode'] );

			foreach ( $due_posts as $post_row ) {
				$sp_id = (int) $post_row['id'];

				// Mark processing atomically so overlapping runs never pick it up.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$claimed = $wpdb->update(
					$p_table,
					array(
						'status'     => 'processing',
						'updated_at' => current_time( 'mysql' ),
					),
					array(
						'id'     => $sp_id,
						'status' => 'scheduled',
					)
				);
				if ( ! $claimed ) {
					continue;
				}

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$targets = $wpdb->get_results(
					$wpdb->prepare( 'SELECT * FROM %i WHERE social_post_id = %d AND status IN (%s, %s)', $t_table, $sp_id, 'scheduled', 'pending' ),
					ARRAY_A
				);

				$media = json_decode( (string) ( $post_row['media_json'] ?? '' ), true );
				$media = is_array( $media ) ? $media : array();

				foreach ( (array) $targets as $target ) {
					$channel = RWSP_Accounts::get_channel( (int) $target['channel_id'] );
					if ( ! $channel ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$wpdb->update(
							$t_table,
							array(
								'status'        => 'failed',
								'error_message' => __( 'Target channel was deleted.', 'royal-post2social' ),
								'updated_at'    => current_time( 'mysql' ),
							),
							array( 'id' => (int) $target['id'] )
						);
						continue;
					}

					$saved        = json_decode( (string) ( $target['payload_json'] ?? '' ), true );
					$payload_args = is_array( $saved ) ? $saved : array();
					if ( empty( $payload_args['text'] ) ) {
						$payload_args['text']     = (string) $post_row['content'];
						$payload_args['title']    = (string) $post_row['title'];
						$payload_args['link_url'] = (string) $post_row['link_url'];
						$payload_args['media']    = $media;
					}
					$payload_args['schedule_mode']  = 'shareNow';
					$payload_args['scheduled_at']   = '';
					$payload_args['social_post_id'] = $sp_id;
					$payload_args['wp_post_id']     = (int) $post_row['wp_post_id'];
					$payload_args['action']         = 'scheduled';

					RWSP_Publisher::dispatch_target(
						(int) $target['id'],
						$channel,
						new RWSP_Publish_Payload( $payload_args ),
						$test_mode
					);
				}

				RWSP_Publisher::refresh_social_post_status( $sp_id );
				$processed++;
			}
		} finally {
			RWSP_Crypto::release_lock( 'scheduler_run' );
		}

		return $processed;
	}
}
