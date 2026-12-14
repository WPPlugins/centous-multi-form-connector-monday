<?php
/**
 * Elementor forms hooks functionality for Monday CRM.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/elementor
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Elementor forms hooks class for Monday CRM.
 */
class CF7MONDAY_ElementorHooks {

	/**
	 * Plugin name.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $version Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'elementor_pro/forms/new_record', array( $this, 'handle_form_submission' ), 10, 2 );
	}

	/**
	 * Handle Elementor submission.
	 *
	 * @param object $record Elementor form record.
	 * @param object $ajax_handler Elementor ajax handler.
	 * @return void
	 */
	public function handle_form_submission( $record, $ajax_handler ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! is_object( $record ) || ! method_exists( $record, 'get_form_settings' ) ) {
			return;
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/elementor/elementor-parser.php';

		$parser = new CF7MONDAY_ElementorParser(
			$this->plugin_name,
			$this->version
		);

		$parsed_form_data = $parser->parse_submission( $record );

		$form_id = absint(
			cf7monday_get_elementor_form_identifier(
				absint( $record->get_form_settings( 'form_post_id' ) ),
				(string) $record->get_form_settings( 'id' )
			)
		);

		if ( empty( $form_id ) ) {
			return;
		}

		$this->process_with_crm(
			$form_id,
			$parsed_form_data
		);
	}

	/**
	 * Process with Monday CRM.
	 *
	 * @param int   $form_id Form ID.
	 * @param array $form_data Parsed form data.
	 * @return void
	 */
	private function process_with_crm( $form_id, $form_data ) {
		$feeds = cf7monday_get_form_feeds( $form_id, 'elementor' );

		if ( empty( $feeds ) ) {
			return;
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';

		foreach ( $feeds as $feed ) {
			$feed_id       = (int) $feed['id'];
			$monday_module = $feed['monday_module'];
			$fields_map    = $feed['fields_map'];

			$crm_client = new CF7MONDAY_MondayClient(
				$this->plugin_name,
				$this->version
			);

			$request_data = cf7monday_map_fields( $form_data, $fields_map );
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
					$response_data = array(
						'status'  => 'failed',
						'message' => __( 'Invalid Monday module selected.', 'centous-multi-form-connector-monday' ),
					);
					break;
			}

			if ( is_array( $response_data ) && ! empty( $response_data['status'] ) && 'success' === $response_data['status'] ) {
				$monday_status = 'success';
				$status        = 'success';
				$message       = $response_data['message'] ?? __( 'Record created successfully.', 'centous-multi-form-connector-monday' );
			} else {
				$monday_status = 'failed';
				$status        = 'failed';
				$message       = __( 'Monday API error', 'centous-multi-form-connector-monday' );

				if ( is_array( $response_data ) ) {
					if ( ! empty( $response_data['message'] ) ) {
						$message = $response_data['message'];
					}

					if ( ! empty( $response_data['details']['api_name'] ) ) {
						$message .= ' (' . $response_data['details']['api_name'] . ')';
					}
				}

				$email_subject = sprintf(
					/* translators: %d = Elementor Form ID */
					__( 'Monday Integration Error (Elementor ID: %d)', 'centous-multi-form-connector-monday' ),
					$form_id
				);

				$email_body  = __( "Monday record creation failed.\n\n", 'centous-multi-form-connector-monday' );
				$email_body .= sprintf(
					/* translators: %d = Form ID */
					__( "Form ID: %d\n", 'centous-multi-form-connector-monday' ),
					(int) $form_id
				);
				$email_body .= sprintf(
					/* translators: %d = Feed ID */
					__( "Feed ID: %d\n", 'centous-multi-form-connector-monday' ),
					(int) $feed_id
				);
				$email_body .= sprintf(
					/* translators: %s = Monday module name */
					__( "Module: %s\n\n", 'centous-multi-form-connector-monday' ),
					sanitize_text_field( $monday_module )
				);
				$email_body .= sprintf(
					/* translators: %s = Error message from Monday API */
					__( "Error Message:\n%s\n\n", 'centous-multi-form-connector-monday' ),
					sanitize_textarea_field( $message )
				);
				$email_body .= __( "Request Data:\n", 'centous-multi-form-connector-monday' );
				$email_body .= wp_json_encode( $request_data, JSON_PRETTY_PRINT ) . "\n\n";
				$email_body .= __( "Response Data:\n", 'centous-multi-form-connector-monday' );
				$email_body .= wp_json_encode( $response_data, JSON_PRETTY_PRINT );

				$this->notify_on_error(
					$email_subject,
					$email_body
				);
			}

			if ( cf7monday_is_logging_enabled() ) {
				cf7monday_log(
					$form_id,
					$feed_id,
					$request_data,
					$response_data,
					$monday_status,
					$status,
					$message,
					'elementor'
				);
			}
		}
	}

	/**
	 * Send error notification email.
	 *
	 * @param string $subject Subject.
	 * @param string $message Message.
	 * @return void
	 */
	private function notify_on_error( $subject, $message ) {
		$emails = get_option(
			'cf7monday_error_email',
			''
		);

		if ( empty( $emails ) ) {
			return;
		}

		if ( is_string( $emails ) ) {
			$emails = explode( ',', $emails );
		}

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

