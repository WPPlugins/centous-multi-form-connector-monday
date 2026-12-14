<?php
/**
 * View log page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * View log page class
 */
class CF7MONDAY_ViewLogPage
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
     * Render view log page
     *
     * @since    1.0.0
     */
    public function render_page()
    {
        // Check user capability
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'centous-multi-form-connector-monday' ) );
        }

        // Verify nonce.
        if (
            ! isset( $_GET['_wpnonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
                'cf7monday_view_log_nonce'
            )
        ) {
            wp_die(
                esc_html__( 'Security check failed.', 'centous-multi-form-connector-monday' )
            );
        }

        // Validate log_id.
        $log_id = isset( $_GET['log_id'] ) ? absint( $_GET['log_id'] ) : 0;

        if ( ! $log_id ) {
            wp_die( esc_html__( 'Missing log ID.', 'centous-multi-form-connector-monday' ) );
        }

        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Get logs data
        $logs_data = cf7monday_get_log( $log_id );

        if ( ! $logs_data ) {
            wp_die( esc_html__( 'Log not found.', 'centous-multi-form-connector-monday' ) );
        }

        $feed_data = cf7monday_get_feed_meta_by_id( $logs_data->feed_id );
        ?>
        <div class="feed-bar-wrap">
            <h2 class="wp-heading-inline">
                <?php esc_html_e('View Log Details', 'centous-multi-form-connector-monday'); ?>
            </h2>
            <a href="<?php echo esc_url(admin_url('admin.php?page=cf7monday-logs')); ?>"
                class="support-link btn btn-primary"><?php esc_html_e('Back to Logs', 'centous-multi-form-connector-monday'); ?></a>
        </div>
        <div id="monday-message"></div>
        <div class="entry-detail-wrap-dls">
            <div class="entry-detail-wrap left">
                <div class="left-details-entire">
                    <h2 class="wp-heading-inline">
                        <?php echo esc_html__('Form Entry # ', 'centous-multi-form-connector-monday') . esc_html($logs_data->id); ?>
                    </h2>
                    <table class="widefat striped">
                        <tbody>
                            <tr>
                                <th><?php echo esc_html__('Feed Name:', 'centous-multi-form-connector-monday'); ?>
                                </th>
                                <td><span><?php echo esc_html( isset( $feed_data['feed_name'] ) ? $feed_data['feed_name'] : __('N/A', 'centous-multi-form-connector-monday') ); ?></span></td>                                
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Monday Module:', 'centous-multi-form-connector-monday'); ?>
                                </th>
                                <td><span><?php echo esc_html( isset( $feed_data['monday_module'] ) ? $feed_data['monday_module'] : __('N/A', 'centous-multi-form-connector-monday') ); ?></span></td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Monday Record:', 'centous-multi-form-connector-monday'); ?>
                                </th>
                                <td>
                                    <?php if (!empty(cf7monday_get_record_id_from_response($logs_data->response_data))) { ?>
                                        <span><?php echo esc_html(cf7monday_get_record_id_from_response($logs_data->response_data)); ?>
                                            <a href="<?php echo esc_url( cf7monday_get_record_url_from_response($logs_data->response_data) ); ?>"
                                                target="_blank"><?php echo esc_html__('View in Monday', 'centous-multi-form-connector-monday'); ?></a></span>
                                    <?php } else { ?>
                                        <span><?php echo esc_html__('N/A', 'centous-multi-form-connector-monday'); ?></span>
                                    <?php } ?>
                                </td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Date', 'centous-multi-form-connector-monday'); ?></th>
                                <td>
                                    <span><?php echo esc_html(cf7monday_format_date($logs_data->created_at)); ?></span>
                                </td>
                            </tr>
                            <tr>
                                <th><?php echo esc_html__('Status', 'centous-multi-form-connector-monday'); ?>
                                </th>
                                <td>
                                    <?php
                                    if ('success' === $logs_data->monday_status) {
                                        ?>
                                        <span
                                            class="success-text"><?php echo esc_html__('Success', 'centous-multi-form-connector-monday'); ?>
                                        </span>
                                        <?php
                                    } else {
                                        ?>
                                        <span
                                            class="failed-text"><?php echo esc_html__('Failed', 'centous-multi-form-connector-monday'); ?></span>
                                        <?php
                                    }
                                    ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php
                $cf7monday_record_id = 0;
                if ( ! empty( cf7monday_get_record_id_from_response( $logs_data->response_data ) ) ) {
                    $cf7monday_record_id = esc_html( cf7monday_get_record_id_from_response( $logs_data->response_data ) );
                }

                $monday_module = 'contacts';
                if ( isset( $feed_data['monday_module'] ) && ! empty( $feed_data['monday_module'] ) ) {
                    $monday_module = $feed_data['monday_module'];
                }
                ?>
                <div class="left-details-entire notes-box">
                    <h2 class="wp-heading-inline"><?php echo esc_html__( 'Notes', 'centous-multi-form-connector-monday'); ?></h2>
                    <input type="hidden" id="monday-entry-id" name="monday-entry-id" value="<?php echo esc_attr( $logs_data->id ); ?>">
                    <input type="hidden" id="monday-note-id" name="monday-note-id" value="<?php echo esc_attr( $logs_data->monday_note_id ); ?>">
                     <input type="hidden" id="monday-record-id" name="monday-record-id" value="<?php echo esc_attr( $cf7monday_record_id ); ?>">
                    <input type="hidden" id="monday-module" name="monday-module" value="<?php echo esc_attr( $monday_module ); ?>">                    
                    <!-- Existing Note -->
                    <?php
                    if ( ! empty( $logs_data->monday_note ) && $logs_data->monday_note_id ) {
                        $monday_note_meta = ( $logs_data->monday_note_meta ) ? json_decode( $logs_data->monday_note_meta, true ) : '';

                        $monday_note_user = '';
                        $monday_note_date = '';
                        if ( ! empty( $monday_note_meta ) && isset( $monday_note_meta['monday_note_user_id'] ) && ! empty( $monday_note_meta['monday_note_user_id'] ) ) {
                            $monday_note_user = $monday_note_meta['monday_note_user_id'];
                        }

                        if ( ! empty( $monday_note_meta ) && isset( $monday_note_meta['monday_note_date'] ) && ! empty( $monday_note_meta['monday_note_date'] ) ) {
                            $monday_note_date = $monday_note_meta['monday_note_date'];
                        }
                        ?>
                        <div class="note-item">
                            <div class="note-avatar">
                                <img src="<?php echo esc_url( CF7MONDAY_PLUGIN_URL . 'assets/admin/images/user-note.jpg' ); ?>" alt="<?php echo esc_attr__( 'Avtar', 'centous-multi-form-connector-monday' ); ?>">
                            </div>
                            <div class="note-bubble">
                                <p class="note-text"><?php echo nl2br( esc_html( $logs_data->monday_note ) ); ?></p>
                                <div class="note-footer">
                                    <div>
                                        <span class="note-author">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M7.85524 6.35506C8.34544 5.96939 8.70324 5.44052 8.87886 4.84203C9.05449 4.24354 9.0392 3.6052 8.83514 3.0158C8.63107 2.4264 8.24837 1.91526 7.74028 1.55349C7.23219 1.19172 6.62397 0.997314 6.00024 0.997314C5.37652 0.997314 4.7683 1.19172 4.26021 1.55349C3.75212 1.91526 3.36941 2.4264 3.16535 3.0158C2.96128 3.6052 2.946 4.24354 3.12162 4.84203C3.29725 5.44052 3.65505 5.96939 4.14524 6.35506C3.30528 6.69158 2.57239 7.24974 2.02469 7.97002C1.47699 8.6903 1.13502 9.54572 1.03524 10.4451C1.02802 10.5107 1.0338 10.5772 1.05226 10.6406C1.07071 10.704 1.10148 10.7632 1.1428 10.8147C1.22625 10.9188 1.34763 10.9855 1.48024 11.0001C1.61285 11.0146 1.74582 10.976 1.84991 10.8925C1.95399 10.8091 2.02066 10.6877 2.03524 10.5551C2.14503 9.57766 2.61109 8.67497 3.34435 8.01946C4.07762 7.36395 5.02669 7.00158 6.01024 7.00158C6.99379 7.00158 7.94287 7.36395 8.67613 8.01946C9.4094 8.67497 9.87545 9.57766 9.98524 10.5551C9.99884 10.6779 10.0575 10.7914 10.1498 10.8736C10.2421 10.9557 10.3616 11.0008 10.4852 11.0001H10.5402C10.6713 10.985 10.7911 10.9187 10.8735 10.8157C10.9559 10.7127 10.9943 10.5812 10.9802 10.4501C10.88 9.54817 10.5362 8.69056 9.98567 7.96916C9.43515 7.24777 8.6987 6.6898 7.85524 6.35506ZM6.00024 6.00006C5.60468 6.00006 5.218 5.88276 4.8891 5.663C4.5602 5.44324 4.30386 5.13088 4.15248 4.76543C4.00111 4.39998 3.9615 3.99784 4.03867 3.60988C4.11584 3.22192 4.30632 2.86555 4.58603 2.58585C4.86573 2.30614 5.2221 2.11566 5.61006 2.03849C5.99802 1.96132 6.40016 2.00093 6.76561 2.1523C7.13106 2.30368 7.44342 2.56002 7.66318 2.88892C7.88294 3.21782 8.00024 3.6045 8.00024 4.00006C8.00024 4.5305 7.78953 5.0392 7.41446 5.41428C7.03938 5.78935 6.53068 6.00006 6.00024 6.00006Z"
                                                    fill="#6B7280" />
                                            </svg>
                                            <?php
                                            $author_user = get_user_by('ID', $monday_note_user );
                                            if ( $author_user ) {
                                                echo esc_html( $author_user->display_name );
                                            }
                                            ?>
                                        </span>
                                        <span class="note-date">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M6 10C7.06087 10 8.07828 9.57857 8.82843 8.82843C9.57857 8.07828 10 7.06087 10 6C10 4.93913 9.57857 3.92172 8.82843 3.17157C8.07828 2.42143 7.06087 2 6 2C4.93913 2 3.92172 2.42143 3.17157 3.17157C2.42143 3.92172 2 4.93913 2 6C2 7.06087 2.42143 8.07828 3.17157 8.82843C3.92172 9.57857 4.93913 10 6 10ZM6 1C6.65661 1 7.30679 1.12933 7.91342 1.3806C8.52005 1.63188 9.07124 2.00017 9.53553 2.46447C9.99983 2.92876 10.3681 3.47995 10.6194 4.08658C10.8707 4.69321 11 5.34339 11 6C11 7.32608 10.4732 8.59785 9.53553 9.53553C8.59785 10.4732 7.32608 11 6 11C3.235 11 1 8.75 1 6C1 4.67392 1.52678 3.40215 2.46447 2.46447C3.40215 1.52678 4.67392 1 6 1ZM6.25 3.5V6.125L8.5 7.46L8.125 8.075L5.5 6.5V3.5H6.25Z"
                                                    fill="#6B7280" />
                                            </svg>
                                            <?php echo esc_html( cf7monday_format_date( $monday_note_date ) ); ?>
                                        </span>
                                    </div>
                                    <a href="#" id="monday-delete-note-btn" class="monday-delete-note-btn"><?php echo esc_html__('Delete', 'centous-multi-form-connector-monday'); ?></a>
                                </div>
                            </div>
                        </div>
                        <?php
                    }

                    if ( empty( $logs_data->monday_note ) && empty( $logs_data->monday_note_id ) ) {
                        ?>
                        <!-- Add New Note -->
                        <div class="form-row">
                            <div class="field-wrap">
                                <textarea name="monday_send_note_content" id="monday_send_note_content" class="regular-text"></textarea>
                                <small class="monday-validation-msg"></small>
                            </div>
                        </div>
                        <button type="button" id="monday-send-note-btn" class="btn btn-primary"><?php echo esc_html__('Send', 'centous-multi-form-connector-monday'); ?></button>
                        <?php
                    }
                    ?>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary delete-btn delete-log-btn" data-page="detailpage"
                        data-log-id="<?php echo esc_attr( $logs_data->id ); ?>"><?php echo esc_html__('Delete Log', 'centous-multi-form-connector-monday'); ?></button>
                </div>
            </div>
            <div class="entry-detail-wrap right">
                <div class="right-details-entire">
                    <h3 class="wp-heading-inline">
                        <?php echo esc_html__('Request Data', 'centous-multi-form-connector-monday'); ?>
                    </h3>
                    <div>
                        <?php
                        $request_data = json_decode($logs_data->request_data, true);
                        if (!empty($request_data)) {
                            foreach ($request_data as $key => $value) { ?>
                                <div class="entry-row">
                                    <span><?php echo esc_html(ucfirst(str_replace('_', ' ', str_replace('-', ' ', $key)))); ?>:</span>
                                    <div>
                                        <?php
                                        if ( is_array( $value ) ) {
                                            echo nl2br( esc_html( implode( ', ', $value ) ) );
                                        } else {
                                            echo nl2br( esc_html( $value ) );
                                        } ?>
                                    </div>
                                </div>
                                <?php
                            }
                        }
                        ?>
                        <div class="entry-row">
                            <span><?php echo esc_html__('Source:', 'centous-multi-form-connector-monday'); ?></span>
                            <div>
                                <?php
                                $log_source = isset( $logs_data->source ) ? $logs_data->source : '';
                                if ( isset( $feed_data['form_type'] ) && 'cf7' === $feed_data['form_type'] ) {
                                    $log_source = 'cf7';
                                }

                                if ( 'cf7' === $log_source ) {
                                    echo esc_html__('Contact Form 7', 'centous-multi-form-connector-monday');
                                } elseif ( 'wpforms' === $log_source ) {
                                    echo esc_html__('WPForms', 'centous-multi-form-connector-monday');
                                } elseif ( 'elementor' === $log_source ) {
                                    echo esc_html__('Elementor Forms', 'centous-multi-form-connector-monday');
                                } elseif ( 'formidable' === $log_source ) {
                                    echo esc_html__('Formidable Forms', 'centous-multi-form-connector-monday');
                                } else {
                                    echo esc_html($log_source);
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                if ('success' !== $logs_data->monday_status) {
                    ?>
                    <div class="right-details-entire">
                        <h3 class="wp-heading-inline">
                            <?php echo esc_html__('Response Data', 'centous-multi-form-connector-monday'); ?>
                        </h3>
                        <div class="error-details-entire">
                            <span><?php echo esc_html__('Error Message', 'centous-multi-form-connector-monday'); ?></span>
                            <p><?php echo esc_html($logs_data->message); ?></p>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
        <!-- Delete Confirmation Modal -->
        <div id="cf7monday-confirm-delete-modal" class="cf7monday-modal" style="display:none;">
            <div class="cf7monday-modal-content small-content-modal">
                <div class="cf7monday-modal-body" style="display:inline;">
                    <div class="cf7monday-modal-inner-content">
                        <h3><?php echo esc_html__('Are you sure?', 'centous-multi-form-connector-monday'); ?></h3>
                        <p><?php echo esc_html__('Do you want to delete this entry?', 'centous-multi-form-connector-monday'); ?>
                        </p>
                    </div>
                    <div class="cf7monday-action-buttons">
                        <button type="button" id="cf7monday-confirm-delete-btn" class="btn btn-primary"><?php echo esc_html__('Delete', 'centous-multi-form-connector-monday'); ?></button>
                        <button type="button" id="cf7monday-cancel-btn" class="btn btn-secondary btn-cancel"><?php echo esc_html__('Cancel', 'centous-multi-form-connector-monday'); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monday Note Delete Confirmation Modal -->
        <div id="cf7monday-confirm-note-delete-modal" class="cf7monday-modal" style="display:none;">
            <div class="cf7monday-modal-content small-content-modal">
                <div class="cf7monday-modal-body" style="display:inline;">
                    <div class="cf7monday-modal-inner-content">
                        <h3><?php echo esc_html__( 'Are you sure?', 'centous-multi-form-connector-monday' ); ?></h3>
                        <p><?php echo esc_html__( 'Do you want to delete this note?', 'centous-multi-form-connector-monday' ); ?></p>
                    </div>
                    <div class="cf7monday-action-buttons">
                        <button type="button" id="cf7monday-confirm-note-delete-btn" class="btn btn-primary"><?php echo esc_html__( 'Delete', 'centous-multi-form-connector-monday' ); ?></button>
                        <button type="button" id="cf7monday-note-cancel-btn" class="btn btn-secondary btn-cancel"><?php echo esc_html__( 'Cancel', 'centous-multi-form-connector-monday' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
