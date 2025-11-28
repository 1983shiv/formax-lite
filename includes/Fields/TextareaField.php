<?php
/**
 * Textarea Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;

class TextareaField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'textarea';
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'rows' => 4,
            'cols' => 50,
            'minLength' => null,
            'maxLength' => null,
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $attributes = $this->getHtmlAttributes();
        $attributes['rows'] = $this->config['rows'];
        $attributes['cols'] = $this->config['cols'];

        if (!empty($this->config['minLength'])) {
            $attributes['minlength'] = $this->config['minLength'];
        }

        if (!empty($this->config['maxLength'])) {
            $attributes['maxlength'] = $this->config['maxLength'];
        }

        $value = esc_textarea($this->config['defaultValue'] ?? '');

        return sprintf('<textarea %s>%s</textarea>', $this->attributesToHtml($attributes), $value);
    }

    /**
     * Sanitize the field value
     *
     * @param mixed $value
     * @return mixed
     */
    public function sanitize($value) {
        return sanitize_textarea_field($value);
    }
}
