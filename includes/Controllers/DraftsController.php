<?php
/**
 * Drafts Controller
 *
 * Handles REST API endpoints for form drafts (Save and Continue feature)
 *
 * @package FormaX\Controllers
 */

namespace FormaX\Controllers;

use FormaX\Abstracts\AbstractController;
use FormaX\Repositories\DraftRepository;
use FormaX\Repositories\FormRepository;
use FormaX\Models\Draft;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Drafts Controller Class
 */
class DraftsController extends AbstractController {
    
    /**
     * Draft Repository
     *
     * @var DraftRepository
     */
    protected $draftRepository;
    
    /**
     * Form Repository
     *
     * @var FormRepository
     */
    protected $formRepository;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->draftRepository = new DraftRepository();
        $this->formRepository = new FormRepository();
    }
    
    /**
     * Register REST API routes
     *
     * @return void
     */
    public function registerRoutes(): void {
        // Save draft
        register_rest_route($this->namespace, '/forms/(?P<formId>\d+)/save-draft', [
            'methods' => 'POST',
            'callback' => [$this, 'saveDraft'],
            'permission_callback' => '__return_true', // Public endpoint
            'args' => [
                'formId' => [
                    'required' => true,
                    'type' => 'integer',
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    }
                ]
            ]
        ]);
        
        // Resume draft by token
        register_rest_route($this->namespace, '/resume-draft/(?P<token>[a-f0-9]{64})', [
            'methods' => 'GET',
            'callback' => [$this, 'resumeDraft'],
            'permission_callback' => '__return_true', // Public endpoint
            'args' => [
                'token' => [
                    'required' => true,
                    'type' => 'string',
                    'validate_callback' => function($param) {
                        return preg_match('/^[a-f0-9]{64}$/', $param);
                    }
                ]
            ]
        ]);
        
        // Get drafts for a form (admin only)
        register_rest_route($this->namespace, '/forms/(?P<formId>\d+)/drafts', [
            'methods' => 'GET',
            'callback' => [$this, 'getDraftsByForm'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'formId' => [
                    'required' => true,
                    'type' => 'integer'
                ],
                'limit' => [
                    'type' => 'integer',
                    'default' => 50
                ],
                'offset' => [
                    'type' => 'integer',
                    'default' => 0
                ]
            ]
        ]);
        
        // Delete draft (admin only)
        register_rest_route($this->namespace, '/drafts/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteDraft'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'type' => 'integer'
                ]
            ]
        ]);
    }
    
    /**
     * Save or update draft
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function saveDraft(WP_REST_Request $request) {
        $formId = (int) $request->get_param('formId');
        $draftData = $request->get_json_params();
        
        // Check if form exists
        $form = $this->formRepository->find($formId);
        if (!$form) {
            return new WP_Error('form_not_found', 'Form not found', ['status' => 404]);
        }
        
        // Check if Save and Continue is enabled
        $settings = $form->getSettings();
        $behaviorSettings = $settings['behavior'] ?? [];
        if (empty($behaviorSettings['saveAndContinue'])) {
            return new WP_Error('feature_disabled', 'Save and Continue feature is not enabled for this form', ['status' => 400]);
        }
        
        // Validate email is provided
        $userEmail = $draftData['email'] ?? null;
        if (empty($userEmail) || !is_email($userEmail)) {
            return new WP_Error('invalid_email', 'Valid email address is required to save draft', ['status' => 400]);
        }
        
        // Check if draft already exists for this email and form
        $existingDraft = $this->draftRepository->findByEmailAndForm($userEmail, $formId);
        
        if ($existingDraft) {
            // Update existing draft
            $draft = $existingDraft;
            $draft->setDraftData($draftData);
            $draft->setUpdatedAt(current_time('mysql'));
        } else {
            // Create new draft
            $draft = new Draft();
            $draft->setFormId($formId);
            $draft->setToken(Draft::generateToken());
            $draft->setUserEmail($userEmail);
            $draft->setDraftData($draftData);
            $draft->setIpAddress($this->getClientIp());
            
            // Set expiry (30 days from now)
            $expiresAt = gmdate( 'Y-m-d H:i:s', strtotime( '+30 days', current_time( 'timestamp' ) ) );
            $draft->setExpiresAt($expiresAt);
            
            // Set user ID if logged in
            if (is_user_logged_in()) {
                $draft->setUserId(get_current_user_id());
            }
        }
        
        // Save draft
        try {
            $saveResult = $this->draftRepository->save($draft);
            
            if (!$saveResult) {
                return new WP_Error('save_failed', 'Failed to save draft', ['status' => 500]);
            }
            
            // Re-fetch the saved draft to get the ID and other updated fields
            $token = $draft->getToken();
            $savedDraft = $this->draftRepository->findByToken($token);
            
            if (!$savedDraft) {
                return new WP_Error('save_failed', 'Draft saved but could not be retrieved', ['status' => 500]);
            }
        } catch (\Exception $e) {
            return new WP_Error('save_exception', 'Error saving draft: ' . $e->getMessage(), ['status' => 500]);
        }
        
        // Send email with resume link
        $this->sendResumeEmail($savedDraft, $form);
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Draft saved successfully. Check your email for the resume link.',
            'data' => [
                'token' => $savedDraft->getToken(),
                'expires_at' => $savedDraft->getExpiresAt()
            ]
        ], 200);
    }
    
    /**
     * Resume draft by token
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function resumeDraft(WP_REST_Request $request) {
        $token = $request->get_param('token');
        
        // Find draft by token
        $draft = $this->draftRepository->findByToken($token);
        
        if (!$draft) {
            return new WP_Error('draft_not_found', 'Draft not found', ['status' => 404]);
        }
        
        // Check if draft is expired
        if ($draft->isExpired()) {
            return new WP_Error('draft_expired', 'This draft has expired', ['status' => 410]);
        }
        
        // Check if draft is still active
        if ($draft->getStatus() !== 'active') {
            return new WP_Error('draft_inactive', 'This draft is no longer available', ['status' => 410]);
        }
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Draft loaded successfully',
            'data' => [
                'draft_data' => $draft->getDraftData(),
                'user_email' => $draft->getUserEmail(),
                'form_id' => $draft->getFormId(),
                'created_at' => $draft->getCreatedAt(),
                'expires_at' => $draft->getExpiresAt()
            ]
        ], 200);
    }
    
    /**
     * Get drafts by form (admin only)
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getDraftsByForm(WP_REST_Request $request) {
        $formId = (int) $request->get_param('formId');
        $limit = (int) $request->get_param('limit');
        $offset = (int) $request->get_param('offset');
        
        $drafts = $this->draftRepository->findByForm($formId, ['updated_at' => 'DESC'], $limit, $offset);
        $total = $this->draftRepository->countByForm($formId);
        
        return new WP_REST_Response([
            'success' => true,
            'data' => array_map(function($draft) {
                return $draft->toArray();
            }, $drafts),
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset
        ], 200);
    }
    
    /**
     * Delete draft (admin only)
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function deleteDraft(WP_REST_Request $request) {
        $draftId = (int) $request->get_param('id');
        
        $result = $this->draftRepository->delete($draftId);
        
        if (!$result) {
            return new WP_Error('delete_failed', 'Failed to delete draft', ['status' => 500]);
        }
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Draft deleted successfully'
        ], 200);
    }
    
    /**
     * Send resume email to user
     *
     * @param Draft $draft
     * @param object $form
     * @return bool
     */
    protected function sendResumeEmail($draft, $form): bool {
        $userEmail = $draft->getUserEmail();
        $token = $draft->getToken();
        $formId = $draft->getFormId();
        $formTitle = $form->getTitle();
        
        // Get the form's page URL (where the shortcode is embedded)
        // We need to find the page that contains this form
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time query to find page with form shortcode
        $pageId = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} 
            WHERE post_status = 'publish' 
            AND post_content LIKE %s 
            LIMIT 1",
            '%[formax id="' . $formId . '"%'
        ));
        
        $baseUrl = $pageId ? get_permalink($pageId) : home_url();
        
        // Build resume URL
        $resumeUrl = add_query_arg([
            'formax_resume' => $token,
            'form_id' => $formId
        ], $baseUrl);
        
        // Format expiry date
        $expiryDate = gmdate( 'F j, Y', strtotime( $draft->getExpiresAt() ) );
        $expiryTime = gmdate( 'g:i A', strtotime( $draft->getExpiresAt() ) );
        
        // Get site name
        $siteName = get_bloginfo('name');
        $siteUrl = home_url();
        
        // Email subject
        $subject = sprintf('[%s] Resume Your Form: %s', $siteName, $formTitle);
        
        // HTML email template
        $message = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc_html($subject) . '</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f5f5;">
    <table role="presentation" style="width: 100%; border-collapse: collapse; background-color: #f5f5f5;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <!-- Email Container -->
                <table role="presentation" style="max-width: 600px; width: 100%; border-collapse: collapse; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="padding: 40px 40px 30px; text-align: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 600; letter-spacing: -0.5px;">
                                ðŸ“ Continue Your Form
                            </h1>
                        </td>
                    </tr>
                    
                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="margin: 0 0 20px; color: #333333; font-size: 16px; line-height: 1.6;">
                                Hello,
                            </p>
                            
                            <p style="margin: 0 0 25px; color: #333333; font-size: 16px; line-height: 1.6;">
                                You recently saved your progress on the form <strong>"' . esc_html($formTitle) . '"</strong>. We\'ve saved your information so you can pick up right where you left off.
                            </p>
                            
                            <!-- Info Box -->
                            <div style="background-color: #f8f9fa; border-left: 4px solid #667eea; padding: 15px 20px; margin: 25px 0; border-radius: 4px;">
                                <p style="margin: 0; color: #495057; font-size: 14px; line-height: 1.5;">
                                    <strong style="color: #333;">ðŸ“… Saved:</strong> ' . esc_html( gmdate( 'F j, Y \\a\\t g:i A' ) ) . '<br>
                                    <strong style="color: #333;">â° Expires:</strong> ' . esc_html($expiryDate) . ' at ' . esc_html($expiryTime) . '
                                </p>
                            </div>
                            
                            <!-- CTA Button -->
                            <table role="presentation" style="width: 100%; margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="' . esc_url($resumeUrl) . '" style="display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; text-decoration: none; border-radius: 6px; font-size: 16px; font-weight: 600; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4); transition: transform 0.2s;">
                                            Continue Filling Form â†’
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="margin: 25px 0 0; color: #6c757d; font-size: 14px; line-height: 1.6;">
                                Or copy and paste this link into your browser:
                            </p>
                            <p style="margin: 8px 0 0; padding: 12px; background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; word-break: break-all; font-size: 13px; color: #495057;">
                                ' . esc_html($resumeUrl) . '
                            </p>
                            
                            <!-- Security Note -->
                            <div style="margin-top: 30px; padding-top: 25px; border-top: 1px solid #e9ecef;">
                                <p style="margin: 0; color: #6c757d; font-size: 13px; line-height: 1.5;">
                                    <strong style="color: #495057;">ðŸ”’ Security Note:</strong> This link is unique to you and will expire on <strong>' . esc_html($expiryDate) . '</strong>. If you didn\'t request this, you can safely ignore this email.
                                </p>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 30px 40px; background-color: #f8f9fa; border-radius: 0 0 8px 8px; border-top: 1px solid #e9ecef;">
                            <p style="margin: 0 0 10px; color: #6c757d; font-size: 14px; text-align: center;">
                                This email was sent by <a href="' . esc_url($siteUrl) . '" style="color: #667eea; text-decoration: none; font-weight: 600;">' . esc_html($siteName) . '</a>
                            </p>
                            <p style="margin: 0; color: #adb5bd; font-size: 12px; text-align: center;">
                                Â© ' . gmdate( 'Y' ) . ' ' . esc_html($siteName) . '. All rights reserved.
                            </p>
                        </td>
                    </tr>
                    
                </table>
                
                <!-- Footer Text -->
                <p style="margin: 20px 0 0; color: #adb5bd; font-size: 12px; text-align: center; max-width: 600px;">
                    Need help? Contact us at <a href="mailto:' . esc_attr(get_option('admin_email')) . '" style="color: #667eea; text-decoration: none;">' . esc_html(get_option('admin_email')) . '</a>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>';
        
        // Set headers for HTML email
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $siteName . ' <' . get_option('admin_email') . '>'
        );
        
        // Send email
        return wp_mail($userEmail, $subject, $message, $headers);
    }
    
    /**
     * Get client IP address
     *
     * @return string
     */
    protected function getClientIp(): string {
        $ip = '';
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- IP addresses don't need unslashing, sanitized before return
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }
        
        return sanitize_text_field($ip);
    }
}
