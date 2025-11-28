=== FormaX Lite - Form Builder ===
Contributors: 1983shiv
Donate link: https://github.com/1983shiv/formax-wp-plugin
Tags: form builder, contact form, drag and drop, forms, email
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A powerful drag-and-drop form builder with React interface, advanced styling, email notifications, and submission management.

== Description ==

FormaX Lite is a modern, user-friendly WordPress form builder that empowers you to create beautiful, functional forms without writing a single line of code. Built with React for a lightning-fast admin experience and designed with flexibility in mind.

= What Makes FormaX Different? =

FormaX combines the power of modern web technologies with WordPress simplicity. The drag-and-drop interface makes form building intuitive, while the React-powered admin ensures smooth performance even with complex forms.

= Who Is This For? =

* **Small Business Owners** - Create contact forms, quote requests, and feedback forms
* **Freelancers & Agencies** - Build custom forms for client websites
* **Non-Profits** - Collect donations, registrations, and volunteer applications
* **Bloggers & Content Creators** - Engage your audience with surveys and polls
* **E-commerce Sites** - Custom order forms and product inquiries

= How It Works =

1. **Design** - Drag fields into your form canvas and arrange them visually
2. **Customize** - Configure field settings, validation rules, and styling options
3. **Publish** - Copy the shortcode and paste it anywhere on your site
4. **Collect** - View submissions in a clean dashboard, export to CSV, or receive email notifications

== Features ==

= Visual Form Builder =
* Intuitive drag-and-drop interface powered by React
* Real-time preview as you build
* Reorder fields with ease
* Duplicate fields with one click

= 13+ Field Types =
* **Text Input** - Single line text
* **Email** - With built-in validation
* **Textarea** - Multi-line text
* **Number** - Numeric input with min/max
* **Telephone** - Phone number field
* **URL** - Website address with validation
* **Date** - Date picker
* **Time** - Time picker
* **Checkbox** - Single or multiple options
* **Radio Buttons** - Single choice selection
* **Select Dropdown** - Dropdown lists
* **File Upload** - Accept document uploads (Pro)
* **Hidden Fields** - Store data invisibly

= Advanced Field Settings =
* Custom labels and placeholders
* Help text and descriptions
* Required field validation
* Custom validation rules
* Default values
* Field-specific CSS classes

= Professional Styling =
* Visual style editor - no CSS knowledge needed
* Custom color schemes for form elements
* Button styling with hover effects
* Typography controls (font family, size, weight)
* Spacing and padding adjustments
* Border radius and shadow effects
* Mobile-responsive design

= Form Behavior =
* Custom success messages
* Redirect after submission
* Honeypot anti-spam protection
* AJAX submissions (no page reload)
* Enable/disable specific forms
* Save & Continue (draft submissions)

= Submission Management =
* Clean, organized submissions dashboard
* View full submission details
* Filter by form, status, or date
* Bulk actions (delete, export, change status)
* Search submissions
* Pagination for large datasets

= Email Notifications =
* Admin notifications on new submissions
* User confirmation emails
* Customize email templates
* Multiple recipients supported
* Email field replacement tags

= Data Export =
* Export submissions to CSV
* Export to PDF format
* Filter before exporting
* Includes all form data and metadata

= GDPR Compliance =
* Data anonymization tools
* Personal data export
* User data deletion
* Retention period settings
* Privacy-focused design

= Developer Friendly =
* REST API endpoints for form data
* Custom database tables for optimal performance
* Action hooks and filters
* Clean, modular code architecture
* Translation ready (i18n)

= Pro Version Features =

Upgrade to **FormaX Pro** for advanced capabilities:

* **File Upload Fields** - Accept document, image, and media uploads
* **Multi-Step Forms** - Break long forms into manageable steps with progress indicators
* **Conditional Logic** - Show/hide fields based on user responses
* **Payment Integration** - Accept payments via Stripe and PayPal
* **Email Marketing** - Connect with Mailchimp, ConvertKit, and more
* **Advanced Integrations** - Zapier, Webhooks, Slack, Google Sheets, HubSpot
* **Form Templates** - Pre-built forms for common use cases
* **Advanced Fields** - Signature, rating, and calculation fields
* **Priority Support** - Get help when you need it

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin dashboard
2. Navigate to **Plugins > Add New**
3. Search for "FormaX Lite"
4. Click **Install Now** next to FormaX Lite
5. Click **Activate Plugin**

= Manual Installation =

1. Download the plugin ZIP file from WordPress.org
2. Log in to your WordPress admin dashboard
3. Navigate to **Plugins > Add New**
4. Click **Upload Plugin** at the top
5. Click **Choose File** and select the downloaded ZIP
6. Click **Install Now**
7. After installation completes, click **Activate Plugin**

= After Activation =

1. You'll see a new **FormaX** menu in your WordPress admin sidebar
2. Click **FormaX > Add New Form** to create your first form
3. Use the drag-and-drop builder to add fields
4. Configure form settings, styling, and behavior
5. Click **Save** to publish your form
6. Copy the shortcode from the forms list
7. Paste the shortcode into any page, post, or widget

= First Form Tutorial =

**Create a Contact Form:**

1. Go to **FormaX > Add New Form**
2. Enter form title: "Contact Form"
3. Drag these fields to the canvas:
   - Name (Text field)
   - Email (Email field)
   - Message (Textarea)
4. Mark all fields as required
5. Go to **Notifications** tab
6. Enter your email address
7. Click **Save Form**
8. Copy the shortcode: `[formax id="X"]`
9. Create a new page called "Contact"
10. Paste the shortcode into the page content
11. Publish the page

You now have a working contact form!

= Shortcode Usage =

Display any form using the simple shortcode format:
`[formax id="1"]`

