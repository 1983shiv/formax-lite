<?php
/**
 * Checkbox Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;
use FormaX\Interfaces\ValidationResult;

class CheckboxField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'checkbox';
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'options' => [],
            'layout' => 'vertical', // vertical or horizontal
            'singleCheckbox' => false, // For single checkbox (e.g., terms acceptance)
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        // Single checkbox (like terms and conditions)
        if ($this->config['singleCheckbox']) {
            return $this->renderSingleCheckbox();
        }

        // Multiple checkboxes
        return $this->renderMultipleCheckboxes();
    }

    /**
     * Render single checkbox
     *
     * @return string
     */
    protected function renderSingleCheckbox(): string {
        $checked = !empty($this->config['defaultValue']) ? 'checked' : '';
        
        $html = '<label class="formax-checkbox-single">';
        $html .= sprintf(
            '<input type="checkbox" id="%s" name="%s" value="1" %s />',
            esc_attr($this->config['id']),
            esc_attr($this->config['id']),
            $checked
        );
        $html .= sprintf('<span>%s</span>', esc_html($this->config['label']));
        $html .= '</label>';

        return $html;
    }

    /**
     * Render multiple checkboxes
     *
     * @return string
     */
    protected function renderMultipleCheckboxes(): string {
        $layoutClass = $this->config['layout'] === 'horizontal' ? 'formax-checkbox-horizontal' : 'formax-checkbox-vertical';
        $html = sprintf('<div class="formax-checkbox-group %s">', $layoutClass);

        $defaultValues = is_array($this->config['defaultValue']) ? $this->config['defaultValue'] : [];

        foreach ($this->config['options'] as $index => $option) {
            $optionId = $this->config['id'] . '_' . $index;
            $checked = in_array($option['value'] ?? '', $defaultValues, true) ? 'checked' : '';

            $html .= '<label class="formax-checkbox-label">';
            $html .= sprintf(
                '<input type="checkbox" id="%s" name="%s[]" value="%s" %s />',
                esc_attr($optionId),
                esc_attr($this->config['id']),
                esc_attr($option['value'] ?? ''),
                $checked
            );
            $html .= sprintf('<span>%s</span>', esc_html($option['label'] ?? ''));
            $html .= '</label>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Custom validation logic
     *
     * @param mixed $value
     * @return ValidationResult|null
     */
    protected function customValidate($value): ?ValidationResult {
        if (!empty($value) && is_array($value) && !$this->config['singleCheckbox']) {
            $validValues = array_column($this->config['options'], 'value');
            
            foreach ($value as $val) {
                if (!in_array($val, $validValues, true)) {
                    return ValidationResult::error(__('Invalid selection', 'formax-lite'));
                }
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

    /**
     * Override render to handle single checkbox differently
     *
     * @return string
     */
    public function render(): string {
        // For single checkbox, we include the label in the input
        if ($this->config['singleCheckbox']) {
            $html = '<div class="formax-field formax-field-' . esc_attr($this->type) . '">';
            $html .= $this->renderInput();
            
            if (!empty($this->config['description'])) {
                $html .= $this->renderDescription();
            }
            
            $html .= '</div>';
            
            return $html;
        }

        // For multiple checkboxes, use default render
        return parent::render();
    }
}
