<?php
namespace FormaX\Controllers;

use FormaX\Repositories\SubmissionRepository;
use FormaX\Repositories\FormRepository;
use FormaX\Services\EmailService;
use FormaX\Utils\FileHandler;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Submissions Management Controller
 * 
 * Handles CRUD operations for form submissions
 */
class SubmissionsManagementController extends BaseController
{
    /**
     * @var SubmissionRepository
     */
    private $submissionRepository;

    /**
     * @var FormRepository
     */
    private $formRepository;

    /**
     * @var EmailService
     */
    private $emailService;

    public function __construct()
    {
        $this->submissionRepository = new SubmissionRepository();
        $this->formRepository = new FormRepository();
        $this->emailService = new EmailService();
    }

    /**
     * Register routes
     */
    public function registerRoutes()
    {
        // Get submissions with filters and pagination (Admin)
        // Also register POST for frontend form submission (delegated to SubmissionsController)
        register_rest_route(
            'formax/v1',
            '/submissions',
            [
                [
                    // GET endpoint for admin - retrieve submissions with form titles
                    'methods' => 'GET',
                    'callback' => [$this, 'getSubmissions'],
                    'permission_callback' => [$this, 'checkAdminPermissions'],
                    'args' => [
                        'page' => [
                            'default' => 1,
                            'sanitize_callback' => 'absint',
                        ],
                        'per_page' => [
                            'default' => 20,
                            'sanitize_callback' => 'absint',
                        ],
                        'form' => [
                            'default' => '',
                            'sanitize_callback' => 'sanitize_text_field',
                        ],
                        'status' => [
                            'default' => '',
                            'sanitize_callback' => 'sanitize_text_field',
                        ],
                        'search' => [
                            'default' => '',
                            'sanitize_callback' => 'sanitize_text_field',
                        ],
                        'dateFrom' => [
                            'default' => '',
                            'sanitize_callback' => 'sanitize_text_field',
                        ],
                        'dateTo' => [
                            'default' => '',
                            'sanitize_callback' => 'sanitize_text_field',
                        ],
                    ]
                ],
                [
                    // POST endpoint for frontend - create new submission
                    'methods' => 'POST',
                    'callback' => [$this, 'createSubmission'],
                    'permission_callback' => '__return_true', // Public endpoint
                    'args' => [
                        'formId' => [
                            'required' => true,
                            'sanitize_callback' => 'absint',
                        ],
                        'data' => [
                            'required' => true,
                            'validate_callback' => function($value) {
                                return is_array($value) || is_object($value);
                            }
                        ]
                    ]
                ]
            ]
        );

        // Get single submission
        register_rest_route(
            'formax/v1',
            '/submissions/(?P<id>\d+)',
            [
                'methods' => 'GET',
                'callback' => [$this, 'getSubmission'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                    ],
                ]
            ]
        );

