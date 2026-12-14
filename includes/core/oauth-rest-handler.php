<?php
/**
 * OAuth Callback REST API Handler
 *
 * Handles the OAuth callback from Monday using a clean REST endpoint
 * instead of relying on WordPress AJAX with query parameters.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/core
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * OAuth REST Handler class
 */
class CF7MONDAY_OAuth_REST_Handler {

	/**
	 * Register REST endpoints
	 *
	 * @since    1.0.0
	 */
	public function register_routes() {
		register_rest_route(
			'cf7monday/v1',
			'/oauth-callback',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle_callback' ),
				'permission_callback' => '__return_true', // Public endpoint for OAuth callback
			)
		);
	}

	/**
	 * Handle OAuth callback
	 *
	 * This function handles the OAuth callback by storing the code in localStorage
	 * or redirecting back to the parent window with the authorization code
	 *
	 * @since    1.0.0
	 * @param    WP_REST_Request $request The REST request object.
	 * @return   WP_REST_Response
	 */
	public function handle_callback( $request ) {
		// Clear any output buffers to prevent WordPress from adding wrappers
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		// Get query parameters safely
		$code  = $request->get_param( 'code' );
		$error = $request->get_param( 'error' );
		$state = $request->get_param( 'state' );

		// Get the parent window's origin and admin URL
		$home_scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
		$home_host   = wp_parse_url( home_url(), PHP_URL_HOST );
		$home_port   = wp_parse_url( home_url(), PHP_URL_PORT );

		$parent_origin = '';
		if ( ! empty( $home_scheme ) && ! empty( $home_host ) ) {
			$parent_origin = $home_scheme . '://' . $home_host;
			if ( ! empty( $home_port ) ) {
				$parent_origin .= ':' . $home_port;
			}
		}
		$admin_page_url = admin_url( 'admin.php?page=cf7monday&step=2' );
		
		// Set proper headers before any output
		@header( 'Content-Type: text/html; charset=utf-8' );
		@header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		@header( 'Pragma: no-cache' );
		@header( 'Expires: 0' );
		
		// Output the HTML response directly
		$html = '<!DOCTYPE html>
<html>
<head>
	<title>OAuth Callback</title>
</head>
<body>
	<p>Processing authorization...</p>
	<script>
		
		// Extract code and error from URL parameters
		const params = new URLSearchParams(window.location.search);
		const authorizationCode = params.get("code");		
		
		// Get parent origin
		const parentOrigin = "' . esc_js( $parent_origin ) . '";
		const adminPageUrl = "' . esc_js( $admin_page_url ) . '";

		const authorizationError = params.get("error");

		// Helper function to store code and notify parent
		function notifyParent(data) {
			// Store in localStorage for cross-window access
			localStorage.setItem("cf7monday_oauth_code", JSON.stringify(data));
			
			// Try to send via postMessage if window.opener exists
			if (window.opener && window.opener !== window && parentOrigin) {
				try {
					window.opener.postMessage(data, parentOrigin);
				} catch (e) {
				
				}
				window.close();
				return;
			}
			
			// Fallback: redirect to admin page with data in URL
			const encodedData = btoa(JSON.stringify(data));
			window.location.href = adminPageUrl + "&oauth_callback=" + encodedData;
		}

		if (authorizationCode) {
			notifyParent({
				type: "oauth_callback",
				authorizationCode: authorizationCode,
				timestamp: new Date().getTime()
			});
		} else if (authorizationError) {
			notifyParent({
				type: "oauth_callback",
				error: authorizationError,
				timestamp: new Date().getTime()
			});
		} else {
			notifyParent({
				type: "oauth_callback",
				error: "No authorization code or error received",
				timestamp: new Date().getTime()
			});
		}
	</script>
</body>
</html>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $html;
		exit();
	}
}
