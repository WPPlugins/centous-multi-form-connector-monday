<?php
/**
 * Log AJAX handler - handles all log-related AJAX requests
 * Includes: view, delete, search, resend, and bulk actions
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/ajax
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * Log AJAX class - handles all log-related operations
 */
class CF7MONDAY_LogActions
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
        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';
    }

    /**
     * VIEW LOG - Handle view log AJAX request
     *
     * @since    1.0.0
     */
    public function view_log()
    {
        check_ajax_referer('cf7monday_view_log_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to view logs.', 'centous-multi-form-connector-monday')));
        }

        // Get log ID
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;

        if (empty($log_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid log ID.', 'centous-multi-form-connector-monday')));
        }

        // Get the log
        $log = cf7monday_get_log($log_id);

        if (!$log) {
            wp_send_json_error(array('message' => esc_html__('Log not found.', 'centous-multi-form-connector-monday')));
        }

        // Get form name
        $form_name = cf7monday_get_form_name($log->form_id);

        // Build HTML response
        $html = '<table class="cf7monday-log-details-table">';
        $html .= '<tr><td><strong>' . esc_html__('Log ID:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($log->id) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Form:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($form_name) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Status:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html(ucfirst($log->status)) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('CRM Type:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($log->crm_type) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Date:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html(cf7monday_format_date($log->created_at)) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Message:', 'centous-multi-form-connector-monday') . '</strong></td><td><pre class="cf7monday-log-message">' . wp_kses_post($log->message) . '</pre></td></tr>';
        $html .= '</table>';

        wp_send_json_success(array(
            'html' => $html,
            'log'  => $log,
        ));
    }

    /**
     * DELETE LOG - Handle delete log AJAX request
     *
     * @since    1.0.0
     */
    public function delete_log()
    {
        check_ajax_referer('cf7monday_delete_log_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to delete logs.', 'centous-multi-form-connector-monday')));
        }

        // Get log ID
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;
        $logpage = isset($_POST['logpage']) ? sanitize_text_field(wp_unslash($_POST['logpage'])) : '';
        if (empty($log_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid log ID.', 'centous-multi-form-connector-monday')));
        }
        if ( $logpage == 'detailpage' ) {
            $response['redirect'] = admin_url( 'admin.php?page=cf7monday-logs' );
        }

        // Delete the log
        if (cf7monday_delete_log($log_id)) {

            // Get filter values
            $current_page    = 1;
            $per_page        = 10;

            // Get logs data
            $logs_data = cf7monday_get_logs(
                array(
                    'paged'       => $current_page,
                    'per_page'    => $per_page,
                )
            );


            $logs       = $logs_data['logs'];
            $total_logs = $logs_data['total'];
            $total_pages = $logs_data['pages'];

            // Generate table rows HTML
            $table_html      = '';
            $pagination_html = '';
            $count_html      = '';

            if(!empty($logs)) {
                $table_html = $this->cfzmonday_get_feeds_updated_table($logs);
                $count_html = $this->cfzmonday_get_logs_count();
                // Generate pagination HTML.
                $pagination_html = $this->generate_pagination_html( $current_page, $total_pages, $total_logs, $per_page );
            } else {
                $table_html = '<tr>
                    <td colspan="7">
                        <p>' . esc_html__( 'No logs found.', 'centous-multi-form-connector-monday' ) . '</p>
                    </td>
                </tr>';
            }

            wp_send_json_success(
                array(
                    'html'       => $table_html,
                    'pagination' => $pagination_html,
                    'total'      => $total_logs,
                    'counter'    => $count_html,
                    'log_id'     => $log_id,
                    'message'    => esc_html__('Log deleted successfully.', 'centous-multi-form-connector-monday'),
                    'redirect'   => isset($response['redirect']) ? $response['redirect'] : '',
                )
            );
        } else {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Failed to delete log.', 'centous-multi-form-connector-monday')
                )
            );
        }
    }

    /**
     * SEARCH LOGS - Handle search logs AJAX request
     *
     * @since    1.0.0
     */
    public function search_logs()
    {
        check_ajax_referer('cf7monday_search_logs_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to search logs.', 'centous-multi-form-connector-monday')));
        }

        // Get filter values
        $current_page = 1;
        $per_page = 10;
        $status_filter = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'all';
        $form_filter = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        $search_query = isset($_POST['search_query']) ? sanitize_text_field(wp_unslash($_POST['search_query'])) : '';
        $feed_query = isset($_POST['feedquery']) ? sanitize_text_field(wp_unslash($_POST['feedquery'])) : '';
        $dateRange = isset($_POST['dateRange']) ? sanitize_text_field(wp_unslash($_POST['dateRange'])) : '';

        // Get logs data
        $logs_data = cf7monday_get_logs(array(
            'paged'    => $current_page,
            'per_page' => $per_page,
            'status'   => $status_filter,
            'form_id'  => $form_filter,
            'search'   => $search_query,
            'dateRange'   => $dateRange,
            'feed_id'  => $feed_query,
        ));

        $logs        = $logs_data['logs'];
        $total_logs  = $logs_data['total'];
        $total_pages = $logs_data['pages'];

        // Generate table rows HTML
        $pagination_html = '';
        $table_html = $this->cfzmonday_get_feeds_updated_table($logs);
        if(!empty($logs)) {
            // Generate pagination HTML
            $pagination_html = $this->generate_pagination_html($current_page, $total_pages, $total_logs, $per_page);
        }
        wp_send_json_success(array(
            'html'       => $table_html,
            'pagination' => $pagination_html,
            'total'      => $total_logs,
            'message'    => __('Logs fetched successfully.', 'centous-multi-form-connector-monday'),
        ));
    }


    /**
     * RESEND SUBMISSION - Handle resend submission AJAX request
     *
     * @since    1.0.0
     */
    public function resend_submission()
    {
        check_ajax_referer('cf7monday_resend_submission_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to resend logs.', 'centous-multi-form-connector-monday')));
        }

        // Get log ID
        $log_id = isset($_POST['log_id']) ? intval($_POST['log_id']) : 0;

        if (empty($log_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid log ID.', 'centous-multi-form-connector-monday')));
        }

        // Get the log
        $log = cf7monday_get_log($log_id);

        if (!$log) {
            wp_send_json_error(array('message' => esc_html__('Log not found.', 'centous-multi-form-connector-monday')));
        }

        // TODO: Implement resend logic here
        // This would typically re-process the request with Monday CRM

        wp_send_json_success(array(
            'message' => esc_html__('Submission will be resent.', 'centous-multi-form-connector-monday'),
            'log_id'  => $log_id,
        ));
    }

    /**
     * BULK ACTION - Handle bulk action AJAX request
     *
     * @since    1.0.0
     */
    public function bulk_action()
    {
        check_ajax_referer('cf7monday_bulk_action_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to perform bulk actions.', 'centous-multi-form-connector-monday')));
        }

        // Get bulk action and log IDs
        $bulk_action = isset($_POST['bulk_action']) ? sanitize_text_field(wp_unslash($_POST['bulk_action'])) : '';
        $log_ids = isset($_POST['log_ids']) ? array_map('intval', (array) $_POST['log_ids']) : array();

        if (empty($bulk_action) || empty($log_ids)) {
            wp_send_json_error(array('message' => esc_html__('Invalid request.', 'centous-multi-form-connector-monday')));
        }

        // Handle bulk action
        if ('delete' === $bulk_action) {
            $deleted_count = 0;
            foreach ($log_ids as $log_id) {
                if (cf7monday_delete_log($log_id)) {
                    $deleted_count++;
                }
            }

            if ($deleted_count > 0) {

                // Get filter values
                $current_page    = 1;
                $per_page        = 10;

                // Get logs data
                $logs_data = cf7monday_get_logs(
                    array(
                        'paged'       => $current_page,
                        'per_page'    => $per_page,
                    )
                );


                $logs        = $logs_data['logs'];
                $total_logs  = $logs_data['total'];
                $total_pages = $logs_data['pages'];

                // Generate table rows HTML
                $table_html      = '';
                $pagination_html = '';
                $count_html      = '';

                if(!empty($logs)) {
                    $table_html = $this->cfzmonday_get_feeds_updated_table($logs);
                    $count_html = $this->cfzmonday_get_logs_count();
                    // Generate pagination HTML.
                    $pagination_html = $this->generate_pagination_html( $current_page, $total_pages, $total_logs, $per_page );
                } else {
                    $table_html = '<tr>
                        <td colspan="7">
                            <p>' . esc_html__( 'No logs found.', 'centous-multi-form-connector-monday' ) . '</p>
                        </td>
                    </tr>';
                }

                wp_send_json_success(
                    array(
                        'html'       => $table_html,
                        'pagination' => $pagination_html,
                        'total'      => $total_logs,
                        'counter'    => $count_html,                        
                         /* translators: %d: Number of logs deleted */
                        'message' => sprintf(esc_html__('%d log(s) deleted successfully.', 'centous-multi-form-connector-monday'), $deleted_count),
                        'redirect'   => isset($response['redirect']) ? $response['redirect'] : '',
                    )
                );
            } else {
                wp_send_json_error(array('message' => esc_html__('Failed to delete logs.', 'centous-multi-form-connector-monday')));
            }
        } else {
            wp_send_json_error(array('message' => esc_html__('Unknown bulk action.', 'centous-multi-form-connector-monday')));
        }
    }

    /**
     * Get status badge HTML
     *
     * @since    1.0.0
     * @param    string    $status    The status.
     * @return   string    SVG badge.
     */
    private function get_status_badge($status) {
        $status_lower = strtolower($status);
        
        if ('success' === $status_lower) {
            return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 0C3.58175 0 0 3.58175 0 8C0 12.4185 3.58175 16 8 16C12.4185 16 16 12.4185 16 8C16 3.58175 12.4185 0 8 0ZM8 15.0157C4.14025 15.0157 1 11.8597 1 7.99997C1 4.14022 4.14025 0.999969 8 0.999969C11.8597 0.999969 15 4.14023 15 7.99997C15 11.8597 11.8597 15.0157 8 15.0157ZM11.1927 5.07275L6.49898 9.796L4.38523 7.68225C4.18998 7.487 3.87348 7.487 3.67798 7.68225C3.48273 7.8775 3.48273 8.194 3.67798 8.38925L6.15273 10.8643C6.34798 11.0592 6.66448 11.0592 6.85998 10.8643C6.88248 10.8418 6.90175 10.8172 6.91925 10.7917L11.9003 5.77998C12.0953 5.58473 12.0953 5.26823 11.9003 5.07275C11.7048 4.8775 11.3883 4.8775 11.1927 5.07275Z" fill="#109F08"></path></svg>';
        } else {
            return '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_260_1091)"><path d="M8 0C3.54286 0 0 3.54286 0 8C0 12.4571 3.54286 16 8 16C12.4571 16 16 12.4571 16 8C16 3.54286 12.4571 0 8 0ZM8 14.8571C4.22857 14.8571 1.14286 11.7714 1.14286 8C1.14286 4.22857 4.22857 1.14286 8 1.14286C11.7714 1.14286 14.8571 4.22857 14.8571 8C14.8571 11.7714 11.7714 14.8571 8 14.8571Z" fill="#EF0A0A"></path><path d="M11.0857 12L8 8.91429L4.91429 12L4 11.0857L7.08571 8L4 4.91429L4.91429 4L8 7.08571L11.0857 4L12 4.91429L8.91429 8L12 11.0857L11.0857 12Z" fill="#EF0A0A"></path></g><defs><clipPath id="clip0_260_1091"><rect width="16" height="16" fill="white"></rect></clipPath></defs></svg>';
        }
    }

    /**
     * Generate pagination HTML
     *
     * @since    1.0.0
     */
    private function generate_pagination_html($current_page, $total_pages, $total_logs, $per_page) {
        $pagination_html = '<div class="pagination-left">';
        $pagination_html .= '<p class="crm-total-items">' . __( 'Showing', 'centous-multi-form-connector-monday' ) . ' ';
        
        $from = (($current_page - 1) * $per_page) + 1;
        $to = min($current_page * $per_page, $total_logs);
        
        $pagination_html .= '<span>' . intval($from) . '-' . intval($to) . '</span> of <span>' . intval($total_logs) . '</span>';
        $pagination_html .= '</p></div>';
        
        $pagination_html .= '<div class="pagination-right"><ul class="pagination-list">';
        
        // Previous button
        $pagination_html .= '<li class="page-item ' . ($current_page <= 1 ? 'disabled' : '') . '">';
        if ($current_page > 1) {
            $pagination_html .= '<a href="javascript:void(0);" class="page-link" data-page="' . intval($current_page - 1) . '">';
        } else {
            $pagination_html .= '<a href="javascript:void(0);" class="page-link">';
        }
        $pagination_html .= '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.2107 15.8333C11.9166 15.8333 11.6346 15.7104 11.4267 15.4919L6.99117 10.831C6.78329 10.6125 6.6665 10.3161 6.6665 10.0071C6.6665 9.69817 6.78329 9.40184 6.99117 9.18333L11.4267 4.52239C11.529 4.4111 11.6513 4.32233 11.7866 4.26126C11.9219 4.20019 12.0674 4.16804 12.2147 4.1667C12.3619 4.16536 12.5079 4.19484 12.6442 4.25343C12.7805 4.31202 12.9043 4.39854 13.0084 4.50795C13.1125 4.61735 13.1948 4.74745 13.2506 4.89066C13.3064 5.03386 13.3344 5.1873 13.3331 5.34202C13.3318 5.49674 13.3013 5.64964 13.2431 5.7918C13.185 5.93396 13.1006 6.06254 12.9946 6.17003L9.3431 10.0071L12.9946 13.8443C13.1497 14.0072 13.2552 14.2148 13.298 14.4408C13.3408 14.6668 13.3188 14.9011 13.2349 15.114C13.151 15.3269 13.0089 15.5088 12.8266 15.6369C12.6443 15.7649 12.4299 15.8333 12.2107 15.8333Z" fill="#6B7280"></path></svg>';
        $pagination_html .= '</a></li>';
        
        // Page numbers
        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $current_page + 2);

        if ($start_page > 1) {
            $pagination_html .= '<li class="page-item"><a href="javascript:void(0);" class="page-link" data-page="1">1</a></li>';
            if ($start_page > 2) {
                $pagination_html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
        }

        for ($page = $start_page; $page <= $end_page; $page++) {
            if ($page === $current_page) {
                $pagination_html .= '<li class="page-item active"><a href="javascript:void(0);" class="page-link">' . intval($page) . '</a></li>';
            } else {
                $pagination_html .= '<li class="page-item"><a href="javascript:void(0);" class="page-link" data-page="' . intval($page) . '">' . intval($page) . '</a></li>';
            }
        }

        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                $pagination_html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $pagination_html .= '<li class="page-item"><a href="javascript:void(0);" class="page-link" data-page="' . intval($total_pages) . '">' . intval($total_pages) . '</a></li>';
        }
        
        // Next button
        $pagination_html .= '<li class="page-item ' . ($current_page >= $total_pages ? 'disabled' : '') . '">';
        if ($current_page < $total_pages) {
            $pagination_html .= '<a href="javascript:void(0);" class="page-link" data-page="' . intval($current_page + 1) . '">';
        } else {
            $pagination_html .= '<a href="javascript:void(0);" class="page-link">';
        }
        $pagination_html .= '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.78901 15.8333C7.56973 15.8333 7.35538 15.7649 7.17307 15.6369C6.99076 15.5088 6.84867 15.3269 6.76476 15.114C6.68085 14.9011 6.65889 14.6668 6.70166 14.4408C6.74443 14.2148 6.85 14.0072 7.00503 13.8443L10.6566 10.0071L7.00503 6.17003C6.89912 6.06254 6.81465 5.93396 6.75653 5.7918C6.69842 5.64964 6.66783 5.49674 6.66655 5.34202C6.66527 5.1873 6.69332 5.03386 6.74908 4.89066C6.80483 4.74745 6.88717 4.61735 6.99129 4.50795C7.0954 4.39854 7.21921 4.31202 7.35549 4.25343C7.49177 4.19484 7.63778 4.16536 7.78502 4.1667C7.93226 4.16804 8.07776 4.20019 8.21305 4.26126C8.34834 4.32233 8.4707 4.4111 8.57299 4.52239L13.0085 9.18333C13.2164 9.40184 13.3332 9.69817 13.3332 10.0071C13.3332 10.3161 13.2164 10.6125 13.0085 10.831L8.57299 15.4919C8.36508 15.7104 8.08308 15.8333 7.78901 15.8333Z" fill="#6B7280"></path></svg>';
        $pagination_html .= '</a></li>';
        
        $pagination_html .= '</ul></div>';

        return $pagination_html;
    }
    /*
    * Log listing page html
    */
    public function cfzmonday_get_feeds_updated_table($logs){
        if (!empty($logs)) {
            foreach ($logs as $log) {
                 $log_url = add_query_arg(
                    array(
                        'page'     => 'cf7monday-view-log',
                        'log_id'   => (int) $log->id,
                        '_wpnonce' => wp_create_nonce( 'cf7monday_view_log_nonce' ),
                    ),
                    admin_url( 'admin.php' )
                );
                $form_name = cf7monday_get_form_name($log->form_id);
                $status_badge = $this->get_status_badge($log->monday_status);
                $feed_data = cf7monday_get_feed_meta_by_id( $log->feed_id );
                $table_html .= '<tr class="log-row" data-log-id="' . esc_attr($log->id) . '">';
                $table_html .= '<td><input type="checkbox" class="log-checkbox" value="' . esc_attr($log->id) . '"></td>';
                $table_html .= '<td>' . $status_badge . '</td>';
                $table_html .= '<td><a href="'. esc_url( $log_url ).'">' . esc_html($form_name) . '</a></td>';
                $table_html .= '<td>' . esc_html( isset( $feed_data['feed_name'] ) ? $feed_data['feed_name'] : __('N/A', 'centous-multi-form-connector-monday') ) . '</td>';
                $table_html .= '<td>' . esc_html( isset( $feed_data['monday_module'] ) ? $feed_data['monday_module'] : __('N/A', 'centous-multi-form-connector-monday') ) . '</td>';
                $table_html .= '<td>' . esc_html(cf7monday_format_date($log->created_at)) . '</td>';
                $table_html .= '<td>';
                $table_html .= '<p>';
                $table_html .= '<a href="'. esc_url( $log_url ).'" class="view-log-btn" title="">';
                $table_html .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path><path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path></svg>';
                $table_html .= '</a>';
                $table_html .= '<a href="#" class="delete-log-btn" data-page="listpage" data-log-id="'. esc_attr( $log->id ).'" title="">';
                $table_html .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20 6.21053H16V4.10526C16 3.54691 15.7893 3.01143 15.4142 2.61662C15.0391 2.2218 14.5304 2 14 2H10C9.46957 2 8.96086 2.2218 8.58579 2.61662C8.21071 3.01143 8 3.54691 8 4.10526V6.21053H4C3.73478 6.21053 3.48043 6.32143 3.29289 6.51884C3.10536 6.71624 3 6.98398 3 7.26316C3 7.54233 3.10536 7.81007 3.29289 8.00748C3.48043 8.20489 3.73478 8.31579 4 8.31579H5V19.8947C5 20.4531 5.21071 20.9886 5.58579 21.3834C5.96086 21.7782 6.46957 22 7 22H17C17.5304 22 18.0391 21.7782 18.4142 21.3834C18.7893 20.9886 19 20.4531 19 19.8947V8.31579H20C20.2652 8.31579 20.5196 8.20489 20.7071 8.00748C20.8946 7.81007 21 7.54233 21 7.26316C21 6.98398 20.8946 6.71624 20.7071 6.51884C20.5196 6.32143 20.2652 6.21053 20 6.21053ZM10 4.10526H14V6.21053H10V4.10526ZM17 19.8947H7V8.31579H17V19.8947Z" fill="#646970"/><path d="M10 9.36842C9.73478 9.36842 9.48043 9.47932 9.29289 9.67673C9.10536 9.87414 9 10.1419 9 10.4211V17.7895C9 18.0686 9.10536 18.3364 9.29289 18.5338C9.48043 18.7312 9.73478 18.8421 10 18.8421C10.2652 18.8421 10.5196 18.7312 10.7071 18.5338C10.8946 18.3364 11 18.0686 11 17.7895V10.4211C11 10.1419 10.8946 9.87414 10.7071 9.67673C10.5196 9.47932 10.2652 9.36842 10 9.36842Z" fill="#646970"/><path d="M14 9.36842C13.7348 9.36842 13.4804 9.47932 13.2929 9.67673C13.1054 9.87414 13 10.1419 13 10.4211V17.7895C13 18.0686 13.1054 18.3364 13.2929 18.5338C13.4804 18.7312 13.7348 18.8421 14 18.8421C14.2652 18.8421 14.5196 18.7312 14.7071 18.5338C14.8946 18.3364 15 18.0686 15 17.7895V10.4211C15 10.1419 14.8946 9.87414 14.7071 9.67673C14.5196 9.47932 14.2652 9.36842 14 9.36842Z" fill="#646970"/></svg>';
                $table_html .= '</a>';
                $table_html .= '</p>';
                $table_html .= '</td>';
                $table_html .= '</tr>';
            }
        } else {
            $table_html .= '<tr><td colspan="7"><p>' . esc_html__('No logs found.', 'centous-multi-form-connector-monday') . '</p></td></tr>';
        }
        return $table_html;
    }

    /**
     * Generate counter HTML
     *
     * @since    1.0.0
     */
    private function cfzmonday_get_logs_count() {
        // Get status counts.
        global $wpdb;
        $table = $wpdb->prefix . 'cf7monday_logs';

        $total_count   = cf7monday_get_count( $table, 'status = 0' );
        $success_count = cf7monday_get_count( $table, 'monday_status = "success" AND status = 0' );
        $failed_count  = cf7monday_get_count( $table, 'monday_status IN ("failed", "error") AND status = 0' );

        ob_start();

        $filters = [
            'all' => [
                'label'  => __( 'All', 'centous-multi-form-connector-monday' ),
                'status' => 'all',
                'count'  => $total_count,
                'active' => ( 'all' === $status_filter || '' === $status_filter ),
            ],
            'active' => [
                'label'  => __( 'Success', 'centous-multi-form-connector-monday' ),
                'status' => 'success',
                'count'  => $success_count,
                'active' => ( 'success' === $status_filter ),
            ],
            'inactive' => [
                'label'  => __( 'Failed', 'centous-multi-form-connector-monday' ),
                'status' => 'failed',
                'count'  => $failed_count,
                'active' => ( 'failed' === $status_filter ),
            ],
        ];
        ?>
        <?php foreach ( $filters as $filter ) : ?>
            <li>
                <a href="<?php echo esc_url( add_query_arg( 'status', $filter['status'] ) ); ?>"
                   class="<?php echo $filter['active'] ? 'active' : ''; ?>">
                    <?php echo esc_html( $filter['label'] ); ?>
                    <span class="count">(<?php echo esc_html( $filter['count'] ); ?>)</span>
                </a>
            </li>
            <span class="separator">|</span>
        <?php endforeach; ?>

        <?php
        return ob_get_clean();
    }
}
