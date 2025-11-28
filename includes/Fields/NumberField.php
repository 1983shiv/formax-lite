<?php
/**
 * Number Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;
use FormaX\Interfaces\ValidationResult;

class NumberField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'number';
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'min' => null,
            'max' => null,
            'step' => 1,
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $attributes = $this->getHtmlAttributes();
        $attributes['type'] = 'number';
        $attributes['value'] = $this->config['defaultValue'] ?? '';

        if ($this->config['min'] !== null) {
            $attributes['min'] = $this->config['min'];
        }

        if ($this->config['max'] !== null) {
            $attributes['max'] = $this->config['max'];
        }

        if ($this->config['step'] !== null) {
            $attributes['step'] = $this->config['step'];
        }

        return sprintf('<input %s />', $this->attributesToHtml($attributes));
    }

    /**
     * Custom validation logic
     *
     * @param mixed $value
     * @return ValidationResult|null
     */
    protected function customValidate($value): ?ValidationResult {
        if (!empty($value) && !is_numeric($value)) {
            return ValidationResult::error(__('Please enter a valid number', 'formax-lite'));
        }

        if (is_numeric($value)) {
            if ($this->config['min'] !== null && $value < $this->config['min']) {
                return ValidationResult::error(sprintf(
                    /* translators: %s: minimum allowed value */
                    __('Value must be at least %s', 'formax-lite'),
                    $this->config['min']
                ));
            }

            if ($this->config['max'] !== null && $value > $this->config['max']) {
                return ValidationResult::error(sprintf(
                    /* translators: %s: maximum allowed value */
                    __('Value must not exceed %s', 'formax-lite'),
                    $this->config['max']
                ));
            }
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
        return is_numeric($value) ? (float) $value : '';
    }
}
