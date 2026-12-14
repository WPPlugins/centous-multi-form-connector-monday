<?php
/**
 * Helper functions
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/core
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Sanitize email input
 *
 * @since    1.0.0
 * @param    string    $input    The input to sanitize.
 * @return   string    The sanitized email.
 */
function cf7monday_sanitize_email( $input ) {
	return sanitize_email( $input );
}

/**
 * Sanitize text field input
 *
 * @since    1.0.0
 * @param    string    $value    The input to sanitize.
 * @return   string    The sanitized email.
 */
function cf7monday_normalize_cf7_value( $value ) {
    if ( is_array( $value ) ) {
        return sanitize_text_field( reset( $value ) );
    }
    return sanitize_text_field( $value );
}

/**
 * Map a value to a valid enum key.
 *
 * Attempts to match a given value against a list of allowed
 * enum values by comparing both the internal key and
 * human-readable label (case-insensitive).
 *
 * @since 1.0.0
 *
 * @param string $value   Input value to map.
 * @param array  $allowed Allowed enum values in key => label format.
 * @return string Mapped enum key or original value if no match is found.
 */
function cf7monday_map_enum_value( $value, $allowed ) {
    $value = strtolower( trim( $value ) );

    foreach ( $allowed as $internal => $label ) {
        if ( $value === strtolower( $label ) || $value === strtolower( $internal ) ) {
            return $internal;
        }
    }

    return $value; // fallback (lets Monday return error if truly invalid)
}

/**
 * Check if a database table exists.
 *
 * @param string $table_name Full table name with prefix.
 * @return bool
 */
function cf7monday_table_exists( $table_name ) {
    global $wpdb;

    if ( empty( $table_name ) ) {
        return false;
    }

    $result = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

    return $result === $table_name;
}

/**
 * Get safe COUNT(*) from a table with optional WHERE condition.
 *
 * @param string $table  Full table name (with prefix)
 * @param string $where  SQL WHERE condition (without WHERE)
 * @return int
 */
