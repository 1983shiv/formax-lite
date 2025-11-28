<?php
/**
 * Minimal Theme Strategy
 *
 * Clean, minimal theme implementation
 *
 * @package FormaX\Themes
 */

namespace FormaX\Themes;

use FormaX\Models\Form;

/**
 * MinimalThemeStrategy
 * 
 * Provides a minimalist form styling with clean lines
 */
class MinimalThemeStrategy extends AbstractThemeStrategy {
    
    /**
     * Get default configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'colorScheme' => 'gray',
            'borderRadius' => 'small',
            'spacing' => 'compact',
        ]);
    }
    
    /**
     * Get theme name
     *
     * @return string
     */
    public function getThemeName(): string {
        return 'minimal';
    }
    
    /**
     * Get theme CSS classes
     *
     * @return array
     */
    public function getThemeClasses(): array {
        return [
            'xs:nf-max-w-md',
            'md:nf-max-w-2xl',
            'md:nf-mx-auto',
            'xs:nf-p-2',
            'md:nf-p-6',
            'formax-minimal-theme',
        ];
    }
    
    /**
     * Get field wrapper classes
     *
     * @param string $fieldType
     * @return string
     */
    public function getFieldWrapperClasses(string $fieldType): string {
        return $this->cssPrefix . 'mb-3';
    }
    
    /**
     * Get input element classes
     *
     * @param string $fieldType
     * @param bool $hasError
     * @return string
     */
    public function getInputClasses(string $fieldType, bool $hasError = false): string {
        $baseClasses = $this->cssPrefix . 'w-full ' . 
                      $this->cssPrefix . 'px-3 ' . 
                      $this->cssPrefix . 'py-2 ' . 
                      $this->cssPrefix . 'border ' . 
                      $this->cssPrefix . 'border-gray-300 ' . 
                      $this->cssPrefix . 'rounded ' . 
                      $this->cssPrefix . 'transition-colors ' . 
                      $this->cssPrefix . 'focus:outline-none';
        
        if ($hasError) {
            return $baseClasses . ' ' . 
                   $this->cssPrefix . 'border-red-400 ' . 
                   $this->cssPrefix . 'focus:border-red-500';
        }
        
        return $baseClasses . ' ' . 
               $this->cssPrefix . 'focus:border-gray-500';
    }
    
    /**
     * Get button classes
     *
     * @param string $buttonType
     * @return string
     */
    public function getButtonClasses(string $buttonType = 'submit'): string {
        return $this->cssPrefix . 'w-full ' . 
               $this->cssPrefix . 'px-4 ' . 
               $this->cssPrefix . 'py-2 ' . 
               $this->cssPrefix . 'rounded ' . 
               $this->cssPrefix . 'font-medium ' . 
               $this->cssPrefix . 'text-white ' . 
               $this->cssPrefix . 'bg-gray-600 ' . 
               $this->cssPrefix . 'hover:bg-gray-700 ' . 
               $this->cssPrefix . 'shadow-[2px_2px_4px_rgba(0,0,0,0.2)] ' . 
               $this->cssPrefix . 'transition-all';
    }
}
