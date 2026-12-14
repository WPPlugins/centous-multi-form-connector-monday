<?php
/**
 * WPForms parser functionality for Monday CRM.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/wpforms
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * WPForms parser class for Monday CRM.
 *
 * Converts WPForms submission into clean array.
 */
class CF7MONDAY_WPFormsParser {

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
	 * Parse WPForms submission.
	 *
	 * @param array $fields Fields.
	 * @param array $entry Entry.
	 * @param array $form_data Form data.
	 * @param int   $entry_id Entry ID.
	 *
	 * @return array
	 */
	public function parse_submission( $fields, $entry, $form_data, $entry_id ) {

		$parsed_data = array();

		$form_id = isset( $form_data['id'] )
			? absint( $form_data['id'] )
			: 0;

		$form_fields = isset( $form_data['fields'] ) && is_array( $form_data['fields'] )
			? $form_data['fields']
			: array();

		if ( ! empty( $fields ) && is_array( $fields ) ) {

			foreach ( $fields as $field_id => $field_data ) {

				if ( ! is_array( $field_data ) ) {
					continue;
				}

				$field_type = isset( $field_data['type'] )
					? $field_data['type']
					: '';

				$field_value = isset( $field_data['value'] )
					? $field_data['value']
					: '';

				// Skip empty values.
				if ( empty( $field_value ) && '0' !== $field_value ) {
					continue;
				}

				if ( 'name' === $field_type ) {

					$name_parts = array();

					if ( ! empty( $field_data['first'] ) ) {
						$name_parts[] = sanitize_text_field(
							$field_data['first']
						);
					}

					if ( ! empty( $field_data['middle'] ) ) {
						$name_parts[] = sanitize_text_field(
							$field_data['middle']
						);
					}

					if ( ! empty( $field_data['last'] ) ) {
						$name_parts[] = sanitize_text_field(
							$field_data['last']
						);
					}

					$field_value = implode(
						' ',
						$name_parts
					);
				}

				if ( is_array( $field_value ) ) {

					$field_value = array_map(
						'sanitize_textarea_field',
						$field_value
					);

					$field_value = implode(
						', ',
						$field_value
					);

				} else {

					$field_value = sanitize_textarea_field(
						$field_value
					);
				}

				$this->store_parsed_field_value(
					$parsed_data,
					$field_id,
					$field_value,
					$form_fields
				);
			}
		}

		/*
		|--------------------------------------------------------------------------
		| Metadata
		|--------------------------------------------------------------------------
		*/
		$parsed_data['_form_id'] = $form_id;

		$parsed_data['_form_name'] = isset(
			$form_data['settings']['form_title']
		)
			? sanitize_text_field(
				$form_data['settings']['form_title']
			)
			: __(
				'WPForms Entry',
				'centous-multi-form-connector-monday'
			);

		$parsed_data['_entry_id'] = absint( $entry_id );

		$parsed_data['_timestamp'] = current_time( 'mysql' );

		return $parsed_data;
	}

	/**
	 * Store a parsed field value under keys used in feed field mapping.
	 *
	 * @param array  $parsed_data Parsed data array (passed by reference).
	 * @param int    $field_id    WPForms field ID.
	 * @param string $field_value Sanitized field value.
	 * @param array  $form_fields Form field definitions.
	 *
	 * @return void
	 */
	private function store_parsed_field_value( &$parsed_data, $field_id, $field_value, $form_fields ) {

		$field_id_key = (string) $field_id;

		$parsed_data[ $field_id_key ] = $field_value;

		if ( ! isset( $form_fields[ $field_id ] ) || ! is_array( $form_fields[ $field_id ] ) ) {
			return;
		}

		$field_def = $form_fields[ $field_id ];

		if ( ! empty( $field_def['key'] ) ) {
			$parsed_data[ sanitize_text_field( $field_def['key'] ) ] = $field_value;
		}

		if ( ! empty( $field_def['label'] ) ) {
			$parsed_data[ sanitize_text_field( $field_def['label'] ) ] = $field_value;
		}
	}
}