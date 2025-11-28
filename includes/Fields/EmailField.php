<?php
/**
 * Email Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;
use FormaX\Interfaces\ValidationResult;

class EmailField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'email';
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $attributes = $this->getHtmlAttributes();
        $attributes['type'] = 'email';
        $attributes['value'] = $this->config['defaultValue'] ?? '';

        return sprintf('<input %s />', $this->attributesToHtml($attributes));
    }

    /**
     * Custom validation logic
     *
     * @param mixed $value
     * @return ValidationResult|null
     */
    protected function customValidate($value): ?ValidationResult {
        if (!empty($value) && !is_email($value)) {
            return ValidationResult::error(__('Please enter a valid email address', 'formax-lite'));
        }

        return null;
    }

    /**
     * Sanitize the field value
     *
     * @param mixed $value
     * @return mixed
     */
    public function sanitize($value) {
        return sanitize_email($value);
    }
}
