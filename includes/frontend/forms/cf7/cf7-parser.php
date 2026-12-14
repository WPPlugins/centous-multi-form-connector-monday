<?php
/**
 * Contact Form 7 parser functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/cf7
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Contact Form 7 parser class
 *
 * Converts CF7 submission into clean array
 */
class CF7MONDAY_CF7Parser {

	private $plugin_name;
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
	 * Parse Contact Form 7 submission
	 *
	 * @since    1.0.0
	 * @param    WPCF7_ContactForm    $contact_form    The Contact Form 7 form object.
	 * @param    WPCF7_Submission     $submission      The Contact Form 7 submission object.
	 * @return   array    The parsed form data as a clean array.
	 */
	public function parse_submission( $contact_form, $submission ) {

		$posted_data  = $submission->get_posted_data();

		$parsed_data  = array();
		$field_mapping = cf7monday_get_option( 'form_' . $contact_form->id() . '_mapping', array() );

		foreach ( $posted_data as $field_name => $field_value ) {

			if ( strpos( $field_name, '_' ) === 0 ) {
				continue;
			}

			$mapped_name = isset( $field_mapping[ $field_name ] ) ? $field_mapping[ $field_name ] : $field_name;

			if ( is_array( $field_value ) ) {
				$parsed_data[ $mapped_name ] = array_map( 'sanitize_text_field', $field_value );
				continue;
			}

			// Smart sanitization
			if ( is_email( $field_value ) ) {
				$parsed_data[ $mapped_name ] = cf7monday_sanitize_email( $field_value );
			} elseif ( preg_match( '/tel|phone/i', $field_name ) ) {
				$parsed_data[ $mapped_name ] = sanitize_text_field( $field_value );
			} else {
				$parsed_data[ $mapped_name ] = sanitize_textarea_field( $field_value );
			}
		}

		// Metadata for logs only (not sent to Monday)
		$parsed_data['_meta'] = array(
			'form_id'   => $contact_form->id(),
			'form_name' => $contact_form->title(),
			'timestamp' => current_time( 'mysql' ),
			'user_ip'   => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
		);

		return $parsed_data;
	}
}

