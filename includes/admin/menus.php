<?php
/**
 * Admin menu functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Admin menu class
 */
class CF7MONDAY_Menus {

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
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register admin menu pages
	 *
	 * @since    1.0.0
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'Monday CRM Connect', 'centous-multi-form-connector-monday' ),
			__( 'Monday CRM Connect', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday',
			array( $this, 'render_main_page' ),
			'dashicons-admin-generic',
			30
		);

		add_submenu_page(
			'cf7monday',
			__( 'Test Connection', 'centous-multi-form-connector-monday' ),
			__( 'Test Connection', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-test-connections',
			array( $this, 'render_testconnections_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'Feeds', 'centous-multi-form-connector-monday' ),
			__( 'Feeds', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-feeds',
			array( $this, 'render_feeds_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'Add Feed', 'centous-multi-form-connector-monday' ),
			__( 'Add Feed', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-add-feed',
			array( $this, 'render_add_feed_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'Edit Feed', 'centous-multi-form-connector-monday' ),
			__( 'Edit Feed', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-edit-feed',
			array( $this, 'render_edit_feed_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'Logs', 'centous-multi-form-connector-monday' ),
			__( 'Logs', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-logs',
			array( $this, 'render_logs_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'View Log', 'centous-multi-form-connector-monday' ),
			__( 'View Log', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-view-log',
			array( $this, 'render_view_log_page' )
		);

		add_submenu_page(
			'cf7monday',
			__( 'Settings', 'centous-multi-form-connector-monday' ),
			__( 'Settings', 'centous-multi-form-connector-monday' ),
			'manage_options',
			'cf7monday-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Hide CF7 Monday submenu pages.
	 */
	public function hide_details_page() {

		$parent_slug = 'cf7monday';

		$hidden_pages = array(
			'cf7monday-add-feed',
			'cf7monday-edit-feed',
			'cf7monday-view-log',
		);

		foreach ( $hidden_pages as $submenu_slug ) {
			remove_submenu_page( $parent_slug, $submenu_slug );
		}
	}

	/**
	 * Render main setup wizard page
	 *
	 * @since    1.0.0
	 */
	public function render_main_page() {
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/setup-wizard.php';
		$page = new CF7MONDAY_SetupWizardPage( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render test connection page
	 *
	 * @since    1.0.0
	 */
	public function render_testconnections_page(){
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/test-connection.php';
		$page = new CF7MONDAY_TestConnectionPage( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render field mapping page
	 *
	 * @since    1.0.0
	 */
	public function render_feeds_page() {
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/feeds-page.php';
		$page = new CF7MONDAY_FeedsPage( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render add feed page.
	 *
	 * @since    1.0.0
	 */
	public function render_add_feed_page(){
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/add-feed.php';
		$page = new CF7MONDAY_AddFeed( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render edit feed page.
	 *
	 * @since    1.0.0
	 */
	public function render_edit_feed_page(){
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/edit-feed.php';
		$page = new CF7MONDAY_EditFeed( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render logs page
	 *
	 * @since    1.0.0
	 */
	public function render_logs_page() {
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/logs-page.php';
		$page = new CF7MONDAY_LogsPage( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render view log page.
	 *
	 * @since    1.0.0
	 */
	public function render_view_log_page() {
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/view-log.php';
		$page = new CF7MONDAY_ViewLogPage( $this->plugin_name, $this->version );
		$page->render_page();
	}

	/**
	 * Render settings page.
	 *
	 * @since    1.0.0
	 */
	public function render_settings_page() {
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/settings/settings-page.php';
		$page = new CF7MONDAY_SettingsPage( $this->plugin_name, $this->version );
		$page->render_page();
	}
}
