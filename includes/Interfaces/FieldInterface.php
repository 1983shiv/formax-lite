<?php
/**
 * Field Interface
 *
 * @package FormaX
 */

namespace FormaX\Interfaces;

interface FieldInterface {
    /**
     * Render the field HTML
     *
     * @return string
     */
    public function render(): string;

    /**
     * Validate the field value
     *
     * @param mixed $value
     * @return ValidationResult
     */
    public function validate($value): ValidationResult;

    /**
     * Sanitize the field value
     *
     * @param mixed $value
     * @return mixed
     */
    public function sanitize($value);

    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string;

    /**
     * Get field configuration
     *
     * @return array
     */
    public function getConfig(): array;

    /**
     * Set field configuration
     *
     * @param array $config
     * @return void
     */
    public function setConfig(array $config): void;
}
