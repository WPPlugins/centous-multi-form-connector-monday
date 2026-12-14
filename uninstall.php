<?php
/**
 * Plugin uninstall handler.
 *
 * Fired when the plugin is uninstalled via WordPress.
 * Responsible for optionally removing plugin data,
 * options, transients, and custom database tables.
 *
 * @package CF7MONDAY
 * @since 1.0
 */

// Exit if accessed directly or not via WordPress uninstall
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

/**
 * Retrieve plugin delete-data setting.
 *
 * Determines whether plugin data should be
 * removed on uninstall.
 *
 * @var array|null
 */
$cf7monday_settings = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}cf7monday_settings WHERE meta_key = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        'cf7monday_enable_plugin_data'
    ),
    ARRAY_A
);
/**
 * Whether plugin data should be deleted.
 *
 * yes - Delete data
 * no  - Keep data
 *
 * @var string
 */
$cf7monday_delete_data = ( is_array( $cf7monday_settings ) && isset( $cf7monday_settings['meta_value'] ) ) ? $cf7monday_settings['meta_value'] : 'no';

// Delete plugin data only if enabled.
if ( $cf7monday_delete_data == 'yes' ) {

    /**
	 * Delete plugin options
	 */
	delete_option( 'cf7monday_version' );
	delete_option( 'cf7monday_db_version' );
	delete_option( 'cf7monday_error_email' );
	delete_option( 'cf7monday_subdomain_name' );
	delete_option( 'cf7monday_user_id' );
	delete_option( 'cf7monday_user_email' );
	delete_option( 'cf7monday_connection_verified' );
	delete_option( 'cf7monday_account_name' );
	delete_option( 'cf7monday_client_id' );
	delete_option( 'cf7monday_client_secret' );
	delete_option( 'cf7monday_access_token' );
	delete_option( 'cf7monday_refresh_token' );
	delete_option( 'cf7monday_token_expiration' );
	delete_option( 'cf7monday_token_type' );
	delete_option( 'cf7monday_oauth_region' );
	delete_option( 'cf7monday_private_app_token' );
	delete_option( 'cf7monday_integration_method' );
	delete_option( 'cf7monday_selected_module' );
	delete_option( 'cf7monday_service' );
	delete_option( 'cf7monday_contacts_board_id' );
	delete_option( 'cf7monday_leads_board_id' );
	delete_option( 'cf7monday_deals_board_id' );
	/**
	 * Delete plugin transients
	 */
	delete_transient( 'cf7monday_deal_stages' );
	delete_transient( 'cf7monday_pipelines' );

	/**
	 * Delete custom database tables
	 */
	$cf7monday_logs_table     = esc_sql( $wpdb->prefix . 'cf7monday_logs' );
	$cf7monday_feeds_table    = esc_sql( $wpdb->prefix . 'cf7monday_feeds' );
	$cf7monday_settings_table = esc_sql( $wpdb->prefix . 'cf7monday_settings' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( 'DROP TABLE IF EXISTS `' . $cf7monday_logs_table . '`' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( 'DROP TABLE IF EXISTS `' . $cf7monday_feeds_table . '`' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$wpdb->query( 'DROP TABLE IF EXISTS `' . $cf7monday_settings_table . '`' );
}
