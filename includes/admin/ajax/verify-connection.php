<?php
/**
 * Verify connection AJAX handler
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
	die;
}

/**
 * Verify connection AJAX class
 */
class CF7MONDAY_VerifyConnection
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
	 * Token manager instance.
	 *
	 * Handles retrieval of a valid Monday access token.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      CF7MONDAY_TokenManager $token_manager Token manager instance.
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

		// Initialize token manager for accessing Monday API.
		if ( ! class_exists( 'CF7MONDAY_TokenManager' ) ) {
			require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/token-manager.php';
		}

		$this->token_manager = new CF7MONDAY_TokenManager( $this->plugin_name, $this->version );
	}

	/**
	 * Handle verify connection AJAX request
	 *
	 * @since    1.0.0
	 */
	public function handle_ajax() {

		// Verify nonce
		check_ajax_referer( 'cf7monday_verify_connection', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Insufficient permissions.', 'centous-multi-form-connector-monday' ) );
		}

		// Collect POST parameters
		$account_name       = isset( $_POST['account_name'] ) ? sanitize_text_field( wp_unslash( $_POST['account_name'] ) ) : '';
		$useremail          = isset( $_POST['useremail'] ) ? sanitize_text_field( wp_unslash( $_POST['useremail'] ) ) : '';
		$client_id          = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$client_secret      = isset( $_POST['client_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) : '';
		$authorization_code = isset( $_POST['authorization_code'] ) ? sanitize_text_field( wp_unslash( $_POST['authorization_code'] ) ) : '';
		$code_verifier      = isset( $_POST['code_verifier'] ) ? sanitize_text_field( wp_unslash( $_POST['code_verifier'] ) ) : '';

		if ( empty( $client_id ) || empty( $client_secret ) || empty( $authorization_code ) || empty( $code_verifier ) ) {
			wp_send_json_error( __( 'Missing required OAuth parameters.', 'centous-multi-form-connector-monday' ) );
		}

		$redirect_uri = rest_url( 'cf7monday/v1/oauth-callback' );

		// Exchange authorization code for access + refresh tokens (OAuth 2.1 + PKCE).
		$response = wp_remote_post(
			'https://auth.monday.com/oauth_ms/oauth/token',
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'grant_type'    => 'authorization_code',
						'client_id'     => $client_id,
						'client_secret' => $client_secret,
						'redirect_uri'  => $redirect_uri,
						'code'          => $authorization_code,
						'code_verifier' => $code_verifier,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			wp_send_json_error( __( 'Invalid response from Monday.com.', 'centous-multi-form-connector-monday' ) );
		}

		if ( empty( $body['access_token'] ) ) {
			$error_msg = isset( $body['error_description'] ) ? $body['error_description'] : __( 'Failed to obtain access token', 'centous-multi-form-connector-monday' );
			if ( empty( $error_msg ) && isset( $body['error'] ) ) {
				$error_msg = $body['error'];
			}
			wp_send_json_error( $error_msg );
		}

		$expires_in = isset( $body['expires_in'] ) ? absint( $body['expires_in'] ) : 86400;

		// Store Monday tokens securely.
		update_option( 'cf7monday_account_name', $account_name );
		update_option( 'cf7monday_client_id', cf7monday_encrypt( $client_id ) );
		update_option( 'cf7monday_client_secret', cf7monday_encrypt( $client_secret ) );
		update_option( 'cf7monday_access_token', cf7monday_encrypt( $body['access_token'] ) );
		update_option( 'cf7monday_token_expiration', time() + max( 60, $expires_in - 60 ) );
		update_option( 'cf7monday_token_type', isset( $body['token_type'] ) ? sanitize_text_field( $body['token_type'] ) : 'Bearer' );

		if ( ! empty( $body['refresh_token'] ) ) {
			update_option( 'cf7monday_refresh_token', cf7monday_encrypt( $body['refresh_token'] ) );
		} else {
			delete_option( 'cf7monday_refresh_token' );
		}

		if ( ! empty( $body['region'] ) ) {
			update_option( 'cf7monday_oauth_region', sanitize_text_field( $body['region'] ) );
		}

		if ( '' !== $useremail ) {
			$emails        = array_map( 'trim', explode( ',', $useremail ) );
			$valid_emails  = array();

			foreach ( $emails as $email ) {
				if ( is_email( $email ) ) {
					$valid_emails[] = cf7monday_sanitize_email( $email );
				}
			}

			$valid_emails = array_unique( $valid_emails );
			update_option( 'cf7monday_error_email', $valid_emails );
		}

		$access_token     = $body['access_token'];
		$account_response = wp_remote_post(
			'https://api.monday.com/v2',
			array(
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode(
					array(
						'query' => '{ me { account { slug } } }',
					)
				),
				'timeout' => 20,
			)
		);

		if ( ! is_wp_error( $account_response ) ) {
			$account_body = json_decode( wp_remote_retrieve_body( $account_response ), true );

			if ( ! empty( $account_body['data']['me']['account']['slug'] ) ) {
				$slug = sanitize_text_field( $account_body['data']['me']['account']['slug'] );
				update_option( 'cf7monday_subdomain_name', $slug );
			}
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';
		$client = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
		$client->ensure_crm_boards();

		wp_send_json_success( __( 'Monday.com connected successfully.', 'centous-multi-form-connector-monday' ) );
	}

}
