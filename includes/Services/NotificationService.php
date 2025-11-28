<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Notification service uses custom plugin tables and logs, all queries use prepared statements

namespace FormaX\Services;

use FormaX\Models\Submission;
use FormaX\Models\Form;
use FormaX\Services\EmailService;

/**
 * Notification Service
 * 
 * Handles triggering email notifications for form submissions and status changes
 */
class NotificationService
{
    /**
     * @var NotificationService
     */
    private static $instance = null;
    
    /**
     * @var EmailService
     */
    private $emailService;
    
    /**
     * @var bool
     */
    private $hooksRegistered = false;

    private function __construct()
    {
        $this->emailService = new EmailService();
        $this->registerHooks();
    }
    
    /**
     * Get singleton instance
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Register WordPress hooks for notifications
     */
    private function registerHooks()
    {
        // Prevent double registration
        if ($this->hooksRegistered) {
            return;
        }
        
        $this->hooksRegistered = true;
        
        // Hook into submission creation
        add_action('formax_submission_created', [$this, 'handleSubmissionCreated'], 10, 2);
        
        // Hook into status changes (we'll trigger this manually in the controller)
        add_action('formax_submission_status_changed', [$this, 'handleStatusChanged'], 10, 3);
        
        // Hook into admin actions
        add_action('formax_admin_notification_requested', [$this, 'handleAdminNotificationRequest'], 10, 2);
    }

    /**
     * Handle new submission created
     * 
     * @param Submission $submission
     * @param Form $form
     */
    public function handleSubmissionCreated(Submission $submission, Form $form)
    {
        
        $this->logNotification('submission_created', $submission->getId(), $form->getId(), [
            'form_title' => $form->getTitle(),
            'ip_address' => $submission->getIpAddress()
        ]);
        
        // Send custom notifications from NotificationsSection (includes admin notifications)
        $customNotificationsSent = $this->sendCustomNotifications($submission, $form);
        
        // Send global user confirmation ONLY if no custom user notification was sent
        if (!$customNotificationsSent['user_notification_sent']) {
            $userResult = $this->emailService->sendUserConfirmation($submission);
            
            // Try to find user email from submission data
            $userEmail = $this->findUserEmailFromData($submission->getData());
            $emailSettings = $form->getEmailSettings();
            
            if ($userResult) {
                $this->logNotification('user_confirmation_sent', $submission->getId(), $form->getId(), [
                    'recipient' => $userEmail,
                    'subject' => $emailSettings['user_subject'] ?? 'Thank you for your submission',
                    'form_title' => $form->getTitle()
                ]);
            } else {
                $this->logNotification('user_confirmation_failed', $submission->getId(), $form->getId(), [
                    'recipient' => $userEmail,
                    'error' => 'Email delivery failed or no email field found'
                ]);
            }
        } else {
        }
    }
    
    /**
     * Send custom notifications configured in form's NotificationsSection
     * 
     * @param Submission $submission
     * @param Form $form
     * @return array Returns info about what was sent
     */
    private function sendCustomNotifications(Submission $submission, Form $form)
    {
        $settings = $form->getSettings();
        $notifications = $settings['notifications'] ?? [];
        
        $result = [
            'user_notification_sent' => false,
            'admin_notification_sent' => false
        ];
        
        if (empty($notifications)) {
            return $result;
        }
        
        
        foreach ($notifications as $notification) {
            // Skip if notification is disabled
            if (empty($notification['enabled'])) {
                continue;
            }
            
            
            // Check if this is a user notification (contains field merge tag)
            $isUserNotification = (strpos($notification['to'], '{field_') !== false);
            
            $sendResult = $this->emailService->sendCustomNotification($submission, $form, $notification);
            
            if ($sendResult) {
                if ($isUserNotification) {
                    $result['user_notification_sent'] = true;
                } else {
                    $result['admin_notification_sent'] = true;
                }
                
                $notificationType = $isUserNotification ? 'custom_user_notification' : 'custom_notification';
                $this->logNotification($notificationType . '_sent', $submission->getId(), $form->getId(), [
                    'notification_name' => $notification['name'] ?? 'unnamed',
                    'recipient' => $notification['to'] ?? 'unknown',
                    'subject' => $notification['subject'] ?? 'No subject'
                ]);
            } else {
                $notificationType = $isUserNotification ? 'custom_user_notification' : 'custom_notification';
                $this->logNotification($notificationType . '_failed', $submission->getId(), $form->getId(), [
                    'notification_name' => $notification['name'] ?? 'unnamed',
                    'recipient' => $notification['to'] ?? 'unknown',
                    'error' => 'Email delivery failed'
                ]);
            }
        }
        
        return $result;
    }
    
    /**
     * Find user email from submission data
     * 
     * @param array $data Submission data
     * @return string|null
     */
    private function findUserEmailFromData(array $data): ?string
    {
        foreach ($data as $key => $value) {
            // Check if field name/key suggests it's an email
            if (is_string($value) && 
                (stripos($key, 'email') !== false || filter_var($value, FILTER_VALIDATE_EMAIL))) {
                return $value;
            }
        }
        return null;
    }

    /**
     * Handle submission status change
     * 
     * @param Submission $submission
     * @param string $oldStatus
     * @param string $newStatus
     */
    public function handleStatusChanged(Submission $submission, string $oldStatus, string $newStatus)
    {
        $this->logNotification('status_changed', $submission->getId(), null, [
            'old_status' => $oldStatus,
            'new_status' => $newStatus
        ]);

        // Only send notifications for specific status changes
        if ($oldStatus === 'unread' && $newStatus === 'read') {
            // Could send a "submission reviewed" notification if configured
            $this->handleSubmissionReviewed($submission);
        }
    }