function cf7monday_get_count( $table, $where_sql = '1=1', $where_args = [] ) {
    global $wpdb;

    // Whitelist allowed tables
    $allowed_tables = [
        $wpdb->prefix . 'cf7monday_logs',
        $wpdb->prefix . 'cf7monday_feeds',
    ];

    if ( ! in_array( $table, $allowed_tables, true ) ) {
        return 0;
    }

    if ( ! cf7monday_table_exists( $table ) ) {
        return 0;
    }

    $base_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

    if ( empty( $where_args ) ) {       
        return (int) $wpdb->get_var( $base_sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    }

    return (int) $wpdb->get_var( $wpdb->prepare( $base_sql, $where_args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
}



/**
 * Log message to database
 *
 * @since    1.0.0
 * @param    int       $form_id        The form ID.
 * @param    string    $status         The status (success, error, etc.).
 * @param    string    $message        The log message.
 * @param    int|null  $submission_id   The submission ID.
 * @param    string    $crm_type       The CRM type (Monday).
 * @return   int|false  The log ID or false on failure.
 */
function cf7monday_log($form_id, $feed_id, $request_data, $response_data, $monday_status, $status, $message, $source = 'cf7') {
    global $wpdb;
    $table = $wpdb->prefix . 'cf7monday_logs';
    $source = in_array( $source, array( 'cf7', 'wpforms', 'elementor', 'formidable' ), true ) ? $source : 'cf7';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    return $wpdb->insert(
        $table,
        [
            'form_id'           => $form_id,
            'feed_id'           => $feed_id,
            'request_data'      => wp_json_encode( $request_data ),
            'response_data'     => wp_json_encode( $response_data ),
            'monday_status'    => $monday_status,
            'status'            => $status,
			'source'            => $source,
            'message'           => $message,
			'monday_note'      => '',
			'monday_note_id'   => '',
			'monday_note_meta' => '',
            'created_at'        => current_time( 'mysql' ),
        ],
        ['%d', '%d',  '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s']
    );
}

/**
 * Get plugin option
 *
 * @since    1.0.0
 * @param    string    $key      The option key.
 * @param    mixed     $default  The default value if option doesn't exist.
 * @return   mixed     The option value.
 */
function cf7monday_get_option( $key, $default = false ) {
	return get_option( 'cf7monday_' . $key, $default );
}

/**
 * Update plugin option
 *
 * @since    1.0.0
 * @param    string    $key    The option key.
 * @param    mixed     $value  The option value.
 * @return   bool      True if option updated, false otherwise.
 */
function cf7monday_update_option( $key, $value ) {
	return update_option( 'cf7monday_' . $key, $value );
}

/**
 * Delete plugin option
 *
 * @since    1.0.0
 * @param    string    $key    The option key.
 * @return   bool      True if option deleted, false otherwise.
 */
function cf7monday_delete_option( $key ) {
	return delete_option( 'cf7monday_' . $key );
}

/**
 * Build monday.com GraphQL API request headers.
 *
 * monday.com expects the access token in the Authorization header
 * without a Bearer prefix, plus a pinned API-Version.
 *
 * @since 1.0.0
 *
 * @param string $access_token OAuth or API access token.
 * @return array<string, string>
 */
function cf7monday_get_api_headers( $access_token ) {
	$token = trim( (string) $access_token );
	if ( 0 === stripos( $token, 'Bearer ' ) ) {
		$token = trim( substr( $token, 7 ) );
	}

	return array(
		'Authorization' => $token,
		'Content-Type'  => 'application/json',
		'API-Version'   => '2025-10',
	);
}

/**
 * Encrypt a value
 *
 * @since    1.0.0
 * @param    string    $value    The value to encrypt.
 * @return   string    The encrypted value.
 */
function cf7monday_encrypt( $value ) {
	if ( empty( $value ) ) {
		return '';
	}

	if ( ! defined( 'AUTH_KEY' ) || ! defined( 'SECURE_AUTH_KEY' ) ) {
		return $value; // Return unencrypted if keys not available
	}

	$key = hash( 'sha256', AUTH_KEY );
	$iv  = substr( hash( 'sha256', SECURE_AUTH_KEY ), 0, 16 );

	return base64_encode(
		openssl_encrypt( $value, 'AES-256-CBC', $key, 0, $iv )
	);
}

/**
 * Decrypt a value
 *
 * @since    1.0.0
 * @param    string    $value    The encrypted value.
 * @return   string    The decrypted value.
 */
function cf7monday_decrypt( $value ) {
	if ( empty( $value ) ) {
		return '';
	}

	if ( ! defined( 'AUTH_KEY' ) || ! defined( 'SECURE_AUTH_KEY' ) ) {
		return $value; // Return as-is if keys not available
	}

	$key = hash( 'sha256', AUTH_KEY );
	$iv  = substr( hash( 'sha256', SECURE_AUTH_KEY ), 0, 16 );

	return openssl_decrypt(
		base64_decode( $value ),
		'AES-256-CBC',
		$key,
		0,
		$iv
	);
}

/**
 * Get all logs with optional filtering
 *
 * @since    1.0.0
 * @param    array    $args    Arguments for filtering and pagination.
 * @return   array    Array with logs and total count.
 */
function cf7monday_get_logs( $args = array() ) {
	global $wpdb;

	$table       = $wpdb->prefix . 'cf7monday_logs';
	$feeds_table = $wpdb->prefix . 'cf7monday_feeds';
	$posts_table = $wpdb->posts;

	$args = wp_parse_args( $args, array(
		'paged'     => 1,
		'per_page'  => 10,
		'status'    => 'all',
		'form_id'   => 0,
		'search'    => '',
		'orderby'   => 'created_at',
		'order'     => 'DESC',
		'dateRange' => '',
		'feed_id'   => 0,
	) );

	$status    = sanitize_text_field( $args['status'] );
	$form_id   = absint( $args['form_id'] );
	$feed_id   = absint( $args['feed_id'] );
	$search    = sanitize_text_field( $args['search'] );
	$dateRange = sanitize_text_field( $args['dateRange'] );
	$paged     = max( 1, absint( $args['paged'] ) );
	$per_page  = max( 1, absint( $args['per_page'] ) );
	$offset    = ( $paged - 1 ) * $per_page;

	$orderby_map = array(
		'created_at_DESC' => 'ORDER BY l.created_at DESC',
		'created_at_ASC'  => 'ORDER BY l.created_at ASC',
		'id_DESC'         => 'ORDER BY l.id DESC',
		'id_ASC'          => 'ORDER BY l.id ASC',
		'form_id_DESC'    => 'ORDER BY l.form_id DESC',
		'form_id_ASC'     => 'ORDER BY l.form_id ASC',
		'feed_id_DESC'    => 'ORDER BY l.feed_id DESC',
		'feed_id_ASC'     => 'ORDER BY l.feed_id ASC',
	);

	$allowed_orderby = array( 'created_at', 'id', 'form_id', 'feed_id' );
	$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
	$order           = ( 'ASC' === strtoupper( $args['order'] ) ) ? 'ASC' : 'DESC';
	$orderby_sql     = $orderby_map[ $orderby . '_' . $order ] ?? 'ORDER BY l.created_at DESC';

	// -------------------------
	// BUILD WHERE ONCE
	// -------------------------
	$where        = '';
	$where_values = array();

	if ( 'all' !== $status && '' !== $status ) {
		$where          .= ' AND l.monday_status = %s';
		$where_values[] = $status;
	}

	if ( $form_id ) {
		$where          .= ' AND l.form_id = %d';
		$where_values[] = $form_id;
	}

	if ( $feed_id ) {
		$where          .= ' AND l.feed_id = %d';
		$where_values[] = $feed_id;
	}

	if ( ! empty( $search ) ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		$where .= ' AND (
			l.id LIKE %s OR
			p.post_title LIKE %s OR
			f.feed_name LIKE %s OR
			l.message LIKE %s
		)';

		$where_values = array_merge( $where_values, array( $like, $like, $like, $like ) );
	}

	if ( ! empty( $dateRange ) ) {
		switch ( $dateRange ) {
			case 'today':
				$where          .= ' AND DATE(l.created_at) = %s';
				$where_values[] = gmdate( 'Y-m-d' );
				break;

			case 'yesterday':
				$where          .= ' AND DATE(l.created_at) = %s';
				$where_values[] = gmdate( 'Y-m-d', strtotime( '-1 day' ) );
				break;

			case 'last_week':
				$where          .= ' AND l.created_at >= %s';
				$where_values[] = gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) );
				break;

			case 'last_month':
				$where          .= ' AND YEAR(l.created_at) = %d AND MONTH(l.created_at) = %d';
				$where_values[] = (int) gmdate( 'Y', strtotime( '-1 month' ) );
				$where_values[] = (int) gmdate( 'n', strtotime( '-1 month' ) );
				break;
		}
	}

	// -------------------------
	// MAIN QUERY
	// -------------------------
	$logs = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->prepare( "SELECT l.*, f.feed_name, f.monday_module, p.post_title AS form_title FROM {$table} l LEFT JOIN {$feeds_table} f ON l.feed_id = f.id LEFT JOIN {$posts_table} p ON l.form_id = p.ID AND p.post_type = %s WHERE l.status = %d {$where} {$orderby_sql} LIMIT %d OFFSET %d", array_merge( array( 'wpcf7_contact_form', 0 ), $where_values, array( $per_page, $offset ) ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
	);

	// -------------------------
	// COUNT QUERY — reuses same $where and $where_values
	// -------------------------
	$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->prepare( "SELECT COUNT(*) FROM {$table} l LEFT JOIN {$feeds_table} f ON l.feed_id = f.id LEFT JOIN {$posts_table} p ON l.form_id = p.ID AND p.post_type = %s WHERE l.status = %d {$where}", array_merge( array( 'wpcf7_contact_form', 0 ), $where_values ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
	);

	return array(
		'logs'  => $logs,
		'total' => $total,
		'pages' => (int) ceil( $total / $per_page ),
	);
}

/**
 * Get a single log by ID
 *
 * @since    1.0.0
 * @param    int    $log_id    The log ID.
 * @return   object|null    Log object or null.
 */
function cf7monday_get_log( $log_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'cf7monday_logs';

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", intval( $log_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
}

/**
 * Delete a log by ID
 *
 * @since    1.0.0
 * @param    int    $log_id    The log ID.
 * @return   bool   True if deleted, false otherwise.
 */
function cf7monday_delete_log( $log_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'cf7monday_logs';

	$result = $wpdb->update( $table, array( 'status' => 1 ), array( 'id' => intval( $log_id ) ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

	return false !== $result;
}

/**
 * Delete multiple logs
 *
 * @since    1.0.0
 * @param    array    $log_ids    Array of log IDs.
 * @return   int|false    Number of rows deleted or false on error.
 */
function cf7monday_delete_logs( $log_ids ) {
	global $wpdb;
	$table = $wpdb->prefix . 'cf7monday_logs';

	if ( ! is_array( $log_ids ) || empty( $log_ids ) ) {
		return false;
	}

	$log_ids = array_map( 'intval', $log_ids );
	$ids_placeholder = implode( ',', array_fill( 0, count( $log_ids ), '%d' ) );

	$sql = "UPDATE $table SET status = 1 WHERE id IN ($ids_placeholder)";

	return $wpdb->query( $wpdb->prepare( $sql, $log_ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
}

/**
 * Get log statistics
 *
 * @since    1.0.0
 * @return   array    Array with statistics (total, success, failed).
 */
function cf7monday_get_log_stats() {
	global $wpdb;
	$table = $wpdb->prefix . 'cf7monday_logs';

	$total = intval( $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$success = intval( $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'success'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$failed = intval( $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status IN ('failed', 'error')" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

	return array(
		'total'   => $total,
		'success' => $success,
		'failed'  => $failed,
	);
}

/**
 * Update global Settings
 *
 * @since    1.0.0
 * @param    mixed $key   The meta key.
 * @param    mixed $value The meta value.
 */
function cf7monday_update_settings( $key, $value ) {
    global $wpdb;

    $table = $wpdb->prefix . 'cf7monday_settings';

    $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE meta_key = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
   
    if ( $exists ) {
        $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            $table,
            [
                'meta_value' => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                'updated_at' => current_time( 'mysql' ),
            ],
            [ 'meta_key' => $key ], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            [ '%s', '%s' ],
            [ '%s' ]
        );
    } else {
        $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            $table,
            [
                'meta_key'   => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'meta_value' => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' ),
            ],
            [ '%s', '%s', '%s', '%s' ]
        );
    }
}

/**
 * Global Settings
 *
 * @since    1.0.0
 * @param    mixed $key The meta key.
 * @param    mixed $default The default settings.
 */
function cf7monday_global_settings( $key, $default = '' ) {
    global $wpdb;

    $table = $wpdb->prefix . 'cf7monday_settings';

    $value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $table WHERE meta_key = %s", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

    return $value !== null ? $value : $default;
}

/**
 * Get Contact Form 7 forms
 *
 * @since    1.2.0
 * @return   array    Array of CF7 forms: [form_id => form_title]
 */
function cf7monday_get_cf7_forms() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return array();
	}

	$form_list = array();
	$forms = WPCF7_ContactForm::find( array(
		'posts_per_page' => -1
	));

	$form_list = array();
	if (! empty($forms)) {
		foreach ($forms as $form) {
			$form_list[$form->id()] = $form->title();
		}
	}

	return $form_list;
}
/**
 * Get WPForms forms
 *
 * @since    1.2.0
 * @return   array    Array of WPForms forms: [form_id => form_title]
 */
function cf7monday_get_wpforms_forms() {
	if ( ! class_exists( 'WPForms_Form_Handler' ) ) {
		return array();
	}

	$form_list = array();
	$forms = get_posts( array(
		'post_type'      => 'wpforms',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
	) );

	if ( ! empty( $forms ) ) {
		foreach ( $forms as $form ) {
			$form_list[ $form->ID ] = $form->post_title;
		}
	}

	return $form_list;
}

/**
 * Build a stable numeric identifier for Elementor forms.
 *
 * The feeds table uses bigint form IDs. Elementor form widgets use
 * alphanumeric IDs, so this helper converts post + widget identity into
 * a deterministic unsigned integer.
 *
 * @since 1.3.0
 *
 * @param int    $post_id   Post ID where widget exists.
 * @param string $widget_id Elementor widget ID.
 * @return int
 */
function cf7monday_get_elementor_form_identifier( $post_id, $widget_id ) {
	$post_id   = absint( $post_id );
	$widget_id = sanitize_key( (string) $widget_id );

	if ( empty( $post_id ) || empty( $widget_id ) ) {
		return 0;
	}

	return absint( sprintf( '%u', crc32( $post_id . '|' . $widget_id ) ) );
}

/**
 * Recursively collect Elementor form widgets from element data.
 *
 * @since 1.3.0
 *
 * @param array $elements Elementor elements tree.
 * @param array $forms    Collected forms (passed by reference).
 * @param int   $post_id  Post ID where form exists.
 * @return void
 */
function cf7monday_collect_elementor_form_widgets( $elements, &$forms, $post_id ) {
	if ( empty( $elements ) || ! is_array( $elements ) ) {
		return;
	}

	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) ) {
			continue;
		}

		if ( isset( $element['widgetType'] ) && 'form' === $element['widgetType'] ) {
			$widget_id = isset( $element['id'] ) ? sanitize_key( $element['id'] ) : '';
			$settings  = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();

			$form_name = ! empty( $settings['form_name'] ) ? sanitize_text_field( $settings['form_name'] ) : '';
			if ( empty( $form_name ) ) {
				$form_name = __( 'Elementor Form', 'centous-multi-form-connector-monday' );
			}

			$identifier = cf7monday_get_elementor_form_identifier( $post_id, $widget_id );
			if ( empty( $identifier ) ) {
				continue;
			}

			$post_title = get_the_title( $post_id );
			$label      = sprintf(
				/* translators: 1: Elementor form name, 2: Post title */
				__( '%1$s (%2$s)', 'centous-multi-form-connector-monday' ),
				$form_name,
				! empty( $post_title ) ? $post_title : __( 'Unknown Post', 'centous-multi-form-connector-monday' )
			);

			$form_fields = array();
			if ( ! empty( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) ) {
				foreach ( $settings['form_fields'] as $field ) {
					if ( ! is_array( $field ) ) {
						continue;
					}

					$field_name = '';
					if ( ! empty( $field['custom_id'] ) ) {
						$field_name = sanitize_key( $field['custom_id'] );
					} elseif ( ! empty( $field['_id'] ) ) {
						$field_name = sanitize_key( $field['_id'] );
					}

					if ( empty( $field_name ) ) {
						continue;
					}

					$field_label = ! empty( $field['field_label'] ) ? sanitize_text_field( $field['field_label'] ) : $field_name;

					$form_fields[] = array(
						'name'  => $field_name,
						'type'  => ! empty( $field['field_type'] ) ? sanitize_key( $field['field_type'] ) : 'text',
						'label' => $field_label,
					);
				}
			}

			$forms[ $identifier ] = array(
				'label'      => $label,
				'post_id'    => $post_id,
				'widget_id'  => $widget_id,
				'form_name'  => $form_name,
				'form_fields'=> $form_fields,
			);
		}

		if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
			cf7monday_collect_elementor_form_widgets( $element['elements'], $forms, $post_id );
		}
	}
}

/**
 * Get Elementor forms configured in Elementor content.
 *
 * @since 1.3.0
 *
 * @return array
 */
function cf7monday_get_elementor_forms_data() {
	static $forms_cache = null;

	if ( null !== $forms_cache ) {
		return $forms_cache;
	}

	$forms_cache = array();

	if ( ! did_action( 'elementor/loaded' ) ) {
		return $forms_cache;
	}

	global $wpdb;

	$post_ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->prepare(
			"SELECT DISTINCT p.ID
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
			WHERE pm.meta_key = %s
			AND p.post_status IN ('publish', 'private', 'draft')",
			'_elementor_data'
		)
	);

	if ( empty( $post_ids ) ) {
		return $forms_cache;
	}

	foreach ( $post_ids as $post_id ) {
		$raw_data = get_post_meta( $post_id, '_elementor_data', true );
		if ( empty( $raw_data ) || ! is_string( $raw_data ) ) {
			continue;
		}

		$elements = json_decode( $raw_data, true );
		if ( ! is_array( $elements ) ) {
			continue;
		}

		cf7monday_collect_elementor_form_widgets( $elements, $forms_cache, absint( $post_id ) );
	}

	return $forms_cache;
}

