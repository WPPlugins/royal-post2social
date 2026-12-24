<?php
/**
 * Per-Post Metabox for controlling auto-publishing, sending immediately, and viewing mini log.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Metabox {

	const NONCE_FIELD  = 'rwsp_metabox_nonce';
	const NONCE_ACTION = 'rwsp_metabox_save';

	/**
	 * Register metabox and AJAX hooks.
	 */
	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_metabox' ) );
		add_action( 'save_post', array( __CLASS__, 'save_metabox' ), 10, 2 );
		add_action( 'wp_ajax_rwsp_metabox_send_now', array( __CLASS__, 'ajax_send_now' ) );
		add_action( 'wp_ajax_rwsp_metabox_reset_sent', array( __CLASS__, 'ajax_reset_sent' ) );
	}

	/**
	 * Register metabox on supported post types.
	 */
	public static function register_metabox(): void {
		if ( ! RWSP_DB::current_user_can_access( 'metabox' ) ) {
			return;
		}
		foreach ( array_keys( RWSP_DB::get_supported_post_types() ) as $post_type ) {
			add_meta_box(
				'rwsp_post_metabox',
				__( 'Royal Post2Social', 'royal-post2social' ),
				array( __CLASS__, 'render_metabox' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render metabox UI.
	 */
	public static function render_metabox( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$mode = (string) get_post_meta( (int) $post->ID, '_rwsp_mode', true );
		if ( '' === $mode ) {
			$mode = 'default';
		}
		$sent_at = (string) get_post_meta( (int) $post->ID, '_rwsp_sent_publish', true );
		$logs    = RWSP_DB::query_logs(
			array(
				'wp_post_id' => (int) $post->ID,
				'per_page'   => 4,
			)
		);

		$modes = array(
			'default'  => __( 'Use Global Rules', 'royal-post2social' ),
			'disabled' => __( 'Do Not Auto-Publish', 'royal-post2social' ),
		);
		$modes = (array) apply_filters( 'rwsp_metabox_modes', $modes, $post );
		?>
		<div class="rwsp-metabox" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
			<div class="rwsp-metabox-field">
				<label for="rwsp_mode"><?php esc_html_e( 'Publishing Mode', 'royal-post2social' ); ?></label>
				<select name="rwsp_mode" id="rwsp_mode" class="widefat">
					<?php foreach ( $modes as $val => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $val ); ?>" <?php selected( $mode, (string) $val ); ?>>
							<?php echo esc_html( (string) $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<?php
			/**
			 * Allow extensions to render additional controls inside the metabox.
			 */
			do_action( 'rwsp_metabox_extra_sections', $post, $mode );
			?>

			<?php if ( '' !== $sent_at ) : ?>
				<div class="rwsp-metabox-sent">
					<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
					<span><strong><?php esc_html_e( 'Sent:', 'royal-post2social' ); ?></strong> <?php echo esc_html( $sent_at ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( 'publish' === $post->post_status ) : ?>
				<div class="rwsp-metabox-actions">
					<button type="button" class="button button-primary rwsp-metabox-send-now" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
						<?php esc_html_e( 'Send Now', 'royal-post2social' ); ?>
					</button>
					<?php if ( '' !== $sent_at ) : ?>
						<button type="button" class="button rwsp-metabox-reset-sent" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
							<?php esc_html_e( 'Reset Sent Lock', 'royal-post2social' ); ?>
						</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $logs['items'] ) ) : ?>
				<div class="rwsp-metabox-logs">
					<strong><?php esc_html_e( 'Recent Social Activity', 'royal-post2social' ); ?></strong>
					<ul class="rwsp-metabox-log-list">
						<?php foreach ( $logs['items'] as $item ) : ?>
							<li>
								<strong><?php echo esc_html( (string) $item['channel_name'] ); ?></strong>
								<span class="rwsp-badge rwsp-badge-<?php echo esc_attr( (string) $item['status'] ); ?>">
									<?php echo esc_html( strtoupper( (string) $item['status'] ) ); ?>
								</span>
								<div><?php echo esc_html( wp_trim_words( (string) $item['message'], 14 ) ); ?></div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Persist metabox settings.
	 */
	public static function save_metabox( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$mode    = isset( $_POST['rwsp_mode'] ) ? sanitize_key( wp_unslash( $_POST['rwsp_mode'] ) ) : 'default';
		$allowed = array_keys( (array) apply_filters( 'rwsp_metabox_modes', array( 'default' => '', 'disabled' => '' ), $post ) );
		if ( ! in_array( $mode, $allowed, true ) ) {
			$mode = 'default';
		}

		update_post_meta( $post_id, '_rwsp_mode', $mode );
		do_action( 'rwsp_metabox_save_extra', $post_id, $post );
	}

	/**
	 * AJAX: Send post immediately from metabox.
	 */
	public static function ajax_send_now(): void {
		check_ajax_referer( 'rwsp_admin_nonce', 'nonce' );

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'royal-post2social' ) ), 403 );
		}

		$summary = RWSP_Publisher::send_wp_post( $post_id, 'manual', true );
		if ( $summary['sent'] > 0 ) {
			wp_send_json_success(
				array(
					'message' => sprintf(
						/* translators: 1: sent count, 2: error count */
						__( 'Sent to %1$d channel(s) (%2$d error(s)).', 'royal-post2social' ),
						$summary['sent'],
						$summary['errors']
					),
					'details' => $summary['messages'],
				)
			);
		}

		wp_send_json_error(
			array(
				'message' => ! empty( $summary['messages'] )
					? implode( "\n", $summary['messages'] )
					: __( 'No matching enabled channel rules found for this post.', 'royal-post2social' ),
			)
		);
	}

	/**
	 * AJAX: Reset duplicate-publish lock for a post.
	 */
	public static function ajax_reset_sent(): void {
		check_ajax_referer( 'rwsp_admin_nonce', 'nonce' );

		$post_id = absint( $_POST['post_id'] ?? 0 );
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'royal-post2social' ) ), 403 );
		}

		delete_post_meta( $post_id, '_rwsp_sent_publish' );
		delete_post_meta( $post_id, '_rwsp_last_update_sent_ts' );

		wp_send_json_success( array( 'message' => __( 'Sent lock reset successfully.', 'royal-post2social' ) ) );
	}
}