    /**
     * Handle admin notification request
     * 
     * @param Submission $submission
     * @param string $type Type of notification (resend, custom, etc.)
     */
    public function handleAdminNotificationRequest(Submission $submission, string $type = 'resend')
    {
        $this->logNotification('admin_notification_requested', $submission->getId(), null, [
            'type' => $type
        ]);

        $result = $this->emailService->sendAdminNotification($submission);
        
        if ($result) {
            $this->logNotification('admin_notification_resent', $submission->getId());
        } else {
            $this->logNotification('admin_notification_resend_failed', $submission->getId());
        }

        return $result;
    }

    /**
     * Handle submission reviewed (when status changes from unread to read)
     * 
     * @param Submission $submission
     */
    private function handleSubmissionReviewed(Submission $submission)
    {
        // This could be extended to send "thank you for your submission, we've reviewed it" emails
        // or other workflow-based notifications
        
        $this->logNotification('submission_reviewed', $submission->getId());
        
        // For now, just log the event
        // Future enhancement: check form settings for "send review confirmation"
    }

    /**
     * Send test notification
     * 
     * @param string $email Email address to send test to
     * @param string $formTitle Form title for test
     * @return bool
     */
    public function sendTestNotification(string $email, string $formTitle = 'Test Form'): bool
    {
        $this->logNotification('test_notification_requested', null, null, [
            'email' => $email,
            'form_title' => $formTitle
        ]);

        $result = $this->emailService->testEmailConfiguration($email, $formTitle);
        
        if ($result) {
            $this->logNotification('test_notification_sent', null, null, ['email' => $email]);
        } else {
            $this->logNotification('test_notification_failed', null, null, ['email' => $email]);
        }

        return $result;
    }

    /**
     * Get notification statistics
     * 
     * @param int $days Number of days to look back (default 30)
     * @return array
     */
    public function getNotificationStats(int $days = 30): array
    {
        global $wpdb;
        $logsTable = $wpdb->prefix . 'formax_notification_logs';
        
        $since = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
        
        $stats = [];
        
        // Total notifications sent
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $stats['total_sent'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$logsTable} 
             WHERE action IN ('admin_notification_sent', 'user_confirmation_sent') 
             AND created_at >= %s",
            $since
        ));
        
        // Failed notifications
        $stats['total_failed'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$logsTable} 
             WHERE action IN ('admin_notification_failed', 'user_confirmation_failed') 
             AND created_at >= %s",
            $since
        ));
        
        // By type
        $stats['admin_notifications'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$logsTable} 
             WHERE action = 'admin_notification_sent' 
             AND created_at >= %s",
            $since
        ));
        
        $stats['user_confirmations'] = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$logsTable} 
             WHERE action = 'user_confirmation_sent' 
             AND created_at >= %s",
            $since
        ));
        
        // Recent activity (last 10)
        $stats['recent_activity'] = $wpdb->get_results($wpdb->prepare(
            "SELECT action, submission_id, form_id, metadata, created_at 
             FROM {$logsTable} 
             WHERE created_at >= %s 
             ORDER BY created_at DESC 
             LIMIT 10",
            $since
        ), ARRAY_A);
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        return $stats;
    }

    /**
     * Log notification event
     * 
     * @param string $action
     * @param int|null $submissionId
     * @param int|null $formId
     * @param array $metadata
     */
    private function logNotification(string $action, ?int $submissionId = null, ?int $formId = null, array $metadata = [])
    {
        global $wpdb;
        $logsTable = $wpdb->prefix . 'formax_notification_logs';
        
        // Check if logs table exists, create if not
        $this->ensureLogsTableExists();
        
        $wpdb->insert(
            $logsTable,
            [
                'action' => $action,
                'submission_id' => $submissionId,
                'form_id' => $formId,
                'metadata' => !empty($metadata) ? wp_json_encode($metadata) : null,
                'created_at' => current_time('mysql')
            ],
            ['%s', '%d', '%d', '%s', '%s']
        );
    }

    /**
     * Ensure notification logs table exists
     */
    private function ensureLogsTableExists()
    {
        global $wpdb;
        $logsTable = $wpdb->prefix . 'formax_notification_logs';
        
        // Check if table exists
        $tableExists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM information_schema.tables 
             WHERE table_schema = %s AND table_name = %s",
            DB_NAME,
            $logsTable
        ));
        
        if (!$tableExists) {
            $this->createLogsTable();
        }
    }

    /**
     * Create notification logs table
     */
    private function createLogsTable()
    {
        global $wpdb;
        $logsTable = $wpdb->prefix . 'formax_notification_logs';
        $charsetCollate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$logsTable} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            action varchar(100) NOT NULL,
            submission_id bigint(20) unsigned NULL,
            form_id bigint(20) unsigned NULL,
            metadata longtext NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_action (action),
            KEY idx_submission_id (submission_id),
            KEY idx_form_id (form_id),
            KEY idx_created_at (created_at)
        ) {$charsetCollate};";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Cleanup old notification logs
     * 
     * @param int $days Keep logs for this many days (default 90)
     * @return int Number of logs deleted
     */
    public function cleanupOldLogs(int $days = 90): int
    {
        global $wpdb;
        $logsTable = $wpdb->prefix . 'formax_notification_logs';
        
        $cutoffDate = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$logsTable} WHERE created_at < %s",
            $cutoffDate
        ));
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        return (int) $deleted;
    }
}
