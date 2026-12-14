=== Centous Integration for Contact Forms and Monday ===
Contributors: Centous
Donate link: https://www.centous.com/
Tags: contact form 7, monday, crm integration, elementor, formidable forms
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Integration plugin for Contact Form 7, WPForms, Elementor, and Formidable Forms with Monday CRM.

== Description ==

Centous Integration for Monday connects Contact Form 7, WPForms, Elementor Pro, and Formidable Forms submissions directly to monday.com CRM using secure OAuth authentication.

Using this plugin, form submissions from Contact Form 7, WPForms, Elementor, or Formidable Forms can be automatically sent to monday.com as Contacts, Leads, or Deals, helping you manage customer data efficiently without manual entry.

This plugin is not affiliated with or endorsed by monday.com Ltd.

monday.com is a registered trademark of monday.com Ltd.

== Key Features ==

Integration with multiple form plugins:
- Contact Form 7 support
- WPForms support
- Elementor Pro form support
- Formidable Forms support

monday.com CRM module support:
- Contacts
- Leads
- Deals

Core features:
- Secure OAuth 2.0 based monday.com authentication
- Create and manage multiple form-to-monday feeds
- Advanced field mapping between form fields and monday board columns
- Test connection and verify monday.com credentials
- Add notes to monday.com records from WordPress logs
- Comprehensive API request and response logging
- Detailed error tracking and debugging tools
- Clean uninstall option (optional data removal)
- Database migrations for legacy installs

== Supported Contact Forms ==

