<?php
namespace FormaX\Services;

use FormaX\Models\Submission;
use FormaX\Repositories\FormRepository;

// Load EmailTemplates if not already loaded
require_once __DIR__ . '/EmailTemplates.php';

/**
 * Email Service
 * 
 * Handles sending email notifications for form submissions
 * Optimized with template caching for better performance
 */
class EmailService
{
    /**
     * @var FormRepository
     */
    private $formRepository;

    public function __construct()
    {
        $this->formRepository = new FormRepository();
    }

    /**
     * Send admin notification email
     */
    public function sendAdminNotification(Submission $submission): bool
    {
        
        $form = $this->formRepository->find($submission->getFormId());
        if (!$form) {
            return false;
        }
        

        // Use the new getEmailSettings method that has fallback to global settings
        $emailSettings = $form->getEmailSettings();
        

        // Check if admin notifications are enabled
        if (empty($emailSettings['admin_notifications']) || !$emailSettings['admin_notifications']) {
            return true; // Not an error, just disabled
        }
        

        $to = $emailSettings['admin_email'] ?? get_option('admin_email');
        
        $subject = $this->parseTemplate(
            $emailSettings['admin_subject'] ?? 'New Form Submission: {form_title}',
            $submission,
            $form
        );
        
        // Get template from global settings or use default
        $globalSettings = get_option('formax_options', []);
        $isPro = $globalSettings['is_pro'] ?? false;
        $templateType = $globalSettings['admin_email_template'] ?? 'minimal';
        
        // Enforce Pro restrictions: only 'minimal' allowed for free users
        if (!$isPro && $templateType !== 'minimal') {
            $templateType = 'minimal';
        }
        
        // Use custom message if provided, otherwise use template
        $adminMessage = $emailSettings['admin_message'] ?? '';
        if (empty($adminMessage)) {
            $adminMessage = EmailTemplates::getAdminTemplate($templateType);
        }
        
        $message = $this->parseTemplate(
            $adminMessage,
            $submission,
            $form
        );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        ];
        
        $result = wp_mail($to, $subject, $message, $headers);

