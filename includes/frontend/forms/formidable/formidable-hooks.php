<?php
/**
 * Formidable Forms hooks functionality.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/formidable
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Formidable Forms hooks class.
 */
class CF7MONDAY_FormidableHooks {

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
	 * @param string $version     Plugin version.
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
		add_action( 'frm_after_create_entry', array( $this, 'handle_form_submission' ), 25, 3 );
	}

	/**
	 * Handle Formidable Forms submission.
	 *
	 * @param int   $entry_id Formidable entry ID.
	 * @param int   $form_id  Formidable form ID.
	 * @param array $args     Optional hook arguments.
	 * @return void
	 */
	public function handle_form_submission( $entry_id, $form_id, $args = array() ) {
		if ( ! empty( $args['is_child'] ) ) {
			return;
		}

		$entry_id = absint( $entry_id );
		$form_id  = absint( $form_id );

		if ( ! $entry_id ) {
			return;
		}

		if ( class_exists( 'FrmEntry' ) ) {
			$entry = FrmEntry::getOne( $entry_id );

			if ( $entry ) {
				if ( ! empty( $entry->parent_item_id ) ) {
					return;
				}

				if ( ! $form_id && ! empty( $entry->form_id ) ) {
					$form_id = absint( $entry->form_id );
				}
			}
		}

		if ( ! $form_id ) {
			return;
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/formidable/formidable-parser.php';

		$parser    = new CF7MONDAY_FormidableParser( $this->plugin_name, $this->version );
		$form_data = $parser->parse_submission( $entry_id, $form_id );

		if ( empty( $form_data ) || ! $this->has_submission_fields( $form_data ) ) {
			return;
		}

		$this->process_with_crm( $form_id, $form_data );
	}

	/**
	 * Determine whether parsed submission data contains mappable field values.
	 *
	 * @param array $form_data Parsed form data.
	 * @return bool
	 */
	private function has_submission_fields( $form_data ) {
		if ( ! is_array( $form_data ) ) {
			return false;
		}

		foreach ( $form_data as $key => $value ) {
			if ( 0 === strpos( (string) $key, '_' ) ) {
				continue;
			}

			if ( null !== $value && '' !== (string) $value ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Process parsed data with Monday CRM.
	 *
	 * @param int   $form_id   Formidable form ID.
	 * @param array $form_data Parsed form data.
	 * @return void
	 */
	private function process_with_crm( $form_id, $form_data ) {
		$feeds = cf7monday_get_form_feeds( $form_id, 'formidable' );

		if ( empty( $feeds ) ) {
			return;
		}

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';

		foreach ( $feeds as $feed ) {
			$feed_id       = (int) $feed['id'];
			$monday_module = isset( $feed['monday_module'] ) ? sanitize_text_field( $feed['monday_module'] ) : '';
			$fields_map    = isset( $feed['fields_map'] ) ? $feed['fields_map'] : array();

			if ( is_string( $fields_map ) ) {
				$fields_map = json_decode( $fields_map, true );
			}

			if ( empty( $monday_module ) ) {
				continue;
			}

			$crm_client   = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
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
				$message       = ! empty( $response_data['message'] )
					? sanitize_text_field( $response_data['message'] )
					: __( 'Record created successfully.', 'centous-multi-form-connector-monday' );
			} else {
				$monday_status = 'failed';
				$status        = 'failed';
				$message       = __( 'Monday API error', 'centous-multi-form-connector-monday' );

				if ( is_array( $response_data ) ) {
					if ( ! empty( $response_data['message'] ) ) {
						$message = sanitize_text_field( $response_data['message'] );
					}

					if ( ! empty( $response_data['details']['api_name'] ) ) {
						$message .= ' (' . sanitize_text_field( $response_data['details']['api_name'] ) . ')';
					}
				}

				$email_subject = sprintf(
					/* translators: %d: Formidable form ID */
					__( 'Monday Integration Error (Formidable Form ID: %d)', 'centous-multi-form-connector-monday' ),
					$form_id
				);

				$email_body  = __( "Monday record creation failed.\n\n", 'centous-multi-form-connector-monday' );
				$email_body .= sprintf(
					/* translators: %d: Form ID */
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

				$this->formidable_notify_on_error( $email_subject, $email_body );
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
					'formidable'
				);
			}
		}
	}

	/**
	 * Send error notification email.
	 *
	 * @param string $subject Email subject.
	 * @param string $message Email body.
	 * @return void
	 */
	private function formidable_notify_on_error( $subject, $message ) {
		$emails = get_option( 'cf7monday_error_email', '' );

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
