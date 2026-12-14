<?php
/**
 * Setup Wizard page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Setup Wizard page class
 */
class CF7MONDAY_SetupWizardPage {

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
	private $page;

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
	 * Render connections page
	 *
	 * @since    1.0.0
	 */
	public function render_page() {
		$step = isset($_GET['step']) ? absint($_GET['step']) : 1; // phpcs:ignore

        echo '<div class="cf7monday-setup">';

        switch ( $step ) {
            case 2:
                require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/connections-auth.php';
                $page = new CF7MONDAY_ConnectionAuthPage( $this->plugin_name, $this->version );
                $page->render_page();
                break;
            default:
                $this->render_welcome();
                break;
        }

        echo '</div>';
	}

	/**
	 * Render setup & configuration Wizard page
	 *
	 * @since    1.0.0
	 */
	private function render_welcome() {
		$client_id = get_option('cf7monday_client_id', '');
        if ( ! empty( $client_id ) && cf7monday_get_option( 'access_token' ) ) {
  			require_once CF7MONDAY_PLUGIN_DIR . 'includes/admin/pages/connections-auth.php';
            $page = new CF7MONDAY_ConnectionAuthPage( $this->plugin_name, $this->version );

            if ( isset( $_GET['step'] ) && '2' === $_GET['step'] ) { // phpcs:ignore
            	$page->render_page();
            } else {
            	$page->render_account_page();
            }
        } else {
	        ?>
	        <div class="monday-wrapper">
	            <div class="monday-header">
	                <img src="<?php echo esc_url( CF7MONDAY_PLUGIN_URL . 'assets/admin/images/monday-logo.png' ); ?>">
	                <h1><?php esc_html_e('CRM Integration', 'centous-multi-form-connector-monday'); ?></h1>
	            </div>

	            <div class="monday-divider"></div>

	            <div class="monday-title"><?php esc_html_e('Welcome to Monday CRM Integration', 'centous-multi-form-connector-monday'); ?></div>

	            <ol class="monday-features">
	                <li><?php esc_html_e('Sync WordPress forms to Monday CRM', 'centous-multi-form-connector-monday'); ?></li>
	                <li><?php esc_html_e('Reduce manual data entry', 'centous-multi-form-connector-monday'); ?></li>
	                <li><?php esc_html_e('Never miss a lead', 'centous-multi-form-connector-monday'); ?></li>
	                <li><?php esc_html_e('Easy setup process', 'centous-multi-form-connector-monday'); ?></li>
	            </ol>
	            <a href="<?php echo esc_url( add_query_arg( 'step', 2 ) ); ?>" class="btn-primary monday-button"><?php esc_html_e('Get Started', 'centous-multi-form-connector-monday'); ?></a>
	        </div>
	        <?php
	    }
    }
}
