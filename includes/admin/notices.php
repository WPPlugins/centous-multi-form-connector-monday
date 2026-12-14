<?php
/**
 * Admin notices functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * Admin notices class
 */
class CF7MONDAY_Notices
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
     * List of messages which are used in the JS.
     *
     * @since 1.0
     *
     * @return void
     */
    public static function cf7monday_messages_localize_script()
    {
        return [
            'no_action_selected'    => esc_html__( 'Please select an action to perform.', 'centous-multi-form-connector-monday' ),
            'no_entries_selected'   => esc_html__( 'Please select entries to perform bulk action.', 'centous-multi-form-connector-monday' ),
            'failed_verify'         => esc_html__( 'Failed to verify Monday CRM credentials. Please try again.', 'centous-multi-form-connector-monday' ),
            'failed_connection'     => esc_html__( 'Test connection failed.', 'centous-multi-form-connector-monday' ),
            'failed_disconnection'  => esc_html__( 'Failed to disconnect Monday CRM Account.', 'centous-multi-form-connector-monday' ),
            'failed_feed_saved'     => esc_html__( 'Feed failed to save.', 'centous-multi-form-connector-monday' ),
            'feed_saved'            => esc_html__( 'Feed saved successfully.', 'centous-multi-form-connector-monday' ),
            'failed_load_crm_fields' => esc_html__( 'Unable to load fields.', 'centous-multi-form-connector-monday' ),
            'empty_crm_fields'      => esc_html__( 'No fields found for this module. Your session may have expired or your token may be invalid. Please reauthenticate and try again.', 'centous-multi-form-connector-monday' ),
            'failed_ajax_request'   => esc_html__( 'AJAX request failed.', 'centous-multi-form-connector-monday' ),
            'cf7_field_dropdown'    => esc_html__( '— Select CF7 Field —', 'centous-multi-form-connector-monday' ),
            'failed_authorization'  => esc_html__( 'An error occurred while validating the app authorization please check client ID, client secret and redirection URL.', 'centous-multi-form-connector-monday' ),

            'failed_log_data'       => esc_html__( 'Failed to fetch logs.', 'centous-multi-form-connector-monday' ),
            'log_deleted'           => esc_html__( 'Log deleted successfully.', 'centous-multi-form-connector-monday' ),
            'error_delete_log'      => esc_html__( 'Error in deleting log.', 'centous-multi-form-connector-monday' ),
            'error_bulk_action_log' => esc_html__( 'Error in performing bulk action on logs.', 'centous-multi-form-connector-monday' ),

            'failed_feed_data'       => esc_html__( 'Failed to fetch feeds.', 'centous-multi-form-connector-monday' ),
            'feed_deleted'           => esc_html__( 'Feed deleted successfully.', 'centous-multi-form-connector-monday' ),
            'error_delete_feed'      => esc_html__( 'Error in deleting feed.', 'centous-multi-form-connector-monday' ),
            'error_bulk_action_feed' => esc_html__( 'Error in performing bulk action on feeds.', 'centous-multi-form-connector-monday' ),

            'win_blocked_popup'     => esc_html__( 'Popup blocked. Please allow popups to continue.', 'centous-multi-form-connector-monday' ),
            'emojis_not_allowed'    => esc_html__( 'Emojis are not allowed.', 'centous-multi-form-connector-monday' ),
            'name_validation'       => esc_html__( 'Only letters, numbers, space, -, _ and # allowed.', 'centous-multi-form-connector-monday' ),
            'only_alphabet_allowed' => esc_html__( 'Only alphabet characters allowed.', 'centous-multi-form-connector-monday' ),
            'field_is_required'     => esc_html__( 'This field is required.', 'centous-multi-form-connector-monday' ),

            'required_url'          => esc_html__( 'Redirect URL is required.', 'centous-multi-form-connector-monday' ),
            'valid_url'             => esc_html__( 'Please enter a valid URL (https://)', 'centous-multi-form-connector-monday' ),

            'account_name_required' => esc_html__( 'Account name is required.', 'centous-multi-form-connector-monday' ),
            'feed_name_required'    => esc_html__( 'Feed name is required.', 'centous-multi-form-connector-monday' ),
            'module_required'       => esc_html__( 'Module is required.', 'centous-multi-form-connector-monday' ),
            'mondaynote_required'     => esc_html__( 'Note can not be empty.', 'centous-multi-form-connector-monday' ),
            'record_id_invalid'     => esc_html__( 'Monday CRM record not found.', 'centous-multi-form-connector-monday' ), 
            'invalid_note_error'    => esc_html__( 'Invalid Monday CRM note content.', 'centous-multi-form-connector-monday' ), 
            'confirm_delete_note'   => esc_html__( 'Are you sure you want to delete this note?', 'centous-multi-form-connector-monday' ), 

            'client_secret_required' => esc_html__( 'Client Secret is required.', 'centous-multi-form-connector-monday' ),
            'client_secret_validation' => esc_html__( 'Only letters, numbers and dash (-) are allowed.', 'centous-multi-form-connector-monday' ),

            'client_id_required' => esc_html__( 'Client ID is required.', 'centous-multi-form-connector-monday' ),
            'client_id_validation' => esc_html__( 'Only letters, numbers and dash (-) are allowed.', 'centous-multi-form-connector-monday' ),
        ];
    }
}
