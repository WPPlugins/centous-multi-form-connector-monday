<?php
/**
 * Form Fields AJAX handler
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Form Fields AJAX class
 */
class CF7MONDAY_FormFields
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
    }

    /**
     * Handle form fields AJAX request
     *
     * @since    1.0.0
     */
    public function handle_ajax()
    {
        check_ajax_referer('cf7monday_form_fields_nonce', 'nonce');

        // Check user capability
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                array(
                    'message' => esc_html__( 'You do not have permission.', 'centous-multi-form-connector-monday' )
                )
            );
        }

        $fields    = array();
        $form_id   = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0;
        $form_type = isset( $_POST['form_type'] ) ? sanitize_key( wp_unslash( $_POST['form_type'] ) ) : 'cf7';

        if ( empty( $form_id ) ) {
            wp_send_json_success( $fields );
        }

        // Parse WPForms fields when requested.
        if ( 'wpforms' === $form_type ) {
            $wpform_post = get_post( $form_id );

            if ( ! $wpform_post || 'wpforms' !== $wpform_post->post_type || empty( $wpform_post->post_content ) ) {
                wp_send_json_success( $fields );
            }

            $form_data = json_decode( $wpform_post->post_content, true );
            if ( empty( $form_data['fields'] ) || ! is_array( $form_data['fields'] ) ) {
                wp_send_json_success( $fields );
            }

            foreach ( $form_data['fields'] as $field_id => $field ) {
                if ( empty( $field['type'] ) || in_array( $field['type'], array( 'html', 'divider', 'pagebreak' ), true ) ) {
                    continue;
                }

                $label = ! empty( $field['label'] ) ? $field['label'] : sprintf(
                    /* translators: %d: field id */
                    __( 'Field %d', 'centous-multi-form-connector-monday' ),
                    (int) $field_id
                );

                $fields[] = array(
                    'name'  => (string) $field_id,
                    'type'  => sanitize_key( $field['type'] ),
                    'label' => sanitize_text_field( $label ),
                );
            }

            wp_send_json_success( $fields );
        }

        // Parse Elementor form fields when requested.
        if ( 'elementor' === $form_type ) {
            $elementor_forms = cf7monday_get_elementor_forms_data();

            if ( empty( $elementor_forms[ $form_id ] ) || empty( $elementor_forms[ $form_id ]['form_fields'] ) ) {
                wp_send_json_success( $fields );
            }

            foreach ( $elementor_forms[ $form_id ]['form_fields'] as $field ) {
                if ( ! is_array( $field ) || empty( $field['name'] ) ) {
                    continue;
                }

                $fields[] = array(
                    'name'  => sanitize_key( $field['name'] ),
                    'type'  => ! empty( $field['type'] ) ? sanitize_key( $field['type'] ) : 'text',
                    'label' => ! empty( $field['label'] ) ? sanitize_text_field( $field['label'] ) : sanitize_text_field( $field['name'] ),
                );
            }

            wp_send_json_success( $fields );
        }

        // Parse Formidable form fields when requested.
        if ( 'formidable' === $form_type ) {
            if ( ! cf7monday_is_formidable_active() ) {
                wp_send_json_success( $fields );
            }

            $fields = cf7monday_get_formidable_field_list( $form_id );
            wp_send_json_success( $fields );
        }

        // Default parser: Contact Form 7.
        if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
            wp_send_json_success( $fields );
        }

        $form = WPCF7_ContactForm::get_instance( $form_id );
        if ( ! $form ) {
            wp_send_json_success( $fields );
        }

        $form_fields = $form->scan_form_tags();
        foreach ( $form_fields as $field ) {
            if ( empty( $field->name ) ) {
                continue;
            }

            $fields[] = array(
                'name'  => $field->name,
                'type'  => $field->basetype,
                'label' => ucfirst( str_replace( array('-', '_'), ' ', $field->name ) ),
            );
        }

        wp_send_json_success( $fields );
    }
}
