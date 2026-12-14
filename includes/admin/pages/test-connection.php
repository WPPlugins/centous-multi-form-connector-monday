<?php
/**
 * Test Connections page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
	die;
}

/**
 * Test Connections page class
 */
class CF7MONDAY_TestConnectionPage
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
	private $page;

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
		$this->version = $version;
	}

	/**
	 * Render Test connections page
	 *
	 * @since    1.0.0
	 */
	public function render_page()
	{
		$is_connected = (int) get_option( 'cf7monday_connection_verified', 0 ); ?>
		<div class="card-wrap card-test-connections <?php if ( $is_connected ) { echo "connected-screen"; } ?>">
			<div class="title"><?php esc_html_e('Test Connection', 'centous-multi-form-connector-monday'); ?></div>
			<div class="subtitle">
				<?php esc_html_e('Connect your Monday account to send form entries to your CRM.', 'centous-multi-form-connector-monday');?>
			</div>
			<div class="divider"></div>
			<div class="test-connection-wrap">
				<a href="#" id="monday-test-connection" class="btn btn-primary"><?php esc_html_e('Test Connection', 'centous-multi-form-connector-monday'); ?></a>
				<div id="monday-message"></div>
			</div>
			<?php 
			if ( $is_connected ) { ?>
				<div class="already-connecttext"><?php echo esc_html__( 'You are already connected.', 'centous-multi-form-connector-monday' ); ?></div>
			<?php }else{ ?>
				<div class="footer text-center">
					<a href="<?php echo esc_url(admin_url('admin.php?page=cf7monday-feeds')); ?>" class="btn btn-secondary cf7monday-finish-setup"><?php esc_html_e('Finish Setup', 'centous-multi-form-connector-monday'); ?></a>				
				</div>
			<?php } ?>
		</div>
		<?php
	}
}
