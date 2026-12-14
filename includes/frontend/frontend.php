<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/frontend
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 */
class CF7MONDAY_Frontend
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
     * @param    string    $plugin_name       The name of the plugin.
     * @param    string    $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;

        $this->load_frontend_hooks();
    }

    /**
     * Load frontend hooks
     *
     * @since    1.0.0
     */
    private function load_frontend_hooks()
    {
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/cf7/cf7-hooks.php';
        $cf7_hooks = new CF7MONDAY_CF7Hooks($this->plugin_name, $this->version);
        $cf7_hooks->register_hooks();

        require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/wpforms/wpforms-hooks.php';
        $wpforms_hooks = new CF7MONDAY_WPFormsHooks( $this->plugin_name, $this->version );
        $wpforms_hooks->register_hooks();

        /*
         * Register Elementor Pro forms hook.
         *
         * Safe to register even when Elementor Pro is inactive because:
         * - the action callback is only executed when Elementor fires it
         * - our callback performs its own runtime checks before processing
         */
        require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/elementor/elementor-hooks.php';
        $elementor_hooks = new CF7MONDAY_ElementorHooks( $this->plugin_name, $this->version );
        $elementor_hooks->register_hooks();

        // Formidable loads later than this plugin; register on init when available.
        add_action( 'init', array( $this, 'register_formidable_hooks' ), 20 );
    }

    /**
     * Register Formidable Forms hooks after Formidable is loaded.
     *
     * @since 1.1.3
     *
     * @return void
     */
    public function register_formidable_hooks() {
        static $registered = false;

        if ( $registered || ! function_exists( 'cf7monday_is_formidable_active' ) || ! cf7monday_is_formidable_active() ) {
            return;
        }

        $registered = true;

        require_once CF7MONDAY_PLUGIN_DIR . 'includes/frontend/forms/formidable/formidable-hooks.php';
        $formidable_hooks = new CF7MONDAY_FormidableHooks( $this->plugin_name, $this->version );
        $formidable_hooks->register_hooks();
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_styles()
    {}

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function enqueue_scripts()
    {
    }
}
