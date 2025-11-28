<?php
/**
 * Abstract Theme Strategy
 *
 * Base class for theme strategies - implements common functionality
 * Following DRY principle and Template Method pattern
 *
 * @package FormaX\Themes
 */

namespace FormaX\Themes;

use FormaX\Interfaces\ThemeStrategyInterface;
use FormaX\Models\Form;

/**
 * AbstractThemeStrategy
 * 
 * Provides default implementations and common utilities for themes
 */
abstract class AbstractThemeStrategy implements ThemeStrategyInterface {
    
    /**
     * Theme configuration
     *
     * @var array
     */
    protected array $config = [];
    
    /**
     * Base CSS prefix for all classes
     *
     * @var string
     */
    protected string $cssPrefix = 'nf-';
    
    /**
     * Constructor
     *
     * @param array $config Theme configuration
     */
    public function __construct(array $config = []) {
        $this->config = array_merge($this->getDefaultConfig(), $config);
    }
    
    /**
     * Get default theme configuration
     * Can be overridden by child classes
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return [
            'responsive' => true,
            'colorScheme' => 'blue',
            'borderRadius' => 'medium', // small, medium, large, none
            'spacing' => 'medium', // compact, medium, spacious
            'labelPosition' => 'top', // top, left, inline
            'fieldSize' => 'medium', // small, medium, large
        ];
    }
    
    /**
     * Apply theme styles to form
     *
     * @param Form $form
     * @return array
     */
    public function applyThemeStyles(Form $form): array {
        return [
            'theme' => $this->getThemeName(),
            'classes' => $this->getThemeClasses(),
            'config' => $this->getJavaScriptConfig(),
            'responsive' => $this->isResponsive(),
        ];
    }
    
    /**
     * Check if theme is responsive
     *
     * @return bool
     */
    public function isResponsive(): bool {
        return $this->config['responsive'] ?? true;
    }
    
    /**
     * Get JavaScript configuration
     *
     * @return array
     */
    public function getJavaScriptConfig(): array {
        return [
            'theme' => $this->getThemeName(),
            'config' => $this->config,
            'fieldWrapper' => $this->getFieldWrapperClasses('text'),
            'label' => $this->getLabelClasses(),
            'input' => $this->getInputClasses('text', false),
            'inputError' => $this->getInputClasses('text', true),
            'button' => $this->getButtonClasses('submit'),
            'customStyles' => $this->getCustomStyles(),
        ];
    }
    
    /**
     * Get custom inline styles from configuration
     *
     * @return array
     */
    protected function getCustomStyles(): array {
        $styles = [];
        
        // Custom colors
        if (!empty($this->config['primaryColor'])) {
            $styles['primaryColor'] = $this->config['primaryColor'];
        }
        if (!empty($this->config['secondaryColor'])) {
            $styles['secondaryColor'] = $this->config['secondaryColor'];
        }
        if (!empty($this->config['accentColor'])) {
            $styles['accentColor'] = $this->config['accentColor'];
        }
        if (!empty($this->config['textColor'])) {
            $styles['textColor'] = $this->config['textColor'];
        }
        if (!empty($this->config['backgroundColor'])) {
            $styles['backgroundColor'] = $this->config['backgroundColor'];
        }
        if (!empty($this->config['borderColor'])) {
            $styles['borderColor'] = $this->config['borderColor'];
        }
        
        // Border settings
        if (isset($this->config['borderWidth'])) {
            $styles['borderWidth'] = $this->config['borderWidth'] . 'px';
        }
        if (!empty($this->config['borderStyle'])) {
            $styles['borderStyle'] = $this->config['borderStyle'];
        }
        
        // Font settings
        if (!empty($this->config['fontSize'])) {
            $fontSizeMap = [
                'small' => '0.875rem',
                'medium' => '1rem',
                'large' => '1.125rem',
            ];
            $styles['fontSize'] = $fontSizeMap[$this->config['fontSize']] ?? '1rem';
        }
        if (!empty($this->config['fontWeight'])) {
            $fontWeightMap = [
                'light' => '300',
                'normal' => '400',
                'medium' => '500',
                'semibold' => '600',
                'bold' => '700',
            ];
            $styles['fontWeight'] = $fontWeightMap[$this->config['fontWeight']] ?? '400';
        }
        
        // Shadow settings
        if (!empty($this->config['shadowSize'])) {
            $shadowMap = [
                'none' => 'none',
                'small' => '0 1px 2px 0 rgba(0, 0, 0, 0.05)',
                'medium' => '0 4px 6px -1px rgba(0, 0, 0, 0.1)',
                'large' => '0 10px 15px -3px rgba(0, 0, 0, 0.1)',
            ];
            $styles['shadowSize'] = $shadowMap[$this->config['shadowSize']] ?? $shadowMap['medium'];
        }
        
        return $styles;
    }
    