- Contact Form 7 [https://wordpress.org/plugins/contact-form-7/](https://wordpress.org/plugins/contact-form-7/)
- WPForms [https://wpforms.com/](https://wpforms.com/)
- Elementor Pro [https://elementor.com/pro/](https://elementor.com/pro/) — Form widget required
- Formidable Forms [https://wordpress.org/plugins/formidable/](https://wordpress.org/plugins/formidable/)

You can integrate multiple forms from any supported plugin or combine them simultaneously.

== Why We Built This Plugin ==

monday.com CRM is a powerful platform for managing customer relationships and workflows. By integrating it with popular WordPress form plugins like Contact Form 7, WPForms, Elementor, and Formidable Forms, we wanted to make it easier for WordPress users to send contact and lead data directly to monday.com and automate their sales and operations workflows.

== Installation ==

1. Upload the plugin folder to '/wp-content/plugins/' OR install the plugin via Plugins → Add New → Upload Plugin

2. Activate the plugin through the Plugins menu in WordPress

3. Install and activate at least one supported form plugin:
   - Contact Form 7
   - WPForms
   - Elementor Pro (with Form widget)
   - Formidable Forms
   - Multiple form plugins can be installed simultaneously

4. Go to Monday CRM Connect from the WordPress admin menu

5. Connect your monday.com account and complete the setup wizard

== Usage ==

Basic Setup

1. Connect your monday.com account from the plugin settings
2. Create a feed and choose a supported form type and form
3. Select the monday.com CRM module (Contact, Lead, or Deal)
4. Map form fields to monday board columns
5. Save the feed
6. Form submissions will now be sent to monday.com automatically

Contact Form 7 Integration

1. Ensure Contact Form 7 is installed and activated
2. Create a Contact Form 7 form or use an existing one
3. Go to Monday CRM Connect → Feeds
4. Click Add New Feed
5. Under "Form Type", select Contact Form 7
6. Select your Contact Form 7 form from the dropdown
7. Configure field mapping (see Field Mapping section below)
8. Save the feed

WPForms Integration

1. Ensure WPForms plugin is installed and activated
2. Create a WPForms form or use an existing one
3. Go to Monday CRM Connect → Feeds
4. Click Add New Feed
5. Under "Form Type", select WPForms
6. Select your WPForms form from the dropdown
7. Configure field mapping (see Field Mapping section below)
8. Save the feed

Elementor Pro Integration

1. Ensure Elementor Pro is installed and activated
2. Create an Elementor form or use an existing one
3. Go to Monday CRM Connect → Feeds
4. Click Add New Feed
5. Under "Form Type", select Elementor Forms
6. Select your Elementor form from the dropdown
7. Configure field mapping
8. Save the feed

Formidable Forms Integration

1. Ensure Formidable Forms is installed and activated
2. Create a Formidable form or use an existing one
3. Go to Monday CRM Connect → Feeds
4. Click Add New Feed
5. Under "Form Type", select Formidable Forms
6. Select your Formidable form from the dropdown
7. Configure field mapping
8. Save the feed

== External Services ==

This plugin connects to the monday.com API (a third-party service provided by monday.com Ltd.) to send form submission data to your monday.com CRM account. This connection is required for the plugin to function. Without it, the plugin cannot create Contacts, Leads, or Deals in monday.com.

=== What the service is and what it is used for ===

The plugin uses monday.com CRM to store and manage contact and lead data submitted through supported WordPress forms. It allows site owners to automatically create or update Contacts, Leads, and Deals in their monday.com boards, and to add notes to those records.

=== What data is sent and when ===

Data is sent to monday.com only after the site administrator takes an explicit action, or when a configured form is submitted. The plugin does not contact monday.com on activation and does not use background polling or analytics. Token refresh requests are sent to monday.com only when needed to keep an existing authorized connection working.

1. When the administrator connects their monday.com account using OAuth 2.0 authentication, OAuth authorization codes and access tokens are exchanged with monday.com.

2. When the administrator clicks "Test Connection", a verification request is sent to monday.com to confirm the access token is valid.

3. When a visitor submits a supported form and an active feed is configured for that form, the submitted form data is sent to monday.com. Depending on the feed configuration, this may include: name, email address, phone number, company name, message, and any custom form fields the administrator has mapped.

4. When the administrator adds a note to a monday.com record from the plugin's Logs screen, the note content is sent to monday.com.

Authentication and connection-test requests are sent only when the administrator starts Connect or Test Connection. Form submission data is sent only when an active feed is configured for that form.

=== Service provider ===

This service is provided by monday.com Ltd.

Service website: https://monday.com/
API domain: https://api.monday.com/v2
Developer documentation: https://developer.monday.com/
Terms of Service: https://monday.com/l/legal/tos/
Privacy Policy: https://monday.com/l/privacy/privacy-policy/

=== monday.com API endpoints used by this plugin ===

- https://auth.monday.com/oauth2/authorize
- https://auth.monday.com/oauth_ms/oauth/token
- https://auth.monday.com/oauth_ms/oauth/revoke
- https://api.monday.com/v2

This plugin does not load third-party fonts, analytics, or other tracking services. Admin screens use local styles only.

Site owners are responsible for informing their users about this data transmission and obtaining any consent required under GDPR or other applicable privacy laws before collecting and sending personal data to monday.com.

== Configuration ==

The plugin uses a feed-based configuration system, allowing you to control which forms send data to monday.com and how the data is mapped.

Plugin Menu Structure

After activation, the following menu appears in the WordPress admin sidebar:

Monday CRM Connect
- Monday CRM Connect (connection setup)
- Test Connection
- Feeds
- Logs
- Settings

=== 1. Monday CRM Connect (Connection Setup) ===

1. Go to Monday CRM Connect → Monday CRM Connect
2. Enter your monday.com OAuth credentials (Client ID and Client Secret)
3. Configure the redirect URL as shown in the plugin settings
4. Click Connect Account
5. Log in to your monday.com account and approve access
6. Once connected, your monday.com account details will be displayed

=== 2. Test Connection ===

1. Navigate to Monday CRM Connect → Test Connection
2. Click the Test Connection button
3. The plugin will verify OAuth authentication, access token validity, and monday.com API connectivity

=== 3. Feeds ===

Feeds control how form submissions are sent to monday.com.

Create a New Feed

1. Go to Monday CRM Connect → Feeds and click Add New Feed
2. Configure the following:

a) Select Form Type
Choose which form plugin to integrate:
- Contact Form 7
- WPForms
- Elementor Forms
- Formidable Forms

b) Select Form
Choose the specific form from your selected form plugin.

c) Select monday.com CRM Module
Choose where to send data:
- Contacts - Create contact records on your Contacts board
- Leads - Create lead records on your Leads board
- Deals - Create deal records on your Deals board

d) Field Mapping

Map your form fields to monday board columns.

