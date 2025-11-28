<?php
/**
 * Validator Interface
 *
 * @package FormaX
 */

namespace FormaX\Interfaces;

interface ValidatorInterface {
    /**
     * Validate a value
     *
     * @param mixed $value The value to validate
     * @param array $rules The validation rules
     * @param array $field The field configuration
     * @return ValidationResult
     */
    public function validate($value, array $rules = [], array $field = []): ValidationResult;

    /**
     * Get validator name
     *
     * @return string
     */
    public function getName(): string;
}
