<?php
/**
 * The core plugin class that bootstraps everything
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/core
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 */
class CF7MONDAY_Plugin {

	/**
	 * The single instance of the class.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      CF7MONDAY_Plugin    $instance    The single instance of the class.
	 */
	protected static $instance = null;

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      CF7MONDAY_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	private function __construct() {
		$this->plugin_name = 'centous-multi-form-connector-monday';
		$this->version     = CF7MONDAY_VERSION;

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_frontend_hooks();
	}

	/**
	 * Get the singleton instance of this class.
	 *
	 * @since    1.0.0
	 * @return   CF7MONDAY_Plugin    The singleton instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {
		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/loader.php';

		/**
		 * Helper functions
		 */
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/helpers.php';

		/**
		 * OAuth REST API handler
		 */
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/oauth-rest-handler.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing
		 * side of the site.
		 */
		require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/frontend.php';
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new CF7MONDAY_Admin( $this->get_plugin_name(), $this->get_version() );

		if ( ! is_admin() ) {
			return;
		}

		$this->loader = new CF7MONDAY_Loader();

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_filter( 'admin_body_class', $plugin_admin, 'admin_body_class' );

		$this->loader->run();
	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_frontend_hooks() {
		$plugin_frontend = new CF7MONDAY_Frontend( $this->get_plugin_name(), $this->get_version() );

		if ( ! isset( $this->loader ) ) {
			$this->loader = new CF7MONDAY_Loader();
		}

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_frontend, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_frontend, 'enqueue_scripts' );

		// Register REST API endpoint for OAuth callback
		$oauth_rest_handler = new CF7MONDAY_OAuth_REST_Handler();
		$this->loader->add_action( 'rest_api_init', $oauth_rest_handler, 'register_routes' );

		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    CF7MONDAY_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
