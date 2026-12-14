<?php
/**
 * Feeds AJAX handler - handles all Feeds-related AJAX requests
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
 * Feed AJAX class - handles all feed-related operations
 */
class CF7MONDAY_FeedActions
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
     * VIEW Feeds - Handle view feed AJAX request
     *
     * @since    1.0.0
     */
    public function view_feed()
    {
        check_ajax_referer('cf7monday_view_feed_nonce', 'nonce');

        // Check user capability
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to view feeds.', 'centous-multi-form-connector-monday')));
        }

        // Get feed ID
        $feed_id = isset($_POST['feed_id']) ? intval($_POST['feed_id']) : 0;

        if (empty($feed_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid feed ID.', 'centous-multi-form-connector-monday')));
        }

        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Get the feed
        $feed = cf7monday_get_feed($feed_id);

        if (!$feed) {
            wp_send_json_error(array('message' => esc_html__('Feed not found.', 'centous-multi-form-connector-monday')));
        }

        // Get form name
        $form_name = cf7monday_get_form_name($feed->form_id);

        // Build HTML response
        $html = '<table class="cf7monday-feed-details-table">';
        $html .= '<tr><td><strong>' . esc_html__('Feed ID:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($feed->id) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Form:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($form_name) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Status:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html(ucfirst($feed->status)) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('CRM Type:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html($feed->crm_type) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Date:', 'centous-multi-form-connector-monday') . '</strong></td><td>' . esc_html(cf7monday_format_date($feed->created_at)) . '</td></tr>';
        $html .= '<tr><td><strong>' . esc_html__('Message:', 'centous-multi-form-connector-monday') . '</strong></td><td><pre class="cf7monday-feed-message">' . wp_kses_post($feed->message) . '</pre></td></tr>';
        $html .= '</table>';

        wp_send_json_success(array(
            'html' => $html,
            'feed'  => $feed,
        ));
    }

    /**
     * DELETE FEED - Handle delete feed AJAX request
     *
     * @since    1.0.0
     */
    public function delete_feed()
    {
        check_ajax_referer('cf7monday_delete_feed_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to delete feeds.', 'centous-multi-form-connector-monday')));
        }

        // Get feed ID
        $feed_id = isset($_POST['feed_id']) ? intval($_POST['feed_id']) : 0;
        $feedpage = isset($_POST['feedpage']) ? sanitize_text_field(wp_unslash($_POST['feedpage'])) : '';
        if (empty($feed_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid feed ID.', 'centous-multi-form-connector-monday')));
        }
        if ( $feedpage == 'detailpage' ) {
            $response['redirect'] = admin_url( 'admin.php?page=cf7monday-feeds' );
        }
        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Delete the feed
        if (cf7monday_delete_feed($feed_id)) {

            // Get filter values
            $current_page    = 1;
            $per_page        = 10;

            // Get feeds data
            $feeds_data = cf7monday_get_feeds(
                array(
                    'paged'       => $current_page,
                    'per_page'    => $per_page,
                )
            );

            $feeds       = $feeds_data['feeds'];
            $total_feeds = $feeds_data['total'];
            $total_pages = $feeds_data['pages'];

            // Generate table rows HTML
            $table_html      = '';
            $pagination_html = '';
            $count_html      = '';

            if(!empty($feeds)) {
                $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
                $count_html = $this->cfzmonday_get_feeds_count();
                // Generate pagination HTML.
                $pagination_html = $this->generate_pagination_html( $current_page, $total_pages, $total_feeds, $per_page );
            } else {
                $table_html = '<tr>
                    <td colspan="7">
                        <p>' . esc_html__( 'No feeds found.', 'centous-multi-form-connector-monday' ) . '</p>
                    </td>
                </tr>';
            }

            wp_send_json_success(
                array(
                    'html'       => $table_html,
                    'pagination' => $pagination_html,
                    'total'      => $total_feeds,
                    'counter'    => $count_html,
                    'feed_id'    => $feed_id,
                    'message'     => esc_html__('Feed deleted successfully.', 'centous-multi-form-connector-monday'),
                    'redirect'   => isset($response['redirect']) ? $response['redirect'] : '',
                )
            );
        } else {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Failed to delete feed.', 'centous-multi-form-connector-monday')
                )
            );
        }
    }

    /**
     * Handle Update feed status AJAX request
     *
     * @since    1.0.0
     */
    public function feed_status_update()
    {
        check_ajax_referer('cf7monday_update_status_feed_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(
                array(
                    'message' => esc_html__('You do not have permission to delete feeds.', 'centous-multi-form-connector-monday')
                )
            );
        }

        // Get feed ID
        $feed_id    = isset($_POST['feed_id']) ? intval($_POST['feed_id']) : 0;
        $feedStatus = isset($_POST['feedAction']) ? sanitize_text_field(wp_unslash($_POST['feedAction'])) : 'active';
        $feedpage   = isset($_POST['feedpage']) ? sanitize_text_field(wp_unslash($_POST['feedpage'])) : '';

        if (empty($feed_id)) {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Invalid feed ID.', 'centous-multi-form-connector-monday')
                )
            );
        }

        if ( $feedpage == 'detailpage' ) {
            $response['redirect'] = admin_url( 'admin.php?page=cf7monday-feeds' );
        }

        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Update feed status.
        if ( cf7monday_update_status_feed( $feedStatus, $feed_id ) ) {
            // Get filter values
            $current_page    = 1;
            $per_page        = 10;

            // Get feeds data
            $feeds_data = cf7monday_get_feeds(
                array(
                    'paged'    => $current_page,
                    'per_page' => $per_page,
                )
            );

            $feeds       = $feeds_data['feeds'];
            $total_feeds = $feeds_data['total'];
            $total_pages = $feeds_data['pages'];

            // Generate table rows HTML
            $table_html      = '';
            $pagination_html = '';

            if(!empty($feeds)) {
               $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
               $count_html = $this->cfzmonday_get_feeds_count();
                // Generate pagination HTML.
                $pagination_html = $this->generate_pagination_html($current_page, $total_pages, $total_feeds, $per_page);
            } else {
                $table_html = '<tr>
                    <td colspan="7">
                        <p>' . esc_html__( 'No feeds found.', 'centous-multi-form-connector-monday' ) . '</p>
                    </td>
                </tr>';
            }

            wp_send_json_success(
                array(
                    'html'       => $table_html,
                    'pagination' => $pagination_html,
                    'counter'    => $count_html,
                    'total'      => $total_feeds,
                    'message'    => esc_html__('Feed status update successfully.', 'centous-multi-form-connector-monday')
                )
            );
        } else {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Failed to update feed status.', 'centous-multi-form-connector-monday')
                )
            );
        }
    }

    /** Handle Filter feed AJAX request
     *
     * @since    1.0.0
     */
    public function filter_feeds() {
        check_ajax_referer('cf7monday_filter_feeds_nonce', 'nonce');

        // Check user capability
        if ( ! current_user_can('manage_options')) {
            wp_send_json_error(
                array(
                    'message' => esc_html__('You do not have permission to search feeds.', 'centous-multi-form-connector-monday')
                )
            );
        }

        // Get filter values
        $current_page    = 1;
        $per_page        = 10;
        $status_filter   = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'all';
        $feedTypesFilter = isset($_POST['feedTypesFilter']) ? sanitize_text_field(wp_unslash($_POST['feedTypesFilter'])) : '';

        // Get feeds data
        $feeds_data = cf7monday_get_feeds(
            array(
                'paged'       => $current_page,
                'per_page'    => $per_page,
                'status'      => $status_filter,
                'monday_module' => $feedTypesFilter,
            )
        );

        $feeds       = $feeds_data['feeds'];
        $total_feeds = $feeds_data['total'];
        $total_pages = $feeds_data['pages'];

        // Generate table rows HTML
        $table_html      = '';
        $pagination_html = '';

        if(!empty($feeds)) {
            $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
            // Generate pagination HTML
            $pagination_html = $this->generate_pagination_html($current_page, $total_pages, $total_feeds, $per_page);
        } else {
            $table_html = '<tr>
                <td colspan="7">
                    <p>' . esc_html__( 'No feeds found.', 'centous-multi-form-connector-monday' ) . '</p>
                </td>
            </tr>';
        }

        wp_send_json_success(
            array(
                'html'       => $table_html,
                'pagination' => $pagination_html,
                'total'      => $total_feeds,
            )
        );
    }

    /**
     * Handle search feeds AJAX request
     *
     * @since    1.0.0
     */
    public function search_feeds()
    {
        check_ajax_referer('cf7monday_search_feeds_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => esc_html__('You do not have permission to search feeds.', 'centous-multi-form-connector-monday')));
        }

        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Get filter values
        $current_page    = 1;
        $per_page        = 10;
        $status_filter   = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'all';
        $search_query    = isset($_POST['search_query']) ? sanitize_text_field(wp_unslash($_POST['search_query'])) : '';
        $feedTypesFilter = isset($_POST['feedTypesFilter']) ? sanitize_text_field(wp_unslash($_POST['feedTypesFilter'])) : '';

        // Get feeds data
        $feeds_data = cf7monday_get_feeds(
            array(
                'paged'          => $current_page,
                'per_page'       => $per_page,
                'status'         => $status_filter,
                'monday_module' => $feedTypesFilter,
                'search'         => $search_query,
            )
        );

        $feeds       = $feeds_data['feeds'];
        $total_feeds = $feeds_data['total'];
        $total_pages = $feeds_data['pages'];

        // Generate table rows HTML
        $table_html = '';
        $pagination_html = '';

        if (!empty($feeds)) {
            $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
        } else {
            $table_html .= '<tr><td colspan="7"><p>' . esc_html__('No feeds found.', 'centous-multi-form-connector-monday') . '</p></td></tr>';
        }

        // Generate pagination HTML
        if (!empty($feeds)) {
            // Generate pagination HTML
            $pagination_html = $this->generate_pagination_html($current_page, $total_pages, $total_feeds, $per_page);
        }
        wp_send_json_success(
            array(
                'html'       => $table_html,
                'pagination' => $pagination_html,
                'total'      => $total_feeds,
                'message'    => __('Feeds fetched successfully.', 'centous-multi-form-connector-monday'),
            )
        );
    }

    /**
     * BULK ACTION - Handle bulk action AJAX request
     *
     * @since    1.0.0
     */
    public function bulk_action_feed()
    {
        check_ajax_referer('cf7monday_bulk_action_nonce', 'nonce');

        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(
                array(
                    'message' => esc_html__( 'You do not have permission to perform bulk actions.', 'centous-multi-form-connector-monday')
                )
            );
        }

        // Get bulk action and feed IDs
        $bulk_action = isset($_POST['bulk_action']) ? sanitize_text_field(wp_unslash($_POST['bulk_action'])) : '';
        $feed_ids    = isset($_POST['feed_ids']) ? array_map('intval', (array) $_POST['feed_ids']) : array();

        if (empty($bulk_action) || empty($feed_ids)) {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Invalid request.', 'centous-multi-form-connector-monday')
                )
            );
        }

        // Load helpers
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

        // Handle bulk action
        if ('delete' === $bulk_action) {
            $deleted_count = 0;
            foreach ($feed_ids as $feed_id) {
                if ( cf7monday_delete_feed( $feed_id ) ) {
                    $deleted_count++;
                }
            }

            if ($deleted_count > 0) {
                // Get filter values
                $current_page    = 1;
                $per_page        = 10;

                // Get feeds data
                $feeds_data = cf7monday_get_feeds(
                    array(
                        'paged'       => $current_page,
                        'per_page'    => $per_page,
                    )
                );

                $feeds       = $feeds_data['feeds'];
                $total_feeds = $feeds_data['total'];
                $total_pages = $feeds_data['pages'];

                // Generate table rows HTML
                $table_html      = '';
                $pagination_html = '';
                $count_html = '';

                if(!empty($feeds)) {
                    $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
                    $count_html = $this->cfzmonday_get_feeds_count();
                    // Generate pagination HTML.
                    $pagination_html = $this->generate_pagination_html( $current_page, $total_pages, $total_feeds, $per_page );
                } else {
                    $table_html = '<tr>
                        <td colspan="7">
                            <p>' . esc_html__( 'No feeds found.', 'centous-multi-form-connector-monday' ) . '</p>
                        </td>
                    </tr>';
                }

                wp_send_json_success(
                    array(
                        'html'       => $table_html,
                        'pagination' => $pagination_html,
                        'total'      => $total_feeds,
                        'counter'    => $count_html,
                        /* translators: %d: Number of feeds deleted */
                        'message' => sprintf(esc_html__('%d feed(s) deleted successfully.', 'centous-multi-form-connector-monday'), $deleted_count),
                    )
                );
            } else {
                wp_send_json_error(
                    array(
                        'message' => esc_html__('Failed to delete feeds.', 'centous-multi-form-connector-monday')
                    )
                );
            }
        } else if ( 'active' === $bulk_action || 'inactive' === $bulk_action ) {
            $status_count = 0;
            foreach ( $feed_ids as $feed_id ) {
                if ( cf7monday_update_status_feed( $bulk_action, $feed_id ) ) {
                    $status_count++;
                }
            }

            if ( $status_count > 0) {
                // Get filter values
                $current_page    = 1;
                $per_page        = 10;

                // Get feeds data
                $feeds_data = cf7monday_get_feeds(
                    array(
                        'paged'       => $current_page,
                        'per_page'    => $per_page,
                    )
                );

                $feeds       = $feeds_data['feeds'];
                $total_feeds = $feeds_data['total'];
                $total_pages = $feeds_data['pages'];

                // Generate table rows HTML
                $table_html      = '';
                $pagination_html = '';

                if(!empty($feeds)) {
                    $table_html = $this->cfzmonday_get_feeds_updated_table( $feeds );
                    $count_html = $this->cfzmonday_get_feeds_count();
                    // Generate pagination HTML.
                    $pagination_html = $this->generate_pagination_html( $current_page, $total_pages, $total_feeds, $per_page );
                } else {
                    $table_html = '<tr>
                        <td colspan="7">
                            <p>' . esc_html__( 'No feeds found.', 'centous-multi-form-connector-monday' ) . '</p>
                        </td>
                    </tr>';
                }

                wp_send_json_success(
                    array(
                        'html'       => $table_html,
                        'pagination' => $pagination_html,
                        'counter'    => $count_html,
                        'total'      => $total_feeds,
                        /* translators: %d: Number of feeds update status */
                        'message' => sprintf( esc_html__('%d feed(s) update status successfully.', 'centous-multi-form-connector-monday'), $status_count ),
                    )
                );
            } else {
                wp_send_json_error(
                    array(
                        'message' => esc_html__('Failed to update status.', 'centous-multi-form-connector-monday')
                    )
                );
            }
        } else {
            wp_send_json_error(
                array(
                    'message' => esc_html__('Unknown bulk action.', 'centous-multi-form-connector-monday')
                )
            );
        }
    }

    /**
     * Get updated feeds table data.
     *
     * Processes and formats feed records before displaying
     * or returning them for admin use.
     *
     * @since 1.0.0
     *
     * @param array $feeds List of feed records.
     * @return array Modified feeds data.
     */
    public function cfzmonday_get_feeds_updated_table( $feeds ) {
        $table_html = '';
        foreach ($feeds as $feed) {
            $feed_url = add_query_arg(
                array(
                    'page'     => 'cf7monday-edit-feed',
                    'feed_id'  => (int) $feed->id,
                    '_wpnonce' => wp_create_nonce( 'cf7monday_edit_feed_nonce' ),
                ),
                admin_url( 'admin.php' )
            );
            if ($feed->status == 1) {
                $feed_status       = __( 'Active', 'centous-multi-form-connector-monday' );
                $feed_status_class = 'active';
            } else {
                $feed_status       = __( 'Inactive', 'centous-multi-form-connector-monday' );
                $feed_status_class = 'inactive';
            }
            $table_html .= '<tr class="feed-row" data-feed-id="' . esc_attr($feed->id) . '">';
            $table_html .= '<td><input type="checkbox" class="feed-checkbox" value="' . esc_attr($feed->id) . '"></td>';
            $table_html .= '<a href="' . esc_url($feed_url) . '" class="view-feed-btn">';
            $table_html .= '<td>' . esc_html( $feed->feed_name ) . '</td>';
            $table_html .= '</a>';
            $table_html .= '<td>' . esc_html( $feed->monday_module ) . '</a></td>';
            $form_type_label = __( 'CF7', 'centous-multi-form-connector-monday' );
            $badge_bg        = '#f0e8ff';
            $badge_color     = '#5c2d91';

            if ( isset( $feed->form_type ) && 'wpforms' === $feed->form_type ) {
                $form_type_label = __( 'WPForms', 'centous-multi-form-connector-monday' );
                $badge_bg        = '#e8f0ff';
                $badge_color     = '#0073aa';
            } elseif ( isset( $feed->form_type ) && 'elementor' === $feed->form_type ) {
                $form_type_label = __( 'Elementor', 'centous-multi-form-connector-monday' );
                $badge_bg        = '#fff3e8';
                $badge_color     = '#d63638';
            } elseif ( isset( $feed->form_type ) && 'formidable' === $feed->form_type ) {
                $form_type_label = __( 'Formidable', 'centous-multi-form-connector-monday' );
                $badge_bg        = '#e8fff0';
                $badge_color     = '#1a7a3a';
            }

            $table_html .= '<td><div>' . esc_html( cf7monday_get_form_name( $feed->form_id, isset( $feed->form_type ) ? $feed->form_type : '' ) ) . '<span style="margin-left: 8px; padding: 2px 8px; border-radius: 3px; font-size: 11px; background-color: ' . esc_attr( $badge_bg ) . '; color: ' . esc_attr( $badge_color ) . ';">' . esc_html( $form_type_label ) . '</span></div></td>';
            $table_html .= '<td><div class="tag-lable '.esc_attr($feed_status_class).'"><span>' . esc_html($feed_status) . '</span></div></td>';
            $table_html .= '<td>';
            $table_html .= '<p>';
            $table_html .= '<a href="' . esc_url($feed_url) . '" class="view-feed-btn" title="' . esc_attr__('Edit Feed', 'centous-multi-form-connector-monday') . '">';
            $table_html .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18.9991 4.05856C17.6653 2.64715 15.4943 2.64715 14.1606 4.05856L5.06764 13.6864C4.97669 13.7827 4.91633 13.8961 4.87468 14.0159C4.87213 14.024 4.86448 14.0294 4.86193 14.0375L3.04368 19.8145C2.94167 20.1377 3.02158 20.495 3.24939 20.7354C3.4109 20.9073 3.62851 21 3.85037 21C3.94048 21 4.03144 20.9847 4.11899 20.9532L9.57374 19.0269C9.58139 19.0242 9.58649 19.017 9.59329 19.0143C9.7072 18.9711 9.81431 18.9063 9.90526 18.81L18.9991 9.18303C20.3336 7.77072 20.3336 5.47087 18.9991 4.05856ZM12.9425 7.89313L13.5605 8.54753C13.5588 8.54933 13.5562 8.55023 13.5545 8.55203L7.48773 14.9754L6.87144 14.3228L12.9425 7.89313ZM5.1943 18.6768L6.0401 15.9889L7.73169 17.7802L5.1943 18.6768ZM9.30513 16.9008L8.68885 16.2482L14.7556 9.82482C14.7573 9.82302 14.7582 9.82032 14.7599 9.81852L15.377 10.472L9.30513 16.9008ZM17.7971 7.91024L16.5798 9.19923L14.1444 6.62034L15.3617 5.33135C16.0333 4.62024 17.1256 4.62114 17.7963 5.33135C18.4686 6.04246 18.4686 7.19913 17.7971 7.91024Z" fill="#646970"></path></svg>';
            $table_html .= '</a>';
            $table_html .= '<a href="javascript:void(0);" class="delete-feed-btn" data-feed-id="' . esc_attr($feed->id) . '" title="' . esc_attr__('Delete', 'centous-multi-form-connector-monday') . '">';
            $table_html .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20 6.21053H16V4.10526C16 3.54691 15.7893 3.01143 15.4142 2.61662C15.0391 2.2218 14.5304 2 14 2H10C9.46957 2 8.96086 2.2218 8.58579 2.61662C8.21071 3.01143 8 3.54691 8 4.10526V6.21053H4C3.73478 6.21053 3.48043 6.32143 3.29289 6.51884C3.10536 6.71624 3 6.98398 3 7.26316C3 7.54233 3.10536 7.81007 3.29289 8.00748C3.48043 8.20489 3.73478 8.31579 4 8.31579H5V19.8947C5 20.4531 5.21071 20.9886 5.58579 21.3834C5.96086 21.7782 6.46957 22 7 22H17C17.5304 22 18.0391 21.7782 18.4142 21.3834C18.7893 20.9886 19 20.4531 19 19.8947V8.31579H20C20.2652 8.31579 20.5196 8.20489 20.7071 8.00748C20.8946 7.81007 21 7.54233 21 7.26316C21 6.98398 20.8946 6.71624 20.7071 6.51884C20.5196 6.32143 20.2652 6.21053 20 6.21053ZM10 4.10526H14V6.21053H10V4.10526ZM17 19.8947H7V8.31579H17V19.8947Z" fill="#646970"></path><path d="M10 9.36842C9.73478 9.36842 9.48043 9.47932 9.29289 9.67673C9.10536 9.87414 9 10.1419 9 10.4211V17.7895C9 18.0686 9.10536 18.3364 9.29289 18.5338C9.48043 18.7312 9.73478 18.8421 10 18.8421C10.2652 18.8421 10.5196 18.7312 10.7071 18.5338C10.8946 18.3364 11 18.0686 11 17.7895V10.4211C11 10.1419 10.8946 9.87414 10.7071 9.67673C10.5196 9.47932 10.2652 9.36842 10 9.36842Z" fill="#646970"></path><path d="M14 9.36842C13.7348 9.36842 13.4804 9.47932 13.2929 9.67673C13.1054 9.87414 13 10.1419 13 10.4211V17.7895C13 18.0686 13.1054 18.3364 13.2929 18.5338C13.4804 18.7312 13.7348 18.8421 14 18.8421C14.2652 18.8421 14.5196 18.7312 14.7071 18.5338C14.8946 18.3364 15 18.0686 15 17.7895V10.4211C15 10.1419 14.8946 9.87414 14.7071 9.67673C14.5196 9.47932 14.2652 9.36842 14 9.36842Z" fill="#646970"></path></svg>';
            $table_html .= '</a>';
            $table_html .= '</p>';
            $table_html .= '</td>';
            $table_html .= '</tr>';
        }

        return $table_html;
    }

    /**
     * Generate pagination HTML
     *
     * @since    1.0.0
     */
    private function generate_pagination_html($current_page, $total_pages, $total_feeds, $per_page) {
        $pagination_html = '<div class="pagination-left">';
        $pagination_html .= '<p class="crm-total-items">' . __( 'Showing', 'centous-multi-form-connector-monday' ) . ' ';
        
        $from = (($current_page - 1) * $per_page) + 1;
        $to = min($current_page * $per_page, $total_feeds);
        
        $pagination_html .= '<span>' . intval($from) . '-' . intval($to) . '</span> of <span>' . intval($total_feeds) . '</span>';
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

    /**
     * Generate counter HTML
     *
     * @since    1.0.0
     */
    private function cfzmonday_get_feeds_count() {
        // Get status counts.
        global $wpdb;
        $table = $wpdb->prefix . 'cf7monday_feeds';

        $total_count    = cf7monday_get_count( $table );
        $active_count   = cf7monday_get_count( $table, 'status = 1' );
        $inactive_count = cf7monday_get_count( $table, 'status = 0' );
        $status_filter  = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'all'; // phpcs:ignore

        ob_start();

        $filters = [
            'all' => [
                'label'  => __( 'All', 'centous-multi-form-connector-monday' ),
                'status' => 'all',
                'count'  => $total_count,
                'active' => ( 'all' === $status_filter || '' === $status_filter ),
            ],
            'active' => [
                'label'  => __( 'Active', 'centous-multi-form-connector-monday' ),
                'status' => '1',
                'count'  => $active_count,
                'active' => ( '1' === $status_filter ),
            ],
            'inactive' => [
                'label'  => __( 'Inactive', 'centous-multi-form-connector-monday' ),
                'status' => '0',
                'count'  => $inactive_count,
                'active' => ( '0' === $status_filter ),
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
