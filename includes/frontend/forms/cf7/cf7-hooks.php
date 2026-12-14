<?php
/**
 * Contact Form 7 hooks functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/cf7
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Contact Form 7 hooks class
 *
 * Hooks into CF7 submit event
 */
class CF7MONDAY_CF7Hooks {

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
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register Contact Form 7 hooks
	 *
	 * @since    1.0.0
	 */
	public function register_hooks() {
		// Hook into Contact Form 7 submission
		add_action( 'wpcf7_before_send_mail', array( $this, 'handle_form_submission' ), 10, 1 );
	}

	/**
	 * Handle Contact Form 7 submission
	 *
	 * @since    1.0.0
	 * @param    WPCF7_ContactForm    $contact_form    The Contact Form 7 form object.
	 */
	public function handle_form_submission( $contact_form ) {
		// Load parser
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/cf7/cf7-parser.php';
		$parser = new CF7MONDAY_CF7Parser( $this->plugin_name, $this->version );

		// Get submission data
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}

		// Parse form data
		$form_data = $parser->parse_submission( $contact_form, $submission );
		// Process with CRM
		$this->process_with_crm( $contact_form->id(), $form_data );
	}
	
	/**
	 * Process form data with CRM
	 *
	 * @since    1.0.0
	 * @param    int    $form_id    The form ID.
	 * @param    array  $form_data  The parsed form data.
	 */
	private function process_with_crm( $form_id, $form_data ) {

		$feeds = cf7monday_get_form_feeds( $form_id, 'cf7' );

		if ( empty( $feeds ) ) {
			return;
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';

		foreach ( $feeds as $feed ) {
			$feed_id        = (int) $feed['id'];
			$monday_module = $feed['monday_module'];  // contacts | companies | deals
			$fields_map     = $feed['fields_map'];

			$crm_client = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
			$request_data = cf7monday_map_fields( $form_data, $fields_map );
			
			/**
			 * SEND DATA TO Monday BASED ON MODULE
			 */
			switch ( $monday_module ) {
				case 'contacts':
					$response_data = $crm_client->sync_contact( $request_data );
					break;
				case 'leads':
					$response_data = $crm_client->sync_lead( $request_data );
					break;

				case 'deals':
					$response_data = $crm_client->sync_deal( $request_data );
					break;
				default:
					$response_data = [
						'status'  => 'failed',
						'message' => __( 'Invalid Monday module selected.', 'centous-multi-form-connector-monday' ),
					];
					break;
			}
			if ( is_array( $response_data ) && ! empty( $response_data['status'] ) && $response_data['status'] === 'success' ) {
				$monday_status = 'success';
				$status         = 'success';
				$message        = $response_data['message'] ?? __( 'Record created successfully.', 'centous-multi-form-connector-monday' );
			} else {
				$monday_status = 'failed';
				$status         = 'failed';

				// Default message
				$message = __( 'Monday API error', 'centous-multi-form-connector-monday' );

				// Monday error response (duplicate, validation, etc.)
				if ( is_array( $response_data ) ) {
					if ( ! empty( $response_data['message'] ) ) {
						$message = $response_data['message'];
					}

					// Append field name if available (Email, Phone, etc.)
					if ( ! empty( $response_data['details']['api_name'] ) ) {
						$message .= ' (' . $response_data['details']['api_name'] . ')';
					}
				}

				// EMAIL NOTIFICATION ON ERROR
				$email_subject = sprintf(
					/* translators: %d: form ID */
					__( 'Monday Integration Error (Form ID: %d)', 'centous-multi-form-connector-monday' ),
					$form_id
				);

				$email_body = __( "Monday record creation failed.\n\n", 'centous-multi-form-connector-monday' );

				$email_body .= sprintf(
					/* translators: %d: Contact Form 7 form ID */
					__( "Form ID: %d\n", 'centous-multi-form-connector-monday' ),
					(int) $form_id
				);

				$email_body .= sprintf(
					/* translators: %d: Feed ID */
					__( "Feed ID: %d\n", 'centous-multi-form-connector-monday' ),
					(int) $feed_id
				);

				$email_body .= sprintf(
					/* translators: %s: Monday module name */
					__( "Module: %s\n\n", 'centous-multi-form-connector-monday' ),
					sanitize_text_field( $monday_module )
				);

				$email_body .= sprintf(
					/* translators: %s: Error message from Monday API */
					__( "Error Message:\n%s\n\n", 'centous-multi-form-connector-monday' ),
					sanitize_textarea_field( $message )
				);

				$email_body .= __( "Request Data:\n", 'centous-multi-form-connector-monday' );
				$email_body .= wp_json_encode( $request_data, JSON_PRETTY_PRINT ) . "\n\n";

				$email_body .= __( "Response Data:\n", 'centous-multi-form-connector-monday' );
				$email_body .= wp_json_encode( $response_data, JSON_PRETTY_PRINT );

				$this->cf7monday_notify_on_error( $email_subject, $email_body );
			}

			// Save logs into Database not CRM
			if ( cf7monday_is_logging_enabled() ) {
				cf7monday_log(
					$form_id,
					$feed_id,
					$request_data,
					$response_data,
					$monday_status,
					$status,
					$message
				);
			}
		}
	}

	/**
	 * Send email notification when Monday API integration fails.
	 *
	 * Sends an email to the configured comma-separated list of recipients
	 * defined in plugin settings. If no emails are configured, the function
	 * exits silently.
	 *
	 * @since 1.0.0
	 *
	 * @param string $subject Email subject.
	 * @param string $message Email message body (plain text).
	 *
	 * @return void
	 */
	private function cf7monday_notify_on_error( $subject, $message ) {
		$emails = get_option( 'cf7monday_error_email', '' );

		if ( empty( $emails ) ) {
			return;
		}

		// If stored as string.
		if ( is_string( $emails ) ) {
			$emails = explode( ',', $emails );
		}

		// If stored as array.
		if ( ! is_array( $emails ) ) {
			return;
		}

		$emails = array_map( 'trim', $emails );
		$emails = array_map( 'sanitize_email', $emails );
		$emails = array_filter( $emails );

		if ( empty( $emails ) ) {
			return;
		}

		wp_mail(
			$emails,
			$subject,
			$message,
			array(
				'Content-Type: text/plain; charset=UTF-8',
			)
		);
	}
}
