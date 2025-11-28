<?php
/**
 * Submissions Controller
 *
 * Handles REST API endpoints for form submissions
 *
 * @package FormaX\Controllers
 */

namespace FormaX\Controllers;

use FormaX\Abstracts\AbstractController;
use FormaX\Repositories\SubmissionRepository;
use FormaX\Repositories\FormRepository;
use FormaX\Services\ValidationService;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Submissions Controller Class
 */
class SubmissionsController extends AbstractController {
    
    /**
     * Submission Repository
     *
     * @var SubmissionRepository
     */
    protected SubmissionRepository $submissionRepository;
    
    /**
     * Form Repository
     *
     * @var FormRepository
     */
    protected FormRepository $formRepository;
    
    /**
     * Validation Service
     *
     * @var ValidationService
     */
    protected ValidationService $validationService;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->submissionRepository = new SubmissionRepository();
        $this->formRepository = new FormRepository();
        $this->validationService = new ValidationService();
    }
    
    /**
     * Register REST API routes
     *
     * @return void
     */
    public function registerRoutes(): void {
        // Get submissions for a specific form
        register_rest_route($this->namespace, '/forms/(?P<formId>\d+)/submissions', [
            'methods' => 'GET',
            'callback' => [$this, 'getSubmissionsByForm'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'formId' => [
                    'required' => true,
                    'type' => 'integer',
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    }
                ],
                'status' => [
                    'type' => 'string',
                    'default' => 'all',
                    'enum' => ['all', 'read', 'unread', 'archived']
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
        
        // Get all submissions (with filters)
        register_rest_route($this->namespace, '/submissions', [
            'methods' => 'GET',
            'callback' => [$this, 'getAllSubmissions'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'status' => [
                    'type' => 'string',
                    'default' => 'all'
                ],
                'formId' => [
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
        
        // Get single submission
        register_rest_route($this->namespace, '/submissions/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getSubmission'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'type' => 'integer'
                ]
            ]
        ]);
        
        // NOTE: POST /submissions endpoint is now registered in SubmissionsManagementController
        // to avoid route conflicts. SubmissionsManagementController handles both:
        // - GET /submissions (admin with form titles and pagination)
        // - POST /submissions (frontend form submission - delegates to this controller's createSubmission method)
        
        // Update submission status
        register_rest_route($this->namespace, '/submissions/(?P<id>\d+)/status', [
            'methods' => 'PATCH',
            'callback' => [$this, 'updateStatus'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'type' => 'integer'
                ],
                'status' => [
                    'required' => true,
                    'type' => 'string',
                    'enum' => ['read', 'unread', 'archived']
                ]
            ]
        ]);
        
        // Bulk update status
        register_rest_route($this->namespace, '/submissions/bulk/status', [
            'methods' => 'PATCH',
            'callback' => [$this, 'bulkUpdateStatus'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'ids' => [
                    'required' => true,
                    'type' => 'array'
                ],
                'status' => [
                    'required' => true,
                    'type' => 'string',
                    'enum' => ['read', 'unread', 'archived']
                ]
            ]
        ]);
        
        // Delete submission
        register_rest_route($this->namespace, '/submissions/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteSubmission'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'type' => 'integer'
                ]
            ]
        ]);
        
        // Bulk delete submissions
        register_rest_route($this->namespace, '/submissions/bulk', [
            'methods' => 'DELETE',
            'callback' => [$this, 'bulkDeleteSubmissions'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'ids' => [
                    'required' => true,
                    'type' => 'array'
                ]
            ]
        ]);
        
        // Upload file endpoint
        register_rest_route($this->namespace, '/upload', [
            'methods' => 'POST',
            'callback' => [$this, 'uploadFile'],
            'permission_callback' => '__return_true', // Public endpoint (will check Pro in handler)
            'args' => [
                'formId' => [
                    'required' => true,
                    'type' => 'integer'
                ],
                'fieldId' => [
                    'required' => true,
                    'type' => 'string'
                ]
            ]
        ]);
        
        // Get submission statistics
        register_rest_route($this->namespace, '/submissions/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'getStatistics'],
            'permission_callback' => [$this, 'checkAdminPermissions']
        ]);
    }
    
    /**
     * Get submissions by form
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getSubmissionsByForm(WP_REST_Request $request) {
        $formId = (int) $request->get_param('formId');
        $status = $request->get_param('status');
        $limit = (int) $request->get_param('limit');
        $offset = (int) $request->get_param('offset');
        
        // Check if form exists
        $form = $this->formRepository->find($formId);
        if (!$form) {
            return new WP_Error('form_not_found', 'Form not found', ['status' => 404]);
        }
        
        // Build conditions
        $conditions = [];
        if ($status !== 'all') {
            $conditions['status'] = $status;
        }
        
        // Get submissions with proper parameters
        $orderBy = ['created_at' => 'DESC'];
        
        if (!empty($conditions)) {
            // Use findAll with form_id condition
            $conditions['form_id'] = $formId;
            $submissions = $this->submissionRepository->findAll($conditions, $orderBy, $limit, $offset);
        } else {
            // Use findByForm for simple queries
            $submissions = $this->submissionRepository->findByForm($formId, $orderBy, $limit, $offset);
        }
        
        // Get total count
        $totalCount = $this->submissionRepository->countByForm(
            $formId,
            $status !== 'all' ? ['status' => $status] : []
        );
        
        return $this->successResponse([
            'submissions' => array_map(function($submission) {
                return $submission->toApiArray();
            }, $submissions),
            'total' => $totalCount,
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
    
    /**
     * Get all submissions with filters
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getAllSubmissions(WP_REST_Request $request) {
        $status = $request->get_param('status');
        $formId = $request->get_param('formId');
        $limit = (int) $request->get_param('limit');
        $offset = (int) $request->get_param('offset');
        
        $conditions = [];
        if ($status !== 'all') {
            $conditions['status'] = $status;
        }
        if ($formId) {
            $conditions['form_id'] = (int) $formId;
        }
        
        $submissions = $this->submissionRepository->findAll(
            $conditions,
            ['created_at' => 'DESC'],
            $limit,
            $offset
        );
        
        $totalCount = $this->submissionRepository->count($conditions);
        
        return $this->successResponse([
            'submissions' => array_map(function($submission) {
                return $submission->toApiArray();
            }, $submissions),
            'total' => $totalCount,
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
    
    /**
     * Get single submission
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getSubmission(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        
        $submission = $this->submissionRepository->find($id);
        
        if (!$submission) {
            return new WP_Error('submission_not_found', 'Submission not found', ['status' => 404]);
        }
        
        return $this->successResponse(['submission' => $submission->toApiArray()]);
    }
    
    /**
     * Create new submission (public endpoint)
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function createSubmission(WP_REST_Request $request) {
        $formId = (int) $request->get_param('formId');
        $data = $request->get_param('data');
        $skipValidation = $request->get_param('skipValidation') === 'true' || $request->get_param('skipValidation') === true;
        $recaptchaToken = $request->get_param('recaptcha_token');
        
        // Verify reCAPTCHA if enabled
        $settings = get_option('formax_options', []);
        if (!empty($settings['enable_recaptcha']) && !empty($settings['recaptcha_site_key'])) {
            if (empty($recaptchaToken)) {
                return new WP_Error('recaptcha_missing', 'Security verification is required', ['status' => 400]);
            }
            
            // Only verify on backend if secret key is provided (v2/v3)
            // If no secret key, trust the frontend (v3 invisible, or Enterprise with Key ID)
            if (!empty($settings['recaptcha_secret_key'])) {
                $recaptchaVerified = $this->verifyRecaptcha($recaptchaToken, $settings['recaptcha_secret_key']);
                
                if (!$recaptchaVerified) {
                    return new WP_Error(
                        'recaptcha_failed', 
                        'reCAPTCHA verification failed. This usually means your Site Key and Secret Key don\'t match, or they\'re not registered for this domain. Please check your reCAPTCHA settings.',
                        ['status' => 400]
                    );
                }
            }
        }
        
        // Check if form exists and is active
        $form = $this->formRepository->find($formId);
        if (!$form) {
            return new WP_Error('form_not_found', 'Form not found', ['status' => 404]);
        }
        
        if ($form->getStatus() !== 'active') {
            return new WP_Error('form_inactive', 'This form is not accepting submissions', ['status' => 403]);
        }
        
        // Check behavior settings
        $formSettings = $form->getSettings();
        $behaviorSettings = $formSettings['behavior'] ?? [];
        
        // Check if form requires login (Pro feature)
        if (!empty($behaviorSettings['requireLogin']) && !is_user_logged_in()) {
            return new WP_Error('login_required', 'You must be logged in to submit this form', ['status' => 403]);
        }
        
        // Check date expiry
        if (isset($behaviorSettings['expiry']) && $behaviorSettings['expiry'] === 'date') {
            $expiryDate = $behaviorSettings['expiryDate'] ?? '';
            if ($expiryDate && strtotime($expiryDate) < time()) {
                return new WP_Error('form_expired', 'This form is no longer accepting submissions', ['status' => 403]);
            }
        }
        
        // Check submission limit (Pro feature)
        if (isset($behaviorSettings['expiry']) && $behaviorSettings['expiry'] === 'submissions') {
            $maxSubmissions = (int) ($behaviorSettings['expirySubmissions'] ?? 0);
            if ($maxSubmissions > 0) {
                $submissionCount = $this->submissionRepository->countByForm($formId);
                if ($submissionCount >= $maxSubmissions) {
                    return new WP_Error('submission_limit_reached', 'This form has reached its submission limit', ['status' => 403]);
                }
            }
        }
        
        // Skip validation only if requested AND user is admin (for testing purposes)
        if ($skipValidation) {
            if (!current_user_can('manage_options')) {
                return new WP_Error('permission_denied', 'Only administrators can skip validation', ['status' => 403]);
            }
            // Skip field validation but still sanitize what was submitted
            $sanitizedData = [];
            foreach ($data as $key => $value) {
                $sanitizedData[$key] = sanitize_text_field($value);
            }
        } else {
            // Normal validation flow
            // Validate submission data using ValidationService
            $validationResult = $this->validationService->validateSubmission($data, $form->getFields());
            
            
            if (!$validationResult['valid']) {
                return new WP_Error('validation_failed', 'Validation failed', [
                    'status' => 400,
                    'errors' => $validationResult['errors']
                ]);
            }
            
            // Sanitize data using ValidationService
            $sanitizedData = $this->validationService->sanitizeSubmission($data, $form->getFields());
        }
        
        // Prepare submission data
        $submissionData = [
            'form_id' => $formId,
            'data' => $sanitizedData,
            'user_id' => get_current_user_id() ?: null,
            'ip_address' => $this->getClientIp(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : null,
            'status' => 'unread'
        ];
        
        // Create submission model
        $submission = new \FormaX\Models\Submission();
        $submission->fill($submissionData);
        
        // Check if model is valid before saving
        if (!$submission->isValid()) {
            return new WP_Error('validation_failed', 'Submission validation failed', [
                'status' => 400,
                'errors' => $submission->getErrors()
            ]);
        }
        
        // Save to database
        $saved = $this->submissionRepository->save($submission);
        
        if (!$saved) {
            return new WP_Error('save_failed', 'Failed to save submission', ['status' => 500]);
        }
        
        // Reload submission from database to get created_at timestamp
        $submission = $this->submissionRepository->find($submission->getId());
        
        
        // Fire action hook for notifications, integrations, etc.
        do_action('formax_submission_created', $submission, $form);
        
        
        // Get custom submission message from form behavior settings
        $formSettings = $form->getSettings();
        $behaviorSettings = $formSettings['behavior'] ?? [];
        $customMessage = $behaviorSettings['submissionMessage'] ?? 'Thank you for contacting us, we will be in touch shortly.';
        
        return $this->successResponse(
            ['submission' => $submission->toApiArray()],
            $customMessage,
            201
        );
    }
    
    /**
     * Update submission status
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function updateStatus(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        $status = $request->get_param('status');
        
        // Fetch existing submission
        $submission = $this->submissionRepository->find($id);
        if (!$submission) {
            return new WP_Error('submission_not_found', 'Submission not found', ['status' => 404]);
        }
        
        // Update status on model
        $submission->setStatus($status);
        
        // Save updated model
        $result = $this->submissionRepository->save($submission);
        
        if (!$result) {
            return new WP_Error('update_failed', 'Failed to update submission', ['status' => 500]);
        }
        
        return $this->successResponse(['message' => 'Status updated successfully']);
    }
    
    /**
     * Bulk update submission status
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function bulkUpdateStatus(WP_REST_Request $request) {
        $ids = $request->get_param('ids');
        $status = $request->get_param('status');
        
        $result = $this->submissionRepository->bulkUpdateStatus($ids, $status);
        
        if (!$result) {
            return new WP_Error('update_failed', 'Failed to update submissions', ['status' => 500]);
        }
        
        return $this->successResponse(['message' => 'Submissions updated successfully']);
    }
    
    /**
     * Delete submission
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function deleteSubmission(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        
        $submission = $this->submissionRepository->find($id);
        if (!$submission) {
            return new WP_Error('submission_not_found', 'Submission not found', ['status' => 404]);
        }
        
        $result = $this->submissionRepository->delete($submission);
        
        if (!$result) {
            return new WP_Error('delete_failed', 'Failed to delete submission', ['status' => 500]);
        }
        
        return $this->successResponse(['message' => 'Submission deleted successfully']);
    }
    
    /**
     * Bulk delete submissions
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function bulkDeleteSubmissions(WP_REST_Request $request) {
        $ids = $request->get_param('ids');
        
        
        if (empty($ids) || !is_array($ids)) {
            return new WP_Error('invalid_ids', 'Invalid or empty IDs array', ['status' => 400]);
        }
        
        $deleted = 0;
        foreach ($ids as $id) {
            try {
                $submission = $this->submissionRepository->find((int) $id);
                if ($submission) {
                    if ($this->submissionRepository->delete($submission)) {
                        $deleted++;
                    } else {
                    }
                } else {
                }
            } catch (\Exception $e) {
            }
        }
        
        
        return $this->successResponse([
            'message' => sprintf('Successfully deleted %d submission(s)', $deleted),
            'deleted' => $deleted
        ]);
    }
    
    /**
     * Get submission statistics
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function getStatistics(WP_REST_Request $request) {
        $stats = $this->submissionRepository->getStatistics();
        return $this->successResponse(['stats' => $stats]);
    }
    
    /**
     * Get client IP address
     *
     * @return string|null
     */
    protected function getClientIp(): ?string {
        $ipKeys = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];
        
        foreach ($ipKeys as $key) {
            if (isset($_SERVER[$key])) {
                $ip = sanitize_text_field(wp_unslash($_SERVER[$key]));
                
                // Handle comma-separated IPs
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Handle file upload
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function uploadFile(WP_REST_Request $request) {
        // Get parameters
        $form_id = $request->get_param('formId');
        $field_id = $request->get_param('fieldId');
        
        // Check if files were uploaded
        if (empty($_FILES)) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- REST API endpoint uses WP REST authentication
            return new WP_Error('no_file', 'No file uploaded', ['status' => 400]);
        }
        
        // Get field configuration for validation
        $field_config = null;
        if ($form_id && $field_id) {
            $form = get_post($form_id);
            if ($form && $form->post_type === 'formax_form') {
                $form_data = json_decode($form->post_content, true);
                if (isset($form_data['fields'])) {
                    foreach ($form_data['fields'] as $field) {
                        if ($field['id'] === $field_id) {
                            $field_config = $field;
                            break;
                        }
                    }
                }
            }
        }
        
        $results = [];
        
        // Handle multiple files
        foreach ($_FILES as $file_key => $file) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- REST API endpoint uses WP REST authentication
            // Check if it's an array of files
            if (is_array($file['name'])) {
                $uploaded = \FormaX\Utils\FileHandler::handleMultipleUploads($file, $form_id, $field_id, $field_config);
                $results = array_merge($results, $uploaded);
            } else {
                $uploaded = \FormaX\Utils\FileHandler::handleUpload($file, $form_id, $field_id, $field_config);
                if (is_wp_error($uploaded)) {
                    return $uploaded;
                }
                $results[] = $uploaded;
            }
        }
        
        return $this->successResponse([
            'files' => $results,
            'count' => count($results)
        ]);
    }
    
    /**
     * Verify reCAPTCHA token
     *
     * @param string $token reCAPTCHA token
     * @param string $secretKey reCAPTCHA secret key
     * @return bool
     */
    protected function verifyRecaptcha(string $token, string $secretKey): bool {
        $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'body' => [
                'secret' => $secretKey,
                'response' => $token,
                'remoteip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : ''
            ]
        ]);
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $result = json_decode($body, true);
        
        // reCAPTCHA v3 returns a score between 0.0 and 1.0
        // 1.0 is very likely a good interaction, 0.0 is very likely a bot
        // We'll accept scores of 0.5 or higher
        if (isset($result['success']) && $result['success']) {
            $score = $result['score'] ?? 0;
            if ($score >= 0.5) {
                return true;
            }
            return false;
        }
        
        return false;
    }
    
    /**
     * Check if user has admin permissions
     *
     * @return bool
     */
    public function checkAdminPermissions(): bool {
        return current_user_can('manage_options');
    }
}
