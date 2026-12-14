<?php
/**
 * Test connection AJAX handler
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * Test connection AJAX class
 */
class CF7MONDAY_TestConnection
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
     * Token manager instance
     *
     * @since    1.0.0
     * @access   private
     * @var      CF7MONDAY_TokenManager $token_manager The token manager instance.
     */
    private $token_manager;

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

        require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/token-manager.php';
        $this->token_manager = new CF7MONDAY_TokenManager( $plugin_name, $version );
    }

    /**
     * Handle test connection AJAX request
     *
     * @since    1.0.0
     */
    public function handle_test_connection_ajax() {

        check_ajax_referer( 'cf7monday_verify_connection', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                __( 'Unauthorized request.', 'centous-multi-form-connector-monday' )
            );
        }
        $integration_method = get_option( 'cf7monday_integration_method', 'oauth' );

        /**
         * ===============================
         * GET ACCESS TOKEN
         * ===============================
         */
        if ( $integration_method === 'oauth' ) {

            $access_token  = cf7monday_decrypt( get_option( 'cf7monday_access_token' ) );
            $refresh_token = cf7monday_decrypt( get_option( 'cf7monday_refresh_token' ) );
            $expires_at    = (int) get_option( 'cf7monday_token_expiration' );

            if ( empty( $access_token ) ) {
                wp_send_json_error( __( 'Monday CRM is not connected.', 'centous-multi-form-connector-monday' ) );
            }

            // Refresh token if expired
            if ( time() >= $expires_at && ! empty( $refresh_token ) ) {
                $access_token = $this->token_manager->get_valid_access_token();

                if ( empty( $access_token ) ) {
                    wp_send_json_error( __( 'Failed to refresh Monday access token.', 'centous-multi-form-connector-monday' ) );
                }
            }
        } else { // Private App Token
            $access_token = cf7monday_decrypt( get_option( 'cf7monday_private_app_token' ) );

            if ( empty( $access_token ) ) {
                wp_send_json_error( __( 'Monday CRM is not connected.', 'centous-multi-form-connector-monday' ) );
            }
        }
        /**
         * ===============================
         * MONDAY API TEST REQUEST
         * ===============================
         * We fetch account info using GraphQL
         */
        $query = json_encode([
            'query' => '{ me { id name email } }'
        ]);
        $response = wp_remote_post( 'https://api.monday.com/v2', [
            'headers' => cf7monday_get_api_headers( $access_token ),
            'body'    => $query,
            'timeout' => 20,
        ]);
        /**
         * ===============================
         * RESPONSE HANDLING
         * ===============================
         */
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( $response->get_error_message() );
        }
        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $status_code !== 200 || isset( $body['errors'] ) ) {
            wp_send_json_error(
                $body['errors'][0]['message'] ?? __( 'Monday CRM connection failed.', 'centous-multi-form-connector-monday' )
            );
        }
    
        /**
         * Save account info (optional)
         */
        if ( isset( $body['data']['me']['id'] ) ) {
            update_option( 'cf7monday_user_id', sanitize_text_field( $body['data']['me']['id'] ) );
            update_option( 'cf7monday_user_email', sanitize_email( $body['data']['me']['email'] ) );
        }

        update_option( 'cf7monday_connection_verified', 1 );

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';
		$client = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
		$client->ensure_crm_boards();

        wp_send_json_success(
            __( 'Monday CRM connection test successful.', 'centous-multi-form-connector-monday' )
        );
    }

}