Contact Form 7 Example:
- monday.com "Email" → CF7 [email* your-email]
- monday.com "Name" → CF7 [text first-name]
- monday.com "Phone" → CF7 [tel your-phone]
- monday.com "Company" → CF7 [text company-name]

WPForms Example:
- monday.com "Email" → Email field (Field ID)
- monday.com "Name" → Name field (Field ID)
- monday.com "Phone" → Phone field (Field ID)

Mandatory monday.com fields must be mapped before saving the feed.

e) Feed Status
- Enable or disable feed using the Active/Inactive toggle
- Only active feeds send data to monday.com

Manage Feeds

- Edit - Modify existing feed settings
- Delete - Remove a feed
- View Logs - Check logs associated with submissions

=== 4. Logs ===

1. Go to Monday CRM Connect → Logs to view API request and response logs
2. Features include:
   - View API requests sent to monday.com
   - View API responses from monday.com
   - Check error messages and debugging information
   - See timestamp of each submission attempt
   - View feed/form associated with the submission
   - Check submission status (success/failed)
3. You can also add internal notes to monday.com records directly from the log screen
4. Filter and search logs for quick troubleshooting

=== 5. Settings ===

Navigate to Monday CRM Connect → Settings to configure global plugin options:

- Enable / disable logging
- Delete plugin data on uninstall
- Log retention period
- Date format

== Frequently Asked Questions ==

= Do I need Contact Form 7 specifically? =

No. The plugin supports Contact Form 7, WPForms, Elementor Pro, and Formidable Forms. Install whichever form plugin(s) you prefer. At least one supported form plugin is required.

= What monday.com modules are supported? =

The plugin supports Contacts, Leads, and Deals boards configured in your monday.com account.

= Is OAuth authentication used? =

Yes, secure OAuth 2.0 authentication is used for monday.com connections. Access tokens are stored securely in the WordPress database.

= Does the plugin delete data on uninstall? =

The plugin includes an optional setting to remove all plugin data when uninstalling. When enabled, all plugin options, logs, and related database tables will be permanently removed on uninstall. If disabled, plugin data will remain in the database.

= Where is submission data stored? =

Submission data and monday.com API responses (if logging is enabled) are stored in the WordPress database for processing, debugging, and integration purposes. Data is retained until manually deleted or removed during plugin uninstall (if the option is enabled).

= Can I have multiple feeds for the same form? =

Yes, you can create multiple feeds from a single form to send data to different monday.com modules or with different field mappings.

== Privacy and Data Handling ==

This plugin stores form submission data in the WordPress database for processing, logging, and integration with monday.com.

Data that may be stored includes:

- Name
- Email address
- Phone number
- Company name
- Message
- Any additional form fields submitted by the user
- monday.com API responses and logs (if logging is enabled)
- OAuth access tokens (stored securely)

This data is used to send form submissions to monday.com CRM and to maintain logs for debugging and tracking API activity. Data is stored in the WordPress database until manually deleted or removed during plugin uninstall (if enabled).

Site owners are responsible for informing users about data collection, obtaining user consent where required, and ensuring compliance with GDPR and other applicable laws.

== Security ==

This plugin uses WordPress nonces and capability checks in admin actions including logs filters, feeds filters, edit-feed, and view-log pages. Database queries are prepared and sanitized according to WordPress coding standards. Data output is escaped according to WordPress coding standards. OAuth access tokens are stored securely in the database.

== Screenshots ==

1. monday.com connection setup screen
2. monday.com test connection screen
3. Feed creation with form type selection and mapping interface
4. Settings page with logging and retention options
5. Logs and note sync with monday.com

== Changelog ==

= 1.0.0 =
- Initial release

== Upgrade Notice ==

= 1.0.0 =
Initial stable release

== Support ==

For support, please contact us at [https://centousplugins.com/contact-us/](https://centousplugins.com/contact-us/)

For full setup and usage instructions, please read our documentation:
[https://docs.centousplugins.com/centous-multi-form-connector-monday/](https://docs.centousplugins.com/centous-multi-form-connector-monday/)

Pro add-on:
[https://centousplugins.com/wordpress-plugins/centous-multi-form-connector-monday/](https://centousplugins.com/wordpress-plugins/centous-multi-form-connector-monday/)

Plugin author website: [https://www.centous.com/](https://www.centous.com/)
