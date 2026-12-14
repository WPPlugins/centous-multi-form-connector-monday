<?php
/**
 * Disconnection AJAX handler
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
	die;
}

/**
 * Disconnection AJAX class
 */
class CF7MONDAY_Disconnection
{

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string    $plugin_name       The name of this plugin.
	 * @param    string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Handle disconnection AJAX request
	 *
	 * @since    1.0.0
	 */
	public function handle_disconnection_ajax()
	{
		// Verify nonce
		check_ajax_referer('cf7monday_verify_connection', 'nonce');

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __('Unauthorized user.', 'centous-multi-form-connector-monday')
				)
			);
			return;
		}

		// Delete connection options
		cf7monday_delete_option('client_id'); // client id
		cf7monday_delete_option('client_secret'); // client secret
		cf7monday_delete_option('access_token'); // access token
		cf7monday_delete_option('refresh_token'); // refresh token
		cf7monday_delete_option('account_name'); // Account name
		cf7monday_delete_option('token_expiration'); // Token expiry
		cf7monday_delete_option( 'contacts_board_id' );
		cf7monday_delete_option( 'deals_board_id' );
		cf7monday_delete_option( 'leads_board_id' );
		cf7monday_delete_option( 'user_id' );
		cf7monday_delete_option( 'user_email' );
		cf7monday_delete_option( 'subdomain_name' );
		cf7monday_delete_option( 'oauth_region' );
		cf7monday_delete_option( 'token_type' );
		// Delete transient options
		delete_transient( 'cf7monday_deal_stages' );
		delete_transient( 'cf7monday_pipelines' );
		
		update_option( 'cf7monday_connection_verified', 0 );
		wp_send_json_success(
			array(
				'message' => __('Disconnected successfully.', 'centous-multi-form-connector-monday')
			)
		);
		return;
	}
}
