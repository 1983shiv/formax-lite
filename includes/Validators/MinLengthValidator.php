<?php
/**
 * Min Length Validator
 *
 * @package FormaX
 */

namespace FormaX\Validators;

use FormaX\Abstracts\AbstractValidator;
use FormaX\Interfaces\ValidationResult;

class MinLengthValidator extends AbstractValidator {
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

        // Skip validation if value is empty
        if (empty($value)) {
            return ValidationResult::success();
        }

        $minLength = $field['minLength'];
        $currentLength = mb_strlen($value);

        if ($currentLength < $minLength) {
            return ValidationResult::error(
                sprintf(
                    /* translators: 1: minimum required length, 2: actual entered length */
                    __('Minimum length is %1$d characters. You entered %2$d', 'formax-lite'),
                    $minLength,
                    $currentLength
                )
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
        return isset($field['minLength']) && is_numeric($field['minLength']);
    }
}
