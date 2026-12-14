<?php
/**
 * Fired during plugin deactivation.
 *
 * @package CF7MONDAY
 * @subpackage CF7MONDAY/includes/Core
 * @since 1.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Plugin deactivation handler.
 *
 * Defines all actions that should run
 * when the plugin is deactivated.
 *
 * @since 1.0
 */
class CF7MONDAY_Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * Clear plugin-related transients.
	 *
	 * @since 1.0
	 * @return void
	 */
	public static function deactivate() {
		/**
		 * Clear transients
		 */
		delete_transient( 'cf7monday_deal_stages' );
		delete_transient( 'cf7monday_pipelines' );		
	}
}