/**
 * Get Elementor forms for feed dropdown.
 *
 * @since 1.3.0
 *
 * @return array
 */
function cf7monday_get_elementor_forms() {
	$forms_data = cf7monday_get_elementor_forms_data();
	if ( empty( $forms_data ) ) {
		return array();
	}

	$form_list = array();
	foreach ( $forms_data as $identifier => $form ) {
		$form_list[ $identifier ] = isset( $form['label'] ) ? $form['label'] : __( 'Elementor Form', 'centous-multi-form-connector-monday' );
	}

	return $form_list;
}

/**
 * Check whether Formidable Forms is active.
 *
 * @since 1.1.3
 *
 * @return bool
 */
function cf7monday_is_formidable_active() {
	return class_exists( 'FrmForm' ) && class_exists( 'FrmEntry' ) && class_exists( 'FrmField' );
}

/**
 * Get Formidable Forms for admin dropdowns.
 *
 * @since 1.1.3
 *
 * @return array<int, string> Form ID => form title.
 */
function cf7monday_get_formidable_forms() {
	if ( ! cf7monday_is_formidable_active() ) {
		return array();
	}

	$forms     = array();
	$form_list = FrmForm::getAll(
		array(
			'is_template' => 0,
		),
		'name'
	);

	foreach ( $form_list as $form ) {
		if ( empty( $form->id ) ) {
			continue;
		}

		$forms[ absint( $form->id ) ] = ! empty( $form->name )
			? $form->name
			: 'Form #' . absint( $form->id );
	}

	return $forms;
}

