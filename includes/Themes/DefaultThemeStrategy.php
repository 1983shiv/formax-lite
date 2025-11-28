<?php
/**
 * Default Theme Strategy
 *
 * Default FormaX theme implementation
 *
 * @package FormaX\Themes
 */

namespace FormaX\Themes;

use FormaX\Models\Form;

/**
 * DefaultThemeStrategy
 * 
 * Provides the default FormaX form styling
 */
class DefaultThemeStrategy extends AbstractThemeStrategy {
    
    /**
     * Get theme name
     *
     * @return string
     */
    public function getThemeName(): string {
        return 'default';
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
            'formax-default-theme',
        ];
    }
    
    /**
     *   
     * Get field wrapper classes
     *
     * @param string $fieldType
     * @return string
     */
    public function getFieldWrapperClasses(string $fieldType): string {
        return $this->getSpacingClasses();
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
                      $this->getFieldSizeClasses() . ' ' . 
                      $this->cssPrefix . 'border ' . 
                      $this->getBorderRadiusClasses() . ' ' . 
                      $this->cssPrefix . 'transition-colors ' . 
                      $this->cssPrefix . 'focus:outline-none ' . 
                      $this->cssPrefix . 'focus:ring-2';
        
        if ($hasError) {
            return $baseClasses . ' ' . 
                   $this->cssPrefix . 'border-red-500 ' . 
                   $this->cssPrefix . 'focus:border-red-500 ' . 
                   $this->cssPrefix . 'focus:ring-red-500/20';
        }
        
        return $baseClasses . ' ' . 
               $this->cssPrefix . 'border-gray-300 ' . 
               $this->getColorClasses('focus');
    }
    
    /**
     * Get button classes
     *
     * @param string $buttonType
     * @return string
     */
    public function getButtonClasses(string $buttonType = 'submit'): string {
        $baseClasses = $this->cssPrefix . 'w-full ' . 
                      $this->cssPrefix . 'px-6 ' . 
                      $this->cssPrefix . 'py-3 ' . 
                      $this->getBorderRadiusClasses() . ' ' . 
                      $this->cssPrefix . 'font-medium ' . 
                      $this->cssPrefix . 'text-white ' . 
                      $this->cssPrefix . 'shadow-[2px_2px_4px_rgba(37,99,235,0.3)] ' . 
                      $this->cssPrefix . 'hover:shadow-[2px_2px_6px_rgba(37,99,235,0.4)] ' . 
                      $this->cssPrefix . 'transition-all';
        
        return $baseClasses . ' ' . $this->getColorClasses('primary');
    }
}