    /**
     * Get spacing classes based on configuration
     *
     * @return string
     */
    protected function getSpacingClasses(): string {
        $spacing = $this->config['spacing'] ?? 'medium';
        
        $spacingMap = [
            'compact' => $this->cssPrefix . 'mb-2',
            'medium' => $this->cssPrefix . 'mb-4',
            'spacious' => $this->cssPrefix . 'mb-6',
        ];
        
        return $spacingMap[$spacing] ?? $spacingMap['medium'];
    }
    
    /**
     * Get border radius classes
     *
     * @return string
     */
    protected function getBorderRadiusClasses(): string {
        $radius = $this->config['borderRadius'] ?? 'medium';
        
        $radiusMap = [
            'none' => '',
            'small' => $this->cssPrefix . 'rounded-sm',
            'medium' => $this->cssPrefix . 'rounded-lg',
            'large' => $this->cssPrefix . 'rounded-xl',
        ];
        
        return $radiusMap[$radius] ?? $radiusMap['medium'];
    }
    
    /**
     * Get color scheme classes
     *
     * @param string $element Element type (button, border, etc.)
     * @return string
     */
    protected function getColorClasses(string $element = 'primary'): string {
        $colorScheme = $this->config['colorScheme'] ?? 'blue';
        
        $colorMap = [
            'blue' => [
                'primary' => $this->cssPrefix . 'bg-blue-600 hover:' . $this->cssPrefix . 'bg-blue-700',
                'border' => $this->cssPrefix . 'border-blue-500',
                'focus' => $this->cssPrefix . 'focus:border-blue-500 ' . $this->cssPrefix . 'focus:ring-blue-500/20',
            ],
            'purple' => [
                'primary' => $this->cssPrefix . 'bg-purple-600 hover:' . $this->cssPrefix . 'bg-purple-700',
                'border' => $this->cssPrefix . 'border-purple-500',
                'focus' => $this->cssPrefix . 'focus:border-purple-500 ' . $this->cssPrefix . 'focus:ring-purple-500/20',
            ],
            'green' => [
                'primary' => $this->cssPrefix . 'bg-green-600 hover:' . $this->cssPrefix . 'bg-green-700',
                'border' => $this->cssPrefix . 'border-green-500',
                'focus' => $this->cssPrefix . 'focus:border-green-500 ' . $this->cssPrefix . 'focus:ring-green-500/20',
            ],
        ];
        
        return $colorMap[$colorScheme][$element] ?? $colorMap['blue'][$element];
    }
    
    /**
     * Get field size classes
     *
     * @return string
     */
    protected function getFieldSizeClasses(): string {
        $size = $this->config['fieldSize'] ?? 'medium';
        
        $sizeMap = [
            'small' => $this->cssPrefix . 'px-3 ' . $this->cssPrefix . 'py-1.5 ' . $this->cssPrefix . 'text-sm',
            'medium' => $this->cssPrefix . 'px-4 ' . $this->cssPrefix . 'py-2',
            'large' => $this->cssPrefix . 'px-5 ' . $this->cssPrefix . 'py-3 ' . $this->cssPrefix . 'text-lg',
        ];
        
        return $sizeMap[$size] ?? $sizeMap['medium'];
    }
    
    /**
     * Get label classes based on position
     *
     * @return string
     */
    protected function getLabelClasses(): string {
        $position = $this->config['labelPosition'] ?? 'top';
        
        $baseClasses = $this->cssPrefix . 'text-sm ' . $this->cssPrefix . 'font-medium ' . $this->cssPrefix . 'text-gray-700';
        
        $positionClasses = [
            'top' => $this->cssPrefix . 'block ' . $this->cssPrefix . 'mb-2',
            'left' => $this->cssPrefix . 'inline-block ' . $this->cssPrefix . 'mr-4 ' . $this->cssPrefix . 'w-1/4',
            'inline' => $this->cssPrefix . 'inline-block ' . $this->cssPrefix . 'mr-2',
        ];
        
        return $baseClasses . ' ' . ($positionClasses[$position] ?? $positionClasses['top']);
    }
}
