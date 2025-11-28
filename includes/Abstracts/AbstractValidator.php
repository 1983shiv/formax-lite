<?php
/**
 * Abstract Validation Handler
 *
 * Base class for validation chain using Chain of Responsibility pattern
 *
 * @package FormaX
 */

namespace FormaX\Abstracts;

use FormaX\Interfaces\ValidationResult;

abstract class AbstractValidator {
    /**
     * Next validator in the chain
     *
     * @var AbstractValidator|null
     */
    private ?AbstractValidator $nextValidator = null;

    /**
     * Set the next validator in the chain
     *
     * @param AbstractValidator $validator
     * @return AbstractValidator
     */
    public function setNext(AbstractValidator $validator): AbstractValidator {
        $this->nextValidator = $validator;
        return $validator;
    }

    /**
     * Handle validation
     *
     * @param mixed $value
     * @param array $field
     * @return ValidationResult
     */
    public function handle($value, array $field): ValidationResult {
        $result = $this->validate($value, $field);

        // If validation failed, return immediately
        if (!$result->isValid()) {
            return $result;
        }

        // If validation passed and there's a next validator, continue chain
        if ($this->nextValidator) {
            return $this->nextValidator->handle($value, $field);
        }

        // End of chain, all validations passed
        return $result;
    }

    /**
     * Validate the value
     * Must be implemented by concrete validators
     *
     * @param mixed $value
     * @param array $field
     * @return ValidationResult
     */
    abstract protected function validate($value, array $field): ValidationResult;

    /**
     * Check if this validator applies to the field
     *
     * @param array $field
     * @return bool
     */
    abstract protected function applies(array $field): bool;
}
