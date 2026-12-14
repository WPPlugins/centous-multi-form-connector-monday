<?php
/**
 * Monday Token Manager
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/crm/monday
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Monday Token Manager class
 *
 * Handles OAuth 2.1 token management for Monday CRM.
 */
class CF7MONDAY_TokenManager {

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
	 * Last token refresh error message.
	 *
	 * @since 1.0.0
	 * @access private
	 * @var string
	 */
	private $last_refresh_error = '';

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string $plugin_name The name of this plugin.
	 * @param    string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Get the last token refresh error message.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_last_refresh_error() {
		return $this->last_refresh_error;
	}

	/**
	 * monday.com OAuth 2.1 token endpoint.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_token_endpoint() {
		return 'https://auth.monday.com/oauth_ms/oauth/token';
	}

	/**
	 * Refresh Monday access token.
	 *
	 * Uses the refresh token to generate a new access token
	 * and a rotated refresh token from monday.com OAuth 2.1.
	 *
	 * @param string $client_id     Monday client ID.
	 * @param string $client_secret Monday client secret.
	 * @param string $refresh_token Monday refresh token.
	 *
	 * @return array|null New token data on success, null on failure.
	 */
	public function refresh_access_token( $client_id, $client_secret, $refresh_token ) {
		$this->last_refresh_error = '';

		if ( empty( $client_id ) || empty( $client_secret ) || empty( $refresh_token ) ) {
			$this->last_refresh_error = __( 'monday.com OAuth credentials or refresh token are missing. Please reconnect monday.com.', 'centous-multi-form-connector-monday' );
			return null;
		}

		$response = wp_remote_post(
			$this->get_token_endpoint(),
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'grant_type'    => 'refresh_token',
						'client_id'     => $client_id,
						'client_secret' => $client_secret,
						'refresh_token' => $refresh_token,
					)
				),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->last_refresh_error = $response->get_error_message();
			return null;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== (int) $status_code || empty( $data['access_token'] ) ) {
			$this->last_refresh_error = isset( $data['error_description'] )
				? $data['error_description']
				: __( 'Failed to refresh monday.com access token. Please reconnect monday.com.', 'centous-multi-form-connector-monday' );
			return null;
		}

		$expires_in = isset( $data['expires_in'] ) ? absint( $data['expires_in'] ) : 86400;

		update_option( 'cf7monday_access_token', cf7monday_encrypt( $data['access_token'] ) );
		update_option( 'cf7monday_token_expiration', time() + max( 60, $expires_in - 60 ) );

		// Refresh tokens rotate and are single-use.
		if ( ! empty( $data['refresh_token'] ) ) {
			update_option( 'cf7monday_refresh_token', cf7monday_encrypt( $data['refresh_token'] ) );
		}

		return array(
			'access_token'  => $data['access_token'],
			'refresh_token' => isset( $data['refresh_token'] ) ? $data['refresh_token'] : $refresh_token,
			'expires_in'    => time() + $expires_in,
		);
	}

	/**
	 * Check if token is expired
	 *
	 * @since    1.0.0
	 * @return   bool    True if token is expired, false otherwise.
	 */
	public function is_token_expired() {
		$expiration = get_option( 'cf7monday_token_expiration' );

		if ( empty( $expiration ) ) {
			return true;
		}

		return time() > (int) $expiration;
	}

	/**
	 * Get access token using Monday credentials
	 *
	 * @since    1.0.0
	 * @param    string $client_id          The client ID.
	 * @param    string $client_secret      The client secret.
	 * @param    string $authorization_code The authorization code.
	 * @param    string $redirect_uri       The redirect URI.
	 * @param    string $code_verifier      PKCE code verifier.
	 * @return   array  Token data array.
	 */
	public function get_access_token_using_credentials( $client_id, $client_secret, $authorization_code, $redirect_uri, $code_verifier = '' ) {
		$body = array(
			'grant_type'    => 'authorization_code',
			'client_id'     => $client_id,
			'client_secret' => $client_secret,
			'redirect_uri'  => $redirect_uri,
			'code'          => $authorization_code,
		);

		if ( ! empty( $code_verifier ) ) {
			$body['code_verifier'] = $code_verifier;
		}

		$response = wp_remote_post(
			$this->get_token_endpoint(),
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data['access_token'] ) ) {
			return array(
				'success' => false,
				'data'    => $data,
				'message' => isset( $data['error_description'] )
					? $data['error_description']
					: __( 'OAuth failed', 'centous-multi-form-connector-monday' ),
			);
		}

		$expires_in = isset( $data['expires_in'] ) ? absint( $data['expires_in'] ) : 86400;

		update_option( 'cf7monday_access_token', cf7monday_encrypt( $data['access_token'] ) );
		update_option( 'cf7monday_token_expiration', time() + max( 60, $expires_in - 60 ) );

		if ( ! empty( $data['refresh_token'] ) ) {
			update_option( 'cf7monday_refresh_token', cf7monday_encrypt( $data['refresh_token'] ) );
		}

		return array(
			'success' => true,
			'data'    => $data,
		);
	}

	/**
	 * Get Monday API base domain.
	 *
	 * @return string API base domain.
	 */
	public function get_api_domain() {
		return 'https://api.monday.com';
	}

	/**
	 * Get a valid Monday access token.
	 *
	 * Refreshes the access token if expired
	 * and returns a valid token.
	 *
	 * @return string|null Access token on success, null on failure.
	 */
	public function get_valid_access_token() {
		$private_token = cf7monday_decrypt(
			get_option( 'cf7monday_private_app_token' )
		);

		if ( ! empty( $private_token ) ) {
			return $private_token;
		}

		$access_token  = cf7monday_decrypt( get_option( 'cf7monday_access_token' ) );
		$refresh_token = cf7monday_decrypt( get_option( 'cf7monday_refresh_token' ) );

		if ( empty( $access_token ) ) {
			return null;
		}

		if ( $this->is_token_expired() && ! empty( $refresh_token ) ) {
			$client_id     = cf7monday_decrypt( get_option( 'cf7monday_client_id' ) );
			$client_secret = cf7monday_decrypt( get_option( 'cf7monday_client_secret' ) );

			$new_token = $this->refresh_access_token(
				$client_id,
				$client_secret,
				$refresh_token
			);

			if ( ! empty( $new_token['access_token'] ) ) {
				return $new_token['access_token'];
			}

			// Keep using the current token if refresh fails and it may still be valid.
			return $access_token;
		}

		return $access_token;
	}
}