Where "1" is your form ID. Each form has a copy-to-clipboard button in the admin for easy shortcode access.

== Frequently Asked Questions ==

= How do I create a form? =

After activating the plugin, navigate to **FormaX > Add New Form** in your WordPress admin. Use the intuitive drag-and-drop interface to add fields from the left panel to the form canvas. Configure each field's settings by clicking on it, then save your form.

= How do I display a form on my website? =

Each form has a unique shortcode displayed in the forms list. Simply copy the shortcode (e.g., `[formax id="123"]`) and paste it into any page, post, or widget where you want the form to appear. You can also use the WordPress block editor to insert the shortcode.

= Can I customize the form styling? =

Yes! FormaX includes a visual styling editor. Go to the **Styling** tab when editing a form to customize colors, fonts, spacing, borders, and more. No CSS knowledge required, though you can add custom CSS if desired.

= How do I view form submissions? =

Go to **FormaX > Submissions** in your WordPress admin. You'll see a list of all form entries with filtering and search options. Click any submission to view full details.

= Can I export form submissions? =

Absolutely! On the submissions page, select the entries you want to export, then click the **Export** button. You can export to CSV or PDF format. The export includes all form data, submission date, and metadata.

= Does the plugin send email notifications? =

Yes, FormaX supports email notifications. Go to the **Notifications** tab when editing a form to configure admin notifications and user confirmations. You can customize email content and send to multiple recipients.

= Is the plugin GDPR compliant? =

Yes, FormaX is designed with privacy in mind. It includes tools for data anonymization, personal data export, and user data deletion. You can also set retention periods for form submissions.

= Can I make fields required? =

Yes, click on any field in the form builder and toggle the "Required" option in the field settings panel. Required fields will be validated before form submission.

= Does it work with page builders? =

Yes! FormaX works with popular page builders like Elementor, Beaver Builder, Divi, and others. Simply insert the shortcode using the page builder's shortcode widget or block.

= Can I translate the plugin? =

Yes, FormaX is translation-ready. You can use plugins like WPML or Loco Translate to translate the plugin into your language. A .pot file is included for translators.

= How do I prevent spam submissions? =

FormaX includes built-in honeypot anti-spam protection, which catches most spam bots without requiring user interaction. For additional protection, upgrade to FormaX Pro for Google reCAPTCHA integration.

= Can I duplicate a form? =

Yes, on the forms list page, hover over any form and click the **Duplicate** action link. This creates an exact copy of the form that you can then modify.

= What's the difference between Lite and Pro? =

FormaX Lite includes all core features for building and managing forms. FormaX Pro adds advanced features like file uploads, multi-step forms, conditional logic, payment processing, and third-party integrations.

= Where is form data stored? =

Form submissions are stored in custom database tables (`wp_formax_submissions`) for optimal performance. Forms and their settings are stored in the `wp_formax_forms` table.

= Can I limit who can create forms? =

By default, only administrators can create and manage forms. You can modify this by going to **FormaX > Settings** and changing the "Admin Capability" setting.

= Does it work with caching plugins? =

Yes, FormaX is compatible with popular caching plugins like WP Rocket, W3 Total Cache, and WP Super Cache. Forms are loaded dynamically via AJAX, so they work even on cached pages.

= Can I add a file upload field? =

File upload fields are available in FormaX Pro. Upgrade to unlock this feature along with file size limits, file type restrictions, and upload progress indicators.

= How do I get support? =

For free support, visit the WordPress.org support forums. For priority support and advanced help, upgrade to FormaX Pro.

== Screenshots ==

1. Form Builder Interface - Drag-and-drop form builder with real-time preview
2. Forms List Dashboard - Manage all your forms with quick actions and shortcode copying
3. Field Settings Panel - Configure field properties, validation, and behavior
4. Styling Options - Visual style editor for customizing form appearance
5. Submissions Dashboard - View and manage form entries with filtering and search
6. Submission Details - Detailed view of individual form submissions
7. Email Notifications - Configure admin and user email settings
8. Form Behavior Settings - Success messages, redirects, and anti-spam options
9. CSV Export - Export form submissions to CSV for analysis
10. Global Settings - Plugin-wide settings including reCAPTCHA and email configuration

== Changelog ==

= 1.0.0 - November 26, 2025 =

**Initial Release**

* ✅ Drag-and-drop form builder with React interface
* ✅ 13 field types (text, email, textarea, number, tel, url, date, time, checkbox, radio, select, file, hidden)
* ✅ Visual styling editor (colors, fonts, spacing, borders)
* ✅ Form behavior settings (success messages, redirects, honeypot spam protection)
* ✅ Submission management dashboard with filtering and search
* ✅ Email notifications (admin and user confirmations)
* ✅ CSV and PDF export capabilities
* ✅ GDPR compliance tools (data anonymization, export, deletion)
* ✅ Shortcode support with copy-to-clipboard in admin
* ✅ Mobile-responsive design
* ✅ REST API for form operations
* ✅ Custom database tables for performance
* ✅ Translation ready (i18n)
* ✅ Save & Continue feature for draft submissions
* ✅ Form duplication
* ✅ Bulk actions on forms and submissions
* ✅ Field validation rules
* ✅ Conditional field settings display
* ✅ Integration placeholders (Mailchimp, Zapier, Webhooks)
* ✅ Pro version upgrade paths prepared
* ✅ Clean, modular code architecture
* ✅ WordPress coding standards compliant
* ✅ No jQuery dependencies on frontend
* ✅ Webpack-optimized assets
* ✅ Action hooks and filters for developers

== Upgrade Notice ==

= 1.0.0 =
Initial release of FormaX Lite - A modern, drag-and-drop WordPress form builder. Create beautiful forms in minutes!
