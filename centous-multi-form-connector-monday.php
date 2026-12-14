<?php
/**
 * Plugin Name: Centous Integration for Contact Forms and Monday
 * Plugin URI: https://centousplugins.com/
 * Description: Integration plugin for Contact Form 7, WPForms, Elementor, and Formidable Forms with Monday CRM.
 * Version: 1.0.0
 * Author: Centous
 * Author URI: https://profiles.wordpress.org/centous/
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: centous-multi-form-connector-monday
 * Domain Path: /languages
 *
 * @package CF7MONDAY
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 */
define( 'CF7MONDAY_VERSION', '1.0.0' );

/**
 * Plugin directory path.
 */
define( 'CF7MONDAY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'CF7MONDAY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'CF7MONDAY_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

if ( ! defined( 'CF7MONDAY_REQUIRED_WP_VERSION' ) ) {
	define( 'CF7MONDAY_REQUIRED_WP_VERSION', '6.8' );
}

/**
 * Ensures the site meets the minimum required WordPress version.
 */
function cf7monday_check_wp_version() {
	if ( version_compare( get_bloginfo( 'version' ), CF7MONDAY_REQUIRED_WP_VERSION, '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'This plugin requires WordPress version 6.8 or higher.', 'centous-multi-form-connector-monday' ),
			esc_html__( 'Plugin Activation Error', 'centous-multi-form-connector-monday' ),
			array( 'back_link' => true )
		);
	}
}
add_action( 'admin_init', 'cf7monday_check_wp_version' );

/**
 * The code that runs during plugin activation.
 */
function cf7monday_activate() {
	require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/activator.php';
	CF7MONDAY_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function cf7monday_deactivate() {
	require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/deactivator.php';
	CF7MONDAY_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'cf7monday_activate' );
register_deactivation_hook( __FILE__, 'cf7monday_deactivate' );

/**
 * Update database tables for existing installs.
 */
function cf7monday_maybe_update_tables() {
	require_once CF7MONDAY_PLUGIN_DIR . 'includes/core/activator.php';
	CF7MONDAY_Activator::maybe_update_tables();
}
add_action( 'plugins_loaded', 'cf7monday_maybe_update_tables', 5 );

/**
 * Begins execution of the plugin.
 */
require CF7MONDAY_PLUGIN_DIR . 'includes/core/plugin.php';
CF7MONDAY_Plugin::get_instance();
