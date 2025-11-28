<?php
/**
 * Validation Result
 *
 * @package FormaX
 */

namespace FormaX\Interfaces;

class ValidationResult {
    /**
     * Validation status
     *
     * @var bool
     */
    private bool $isValid;

    /**
     * Error messages
     *
     * @var array
     */
    private array $errors;

    /**
     * Constructor
     *
     * @param bool $isValid
     * @param array $errors
     */
    public function __construct(bool $isValid, array $errors = []) {
        $this->isValid = $isValid;
        $this->errors = $errors;
    }

    /**
     * Check if validation passed
     *
     * @return bool
     */
    public function isValid(): bool {
        return $this->isValid;
    }

    /**
     * Get error messages
     *
     * @return array
     */
    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Add error message
     *
     * @param string $error
     * @return void
     */
    public function addError(string $error): void {
        $this->errors[] = $error;
        $this->isValid = false;
    }

    /**
     * Create successful validation result
     *
     * @return self
     */
    public static function success(): self {
        return new self(true);
    }

    /**
     * Create failed validation result
     *
     * @param string $error
     * @return self
     */
    public static function error(string $error): self {
        return new self(false, [$error]);
    }

    /**
     * Merge multiple validation results
     *
     * @param ValidationResult[] $results
     * @return self
     */
    public static function merge(array $results): self {
        $isValid = true;
        $errors = [];

        foreach ($results as $result) {
            if (!$result->isValid()) {
                $isValid = false;
                $errors = array_merge($errors, $result->getErrors());
            }
        }

        return new self($isValid, $errors);
    }
}
