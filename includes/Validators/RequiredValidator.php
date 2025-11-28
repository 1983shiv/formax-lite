<?php
/**
 * Required Field Validator
 *
 * @package FormaX
 */

namespace FormaX\Validators;

use FormaX\Abstracts\AbstractValidator;
use FormaX\Interfaces\ValidationResult;

class RequiredValidator extends AbstractValidator {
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

        // Check if value is empty
        if ($this->isEmpty($value)) {
            return ValidationResult::error(
                __('This field is required', 'formax-lite')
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
        return !empty($field['required']);
    }

    /**
     * Check if value is empty
     *
     * @param mixed $value
     * @return bool
     */
    private function isEmpty($value): bool {
        if (is_null($value)) {
            return true;
        }

        if (is_string($value) && trim($value) === '') {
            return true;
        }

        if (is_array($value) && empty($value)) {
            return true;
        }

        return false;
    }
}
