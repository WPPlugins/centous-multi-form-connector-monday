<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 */
class CF7MONDAY_Admin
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

        // AJAX handlers must register for admin-ajax.php requests.
        $this->register_ajax_handlers();

        if (is_admin()) {
            $this->load_admin_menus();
        }
    }

    /**
     * Load admin menus.
     *
     * @since    1.0.0
     */
    private function load_admin_menus()
    {
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/menus.php';
        $menus = new CF7MONDAY_Menus($this->plugin_name, $this->version);
        add_action('admin_menu', array($menus, 'add_admin_menu'));
        add_action('admin_head', array($menus, 'hide_details_page'));
    }

    /**
     * Register AJAX handlers
     *
     * @since    1.0.0
     */
    private function register_ajax_handlers()
    {

       // Verify connection AJAX
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/verify-connection.php';
        $verify_connection = new CF7MONDAY_VerifyConnection($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_verify_connection', array( $verify_connection, 'handle_ajax' ) );

        // Disconnection AJAX
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/disconnection.php';
        $diconnection = new CF7MONDAY_Disconnection($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_disconnection', array( $diconnection, 'handle_disconnection_ajax' ) );

        // Test connection AJAX
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/test-connection.php';
        $test_connection = new CF7MONDAY_TestConnection($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_test_connection', array( $test_connection, 'handle_test_connection_ajax' ) );

        // Logs Actions AJAX - Handles: view, delete, search, resend, bulk actions, date filter
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/log-actions.php';
        $log_actions = new CF7MONDAY_LogActions($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_view_log', array($log_actions, 'view_log'));
        add_action('wp_ajax_cf7monday_delete_log', array($log_actions, 'delete_log'));
        add_action('wp_ajax_cf7monday_search_logs', array($log_actions, 'search_logs'));
        add_action('wp_ajax_cf7monday_resend_submission', array($log_actions, 'resend_submission'));
        add_action('wp_ajax_cf7monday_bulk_action', array($log_actions, 'bulk_action'));  

        // Send Monday notes Ajax
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/monday-notes.php';
        $notes_actions = new CF7MONDAY_SendNotes($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_send_notes', array($notes_actions, 'send_notes'));
        add_action('wp_ajax_cf7monday_delete_note', array($notes_actions, 'delete_notes_ajax'));
        

        // Feeds Actions AJAX - Handles: view, delete, search, resend, bulk actions
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/feeds-actions.php';
        $feed_actions = new CF7MONDAY_FeedActions($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_filter_feeds', array($feed_actions, 'filter_feeds'));
        add_action('wp_ajax_cf7monday_search_feeds', array($feed_actions, 'search_feeds'));
        add_action('wp_ajax_cf7monday_delete_feed', array($feed_actions, 'delete_feed'));
        add_action('wp_ajax_cf7monday_bulk_action_feed', array($feed_actions, 'bulk_action_feed'));
        add_action('wp_ajax_cf7monday_feed_status_update', array($feed_actions, 'feed_status_update'));

        // Form Fields AJAX
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/form-fields.php';
        $form_fields = new CF7MONDAY_FormFields($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_cf7Fields', array($form_fields, 'handle_ajax'));

        // Save New Feeds AJAX
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/ajax/feeds-save.php';
        $save_feeds = new CF7MONDAY_SaveFeeds($this->plugin_name, $this->version);
        add_action('wp_ajax_cf7monday_save_feed', array($save_feeds, 'handle_ajax'));
        add_action('wp_ajax_cf7monday_get_fields', array($save_feeds, 'cf7monday_ajax_get_fields'));
        add_action( 'admin_init', 'cf7monday_apply_log_retention' );

    }

	/**
	 * Whether the current admin screen belongs to this plugin.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook Current admin page hook.
	 * @return bool
	 */
	private function is_plugin_admin_screen( $hook = '' ) {
		$pages = array(
			'cf7monday',
			'cf7monday-test-connections',
			'cf7monday-feeds',
			'cf7monday-logs',
			'cf7monday-settings',
			'cf7monday-view-log',
			'cf7monday-add-feed',
			'cf7monday-edit-feed',
		);

		if ( 'toplevel_page_cf7monday' === $hook ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return in_array( $page, $pages, true );
	}

	/**
	 * Add a scoped body class on plugin admin screens only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $classes Existing admin body classes.
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		if ( $this->is_plugin_admin_screen() ) {
			$classes .= ' cf7monday-admin';
		}

		return $classes;
	}

    /**
     * Register the stylesheets for the admin area.
     *
     * @since    1.0.0
     */
    public function enqueue_styles($hook)
    {
        if ( $this->is_plugin_admin_screen( $hook ) ) {
            wp_enqueue_style(
                'cf7monday-admin-style',
                CF7MONDAY_PLUGIN_URL . 'assets/admin/css/style.css',
                array(),
                $this->version,
                'all'
            );
        }
    }

    /**
     * Enqueue admin area scripts.
     *
     * Registers and enqueues JavaScript files
     * required for the plugin admin pages.
     *
     * @since 1.0
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_scripts( $hook )
    {
        if ( $this->is_plugin_admin_screen( $hook ) ) {
            wp_enqueue_script(
                'cf7monday-script',
                CF7MONDAY_PLUGIN_URL . 'assets/admin/js/script.js',
                array( 'jquery' ),
                $this->version,
                true
            );

            wp_enqueue_script(
                'cf7monday-connection',
                CF7MONDAY_PLUGIN_URL . 'assets/admin/js/connection.js',
                array( 'jquery', 'cf7monday-script' ),
                $this->version,
                true
            );

            // Enqueue logs script only on logs page
            if ( isset( $_GET['page'] ) && in_array( $_GET['page'], [ 'cf7monday-logs', 'cf7monday-view-log' ], true ) ) { // phpcs:ignore
                wp_enqueue_script(
                    'cf7monday-logs',
                    CF7MONDAY_PLUGIN_URL . 'assets/admin/js/logs.js',
                    array( 'jquery','cf7monday-script' ),
                    $this->version,
                    true
                );
            }

            // Enqueue feeds script only on feeds
            if ( isset( $_GET['page'] ) && in_array( $_GET['page'], [ 'cf7monday-feeds', 'cf7monday-add-feed', 'cf7monday-edit-feed' ], true ) ) { // phpcs:ignore
                wp_enqueue_script(
                    'cf7monday-feeds',
                    CF7MONDAY_PLUGIN_URL . 'assets/admin/js/feeds.js',
                    array( 'jquery','cf7monday-script' ),
                    $this->version,
                    true
                );
            }

            require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/notices.php';
            require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/edit-feed.php';
            $edit_feed_context = CF7MONDAY_EditFeed::get_edit_feed_context();
            wp_localize_script(
                'cf7monday-script',
                'cf7mondayData',
                [
                    'ajax_url'          => admin_url( 'admin-ajax.php' ),
                    'admin_url'         => admin_url( 'admin.php' ),
                    'nonce'             => wp_create_nonce( 'cf7monday_verify_connection' ),
                    'nonce_save_feeds'  => wp_create_nonce( 'cf7monday_save_feeds_nonce' ),
                    'nonce_form_fields' => wp_create_nonce( 'cf7monday_form_fields_nonce' ),
                    
                    'cf7monday_delete_log_nonce'      => wp_create_nonce( 'cf7monday_delete_log_nonce' ),
                    'cf7monday_resend_submission_nonce' => wp_create_nonce( 'cf7monday_resend_submission_nonce' ),
                    'cf7monday_search_logs_nonce'     => wp_create_nonce( 'cf7monday_search_logs_nonce' ),
                    'cf7monday_date_filter_nonce'     => wp_create_nonce( 'cf7monday_date_filter_nonce' ),
                    'cf7monday_bulk_action_nonce'     => wp_create_nonce( 'cf7monday_bulk_action_nonce' ),
                    'cf7monday_view_log_nonce'        => wp_create_nonce( 'cf7monday_view_log_nonce' ),

                    'cf7monday_update_status_feed_nonce' => wp_create_nonce( 'cf7monday_update_status_feed_nonce' ),
                    'cf7monday_delete_feed_nonce'      => wp_create_nonce( 'cf7monday_delete_feed_nonce' ),
                    'cf7monday_search_feeds_nonce'     => wp_create_nonce( 'cf7monday_search_feeds_nonce' ),
                    'cf7monday_datefilter_feeds_nonce' => wp_create_nonce( 'cf7monday_datefilter_feeds_nonce' ),
                    'cf7monday_view_feed_nonce'        => wp_create_nonce( 'cf7monday_view_feed_nonce' ),
                    'cf7monday_filter_feeds_nonce'     => wp_create_nonce( 'cf7monday_filter_feeds_nonce' ),
                    
                    'siteUrl'          => home_url(),
                    'rest_oauth_url'   => rest_url( 'cf7monday/v1/oauth-callback' ),
                    'base_url'    => trailingslashit( CF7MONDAY_PLUGIN_URL ),
                    'plugin_url'  => trailingslashit( CF7MONDAY_PLUGIN_URL ),
                    'cf7_version' => file_exists( WP_PLUGIN_DIR . '/contact-form-7/wp-contact-form-7.php' )
                        ? get_plugin_data( WP_PLUGIN_DIR . '/contact-form-7/wp-contact-form-7.php' )['Version']
                        : '',
                    'i18n'        => CF7MONDAY_Notices::cf7monday_messages_localize_script(),
                    'fields_map'  => $edit_feed_context['fields_map'],
                    'saved_form_id'   => $edit_feed_context['form_id'],
                    'saved_form_type' => $edit_feed_context['form_type'],
                    'is_edit_feed'    => isset( $_GET['page'] ) && 'cf7monday-edit-feed' === $_GET['page'], // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                ],  
            );
        }
    }
}
