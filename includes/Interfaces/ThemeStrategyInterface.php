<?php
/**
 * Theme Strategy Interface
 *
 * Defines the contract for theme rendering strategies
 * Following Strategy Pattern and Interface Segregation Principle (SOLID)
 *
 * @package FormaX\Interfaces
 */

namespace FormaX\Interfaces;

use FormaX\Models\Form;

/**
 * ThemeStrategyInterface
 * 
 * Allows different theme implementations to be swapped dynamically
 */
interface ThemeStrategyInterface {
    
    /**
     * Apply theme-specific styles to form rendering
     *
     * @param Form $form The form model to render
     * @return array Theme configuration array
     */
    public function applyThemeStyles(Form $form): array;
    
    /**
     * Get CSS classes for this theme
     *
     * @return array Array of CSS class names
     */
    public function getThemeClasses(): array;
    
    /**
     * Get theme name/identifier
     *
     * @return string Theme identifier
     */
    public function getThemeName(): string;
    
    /**
     * Get theme-specific field wrapper classes
     *
     * @param string $fieldType Type of field (text, select, etc.)
     * @return string CSS classes for field wrapper
     */
    public function getFieldWrapperClasses(string $fieldType): string;
    
    /**
     * Get theme-specific input classes
     *
     * @param string $fieldType Type of field
     * @param bool $hasError Whether field has validation error
     * @return string CSS classes for input element
     */
    public function getInputClasses(string $fieldType, bool $hasError = false): string;
    
    /**
     * Get theme-specific button classes
     *
     * @param string $buttonType Type of button (submit, reset, etc.)
     * @return string CSS classes for button
     */
    public function getButtonClasses(string $buttonType = 'submit'): string;
    
    /**
     * Get theme configuration for JavaScript
     *
     * @return array Configuration array for frontend
     */
    public function getJavaScriptConfig(): array;
    
    /**
     * Check if theme supports responsive design
     *
     * @return bool True if responsive
     */
    public function isResponsive(): bool;
}
