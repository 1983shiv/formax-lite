# FormaX - WordPress Form Builder

[![WordPress Plugin Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://github.com/1983shiv/formax-wp-plugin)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-brightgreen.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple.svg)](https://php.net/)
[![License](https://img.shields.io/badge/license-GPLv2-red.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

A powerful drag-and-drop WordPress form builder with React interface, advanced styling, email notifications, and comprehensive submission management.

## 🎯 Overview

FormaX is a modern, user-friendly WordPress form builder that empowers you to create beautiful, functional forms without writing a single line of code. Built with React 18 for a lightning-fast admin experience and designed with flexibility in mind.

### Why FormaX?

- **🎨 Modern UI** - React-powered interface for smooth, responsive performance
- **🖱️ Drag & Drop** - Intuitive visual form builder
- **📱 Mobile-First** - Fully responsive design
- **⚡ Fast** - Optimized with webpack, minimal database queries
- **🔒 Secure** - WordPress coding standards compliant
- **🌍 Translation Ready** - Full i18n support

## ✨ Features

### Visual Form Builder
- Intuitive drag-and-drop interface powered by React
- Real-time preview as you build
- Reorder fields with ease
- Duplicate fields with one click
- Field palette with 13+ field types

### Field Types

| Field Type | Description | Pro Only |
|------------|-------------|----------|
| Text Input | Single line text | ❌ |
| Email | Email with validation | ❌ |
| Textarea | Multi-line text | ❌ |
| Number | Numeric input with min/max | ❌ |
| Telephone | Phone number field | ❌ |
| URL | Website address with validation | ❌ |
| Date | Date picker | ❌ |
| Time | Time picker | ❌ |
| Checkbox | Single or multiple options | ❌ |
| Radio Buttons | Single choice selection | ❌ |
| Select Dropdown | Dropdown lists | ❌ |
| File Upload | Document/image uploads | ✅ |
| Hidden Fields | Store data invisibly | ❌ |

### Advanced Capabilities

**Form Customization**
- Custom labels and placeholders
- Help text and descriptions
- Required field validation
- Custom validation rules
- Default values
- Field-specific CSS classes

**Professional Styling**
- Visual style editor (no CSS knowledge needed)
- Custom color schemes
- Button styling with hover effects
- Typography controls (font family, size, weight)
- Spacing and padding adjustments
- Border radius and shadow effects
- Mobile-responsive design

**Form Behavior**
- Custom success messages
- Redirect after submission
- Honeypot anti-spam protection
- AJAX submissions (no page reload)
- Enable/disable specific forms
- Save & Continue (draft submissions)

**Submission Management**
- Clean, organized dashboard
- View full submission details
- Filter by form, status, or date
- Bulk actions (delete, export, change status)
- Search submissions
- Pagination for large datasets

**Email Notifications**
- Admin notifications on new submissions
- User confirmation emails
- Customize email templates
- Multiple recipients supported
- Email field replacement tags

**Data Export**
- Export submissions to CSV
- Export to PDF format
- Filter before exporting
- Includes all form data and metadata

**GDPR Compliance**
- Data anonymization tools
- Personal data export
- User data deletion
- Retention period settings
- Privacy-focused design

## 🚀 Installation

### Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- Modern web browser

### Via WordPress Admin

1. Download the plugin ZIP file
2. Go to **Plugins > Add New > Upload Plugin**
3. Choose the ZIP file and click **Install Now**
4. Click **Activate Plugin**

### Via FTP

1. Download and extract the plugin ZIP file
2. Upload the `formax` folder to `/wp-content/plugins/`
3. Activate the plugin through the WordPress admin

### First Steps

1. Navigate to **FormaX > Add New Form**
2. Drag fields from the palette to the canvas
3. Configure field settings and form styling
4. Save your form
5. Copy the shortcode: `[formax id="X"]`
6. Paste it into any page or post

## 📖 Usage

### Basic Shortcode

```
[formax id="1"]
```

### Create Your First Contact Form

1. Go to **FormaX > Add New Form**
2. Title: "Contact Form"
3. Add these fields:
   - Name (Text field)
   - Email (Email field)
   - Message (Textarea)
4. Mark all as required
5. Configure notifications
6. Save and copy shortcode
7. Add to a page

## 🛠️ Development

### Setup

```bash
# Install dependencies
npm install
composer install

# Development build with watch
npm run dev

# Production build
npm run build

# Build Lite package
npm run package:lite

# Build Pro package
npm run package:pro
```

### File Structure

```
formax-wp-plugin/
├── formax.php              # Main plugin file
├── includes/               # PHP backend
│   ├── Core/              # Core functionality
│   ├── Admin/             # Admin area
│   ├── Frontend/          # Frontend rendering
│   ├── API/               # REST API endpoints
│   ├── Controllers/       # Request handlers
│   ├── Models/            # Data models
│   ├── Repositories/      # Data access layer
│   ├── Services/          # Business logic
│   └── Utils/             # Utilities
├── assets/                # Frontend assets
│   ├── src/               # Source files
│   │   ├── admin/        # Admin React app
│   │   └── frontend/     # Frontend React app
│   └── dist/             # Compiled files
├── languages/            # Translation files
└── build/                # Build output
```

### REST API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/wp-json/formax/v1/forms` | GET | List all forms |
| `/wp-json/formax/v1/forms/{id}` | GET | Get form by ID |
| `/wp-json/formax/v1/forms` | POST | Create new form |
| `/wp-json/formax/v1/forms/{id}` | PUT | Update form |
| `/wp-json/formax/v1/forms/{id}` | DELETE | Delete form |
| `/wp-json/formax/v1/submit` | POST | Submit form data |
| `/wp-json/formax/v1/submissions` | GET | List submissions |

### Action Hooks

```php
// Before form render
do_action('formax_before_form_render', $form_id);

// After form render
do_action('formax_after_form_render', $form_id);

// Before submission save
do_action('formax_before_submission_save', $data);

// After submission save
do_action('formax_after_submission_save', $submission_id, $data);

// Before email send
do_action('formax_before_email_send', $email_data);

// After email send
do_action('formax_after_email_send', $result);
```

### Filter Hooks

```php
// Modify form HTML output
apply_filters('formax_form_html', $html, $form_id);

// Modify submission data before saving
apply_filters('formax_submission_data', $data, $form_id);

// Modify email content
apply_filters('formax_email_content', $content, $form_id);

// Add custom field types
apply_filters('formax_field_types', $field_types);

// Add custom validation rules
apply_filters('formax_validation_rules', $rules);
```

## 💎 Pro Version

Upgrade to **FormaX Pro** for advanced features:

### Pro Features

- ✅ **File Upload Fields** - Accept documents, images, and media
- ✅ **Multi-Step Forms** - Break long forms into steps with progress bars
- ✅ **Conditional Logic** - Show/hide fields based on responses
- ✅ **Payment Integration** - Stripe and PayPal support
- ✅ **Email Marketing** - Mailchimp, ConvertKit integrations
- ✅ **Advanced Integrations** - Zapier, Webhooks, Slack, Google Sheets, HubSpot
- ✅ **Form Templates** - Pre-built forms for common use cases
- ✅ **Advanced Fields** - Signature, rating, calculation fields
- ✅ **Priority Support** - Get help when you need it
- ✅ **Google reCAPTCHA** - Advanced spam protection

[Upgrade to Pro →](https://formax-plugin.com/pricing/)

## 🔧 Technical Details

### Technologies Used

- **Frontend**: React 18, Tailwind CSS
- **Build Tools**: Webpack 5, Babel
- **Backend**: PHP 7.4+, WordPress 6.0+
- **Database**: Custom tables for optimal performance
- **Architecture**: Repository pattern, Service layer
- **Standards**: WordPress Coding Standards, PHPCS

### Performance

- Webpack-optimized assets
- Minimal database queries
- No jQuery dependencies on frontend
- Lazy loading for admin interface
- Efficient caching strategies

### Browser Compatibility

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Opera 76+
- Modern mobile browsers

## 🌍 Translation

FormaX is translation-ready with full i18n support.

**Text Domain**: `formax` (Lite) / `formax-pro` (Pro)

Use WPML, Loco Translate, or any translation plugin to translate the interface.

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

### Development Guidelines

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Follow WordPress Coding Standards
5. Test thoroughly
6. Submit a pull request

## 📝 License

This plugin is licensed under the GNU General Public License v2.0 or later.

See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html) for details.

## 👨‍💻 Author

**Shiv Srivastava**

- GitHub: [@1983shiv](https://github.com/1983shiv)
- Repository: [formax-wp-plugin](https://github.com/1983shiv/formax-wp-plugin)

## 📞 Support

- **Free Support**: [WordPress.org Forums](https://wordpress.org/support/plugin/formax-lite/)
- **Documentation**: [Plugin Documentation](https://formax-plugin.com/docs/)
- **Bug Reports**: [GitHub Issues](https://github.com/1983shiv/formax-wp-plugin/issues)
- **Pro Support**: Available with FormaX Pro license

## 🔒 Privacy

FormaX does not collect or send any user data to external servers. All form submissions are stored locally in your WordPress database. Email notifications use your WordPress site's configured email settings (wp_mail).

## 📊 Changelog

### Version 1.0.0 - November 26, 2025

**Initial Release**

- ✅ Drag-and-drop form builder with React interface
- ✅ 13 field types (text, email, textarea, number, tel, url, date, time, checkbox, radio, select, file, hidden)
- ✅ Visual styling editor (colors, fonts, spacing, borders)
- ✅ Form behavior settings (success messages, redirects, honeypot spam protection)
- ✅ Submission management dashboard with filtering and search
- ✅ Email notifications (admin and user confirmations)
- ✅ CSV and PDF export capabilities
- ✅ GDPR compliance tools (data anonymization, export, deletion)
- ✅ Shortcode support with copy-to-clipboard in admin
- ✅ Mobile-responsive design
- ✅ REST API for form operations
- ✅ Custom database tables for performance
- ✅ Translation ready (i18n)
- ✅ Save & Continue feature for draft submissions
- ✅ Form duplication
- ✅ Bulk actions on forms and submissions
- ✅ Field validation rules
- ✅ WordPress coding standards compliant
- ✅ No jQuery dependencies on frontend
- ✅ Webpack-optimized assets

---

**Made with ❤️ for the WordPress community**

