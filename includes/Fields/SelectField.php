<?php
/**
 * Select Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;
use FormaX\Interfaces\ValidationResult;

class SelectField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'select';
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'options' => [],
            'multiple' => false,
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $attributes = $this->getHtmlAttributes();

        if ($this->config['multiple']) {
            $attributes['multiple'] = true;
            $attributes['name'] .= '[]';
        }

        $html = sprintf('<select %s>', $this->attributesToHtml($attributes));

        if (!$this->config['required'] && !$this->config['multiple']) {
            $html .= '<option value="">-- Select --</option>';
        }

        foreach ($this->config['options'] as $option) {
            $selected = ($option['value'] ?? '') === ($this->config['defaultValue'] ?? '') ? 'selected' : '';
            $html .= sprintf(
                '<option value="%s" %s>%s</option>',
                esc_attr($option['value'] ?? ''),
                $selected,
                esc_html($option['label'] ?? '')
            );
        }

        $html .= '</select>';

        return $html;
    }

    /**
     * Custom validation logic
     *
     * @param mixed $value
     * @return ValidationResult|null
     */
    protected function customValidate($value): ?ValidationResult {
        if (!empty($value)) {
            $validValues = array_column($this->config['options'], 'value');
            
            if (is_array($value)) {
                foreach ($value as $val) {
                    if (!in_array($val, $validValues, true)) {
                        return ValidationResult::error(__('Invalid selection', 'formax-lite'));
                    }
                }
            } elseif (!in_array($value, $validValues, true)) {
                return ValidationResult::error(__('Invalid selection', 'formax-lite'));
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
        if (is_array($value)) {
            return array_map('sanitize_text_field', $value);
        }

        return sanitize_text_field($value);
    }
}