/**
 * Get Formidable Forms fields for admin field mapping.
 *
 * @since 1.1.3
 *
 * @param int $form_id Formidable form ID.
 * @return array<int, array{name: string, type: string, label: string}>
 */
function cf7monday_get_formidable_field_list( $form_id ) {
	$fields  = array();
	$form_id = absint( $form_id );

	if ( ! $form_id || ! cf7monday_is_formidable_active() ) {
		return $fields;
	}

	$skip_types = array(
		'break',
		'divider',
		'end_divider',
		'html',
		'spacer',
		'heading',
		'captcha',
		'invisible',
		'credit_card',
		'form',
	);

	$form_fields = FrmField::getAll(
		array(
			'form_id' => $form_id,
		)
	);

	foreach ( $form_fields as $field ) {
		if ( empty( $field->type ) || in_array( $field->type, $skip_types, true ) ) {
			continue;
		}

		if ( ! empty( $field->field_key ) ) {
			$name = sanitize_key( $field->field_key );
		} elseif ( ! empty( $field->name ) ) {
			$name = sanitize_key( $field->name );
		} else {
			$name = 'field-' . absint( $field->id );
		}

		$label = ! empty( $field->name )
			? sanitize_text_field( $field->name )
			: ucfirst( str_replace( array( '-', '_' ), ' ', $name ) );

		$fields[] = array(
			'name'  => $name,
			'type'  => sanitize_key( $field->type ),
			'label' => $label,
		);
	}

	return $fields;
}
/**
 * Get the MONDAY feeds database table name.
 *
 * Returns the full database table name used to store
 * Contact Form 7 → MONDAY feed configurations.
 *
 * @since 1.0.0
 *
 * @return string Full database table name for MONDAY feeds.
 */
