<?php
/**
 * Connections page functionality
 *
 * @package    CF7MONDAY
 * @subpackage CF7MONDAY/includes/admin/pages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
	die;
}

/**
 * Connections page class
 */
class CF7MONDAY_ConnectionAuthPage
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
	 * @param    string    $plugin_name       The name of this plugin.
	 * @param    string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Handle form submission
	 *
	 * @since    1.0.0
	 */
	private function handle_form_submission()
	{
		if (isset($_POST['save']) && isset($_POST['monday_accounts_settings_nonce'])) {

			$nonce = sanitize_text_field( wp_unslash( $_POST['monday_accounts_settings_nonce'] ) );
            if (! wp_verify_nonce( $nonce, 'save_monday_accounts_settings')) {
                return;
            }

			if (!current_user_can('manage_options')) {
				return;
			}

			// Save account name.
			if (isset($_POST['monday-account-name'])) {
				update_option('cf7monday_account_name', sanitize_text_field(wp_unslash($_POST['monday-account-name'])));
			}

			// Save error email.
			if (isset($_POST['monday_error_email'])) {
				$raw_emails = sanitize_text_field( wp_unslash( $_POST['monday_error_email'] ) );


				// Split by comma
				$emails = array_map('trim', explode(',', $raw_emails));
				// Validate emails
				$valid_emails = array();

				foreach ($emails as $email) {
					if (is_email($email)) {
						$valid_emails[] = cf7monday_sanitize_email($email);
					}
				}

				// Remove duplicates
				$valid_emails = array_unique($valid_emails);

				// Save as comma-separated string
				update_option(
					'cf7monday_error_email',
					$valid_emails
				);
			}

			add_settings_error(
				'cf7monday_settings',
				'cf7monday_settings_saved',
				__('Settings saved successfully.', 'centous-multi-form-connector-monday'),
				'success'
			);
		}
	}

	/**
	 * Render connections page for initally
	 *
	 * @since    1.0.0
	 */
	public function render_page()
	{
		// Get saved values
		$account_name  = get_option('cf7monday_account_name', esc_html__( 'Monday Account', 'centous-multi-form-connector-monday' ) );
		$client_id     = cf7monday_decrypt(get_option('cf7monday_client_id', ''));
		$client_secret = cf7monday_decrypt(get_option('cf7monday_client_secret', '')); // Added this line to retrieve client secret

		$error_email = get_option('cf7monday_error_email', '');
		$error_email = ( ! empty( $error_email ) && is_array( $error_email ) ) ? implode(',', $error_email ) : '';
		?>
		<div class="card-wrap">
			<div class="title">
				<?php esc_html_e('Connect Your Monday Account', 'centous-multi-form-connector-monday'); ?>
			</div>
			<div class="subtitle">
				<?php esc_html_e('Connect your Monday account to send form entries to your CRM.', 'centous-multi-form-connector-monday'); ?>
			</div>
			<div class="subtitle description"><?php esc_html_e('If you dont have a Monday account, you can', 'centous-multi-form-connector-monday'); ?> <a href="https://www.Monday.com/" target="_blank"><?php esc_html_e('sign up for one here', 'centous-multi-form-connector-monday'); ?></a>.</div>
			<div class="divider"></div>
			<?php settings_errors('cf7monday_settings'); ?>
			<div id="monday-message"></div>
			<form id="monday-accounts-form" method="post" action="">
				<?php wp_nonce_field('save_monday_accounts_settings', 'monday_accounts_settings_nonce'); ?>
				<div class="form-row">
					<label
						for="monday-account-name"><?php esc_html_e('Account Name', 'centous-multi-form-connector-monday'); ?></label>
					<div class="field-wrap">
						<input type="text" id="monday-account-name" name="monday-account-name" class="regular-text"
							value="<?php echo esc_attr($account_name); ?>" autocomplete="off">
						<small class="monday-validation-msg"></small>
					</div>
				</div>

				<div class="form-row">
					<label for="monday-integration-method"><?php esc_html_e('Integration Method', 'centous-multi-form-connector-monday'); ?></label>
					<div class="field-wrap">
						<div class="radio-group">
						  <label class="custom-radio">
						    <input type="radio" name="auth_type" value="oauth" checked="" readonly>
						    <span class="radio-mark"></span>
						    <span class="radio-text"><?php esc_html_e('OAuth 2.0', 'centous-multi-form-connector-monday'); ?></span>
						  </label>
						</div>
					</div>
				</div>
				<div class="monday-oauth-fields">
					<div class="form-row">
						<label for="monday-client-id" class="required"><?php esc_html_e('Client ID', 'centous-multi-form-connector-monday'); ?></label>
						<div class="field-wrap">
							<div class="form-field-wrap">
								<input type="password"
									id="monday-client-id"
									name="monday-client-id"
									class="regular-text"
									value="<?php echo esc_attr($client_id); ?>"
									placeholder="<?php echo esc_attr( $client_id ? $client_id : __( 'Client ID', 'centous-multi-form-connector-monday' ) ); ?>"
									autocomplete="off">
								<button type="button"
									class="btn btn-secondary inline-btn monday-client-id-show-btn"
									title="<?php esc_attr_e('Show Key', 'centous-multi-form-connector-monday'); ?>">
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path>
										<path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path>
									</svg>
								</button>
							</div>
								<small class="monday-validation-msg"></small>
						</div>
					</div>

					<div class="form-row">
						<label for="monday-client-secret" class="required"><?php esc_html_e('Client Secret', 'centous-multi-form-connector-monday'); ?></label>
						<div class="field-wrap">
							<div class="form-field-wrap">
								<input type="password"
									id="monday-client-secret"
									name="monday-client-secret"
									class="regular-text"
									value="<?php echo esc_attr($client_secret); ?>"
				                   	placeholder="<?php echo esc_attr( $client_secret ? $client_secret : __( 'Client Secret', 'centous-multi-form-connector-monday' ) ); ?>"
									autocomplete="off">
								<button type="button"
									class="btn btn-secondary inline-btn  monday-client-secret-show-btn"
									title="<?php esc_attr_e('Show Key', 'centous-multi-form-connector-monday'); ?>">
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path>
										<path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path>
									</svg>
								</button>
							</div>
							<small class="monday-validation-msg"></small>
						</div>
					</div>
					<div class="help-text">
						<ol>
							<li><?php esc_html_e('Log in to the Monday Portal: ', 'centous-multi-form-connector-monday'); ?> <a href="https://auth.monday.com/users/sign_up_new?developer=true" target="_blank"><?php esc_html_e('here', 'centous-multi-form-connector-monday'); ?></a></li>
							<li><?php esc_html_e('Click your profile icon in the top-right corner, then select Developer to open the Developer Portal.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Click “Create App” to create a new app and enter the required details.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Go to OAuth & Permissions, enable OAuth, and add the Redirect URL.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Select the required OAuth scopes, save the app, and copy the Client ID and Client Secret from the General Settings tab.', 'centous-multi-form-connector-monday'); ?></li>
						</ol>
					</div>
					<div class="form-row monday-redirect-wrap">
						<label for="monday-client-redirect-url"><?php esc_html_e('Authorized Redirect URL', 'centous-multi-form-connector-monday'); ?></label>
						<input type="text"
							id="monday-client-redirect-url"
							name="monday-client-redirect-url"
							class="regular-text"
							readonly
							autocomplete="off"
						value="<?php echo esc_url( rest_url( 'cf7monday/v1/oauth-callback' ) ); ?>">
						<div class="monday-copy-status" style="display: none;"><?php esc_html_e('Copied', 'centous-multi-form-connector-monday'); ?></div>
						<span class="copy-icon button monday-copy-btn">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path
									d="M17.625 6.375V8.625C17.625 8.82391 17.704 9.01468 17.8447 9.15533C17.9853 9.29598 18.1761 9.375 18.375 9.375H20.625L17.625 6.375ZM17.625 6.375H15.375V17.25C15.375 17.4489 15.296 17.6397 15.1553 17.7803C15.0147 17.921 14.8239 18 14.625 18H4.125C3.92609 18 3.73532 17.921 3.59467 17.7803C3.45402 17.6397 3.375 17.4489 3.375 17.25V2.625C3.375 2.42609 3.45402 2.23532 3.59467 2.09467C3.73532 1.95402 3.92609 1.875 4.125 1.875H12.375M12.375 1.875L15.375 4.875H13.125C12.9261 4.875 12.7353 4.79598 12.5947 4.65533C12.454 4.51468 12.375 4.32391 12.375 4.125V1.875Z"
									stroke="#37A849" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M17.625 6.375V8.625C17.625 8.82391 17.704 9.01468 17.8447 9.15533C17.9853 9.29598 18.1761 9.375 18.375 9.375H20.625L17.625 6.375ZM17.625 6.375H15.375V17.25C15.375 17.4489 15.296 17.6397 15.1553 17.7803C15.0147 17.921 14.8239 18 14.625 18H4.125C3.92609 18 3.73532 17.921 3.59467 17.7803C3.45402 17.6397 3.375 17.4489 3.375 17.25V2.625C3.375 2.42609 3.45402 2.23532 3.59467 2.09467C3.73532 1.95402 3.92609 1.875 4.125 1.875H12.375M12.375 1.875L15.375 4.875H13.125C12.9261 4.875 12.7353 4.79598 12.5947 4.65533C12.454 4.51468 12.375 4.32391 12.375 4.125V1.875Z"
									stroke="#8A8A8A" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M20.625 10.875V21.375C20.625 21.5739 20.546 21.7647 20.4053 21.9053C20.2647 22.046 20.0739 22.125 19.875 22.125H9.375C9.17609 22.125 8.98532 22.046 8.84467 21.9053C8.70402 21.7647 8.625 21.5739 8.625 21.375V18"
									stroke="#37A849" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M20.625 10.875V21.375C20.625 21.5739 20.546 21.7647 20.4053 21.9053C20.2647 22.046 20.0739 22.125 19.875 22.125H9.375C9.17609 22.125 8.98532 22.046 8.84467 21.9053C8.70402 21.7647 8.625 21.5739 8.625 21.375V18"
									stroke="#8A8A8A" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</span>
						<small class="monday-validation-msg"></small>
					</div>
					<div class="help-text">
						<?php esc_html_e('Copy this URL and paste it in your Monday app\'s Redirect URI field.', 'centous-multi-form-connector-monday'); ?>
					</div>

				</div>
				<div class="form-row">
					<label
						for="monday_error_email"><?php esc_html_e('Notify by Email on Errors', 'centous-multi-form-connector-monday'); ?></label>
					<textarea name="monday_error_email" id="monday_error_email" class="regular-text" style="height:70px"
						placeholder="<?php esc_attr_e('Enter comma separated email addresses', 'centous-multi-form-connector-monday'); ?>"><?php echo esc_textarea($error_email ? $error_email : get_option('admin_email')); ?></textarea>
				</div>

				<div class="help-text">
					<?php esc_html_e('Enter comma separated email addresses. An email will be sent to these email addresses
					if an order is not properly added to Monday. Leave blank to disable.', 'centous-multi-form-connector-monday'); ?>
				</div>
				<div class="footer">
					<?php
					if (empty($client_id) || !cf7monday_get_option('access_token')) {
						?>
						<a href="<?php echo esc_url(remove_query_arg('step')); ?>"
							class="btn btn-back btn-secondary"><?php esc_html_e('Back', 'centous-multi-form-connector-monday'); ?></a>
						<a href="#" id="monday-connection-verify"
							class="btn-primary verify-btn"><?php esc_html_e('Connect Account', 'centous-multi-form-connector-monday'); ?></a>
						<?php
					} else {
						?>
						<a href="#" id="monday-disconnection"
							class="btn btn-secondary"><?php esc_html_e('Disconnect', 'centous-multi-form-connector-monday'); ?></a>
						<?php
					}
					?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Render account page for after access token generated
	 *
	 * @since    1.0.0
	 */
	public function render_account_page()
	{
		// Handle form submission first
		$this->handle_form_submission();

		// Get saved values
		$account_name  = get_option('cf7monday_account_name', esc_html__( 'Monday Account', 'centous-multi-form-connector-monday' ) );
		$client_id     = cf7monday_decrypt(get_option('cf7monday_client_id', ''));
		$client_secret = cf7monday_decrypt(get_option('cf7monday_client_secret', '')); // Added this line to retrieve client secret
		$error_email   = get_option('cf7monday_error_email', '');
		$error_email   = ( ! empty( $error_email ) && is_array($error_email) ) ? implode(',', $error_email ) : '';
		?>
		<div class="feed-bar-wrap">
			<h2 class="wp-heading-inline">
				<img src="<?php echo esc_url(CF7MONDAY_PLUGIN_URL . 'assets/admin/images/monday-logo.png'); ?>">
				<?php esc_html_e('Monday Account', 'centous-multi-form-connector-monday'); ?>
			</h2>
		</div>
		<div id="monday-message"></div>
		<div class="crm-half add-new-feeds">
			<?php settings_errors('cf7monday_settings'); ?>
			<div class="crm-scroller card-wrap">
				<form id="monday-accounts-form" method="post" action="">
					<?php wp_nonce_field('save_monday_accounts_settings', 'monday_accounts_settings_nonce'); ?>
					<div class="form-row">
					<label for="monday-account-name"><?php esc_html_e('Account Name', 'centous-multi-form-connector-monday'); ?></label>
					<div class="field-wrap">
						<input type="text" id="monday-account-name" name="monday-account-name" class="regular-text" value="<?php echo esc_attr($account_name); ?>" autocomplete="off">
						<small class="monday-validation-msg"></small>
					</div>
				</div>

				<div class="form-row">
					<label for="monday-integration-method"><?php esc_html_e('Integration Method', 'centous-multi-form-connector-monday'); ?></label>
					<div class="field-wrap">
						<div class="radio-group">
						  <label class="custom-radio">
						    <input type="radio" name="auth_type" value="oauth" checked="" readonly>
						    <span class="radio-mark"></span>
						    <span class="radio-text"><?php esc_html_e('OAuth 2.0', 'centous-multi-form-connector-monday'); ?></span>
						  </label>
						</div>
					</div>
				</div>
				<div class="monday-oauth-fields">
					<div class="form-row">
						<label for="monday-client-id" class="required"><?php esc_html_e('Client ID', 'centous-multi-form-connector-monday'); ?></label>
						<div class="field-wrap">
							<div class="form-field-wrap">
								<input type="password"
									id="monday-client-id"
									name="monday-client-id"
									class="regular-text"
									value="<?php echo esc_attr($client_id); ?>"
									placeholder="<?php echo esc_attr( $client_id ? $client_id : __( 'Client ID', 'centous-multi-form-connector-monday' ) ); ?>"
									autocomplete="off">
								<button type="button"
									class="btn btn-secondary inline-btn monday-client-id-show-btn"
									title="<?php esc_attr_e('Show Key', 'centous-multi-form-connector-monday'); ?>">
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path>
										<path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path>
									</svg>
								</button>
							</div>
								<small class="monday-validation-msg"></small>
						</div>
					</div>

					<div class="form-row">
						<label for="monday-client-secret" class="required"><?php esc_html_e('Client Secret', 'centous-multi-form-connector-monday'); ?></label>
						<div class="field-wrap">
							<div class="form-field-wrap">
								<input type="password"
									id="monday-client-secret"
									name="monday-client-secret"
									class="regular-text"
									value="<?php echo esc_attr($client_secret); ?>"
				                    placeholder="<?php echo esc_attr( $client_secret ? $client_secret : __( 'Client Secret', 'centous-multi-form-connector-monday' ) ); ?>"
									autocomplete="off">
								<button type="button"
									class="btn btn-secondary inline-btn  monday-client-secret-show-btn"
									title="<?php esc_attr_e('Show Key', 'centous-multi-form-connector-monday'); ?>">
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
										<path d="M12 16C11.2089 16 10.4355 15.7654 9.77772 15.3259C9.11992 14.8864 8.60723 14.2616 8.30448 13.5307C8.00173 12.7998 7.92252 11.9956 8.07686 11.2196C8.2312 10.4437 8.61216 9.73098 9.17157 9.17157C9.73098 8.61216 10.4437 8.2312 11.2196 8.07686C11.9956 7.92252 12.7998 8.00173 13.5307 8.30448C14.2616 8.60723 14.8864 9.11992 15.3259 9.77772C15.7654 10.4355 16 11.2089 16 12C16 13.0609 15.5786 14.0783 14.8284 14.8284C14.0783 15.5786 13.0609 16 12 16ZM12 10C11.6044 10 11.2178 10.1173 10.8889 10.3371C10.56 10.5568 10.3036 10.8692 10.1522 11.2346C10.0009 11.6001 9.96126 12.0022 10.0384 12.3902C10.1156 12.7781 10.3061 13.1345 10.5858 13.4142C10.8655 13.6939 11.2219 13.8844 11.6098 13.9616C11.9978 14.0387 12.3999 13.9991 12.7654 13.8478C13.1308 13.6964 13.4432 13.44 13.6629 13.1111C13.8827 12.7822 14 12.3956 14 12C14 11.4696 13.7893 10.9609 13.4142 10.5858C13.0391 10.2107 12.5304 10 12 10Z" fill="#646970"></path>
										<path d="M12 19C5.546 19 2 13.742 2 12C2 10.336 6.612 5 12 5C17.388 5 22 10.336 22 12C22 13.742 18.454 19 12 19ZM4.013 12.028C4.72447 13.5376 5.85657 14.8098 7.27335 15.6917C8.69013 16.5737 10.3314 17.028 12 17C13.6686 17.028 15.3099 16.5737 16.7267 15.6917C18.1434 14.8098 19.2755 13.5376 19.987 12.028C19.624 11.058 16.255 7 12 7C7.745 7 4.376 11.058 4.013 12.028Z" fill="#646970"></path>
									</svg>
								</button>
							</div>
							<small class="monday-validation-msg"></small>
						</div>
					</div>
					<div class="help-text">
						<ol>
							<li><?php esc_html_e('Log in to the Monday Portal: ', 'centous-multi-form-connector-monday'); ?> <a href="https://auth.monday.com/users/sign_up_new?developer=true" target="_blank"><?php esc_html_e('here', 'centous-multi-form-connector-monday'); ?></a></li>
							<li><?php esc_html_e('Click your profile icon in the top-right corner, then select Developer to open the Developer Portal.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Click “Create App” to create a new app and enter the required details.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Go to OAuth & Permissions, enable OAuth, and add the Redirect URL.', 'centous-multi-form-connector-monday'); ?></li>
							<li><?php esc_html_e('Select the required OAuth scopes, save the app, and copy the Client ID and Client Secret from the General Settings tab.', 'centous-multi-form-connector-monday'); ?></li>
						</ol>
					</div>
					<div class="form-row monday-redirect-wrap">
						<label for="monday-client-redirect-url"><?php esc_html_e('Authorized Redirect URL', 'centous-multi-form-connector-monday'); ?></label>
						<input type="text"
							id="monday-client-redirect-url"
							name="monday-client-redirect-url"
							class="regular-text"
							readonly
							autocomplete="off"
							value="<?php echo esc_url( rest_url( 'cf7monday/v1/oauth-callback' ) ); ?>">
						<div class="monday-copy-status" style="display: none;"><?php esc_html_e('Copied', 'centous-multi-form-connector-monday'); ?></div>
						<span class="copy-icon button monday-copy-btn">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path
									d="M17.625 6.375V8.625C17.625 8.82391 17.704 9.01468 17.8447 9.15533C17.9853 9.29598 18.1761 9.375 18.375 9.375H20.625L17.625 6.375ZM17.625 6.375H15.375V17.25C15.375 17.4489 15.296 17.6397 15.1553 17.7803C15.0147 17.921 14.8239 18 14.625 18H4.125C3.92609 18 3.73532 17.921 3.59467 17.7803C3.45402 17.6397 3.375 17.4489 3.375 17.25V2.625C3.375 2.42609 3.45402 2.23532 3.59467 2.09467C3.73532 1.95402 3.92609 1.875 4.125 1.875H12.375M12.375 1.875L15.375 4.875H13.125C12.9261 4.875 12.7353 4.79598 12.5947 4.65533C12.454 4.51468 12.375 4.32391 12.375 4.125V1.875Z"
									stroke="#37A849" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M17.625 6.375V8.625C17.625 8.82391 17.704 9.01468 17.8447 9.15533C17.9853 9.29598 18.1761 9.375 18.375 9.375H20.625L17.625 6.375ZM17.625 6.375H15.375V17.25C15.375 17.4489 15.296 17.6397 15.1553 17.7803C15.0147 17.921 14.8239 18 14.625 18H4.125C3.92609 18 3.73532 17.921 3.59467 17.7803C3.45402 17.6397 3.375 17.4489 3.375 17.25V2.625C3.375 2.42609 3.45402 2.23532 3.59467 2.09467C3.73532 1.95402 3.92609 1.875 4.125 1.875H12.375M12.375 1.875L15.375 4.875H13.125C12.9261 4.875 12.7353 4.79598 12.5947 4.65533C12.454 4.51468 12.375 4.32391 12.375 4.125V1.875Z"
									stroke="#8A8A8A" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M20.625 10.875V21.375C20.625 21.5739 20.546 21.7647 20.4053 21.9053C20.2647 22.046 20.0739 22.125 19.875 22.125H9.375C9.17609 22.125 8.98532 22.046 8.84467 21.9053C8.70402 21.7647 8.625 21.5739 8.625 21.375V18"
									stroke="#37A849" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
								<path
									d="M20.625 10.875V21.375C20.625 21.5739 20.546 21.7647 20.4053 21.9053C20.2647 22.046 20.0739 22.125 19.875 22.125H9.375C9.17609 22.125 8.98532 22.046 8.84467 21.9053C8.70402 21.7647 8.625 21.5739 8.625 21.375V18"
									stroke="#8A8A8A" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</span>
						<small class="monday-validation-msg"></small>
					</div>
					<div class="help-text">
						<?php esc_html_e('Copy this URL and paste it in your Monday app\'s Redirect URI field.', 'centous-multi-form-connector-monday'); ?>
					</div>

				</div>
				<div class="form-row">
					<label
						for="monday_error_email"><?php esc_html_e('Notify by Email on Errors', 'centous-multi-form-connector-monday'); ?></label>
					<textarea name="monday_error_email"
	                          id="monday_error_email"
	                          class="regular-text"
	                          style="height:70px"
	                          placeholder="<?php esc_attr_e('Enter comma separated email addresses', 'centous-multi-form-connector-monday'); ?>"><?php echo esc_textarea($error_email ? $error_email : get_option('admin_email')); ?></textarea>
				</div>

				<div class="help-text">
					<?php esc_html_e('Enter comma separated email addresses. An email will be sent to these email addresses
					if an order is not properly added to Monday. Leave blank to disable.', 'centous-multi-form-connector-monday'); ?>
				</div>
					<div class="footer">
						<?php
						if (empty($client_id) || !cf7monday_get_option('access_token')) {
							?>
							<a href="<?php echo esc_url(remove_query_arg('step')); ?>" class="btn btn-back btn-secondary"><?php esc_html_e('Back', 'centous-multi-form-connector-monday'); ?></a>
							<a href="#" id="monday-connection-verify" class="btn btn-primary"><?php esc_html_e('Verify Connection', 'centous-multi-form-connector-monday'); ?></a>
							<?php
						} else {
							?>
							<button name="save" type="submit" value="save" class="btn btn-primary account-save-changes" title="<?php esc_attr_e('Save Changes', 'centous-multi-form-connector-monday'); ?>"><?php esc_html_e('Save Changes', 'centous-multi-form-connector-monday'); ?></button>
							<a href="#" id="monday-disconnection" class="btn btn-secondary"><?php esc_html_e('Disconnect', 'centous-multi-form-connector-monday'); ?></a>
							<?php
						}
						?>
					</div>
				</form>
			</div>
		</div>
		<?php
	}
}
