<?php
/**
 * Radio Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;
use FormaX\Interfaces\ValidationResult;

class RadioField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'radio';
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
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $layoutClass = $this->config['layout'] === 'horizontal' ? 'formax-radio-horizontal' : 'formax-radio-vertical';
        $html = sprintf('<div class="formax-radio-group %s">', $layoutClass);

        foreach ($this->config['options'] as $index => $option) {
            $optionId = $this->config['id'] . '_' . $index;
            $checked = ($option['value'] ?? '') === ($this->config['defaultValue'] ?? '') ? 'checked' : '';

            $html .= '<label class="formax-radio-label">';
            $html .= sprintf(
                '<input type="radio" id="%s" name="%s" value="%s" %s />',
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
        if (!empty($value)) {
            $validValues = array_column($this->config['options'], 'value');
            
            if (!in_array($value, $validValues, true)) {
                return ValidationResult::error(__('Invalid selection', 'formax-lite'));
            }
        }

        return null;
    }
}
