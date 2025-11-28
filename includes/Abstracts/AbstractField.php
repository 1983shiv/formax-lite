<?php
/**
 * Abstract Field
 *
 * Base class for all field types
 *
 * @package FormaX
 */

namespace FormaX\Abstracts;

use FormaX\Interfaces\FieldInterface;
use FormaX\Interfaces\ValidationResult;

abstract class AbstractField implements FieldInterface {
    /**
     * Field configuration
     *
     * @var array
     */
    protected array $config;

    /**
     * Field type
     *
     * @var string
     */
    protected string $type;

    /**
     * Constructor
     *
     * @param array $config
     */
    public function __construct(array $config = []) {
        $this->config = array_merge($this->getDefaultConfig(), $config);
        $this->type = $this->getType();
    }

    /**
     * Get default field configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return [
            'id' => '',
            'label' => '',
            'placeholder' => '',
            'required' => false,
            'description' => '',
            'cssClass' => '',
            'defaultValue' => '',
        ];
    }

    /**
     * Render the field HTML
     *
     * @return string
     */
    public function render(): string {
        $html = '<div class="formax-field formax-field-' . esc_attr($this->type) . '">';
        
        if (!empty($this->config['label'])) {
            $html .= $this->renderLabel();
        }
        
        $html .= $this->renderInput();
        
        if (!empty($this->config['description'])) {
            $html .= $this->renderDescription();
        }
        
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Render field label
     *
     * @return string
     */
    protected function renderLabel(): string {
        $required = $this->config['required'] ? '<span class="formax-required">*</span>' : '';
        return sprintf(
            '<label for="%s" class="formax-label">%s%s</label>',
            esc_attr($this->config['id']),
            esc_html($this->config['label']),
            $required
        );
    }

    /**
     * Render field description
     *
     * @return string
     */
    protected function renderDescription(): string {
        return sprintf(
            '<p class="formax-description">%s</p>',
            esc_html($this->config['description'])
        );
    }

    /**
     * Render the input element
     * Must be implemented by child classes
     *
     * @return string
     */
    abstract protected function renderInput(): string;

    /**
     * Validate the field value
     *
     * @param mixed $value
     * @return ValidationResult
     */
    public function validate($value): ValidationResult {
        $results = [];

        // Required validation
        if ($this->config['required'] && empty($value)) {
            $results[] = ValidationResult::error(__('This field is required', 'formax-lite'));
        }

        // Custom validation
        $customValidation = $this->customValidate($value);
        if ($customValidation) {
            $results[] = $customValidation;
        }

        return empty($results) ? ValidationResult::success() : ValidationResult::merge($results);
    }

    /**
     * Custom validation logic for specific field types
     *
     * @param mixed $value
     * @return ValidationResult|null
     */
    protected function customValidate($value): ?ValidationResult {
        return null;
    }

    /**
     * Sanitize the field value
     *
     * @param mixed $value
     * @return mixed
     */
    public function sanitize($value) {
        return sanitize_text_field($value);
    }

    /**
     * Get field type
     *
     * @return string
     */
    abstract public function getType(): string;

    /**
     * Get field configuration
     *
     * @return array
     */
    public function getConfig(): array {
        return $this->config;
    }

    /**
     * Set field configuration
     *
     * @param array $config
     * @return void
     */
    public function setConfig(array $config): void {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Get common HTML attributes
     *
     * @return array
     */
    protected function getHtmlAttributes(): array {
        $attributes = [
            'id' => $this->config['id'],
            'name' => $this->config['id'],
            'class' => 'formax-input ' . ($this->config['cssClass'] ?? ''),
        ];

        if ($this->config['required']) {
            $attributes['required'] = 'required';
        }

        if (!empty($this->config['placeholder'])) {
            $attributes['placeholder'] = $this->config['placeholder'];
        }

        return $attributes;
    }

    /**
     * Convert attributes array to HTML string
     *
     * @param array $attributes
     * @return string
     */
    protected function attributesToHtml(array $attributes): string {
        $html = [];
        foreach ($attributes as $key => $value) {
            if (is_bool($value)) {
                if ($value) {
                    $html[] = esc_attr($key);
                }
            } else {
                $html[] = sprintf('%s="%s"', esc_attr($key), esc_attr($value));
            }
        }
        return implode(' ', $html);
    }
}