        // Export submission as PDF
        register_rest_route(
            'formax/v1',
            '/submissions/(?P<id>\d+)/export-pdf',
            [
                'methods' => 'GET',
                'callback' => [$this, 'exportSubmissionPDF'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                    ],
                ]
            ]
        );

        // Update submission status
        register_rest_route(
            'formax/v1',
            '/submissions/(?P<id>\d+)/status',
            [
                'methods' => 'PUT',
                'callback' => [$this, 'updateSubmissionStatus'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'sanitize_callback' => 'absint',
                    ],
                    'status' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function($value) {
                            return in_array($value, ['read', 'unread']);
                        }
                    ],
                ]
            ]
        );

        // Bulk delete submissions
        register_rest_route(
            'formax/v1',
            '/submissions/bulk-delete',
            [
                'methods' => 'DELETE',
                'callback' => [$this, 'bulkDeleteSubmissions'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'ids' => [
                        'required' => true,
                        'validate_callback' => function($value) {
                            return is_array($value) && !empty($value);
                        }
                    ],
                ]
            ]
        );

        // Export submissions
        register_rest_route(
            'formax/v1',
            '/submissions/export',
            [
                'methods' => 'GET',
                'callback' => [$this, 'exportSubmissions'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'format' => [
                        'default' => 'csv',
                        'sanitize_callback' => 'sanitize_text_field',
                        'validate_callback' => function($value) {
                            return in_array($value, ['csv', 'json', 'pdf']);
                        }
                    ],
                    'form' => [
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'status' => [
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'dateFrom' => [
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'dateTo' => [
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ]
            ]
        );

        // Get forms for filter dropdown
        register_rest_route(
            'formax/v1',
            '/forms',
            [
                'methods' => 'GET',
                'callback' => [$this, 'getForms'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
            ]
        );

        // Test email notification
        register_rest_route(
            'formax/v1',
            '/test-email',
            [
                'methods' => 'POST',
                'callback' => [$this, 'testEmailNotification'],
                'permission_callback' => [$this, 'checkAdminPermissions'],
                'args' => [
                    'email' => [
                        'required' => true,
                        'sanitize_callback' => 'sanitize_email',
                        'validate_callback' => function($value) {
                            return is_email($value);
                        }
                    ],
                    'form_title' => [
                        'default' => 'Test Form',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ]
            ]
        );
    }

    /**
     * Get submissions with filters and pagination
     */
    public function getSubmissions(WP_REST_Request $request): WP_REST_Response
    {
        $page = $request->get_param('page');
        $perPage = $request->get_param('per_page');
        $offset = ($page - 1) * $perPage;
        
        // Get filters
        $search = $request->get_param('search');
        $dateFrom = $request->get_param('dateFrom');
        $dateTo = $request->get_param('dateTo');
        
        // Build conditions for filtering
        $conditions = [];
        $orderBy = ['s.created_at' => 'DESC'];
        
        if ($formId = $request->get_param('form')) {
            $conditions['s.form_id'] = (int) $formId;
        }
        
        if ($status = $request->get_param('status')) {
            $conditions['s.status'] = $status;
        }
        
        // Build custom WHERE clause for date range and search filtering
        global $wpdb;
        $tableName = $wpdb->prefix . 'formax_submissions';
        
        $whereParts = [];
        $whereParams = [];
        
        // Add regular conditions
        if (!empty($conditions)) {
            foreach ($conditions as $field => $value) {
                $whereParts[] = "{$field} = %s";
                $whereParams[] = $value;
            }
        }
        
        // Add search condition (search in submission data JSON and form title)
        if (!empty($search)) {
            $searchLike = '%' . $wpdb->esc_like($search) . '%';
            $whereParts[] = "(s.data LIKE %s OR f.title LIKE %s OR CAST(s.id AS CHAR) LIKE %s)";
            $whereParams[] = $searchLike;
            $whereParams[] = $searchLike;
            $whereParams[] = $searchLike;
        }
        
        // Add date range conditions
        if (!empty($dateFrom)) {
            $whereParts[] = "s.created_at >= %s";
            $whereParams[] = $dateFrom . ' 00:00:00';
        }
        
        if (!empty($dateTo)) {
            $whereParts[] = "s.created_at <= %s";
            $whereParams[] = $dateTo . ' 23:59:59';
        }
        
        // Build WHERE clause
        $whereClause = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';
        
        // Get submissions with custom query if search or date filters are active
        if (!empty($search) || !empty($dateFrom) || !empty($dateTo)) {
            // Custom query with search and/or date filtering
            $sql = "SELECT s.*, f.title as form_title 
                    FROM {$tableName} s 
                    LEFT JOIN {$wpdb->prefix}formax_forms f ON s.form_id = f.id 
                    {$whereClause} 
                    ORDER BY s.created_at DESC 
                    LIMIT %d OFFSET %d";
            
            $queryParams = array_merge($whereParams, [$perPage, $offset]);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL is prepared on the next line
            $sql = $wpdb->prepare($sql, $queryParams);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL was prepared above, custom plugin table
            $results = $wpdb->get_results($sql, ARRAY_A);
            
            // Convert to expected format
            $submissions = array_map(function($row) {
                return [
                    'id' => (int) $row['id'],
                    'form_id' => (int) $row['form_id'],
                    'form_title' => $row['form_title'] ?? 'Unknown Form',
                    'status' => $row['status'],
                    'data' => is_string($row['data']) ? json_decode($row['data'], true) : $row['data'],
                    'created_at' => $row['created_at'],
                    'updated_at' => $row['updated_at']
                ];
            }, $results);
        } else {
            // Use repository method for simple queries
            $submissions = $this->submissionRepository->findWithForms($conditions, $orderBy, $perPage, $offset);
        }
        
        // Get total count for pagination (must include LEFT JOIN for search)
        if (!empty($search)) {
            $countSql = "SELECT COUNT(*) FROM {$tableName} s 
                        LEFT JOIN {$wpdb->prefix}formax_forms f ON s.form_id = f.id 
                        {$whereClause}";
        } else {
            $countSql = "SELECT COUNT(*) FROM {$tableName} s {$whereClause}";
        }
        
        if (!empty($whereParams)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL is prepared on the next line
            $countSql = $wpdb->prepare($countSql, $whereParams);
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is prepared above, custom plugin table
        $total = (int) $wpdb->get_var($countSql);

        return $this->successResponse([
            'submissions' => $submissions,
            'total' => $total,
            'total_pages' => ceil($total / $perPage),
            'current_page' => $page,
            'per_page' => $perPage
        ]);
    }

    /**
     * Get single submission with details
     */
    public function getSubmission(WP_REST_Request $request): WP_REST_Response
    {
        try {
            $submissionId = $request->get_param('id');
            
            $submission = $this->submissionRepository->find($submissionId);
            
            if (!$submission) {
                return new WP_Error(
                    'submission_not_found',
                    'Submission not found',
                    ['status' => 404]
                );
            }


            // Prepare submission data for API response with proper field handling
            $submissionData = [
                'id' => $submission->getId(),
                'form_id' => $submission->getFormId(),
                'status' => $submission->getStatus(),
                'created_at' => $submission->getCreatedAt() ? $submission->getCreatedAt()->format('Y-m-d H:i:s') : null,
                'updated_at' => $submission->getUpdatedAt() ? $submission->getUpdatedAt()->format('Y-m-d H:i:s') : null
            ];
            
            // Handle data field - it might be a string (JSON) or array
            if (method_exists($submission, 'getData')) {
                $data = $submission->getData();
                $submissionData['data'] = is_array($data) ? $data : (is_string($data) ? json_decode($data, true) : []);
            } else {
                $submissionData['data'] = [];
            }
            
            // Handle meta field - it might be a string (JSON) or array
            if (method_exists($submission, 'getMeta')) {
                $meta = $submission->getMeta();
                $submissionData['meta'] = is_array($meta) ? $meta : (is_string($meta) ? json_decode($meta, true) : []);
            } else {
                $submissionData['meta'] = [];
            }
            
            // Get form details if available
            if ($submission->getFormId()) {
                $form = $this->formRepository->find($submission->getFormId());
                if ($form) {
                    $submissionData['form_title'] = $form->getTitle();
                    $submissionData['form_status'] = $form->getStatus();
                    
                    // Include form fields for field label mapping
                    $fields = $form->getFields();
                    $submissionData['form_fields'] = is_array($fields) ? $fields : (is_string($fields) ? json_decode($fields, true) : []);
                }
            }


            return $this->successResponse([
                'submission' => $submissionData
            ]);
            
        } catch (\Exception $e) {
            return new WP_Error(
                'submission_error',
                'Error retrieving submission: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Create new submission (Frontend form submission)
     * Delegates to SubmissionsController for actual processing
     */
    public function createSubmission(WP_REST_Request $request)
    {
        // Delegate to SubmissionsController
        $submissionsController = new SubmissionsController();
        return $submissionsController->createSubmission($request);
    }

    /**
     * Export submission as PDF
     */
    public function exportSubmissionPDF(WP_REST_Request $request)
    {
        try {
            $submissionId = $request->get_param('id');
            
            $submission = $this->submissionRepository->find($submissionId);
            
            if (!$submission) {
                return new WP_Error(
                    'submission_not_found',
                    'Submission not found',
                    ['status' => 404]
                );
            }

            // Get form details
            $form = null;
            $formTitle = 'Unknown Form';
            $formFields = [];
            if ($submission->getFormId()) {
                $form = $this->formRepository->find($submission->getFormId());
                if ($form) {
                    $formTitle = $form->getTitle();
                    // Get form fields for label mapping
                    $fields = $form->getFields();
                    $formFields = is_array($fields) ? $fields : (is_string($fields) ? json_decode($fields, true) : []);
                }
            }

            // Prepare submission data
            $submissionData = [
                'id' => $submission->getId(),
                'form_title' => $formTitle,
                'status' => $submission->getStatus(),
                'created_at' => $submission->getCreatedAt() ? $submission->getCreatedAt()->format('Y-m-d H:i:s') : 'N/A',
                'data' => method_exists($submission, 'getData') ? $submission->getData() : [],
                'form_fields' => $formFields
            ];

            // Generate HTML content with print-friendly styling
            $html = $this->generatePDFHTML($submissionData);

            // Return HTML that can be saved as PDF using browser's print dialog
            // This is the most reliable cross-platform approach without external dependencies
            header('Content-Type: text/html; charset=UTF-8');
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional HTML output for PDF generation
            echo $html;
            
            exit;
            
        } catch (\Exception $e) {
            return new WP_Error(
                'pdf_export_error',
                'Error exporting PDF: ' . $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Generate HTML content for PDF
     */
    private function generatePDFHTML($submissionData)
    {
        // Get WordPress site information
        $siteName = get_bloginfo('name');
        $siteTagline = get_bloginfo('description');
        $siteUrl = get_bloginfo('url');
        
        // Get custom logo if available
        $customLogoId = get_theme_mod('custom_logo');
        $logoUrl = '';
        if ($customLogoId) {
            $logoImage = wp_get_attachment_image_src($customLogoId, 'full');
            if ($logoImage) {
                $logoUrl = $logoImage[0];
            }
        }
        
        // Use form name for document title
        $documentTitle = !empty($submissionData['form_title']) && $submissionData['form_title'] !== 'Unknown Form' 
            ? $submissionData['form_title'] 
            : 'Form Submission';
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_attr($documentTitle); ?> - Submission #<?php echo esc_attr($submissionData['id']); ?></title>
            <style>
                @page {
                    margin: 1.5cm;
                    size: auto;
                }
                
                @media print {
                    /* Hide browser default headers and footers */
                    @page {
                        margin: 1.5cm;
                        size: auto;
                    }
                    
                    body {
                        margin: 0;
                        padding: 0;
                    }
                    
                    .no-print {
                        display: none !important;
                    }
                    
                    .page-break {
                        page-break-after: always;
                    }
                    
                    .keep-together {
                        page-break-inside: avoid;
                    }
                    
                    /* Remove all default browser headers/footers */
                    header, footer {
                        display: none !important;
                    }
                }
                
                * {
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Segoe UI', Arial, sans-serif;
                    margin: 0;
                    padding: 15px;
                    color: #333;
                    background: white;
                    line-height: 1.5;
                }
                
                /* Print Instructions Box */
                .print-instructions {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 20px;
                    margin-bottom: 30px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                }
                
                .print-instructions h3 {
                    margin-top: 0;
                    margin-bottom: 10px;
                    font-size: 20px;
                }
                
                .print-instructions p {
                    margin: 8px 0;
                    opacity: 0.95;
                }
                
                .print-instructions ol {
                    margin: 15px 0;
                    padding-left: 25px;
                }
                
                .print-instructions li {
                    margin: 8px 0;
                }
                
                .button-group {
                    margin-top: 15px;
                    display: flex;
                    gap: 10px;
                }
                
                .print-button {
                    background: white;
                    color: #667eea;
                    border: none;
                    padding: 12px 24px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 15px;
                    font-weight: 600;
                    transition: all 0.2s;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                }
                
                .print-button:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
                }
                
                .close-button {
                    background: rgba(255, 255, 255, 0.2);
                    color: white;
                    border: 2px solid white;
                    padding: 12px 24px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-size: 15px;
                    font-weight: 600;
                    transition: all 0.2s;
                }
                
                .close-button:hover {
                    background: rgba(255, 255, 255, 0.3);
                }
                
                /* Document Header with Branding */
                .document-header {
                    border-bottom: 3px solid #667eea;
                    padding-bottom: 20px;
                    margin-bottom: 25px;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                
                .header-branding {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    flex: 1;
                }
                
                .site-logo {
                    max-height: 50px;
                    max-width: 120px;
                    height: auto;
                    width: auto;
                }
                
                .site-info h1 {
                    margin: 0 0 4px 0;
                    font-size: 20px;
                    color: #1e293b;
                    font-weight: 700;
                }
                
                .site-tagline {
                    margin: 0;
                    font-size: 13px;
                    color: #64748b;
                    font-style: italic;
                }
                
                .document-title {
                    text-align: right;
                    flex-shrink: 0;
                }
                
                .document-title h2 {
                    margin: 0 0 4px 0;
                    font-size: 18px;
                    color: #667eea;
                    font-weight: 600;
                }
                
                .document-id {
                    margin: 0;
                    font-size: 13px;
                    color: #64748b;
                }
                
                /* Submission Info Section */
                .info-section {
                    margin-bottom: 25px;
                    background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
                    padding: 18px;
                    border-radius: 8px;
                    border-left: 3px solid #667eea;
                }
                
                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 16px;
                }
                
                .info-item {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                }
                
                .info-label {
                    font-weight: 700;
                    color: #667eea;
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                
                .info-value {
                    color: #1e293b;
                    font-size: 14px;
                    font-weight: 500;
                }
                
                .status-badge {
                    display: inline-block;
                    padding: 3px 10px;
                    border-radius: 16px;
                    font-size: 12px;
                    font-weight: 600;
                }
                
                .status-unread {
                    background: #fef3c7;
                    color: #92400e;
                }
                
                .status-read {
                    background: #d1fae5;
                    color: #065f46;
                }
                
                .status-spam {
                    background: #fee2e2;
                    color: #991b1b;
                }
                
                .status-archived {
                    background: #e5e7eb;
                    color: #374151;
                }
                
                /* Data Section */
                .data-section {
                    background: white;
                    padding: 0;
                }
                
                .section-header {
                    background: #1e293b;
                    color: white;
                    padding: 12px 18px;
                    margin: 0 0 20px 0;
                    border-radius: 6px;
                    font-size: 16px;
                    font-weight: 600;
                }
                
                .data-table {
                    width: 100%;
                    border-collapse: collapse;
                    background: white;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                    border-radius: 8px;
                    overflow: hidden;
                }
                
                .data-table tr {
                    border-bottom: 1px solid #e5e7eb;
                    page-break-inside: avoid;
                }
                
                .data-table tr:last-child {
                    border-bottom: none;
                }
                
                .data-table tr:nth-child(even) {
                    background: #f9fafb;
                }
                
                .data-table tr:nth-child(odd) {
                    background: white;
                }
                
                .data-table td {
                    padding: 12px 16px;
                    vertical-align: top;
                }
                
                .data-label {
                    width: 32%;
                    font-weight: 700;
                    color: #1e293b;
                    font-size: 13px;
                    border-right: 2px solid #667eea;
                    background: #f8fafc;
                }
                
                .data-value {
                    width: 68%;
                    color: #475569;
                    font-size: 14px;
                    line-height: 1.5;
                    word-wrap: break-word;
                    white-space: pre-wrap;
                }
                
                .empty-data {
                    text-align: center;
                    padding: 30px;
                    color: #94a3b8;
                    font-style: italic;
                }
                
                /* Footer */
                .document-footer {
                    margin-top: 35px;
                    padding-top: 20px;
                    border-top: 2px solid #e5e7eb;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 12px;
                }
                
                .footer-left {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                }
                
                .footer-right {
                    text-align: right;
                }
                
                .footer-text {
                    font-size: 11px;
                    color: #64748b;
                    margin: 0;
                }
                
                .footer-brand {
                    font-size: 10px;
                    color: #94a3b8;
                    margin: 0;
                }
                
                .generated-date {
                    font-weight: 600;
                    color: #475569;
                }
            </style>
        </head>
        <body>
            <!-- Print Instructions (Hidden when printing) -->
            <div class="print-instructions no-print">
                <h3>ðŸ“„ Ready to Save as PDF</h3>
                <p><strong>Follow these steps to save this submission as a professional PDF:</strong></p>
                <ol>
                    <li>Click the <strong>"Print / Save as PDF"</strong> button below</li>
                    <li>In the print dialog, select <strong>"Save as PDF"</strong> as the destination</li>
                    <li><strong>Important:</strong> In "More settings", disable <strong>"Headers and footers"</strong> to remove date/time and title from top</li>
                    <li>Adjust other settings if needed (margins, orientation, etc.)</li>
                    <li>Click <strong>"Save"</strong> to download your PDF file</li>
                </ol>
                <div class="button-group">
                    <button onclick="window.print()" class="print-button">
                        ðŸ–¨ï¸ Print / Save as PDF
                    </button>
                    <button onclick="window.close()" class="close-button">
                        âœ– Close Window
                    </button>
                </div>
            </div>

            <!-- Document Header with Branding -->
            <div class="document-header keep-together">
                <div class="header-branding">
                    <?php if (!empty($logoUrl)): ?>
                        <img src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($siteName); ?>" class="site-logo">
                    <?php endif; ?>
                    <div class="site-info">
                        <h1><?php echo esc_html($siteName); ?></h1>
                        <?php if (!empty($siteTagline)): ?>
                            <p class="site-tagline"><?php echo esc_html($siteTagline); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="document-title">
                    <h2><?php echo esc_html($documentTitle); ?></h2>
                    <p class="document-id">Submission #<?php echo esc_html($submissionData['id']); ?></p>
                </div>
            </div>
            
            <!-- Submission Information -->
            <div class="info-section keep-together">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Form Name</span>
                        <span class="info-value"><?php echo esc_html($submissionData['form_title']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="info-value">
                            <span class="status-badge status-<?php echo esc_attr(strtolower($submissionData['status'])); ?>">
                                <?php echo esc_html(ucfirst($submissionData['status'])); ?>
                            </span>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Submission Date</span>
                        <span class="info-value"><?php echo esc_html($submissionData['created_at']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Form Data -->
            <div class="data-section">
                <h3 class="section-header">Form Responses</h3>
                <?php if (!empty($submissionData['data']) && is_array($submissionData['data'])): ?>
                    <?php
                    // Build field ID to label mapping
                    $fieldLabels = [];
                    if (!empty($submissionData['form_fields']) && is_array($submissionData['form_fields'])) {
                        foreach ($submissionData['form_fields'] as $field) {
                            if (isset($field['id']) && isset($field['label'])) {
                                $fieldLabels[$field['id']] = $field['label'];
                            }
                        }
                    }
                    ?>
                    <table class="data-table">
                        <tbody>
                            <?php foreach ($submissionData['data'] as $key => $value): ?>
                                <tr>
                                    <td class="data-label">
                                        <?php 
                                        // Use field label if available, otherwise format the key
                                        $label = isset($fieldLabels[$key]) 
                                            ? $fieldLabels[$key] 
                                            : ucwords(str_replace(['_', '-'], ' ', $key));
                                        echo esc_html($label);
                                        ?>
                                    </td>
                                    <td class="data-value">
                                        <?php 
                                        if (is_array($value)) {
                                            echo esc_html(implode(', ', $value));
                                        } elseif (is_bool($value)) {
                                            echo $value ? 'Yes' : 'No';
                                        } elseif (empty($value)) {
                                            echo '<span style="color: #cbd5e1; font-style: italic;">(No response)</span>';
                                        } else {
                                            echo nl2br(esc_html($value));
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-data">
                        <p>No form data available for this submission.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Footer -->
            <div class="document-footer keep-together">
                <div class="footer-left">
                    <p class="footer-text">
                        <strong>Generated:</strong> 
                        <span class="generated-date"><?php echo esc_html( gmdate( 'F j, Y \\a\\t g:i A' ) ); ?></span>
                    </p>
                    <p class="footer-brand">Powered by FormaX Form Builder</p>
                </div>
                <div class="footer-right">
                    <p class="footer-text"><?php echo esc_html($siteUrl); ?></p>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Generate PDF using TCPDF library (if available)
     */
    private function generatePDFWithTCPDF($submissionData, $submissionId)
    {
        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        $pdf->SetCreator('FormaX Form Builder');
        $pdf->SetAuthor('FormaX');
        $pdf->SetTitle('Submission #' . $submissionId);
        
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        $pdf->AddPage();
        
        $html = $this->generatePDFHTML($submissionData);
        $pdf->writeHTML($html, true, false, true, false, '');
        
        $pdf->Output('submission-' . $submissionId . '.pdf', 'D');
    }

    /**
     * Update submission status
     */
    public function updateSubmissionStatus(WP_REST_Request $request): WP_REST_Response
    {
        $submissionId = $request->get_param('id');
        $newStatus = $request->get_param('status');
        
        $submission = $this->submissionRepository->find($submissionId);
        if (!$submission) {
            return new WP_Error(
                'submission_not_found',
                'Submission not found',
                ['status' => 404]
            );
        }
        
        $oldStatus = $submission->getStatus();
        $submission->setStatus($newStatus);
        $success = $this->submissionRepository->save($submission);
        
        if (!$success) {
            return new WP_Error(
                'update_failed',
                'Failed to update submission status',
                ['status' => 500]
            );
        }

        // Trigger status change hook for notifications
        do_action('formax_submission_status_changed', $submission, $oldStatus, $newStatus);

        return $this->successResponse([
            'message' => 'Submission status updated successfully'
        ]);
    }

    /**
     * Bulk delete submissions (Pro Feature)
     */
    public function bulkDeleteSubmissions(WP_REST_Request $request)
    {
        // Check if Pro version is active
        if (!$this->isPro()) {
            return new WP_Error(
                'pro_required',
                'Bulk delete is a Pro feature. Please upgrade to FormaX Pro.',
                ['status' => 403]
            );
        }

        $ids = $request->get_param('ids');
        
        // Validate IDs
        $ids = array_map('absint', $ids);
        $ids = array_filter($ids);
        
        if (empty($ids)) {
            return new WP_Error(
                'invalid_ids',
                'No valid submission IDs provided',
                ['status' => 400]
            );
        }

        $deletedCount = 0;
        $errors = [];
        
        foreach ($ids as $id) {
            try {
                $submission = $this->submissionRepository->find($id);
                
                if (!$submission) {
                    $errors[] = "Submission {$id} not found";
                    continue;
                }
                
                if ($this->submissionRepository->delete($submission)) {
                    $deletedCount++;
                } else {
                    $errors[] = "Failed to delete submission {$id}";
                }
            } catch (\Exception $e) {
                $errors[] = "Error deleting submission {$id}: " . $e->getMessage();
            }
        }

        $response = [
            'message' => "Successfully deleted {$deletedCount} submission(s)",
            'deleted_count' => $deletedCount,
            'total_requested' => count($ids)
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return $this->successResponse($response);
    }

    /**
     * Export submissions
     */
    public function exportSubmissions(WP_REST_Request $request)
    {
        $format = $request->get_param('format');
        $formId = $request->get_param('form');
        $status = $request->get_param('status');
        $dateFrom = $request->get_param('dateFrom');
        $dateTo = $request->get_param('dateTo');

        // Build conditions for filtering
        $conditions = [];
        if ($formId) {
            $conditions['form_id'] = (int) $formId;
        }
        if ($status) {
            $conditions['status'] = $status;
        }
        
        // Get submissions using existing repository methods
        $submissions = $this->submissionRepository->findWithForms($conditions, ['s.created_at' => 'DESC']);
        
        // Apply date filtering if needed
        if ($dateFrom || $dateTo) {
            $submissions = array_filter($submissions, function($submission) use ($dateFrom, $dateTo) {
                $submissionDate = $submission->getCreatedAt();
                if ($dateFrom && $submissionDate < $dateFrom) return false;
                if ($dateTo && $submissionDate > $dateTo . ' 23:59:59') return false;
                return true;
            });
        }

        if (empty($submissions)) {
            return new WP_Error(
                'no_data',
                'No submissions found for export',
                ['status' => 404]
            );
        }

        if ($format === 'csv') {
            return $this->exportToCsv($submissions);
        } elseif ($format === 'pdf') {
            return $this->exportToPdf($submissions);
        } else {
            return $this->exportToJson($submissions);
        }
    }

    /**
     * Export submissions to CSV
     */
    private function exportToCsv(array $submissions)
    {
        // Create temporary file
        $tempFile = tempnam(sys_get_temp_dir(), 'formax_export_');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Required for CSV generation
        $handle = fopen($tempFile, 'w');

        if (!$handle) {
            return new WP_Error(
                'export_failed',
                'Failed to create export file',
                ['status' => 500]
            );
        }

        // Get all unique field names across all submissions
        $allFields = [];
        foreach ($submissions as $submission) {
            // $submission is an array, not an object
            $data = $submission['data'] ?? [];
            if (!empty($data)) {
                $allFields = array_merge($allFields, array_keys($data));
            }
        }
        $allFields = array_unique($allFields);

        // Build field ID to label mapping from form fields
        $fieldLabels = [];
        if (!empty($submissions)) {
            $firstSubmission = $submissions[0];
            if (isset($firstSubmission['form_id'])) {
                $form = $this->formRepository->find($firstSubmission['form_id']);
                if ($form) {
                    $formFields = $form->getFields();
                    $formFields = is_array($formFields) ? $formFields : (is_string($formFields) ? json_decode($formFields, true) : []);
                    
                    foreach ($formFields as $field) {
                        if (isset($field['id']) && isset($field['label'])) {
                            $fieldLabels[$field['id']] = $field['label'];
                        }
                    }
                }
            }
        }

        // Map field IDs to labels for headers
        $fieldHeaders = [];
        foreach ($allFields as $fieldId) {
            $fieldHeaders[] = $fieldLabels[$fieldId] ?? ucwords(str_replace(['_', '-'], ' ', $fieldId));
        }

        // Write header
        $headers = array_merge(
            ['ID', 'Form Title', 'Status', 'Submitted Date'],
            $fieldHeaders
        );
        fputcsv($handle, $headers);

        // Write data rows
        foreach ($submissions as $submission) {
            // $submission is an array, not an object
            $data = $submission['data'] ?? [];
            
            $row = [
                $submission['id'] ?? '',
                $submission['form_title'] ?? '',
                $submission['status'] ?? 'unread',
                $submission['created_at'] ?? ''
            ];

            // Add field data
            foreach ($allFields as $field) {
                $value = $data[$field] ?? '';
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }
                $row[] = $value;
            }

            fputcsv($handle, $row);
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- CSV generation requires direct file operations
        fclose($handle);

        // Send file
        $filename = 'formax-submissions-' . gmdate('Y-m-d-H-i-s') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tempFile));
        
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Required for file download
        readfile($tempFile);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Cleanup of temporary file
        unlink($tempFile);
        
        exit;
    }

    /**
     * Export submissions to JSON
     */
    private function exportToJson(array $submissions)
    {
        $filename = 'formax-submissions-' . gmdate('Y-m-d-H-i-s') . '.json';
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        // $submissions is already an array of arrays from findWithForms()
        // No need to convert - it's already in array format
        
        $exportData = [
            'export_date' => gmdate('Y-m-d H:i:s'),
            'total_submissions' => count($submissions),
            'submissions' => $submissions
        ];
        
        echo json_encode($exportData, JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Export submissions to PDF in tabular format
     */
    private function exportToPdf(array $submissions)
    {
        // Generate HTML content that opens in browser with print-to-PDF functionality
        // Create tabular format for better data analysis
        
        // Get WordPress site information
        $siteName = get_bloginfo('name');
        $siteTagline = get_bloginfo('description');
        $siteUrl = get_bloginfo('url');
        
        // Get custom logo if available
        $customLogoId = get_theme_mod('custom_logo');
        $logoUrl = '';
        if ($customLogoId) {
            $logoImage = wp_get_attachment_image_src($customLogoId, 'full');
            if ($logoImage) {
                $logoUrl = $logoImage[0];
            }
        }
        
        // Get form title from first submission
        $formTitle = 'All Forms';
        if (!empty($submissions) && isset($submissions[0]['form_title'])) {
            $formTitle = $submissions[0]['form_title'];
        }
        
        // Get all unique field names from submissions for table columns
        $allFields = [];
        foreach ($submissions as $submission) {
            if (isset($submission['data']) && is_array($submission['data'])) {
                $allFields = array_merge($allFields, array_keys($submission['data']));
            }
        }
        $allFields = array_unique($allFields);
        sort($allFields); // Sort alphabetically for consistency
        
        // Build field ID to label mapping from form fields
        $fieldLabels = [];
        if (!empty($submissions)) {
            $firstSubmission = $submissions[0];
            if (isset($firstSubmission['form_id'])) {
                $form = $this->formRepository->find($firstSubmission['form_id']);
                if ($form) {
                    $formFields = $form->getFields();
                    $formFields = is_array($formFields) ? $formFields : (is_string($formFields) ? json_decode($formFields, true) : []);
                    
                    foreach ($formFields as $field) {
                        if (isset($field['id']) && isset($field['label'])) {
                            $fieldLabels[$field['id']] = $field['label'];
                        }
                    }
                }
            }
        }
        
        $documentTitle = $formTitle . ' - Submissions Export';
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_attr($documentTitle); ?></title>
            <style>
                @page {
                    margin: 1.5cm 1cm 2cm 1cm;
                    size: A4 landscape; /* Landscape for better table viewing */
                    
                    @bottom-right {
                        content: "<?php echo esc_js($formTitle); ?> Export - Page " counter(page);
                        font-family: Arial, sans-serif;
                        font-size: 9pt;
                        color: #666;
                    }
                }
                
                @media print {
                    body {
                        margin: 0;
                        padding: 0;
                    }
                    .no-print {
                        display: none !important;
                    }
                    .page-break {
                        page-break-after: always;
                    }
                    .keep-together {
                        page-break-inside: avoid;
                    }
                    table {
                        page-break-inside: auto;
                    }
                    tr {
                        page-break-inside: avoid;
                        page-break-after: auto;
                    }
                    thead {
                        display: table-header-group;
                    }
                    tfoot {
                        display: table-footer-group;
                    }
                }
                
                * {
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Segoe UI', Arial, sans-serif;
                    margin: 0;
                    padding: 15px;
                    color: #333;
                    background: white;
                    line-height: 1.4;
                    font-size: 11px;
                }
                
                /* Print Instructions Box */
                .print-instructions {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 15px;
                    margin-bottom: 20px;
                    border-radius: 8px;
                    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                }
                
                .print-instructions h3 {
                    margin-top: 0;
                    margin-bottom: 8px;
                    font-size: 16px;
                }
                
                .print-instructions p {
                    margin: 5px 0;
                    opacity: 0.95;
                    font-size: 13px;
                }
                
                .button-group {
                    margin-top: 12px;
                    display: flex;
                    gap: 8px;
                }
                
                .print-button, .close-button {
                    padding: 8px 16px;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 13px;
                    font-weight: 600;
                    border: none;
                    transition: all 0.2s;
                }
                
                .print-button {
                    background: white;
                    color: #667eea;
                    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                }
                
                .print-button:hover {
                    transform: translateY(-1px);
                    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
                }
                
                .close-button {
                    background: rgba(255, 255, 255, 0.2);
                    color: white;
                    border: 2px solid white;
                }
                
                .close-button:hover {
                    background: rgba(255, 255, 255, 0.3);
                }
                
                /* Document Header */
                .document-header {
                    border-bottom: 2px solid #667eea;
                    padding-bottom: 15px;
                    margin-bottom: 20px;
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                }
                
                .header-branding {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    flex: 1;
                }
                
                .site-logo {
                    max-height: 40px;
                    max-width: 120px;
                    height: auto;
                    width: auto;
                }
                
                .site-info h1 {
                    margin: 0 0 3px 0;
                    font-size: 18px;
                    color: #1e293b;
                    font-weight: 700;
                }
                
                .site-tagline {
                    margin: 0;
                    font-size: 11px;
                    color: #64748b;
                    font-style: italic;
                }
                
                .document-title {
                    text-align: right;
                    flex-shrink: 0;
                }
                
                .document-title h2 {
                    margin: 0 0 3px 0;
                    font-size: 16px;
                    color: #667eea;
                    font-weight: 600;
                }
                
                .export-meta {
                    margin: 0;
                    font-size: 10px;
                    color: #64748b;
                }
                
                /* Export Summary */
                .export-summary {
                    margin-bottom: 20px;
                    background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
                    padding: 12px 15px;
                    border-radius: 6px;
                    border-left: 3px solid #667eea;
                }
                
                .summary-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                    gap: 15px;
                }
                
                .summary-item {
                    display: flex;
                    flex-direction: column;
                    gap: 3px;
                }
                
                .summary-label {
                    font-weight: 700;
                    color: #667eea;
                    font-size: 9px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                
                .summary-value {
                    color: #1e293b;
                    font-size: 12px;
                    font-weight: 500;
                }
                
                /* Table Styles */
                .submissions-table-container {
                    overflow-x: auto;
                    margin-bottom: 20px;
                    border-radius: 6px;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
                }
                
                .submissions-table {
                    width: 100%;
                    border-collapse: collapse;
                    background: white;
                    font-size: 10px;
                }
                
                .submissions-table thead {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                }
                
                .submissions-table th {
                    padding: 8px 6px;
                    text-align: left;
                    font-weight: 600;
                    font-size: 9px;
                    text-transform: uppercase;
                    letter-spacing: 0.3px;
                    border-right: 1px solid rgba(255, 255, 255, 0.2);
                    min-width: 80px;
                    max-width: 120px;
                    word-wrap: break-word;
                    position: sticky;
                    top: 0;
                    z-index: 10;
                }
                
                .submissions-table th:last-child {
                    border-right: none;
                }
                
                .submissions-table td {
                    padding: 6px;
                    border-bottom: 1px solid #e5e7eb;
                    border-right: 1px solid #f3f4f6;
                    vertical-align: top;
                    max-width: 120px;
                    word-wrap: break-word;
                    overflow-wrap: break-word;
                    hyphens: auto;
                }
                
                .submissions-table td:last-child {
                    border-right: none;
                }
                
                .submissions-table tbody tr:nth-child(even) {
                    background: #f9fafb;
                }
                
                .submissions-table tbody tr:hover {
                    background: #f0f9ff;
                }
                
                /* Fixed columns for metadata */
                .col-id {
                    width: 60px;
                    min-width: 60px;
                    max-width: 60px;
                    text-align: center;
                    font-weight: 600;
                    background: #fafbfc !important;
                }
                
                .col-date {
                    width: 100px;
                    min-width: 100px;
                    max-width: 100px;
                    font-size: 9px;
                }
                
                .col-status {
                    width: 70px;
                    min-width: 70px;
                    max-width: 70px;
                    text-align: center;
                }
                
                .status-badge {
                    display: inline-block;
                    padding: 2px 6px;
                    border-radius: 10px;
                    font-size: 8px;
                    font-weight: 600;
                    text-transform: uppercase;
                    white-space: nowrap;
                }
                
                .status-unread {
                    background: #fef3c7;
                    color: #92400e;
                }
                
                .status-read {
                    background: #d1fae5;
                    color: #065f46;
                }
                
                .status-spam {
                    background: #fee2e2;
                    color: #991b1b;
                }
                
                .status-archived {
                    background: #e5e7eb;
                    color: #374151;
                }
                
                .empty-cell {
                    color: #9ca3af;
                    font-style: italic;
                    text-align: center;
                }
                
                /* Footer */
                .document-footer {
                    margin-top: 20px;
                    padding-top: 15px;
                    border-top: 1px solid #e5e7eb;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    font-size: 9px;
                    color: #64748b;
                }
                
                .generated-date {
                    font-weight: 600;
                    color: #475569;
                }
                
                /* Responsive adjustments */
                @media screen and (max-width: 1200px) {
                    .submissions-table {
                        font-size: 9px;
                    }
                    .submissions-table th,
                    .submissions-table td {
                        padding: 4px;
                    }
                }
            </style>
        </head>
        <body>
            <!-- Print Instructions (Hidden when printing) -->
            <div class="print-instructions no-print">
                <h3>ï¿½ Tabular PDF Export Ready</h3>
                <p><strong>Your submissions are formatted in a table for easy analysis:</strong></p>
                <p>â€¢ <strong>Landscape format</strong> for better table viewing â€¢ <strong>Sortable data</strong> in rows and columns</p>
                <div class="button-group">
                    <button onclick="window.print()" class="print-button">
                        ðŸ–¨ï¸ Print / Save as PDF
                    </button>
                    <button onclick="window.close()" class="close-button">
                        âœ– Close Window
                    </button>
                </div>
            </div>

            <!-- Document Header -->
            <div class="document-header keep-together">
                <div class="header-branding">
                    <?php if (!empty($logoUrl)): ?>
                        <img src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($siteName); ?>" class="site-logo">
                    <?php endif; ?>
                    <div class="site-info">
                        <h1><?php echo esc_html($siteName); ?></h1>
                        <?php if (!empty($siteTagline)): ?>
                            <p class="site-tagline"><?php echo esc_html($siteTagline); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="document-title">
                    <h2><?php echo esc_html($documentTitle); ?></h2>
                    <p class="export-meta">Generated on <?php echo esc_html( gmdate( 'F j, Y \\a\\t g:i A' ) ); ?></p>
                </div>
            </div>
            
            <!-- Export Summary -->
            <div class="export-summary keep-together">
                <div class="summary-grid">
                    <div class="summary-item">
                        <span class="summary-label">Form Name</span>
                        <span class="summary-value"><?php echo esc_html($formTitle); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Total Submissions</span>
                        <span class="summary-value"><?php echo count($submissions); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Data Fields</span>
                        <span class="summary-value"><?php echo count($allFields); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Export Date</span>
                        <span class="summary-value"><?php echo esc_html( gmdate( 'F j, Y' ) ); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Submissions Table -->
            <?php if (!empty($submissions)): ?>
                <div class="submissions-table-container">
                    <table class="submissions-table">
                        <thead>
                            <tr>
                                <th class="col-id">ID</th>
                                <th class="col-date">Submitted Date</th>
                                <th class="col-status">Status</th>
                                <?php foreach ($allFields as $fieldId): ?>
                                    <th title="<?php echo esc_attr($fieldId); ?>">
                                        <?php 
                                        // Use field label if available, otherwise format the field ID
                                        $label = isset($fieldLabels[$fieldId]) 
                                            ? $fieldLabels[$fieldId] 
                                            : ucwords(str_replace(['_', '-'], ' ', $fieldId));
                                        echo esc_html($label);
                                        ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $submission): ?>
                                <tr>
                                    <td class="col-id"><?php echo esc_html($submission['id']); ?></td>
                                    <td class="col-date"><?php echo esc_html( gmdate( 'M j, Y', strtotime( $submission['created_at'] ) ) ); ?></td>
                                    <td class="col-status">
                                        <span class="status-badge status-<?php echo esc_attr(strtolower($submission['status'])); ?>">
                                            <?php echo esc_html(ucfirst($submission['status'])); ?>
                                        </span>
                                    </td>
                                    <?php foreach ($allFields as $field): ?>
                                        <td>
                                            <?php 
                                            $value = isset($submission['data'][$field]) ? $submission['data'][$field] : '';
                                            if (is_array($value)) {
                                                echo esc_html(implode(', ', $value));
                                            } elseif (is_bool($value)) {
                                                echo $value ? 'Yes' : 'No';
                                            } elseif (empty($value)) {
                                                echo '<span class="empty-cell">â€”</span>';
                                            } else {
                                                // Truncate long text for table display
                                                $displayText = strlen($value) > 50 ? substr($value, 0, 47) . '...' : $value;
                                                echo esc_html($displayText);
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #9ca3af; font-style: italic;">
                    <p>No submissions found for export.</p>
                </div>
            <?php endif; ?>
            
            <!-- Footer -->
            <div class="document-footer keep-together">
                <div>
                    <strong>Generated:</strong> 
                    <span class="generated-date"><?php echo esc_html( gmdate( 'F j, Y \\a\\t g:i A' ) ); ?></span>
                </div>
                <div><?php echo esc_html($siteUrl); ?></div>
            </div>
        </body>
        </html>
        <?php
        
        $html = ob_get_clean();
        
        // Use the same approach as working individual PDF export
        header('Content-Type: text/html; charset=UTF-8');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentional HTML output for PDF generation
        echo $html;
        exit;
    }

    /**
     * Get forms for filter dropdown
     */
    public function getForms(WP_REST_Request $request): WP_REST_Response
    {
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple query for published forms list
        $forms = $wpdb->get_results(
            "SELECT ID as id, post_title as title 
             FROM {$wpdb->posts} 
             WHERE post_type = 'formax_form' 
             AND post_status = 'publish' 
             ORDER BY post_title ASC"
        );

        return $this->successResponse([
            'forms' => $forms
        ]);
    }

    /**
     * Test email notification
     */
    public function testEmailNotification(WP_REST_Request $request)
    {
        $email = $request->get_param('email');
        $formTitle = $request->get_param('form_title');
        
        $result = $this->emailService->testEmailConfiguration($email, $formTitle);
        
        if ($result) {
            return $this->successResponse([
                'message' => 'Test email sent successfully to ' . $email
            ]);
        } else {
            return new WP_Error(
                'email_failed',
                'Failed to send test email',
                ['status' => 500]
            );
        }
    }

    /**
     * Check if user has admin permissions
     *
     * @param WP_REST_Request $request
     * @return bool
     */
    public function checkAdminPermissions($request = null): bool
    {
        return current_user_can('manage_options');
    }
}
