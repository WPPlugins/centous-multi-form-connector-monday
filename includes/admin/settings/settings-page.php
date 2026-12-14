<?php
/**
 * Settings page functionality.
 *
 * Handles rendering and saving of the plugin global settings page.
 *
 * @package CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 * @since 1.0.0
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Global Settings Page handler.
 *
 * Responsible for rendering the settings UI
 * and processing settings form submissions.
 *
 * @since 1.0.0
 */
class CF7MONDAY_SettingsPage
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
        $this->version = $version;
    }

    /**
     * Process and save global settings.
     *
     * Handles nonce verification, capability checks,
     * sanitization, and persistence of global settings.
     *
     * @since 1.0.0
     * @access private
     * @return void
     */
    private function save_global_settings()
    {
        // Capability check.
        if (!current_user_can('manage_options')) {
            return;
        }

        // Run only on our settings page + form submit.
        if (
            !isset($_POST['save']) ||
            !isset($_POST['monday_global_settings_nonce'])
        ) {
            return;
        }

        // Nonce verification.
        $nonce = sanitize_text_field( wp_unslash( $_POST['monday_global_settings_nonce'] ) );
        if ( ! wp_verify_nonce( $nonce, 'save_monday_global_settings' ) ) {
            return;
        }

        /* ----------------------
         * Save Date Format
         * ---------------------- */
        if (isset($_POST['setting-date-format'])) {
            cf7monday_update_settings(
                'cf7monday_date_format',
                sanitize_text_field(wp_unslash($_POST['setting-date-format']))
            );
        }

        /* ----------------------
         * Save Logs Enable / Disable
         * ---------------------- */
        $logs_enabled = isset($_POST['setting-logs']) ? 'yes' : 'no';
        cf7monday_update_settings( 'cf7monday_enable_logs', $logs_enabled );

        /* ----------------------
         * Save Log Retention
         * ---------------------- */
        if ( isset( $_POST['log-retention'] ) ) {
            cf7monday_update_settings(
                'cf7monday_log_retention',
                absint( wp_unslash( $_POST['log-retention'] ) )
            );
        }

        /* ----------------------
         * Save Plugin Delete Table Setting
         * ---------------------- */
        $logs_enabled_plugin_data = isset( $_POST['setting-plugin-data'] ) ? 'yes' : 'no';
        cf7monday_update_settings( 'cf7monday_enable_plugin_data', $logs_enabled_plugin_data );

        /* ----------------------
         * Success message
         * ---------------------- */
        add_settings_error(
            'cf7monday_settings',
            'settings_saved',
            esc_html__('Settings saved successfully.', 'centous-multi-form-connector-monday'),
            'updated'
        );
    }

    /**
     * Render the Global Settings admin page.
     *
     * Outputs the settings form and displays
     * saved admin notices.
     *
     * @since 1.0.0
     * @return void
     */
    public function render_page()
    {
        $this->save_global_settings();
        ?>
        <div class="feed-bar-wrap">
            <h2 class="wp-heading-inline"><?php esc_html_e('Monday CRM Settings', 'centous-multi-form-connector-monday' ); ?></h2>
        </div>
        <div id="monday-message">
            <?php settings_errors('cf7monday_settings'); ?>
        </div>
        <div class="settings-card">
            <form id="monday-settings-form" method="post">
                <?php wp_nonce_field('save_monday_global_settings', 'monday_global_settings_nonce'); ?>
                    <?php
                    $today               = current_time('timestamp'); // WP-safe current date/time
                    $get_date_format     = cf7monday_global_settings('cf7monday_date_format', 'd M Y');
                    $cf7monday_enable_logs = cf7monday_global_settings('cf7monday_enable_logs', 'yes' );

                    // Data Format globally change.
                    $date_formats = [
                        'Y-m-d',
                        'd-m-Y',
                        'm/d/Y',
                        'F j, Y',
                        'd M Y',
                        'M d, Y',
                    ];
                    ?>
                    <div class="settings-row">
                        <div class="settings-label">
                            <label><?php esc_html_e('Enable / Disable Logging', 'centous-multi-form-connector-monday'); ?></label>
                        </div>

                        <div class="settings-control">
                            <label class="toggle-switch">
                                <input type="checkbox" id="setting-logs" name="setting-logs" <?php checked($cf7monday_enable_logs, 'yes'); ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="settings-row">
                        <div class="settings-label">
                            <label><?php esc_html_e('Date Format', 'centous-multi-form-connector-monday'); ?></label>
                        </div>
                        <div class="settings-control">
                            <div class="form-row">
                                <select id="setting-date-format" name="setting-date-format">
                                    <?php foreach ($date_formats as $format): ?>
                                        <option value="<?php echo esc_attr($format); ?>" <?php selected($get_date_format, $format); // phpcs:ignore ?>>
                                            <?php $label = gmdate($format, $today) . ' (' . $format . ')';
                                            echo esc_html($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <?php
                    $saved_retention = cf7monday_global_settings('cf7monday_log_retention', '30');
                    $log_retention = [
                        '30'  => __('30 days', 'centous-multi-form-connector-monday'),
                        '50'  => __('50 days', 'centous-multi-form-connector-monday'),
                        '100' => __('100 days', 'centous-multi-form-connector-monday'),
                        '500' => __('500 days', 'centous-multi-form-connector-monday'),
                    ];
                    ?>
                    <div class="settings-row">
                        <div class="settings-label">
                            <label><?php esc_html_e('Log Retention', 'centous-multi-form-connector-monday'); ?></label>
                            <div class="help-text"><?php esc_html_e('Logs older than the selected number of days will be automatically moved to Trash.', 'centous-multi-form-connector-monday'); ?></div>
                        </div>
                        <div class="settings-control">
                            <div class="form-row">
                                <select id="log-retention" name="log-retention">
                                <?php foreach ($log_retention as $k => $v): ?>
                                    <option value="<?php echo esc_attr($k); ?>" <?php selected($saved_retention, $k); ?>>
                                        <?php echo esc_html($v); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        </div>
                    </div>

                    <?php $cf7monday_enable_plugin_data = cf7monday_global_settings('cf7monday_enable_plugin_data'); ?>
                    <div class="settings-row">
                        <div class="settings-label">
                            <label><?php esc_html_e('Plugin Data On deleting this plugin remove all of its data', 'centous-multi-form-connector-monday'); ?></label>
                        </div>

                        <div class="settings-control">
                            <label class="toggle-switch">
                                <input type="checkbox" id="setting-plugin-data" name="setting-plugin-data" <?php checked($cf7monday_enable_plugin_data, 'yes'); ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                <p>
                    <button name="save" type="submit" value="save" class="btn btn-primary"
                        title="<?php esc_attr_e('Save Changes', 'centous-multi-form-connector-monday'); ?>"><?php esc_html_e('Save Changes', 'centous-multi-form-connector-monday'); ?></button>
                </p>
            </form>
        </div>
        <?php
    }
}
