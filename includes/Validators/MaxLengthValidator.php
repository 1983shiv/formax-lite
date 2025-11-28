<?php
/**
 * Max Length Validator
 *
 * @package FormaX
 */

namespace FormaX\Validators;

use FormaX\Abstracts\AbstractValidator;
use FormaX\Interfaces\ValidationResult;

class MaxLengthValidator extends AbstractValidator {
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

        $maxLength = $field['maxLength'];
        $currentLength = mb_strlen($value);

        if ($currentLength > $maxLength) {
            return ValidationResult::error(
                sprintf(
                    /* translators: 1: maximum allowed length, 2: actual entered length */
                    __('Maximum length is %1$d characters. You entered %2$d', 'formax-lite'),
                    $maxLength,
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
        return isset($field['maxLength']) && is_numeric($field['maxLength']);
    }
}