function cf7monday_get_feeds_table() {
    global $wpdb;
    return $wpdb->prefix . 'cf7monday_feeds';
}

/**
 * Insert feed data
 *
 * @since    1.0.0
 * @param    mixed $data The feed data.
 */
function cf7monday_create_feed( $data ) {
    global $wpdb;

    return $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        cf7monday_get_feeds_table(),
        [
            'form_id'      => absint( $data['form_id'] ),
            'user_id'      => absint( $data['user_id'] ),
            'feed_name'    => sanitize_text_field( $data['feed_name'] ),
            'monday_module'  => sanitize_text_field( $data['monday_module'] ),
            'fields_map'   => wp_json_encode( $data['fields_map'] ),
            'status'       => isset( $data['status'] ) ? (int) $data['status'] : 1,
            'in_trash'     => 0,
            'created_at'   => current_time( 'mysql' ),
            'updated_at'   => current_time( 'mysql' ),
        ],
        [ '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s' ]
    );
}

/**
 * Get feed data by feed ID
 *
 * @since    1.0.0
 * @param    int    $feed_id    The feed ID.
 */
function cf7monday_get_feed_by_id( $feed_id ) {
    global $wpdb;

    if ( empty( $feed_id ) ) {
        return;
    }

	$table = cf7monday_get_feeds_table();

    $feed = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->prepare(
            "SELECT * FROM %i WHERE id = %d",
            $table,
            $feed_id
        ),
        ARRAY_A
    );

    if ( ! $feed ) {
        return null;
    }

    // Decode fields_map JSON
    $feed['fields_map'] = ! empty( $feed['fields_map'] )
        ? json_decode( $feed['fields_map'], true )
        : [];

    return $feed;
}

/**
 * Get update feeds data by feed ID
 *
 * @since    1.0.0
 * @param    int    $id    The feed ID.
 * @param    mixed    $data    The feed data.
 */
function cf7monday_update_feed( $id, $data ) {
    global $wpdb;

    return $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        cf7monday_get_feeds_table(),
        [
            'form_id'     => absint( $data['form_id'] ),
            'user_id'     => absint( $data['user_id'] ),
            'feed_name'   => sanitize_text_field( $data['feed_name'] ),
            'monday_module' => sanitize_text_field( $data['monday_module'] ),
            'fields_map'  => wp_json_encode( $data['fields_map'] ),
            'status'       => isset( $data['status'] ) ? (int) $data['status'] : 1,
            'in_trash'     => 0,
            'updated_at'  => current_time( 'mysql' ),
        ],
        [ 'id' => absint( $id ) ],
        [ '%d','%d', '%s', '%s', '%s', '%d', '%d', '%s' ],
        [ '%d' ]
    );
}

/**
 * Status a feed by ID
 *
 * @since    1.0.0
 * @param    int    $feed_id    The feed ID.
 * @return   bool   True if update status, false otherwise.
 */
