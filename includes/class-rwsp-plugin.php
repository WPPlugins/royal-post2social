<?php
/**
 * Main Free Core Plugin Bootstrapper.
 *
 * @package Royal_Post2Social
 */

defined( 'ABSPATH' ) || exit;

class RWSP_Plugin {

	private static ?RWSP_Plugin $instance = null;

	public static function instance(): RWSP_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		RWSP_Provider_Registry::init();
		RWSP_Publisher::init();
		RWSP_Scheduler::init();
		RWSP_Metabox::init();
		RWSP_Rest::init();

		add_action( 'rwsp_prune_logs_cron', array( 'RWSP_DB', 'prune_old_logs' ) );

		if ( is_admin() ) {
			RWSP_Admin::init();
		}

		/**
		 * Fired once Royal Post2Social Core has initialized all modules.
		 */
		do_action( 'rwsp_loaded', $this );
	}
}
