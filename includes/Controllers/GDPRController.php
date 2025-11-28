<?php
namespace FormaX\Controllers;

use FormaX\Services\GDPRService;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * GDPR Controller
 * 
 * Handles GDPR compliance endpoints for data protection
 */
class GDPRController extends BaseController
{
    /**
     * @var GDPRService
     */
    private $gdprService;

    public function __construct()
    {
        $this->gdprService = new GDPRService();
    }

    /**
     * Register routes
     */
    public function registerRoutes()
    {
        // Data export request
        register_rest_route(
            'formax/v1',
            '/gdpr/export',
            [
                'methods' => 'POST',
                'callback' => [$this, 'exportUserData'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'email' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($value) {
                            return is_email($value);
                        }
                    ],
                ]
            ]
        );

        // Data anonymization request
        register_rest_route(
            'formax/v1',
            '/gdpr/anonymize',
            [
                'methods' => 'POST',
                'callback' => [$this, 'anonymizeUserData'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'email' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($value) {
                            return is_email($value);
                        }
                    ],
                ]
            ]
        );

        // Data deletion request (right to be forgotten)
        register_rest_route(
            'formax/v1',
            '/gdpr/delete',
            [
                'methods' => 'DELETE',
                'callback' => [$this, 'deleteUserData'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'email' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($value) {
                            return is_email($value);
                        }
                    ],
                    'hard_delete' => [
                        'default' => false,
                        'sanitize_callback' => 'rest_sanitize_boolean',
                    ],
                ]
            ]
        );

        // Apply retention policy
        register_rest_route(
            'formax/v1',
            '/gdpr/retention',
            [
                'methods' => 'POST',
                'callback' => [$this, 'applyRetentionPolicy'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'days' => [
                        'default' => 365,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => function($value) {
                            return $value > 0 && $value <= 3650; // Max 10 years
                        }
                    ],
                    'form_ids' => [
                        'default' => [],
                        'sanitize_callback' => function($value) {
                            return array_map('absint', (array) $value);
                        }
                    ],
                ]
            ]
        );

        // Get consent information
        register_rest_route(
            'formax/v1',
            '/gdpr/consent',
            [
                'methods' => 'GET',
                'callback' => [$this, 'getConsentInfo'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'email' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($value) {
                            return is_email($value);
                        }
                    ],
                ]
            ]
        );

        // Generate privacy policy text
        register_rest_route(
            'formax/v1',
            '/gdpr/privacy-policy/(?P<form_id>\d+)',
            [
                'methods' => 'GET',
                'callback' => [$this, 'getPrivacyPolicyText'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'form_id' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                    ],
                ]
            ]
        );

        // Apply retention policy
        register_rest_route(
            'formax/v1',
            '/gdpr/retention',
            [
                'methods' => 'POST',
                'callback' => [$this, 'applyRetentionPolicy'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'days' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                        'validate_callback' => function($value) {
                            return $value > 0;
                        }
                    ],
                    'form_ids' => [
                        'required' => false,
                        'default' => [],
                        'sanitize_callback' => function($value) {
                            if (!is_array($value)) {
                                return [];
                            }
                            return array_map('absint', $value);
                        }
                    ],
                ]
            ]
        );
    }

    /**
     * Export user's personal data
     */
    public function exportUserData(WP_REST_Request $request): WP_REST_Response
    {
        $email = $request->get_param('email');
        
        $personalData = $this->gdprService->getUserPersonalData($email);
        
        if (empty($personalData)) {
            return $this->successResponse([
                'message' => 'No personal data found for this email address',
                'data' => []
            ]);
        }

        return $this->successResponse([
            'message' => 'Personal data retrieved successfully',
            'email' => $email,
            'found_submissions' => count($personalData),
            'data' => $personalData
        ]);
    }

    /**
     * Anonymize user's personal data
     */
    public function anonymizeUserData(WP_REST_Request $request): WP_REST_Response
    {
        $email = $request->get_param('email');
        
        $result = $this->gdprService->anonymizeUserData($email);
        
        if ($result['success']) {
            return $this->successResponse([
                'message' => "Successfully anonymized {$result['anonymized_count']} of {$result['total_found']} submissions",
                'anonymized_count' => $result['anonymized_count'],
                'total_found' => $result['total_found']
            ]);
        } else {
            return new WP_Error(
                'anonymization_failed',
                'Failed to anonymize some data',
                [
                    'status' => 500,
                    'errors' => $result['errors'],
                    'partial_success' => $result['anonymized_count'] > 0
                ]
            );
        }
    }

    /**
     * Delete user's personal data
     */
    public function deleteUserData(WP_REST_Request $request): WP_REST_Response
    {
        $email = $request->get_param('email');
        $hardDelete = $request->get_param('hard_delete');
        
        $result = $this->gdprService->deleteUserData($email, !$hardDelete);
        
        if ($result['success']) {
            $deleteType = $result['soft_delete'] ? 'soft deleted' : 'permanently deleted';
            return $this->successResponse([
                'message' => "Successfully {$deleteType} {$result['deleted_count']} of {$result['total_found']} submissions",
                'deleted_count' => $result['deleted_count'],
                'total_found' => $result['total_found'],
                'delete_type' => $deleteType
            ]);
        } else {
            return new WP_Error(
                'deletion_failed',
                'Failed to delete some data',
                [
                    'status' => 500,
                    'errors' => $result['errors'],
                    'partial_success' => $result['deleted_count'] > 0
                ]
            );
        }
    }

    /**
     * Apply data retention policy
     */
    public function applyRetentionPolicy(WP_REST_Request $request): WP_REST_Response
    {
        $days = $request->get_param('days');
        $formIds = $request->get_param('form_ids');
        
        $result = $this->gdprService->applyRetentionPolicy($days, $formIds);
        
        return $this->successResponse([
            'message' => "Retention policy applied successfully",
            'cutoff_date' => $result['cutoff_date'],
            'found_count' => $result['found_count'],
            'deleted_count' => $result['deleted_count'],
            'retention_days' => $result['retention_days']
        ]);
    }

    /**
     * Get consent information for user
     */
    public function getConsentInfo(WP_REST_Request $request): WP_REST_Response
    {
        $email = $request->get_param('email');
        
        $consentInfo = $this->gdprService->getConsentInfo($email);
        
        return $this->successResponse([
            'email' => $email,
            'consent_records' => $consentInfo
        ]);
    }

    /**
     * Get privacy policy text for form
     */
    public function getPrivacyPolicyText(WP_REST_Request $request): WP_REST_Response
    {
        $formId = $request->get_param('form_id');
        
        $privacyText = $this->gdprService->generatePrivacyPolicyText($formId);
        
        return $this->successResponse([
            'form_id' => $formId,
            'privacy_policy_text' => $privacyText
        ]);
    }

    /**
     * Check if user has admin permissions
     */
    public function checkAdminPermissions(): bool
    {
        return current_user_can('manage_options');
    }
}