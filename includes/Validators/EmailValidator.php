<?php
/**
 * Email Validator
 *
 * @package FormaX
 */

namespace FormaX\Validators;

use FormaX\Abstracts\AbstractValidator;
use FormaX\Interfaces\ValidationResult;

class EmailValidator extends AbstractValidator {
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

        // Use WordPress is_email function
        if (!is_email($value)) {
            return ValidationResult::error(
                __('Please enter a valid email address', 'formax-lite')
            );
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
        return isset($field['type']) && $field['type'] === 'email';
    }
}
