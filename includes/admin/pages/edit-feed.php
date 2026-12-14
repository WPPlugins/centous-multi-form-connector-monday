<?php
/**
 * Edit Feed page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Edit Feed page class
 */
class CF7MONDAY_EditFeed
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
     * Get edit feed context for script localization.
     *
     * @since 1.1.3
     * @return array{fields_map:array,form_id:int,form_type:string}
     */
    public static function get_edit_feed_context()
    {
        $defaults = array(
            'fields_map' => array(),
            'form_id'    => 0,
            'form_type'  => 'cf7',
        );

        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return $defaults;
        }

        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

        if ( 'cf7monday-edit-feed' !== $page ) {
            return $defaults;
        }

        if (
            ! isset( $_GET['_wpnonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
                'cf7monday_edit_feed_nonce'
            )
        ) {
            return $defaults;
        }

        $feed_id = isset( $_GET['feed_id'] ) ? absint( $_GET['feed_id'] ) : 0;

        if ( ! $feed_id ) {
            return $defaults;
        }

        $feed = cf7monday_get_feed_by_id( $feed_id );

        if ( empty( $feed ) ) {
            return $defaults;
        }

        return array(
            'fields_map' => isset( $feed['fields_map'] ) && is_array( $feed['fields_map'] ) ? $feed['fields_map'] : array(),
            'form_id'    => isset( $feed['form_id'] ) ? absint( $feed['form_id'] ) : 0,
            'form_type'  => ! empty( $feed['form_type'] ) ? sanitize_text_field( $feed['form_type'] ) : 'cf7',
        );
    }

    /**
     * Get fields map for the feed being edited.
     *
     * @since    1.0.0
     * @return array
     */
    public static function get_fields_map()
    {
        $context = self::get_edit_feed_context();

        return $context['fields_map'];
    }
    /**
     * Render feed edit page
     *
     * @since    1.0.0
     */
    public function render_page()
    {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'centous-multi-form-connector-monday' ) );
        }

        if (
            ! isset( $_GET['_wpnonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
                'cf7monday_edit_feed_nonce'
            )
        ) {
            wp_die( esc_html__( 'Security check failed.', 'centous-multi-form-connector-monday' ) );
        }

        $feed_id = isset( $_GET['feed_id'] ) ? absint( $_GET['feed_id'] ) : 0;

        require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/monday-client.php';
        $client  = new CF7MONDAY_MondayClient( $this->plugin_name, $this->version );
        $modules = $client->get_modules();
        $selected_module = get_option('cf7monday_selected_module', 'contacts');
        $get_feed_detail = $feed_id ? cf7monday_get_feed_by_id( $feed_id ) : array();
        $cf7_forms       = cf7monday_get_cf7_forms();
        $wpforms_forms   = cf7monday_get_wpforms_forms();
        $elementor_forms = cf7monday_get_elementor_forms();
        $formidable_forms = cf7monday_get_formidable_forms();
        $selected_type   = ! empty( $get_feed_detail['form_type'] ) ? $get_feed_detail['form_type'] : 'cf7';
        $saved_form_id   = ! empty( $get_feed_detail['form_id'] ) ? absint( $get_feed_detail['form_id'] ) : 0;

        if (
            empty( $get_feed_detail['form_type'] )
            && $saved_form_id
            && cf7monday_is_formidable_active()
        ) {
            $frm_form = FrmForm::getOne( $saved_form_id );
            if ( $frm_form ) {
                $selected_type = 'formidable';
            }
        }
        ?>
        <div class="feed-bar-wrap">
            <h2 class="wp-heading-inline"><?php esc_html_e('Edit Feed', 'centous-multi-form-connector-monday'); ?></h2>
            <a href="<?php echo esc_url(admin_url('admin.php?page=cf7monday-feeds')); ?>" class="support-link btn btn-primary"><?php esc_html_e('Back to Feeds', 'centous-multi-form-connector-monday'); ?></a>
        </div>
        <div id="monday-message"></div>
        <div class="add-new-feeds edit-feed-cf7monday">
            <div class="card-wrap">
                <form method="post" action="">
                    <input type="hidden" id="cf7monday_user_id" name="cf7monday_user_id" value="<?php echo esc_attr(get_current_user_id()); ?>">
                     <input type="hidden" id="cf7monday_feed_id" name="cf7monday_feed_id" value="<?php echo esc_attr( $feed_id ); ?>">
                    <div class="form-row">
                        <label for="monday-feed-name" class="required"><?php esc_html_e('Feed Name', 'centous-multi-form-connector-monday'); ?></label>
                        <div class="field-wrap">
                            <input type="text" id="monday-feed-name" name="monday-feed-name" class="regular-text" value="<?php echo esc_attr($get_feed_detail['feed_name']); ?>" autocomplete="off">
                            <small class="monday-validation-msg"></small>
                        </div>
                    </div>
                    <div class="form-row">
                        <label for="form_id"><?php esc_html_e('Contact Forms', 'centous-multi-form-connector-monday'); ?></label>
                        <select name="cf7_form_select" id="cf7_form_select">
                            <?php if ( ! empty( $cf7_forms ) ) : ?>
                            <optgroup label="<?php echo esc_attr__('Contact Form 7', 'centous-multi-form-connector-monday'); ?>">
                                <?php foreach ( $cf7_forms as $form_id => $form_title ) : ?>
                                    <option value="<?php echo esc_attr($form_id); ?>" data-form-type="cf7" <?php if (isset($get_feed_detail['form_id'])){ selected($get_feed_detail['form_id'], $form_id); } ?>>
                                        <?php echo esc_html($form_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if ( ! empty( $wpforms_forms ) ) : ?>
                            <optgroup label="<?php echo esc_attr__('WPForms', 'centous-multi-form-connector-monday'); ?>">
                                <?php foreach ( $wpforms_forms as $form_id => $form_title ) : ?>
                                    <option value="<?php echo esc_attr($form_id); ?>" data-form-type="wpforms" <?php if (isset($get_feed_detail['form_id'])){ selected($get_feed_detail['form_id'], $form_id); } ?>>
                                        <?php echo esc_html($form_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if ( ! empty( $elementor_forms ) ) : ?>
                            <optgroup label="<?php echo esc_attr__('Elementor Forms', 'centous-multi-form-connector-monday'); ?>">
                                <?php foreach ( $elementor_forms as $form_id => $form_title ) : ?>
                                    <option value="<?php echo esc_attr($form_id); ?>" data-form-type="elementor" <?php if (isset($get_feed_detail['form_id'])){ selected($get_feed_detail['form_id'], $form_id); } ?>>
                                        <?php echo esc_html($form_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if ( ! empty( $formidable_forms ) ) : ?>
                            <optgroup label="<?php echo esc_attr__( 'Formidable Forms', 'centous-multi-form-connector-monday' ); ?>">
                                <?php
                                if ( $saved_form_id && 'formidable' === $selected_type && ! isset( $formidable_forms[ $saved_form_id ] ) ) :
                                    $legacy_label = cf7monday_get_form_name( $saved_form_id, 'formidable' );
                                    ?>
                                    <option value="<?php echo esc_attr( $saved_form_id ); ?>" data-form-type="formidable" selected><?php echo esc_html( $legacy_label ); ?></option>
                                <?php endif; ?>
                                <?php foreach ( $formidable_forms as $form_id => $form_title ) : ?>
                                    <option value="<?php echo esc_attr( $form_id ); ?>" data-form-type="formidable" <?php if ( 'formidable' === $selected_type ) { selected( $saved_form_id, $form_id ); } ?>>
                                        <?php echo esc_html( $form_title ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        </select>
                        <select name="form_type" id="form_type" style="display:none;">
                            <option value="cf7" <?php selected( $selected_type, 'cf7' ); ?>><?php esc_html_e( 'Contact Form 7', 'centous-multi-form-connector-monday' ); ?></option>
                            <option value="wpforms" <?php selected( $selected_type, 'wpforms' ); ?>><?php esc_html_e( 'WPForms', 'centous-multi-form-connector-monday' ); ?></option>
                            <option value="elementor" <?php selected( $selected_type, 'elementor' ); ?>><?php esc_html_e( 'Elementor Forms', 'centous-multi-form-connector-monday' ); ?></option>
                            <option value="formidable" <?php selected( $selected_type, 'formidable' ); ?>><?php esc_html_e( 'Formidable Forms', 'centous-multi-form-connector-monday' ); ?></option>
                        </select>
                    </div>

                    <div class="divider"></div>

                    <div class="monday-settings-wrap">
                        <!-- Monday CRM Module -->
                        <div class="settings-block">
                            <h3 class="settings-title"><?php esc_html_e('Monday CRM Module', 'centous-multi-form-connector-monday'); ?></h3>
                            <p class="settings-desc">
                                <?php esc_html_e('Select the Monday CRM module you want to sync contact form submissions to.', 'centous-multi-form-connector-monday'); ?>
                            </p>
                            <div class="form-row">
                                <select class="form-select" id="monday_module" name="monday_module">
                                    <?php
                                    if (empty(cf7monday_decrypt(cf7monday_get_option('client_id', ''))) || ! cf7monday_get_option('access_token')) {
                                        echo '<option value="">' . esc_html__('Select Monday Module', 'centous-multi-form-connector-monday') . '</option>';
                                    }
                                    ?>
                                    <?php foreach ($modules as $api_name => $label) : ?>
                                        <option value="<?php echo esc_attr($api_name); ?>"
                                            <?php selected($get_feed_detail['monday_module'], $api_name); ?>>
                                            <?php echo esc_html($label); ?>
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
                                        <div class="map-col"><?php esc_html_e('Monday CRM FIELD', 'centous-multi-form-connector-monday'); ?></div>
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
                                                <input id="feed-status" type="checkbox" name="feed-status" <?php checked($get_feed_detail['status'], 1); ?>>
                                                <span class="toggle-slider"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="footer">
                        <a href="javascript:void(0);" id="save-new-feed" class="btn btn-primary"><?php esc_html_e('Update Feed', 'centous-multi-form-connector-monday'); ?></a>
                    </div>
                </form>
            </div>
        </div>
        <?php
        // Render field mapping page
    }
}
