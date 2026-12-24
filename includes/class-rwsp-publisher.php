<?php
/**
 * Unified Publishing Engine: WordPress Auto-Publish, Manual Social Posts, Per-Channel Targets, and Retry.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Publisher {

	const ASYNC_HOOK = 'rwsp_async_send_wp_post';

	/**
	 * Guard against duplicate Gutenberg REST + metabox saves within the same PHP request.
	 *
	 * @var array<string, bool>
	 */
	private static array $dispatched_in_request = array();

	/**
	 * Register WordPress publishing hooks.
	 */
	public static function init(): void {
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition_post_status' ), 20, 3 );
		add_action( self::ASYNC_HOOK, array( __CLASS__, 'handle_async_send' ), 10, 3 );
	}

	/**
	 * Detect WordPress post publish or update status transitions.
	 */
	public static function on_transition_post_status( string $new_status, string $old_status, WP_Post $post ): void {
		if ( 'publish' !== $new_status ) {
			return;
		}
		if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$settings = RWSP_DB::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$supported = RWSP_DB::get_supported_post_types();
		if ( ! isset( $supported[ $post->post_type ] ) ) {
			return;
		}

		$action            = ( 'publish' === $old_status ) ? 'update' : 'publish';
		$supported_actions = RWSP_DB::get_supported_actions();
		if ( ! isset( $supported_actions[ $action ] ) ) {
			return;
		}

		$request_key = $post->ID . ':' . $action;
		if ( isset( self::$dispatched_in_request[ $request_key ] ) ) {
			return;
		}
		self::$dispatched_in_request[ $request_key ] = true;

		if ( ! empty( $settings['async_publish'] ) ) {
			if ( ! wp_next_scheduled( self::ASYNC_HOOK, array( (int) $post->ID, $action, false ) ) ) {
				wp_schedule_single_event( time() + 10, self::ASYNC_HOOK, array( (int) $post->ID, $action, false ) );
			}
			return;
		}

		// Execute on shutdown so Gutenberg/classic metabox saves persist first.
		add_action(
			'shutdown',
			function () use ( $post, $action ): void {
				self::send_wp_post( (int) $post->ID, $action, false );
			},
			20
		);
	}

	/**
	 * Async WP-Cron callback.
	 */
	public static function handle_async_send( int $post_id, string $action, bool $force ): void {
		self::send_wp_post( $post_id, $action, $force );
	}

	/**
	 * Publish a WordPress post according to matching Post Type -> Action -> Channel rules.
	 *
	 * @param int                  $post_id         WordPress post ID.
	 * @param string               $action          publish | update | manual (or extension action).
	 * @param bool                 $force           Bypass duplicate/cooldown/metabox disable guard.
	 * @param array<int, int>      $custom_channels Optional explicit channel IDs.
	 * @param array<string, mixed> $options         Optional overrides (`dry_run`, `schedule_mode`, `skip_sent_meta`).
	 * @return array{sent:int, errors:int, skipped:int, messages:array<int, string>, social_post_id:int}
	 */
	public static function send_wp_post( int $post_id, string $action = 'publish', bool $force = false, array $custom_channels = array(), array $options = array() ): array {
		$summary = array(
			'sent'           => 0,
			'errors'         => 0,
			'skipped'        => 0,
			'messages'       => array(),
			'social_post_id' => 0,
		);

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return $summary;
		}

		if ( ! apply_filters( 'rwsp_should_send_post', true, $post, $action, $force ) ) {
			return $summary;
		}

		$post_mode = (string) get_post_meta( $post_id, '_rwsp_mode', true );
		if ( '' === $post_mode ) {
			$post_mode = 'default';
		}

		if ( ! $force && 'disabled' === $post_mode ) {
			$summary['skipped']++;
			$summary['messages'][] = __( 'Skipped: disabled in post metabox.', 'royal-post2social' );
			return $summary;
		}

		$settings = RWSP_DB::get_settings();

		// Duplicate & update cooldown guards (multilingual-safe because post meta is per translated post_id).
		if ( ! $force && 'publish' === $action && get_post_meta( $post_id, '_rwsp_sent_publish', true ) ) {
			$summary['skipped']++;
			return $summary;
		}

		if ( ! $force && 'update' === $action ) {
			$cooldown = absint( $settings['update_cooldown_minutes'] ?? 15 );
			$last_ts  = (int) get_post_meta( $post_id, '_rwsp_last_update_sent_ts', true );
			if ( $cooldown > 0 && $last_ts > 0 && ( time() - $last_ts ) < ( $cooldown * MINUTE_IN_SECONDS ) ) {
				$summary['skipped']++;
				return $summary;
			}
		}

		// Skip silently when automatic rules are not enabled for this post type/action before checking channels.
		if ( ! $force && empty( $custom_channels ) && 'default' === $post_mode ) {
			$rules      = RWSP_DB::get_rules();
			$pt_rules   = $rules[ $post->post_type ] ?? array();
			$action_key = ( 'manual' === $action ) ? 'publish' : $action;
			$action_key = (string) apply_filters( 'rwsp_resolve_rule_action_key', $action_key, $action, $pt_rules, $post );
			$act_data   = $pt_rules['actions'][ $action_key ] ?? array();
			if ( empty( $pt_rules['enabled'] ) || empty( $act_data['enabled'] ) || empty( $act_data['channels'] ) ) {
				return $summary;
			}
		}

		$all_channels = RWSP_Accounts::get_all_channels( true );
		if ( empty( $all_channels ) ) {
			$err = __( 'No active social channels found. Connect an account and enable at least one channel.', 'royal-post2social' );
			RWSP_DB::insert_log(
				array(
					'wp_post_id' => $post_id,
					'post_title' => get_the_title( $post ),
					'action'     => $action,
					'status'     => 'error',
					'message'    => $err,
				)
			);
			$summary['errors']++;
			$summary['messages'][] = $err;
			return $summary;
		}

		// Build tasks from extension override or global rules.
		$tasks = null;
		if ( empty( $custom_channels ) ) {
			$tasks = apply_filters( 'rwsp_resolve_post_tasks', null, $post, $post_mode, $action, $all_channels );
		}
		if ( ! is_array( $tasks ) ) {
			$tasks = self::build_rule_tasks( $post, $action, $all_channels, $custom_channels );
		}

		if ( empty( $tasks ) ) {
			return $summary;
		}

		$test_mode = ! empty( $settings['test_mode'] ) || ! empty( $options['dry_run'] );

		// Create parent social post record for unified Dashboard/Posts/Calendar tracking.
		$source_map     = array(
			'publish' => 'auto_publish',
			'update'  => 'auto_update',
			'manual'  => 'auto_publish',
		);
		$resolved_src   = (string) apply_filters( 'rwsp_post_source_for_action', $source_map[ $action ] ?? sanitize_key( $action ), $action, $post );
		$first_text     = RWSP_Tags::parse( (string) ( $tasks[0]['rule']['template'] ?? '{title}' ), $post );
		$social_post_id = self::insert_social_post(
			array(
				'user_id'       => (int) $post->post_author,
				'wp_post_id'    => $post_id,
				'source'        => $resolved_src,
				'title'         => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
				'content'       => $first_text,
				'link_url'      => (string) get_permalink( $post ),
				'schedule_mode' => (string) ( $options['schedule_mode'] ?? $tasks[0]['rule']['schedule_mode'] ?? 'shareNow' ),
				'status'        => 'processing',
			)
		);
		$summary['social_post_id'] = $social_post_id;

		foreach ( $tasks as $task ) {
			$channel = $task['channel'];
			$rule    = $task['rule'];

			if ( empty( $rule['enabled'] ) ) {
				continue;
			}

			// Evaluate conditional publishing rules via extension filter.
			if ( empty( $task['is_override'] ) ) {
				$cond = apply_filters(
					'rwsp_evaluate_rule_conditions',
					array(
						'passed' => true,
						'reason' => '',
					),
					$post,
					$rule
				);
				if ( is_array( $cond ) && empty( $cond['passed'] ) ) {
					$summary['skipped']++;
					RWSP_DB::insert_log(
						array(
							'wp_post_id'     => $post_id,
							'social_post_id' => $social_post_id,
							'post_title'     => get_the_title( $post ),
							'action'         => $action,
							'provider'       => (string) $channel['provider'],
							'account_id'     => (int) $channel['account_id'],
							'channel_id'     => (int) $channel['id'],
							'channel_name'   => (string) $channel['name'],
							'network'        => (string) $channel['network'],
							'status'         => 'skipped',
							'message'        => (string) ( $cond['reason'] ?? __( 'Skipped by condition.', 'royal-post2social' ) ),
						)
					);
					continue;
				}
			}

			$text = RWSP_Tags::parse( (string) ( $rule['template'] ?? '' ), $post );
			if ( self::is_google_network( (string) $channel['network'] ) ) {
				$text = self::sanitize_google_business_text( $text, $settings );
			}
			$text = (string) apply_filters( 'rwsp_post_text', $text, $post, $channel, $rule, $action );

			$media_res = RWSP_Media::resolve_for_post(
				$post,
				$rule,
				(string) $channel['network'],
				(string) ( $task['override_img'] ?? '' ),
				(string) ( $task['override_vid'] ?? '' )
			);

			$rule_eff = $rule;
			if ( ! empty( $options['schedule_mode'] ) ) {
				$rule_eff['schedule_mode'] = RWSP_DB::normalize_schedule_mode( (string) $options['schedule_mode'] );
			}

			$schedule_mode = RWSP_DB::normalize_schedule_mode( (string) ( $rule_eff['schedule_mode'] ?? 'shareNow' ) );
			$scheduled_at  = self::compute_rule_scheduled_at( $post, $rule_eff, $schedule_mode );

			$network_meta = (array) apply_filters(
				'rwsp_build_network_metadata',
				array(),
				$post,
				$channel,
				$rule_eff,
				! empty( $media_res['media'] )
			);

			$payload = new RWSP_Publish_Payload(
				array(
					'text'           => $text,
					'title'          => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
					'link_url'       => RWSP_Tags::maybe_shorten_url( (string) get_permalink( $post ), $post ),
					'media'          => $media_res['media'],
					'schedule_mode'  => $schedule_mode,
					'scheduled_at'   => $scheduled_at,
					'is_draft'       => 'draft' === $schedule_mode,
					'network_meta'   => $network_meta,
					'wp_post_id'     => $post_id,
					'social_post_id' => $social_post_id,
					'action'         => $action,
					'rule'           => $rule_eff,
				)
			);

			$payload = apply_filters( 'rwsp_before_publish_payload', $payload, $post, $channel, $rule_eff, $action );

			$target_id = self::insert_post_target(
				array(
					'social_post_id' => $social_post_id,
					'channel_id'     => (int) $channel['id'],
					'provider'       => (string) $channel['provider'],
					'network'        => (string) $channel['network'],
					'status'         => 'pending',
					'scheduled_for'  => '' !== $scheduled_at ? gmdate( 'Y-m-d H:i:s', (int) strtotime( $scheduled_at ) ) : null,
					'payload_json'   => wp_json_encode( RWSP_Crypto::redact_for_log( $payload->to_array() ) ),
				)
			);

			$dispatch = self::dispatch_target( $target_id, $channel, $payload, $test_mode, $media_res['notes'] );
			if ( $dispatch['success'] ) {
				$summary['sent']++;
			} else {
				$summary['errors']++;
			}
			$summary['messages'][] = $channel['name'] . ': ' . $dispatch['message'];
		}

		self::refresh_social_post_status( $social_post_id );

		if ( $summary['sent'] > 0 && ! $test_mode && empty( $options['skip_sent_meta'] ) ) {
			if ( in_array( $action, array( 'publish', 'manual' ), true ) ) {
				update_post_meta( $post_id, '_rwsp_sent_publish', current_time( 'mysql' ) );
			}
			if ( 'update' === $action ) {
				update_post_meta( $post_id, '_rwsp_last_update_sent_ts', time() );
			}
		}

		do_action( 'rwsp_after_send_wp_post', $post, $action, $summary, $test_mode, $options );
		return $summary;
	}

	/**
	 * Create a standalone Manual Social Post (immediate or WP-Cron scheduled).
	 *
	 * @param array<string, mixed> $args Composer input.
	 * @return array{success:bool, social_post_id:int, status:string, message:string, results:array<int, array<string, mixed>>}
	 */
	public static function create_manual_post( array $args ): array {
		$title       = sanitize_text_field( (string) ( $args['title'] ?? '' ) );
		$content     = sanitize_textarea_field( (string) ( $args['content'] ?? '' ) );
		$link_url    = esc_url_raw( (string) ( $args['link_url'] ?? '' ) );
		$channel_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $args['channel_ids'] ?? array() ) ) ) ) );
		$media_input = isset( $args['media'] ) && is_array( $args['media'] ) ? $args['media'] : array();
		$schedule    = sanitize_text_field( (string) ( $args['scheduled_at'] ?? '' ) );
		$mode        = RWSP_DB::normalize_schedule_mode( (string) ( $args['schedule_mode'] ?? 'shareNow' ) );

		if ( '' === trim( $content ) ) {
			return array(
				'success'        => false,
				'social_post_id' => 0,
				'status'         => 'error',
				'message'        => __( 'Post content cannot be empty.', 'royal-post2social' ),
				'results'        => array(),
			);
		}

		if ( empty( $channel_ids ) ) {
			return array(
				'success'        => false,
				'social_post_id' => 0,
				'status'         => 'error',
				'message'        => __( 'Select at least one target channel.', 'royal-post2social' ),
				'results'        => array(),
			);
		}

		$media = array();
		foreach ( $media_input as $m ) {
			if ( is_numeric( $m ) ) {
				$aid = absint( $m );
				$url = wp_get_attachment_url( $aid );
				if ( $url ) {
					$mime = (string) get_post_mime_type( $aid );
					$type = 0 === strpos( $mime, 'video/' ) ? 'video' : 'image';
					$media[] = RWSP_Media::build_item_from_url( $url, (string) get_post_meta( $aid, '_wp_attachment_image_alt', true ), $type, $aid );
				}
			} elseif ( is_array( $m ) && ! empty( $m['url'] ) ) {
				$media[] = RWSP_Media::build_item_from_url(
					esc_url_raw( (string) $m['url'] ),
					sanitize_text_field( (string) ( $m['alt'] ?? '' ) ),
					'video' === ( $m['type'] ?? 'image' ) ? 'video' : 'image',
					absint( $m['id'] ?? 0 )
				);
			}
		}

		$scheduled_mysql = null;
		$is_future_local = false;
		if ( '' !== $schedule ) {
			$dt = date_create_immutable( $schedule, wp_timezone() );
			if ( $dt && $dt->getTimestamp() > ( time() + 30 ) ) {
				$scheduled_mysql = $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				$is_future_local = true;
			}
		}

		$social_post_id = self::insert_social_post(
			array(
				'user_id'       => get_current_user_id(),
				'wp_post_id'    => 0,
				'source'        => 'manual',
				'title'         => '' !== $title ? $title : wp_trim_words( $content, 8, '...' ),
				'content'       => $content,
				'media_json'    => wp_json_encode( $media ),
				'link_url'      => $link_url,
				'schedule_mode' => $is_future_local ? 'custom_delay' : $mode,
				'scheduled_at'  => $scheduled_mysql,
				'status'        => $is_future_local ? 'scheduled' : 'processing',
			)
		);

		$channels = RWSP_Accounts::get_all_channels( true );
		$results  = array();

		foreach ( $channel_ids as $cid ) {
			if ( ! isset( $channels[ $cid ] ) ) {
				continue;
			}
			$ch = $channels[ $cid ];

			$payload = new RWSP_Publish_Payload(
				array(
					'text'           => $content,
					'title'          => $title,
					'link_url'       => $link_url,
					'media'          => $media,
					'schedule_mode'  => $is_future_local ? 'shareNow' : $mode,
					'scheduled_at'   => '',
					'is_draft'       => 'draft' === $mode,
					'social_post_id' => $social_post_id,
					'action'         => 'manual',
				)
			);

			$target_id = self::insert_post_target(
				array(
					'social_post_id' => $social_post_id,
					'channel_id'     => $cid,
					'provider'       => (string) $ch['provider'],
					'network'        => (string) $ch['network'],
					'status'         => $is_future_local ? 'scheduled' : 'pending',
					'scheduled_for'  => $scheduled_mysql,
					'payload_json'   => wp_json_encode( RWSP_Crypto::redact_for_log( $payload->to_array() ) ),
				)
			);

			if ( ! $is_future_local ) {
				$settings  = RWSP_DB::get_settings();
				$test_mode = ! empty( $settings['test_mode'] );
				$results[] = self::dispatch_target( $target_id, $ch, $payload, $test_mode );
			}
		}

		if ( $is_future_local ) {
			return array(
				'success'        => true,
				'social_post_id' => $social_post_id,
				'status'         => 'scheduled',
				'message'        => __( 'Social post scheduled successfully and added to the calendar.', 'royal-post2social' ),
				'results'        => array(),
			);
		}

		$final_status = self::refresh_social_post_status( $social_post_id );
		$ok_count     = count(
			array_filter(
				$results,
				function ( $r ) {
					return ! empty( $r['success'] );
				}
			)
		);

		return array(
			'success'        => $ok_count > 0,
			'social_post_id' => $social_post_id,
			'status'         => $final_status,
			'message'        => sprintf(
				/* translators: 1: success count, 2: total targets */
				__( 'Published to %1$d of %2$d channel(s).', 'royal-post2social' ),
				$ok_count,
				count( $results )
			),
			'results'        => $results,
		);
	}

	/**
	 * Dispatch a single post target row through its registered provider.
	 *
	 * @param int                   $target_id Target row ID.
	 * @param array<string, mixed>  $channel   Hydrated channel row.
	 * @param RWSP_Publish_Payload  $payload   Normalized payload.
	 * @param bool                  $test_mode Dry-run flag.
	 * @param array<int, string>    $notes     Optional media/processing notes.
	 * @return array{success:bool, message:string, remote_post_id:string}
	 */
	public static function dispatch_target( int $target_id, array $channel, RWSP_Publish_Payload $payload, bool $test_mode = false, array $notes = array() ): array {
		global $wpdb;

		$account  = RWSP_Accounts::get( (int) $channel['account_id'] );
		$provider = RWSP_Provider_Registry::get( (string) $channel['provider'] );
		$now      = current_time( 'mysql' );
		$t_table  = RWSP_DB::targets_table();

		if ( $test_mode ) {
			$msg = __( 'Test Mode: Payload generated without sending to external API.', 'royal-post2social' );
			if ( ! empty( $notes ) ) {
				$msg .= ' (' . implode( '; ', $notes ) . ')';
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$t_table,
				array(
					'status'       => 'published',
					'published_at' => $now,
					'attempts'     => 1,
					'updated_at'   => $now,
				),
				array( 'id' => $target_id )
			);
			RWSP_DB::insert_log(
				array(
					'wp_post_id'     => $payload->wp_post_id,
					'social_post_id' => $payload->social_post_id,
					'post_title'     => $payload->title,
					'action'         => $payload->action,
					'provider'       => (string) $channel['provider'],
					'account_id'     => (int) $channel['account_id'],
					'channel_id'     => (int) $channel['id'],
					'channel_name'   => (string) $channel['name'],
					'network'        => (string) $channel['network'],
					'status'         => 'test',
					'message'        => $msg,
					'payload'        => $payload->to_array(),
				)
			);
			return array(
				'success'        => true,
				'message'        => $msg,
				'remote_post_id' => '',
			);
		}

		if ( ! $account || ! $provider ) {
			$err = __( 'Provider or account is unavailable.', 'royal-post2social' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$t_table,
				array(
					'status'        => 'failed',
					'error_message' => $err,
					'updated_at'    => $now,
				),
				array( 'id' => $target_id )
			);
			return array(
				'success'        => false,
				'message'        => $err,
				'remote_post_id' => '',
			);
		}

		$res = $provider->publish( $account, $channel, $payload );

		// Increment attempts counter safely.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$prev_attempts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT attempts FROM %i WHERE id = %d', $t_table, $target_id ) );

		if ( ! empty( $res['success'] ) ) {
			$remote_id  = (string) ( $res['remote_post_id'] ?? '' );
			$remote_url = (string) ( $res['remote_url'] ?? '' );
			$sched_for  = (string) ( $res['scheduled_for'] ?? '' );

			$msg = '' !== $remote_id
				? sprintf(
					/* translators: 1: provider label, 2: remote post ID */
					__( 'Sent via %1$s (ID: %2$s).', 'royal-post2social' ),
					$provider->get_label(),
					$remote_id
				)
				: sprintf(
					/* translators: %s: provider label */
					__( 'Sent via %s.', 'royal-post2social' ),
					$provider->get_label()
				);

			if ( ! empty( $notes ) ) {
				$msg .= ' — ' . implode( '; ', $notes );
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$t_table,
				array(
					'status'         => 'published',
					'remote_post_id' => $remote_id,
					'remote_url'     => $remote_url,
					'published_at'   => $now,
					'attempts'       => $prev_attempts + 1,
					'error_message'  => '',
					'response_json'  => wp_json_encode( RWSP_Crypto::redact_for_log( $res['raw_response'] ?? null ) ),
					'updated_at'     => $now,
				),
				array( 'id' => $target_id )
			);

			RWSP_DB::insert_log(
				array(
					'wp_post_id'     => $payload->wp_post_id,
					'social_post_id' => $payload->social_post_id,
					'post_title'     => $payload->title,
					'action'         => $payload->action,
					'provider'       => (string) $channel['provider'],
					'account_id'     => (int) $channel['account_id'],
					'channel_id'     => (int) $channel['id'],
					'channel_name'   => (string) $channel['name'],
					'network'        => (string) $channel['network'],
					'status'         => 'success',
					'remote_post_id' => $remote_id,
					'scheduled_for'  => $sched_for,
					'message'        => $msg,
					'payload'        => $payload->to_array(),
					'response'       => $res['raw_response'] ?? null,
				)
			);

			return array(
				'success'        => true,
				'message'        => $msg,
				'remote_post_id' => $remote_id,
			);
		}

		$err = (string) ( $res['error'] ?? __( 'Unknown publishing error.', 'royal-post2social' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$t_table,
			array(
				'status'        => 'failed',
				'attempts'      => $prev_attempts + 1,
				'error_message' => $err,
				'response_json' => wp_json_encode( RWSP_Crypto::redact_for_log( $res['raw_response'] ?? null ) ),
				'updated_at'    => $now,
			),
			array( 'id' => $target_id )
		);

		RWSP_DB::insert_log(
			array(
				'wp_post_id'     => $payload->wp_post_id,
				'social_post_id' => $payload->social_post_id,
				'post_title'     => $payload->title,
				'action'         => $payload->action,
				'provider'       => (string) $channel['provider'],
				'account_id'     => (int) $channel['account_id'],
				'channel_id'     => (int) $channel['id'],
				'channel_name'   => (string) $channel['name'],
				'network'        => (string) $channel['network'],
				'status'         => 'error',
				'message'        => $err,
				'payload'        => $payload->to_array(),
				'response'       => $res['raw_response'] ?? null,
			)
		);

		return array(
			'success'        => false,
			'message'        => $err,
			'remote_post_id' => '',
		);
	}

	/**
	 * Retry a single failed target row respecting max_retry_attempts (unless forced manually).
	 *
	 * @return array{success:bool, message:string}
	 */
	public static function retry_target( int $target_id, bool $manual = true ): array {
		global $wpdb;

		$t_table = RWSP_DB::targets_table();
		$p_table = RWSP_DB::posts_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$target = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $t_table, $target_id ), ARRAY_A );
		if ( ! $target ) {
			return array(
				'success' => false,
				'message' => __( 'Target delivery record not found.', 'royal-post2social' ),
			);
		}

		$settings = RWSP_DB::get_settings();
		$max      = max( 1, absint( $settings['max_retry_attempts'] ?? 3 ) );
		if ( ! $manual && (int) $target['attempts'] >= $max ) {
			return array(
				'success' => false,
				'message' => __( 'Retry limit reached.', 'royal-post2social' ),
			);
		}

		$channel = RWSP_Accounts::get_channel( (int) $target['channel_id'] );
		if ( ! $channel ) {
			return array(
				'success' => false,
				'message' => __( 'Target channel no longer exists.', 'royal-post2social' ),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$social_post = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $p_table, (int) $target['social_post_id'] ), ARRAY_A );
		$saved       = json_decode( (string) ( $target['payload_json'] ?? '' ), true );

		$payload_args = is_array( $saved ) ? $saved : array();
		if ( empty( $payload_args['text'] ) && is_array( $social_post ) ) {
			$payload_args['text']     = (string) ( $social_post['content'] ?? '' );
			$payload_args['title']    = (string) ( $social_post['title'] ?? '' );
			$payload_args['link_url'] = (string) ( $social_post['link_url'] ?? '' );
			$media                    = json_decode( (string) ( $social_post['media_json'] ?? '' ), true );
			$payload_args['media']    = is_array( $media ) ? $media : array();
		}
		$payload_args['social_post_id'] = (int) $target['social_post_id'];
		$payload_args['wp_post_id']     = is_array( $social_post ) ? (int) ( $social_post['wp_post_id'] ?? 0 ) : 0;
		$payload_args['action']         = 'retry';

		$payload = new RWSP_Publish_Payload( $payload_args );
		$res     = self::dispatch_target( $target_id, $channel, $payload, ! empty( $settings['test_mode'] ) );

		self::refresh_social_post_status( (int) $target['social_post_id'] );

		return array(
			'success' => $res['success'],
			'message' => $res['message'],
		);
	}

	/**
	 * Build rule execution tasks from global Post Type -> Action -> Channel rules.
	 *
	 * @param WP_Post                      $post            WP_Post.
	 * @param string                       $action          Action slug.
	 * @param array<int, array<string, mixed>> $all_channels Active channels map.
	 * @param array<int, int>              $custom_channels Optional explicit channel IDs.
	 * @return array<int, array<string, mixed>>
	 */
	private static function build_rule_tasks( WP_Post $post, string $action, array $all_channels, array $custom_channels = array() ): array {
		$rules    = RWSP_DB::get_rules();
		$pt_rules = $rules[ $post->post_type ] ?? array();
		$tasks    = array();

		$action_key = ( 'manual' === $action ) ? 'publish' : $action;
		$action_key = (string) apply_filters( 'rwsp_resolve_rule_action_key', $action_key, $action, $pt_rules, $post );

		if ( empty( $pt_rules['enabled'] ) && empty( $custom_channels ) ) {
			return array();
		}

		$act_data = $pt_rules['actions'][ $action_key ] ?? array();
		if ( empty( $act_data['enabled'] ) && empty( $custom_channels ) ) {
			return array();
		}

		$channel_rules = isset( $act_data['channels'] ) && is_array( $act_data['channels'] ) ? $act_data['channels'] : array();

		if ( ! empty( $custom_channels ) ) {
			foreach ( $custom_channels as $cid ) {
				$cid = absint( $cid );
				if ( ! isset( $all_channels[ $cid ] ) ) {
					continue;
				}
				$ch = $all_channels[ $cid ];
				$statuses = ! empty( $channel_rules[ $cid ]['statuses'] )
					? (array) $channel_rules[ $cid ]['statuses']
					: array( RWSP_DB::default_status_rule( (string) $ch['network'] ) );
				foreach ( $statuses as $st ) {
					$tasks[] = array(
						'channel'     => $ch,
						'rule'        => wp_parse_args( $st, RWSP_DB::default_status_rule( (string) $ch['network'] ) ),
						'is_override' => false,
					);
				}
			}
			return $tasks;
		}

		foreach ( $channel_rules as $cid => $ch_cfg ) {
			$cid = absint( $cid );
			if ( empty( $ch_cfg['enabled'] ) || ! isset( $all_channels[ $cid ] ) ) {
				continue;
			}
			$ch       = $all_channels[ $cid ];
			$statuses = isset( $ch_cfg['statuses'] ) && is_array( $ch_cfg['statuses'] ) ? $ch_cfg['statuses'] : array();
			foreach ( $statuses as $st ) {
				$tasks[] = array(
					'channel'     => $ch,
					'rule'        => wp_parse_args( $st, RWSP_DB::default_status_rule( (string) $ch['network'] ) ),
					'is_override' => false,
				);
			}
		}

		return $tasks;
	}

	/**
	 * Compute ISO-8601 UTC scheduled timestamp from custom_delay or custom_field_date rule.
	 *
	 * @param array<string, mixed> $rule Rule data.
	 */
	private static function compute_rule_scheduled_at( WP_Post $post, array $rule, string $mode ): string {
		if ( 'custom_delay' === $mode ) {
			$amount = max( 1, absint( $rule['delay_amount'] ?? 1 ) );
			$unit   = (string) ( $rule['delay_unit'] ?? 'hours' );
			$mult   = ( 'minutes' === $unit ) ? MINUTE_IN_SECONDS : ( ( 'days' === $unit ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
			return gmdate( 'Y-m-d\TH:i:s\Z', time() + ( $amount * $mult ) );
		}

		if ( 'custom_field_date' === $mode ) {
			$meta_key = trim( (string) ( $rule['schedule_meta_key'] ?? '' ) );
			$raw      = '' !== $meta_key ? (string) get_post_meta( (int) $post->ID, $meta_key, true ) : '';
			$base_ts  = '' !== $raw ? strtotime( $raw ) : false;
			if ( $base_ts ) {
				$offset = absint( $rule['delay_amount'] ?? 0 );
				$unit   = (string) ( $rule['delay_unit'] ?? 'hours' );
				$mult   = ( 'minutes' === $unit ) ? MINUTE_IN_SECONDS : ( ( 'days' === $unit ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
				$due_ts = max( time() + 60, $base_ts - ( $offset * $mult ) );
				return gmdate( 'Y-m-d\TH:i:s\Z', $due_ts );
			}
		}

		return '';
	}

	/**
	 * Insert row into wp_rwsp_social_posts.
	 *
	 * @param array<string, mixed> $data Post data.
	 */
	public static function insert_social_post( array $data ): int {
		global $wpdb;
		$now = current_time( 'mysql' );
		$row = array(
			'user_id'       => absint( $data['user_id'] ?? get_current_user_id() ),
			'wp_post_id'    => absint( $data['wp_post_id'] ?? 0 ),
			'source'        => sanitize_key( (string) ( $data['source'] ?? 'manual' ) ),
			'title'         => mb_substr( (string) ( $data['title'] ?? '' ), 0, 250 ),
			'content'       => (string) ( $data['content'] ?? '' ),
			'media_json'    => isset( $data['media_json'] ) ? (string) $data['media_json'] : null,
			'link_url'      => esc_url_raw( (string) ( $data['link_url'] ?? '' ) ),
			'schedule_mode' => sanitize_text_field( (string) ( $data['schedule_mode'] ?? 'shareNow' ) ),
			'scheduled_at'  => $data['scheduled_at'] ?? null,
			'status'        => sanitize_key( (string) ( $data['status'] ?? 'pending' ) ),
			'created_at'    => $now,
			'updated_at'    => $now,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( RWSP_DB::posts_table(), $row );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Insert row into wp_rwsp_post_targets.
	 *
	 * @param array<string, mixed> $data Target data.
	 */
	public static function insert_post_target( array $data ): int {
		global $wpdb;
		$now = current_time( 'mysql' );
		$row = array(
			'social_post_id' => absint( $data['social_post_id'] ?? 0 ),
			'channel_id'     => absint( $data['channel_id'] ?? 0 ),
			'provider'       => sanitize_key( (string) ( $data['provider'] ?? '' ) ),
			'network'        => sanitize_key( (string) ( $data['network'] ?? '' ) ),
			'status'         => sanitize_key( (string) ( $data['status'] ?? 'pending' ) ),
			'scheduled_for'  => $data['scheduled_for'] ?? null,
			'payload_json'   => isset( $data['payload_json'] ) ? (string) $data['payload_json'] : null,
			'created_at'     => $now,
			'updated_at'     => $now,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( RWSP_DB::targets_table(), $row );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Recompute parent social post aggregate status from its target rows.
	 */
	public static function refresh_social_post_status( int $social_post_id ): string {
		global $wpdb;

		$t_table = RWSP_DB::targets_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$statuses = $wpdb->get_col(
			$wpdb->prepare( 'SELECT status FROM %i WHERE social_post_id = %d', $t_table, $social_post_id )
		);

		$pub = 0;
		$err = 0;
		$sch = 0;
		foreach ( (array) $statuses as $st ) {
			if ( 'published' === $st ) {
				$pub++;
			} elseif ( 'failed' === $st ) {
				$err++;
			} elseif ( 'scheduled' === $st || 'pending' === $st ) {
				$sch++;
			}
		}

		if ( $sch > 0 && 0 === $pub && 0 === $err ) {
			$final = 'scheduled';
		} elseif ( $pub > 0 && 0 === $err && 0 === $sch ) {
			$final = 'published';
		} elseif ( $pub > 0 ) {
			$final = 'partial';
		} elseif ( $err > 0 ) {
			$final = 'failed';
		} else {
			$final = 'draft';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			RWSP_DB::posts_table(),
			array(
				'status'     => $final,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $social_post_id )
		);

		return $final;
	}

	/**
	 * Check whether network is Google Business Profile.
	 */
	public static function is_google_network( string $network ): bool {
		return false !== strpos( strtolower( $network ), 'google' );
	}

	/**
	 * Sanitize post text for Google Business Profile policies (strip phones, hashtags, max length).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 */
	public static function sanitize_google_business_text( string $text, array $settings ): string {
		if ( ! empty( $settings['gbp_strip_phones'] ) ) {
			$text = (string) preg_replace( '/\+?8801[3-9]\d{8}/', '', $text );
			$text = (string) preg_replace( '/\b01[3-9]\d{8}\b/', '', $text );
			$text = (string) preg_replace( '/(?<!\w)(?:\+?\d{1,3}[\s.-]?)?\(?\d{3,4}\)?[\s.-]?\d{3,4}[\s.-]?\d{3,5}(?!\w)/', '', $text );
		}
		if ( ! empty( $settings['gbp_strip_hashtags'] ) ) {
			$text = (string) preg_replace( '/#[^\s#]+/u', '', $text );
		}
		$text = (string) preg_replace( '/[ \t]+/', ' ', $text );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );
		$text = trim( $text );

		$max = max( 200, min( 1500, absint( $settings['gbp_max_chars'] ?? 1400 ) ) );
		return RWSP_Tags::truncate_chars( $text, $max );
	}
}
