<?php
/**
 * Save feeds AJAX handler.
 *
 * Handles AJAX requests for saving feed mappings
 * and retrieving CRM fields.
 *
 * @package CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 * @since 1.0
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * Save feeds AJAX class
 */
class CF7MONDAY_SaveFeeds
{

    /**
     * The ID of this plugin.
     *
     * @since    1.0
     * @access   private
     * @var      string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0
     * @access   private
     * @var      string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0
     * @param    string    $plugin_name       The name of this plugin.
     * @param    string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;
    }

    /**
     * Handle AJAX request to save feed mapping.
     *
     * @since 1.0
     */
    public function handle_ajax() {

        global $wpdb;

        check_ajax_referer( 'cf7monday_save_feeds_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [
                'message' => __( 'Permission denied', 'centous-multi-form-connector-monday' ),
            ] );
        }

        $table = $wpdb->prefix . 'cf7monday_feeds';

        // --------------------
        // Basic fields
        // --------------------
        $feed_id             = isset( $_POST['feed_id'] ) ? absint( $_POST['feed_id'] ) : 0;
        $form_id             = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
        $form_type           = isset( $_POST['form_type'] ) ? sanitize_key( wp_unslash( $_POST['form_type'] ) ) : 'cf7';
        $feed_name           = isset( $_POST['feed_name'] ) ? sanitize_text_field( wp_unslash( $_POST['feed_name'] ) ) : '';
        $monday_module      = isset( $_POST['monday_module'] ) ? sanitize_text_field( wp_unslash( $_POST['monday_module'] ) ) : '';        
        $cf7monday_user_id  = isset( $_POST['cf7monday_user_id'] ) ? absint( $_POST['cf7monday_user_id'] ) : 0;
        $status              = ! empty( $_POST['status'] ) ? 1 : 0;

        if ( ! in_array( $form_type, array( 'cf7', 'wpforms', 'elementor', 'formidable' ), true ) ) {
            $form_type = 'cf7';
        }

        // --------------------
        // Validate
        // --------------------
        if ( ! $form_id || empty( $feed_name ) ) {
            wp_send_json_error( [
                'message' => __( 'Required fields missing.', 'centous-multi-form-connector-monday' ),
            ] );
        }

        // --------------------
        // Fields map
        // --------------------
        $raw_fields_map = [];
        if ( isset( $_POST['fields_map'] ) && is_array( $_POST['fields_map'] ) ) {
            $raw_fields_map = wp_unslash( $_POST['fields_map'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        }

        $fields_map = [];

        foreach ( $raw_fields_map as $crm_field => $map ) {

            if ( empty( $map['cf7_field'] ) ) {
                continue;
            }

            $fields_map[ sanitize_text_field( $crm_field ) ] = [
                'cf7_field' => sanitize_text_field( wp_unslash( $map['cf7_field'] ) ),
                'label'     => isset( $map['label'] ) ? sanitize_text_field( wp_unslash( $map['label'] ) ) : '',
                'required'  => ! empty( $map['required'] ),
            ];
        }

        $fields_map = wp_json_encode( $fields_map );

        // --------------------
        // Get existing feed (ONLY for UPDATE)
        // --------------------
        $old_feed = null;
        if ( $feed_id > 0 ) {
            $old_feed = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->prepare(
                    "SELECT feed_name
                    FROM {$wpdb->prefix}cf7monday_feeds
                    WHERE id = %d
                    LIMIT 1",
                    $feed_id
                ),
                ARRAY_A
            );
        }

        // --------------------
        // Unique Feed Name Check
        // --------------------
        $check_unique_feed_name = true;

        if ( $feed_id > 0 && $old_feed ) {
            if (
                $old_feed['feed_name'] === $feed_name
            ) {
                $check_unique_feed_name = false;
            }
        }
        if ( ! $form_id || empty( $feed_name ) ) {
            wp_send_json_error( [
                'message' => __( 'Required fields missing.', 'centous-multi-form-connector-monday' ),
            ] );
        }
        // --------------------
        // Unique Feed Name Check (ONLY FOR INSERT)
        // --------------------
        if ( $feed_id === 0 ) {
            $existing_feed_name = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->prepare(
                    "SELECT id
                    FROM {$wpdb->prefix}cf7monday_feeds
                    WHERE feed_name = %s
                    LIMIT 1",
                    $feed_name
                )
            );
            if ( $existing_feed_name ) {
                wp_send_json_error( [
                    'message' => __( 'Feed name already exists for this Monday CRM. Please choose a unique feed name.', 'centous-multi-form-connector-monday' ),
                ] );
            }
        }
        // --------------------
        // Unique Form + Module + Service Check
        // --------------------
        $existing_form_module = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->prepare(
                "SELECT id
                FROM {$wpdb->prefix}cf7monday_feeds
                WHERE form_id = %d
                AND monday_module = %s
                AND id != %d
                LIMIT 1",
                $form_id,
                $monday_module,
                $feed_id
            )
        );
        if ( $existing_form_module ) {
            wp_send_json_error( [
                'message' => __( 'This contact form is already connected with this Monday CRM module. Please select another form or module.', 'centous-multi-form-connector-monday' ),
            ] );
        }

        // --------------------
        // Data array
        // --------------------
        $data = [
            'form_id'          => $form_id,
            'form_type'        => $form_type,
            'user_id'          => $cf7monday_user_id,
            'feed_name'        => $feed_name,
            'monday_module'   => $monday_module,
            'fields_map'       => $fields_map,
            'status'           => $status,
        ];

        $format = [ '%d', '%s', '%d', '%s', '%s', '%s', '%d' ];

        // --------------------
        // Insert or Update
        // --------------------
        if ( $feed_id > 0 ) {

            $updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $table,
                $data,
                [ 'id' => $feed_id ],
                $format,
                [ '%d' ]
            );

            if ( false === $updated ) {
                wp_send_json_error( [
                    'message' => __( 'Database update failed.', 'centous-multi-form-connector-monday' ),
                ] );
            }

            wp_send_json_success( [
                'feed_id' => $feed_id,
                'mode'    => 'updated',
            ] );

        } else {

            $inserted = $wpdb->insert( $table, $data, $format ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

            if ( false === $inserted ) {
                wp_send_json_error( [
                    'message' => __( 'Database insert failed.', 'centous-multi-form-connector-monday' ),
                ] );
            }

            wp_send_json_success( [
                'feed_id' => $wpdb->insert_id,
                'mode'    => 'created',
            ] );
        }
    }

    /**
     * Retrieve CRM fields via AJAX.
     *
     * Fetches available fields for the selected
     * Monday CRM Module.
     *
     * @since 1.0
     * @return void
     */
    public function cf7monday_ajax_get_fields() {

        check_ajax_referer( 'cf7monday_save_feeds_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => __( 'Permission denied', 'centous-multi-form-connector-monday' )
            ) );
        }

        $object_type  = isset( $_POST['module'] ) ? sanitize_text_field( wp_unslash( $_POST['module'] ) ) : 'contacts';

        if ( empty( $object_type ) ) {
            wp_send_json_error( array(
                'message' => __( 'Module is required', 'centous-multi-form-connector-monday' )
            ) );
        }

        require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';
        $client = new CF7MONDAY_MondayClient( 'cf7monday', $this->version );

        $fields = $client->get_fields( $object_type );

        if ( empty( $fields ) ) {
            $board_id     = get_option( 'cf7monday_' . $object_type . '_board_id' );
            $access_token = cf7monday_decrypt( get_option( 'cf7monday_access_token' ) );

            if ( empty( $access_token ) ) {
                wp_send_json_error(
                    array(
                        'message' => __( 'No fields found for this module. Your session may have expired or your token may be invalid. Please reauthenticate and try again.', 'centous-multi-form-connector-monday' ),
                    )
                );
            }

            if ( empty( $board_id ) ) {
                wp_send_json_error(
                    array(
                        'message' => __( 'No monday.com board was found for this module. Make sure your account has a Contacts, Leads, or Deals board, then reconnect and try again.', 'centous-multi-form-connector-monday' ),
                    )
                );
            }

            wp_send_json_error(
                array(
                    'message' => __( 'No fields found for this module. Your session may have expired or your token may be invalid. Please reauthenticate and try again.', 'centous-multi-form-connector-monday' ),
                )
            );
        }

        wp_send_json_success( $fields );
    }
}
