<?php
/**
 * Monday notes AJAX handler
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
	die;
}

/**
 * Monday Notes AJAX class
 */
class CF7MONDAY_SendNotes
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
	 * @var      CF7MONDAY_TokenManager    $token_manager    The token manager instance.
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
	 * Handle AJAX request to send note to monday.
	 *
	 * @since    1.0.0
	 */
	public function send_notes()
	{
		check_ajax_referer('cf7monday_verify_connection', 'nonce');

		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __('Unauthorized user.', 'centous-multi-form-connector-monday')
				)
			);
		}

		$entry_id                   = absint( $_POST['entry_id'] ?? 0 );
		$cf7monday_record_id       = absint( $_POST['record_id'] ?? 0 );
		$cf7monday_monday_module  = sanitize_key( $_POST['monday_module'] ?? '' );
		if($cf7monday_monday_module === 'deals') {
			$cf7monday_monday_module_id = get_option( 'cf7monday_deals_board_id' );
		}elseif($cf7monday_monday_module === 'contacts') {
			$cf7monday_monday_module_id = get_option( 'cf7monday_contacts_board_id' );
		}elseif($cf7monday_monday_module === 'leads') {
			$cf7monday_monday_module_id = get_option( 'cf7monday_leads_board_id' );
		}
    	$monday_note  = isset($_POST['note']) ? wp_kses_post( wp_unslash( $_POST['note'] ) ) : ''; // phpcs:ignore


    	if ( ! $entry_id || empty( $monday_note ) || empty( $cf7monday_monday_module_id )) {
	        wp_send_json_error(
	        	[
	            	'message' => __( 'Invalid note data.', 'centous-multi-form-connector-monday' ),
	        	]
	    	);
	    }

	    if ( ! $cf7monday_record_id ) {
			wp_send_json_error(
				[
		            'message' => __( 'Monday record not found.', 'centous-multi-form-connector-monday' ),
		        ]
		    );
	    }

	    // Send to Monday
	    $monday_note_id = $this->send_note_to_monday( $cf7monday_record_id, $monday_note );

	    if ( is_wp_error( $monday_note_id ) ) {
	        wp_send_json_error(
	        	[
	            	'message' => $monday_note_id->get_error_message(),
	        	]
	    	);
	    }

	    $monday_note_meta = array(
    		'monday_note_user_id' => get_current_user_id(),
    		'monday_note_date'    => current_time( 'mysql' )
    	);

	    global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
		    $wpdb->prefix . 'cf7monday_logs',
		    [
		        'monday_note_id'   => sanitize_text_field( $monday_note_id ),
		        'monday_note'      => wp_kses_post( $monday_note ),
		        'monday_note_meta' => wp_json_encode( $monday_note_meta ),
		        'updated_at'     => current_time( 'mysql' ),
		    ],
		    [
		        'id' => (int) $entry_id,
		    ],
		    [
		        '%s', // monday_note_id
		        '%s', // monday_note
		        '%s', // monday_note_meta (JSON)
		        '%s', // updated_at
		    ],
		    [
		        '%d',
		    ]
		);
	    wp_send_json_success(
	    	[
	        	'message' => __( 'Note added to Monday successfully.', 'centous-multi-form-connector-monday' ),
	    	]
		);
	}

	/**
	 * API to send note to Monday.
	 *
	 * @since    1.0.0
	 */
	private function send_note_to_monday( $item_id, $note_content ) {
		$access_token = $this->token_manager->get_valid_access_token();

		if ( empty( $access_token ) ) {
			return new WP_Error(
				'no_token',
				__( 'Access token missing.', 'centous-multi-form-connector-monday' )
			);
		}

		$api_url = 'https://api.monday.com/v2';

		$query = '
			mutation ($itemId: ID!, $body: String!) {
				create_update (item_id: $itemId, body: $body) {
					id
				}
			}
		';

		$variables = [
			'itemId' => (int) $item_id,
			'body'   => wp_kses_post( $note_content ),
		];

		$response = wp_remote_post(
			$api_url,
			[
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body' => wp_json_encode(
					[
						'query'     => $query,
						'variables' => $variables,
					]
				),
				'timeout' => 20,
			]
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $body['errors'] ) ) {
			return new WP_Error(
				'monday_note_failed',
				__( 'Failed to create Monday note.', 'centous-multi-form-connector-monday' )
			);
		}

		return $body['data']['create_update']['id'] ?? false;
	}

	/**
	 * API to delete note to Monday.
	 *
	 * @since    1.0.0
	 */
	/**
	 * Handle AJAX request to delete Monday note.
	 *
	 * @since 1.0.0
	 */
	public function delete_notes_ajax() {

	    check_ajax_referer( 'cf7monday_verify_connection', 'nonce' );

	    if ( ! current_user_can( 'manage_options' ) ) {
	        wp_send_json_error(
	            [ 'message' => __( 'Unauthorized user.', 'centous-multi-form-connector-monday' ) ]
	        );
	    }

		$log_id = isset( $_POST['entry_id'] )
			? absint( wp_unslash( $_POST['entry_id'] ) )
			: 0;

		$monday_note_id = isset( $_POST['monday_note_id'] )
			? sanitize_text_field( wp_unslash( $_POST['monday_note_id'] ) )
			: '';

		$monday_module = isset( $_POST['monday_module'] )
			? sanitize_text_field( wp_unslash( $_POST['monday_module'] ) )
			: '';

		$monday_record_id = isset( $_POST['monday_note_id'] )
			? sanitize_text_field( wp_unslash( $_POST['monday_note_id'] ) )
			: '';	

	    if ( ! $log_id || empty( $monday_note_id ) || empty( $monday_module ) ) {
	        wp_send_json_error(
	            [ 'message' => __( 'Monday record not found.', 'centous-multi-form-connector-monday' ) ]
	        );
	    }

	    // Delete from Monday
	    $result = $this->delete_note_from_monday($monday_record_id, $monday_note_id );

	    if ( is_wp_error( $result ) ) {
	        wp_send_json_error(
	            [ 'message' => $result->get_error_message() ]
	        );
	    }

	    if ( ! is_wp_error( $result ) ) {
		    // Delete locally (clear columns)
		    global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		    $wpdb->update(
		        $wpdb->prefix . 'cf7monday_logs',
		        [
		            'monday_note_id' => null,
		            'monday_note'    => null,
			        'monday_note_meta'=> null,
		            'updated_at'   => current_time( 'mysql' ),
		        ],
		        [
		            'id' => $log_id,
		        ],
		        [ '%s', '%s', '%s', '%s' ],
		        [ '%d' ]
		    );
		    wp_send_json_success(
		        [ 'message' => __( 'Note deleted successfully.', 'centous-multi-form-connector-monday' ) ]
		    );
		}
	}

	/**
	 * Delete note from Monday.
	 */
	private function delete_note_from_monday( $update_id ) {
		$access_token = $this->token_manager->get_valid_access_token();
		if ( empty( $access_token ) ) {
			return new WP_Error(
				'no_token',
				__( 'Access token missing.', 'centous-multi-form-connector-monday' )
			);
		}

		$api_domain = 'https://api.monday.com/v2';

		$query = '
			mutation {
				delete_update (id: ' . intval( $update_id ) . ') {
					id
				}
			}
		';

		$response = wp_remote_post(
			$api_domain,
			[
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode( [ 'query' => $query ] ),
				'timeout' => 20,
			]
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['data']['delete_update']['id'] ) ) {
			return new WP_Error(
				'monday_delete_failed',
				__( 'Failed to delete note from Monday.', 'centous-multi-form-connector-monday' )
			);
		}

		return true;
	}

}