function cf7monday_update_status_feed( $feedAction, $feed_id ) {
	global $wpdb;
	$table = cf7monday_get_feeds_table();

	$status = 1;
	if ( 'inactive' == $feedAction ) {
		$status = 0;
	}

	$result = $wpdb->update( $table, array( 'status' => $status ), array( 'id' => intval( $feed_id ) ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching


	return false !== $result;
}

/**
 * Delete a feed by ID
 *
 * @since    1.0.0
 * @param    int    $feed_id    The feed ID.
 * @return   bool   True if deleted, false otherwise.
 */
function cf7monday_delete_feed( $feed_id ) {
	global $wpdb;
	$table = cf7monday_get_feeds_table();

	$feed_id = absint( $feed_id );

	$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$table,
		array( 'id' => $feed_id ),
		array( '%d' )
	);

	return false !== $result;
}

/**
 * Get active MONDAY feeds for a CF7 form
 *
 * @param int $form_id
 * @return array
 */
function cf7monday_get_form_feeds( $form_id, $form_type = '' ) {
    global $wpdb;

    $table = $wpdb->prefix . 'cf7monday_feeds';

    $allowed_types = array( 'cf7', 'wpforms', 'elementor', 'formidable' );
    $form_type     = in_array( $form_type, $allowed_types, true ) ? $form_type : '';


    if ( $form_type ) {
        $feeds = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT *
                 FROM %i
                 WHERE form_id = %d
                 AND status = %d
                 AND form_type = %s",
                $table,
                $form_id,
                1,
                $form_type
            ),
            ARRAY_A
        );
    } else {
        $feeds = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT *
                 FROM %i
                 WHERE form_id = %d
                 AND status = %d",
                $table,
                $form_id,
                1
            ),
            ARRAY_A
        );
    }

    // Backward compatibility: old feeds may not have form_type populated.
    if ( empty( $feeds ) && $form_type ) {
        $feeds = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT *
                 FROM %i
                 WHERE form_id = %d
                 AND status = %d",
                $table,
                $form_id,
                1
            ),
            ARRAY_A
        );
    }

    if ( empty( $feeds ) ) {
        return array();
    }

    // Normalize data
    foreach ( $feeds as &$feed ) {
        if ( is_string( $feed['fields_map'] ) ) {
            $decoded = json_decode( $feed['fields_map'], true );

            if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
                $feed['fields_map'] = $decoded;
            } else {
                $feed['fields_map'] = maybe_unserialize( $feed['fields_map'] );
            }
        }
    }

    return $feeds;
}
/**
 * Map CF7 fields to MONDAY fields
 */
function cf7monday_map_fields( $form_data, $fields_map ) {
    $mapped = [];
    if ( is_string( $fields_map ) ) {

        // Try unserialize first
        $unserialized = maybe_unserialize( $fields_map );

        if ( is_array( $unserialized ) ) {
            $fields_map = $unserialized;
        } else {
            // Try JSON decode
            $json_decoded = json_decode( $fields_map, true );

            if ( json_last_error() === JSON_ERROR_NONE && is_array( $json_decoded ) ) {
                $fields_map = $json_decoded;
            }
        }
    }

    // Final safety check
    if ( ! is_array( $fields_map ) || empty( $fields_map ) ) {
        return $mapped;
    }

    foreach ( $fields_map as $monday_field => $config ) {

        if ( ! is_array( $config ) || empty( $config['cf7_field'] ) ) {
            continue;
        }

        $cf7_field = $config['cf7_field'];

        if ( isset( $form_data[ $cf7_field ] ) && $form_data[ $cf7_field ] !== '' ) {
            $mapped[ $monday_field ] = $form_data[ $cf7_field ];
        }
    }

    return $mapped;
}
/**
 * Get record ID from MONDAY response data
 *
 * @since    1.0.0
 * @param    mixed    $response_data    The MONDAY API response data.
 * @return   string   Record ID.
 */
function cf7monday_get_record_id_from_response( $response ) {

    if ( empty( $response ) ) {
        return '';
    }

    if ( is_string( $response ) ) {
        $response = json_decode( $response, true );
    }

    if ( ! is_array( $response ) ) {
        return '';
    }

    // Your plugin wraps the Monday response inside another "data"
    if ( ! empty( $response['data']['data']['create_item']['id'] ) ) {
        return $response['data']['data']['create_item']['id'];
    }

    return '';
}

/**
 * Get MONDAY record URL
 *
 * @since    1.0.0
 * @param    mixed  $response_data The MONDAY API response data.
 * @return   string Record URL.
 */
function cf7monday_get_record_url_from_response( $response ) {

    if ( empty( $response ) ) {
        return '';
    }

    if ( is_string( $response ) ) {
        $response = json_decode( $response, true );
    }

    if ( ! is_array( $response ) ) {
        return '';
    }

    if ( empty( $response['data']['data']['create_item']['id'] ) ) {
        return '';
    }

    $item_id  = $response['data']['data']['create_item']['id'];
    $board_id = get_option('cf7monday_leads_board_id'); // change if module-based
    $account  = get_option('cf7monday_subdomain_name');   // your monday subdomain

    if ( empty($board_id) || empty($account) ) {
        return '';
    }

    return "https://{$account}.monday.com/boards/{$board_id}/pulses/{$item_id}";
}


/**
 * Get all Feeds with optional filtering
 *
 * @since    1.0.0
 * @param    array    $args    Arguments for filtering and pagination.
 * @return   array    Array with logs and total count.
 */
