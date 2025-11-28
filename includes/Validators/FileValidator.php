<?php
/**
 * File Validator
 *
 * @package FormaX
 */

namespace FormaX\Validators;

use FormaX\Abstracts\AbstractValidator;
use FormaX\Interfaces\ValidationResult;

class FileValidator extends AbstractValidator {
    /**
     * Validate the value
     *
     * @param mixed $value
     * @param array $field
     * @return ValidationResult
     */
    protected function validate($value, array $field): ValidationResult {
        if (!$this->applies($field)) {
            return ValidationResult::success();
        }

        // Skip validation if value is empty (required validator handles this)
        if (empty($value)) {
            return ValidationResult::success();
        }

        // Check if this is a single file object (associative array with 'filename' key)
        if (is_array($value) && isset($value['filename'])) {
            // Single file object
            return $this->validateSingleFile($value, $field);
        }

        // Handle multiple files (indexed array of file objects)
        if (is_array($value)) {
            // Check if it's an indexed array (multiple files)
            $isIndexedArray = array_keys($value) === range(0, count($value) - 1);
            
            if ($isIndexedArray) {
                // Array of file objects, validate each one
                foreach ($value as $fileData) {
                    $result = $this->validateSingleFile($fileData, $field);
                    if (!$result->isValid()) {
                        return $result;
                    }
                }
                return ValidationResult::success();
            } else {
                // Single file object (associative array)
                return $this->validateSingleFile($value, $field);
            }
        }

        // Handle string (legacy format - just a filename or path)
        if (is_string($value)) {
            return $this->validateSingleFile($value, $field);
        }

        // Invalid format
        return ValidationResult::error(__('Invalid file data format', 'formax-lite'));
    }

    /**
     * Validate a single file
     *
     * @param mixed $fileData
     * @param array $field
     * @return ValidationResult
     */
    private function validateSingleFile($fileData, array $field): ValidationResult {
        // Extract filename from file data
        $filename = '';
        
        if (is_array($fileData) && isset($fileData['filename'])) {
            $filename = $fileData['filename'];
        } elseif (is_string($fileData)) {
            $filename = $fileData;
        } else {
            // Log for debugging
            if (is_array($fileData)) {
            }
            // Skip validation for invalid format (don't block submission)
            return ValidationResult::success();
        }

        // If filename is empty, skip validation
        if (empty($filename)) {
            return ValidationResult::success();
        }

        // Validate file type
        if (isset($field['allowedTypes']) && !empty($field['allowedTypes'])) {
            $allowedTypes = is_array($field['allowedTypes']) 
                ? $field['allowedTypes'] 
                : explode(',', $field['allowedTypes']);
            
            // Remove empty values
            $allowedTypes = array_filter($allowedTypes);
            
            if (!empty($allowedTypes)) {
                $fileExtension = pathinfo($filename, PATHINFO_EXTENSION);
                $fileExtension = strtolower($fileExtension);

                // Normalize allowed types
                $normalizedTypes = array_map(function($type) {
                    return strtolower(trim(str_replace('.', '', $type)));
                }, $allowedTypes);

                if (!in_array($fileExtension, $normalizedTypes, true)) {
                    return ValidationResult::error(
                        sprintf(
                            /* translators: 1: uploaded file extension, 2: comma-separated list of allowed file types */
                            __('File type .%1$s is not allowed. Allowed types: %2$s', 'formax-lite'),
                            $fileExtension,
                            implode(', ', $normalizedTypes)
                        )
                    );
                }
            }
        }

        // Validate file size (check against file data if available)
        if (isset($field['maxSize']) && is_array($fileData) && isset($fileData['size'])) {
            $maxSizeBytes = $field['maxSize'] * 1024 * 1024; // Convert MB to bytes
            if ($fileData['size'] > $maxSizeBytes) {
                return ValidationResult::error(
                    sprintf(
                        /* translators: %d: maximum allowed file size in megabytes */
                        __('File size exceeds maximum allowed size of %d MB', 'formax-lite'),
                        $field['maxSize']
                    )
                );
            }
        }

        return ValidationResult::success();
    }

    /**
     * Check if this validator applies to the field
     *
     * @param array $field
     * @return bool
     */
    protected function applies(array $field): bool {
        return isset($field['type']) && $field['type'] === 'file';
    }
}
