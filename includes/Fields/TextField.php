<?php
/**
 * Text Field
 *
 * @package FormaX
 */

namespace FormaX\Fields;

use FormaX\Abstracts\AbstractField;

class TextField extends AbstractField {
    /**
     * Get field type
     *
     * @return string
     */
    public function getType(): string {
        return 'text';
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'minLength' => null,
            'maxLength' => null,
            'pattern' => '',
        ]);
    }

    /**
     * Render the input element
     *
     * @return string
     */
    protected function renderInput(): string {
        $attributes = $this->getHtmlAttributes();
        $attributes['type'] = 'text';
        $attributes['value'] = $this->config['defaultValue'] ?? '';

        if (!empty($this->config['minLength'])) {
            $attributes['minlength'] = $this->config['minLength'];
        }

        if (!empty($this->config['maxLength'])) {
            $attributes['maxlength'] = $this->config['maxLength'];
        }

        if (!empty($this->config['pattern'])) {
            $attributes['pattern'] = $this->config['pattern'];
        }

        return sprintf('<input %s />', $this->attributesToHtml($attributes));
    }
}
