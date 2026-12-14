<?php
/**
 * Elementor forms parser functionality for Monday CRM.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/elementor
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Elementor forms parser class for Monday CRM.
 *
 * Converts Elementor form submission into clean array.
 */
class CF7MONDAY_ElementorParser {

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
	 * Parse Elementor form submission.
	 *
	 * @param object $record Elementor submission record.
	 * @return array
	 */
	public function parse_submission( $record ) {
		$parsed_data = array();
		$fields      = $record->get( 'fields' );

		if ( ! empty( $fields ) && is_array( $fields ) ) {
			foreach ( $fields as $field_key => $field_data ) {
				if ( ! is_array( $field_data ) ) {
					continue;
				}

				$value = isset( $field_data['raw_value'] ) ? $field_data['raw_value'] : ( $field_data['value'] ?? '' );
				if ( is_array( $value ) ) {
					$value = implode( ', ', array_map( 'sanitize_textarea_field', $value ) );
				} else {
					$value = sanitize_textarea_field( $value );
				}

				if ( '' === $value ) {
					continue;
				}

				$this->store_parsed_field_value( $parsed_data, $field_key, $field_data, $value );
			}
		}

		$parsed_data['_form_id']    = absint(
			cf7monday_get_elementor_form_identifier(
				absint( $record->get_form_settings( 'form_post_id' ) ),
				(string) $record->get_form_settings( 'id' )
			)
		);
		$parsed_data['_form_name']  = sanitize_text_field( (string) $record->get_form_settings( 'form_name' ) );
		$parsed_data['_timestamp']  = current_time( 'mysql' );
		$parsed_data['_source']     = 'elementor';

		return $parsed_data;
	}

	/**
	 * Store parsed field data with multiple compatible keys.
	 *
	 * @param array  $parsed_data Parsed data array (passed by reference).
	 * @param string $field_key Field key from record array.
	 * @param array  $field_data Elementor field data.
	 * @param string $field_value Sanitized field value.
	 * @return void
	 */
	private function store_parsed_field_value( &$parsed_data, $field_key, $field_data, $field_value ) {
		$field_key = sanitize_key( (string) $field_key );
		if ( ! empty( $field_key ) ) {
			$parsed_data[ $field_key ] = $field_value;
		}

		if ( ! empty( $field_data['id'] ) ) {
			$field_id = sanitize_key( (string) $field_data['id'] );
			if ( ! empty( $field_id ) ) {
				$parsed_data[ $field_id ] = $field_value;
			}
		}

		if ( ! empty( $field_data['title'] ) ) {
			$field_title = sanitize_text_field( (string) $field_data['title'] );
			if ( ! empty( $field_title ) ) {
				$parsed_data[ $field_title ] = $field_value;
			}
		}
	}
}

