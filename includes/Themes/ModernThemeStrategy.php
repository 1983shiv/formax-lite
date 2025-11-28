<?php
/**
 * Modern Theme Strategy
 *
 * Modern, bold theme implementation with vibrant colors
 *
 * @package FormaX\Themes
 */

namespace FormaX\Themes;

use FormaX\Models\Form;

/**
 * ModernThemeStrategy
 * 
 * Provides a modern form styling with gradients and shadows
 */
class ModernThemeStrategy extends AbstractThemeStrategy {
    
    /**
     * Get default configuration
     *
     * @return array
     */
    protected function getDefaultConfig(): array {
        return array_merge(parent::getDefaultConfig(), [
            'colorScheme' => 'purple',
            'borderRadius' => 'large',
            'spacing' => 'spacious',
            'fieldSize' => 'large',
        ]);
    }
    
    /**
     * Get theme name
     *
     * @return string
     */
    public function getThemeName(): string {
        return 'modern';
    }
    
    /**
     * Get theme CSS classes
     *
     * @return array
     */
    public function getThemeClasses(): array {
        return [
            'xs:nf-max-w-md',
            'md:nf-max-w-3xl',
            'md:nf-mx-auto',
            'xs:nf-p-2',
            'md:nf-p-8',
            'formax-modern-theme',
        ];
    }
    
    /**
     * Get field wrapper classes
     *
     * @param string $fieldType
     * @return string
     */
    public function getFieldWrapperClasses(string $fieldType): string {
        return $this->cssPrefix . 'mb-6';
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
                      $this->cssPrefix . 'px-5 ' . 
                      $this->cssPrefix . 'py-3 ' . 
                      $this->cssPrefix . 'text-lg ' . 
                      $this->cssPrefix . 'border-2 ' . 
                      $this->cssPrefix . 'rounded-xl ' . 
                      $this->cssPrefix . 'transition-all ' . 
                      $this->cssPrefix . 'focus:outline-none ' . 
                      $this->cssPrefix . 'focus:ring-4 ' . 
                      $this->cssPrefix . 'shadow-sm';
        
        if ($hasError) {
            return $baseClasses . ' ' . 
                   $this->cssPrefix . 'border-red-500 ' . 
                   $this->cssPrefix . 'focus:border-red-600 ' . 
                   $this->cssPrefix . 'focus:ring-red-500/20';
        }
        
        return $baseClasses . ' ' . 
               $this->cssPrefix . 'border-purple-300 ' . 
               $this->cssPrefix . 'focus:border-purple-500 ' . 
               $this->cssPrefix . 'focus:ring-purple-500/20';
    }
    
    /**
     * Get button classes
     *
     * @param string $buttonType
     * @return string
     */
    public function getButtonClasses(string $buttonType = 'submit'): string {
        return $this->cssPrefix . 'w-full ' . 
               $this->cssPrefix . 'px-8 ' . 
               $this->cssPrefix . 'py-4 ' . 
               $this->cssPrefix . 'rounded-xl ' . 
               $this->cssPrefix . 'font-bold ' . 
               $this->cssPrefix . 'text-lg ' . 
               $this->cssPrefix . 'text-white ' . 
               $this->cssPrefix . 'bg-gradient-to-r ' . 
               $this->cssPrefix . 'from-purple-600 ' . 
               $this->cssPrefix . 'to-indigo-600 ' . 
               $this->cssPrefix . 'hover:from-purple-700 ' . 
               $this->cssPrefix . 'hover:to-indigo-700 ' . 
               $this->cssPrefix . 'shadow-[2px_2px_8px_rgba(124,58,237,0.4)] ' . 
               $this->cssPrefix . 'hover:shadow-[3px_3px_12px_rgba(124,58,237,0.5)] ' . 
               $this->cssPrefix . 'transform ' . 
               $this->cssPrefix . 'hover:-translate-y-0.5 ' . 
               $this->cssPrefix . 'transition-all ' . 
               $this->cssPrefix . 'duration-200';
    }
}
