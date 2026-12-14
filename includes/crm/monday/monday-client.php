<?php
/**
 * Monday CRM Client
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/crm/monday
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Monday CRM Client class
 *
 * Implements Monday CRM integration.
 */
class CF7MONDAY_MondayClient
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
	 * Token manager instance
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      CF7MONDAY_TokenManager $token_manager The token manager instance.
	 */
	private $token_manager;

	/**
	 * Monday API endpoint
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $api_endpoint    The Monday API endpoint.
	 */
	private $api_endpoint = 'https://api.monday.com/v2/';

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

		require_once CF7MONDAY_PLUGIN_DIR . 'includes/crm/monday/token-manager.php';
		$this->token_manager = new CF7MONDAY_TokenManager( $plugin_name, $version );
	}

	/**
	 * Get available Monday objects (Contact, Company, Deal, etc.)
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public function get_modules() {

		// Get valid access token (auto refresh handled).
		$access_token = $this->token_manager->get_valid_access_token();

		if ( empty( $access_token ) ) {
			return [];
		}

		$modules = array(
			'contacts'  => __( 'Contacts', 'centous-multi-form-connector-monday' ),
			'leads' => __( 'Leads', 'centous-multi-form-connector-monday' ),
			'deals'     => __( 'Deals', 'centous-multi-form-connector-monday' ),
		);

		return $modules;
	}

	/**
	 * Get Monday object fields
	 *
	 * @since 1.0.0
	 * @param string $object_type contacts, companies, deals, etc.
	 * @return array
	 */
	public function get_fields( $object_type = 'contacts' ) {
		$access_token = $this->token_manager->get_valid_access_token();
		if ( empty( $access_token ) ) {
			return array();
		}

		$object_type = sanitize_key( $object_type );
		$board_map   = $this->get_board_id_map();

		// Detect (and create if needed) CRM boards when the selected module has no board ID yet.
		if ( empty( $board_map[ $object_type ] ) ) {
			$this->ensure_crm_boards();
			$board_map = $this->get_board_id_map();
		}

		if ( empty( $board_map[ $object_type ] ) ) {
			return array();
		}

		// Keep IDs as strings — monday board IDs can exceed 32-bit int range.
		$board_id = (string) $board_map[ $object_type ];
		$query    = array(
			'query'     => 'query ($board_id: [ID!]) {
				boards(ids: $board_id) {
					columns {
						id
						title
						type
						settings_str
					}
				}
			}',
			'variables' => array(
				'board_id' => array( $board_id ),
			),
		);

		$response = wp_remote_post(
			$this->api_endpoint,
			array(
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode( $query ),
				'timeout' => 30,
			)
		);
		$disallowed_fields_map = [
			// CONTACTS MODULE
			'contacts' => [
				'activities timeline',
				'accounts',
				'deals',
				'deals value',
				'title',
				'type',
				'priority',
				'monday doc',
			],

			// LEADS MODULE
			'leads' => [
				'status',
				'activities timeline',
				'create a contact',
				'lead source',
				'last interaction',
				'active sequences',
			],

			// DEALS MODULE
			'deals' => [
				'activities timeline',
				'stage',
				'owner',
				'contacts',
				'accounts',
				'close probability',
				'forecast value',
				'last interaction',
				'quotes & invoices',
			],
		];

		if ( is_wp_error( $response ) ) { 
			return []; 
		} 
		if ( wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return []; 
		} 
		$body = json_decode( wp_remote_retrieve_body( $response ), true ); 
		if ( empty( $body['data']['boards'][0]['columns'] ) ) { 
			return []; 
		} 
		$columns = $body['data']['boards'][0]['columns']; 
		$fields = []; 
		foreach ( $columns as $column ) {

			$title_lower = strtolower( trim( $column['title'] ) );

			// Skip system-generated column types
			if ( in_array( $column['type'], [ 'subtasks', 'creation_log', 'last_updated' ], true ) ) {
				continue;
			}

			// ✅ Skip disallowed fields for this module
			if ( ! empty( $disallowed_fields_map[ $object_type ] ) &&
				in_array( $title_lower, $disallowed_fields_map[ $object_type ], true ) ) {
				continue;
			}

			$is_required = false;

			// Required logic
			if ( $object_type === 'contacts' && $title_lower === 'email' ) {
				$is_required = true;
			}

			if ( $title_lower === 'name' || $title_lower === 'deal name' ) {
				$is_required = true;
			}

			$fields[] = [
				'name'     => $column['id'],
				'label'    => $column['title'],
				'type'     => $column['type'],
				'required' => $is_required,
			];
		}
		return $fields; 
	}

	/**
	 * Create or update a contact in Monday
	 *
	 * @since 1.0.0
	 * @param array $contact_data Contact properties
	 * @param string $email Contact email
	 * @return array
	 */
	public function sync_contact( $data ) {

		$board_id = get_option( 'cf7monday_contacts_board_id' );
		if ( ! $board_id ) return [ 'status' => 'failed', 'message' => 'Contacts board not set' ];

		$item_name = $data['name'] ?? $data['email'] ?? 'New Contact';

		return $this->create_item_in_board( $board_id, $item_name, $data );
	}

	/**
	 * Create or update a companies in Monday
	 *
	 * @since 1.0.0
	 * @param array $company_data Companies properties
	 * @return array
	 */
	public function sync_lead( $data ) {

		$board_id = get_option( 'cf7monday_leads_board_id' );
		if ( ! $board_id ) return [ 'status' => 'failed', 'message' => 'Leads board not set' ];

		$item_name = $data['name'] ?? $data['email'] ?? 'New Lead';

		return $this->create_item_in_board( $board_id, $item_name, $data );
	}

	/**
	 * Create or update a deals in Monday
	 *
	 * @since 1.0.0
	 * @param array $deal_data Deal properties
	 * @return array
	 */
	public function sync_deal( $data ) {

		$board_id = get_option( 'cf7monday_deals_board_id' );
		if ( ! $board_id ) return [ 'status' => 'failed', 'message' => 'Deals board not set' ];

		$item_name = $data['name'] ?? 'New Deal';

		return $this->create_item_in_board( $board_id, $item_name, $data );
	}
	/**
	 * Create an item in a Monday board
	 *
	 * @since 1.0.0
	 * @param int $board_id The Monday board ID.
	 * @param string $item_name The name of the item to create.
	 * @param array $column_values Key-value pairs of column IDs and their values.
	 * @return array
	 */
	private function create_item_in_board( $board_id, $item_name, $column_values = [] ) {

		$access_token = $this->token_manager->get_valid_access_token();

		if ( empty( $access_token ) || empty( $board_id ) ) {
			return [ 'status' => 'failed', 'message' => 'Missing board or token' ];
		}
		$formatted_values = [];

		foreach ( $column_values as $column_id => $value ) {
			$column_key = strtolower( (string) $column_id );

			if ( false !== strpos( $column_key, 'email' ) ) {
				$formatted_values[ $column_id ] = array(
					'email' => $value,
					'text'  => $value,
				);
			} elseif ( false !== strpos( $column_key, 'phone' ) ) {
				$clean_number                   = preg_replace( '/[^0-9+]/', '', (string) $value );
				$formatted_values[ $column_id ] = array(
					'phone' => $clean_number,
					'text'  => $clean_number,
				);
			} elseif ( 'long_text4' === $column_id || false !== strpos( $column_key, 'long_text' ) ) {
				$formatted_values[ $column_id ] = array(
					'text' => $value,
				);
			} else {
				$formatted_values[ $column_id ] = $value;
			}
		}
		$query = [
			'query' => 'mutation ($board_id: ID!, $item_name: String!, $column_values: JSON!) {
				create_item(board_id: $board_id, item_name: $item_name, column_values: $column_values) {
					id
				}
			}',
			'variables' => [
				'board_id' => (string) $board_id,
				'item_name' => $item_name,
				'column_values' => wp_json_encode( $formatted_values )
			]
		];

		$response = wp_remote_post(
			$this->api_endpoint,
			array(
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode( $query ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return [ 'status' => 'failed', 'message' => $response->get_error_message() ];
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );

		$body = json_decode( $raw_body, true );

		if ( ! empty( $body['data']['create_item']['id'] ) ) {
			return [ 'status' => 'success', 'message' => 'Item created in Monday', 'data' => $body ];
		}

		$error_message = $body['errors'][0]['message'] ?? 'Monday API error';
		return [ 'status' => 'failed', 'message' => $error_message, 'data' => $body ];
	}

	/**
	 * Stored board ID options keyed by module.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string>
	 */
	private function get_board_id_map() {
		return array(
			'contacts' => (string) get_option( 'cf7monday_contacts_board_id', '' ),
			'leads'    => (string) get_option( 'cf7monday_leads_board_id', '' ),
			'deals'    => (string) get_option( 'cf7monday_deals_board_id', '' ),
		);
	}

	/**
	 * Persist detected/created board IDs.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, string|null> $detected Board IDs keyed by module.
	 * @return void
	 */
	private function store_board_ids( $detected ) {
		if ( ! empty( $detected['contacts'] ) ) {
			update_option( 'cf7monday_contacts_board_id', (string) $detected['contacts'] );
		}
		if ( ! empty( $detected['leads'] ) ) {
			update_option( 'cf7monday_leads_board_id', (string) $detected['leads'] );
		}
		if ( ! empty( $detected['deals'] ) ) {
			update_option( 'cf7monday_deals_board_id', (string) $detected['deals'] );
		}
	}

	/**
	 * Detect CRM boards and create any that are missing.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string|null>
	 */
	public function ensure_crm_boards() {
		$detected = $this->detect_crm_boards();

		foreach ( array( 'contacts', 'leads', 'deals' ) as $module ) {
			if ( ! empty( $detected[ $module ] ) ) {
				continue;
			}

			$created = $this->create_crm_board( $module );
			if ( ! empty( $created ) ) {
				$detected[ $module ] = $created;
			}
		}

		$this->store_board_ids( $detected );

		return $detected;
	}

	/**
	 * Detect and store Contacts / Leads / Deals board IDs from the connected account.
	 *
	 * @since 1.0.0
	 *
	 * @return array<string, string|null> Detected board IDs keyed by module.
	 */
	public function detect_crm_boards() {
		$access_token = $this->token_manager->get_valid_access_token();
		$detected     = array(
			'contacts' => null,
			'leads'    => null,
			'deals'    => null,
		);

		if ( empty( $access_token ) ) {
			return $detected;
		}

		$query = array(
			'query' => '{
				boards(limit: 100, state: active, hierarchy_types: [classic, multi_level]) {
					id
					name
					type
					object_type_unique_key
					columns {
						id
						title
						type
					}
				}
			}',
		);

		$response = wp_remote_post(
			$this->api_endpoint,
			array(
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode( $query ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $detected;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['data']['boards'] ) || ! is_array( $body['data']['boards'] ) ) {
			return $detected;
		}

		$name_map = array(
			'contacts' => array( 'contacts', 'contact' ),
			'leads'    => array( 'leads', 'lead' ),
			'deals'    => array( 'deals', 'deal', 'sales' ),
		);

		// Pass 1: exact board name match.
		foreach ( $body['data']['boards'] as $board ) {
			if ( empty( $board['id'] ) || empty( $board['name'] ) ) {
				continue;
			}
			if ( isset( $board['type'] ) && 'document' === $board['type'] ) {
				continue;
			}

			$name = strtolower( trim( $board['name'] ) );
			foreach ( $name_map as $module => $needles ) {
				if ( ! empty( $detected[ $module ] ) ) {
					continue;
				}
				if ( in_array( $name, $needles, true ) ) {
					$detected[ $module ] = (string) $board['id'];
				}
			}
		}

		// Pass 2: object_type_unique_key / column signatures / fuzzy name.
		foreach ( $body['data']['boards'] as $board ) {
			if ( empty( $board['id'] ) || empty( $board['name'] ) ) {
				continue;
			}
			if ( isset( $board['type'] ) && 'document' === $board['type'] ) {
				continue;
			}

			$board_id = (string) $board['id'];
			$name     = strtolower( trim( $board['name'] ) );
			$otuk     = isset( $board['object_type_unique_key'] ) ? strtolower( (string) $board['object_type_unique_key'] ) : '';
			$col_ids  = array();

			if ( ! empty( $board['columns'] ) && is_array( $board['columns'] ) ) {
				foreach ( $board['columns'] as $column ) {
					if ( ! empty( $column['id'] ) ) {
						$col_ids[] = strtolower( (string) $column['id'] );
					}
				}
			}

			$module = '';
			if ( false !== strpos( $otuk, 'contact' ) || in_array( 'contact_email', $col_ids, true ) ) {
				$module = 'contacts';
			} elseif ( false !== strpos( $otuk, 'lead' ) || in_array( 'lead_email', $col_ids, true ) ) {
				$module = 'leads';
			} elseif ( false !== strpos( $otuk, 'deal' ) || in_array( 'deal_value', $col_ids, true ) || in_array( 'deal_owner', $col_ids, true ) ) {
				$module = 'deals';
			} else {
				foreach ( $name_map as $candidate => $needles ) {
					if ( ! empty( $detected[ $candidate ] ) ) {
						continue;
					}
					foreach ( $needles as $needle ) {
						if ( $name === $needle || 0 === strpos( $name, $needle . ' ' ) || false !== strpos( $name, ' ' . $needle ) ) {
							$module = $candidate;
							break 2;
						}
					}
				}
			}

			if ( $module && empty( $detected[ $module ] ) ) {
				$detected[ $module ] = $board_id;
			}
		}

		$this->store_board_ids( $detected );

		return $detected;
	}

	/**
	 * Create a Contacts / Leads / Deals board with common mappable columns.
	 *
	 * @since 1.0.0
	 *
	 * @param string $module contacts|leads|deals.
	 * @return string|null New board ID.
	 */
	private function create_crm_board( $module ) {
		$access_token = $this->token_manager->get_valid_access_token();
		if ( empty( $access_token ) ) {
			return null;
		}

		$definitions = array(
			'contacts' => array(
				'name'    => 'Contacts',
				'columns' => array(
					array( 'title' => 'Email', 'type' => 'email' ),
					array( 'title' => 'Phone', 'type' => 'phone' ),
					array( 'title' => 'Company', 'type' => 'text' ),
				),
			),
			'leads'    => array(
				'name'    => 'Leads',
				'columns' => array(
					array( 'title' => 'Email', 'type' => 'email' ),
					array( 'title' => 'Phone', 'type' => 'phone' ),
					array( 'title' => 'Company', 'type' => 'text' ),
				),
			),
			'deals'    => array(
				'name'    => 'Deals',
				'columns' => array(
					array( 'title' => 'Deal value', 'type' => 'numbers' ),
					array( 'title' => 'Close date', 'type' => 'date' ),
				),
			),
		);

		if ( empty( $definitions[ $module ] ) ) {
			return null;
		}

		$def      = $definitions[ $module ];
		$response = wp_remote_post(
			$this->api_endpoint,
			array(
				'headers' => cf7monday_get_api_headers( $access_token ),
				'body'    => wp_json_encode(
					array(
						'query'     => 'mutation ($board_name: String!) {
							create_board(board_name: $board_name, board_kind: public, empty: true) {
								id
							}
						}',
						'variables' => array(
							'board_name' => $def['name'],
						),
					)
				),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body     = json_decode( wp_remote_retrieve_body( $response ), true );
		$board_id = isset( $body['data']['create_board']['id'] ) ? (string) $body['data']['create_board']['id'] : '';

		if ( '' === $board_id ) {
			return null;
		}

		foreach ( $def['columns'] as $column ) {
			wp_remote_post(
				$this->api_endpoint,
				array(
					'headers' => cf7monday_get_api_headers( $access_token ),
					'body'    => wp_json_encode(
						array(
							'query'     => 'mutation ($board_id: ID!, $title: String!, $column_type: ColumnType!) {
								create_column(board_id: $board_id, title: $title, column_type: $column_type) {
									id
								}
							}',
							'variables' => array(
								'board_id'    => $board_id,
								'title'       => $column['title'],
								'column_type' => $column['type'],
							),
						)
					),
					'timeout' => 30,
				)
			);
		}

		update_option( 'cf7monday_' . $module . '_board_id', $board_id );

		return $board_id;
	}

}
