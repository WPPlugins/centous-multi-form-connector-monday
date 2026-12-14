<?php
/**
 * Add Feed page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Feed page class
 */
class CF7MONDAY_AddFeed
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
     * Render field mapping page
     *
     * @since    1.0.0
     */
    public function render_page()
    {
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';
        $client  = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
        $modules = $client->get_modules();
        $selected_module = get_option('CF7MONDAY_selected_module', 'contacts');
        $service = get_option('cf7monday_service', 'monday-crm');
        $modules = $client->get_modules($service);

        // Get all forms for supported integrations.
        $cf7_forms = cf7monday_get_cf7_forms();
        $wpforms_forms = cf7monday_get_wpforms_forms();
        $elementor_forms = cf7monday_get_elementor_forms();
        $formidable_forms = cf7monday_get_formidable_forms();
        ?>
        <div class="feed-bar-wrap">
            <h2 class="wp-heading-inline"><?php esc_html_e('Add New Feed', 'centous-multi-form-connector-monday'); ?></h2>
            <a href="<?php echo esc_url(admin_url('admin.php?page=cf7monday-feeds')); ?>" class="support-link btn btn-primary"><?php esc_html_e('Back to Feeds', 'centous-multi-form-connector-monday'); ?></a>
        </div>
        <div id="monday-message"></div>
        <div class="add-new-feeds">
            <div class="card-wrap">
                <form method="post" action="">
                    <input type="hidden" id="monday_service" name="monday_service" value="<?php echo esc_attr($service); ?>">
                    <input type="hidden" id="cf7monday_user_id" name="cf7monday_user_id" value="<?php echo esc_attr(get_current_user_id()); ?>">
                    <div class="form-row form-new-feed-row">
                        <label for="monday-feed-name"><?php esc_html_e('Feed Name', 'centous-multi-form-connector-monday'); ?></label>
                        <div class="field-wrap">
                            <input type="text" id="monday-feed-name" name="monday-feed-name" class="regular-text" value="" autocomplete="off">
                            <small class="monday-validation-msg"></small>
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="form_type" class="required"><?php esc_html_e('Form Type', 'centous-multi-form-connector-monday'); ?></label>
                        <select name="form_type" id="form_type">
                            <option value="cf7"><?php esc_html_e('Contact Form 7', 'centous-multi-form-connector-monday'); ?></option>
                            <?php if ( ! empty( $wpforms_forms ) ) : ?>
                                <option value="wpforms"><?php esc_html_e('WPForms', 'centous-multi-form-connector-monday'); ?></option>
                            <?php endif; ?>
                            <?php if ( ! empty( $elementor_forms ) ) : ?>
                                <option value="elementor"><?php esc_html_e('Elementor Forms', 'centous-multi-form-connector-monday'); ?></option>
                            <?php endif; ?>
                            <?php if ( ! empty( $formidable_forms ) ) : ?>
                                <option value="formidable"><?php esc_html_e('Formidable Forms', 'centous-multi-form-connector-monday'); ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="form_id"><?php esc_html_e('Contact Forms', 'centous-multi-form-connector-monday'); ?></label>
                        <select name="cf7_form_select" id="cf7_form_select">
                            <optgroup label="<?php echo esc_attr__('Contact Form 7', 'centous-multi-form-connector-monday'); ?>">
                                <?php foreach ($cf7_forms as $form_id => $form_title): ?>
                                    <option value="<?php echo esc_attr($form_id); ?>"  data-form-type="cf7">
                                        <?php echo esc_html($form_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php if ( ! empty( $wpforms_forms ) ) : ?>
                                <optgroup label="<?php echo esc_attr__('WPForms', 'centous-multi-form-connector-monday'); ?>">
                                    <?php foreach ($wpforms_forms as $form_id => $form_title): ?>
                                        <option value="<?php echo esc_attr($form_id); ?>" data-form-type="wpforms">
                                            <?php echo esc_html($form_title); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if ( ! empty( $elementor_forms ) ) : ?>
                                <optgroup label="<?php echo esc_attr__('Elementor Forms', 'centous-multi-form-connector-monday'); ?>">
                                    <?php foreach ( $elementor_forms as $form_id => $form_title ) : ?>
                                        <option value="<?php echo esc_attr( $form_id ); ?>" data-form-type="elementor">
                                            <?php echo esc_html( $form_title ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if ( ! empty( $formidable_forms ) ) : ?>
                                <optgroup label="<?php echo esc_attr__('Formidable Forms', 'centous-multi-form-connector-monday'); ?>">
                                    <?php foreach ( $formidable_forms as $form_id => $form_title ) : ?>
                                        <option value="<?php echo esc_attr( $form_id ); ?>" data-form-type="formidable">
                                            <?php echo esc_html( $form_title ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="divider"></div>

                    <div class="monday-settings-wrap">
                        <!-- Monday CRM Module -->
                        <div class="settings-block">
                            <h3 class="settings-title"><?php esc_html_e('Monday CRM Module', 'centous-multi-form-connector-monday'); ?></h3>
                            <p class="settings-desc">
                                <?php esc_html_e('Select the Monday CRM Module you want to sync contact form submissions to.', 'centous-multi-form-connector-monday'); ?>
                            </p>
                            <div class="form-row form-new-feed-row">
                                <select class="form-select" id="monday_module" name="monday_module">
                                    <?php
                                    if ( empty( cf7monday_get_option( 'access_token' ) ) ) {
                                        echo '<option value="">' . esc_html__( 'Select Monday Module', 'centous-multi-form-connector-monday' ) . '</option>';
                                    }
                                    ?>
                                    <?php foreach ( $modules as $api_name => $label ) : ?>
                                        <option value="<?php echo esc_attr( $api_name ); ?>"
                                            <?php selected( $selected_module, $api_name ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <!-- Map Fields -->
                        <div class="settings-block">
                            <h3 class="settings-title"><?php esc_html_e('Map Fields', 'centous-multi-form-connector-monday'); ?></h3>
                            <p class="settings-desc">
                                <?php esc_html_e('Map the Monday CRM fields with the contact form fields.', 'centous-multi-form-connector-monday'); ?>
                            </p>
                            <div class="map-table-wrapper">
                                <div class="map-table">
                                    <div class="map-table-head">
                                        <div class="map-col"><?php esc_html_e('Monday CRM Field', 'centous-multi-form-connector-monday'); ?></div>
                                        <div class="map-col"><?php esc_html_e('CONTACT FORM FIELD', 'centous-multi-form-connector-monday'); ?></div>
                                    </div>
                                    <!-- Added fields via Ajax -->
                                    <div id="monday-fields-body"></div>
                                    <!-- End Added fields via Ajax -->
                                    <div class="map-table-row">
                                        <div class="map-col">
                                            <h3 class="settings-title"><?php esc_html_e('Status', 'centous-multi-form-connector-monday'); ?></h3>
                                        </div>
                                        <div class="map-col">
                                            <label class="toggle-switch">
                                                <input id="feed-status" type="checkbox" name="feed-status" checked>
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="footer">
                        <a href="javascript:void(0);" id="save-new-feed" class="btn btn-primary"><?php esc_html_e('Add New Feed', 'centous-multi-form-connector-monday'); ?></a>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }
}