function cf7monday_get_feeds( $args = array() ) {
	global $wpdb;

	$table = $wpdb->prefix . 'cf7monday_feeds';
	$posts = $wpdb->posts;

	$args = wp_parse_args( $args, array(
		'paged'         => 1,
		'per_page'      => 10,
		'monday_module' => '',
		'status'        => 'all',
		'in_trash'      => '',
		'search'        => '',
		'orderby'       => 'created_at',
		'order'         => 'DESC',
		'dateRange'     => '',
		'form_id'       => 0,
	) );

	$status    = sanitize_text_field( $args['status'] );
	$in_trash  = sanitize_text_field( $args['in_trash'] );
	$module    = sanitize_text_field( $args['monday_module'] );
	$search    = sanitize_text_field( $args['search'] );
	$dateRange = sanitize_text_field( $args['dateRange'] );
	$paged     = max( 1, absint( $args['paged'] ) );
	$per_page  = max( 1, absint( $args['per_page'] ) );
	$offset    = ( $paged - 1 ) * $per_page;
	$form_id   = absint( $args['form_id'] );

	$orderby_map = array(
		'created_at_DESC' => 'ORDER BY f.created_at DESC',
		'created_at_ASC'  => 'ORDER BY f.created_at ASC',
		'updated_at_DESC' => 'ORDER BY f.updated_at DESC',
		'updated_at_ASC'  => 'ORDER BY f.updated_at ASC',
		'feed_name_DESC'  => 'ORDER BY f.feed_name DESC',
		'feed_name_ASC'   => 'ORDER BY f.feed_name ASC',
	);

	$allowed_orderby = array( 'created_at', 'updated_at', 'feed_name' );
	$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
	$order           = ( 'ASC' === strtoupper( $args['order'] ) ) ? 'ASC' : 'DESC';
	$orderby_sql     = $orderby_map[ $orderby . '_' . $order ] ?? 'ORDER BY f.created_at DESC';

	// -------------------------
	// BUILD WHERE ONCE
	// -------------------------
	$where        = '';
	$where_values = array();

	if ( 'all' !== $status ) {
		$where          .= ' AND f.status = %d';
		$where_values[] = absint( $status );
	}

	if ( '' !== $in_trash && 'all' !== $in_trash ) {
		$where .= ' AND f.in_trash = 0';
	}

	if ( $form_id ) {
		$where          .= ' AND f.form_id = %d';
		$where_values[] = $form_id;
	}

	if ( ! empty( $module ) ) {
		$where          .= ' AND f.monday_module = %s';
		$where_values[] = $module;
	}

	if ( ! empty( $search ) ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		$where .= ' AND (
			f.feed_name LIKE %s OR
			f.monday_module LIKE %s OR
			f.fields_map LIKE %s OR
			p.post_title LIKE %s
		)';

		$where_values = array_merge( $where_values, array( $like, $like, $like, $like ) );
	}

	if ( ! empty( $dateRange ) ) {
		switch ( $dateRange ) {
			case 'today':
				$where          .= ' AND DATE(f.created_at) = %s';
				$where_values[] = gmdate( 'Y-m-d' );
				break;

			case 'yesterday':
				$where          .= ' AND DATE(f.created_at) = %s';
				$where_values[] = gmdate( 'Y-m-d', strtotime( '-1 day' ) );
				break;

			case 'last_week':
				$where          .= ' AND f.created_at >= %s';
				$where_values[] = gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) );
				break;

			case 'last_month':
				$where          .= ' AND YEAR(f.created_at) = %d AND MONTH(f.created_at) = %d';
				$where_values[] = (int) gmdate( 'Y', strtotime( '-1 month' ) );
				$where_values[] = (int) gmdate( 'n', strtotime( '-1 month' ) );
				break;
		}
	}

	// -------------------------
	// MAIN QUERY.
	// -------------------------
	$feeds = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->prepare( "SELECT f.*, p.post_title AS form_name FROM {$table} f LEFT JOIN {$posts} p ON p.ID = f.form_id WHERE 1=1 {$where} {$orderby_sql} LIMIT %d OFFSET %d", array_merge( $where_values, array( $per_page, $offset ) ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
	);

	// -------------------------
	// COUNT QUERY.
	// -------------------------
	$count_query = "SELECT COUNT(*) FROM {$table} f LEFT JOIN {$posts} p ON p.ID = f.form_id WHERE 1=1 {$where}";

	if ( ! empty( $where_values ) ) {
		$total = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $count_query ), $where_values ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		);
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var( $count_query );
	}

	return array(
		'feeds' => $feeds,
		'total' => $total,
		'pages' => ceil( $total / $per_page ),
	);
}

/**
 * Get form name by form ID
 *
 * @since    1.0.0
 * @param    int    $form_id    The form ID.
 * @return   string    Form name.
 */
