<?php
/**
 * Formidable Forms parser functionality.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend/forms/formidable
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Formidable Forms parser class.
 */
class CF7MONDAY_FormidableParser {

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
	 * Field types that do not contain user-submitted entry data.
	 *
	 * @var array
	 */
	private $skip_field_types = array(
		'break',
		'divider',
		'end_divider',
		'html',
		'spacer',
		'heading',
		'captcha',
		'invisible',
		'credit_card',
		'form',
	);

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
	 * Parse a Formidable Forms submission.
	 *
	 * @param int $entry_id Formidable entry ID.
	 * @param int $form_id  Formidable form ID.
	 * @return array
	 */
	public function parse_submission( $entry_id, $form_id ) {
		$parsed_data = array();
		$entry_id    = absint( $entry_id );
		$form_id     = absint( $form_id );

		if ( ! $entry_id || ! $form_id || ! class_exists( 'FrmEntry' ) || ! class_exists( 'FrmField' ) ) {
			return $parsed_data;
		}

		if ( method_exists( 'FrmEntry', 'clear_cache' ) ) {
			FrmEntry::clear_cache();
		}

		$entry = FrmEntry::getOne( $entry_id, true );
		if ( ! $entry ) {
			return $parsed_data;
		}

		$metas = $this->get_entry_metas( $entry_id, $entry );
		if ( empty( $metas ) ) {
			return $parsed_data;
		}

		$fields = FrmField::getAll(
			array(
				'form_id' => $form_id,
			)
		);

		if ( empty( $fields ) ) {
			return $parsed_data;
		}

		foreach ( $fields as $field ) {
			if ( empty( $field->type ) || in_array( $field->type, $this->skip_field_types, true ) ) {
				continue;
			}

			$field_id = absint( $field->id );
			$value    = $this->get_entry_meta_value( $metas, $field_id, $field, $entry_id );

			if ( null === $value ) {
				continue;
			}

			if ( is_array( $value ) && 1 === count( $value ) ) {
				$value = reset( $value );
			}

			$value = maybe_unserialize( $value );

			if ( 'file' === $field->type ) {
				$value = $this->format_file_field_value( $value );
			} elseif ( is_array( $value ) ) {
				$value = $this->flatten_field_value( $value );
			}

			if ( '' === (string) $value ) {
				continue;
			}

			$field_name = $this->get_field_name( $field );

			if ( is_email( $value ) ) {
				$parsed_data[ $field_name ] = sanitize_email( (string) $value );
			} elseif ( preg_match( '/tel|phone/i', $field_name ) || 'phone' === $field->type ) {
				$parsed_data[ $field_name ] = sanitize_text_field( (string) $value );
			} else {
				$parsed_data[ $field_name ] = sanitize_textarea_field( (string) $value );
			}
		}

		$parsed_data['_meta'] = array(
			'form_id'             => $form_id,
			'form_name'           => $this->get_form_title( $form_id, $entry ),
			'timestamp'           => current_time( 'mysql' ),
			'formidable_entry_id' => $entry_id,
		);

		return $parsed_data;
	}

