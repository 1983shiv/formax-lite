<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- GDPR service uses custom plugin tables and prepared statements

namespace FormaX\Services;

use FormaX\Repositories\SubmissionRepository;
use FormaX\Repositories\FormRepository;

/**
 * GDPR Compliance Service
 * 
 * Handles data protection, retention policies, and user rights
 */
class GDPRService
{
    /**
     * @var SubmissionRepository
     */
    private $submissionRepository;

    /**
     * @var FormRepository
     */
    private $formRepository;

    public function __construct()
    {
        $this->submissionRepository = new SubmissionRepository();
        $this->formRepository = new FormRepository();
    }

    /**
     * Get user's personal data (for data export requests)
     * 
     * @param string $email User's email address
     * @return array
     */
    public function getUserPersonalData(string $email): array
    {
        global $wpdb;
        $submissionsTable = $wpdb->prefix . 'formax_submissions';
        $formsTable = $wpdb->prefix . 'formax_forms';
        
        // Find all submissions containing this email address
        // Search in the 'data' column (JSON) across ALL forms
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $submissions = $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, f.title as form_title, f.fields as form_fields 
             FROM {$submissionsTable} s 
             LEFT JOIN {$formsTable} f ON s.form_id = f.id 
             WHERE s.data LIKE %s 
             ORDER BY s.created_at DESC",
            '%' . $wpdb->esc_like($email) . '%'
        ), ARRAY_A);
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $personalData = [];
        
        if (empty($submissions)) {
            return $personalData;
        }
        
        foreach ($submissions as $submission) {
            $data = json_decode($submission['data'], true) ?: [];
            
            // Verify this submission actually contains the user's email
            $hasEmail = false;
            foreach ($data as $field => $value) {
                if (is_string($value) && stripos($value, $email) !== false) {
                    $hasEmail = true;
                    break;
                }
            }
            
            if ($hasEmail) {
                // Get field labels from form schema
                $formFields = json_decode($submission['form_fields'], true) ?: [];
                $fieldLabels = [];
                foreach ($formFields as $field) {
                    if (isset($field['id']) && isset($field['label'])) {
                        $fieldLabels[$field['id']] = $field['label'];
                    }
                }
                
                // Map submission data to use field labels instead of IDs
                $labeledData = [];
                foreach ($data as $fieldId => $value) {
                    $label = $fieldLabels[$fieldId] ?? ucwords(str_replace(['_', '-'], ' ', $fieldId));
                    $labeledData[$label] = $value;
                }
                
                $personalData[] = [
                    'submission_id' => $submission['id'],
                    'form_id' => $submission['form_id'],
                    'form_title' => $submission['form_title'] ?: 'Unknown Form',
                    'submitted_at' => $submission['created_at'],
                    'status' => $submission['status'],
                    'data' => $labeledData, // Now using field labels
                    'ip_address' => $submission['ip_address'] ?? null,
                    'user_agent' => $submission['user_agent'] ?? null
                ];
            }
        }

        return $personalData;
    }

    /**
     * Anonymize user's personal data
     * 
     * @param string $email User's email address
     * @return array Result with success status and details
     */
    public function anonymizeUserData(string $email): array
    {
        $personalData = $this->getUserPersonalData($email);
        $anonymizedCount = 0;
        $errors = [];

        foreach ($personalData as $dataSet) {
            try {
                $submission = $this->submissionRepository->find($dataSet['submission_id']);
                if ($submission) {
                    $data = $submission->getData();
                    $anonymizedData = $this->anonymizeDataFields($data, $email);
                    
                    $submission->setData($anonymizedData);
                    $submission->setStatus('archived'); // Mark as archived after anonymization
                    
                    if ($this->submissionRepository->save($submission)) {
                        $anonymizedCount++;
                    } else {
                        $errors[] = "Failed to anonymize submission {$dataSet['submission_id']}";
                    }
                }
            } catch (Exception $e) {
                $errors[] = "Error anonymizing submission {$dataSet['submission_id']}: " . $e->getMessage();
            }
        }

        return [
            'success' => empty($errors),
            'anonymized_count' => $anonymizedCount,
            'total_found' => count($personalData),
            'errors' => $errors
        ];
    }

    /**
     * Delete user's personal data (right to be forgotten)
     * 
     * @param string $email User's email address
     * @param bool $softDelete Whether to soft delete (mark as deleted) or hard delete
     * @return array Result with success status and details
     */
    public function deleteUserData(string $email, bool $softDelete = true): array
    {
        $personalData = $this->getUserPersonalData($email);
        $deletedCount = 0;
        $errors = [];

        foreach ($personalData as $dataSet) {
            try {
                if ($softDelete) {
                    // Soft delete: mark as deleted but keep record for compliance
                    $submission = $this->submissionRepository->find($dataSet['submission_id']);
                    if ($submission) {
                        $submission->setStatus('deleted');
                        $submission->setData(['deleted_on' => gmdate('Y-m-d H:i:s'), 'deleted_reason' => 'GDPR_REQUEST']);
                        
                        if ($this->submissionRepository->save($submission)) {
                            $deletedCount++;
                        } else {
                            $errors[] = "Failed to soft delete submission {$dataSet['submission_id']}";
                        }
                    }
                } else {
                    // Hard delete: completely remove from database
                    if ($this->submissionRepository->delete($dataSet['submission_id'])) {
                        $deletedCount++;
                    } else {
                        $errors[] = "Failed to hard delete submission {$dataSet['submission_id']}";
                    }
                }
            } catch (Exception $e) {
                $errors[] = "Error deleting submission {$dataSet['submission_id']}: " . $e->getMessage();
            }
        }

        return [
            'success' => empty($errors),
            'deleted_count' => $deletedCount,
            'total_found' => count($personalData),
            'soft_delete' => $softDelete,
            'errors' => $errors
        ];
    }

    /**
     * Apply data retention policy
     * 
     * @param int $days Keep data for this many days
     * @param array $formIds Specific form IDs to apply policy to (empty for all)
     * @return array Result with deletion counts
     */
    public function applyRetentionPolicy(int $days = 365, array $formIds = []): array
    {
        $cutoffDate = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
        
        global $wpdb;
        $submissionsTable = $wpdb->prefix . 'formax_submissions';
        
        // Build query based on form IDs
        if (!empty($formIds)) {
            $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
            $sql = "SELECT id, form_id FROM {$submissionsTable} 
                    WHERE created_at < %s AND form_id IN ({$placeholders})";
            $params = array_merge([$cutoffDate], $formIds);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from schema, placeholders properly escaped
            $query = $wpdb->prepare($sql, $params);
        } else {
            $sql = "SELECT id, form_id FROM {$submissionsTable} WHERE created_at < %s";
            $query = $wpdb->prepare($sql, $cutoffDate); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from schema constant
        }
        
        // Get submissions to be deleted
        $submissionsToDelete = $wpdb->get_results($query, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL was prepared above
        
        $deletedCount = 0;
        foreach ($submissionsToDelete as $submissionData) {
            // Fetch the submission model first
            $submission = $this->submissionRepository->find($submissionData['id']);
            if ($submission && $this->submissionRepository->delete($submission)) {
                $deletedCount++;
            }
        }
        
        return [
            'success' => true,
            'cutoff_date' => $cutoffDate,
            'found_count' => count($submissionsToDelete),
            'deleted_count' => $deletedCount,
            'retention_days' => $days
        ];
    }

    /**
     * Get consent tracking information
     * 
     * @param string $email User's email
     * @return array Consent information
     */
    public function getConsentInfo(string $email): array
    {
        $personalData = $this->getUserPersonalData($email);
        $consentInfo = [];
        
        foreach ($personalData as $dataSet) {
            $consentInfo[] = [
                'submission_id' => $dataSet['submission_id'],
                'form_title' => $dataSet['form_title'],
                'submitted_at' => $dataSet['submitted_at'],
                'consent_given' => $this->extractConsentFromData($dataSet['data']),
                'ip_address' => $dataSet['ip_address'] ?? 'Not recorded'
            ];
        }
        
        return $consentInfo;
    }

    /**
     * Generate privacy policy text for forms
     * 
     * @param int $formId Form ID
     * @return string Privacy policy text
     */
    public function generatePrivacyPolicyText(int $formId): string
    {
        $form = $this->formRepository->find($formId);
        if (!$form) {
            return '';
        }
        
        $siteName = get_bloginfo('name');
        $adminEmail = get_option('admin_email');
        
        return "
        <h3>Privacy Notice</h3>
        <p>By submitting this form, you agree that we may collect, store, and process your personal information for the purposes of responding to your inquiry.</p>
        
        <h4>What information we collect:</h4>
        <ul>
            <li>Information you provide in this form</li>
            <li>Your IP address and browser information</li>
            <li>Date and time of submission</li>
        </ul>
        
        <h4>How we use your information:</h4>
        <ul>
            <li>To respond to your inquiry or request</li>
            <li>To improve our services</li>
            <li>To comply with legal obligations</li>
        </ul>
        
        <h4>Your rights:</h4>
        <ul>
            <li>Request access to your personal data</li>
            <li>Request correction of your personal data</li>
            <li>Request deletion of your personal data</li>
            <li>Request restriction of processing</li>
            <li>Object to processing</li>
        </ul>
        
        <p>To exercise these rights or for any privacy-related questions, please contact us at: {$adminEmail}</p>
        
        <p>We will retain your information only as long as necessary for the purposes outlined above or as required by law.</p>
        ";
    }

    /**
     * Anonymize sensitive data fields
     * 
     * @param array $data Original data
     * @param string $email Email to replace
     * @return array Anonymized data
     */
    private function anonymizeDataFields(array $data, string $email): array
    {
        $anonymizedData = [];
        
        foreach ($data as $field => $value) {
            if (is_string($value)) {
                // Replace email addresses
                if (stripos($value, $email) !== false) {
                    $value = str_ireplace($email, '[ANONYMIZED_EMAIL]', $value);
                }
                
                // Anonymize other PII patterns
                $value = $this->anonymizePII($value);
            } elseif (is_array($value)) {
                // Recursively anonymize array values
                $value = array_map(function($item) use ($email) {
                    if (is_string($item) && stripos($item, $email) !== false) {
                        return str_ireplace($email, '[ANONYMIZED_EMAIL]', $item);
                    }
                    return $this->anonymizePII($item);
                }, $value);
            }
            
            $anonymizedData[$field] = $value;
        }
        
        return $anonymizedData;
    }

    /**
     * Anonymize personally identifiable information
     * 
     * @param mixed $value Value to anonymize
     * @return mixed Anonymized value
     */
    private function anonymizePII($value)
    {
        if (!is_string($value)) {
            return $value;
        }
        
        // Phone numbers
        $value = preg_replace('/\b\d{3}[-.]?\d{3}[-.]?\d{4}\b/', '[ANONYMIZED_PHONE]', $value);
        
        // Social Security Numbers (US format)
        $value = preg_replace('/\b\d{3}[-.]?\d{2}[-.]?\d{4}\b/', '[ANONYMIZED_SSN]', $value);
        
        // Credit card numbers (basic pattern)
        $value = preg_replace('/\b\d{4}[-\s]?\d{4}[-\s]?\d{4}[-\s]?\d{4}\b/', '[ANONYMIZED_CC]', $value);
        
        // Names (if the field suggests it's a name)
        if (preg_match('/name/i', $value) && strlen($value) > 2) {
            $value = '[ANONYMIZED_NAME]';
        }
        
        return $value;
    }

    /**
     * Extract consent information from form data
     * 
     * @param array $data Form data (with field labels as keys)
     * @return bool Whether consent was given
     */
    private function extractConsentFromData(array $data): bool
    {
        // Keywords to look for in field labels (case-insensitive)
        $consentKeywords = [
            'consent', 'privacy', 'terms', 'gdpr', 'agreement', 
            'accept', 'agree', 'policy', 'newsletter', 'subscribe'
        ];
        
        foreach ($data as $fieldLabel => $value) {
            // Check if the field label contains consent-related keywords
            $labelLower = strtolower($fieldLabel);
            $containsConsentKeyword = false;
            
            foreach ($consentKeywords as $keyword) {
                if (strpos($labelLower, $keyword) !== false) {
                    $containsConsentKeyword = true;
                    break;
                }
            }
            
            if ($containsConsentKeyword) {
                // Handle array values (checkbox fields can return arrays)
                if (is_array($value)) {
                    // If it's an array and not empty, consent is given
                    if (!empty($value)) {
                        return true;
                    }
                } else {
                    // Check for various positive consent values
                    $valueLower = strtolower(trim((string)$value));
                    if (in_array($valueLower, ['yes', '1', 'true', 'on', 'accepted', 'agree', 'checked', 'i give consent to data processing'])) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }
}