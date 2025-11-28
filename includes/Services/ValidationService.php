<?php
/**
 * Validation Service
 *
 * Orchestrates validation using Chain of Responsibility pattern
 *
 * @package FormaX
 */

namespace FormaX\Services;

use FormaX\Interfaces\ValidationResult;
use FormaX\Validators\RequiredValidator;
use FormaX\Validators\EmailValidator;
use FormaX\Validators\MinLengthValidator;
use FormaX\Validators\MaxLengthValidator;
use FormaX\Validators\FileValidator;

class ValidationService {
    /**
     * Validate form submission data
     *
     * @param array $data Submitted form data
     * @param array $formFields Form field definitions
     * @return array Array of validation results ['valid' => bool, 'errors' => array]
     */
    public function validateSubmission(array $data, array $formFields): array {
        $errors = [];

        foreach ($formFields as $field) {
            $fieldId = $field['id'] ?? '';
            $fieldValue = $data[$fieldId] ?? null;

            // Build validation chain for this field
            $validator = $this->buildValidationChain();

            // Validate the field
            $result = $validator->handle($fieldValue, $field);

            // Collect errors
            if (!$result->isValid()) {
                $errors[$fieldId] = $result->getErrors();
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Validate a single field
     *
     * @param mixed $value
     * @param array $field
     * @return ValidationResult
     */
    public function validateField($value, array $field): ValidationResult {
        $validator = $this->buildValidationChain();
        return $validator->handle($value, $field);
    }

    /**
     * Build the validation chain
     *
     * @return RequiredValidator
     */
    private function buildValidationChain(): RequiredValidator {
        // Build chain: Required -> Email -> MinLength -> MaxLength -> File
        $required = new RequiredValidator();
        $email = new EmailValidator();
        $minLength = new MinLengthValidator();
        $maxLength = new MaxLengthValidator();
        $file = new FileValidator();

        $required
            ->setNext($email)
            ->setNext($minLength)
            ->setNext($maxLength)
            ->setNext($file);

        return $required;
    }

    /**
     * Sanitize form submission data
     *
     * @param array $data
     * @param array $formFields
     * @return array
     */
    public function sanitizeSubmission(array $data, array $formFields): array {
        $sanitized = [];

        foreach ($formFields as $field) {
            $fieldId = $field['id'] ?? '';
            
            if (!isset($data[$fieldId])) {
                continue;
            }

            $value = $data[$fieldId];

            // Sanitize based on field type
            $sanitized[$fieldId] = $this->sanitizeValue($value, $field);
        }

        return $sanitized;
    }

    /**
     * Sanitize a single value based on field type
     *
     * @param mixed $value
     * @param array $field
     * @return mixed
     */
    private function sanitizeValue($value, array $field) {
        $type = $field['type'] ?? 'text';

        switch ($type) {
            case 'email':
                return sanitize_email($value);

            case 'textarea':
                return sanitize_textarea_field($value);

            case 'number':
                return is_numeric($value) ? (float) $value : 0;

            case 'checkbox':
            case 'radio':
            case 'select':
                if (is_array($value)) {
                    return array_map('sanitize_text_field', $value);
                }
                return sanitize_text_field($value);

            case 'file':
                // File values should already be sanitized during upload
                return $value;

            default:
                return sanitize_text_field($value);
        }
    }
}