function cf7monday_get_form_name( $form_id, $form_type = '' ) {
	if (!$form_id) {
        return 'N/A';
    }

    $form_type = sanitize_key( (string) $form_type );

    if ( 'formidable' === $form_type && cf7monday_is_formidable_active() ) {
        $form = FrmForm::getOne( absint( $form_id ) );
        if ( $form && ! empty( $form->name ) ) {
            return $form->name;
        }
    }

    if ( 'wpforms' === $form_type ) {
        $wpform_post = get_post( absint( $form_id ) );
        if ( $wpform_post && 'wpforms' === $wpform_post->post_type && $wpform_post->post_title ) {
            return $wpform_post->post_title;
        }
    }
    $form_post = get_post(intval($form_id));
    if ($form_post && $form_post->post_title) {
        return $form_post->post_title;
    }

    // Fallback to CF7 function
    if (function_exists('wpcf7_get_contact_form')) {
        $form = wpcf7_get_contact_form(intval($form_id));
        if ($form && is_object($form) && method_exists($form, 'title')) {
            return $form->title();
        }
    }

    $elementor_forms = cf7monday_get_elementor_forms_data();
    if ( ! empty( $elementor_forms[ $form_id ]['label'] ) ) {
        return $elementor_forms[ $form_id ]['label'];
    }

    return 'N/A';
}
/**
 * Get feed meta by feed ID
 *
 * @since    1.0.0
 * @param    int    $feed_id    The feed ID.
 * @return   string    Feed meta.
 */
function cf7monday_get_feed_meta_by_id( $feed_id ) {
	global $wpdb;

	if ( empty( $feed_id ) ) {
		return null;
	}

	$table = $wpdb->prefix . 'cf7monday_feeds';

	return $wpdb->get_row( $wpdb->prepare( "SELECT feed_name, monday_module FROM %i WHERE id = %d", $table, $feed_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
}
/**
 * Get all feeds (id and name only)
 *
 * @since    1.0.0
 * @return   array    Array of feed objects with id and feed_name.
 */
function cf7monday_get_all_feeds() {
	global $wpdb;

	$table = $wpdb->prefix . 'cf7monday_feeds';

	return $wpdb->get_results( $wpdb->prepare( "SELECT id, feed_name FROM %i ORDER BY feed_name ASC", $table ), OBJECT ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

/**
 * Get module from feeds `cf7monday_feeds` table
 *
 * @since    1.0.0
 * @return   array    Array of feed objects with id and feed_name.
 */
function cf7monday_get_module_from_feeds() {
	global $wpdb;

	$table = $wpdb->prefix . 'cf7monday_feeds';

	$modules = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT monday_module FROM %i WHERE %d = %d", $table, 1, 1 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

	return $modules;
}

/**
 * Check if logging is enabled
 *
 * @since    1.0.0
 * @return   bool    True if logging is enabled, false otherwise.
 */
function cf7monday_is_logging_enabled() {
    global $wpdb;

    $table = $wpdb->prefix . 'cf7monday_settings';

    $value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $table WHERE meta_key = %s LIMIT 1", 'cf7monday_enable_logs' ) );  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

    return ( 'yes' === strtolower( (string) $value ) );
}
/**
 * Get log retention days
 *
 * @since    1.0.0
 * @return   int    Number of days to retain logs.
 */
function cf7monday_get_log_retention_days() {
    static $days = null;

    if ( null !== $days ) {
        return $days;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'cf7monday_settings';

    $value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $table WHERE meta_key = %s LIMIT 1", 'cf7monday_log_retention' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

    $days = intval( $value );
    return $days > 0 ? $days : 0;
}
/**
 * Apply log retention policy
 *
 * Marks logs as deleted if they exceed the retention period.
 *
 * @since    1.0.0
 */
function cf7monday_apply_log_retention() {
    global $wpdb;

    $days = cf7monday_get_log_retention_days();

    // If retention disabled, stop
    if ( $days <= 0 ) {
        return;
    }

    $table = $wpdb->prefix . 'cf7monday_logs';

    // Calculate cutoff date using WordPress time
    $cutoff = gmdate( 'Y-m-d H:i:s', time() - ( DAY_IN_SECONDS * $days ) );

    $wpdb->query( $wpdb->prepare( "UPDATE $table SET status = 1 WHERE status = 0 AND created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
}


/**
 * Get date format from settings or default
 *
 * @since    1.0.0
 * @return   string    Date format.
 */
function cf7monday_get_date_format() {
    static $format = null;

    if ( null !== $format ) {
        return $format;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'cf7monday_settings';

    $value = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM $table WHERE meta_key = %s LIMIT 1", 'cf7monday_date_format' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

    // Default fallback
    $format = ! empty( $value ) ? $value : 'm/d/Y';

    return $format;
}

/**
 * Get date format from settings or default
 *
 * @since    1.0.0
 * @return   string    Date format.
 */
function cf7monday_format_date( $datetime ) {
    if ( empty( $datetime ) ) {
        return '';
    }

    $format = cf7monday_get_date_format();
    $timestamp = strtotime( $datetime );

    return wp_date( $format, $timestamp );
}

/**
 * Get SQL date condition based on a date range.
 *
 * Generates a SQL WHERE clause fragment for filtering
 * records by predefined date ranges.
 *
 * @since 1.0.0
 *
 * @param string $dateRange Date range identifier.
 *                         Accepted values: today, yesterday,
 *                         last_week, last_month.
 * @return string SQL condition for date filtering.
 */
function cf7monday_get_date_sql( $dateRange ) {
	switch ( $dateRange ) {
		case 'today':
			return "DATE(l.created_at) = CURDATE()";

		case 'yesterday':
			return "DATE(l.created_at) = CURDATE() - INTERVAL 1 DAY";

		case 'last_week':
			return "l.created_at >= CURDATE() - INTERVAL 7 DAY";

		case 'last_month':
			return "YEAR(l.created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH)
			        AND MONTH(l.created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH)";

		default:
			return '1=1';
	}
}