        return $result;
    }

    /**
     * Send custom notification email from NotificationsSection
     * 
     * @param Submission $submission
     * @param Form $form
     * @param array $notification Notification configuration from form settings
     * @return bool
     */
    public function sendCustomNotification(Submission $submission, $form, array $notification): bool
    {
        
        // Validate notification has required fields
        if (empty($notification['to']) || empty($notification['subject'])) {
            return false;
        }
        
        // Parse the recipient email (may contain merge tags like {field_email})
        $to = $this->parseTemplate($notification['to'], $submission, $form);
        
        // Validate email address
        if (!is_email($to)) {
            return false;
        }
        
        // Check if this is a user notification (contains field merge tag)
        $isUserNotification = (strpos($notification['to'], '{field_') !== false);
        
        // Parse subject
        $subject = $this->parseTemplate($notification['subject'] ?? 'Form Submission', $submission, $form);
        
        // Get global settings for template
        $globalSettings = get_option('formax_options', []);
        $isPro = $globalSettings['is_pro'] ?? false;
        
        // Build message based on notification type
        if ($isUserNotification) {
            // For user notifications, use global template settings
            $templateType = $globalSettings['user_email_template'] ?? 'simple';
            
            // Enforce Pro restrictions
            if (!$isPro && $templateType !== 'simple') {
                $templateType = 'simple';
            }
            
            // Get the template from global settings
            $template = EmailTemplates::getUserTemplate($templateType);
            
            // Get custom message - form-specific notification message overrides global custom message (Pro only)
            $customMessage = '';
            if ($isPro) {
                // Use the notification's custom message if provided, otherwise use global
                $customMessage = !empty($notification['message']) 
                    ? $notification['message'] 
                    : ($globalSettings['user_email_message'] ?? '');
            }
            
            // Parse template with custom message
            $message = $this->parseTemplate($template, $submission, $form, $customMessage);
            
        } else {
            // For admin notifications, use admin template settings
            $templateType = $globalSettings['admin_email_template'] ?? 'minimal';
            
            // Enforce Pro restrictions
            if (!$isPro && $templateType !== 'minimal') {
                $templateType = 'minimal';
            }
            
            // Get the template from global settings
            $template = EmailTemplates::getAdminTemplate($templateType);
            
            // For admin notifications, use the notification message directly as custom message
            $customMessage = $notification['message'] ?? '';
            
            // Parse template with custom message
            $message = $this->parseTemplate($template, $submission, $form, $customMessage);
        }
        
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        ];
        
        $result = wp_mail($to, $subject, $message, $headers);
        
        return $result;
    }

    /**
     * Send user confirmation email
     */
    public function sendUserConfirmation(Submission $submission): bool
    {
        
        $form = $this->formRepository->find($submission->getFormId());
        if (!$form) {
            return false;
        }

        // Use the new getEmailSettings method that has fallback to global settings
        $emailSettings = $form->getEmailSettings();
        

        // Check if user confirmations are enabled
        if (empty($emailSettings['user_notifications']) || !$emailSettings['user_notifications']) {
            return true; // Not an error, just disabled
        }

        // Get user email from submission data
        $userEmail = $this->extractUserEmail($submission);
        
        if (!$userEmail) {
            return true; // No email field found
        }

        // Get template from global settings or use default
        $globalSettings = get_option('formax_options', []);
        $isPro = $globalSettings['is_pro'] ?? false;
        $templateType = $globalSettings['user_email_template'] ?? 'simple';
        
        // Enforce Pro restrictions: only 'simple' allowed for free users
        if (!$isPro && $templateType !== 'simple') {
            $templateType = 'simple';
        }
        
        $subject = $this->parseTemplate(
            $emailSettings['user_subject'] ?? $globalSettings['user_email_subject'] ?? 'Thank you for your submission',
            $submission,
            $form
        );
        
        // Get custom message - form-specific overrides global settings (Pro only)
        $customMessage = '';
        if ($isPro) {
            // Use global custom message (form-specific is handled in custom notifications)
            $customMessage = $globalSettings['user_email_message'] ?? '';
        } else {
        }
        
        // Use template system (templates now include {custom_message} placeholder)
        $userMessage = $emailSettings['user_message'] ?? '';
        
        if (empty($userMessage)) {
            // Use template system
            $userMessage = EmailTemplates::getUserTemplate($templateType);
        }
        
        // Parse template with custom message
        $message = $this->parseTemplate(
            $userMessage,
            $submission,
            $form,
            $customMessage // Pass custom message as 4th parameter
        );
        

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        ];
        
        $result = wp_mail($userEmail, $subject, $message, $headers);

        return $result;
    }

    /**
     * Parse email template with placeholders
     */
    private function parseTemplate(string $template, Submission $submission, $form, string $customMessage = ''): string
    {
        
        $submissionData = $submission->getData();
        
        // Get meta data safely
        $submissionMeta = method_exists($submission, 'getMeta') ? $submission->getMeta() : [];
        
        // Format created date properly
        $createdAt = $submission->getCreatedAt();
        $formattedDate = $createdAt ? $createdAt->format('F j, Y \a\t g:i A') : 'N/A';
        
        // Extract name from submission data (check common name fields)
        $nameFields = ['name', 'full_name', 'your_name', 'user_name', 'first_name'];
        $userName = null;
        foreach ($nameFields as $field) {
            if (!empty($submissionData[$field])) {
                $userName = $submissionData[$field];
                break;
            }
        }
        // If no name field found, just use generic greeting
        if (!$userName) {
            $userName = 'Hi there';
        }
        
        // Form placeholders
        $template = str_replace('{form_title}', $form->getTitle() ?? '', $template);
        $template = str_replace('{form_id}', $form->getId() ?? '', $template);
        
        // Submission placeholders
        $template = str_replace('{submission_id}', $submission->getId() ?? '', $template);
        $template = str_replace('{submission_date}', $formattedDate, $template);
        $template = str_replace('{user_ip}', $submissionMeta['user_ip'] ?? (isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'N/A'), $template);
        $template = str_replace('{name}', $userName, $template);
        
        // Site placeholders
        $template = str_replace('{site_name}', get_bloginfo('name'), $template);
        $template = str_replace('{site_url}', get_site_url(), $template);
        
        // Custom message placeholder (formatted with Notes heading if not empty)
        if (!empty($customMessage)) {
            $formattedCustomMessage = '
                <div style="background-color: #fffbea; border-left: 4px solid #f59e0b; padding: 15px; margin: 20px 0; border-radius: 4px;">
                    <h4 style="color: #92400e; margin: 0 0 10px 0; font-size: 14px; font-weight: bold;">ðŸ“Œ Notes:</h4>
                    <p style="color: #78350f; margin: 0; font-size: 14px; line-height: 1.6;">' . nl2br(esc_html($customMessage)) . '</p>
                </div>';
            $template = str_replace('{custom_message}', $formattedCustomMessage, $template);
        } else {
            // Remove the placeholder if no custom message
            $template = str_replace('{custom_message}', '', $template);
        }
        
        // Field data placeholders
        foreach ($submissionData as $fieldName => $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $template = str_replace('{' . $fieldName . '}', $value ?? '', $template);
        }

        // Submission details table (pass form object for field labels)
        $template = str_replace('{submission_details}', $this->buildSubmissionDetailsTable($submissionData, $form), $template);
        
        return $template;
    }

    /**
     * Extract user email from submission data
     */
    private function extractUserEmail(Submission $submission): ?string
    {
        $data = $submission->getData();
        
        
        // Common email field names
        $emailFields = ['email', 'email_address', 'user_email', 'contact_email'];
        
        foreach ($emailFields as $field) {
            if (!empty($data[$field]) && is_email($data[$field])) {
                return $data[$field];
            }
        }
        
        // Also check if any field contains a valid email
        foreach ($data as $fieldName => $value) {
            if (is_string($value) && is_email($value)) {
                return $value;
            }
        }
        
        return null;
    }

    /**
     * Build HTML table for submission details
     */
    private function buildSubmissionDetailsTable(array $data, $form = null): string
    {
        if (empty($data)) {
            return '<p>No submission data available.</p>';
        }

        // Get field labels from form schema if available
        $fieldLabels = [];
        if ($form && method_exists($form, 'getFields')) {
            $fields = $form->getFields();
            
            foreach ($fields as $field) {
                // Fields use 'id' as the key, not 'name'
                if (isset($field['id']) && isset($field['label'])) {
                    $fieldLabels[$field['id']] = $field['label'];
                } elseif (isset($field['name']) && isset($field['label'])) {
                    // Fallback to 'name' if 'id' not present
                    $fieldLabels[$field['name']] = $field['label'];
                }
            }
        } else {
        }
        

        $html = '<table style="width: 100%; border-collapse: collapse; margin: 20px 0;">';
        $html .= '<thead><tr style="background-color: #f5f5f5;">';
        $html .= '<th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Field</th>';
        $html .= '<th style="border: 1px solid #ddd; padding: 12px; text-align: left;">Value</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($data as $field => $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            
            // Use field label from form schema, or fallback to formatted field name
            $fieldLabel = $fieldLabels[$field] ?? ucwords(str_replace(['_', '-'], ' ', $field));
            
            $html .= '<tr>';
            $html .= '<td style="border: 1px solid #ddd; padding: 12px; font-weight: bold;">' . esc_html($fieldLabel) . '</td>';
            $html .= '<td style="border: 1px solid #ddd; padding: 12px;">' . esc_html($value) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Get default admin email template
     */
    private function getDefaultAdminTemplate(): string
    {
        return '
        <h2>New Form Submission</h2>
        <p>You have received a new submission for the form: <strong>{form_title}</strong></p>
        
        <h3>Submission Details:</h3>
        {submission_details}
        
        <h3>Additional Information:</h3>
        <ul>
            <li><strong>Submission ID:</strong> {submission_id}</li>
            <li><strong>Submitted on:</strong> {submission_date}</li>
            <li><strong>User IP:</strong> {user_ip}</li>
        </ul>
        
        <p>
            <a href="' . admin_url('admin.php?page=formax-submissions') . '" style="background-color: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
                View in Admin
            </a>
        </p>
        ';
    }

    /**
     * Get default user confirmation template
     */
    private function getDefaultUserTemplate(): string
    {
        return '
        <h2>Thank you for your submission</h2>
        <p>{name}</p>
        <p>Thank you for contacting us through our website. We have received your submission and will get back to you as soon as possible.</p>
        
        <h3>Your Submission:</h3>
        {submission_details}
        
        <p>If you have any questions, please feel free to contact us.</p>
        
        <p>Best regards,<br>
        {site_name}<br>
        <a href="{site_url}">{site_url}</a></p>
        ';
    }

    /**
     * Test email configuration
     */
    public function testEmailConfiguration(string $toEmail, string $formTitle = 'Test Form'): bool
    {
        // Log test email attempt
        
        // Validate email address
        if (!is_email($toEmail)) {
            return false;
        }

        $subject = 'FormaX Email Test - ' . $formTitle;
        $message = '
        <h2>Email Configuration Test</h2>
        <p>This is a test email to verify that your email notifications are working correctly.</p>
        <p><strong>Form:</strong> ' . esc_html($formTitle) . '</p>
        <p><strong>Sent at:</strong> ' . current_time('mysql') . '</p>
        <p><strong>Site:</strong> ' . get_bloginfo('name') . ' (' . home_url() . ')</p>
        <p>If you received this email, your email notifications are configured correctly!</p>
        <hr>
        <p><small>This is an automated test email from FormaX Form Builder.</small></p>
        ';

        $fromEmail = get_option('admin_email');
        $fromName = get_bloginfo('name');
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $fromEmail . '>'
        ];

        // Log email details

        // Hook into wp_mail_failed to capture detailed error information
        $mail_error = '';
        $capture_error = function($wp_error) use (&$mail_error) {
            $mail_error = $wp_error->get_error_message();
        };
        add_action('wp_mail_failed', $capture_error);

        // Attempt to send email
        $result = wp_mail($toEmail, $subject, $message, $headers);

        // Remove the error capture hook
        remove_action('wp_mail_failed', $capture_error);

        if ($result) {
        } else {
            
            // Additional debugging information
            
            // Check if SMTP plugin is active
            if (function_exists('is_plugin_active')) {
                $smtp_plugins = [
                    'wp-mail-smtp/wp_mail_smtp.php',
                    'easy-wp-smtp/easy-wp-smtp.php',
                    'post-smtp/postman-smtp.php'
                ];
                
                $active_smtp = array_filter($smtp_plugins, 'is_plugin_active');
                if (empty($active_smtp)) {
                } else {
                }
            }
        }

        return $result;
    }
}
