<?php
/**
 * Fired during plugin activation
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/core
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 */
class CF7MONDAY_Activator
{
    /**
     * Increment when database schema changes.
     *
     * @since 1.1.3
     */
    const DB_VERSION = '1.1.3';

    /**
     * Run plugin activation tasks.
     *
     * @since 1.0.0
     */
    public static function activate()
    {
        self::maybe_update_tables();
        self::set_default_options();
    }

    /**
     * Ensure database tables and columns exist on activation and plugin updates.
     *
     * @since 1.1.3
     */
    public static function maybe_update_tables()
    {
        global $wpdb;

        $installed_version = get_option( 'cf7monday_db_version', '0' );
        $needs_full_update = version_compare( (string) $installed_version, self::DB_VERSION, '<' );

        $feeds_table = $wpdb->prefix . 'cf7monday_feeds';
        $like_table  = $wpdb->esc_like( $feeds_table );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like_table ) );

        if ( $feeds_table !== $table_exists ) {
            self::create_tables();
            update_option( 'cf7monday_db_version', self::DB_VERSION );
            return;
        }

        self::create_tables();
        self::ensure_logs_table_columns();
        self::ensure_feeds_table_columns();
        self::migrate_feeds_form_type();

        if ( $needs_full_update ) {
            update_option( 'cf7monday_db_version', self::DB_VERSION );
        }
    }

    /**
     * Create database tables
     *
     * @since    1.0.0
     */
    private static function create_tables()
    {
        global $wpdb;

        $charset_collate       = $wpdb->get_charset_collate();
        $table_logs            = $wpdb->prefix . 'cf7monday_logs';
        $table_feeds           = $wpdb->prefix . 'cf7monday_feeds';
        $table_global_settings = $wpdb->prefix . 'cf7monday_settings';

		// dbDelta requires "CREATE TABLE" (no IF NOT EXISTS) and two spaces before PRIMARY KEY.
        $sql_logs = "CREATE TABLE $table_logs (
			id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id bigint(20) NOT NULL,
			feed_id bigint(20) NOT NULL,
            request_data longtext,
            response_data longtext,
			monday_status varchar(50) NOT NULL,
            source varchar(50) NOT NULL,
			message text,
            status tinyint(1) NOT NULL,
            monday_note longtext,
            monday_note_id VARCHAR(50) DEFAULT NULL,
            monday_note_meta VARCHAR(500) DEFAULT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
            KEY form_id (form_id),
			KEY feed_id (feed_id)
		) $charset_collate;";

        $sql_feeds = "CREATE TABLE $table_feeds (
			id bigint(20) NOT NULL AUTO_INCREMENT,
            form_id bigint(20) NOT NULL,
            form_type varchar(20) NOT NULL DEFAULT 'cf7',
			user_id bigint(20) NOT NULL,
            feed_name varchar(200) NOT NULL,
			monday_module varchar(200) NOT NULL,
            fields_map longtext NOT NULL,
            status tinyint(1) NOT NULL,
            in_trash tinyint(1) NOT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";

        $sql_settings = "CREATE TABLE $table_global_settings (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            meta_key varchar(100) NOT NULL,
            meta_value varchar(500) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY meta_key (meta_key)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        dbDelta($sql_logs);
        dbDelta($sql_feeds);
        dbDelta($sql_settings);
    }

    /**
     * Add missing logs table columns on legacy installs.
     *
     * @since 1.1.3
     */
    private static function ensure_logs_table_columns()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cf7monday_logs';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $columns = $wpdb->get_col( "DESCRIBE {$table}", 0 );

        if ( empty( $columns ) ) {
            return;
        }

        if ( ! in_array( 'source', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( $wpdb->prepare( "ALTER TABLE {$table} ADD COLUMN source varchar(50) NOT NULL DEFAULT %s AFTER monday_status", 'cf7' ) );
        }

        if ( ! in_array( 'monday_note', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( "ALTER TABLE {$table} ADD COLUMN monday_note longtext NULL AFTER status" );
        }

        if ( ! in_array( 'monday_note_id', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( "ALTER TABLE {$table} ADD COLUMN monday_note_id VARCHAR(50) DEFAULT NULL AFTER monday_note" );
        }

        if ( ! in_array( 'monday_note_meta', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( "ALTER TABLE {$table} ADD COLUMN monday_note_meta VARCHAR(500) DEFAULT NULL AFTER monday_note_id" );
        }

        if ( ! in_array( 'updated_at', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( "ALTER TABLE {$table} ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP AFTER created_at" );
        }
    }

    /**
     * Add missing feeds table columns on legacy installs.
     *
     * @since 1.1.3
     */
    private static function ensure_feeds_table_columns()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cf7monday_feeds';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $columns = $wpdb->get_col( "DESCRIBE {$table}", 0 );

        if ( empty( $columns ) ) {
            return;
        }

        if ( ! in_array( 'form_type', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( $wpdb->prepare( "ALTER TABLE {$table} ADD COLUMN form_type varchar(20) NOT NULL DEFAULT %s AFTER form_id", 'cf7' ) );
        }

        if ( ! in_array( 'in_trash', $columns, true ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query( $wpdb->prepare( "ALTER TABLE {$table} ADD COLUMN in_trash tinyint(1) NOT NULL DEFAULT %d AFTER status", 0 ) );
        }
    }

    /**
     * Migrate existing feeds to set form_type = 'cf7' for backward compatibility
     *
     * @since    1.2.0
     */
    private static function migrate_feeds_form_type()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'cf7monday_feeds';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET form_type = %s WHERE form_type IS NULL OR form_type = %s", 'cf7', '' ) );
    }

    /**
     * Set default options
     *
     * @since    1.0.0
     */
    private static function set_default_options()
    {
		$version = defined( 'CF7MONDAY_VERSION' ) ? CF7MONDAY_VERSION : self::DB_VERSION;

        $defaults = array(
            'cf7monday_version' => $version,
        );

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
        if ( function_exists( 'cf7monday_update_settings' ) ) {
            cf7monday_update_settings( 'cf7monday_enable_logs', 'yes' );
        }
    }
}