	/**
	 * Collect entry meta from Formidable entry object, database, or POST fallback.
	 *
	 * @param int         $entry_id Formidable entry ID.
	 * @param object|null $entry    Optional Formidable entry object.
	 * @return array
	 */
	private function get_entry_metas( $entry_id, $entry = null ) {
		if ( $entry && ! empty( $entry->metas ) && is_array( $entry->metas ) && $this->metas_have_values( $entry->metas ) ) {
			return $entry->metas;
		}

		if ( class_exists( 'FrmEntryMeta' ) && method_exists( 'FrmEntryMeta', 'get_entry_meta_info' ) ) {
			$raw_metas = FrmEntryMeta::get_entry_meta_info( $entry_id );

			if ( ! empty( $raw_metas ) && is_array( $raw_metas ) ) {
				$metas = array();

				foreach ( $raw_metas as $meta ) {
					if ( ! is_object( $meta ) || ! isset( $meta->field_id ) ) {
						continue;
					}

					$metas[ $meta->field_id ] = $meta->meta_value;

					if ( class_exists( 'FrmField' ) && method_exists( 'FrmField', 'get_key_by_id' ) ) {
						$field_key = FrmField::get_key_by_id( $meta->field_id );
						if ( $field_key ) {
							$metas[ $field_key ] = $meta->meta_value;
						}
					}
				}

				if ( $this->metas_have_values( $metas ) ) {
					return $metas;
				}
			}
		}

		if (
			isset( $_POST['frm_submit_entry'] ) &&
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['frm_submit_entry'] ) ), 'frm_submit_entry' ) &&
			! empty( $_POST['item_meta'] ) &&
			is_array( $_POST['item_meta'] )
		) {
			$item_meta = wp_unslash( $_POST['item_meta'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return $this->sanitize_item_meta( $item_meta );
		}

		return array();
	}

	/**
	 * Sanitize Formidable item_meta values from POST fallback.
	 *
	 * @param array $item_meta Raw item meta values.
	 * @return array
	 */
	private function sanitize_item_meta( $item_meta ) {
		if ( ! is_array( $item_meta ) ) {
			return array();
		}

		$sanitized = array();

		foreach ( $item_meta as $key => $value ) {
			$meta_key = is_numeric( $key ) ? absint( $key ) : sanitize_key( (string) $key );

			if ( is_array( $value ) ) {
				$sanitized[ $meta_key ] = $this->sanitize_item_meta( $value );
				continue;
			}

			$sanitized[ $meta_key ] = sanitize_textarea_field( (string) $value );
		}

		return $sanitized;
	}

	/**
	 * Determine whether a meta array contains any submitted values.
	 *
	 * @param array $metas Entry meta values.
	 * @return bool
	 */
	private function metas_have_values( $metas ) {
		foreach ( $metas as $value ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					if ( null !== $item && '' !== (string) $item ) {
						return true;
					}
				}
				continue;
			}

			if ( null !== $value && '' !== (string) $value ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Read a field value from Formidable entry meta keys.
	 *
	 * @param array       $metas    Entry meta values.
	 * @param int         $field_id Formidable field ID.
	 * @param object|null $field    Optional Formidable field object.
	 * @param int         $entry_id Optional Formidable entry ID for DB fallback.
	 * @return mixed|null Field value or null when not present.
	 */
	private function get_entry_meta_value( $metas, $field_id, $field = null, $entry_id = 0 ) {
		$field_id = absint( $field_id );

		if ( ! is_array( $metas ) || ! $field_id ) {
			return null;
		}

		if ( is_object( $field ) && ! empty( $field->field_key ) ) {
			if ( array_key_exists( $field->field_key, $metas ) ) {
				return $metas[ $field->field_key ];
			}

			$field_key = sanitize_key( $field->field_key );
			if ( array_key_exists( $field_key, $metas ) ) {
				return $metas[ $field_key ];
			}
		}

		if ( array_key_exists( $field_id, $metas ) ) {
			return $metas[ $field_id ];
		}

		$string_key = (string) $field_id;

		if ( array_key_exists( $string_key, $metas ) ) {
			return $metas[ $string_key ];
		}

		$entry_id = absint( $entry_id );
		if ( $entry_id && class_exists( 'FrmEntryMeta' ) && method_exists( 'FrmEntryMeta', 'get_entry_meta_by_field' ) ) {
			$db_value = FrmEntryMeta::get_entry_meta_by_field( $entry_id, $field_id );
			if ( null !== $db_value && '' !== (string) $db_value ) {
				return $db_value;
			}

			if ( is_object( $field ) && ! empty( $field->field_key ) ) {
				$db_value = FrmEntryMeta::get_entry_meta_by_field( $entry_id, $field->field_key );
				if ( null !== $db_value && '' !== (string) $db_value ) {
					return $db_value;
				}
			}
		}

		return null;
	}

	/**
	 * Get the Formidable form title.
	 *
	 * @param int    $form_id Formidable form ID.
	 * @param object $entry   Formidable entry object.
	 * @return string
	 */
	private function get_form_title( $form_id, $entry ) {
		if ( ! empty( $entry->form_name ) ) {
			return sanitize_text_field( $entry->form_name );
		}

		if ( class_exists( 'FrmForm' ) ) {
			$form = FrmForm::getOne( $form_id );
			if ( $form && ! empty( $form->name ) ) {
				return sanitize_text_field( $form->name );
			}
		}

		return 'Form #' . absint( $form_id );
	}

	/**
	 * Resolve a stable field name for mapping.
	 *
	 * @param object $field Formidable field object.
	 * @return string
	 */
	private function get_field_name( $field ) {
		if ( ! empty( $field->field_key ) ) {
			return sanitize_key( $field->field_key );
		}

		if ( ! empty( $field->name ) ) {
			return sanitize_key( $field->name );
		}

		return 'field-' . absint( $field->id );
	}

	/**
	 * Convert Formidable file field values to attachment URLs.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function format_file_field_value( $value ) {
		$value = maybe_unserialize( $value );

		if ( ! is_array( $value ) ) {
			$value = array( $value );
		}

		$urls = array();

		foreach ( $value as $attachment_id ) {
			$attachment_id = absint( $attachment_id );
			if ( ! $attachment_id ) {
				continue;
			}

			$file_url = wp_get_attachment_url( $attachment_id );
			if ( $file_url ) {
				$urls[] = $file_url;
			}
		}

		return implode( ', ', $urls );
	}

	/**
	 * Flatten nested field values into a readable string.
	 *
	 * @param array $value Field value.
	 * @return string
	 */
	private function flatten_field_value( $value ) {
		$flattened = array();

		foreach ( $value as $item ) {
			if ( is_array( $item ) ) {
				$flattened[] = implode( ' ', array_filter( array_map( 'strval', $item ) ) );
			} else {
				$flattened[] = (string) $item;
			}
		}

		return implode( ', ', array_filter( $flattened ) );
	}
}
