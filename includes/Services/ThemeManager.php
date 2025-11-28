<?php
/**
 * Theme Manager
 *
 * Manages theme strategies for form rendering
 * Implements Strategy Pattern and Singleton Pattern
 *
 * @package FormaX\Services
 */

namespace FormaX\Services;

use FormaX\Interfaces\ThemeStrategyInterface;
use FormaX\Models\Form;
use FormaX\Themes\DefaultThemeStrategy;
use FormaX\Themes\MinimalThemeStrategy;
use FormaX\Themes\ModernThemeStrategy;

/**
 * ThemeManager Class
 * 
 * Central manager for theme strategies
 * Follows Open/Closed Principle - open for extension, closed for modification
 */
class ThemeManager {
    
    /**
     * Singleton instance
     *
     * @var ThemeManager|null
     */
    private static ?ThemeManager $instance = null;
    
    /**
     * Registered theme strategies
     *
     * @var array<string, ThemeStrategyInterface>
     */
    private array $strategies = [];
    
    /**
     * Active theme name
     *
     * @var string
     */
    private string $activeTheme = 'default';
    
    /**
     * Default theme name
     *
     * @var string
     */
    private const DEFAULT_THEME = 'default';
    
    /**
     * Private constructor for singleton
     */
    private function __construct() {
        $this->registerDefaultThemes();
        $this->initialize();
    }
    
    /**
     * Get singleton instance
     *
     * @return ThemeManager
     */
    public static function instance(): ThemeManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Register default themes
     *
     * @return void
     */
    private function registerDefaultThemes(): void {
        $this->registerTheme('default', new DefaultThemeStrategy());
        $this->registerTheme('minimal', new MinimalThemeStrategy());
        $this->registerTheme('modern', new ModernThemeStrategy());
        
        // Allow plugins/themes to register custom themes
        do_action('formax_register_themes', $this);
    }
    
    /**
     * Register a new theme strategy
     *
     * @param string $name Theme identifier
     * @param ThemeStrategyInterface $strategy Theme strategy implementation
     * @return self For method chaining
     */
    public function registerTheme(string $name, ThemeStrategyInterface $strategy): self {
        $this->strategies[$name] = $strategy;
        return $this;
    }
    
    /**
     * Unregister a theme
     *
     * @param string $name Theme identifier
     * @return self
     */
    public function unregisterTheme(string $name): self {
        if ($name !== self::DEFAULT_THEME && isset($this->strategies[$name])) {
            unset($this->strategies[$name]);
        }
        return $this;
    }
    
    /**
     * Set active theme
     *
     * @param string $themeName Theme identifier
     * @return bool True if theme was set successfully
     */
    public function setActiveTheme(string $themeName): bool {
        if ($this->hasTheme($themeName)) {
            $this->activeTheme = $themeName;
            update_option('formax_active_theme', $themeName);
            return true;
        }
        return false;
    }
    
    /**
     * Get active theme name
     *
     * @return string
     */
    public function getActiveTheme(): string {
        return $this->activeTheme;
    }
    
    /**
     * Get active theme strategy
     *
     * @return ThemeStrategyInterface
     */
    public function getActiveThemeStrategy(): ThemeStrategyInterface {
        return $this->getThemeStrategy($this->activeTheme);
    }
    
    /**
     * Get specific theme strategy
     *
     * @param string $themeName Theme identifier
     * @return ThemeStrategyInterface
     */
    public function getThemeStrategy(string $themeName): ThemeStrategyInterface {
        $strategy = $this->strategies[$themeName] ?? $this->strategies[self::DEFAULT_THEME];
        
        // Load and apply customization settings if they exist
        $customization = get_option("formax_theme_customize_{$themeName}", []);
        if (!empty($customization)) {
            // Create a new instance with merged configuration
            $strategyClass = get_class($strategy);
            $currentConfig = $strategy->getJavaScriptConfig()['config'] ?? [];
            $mergedConfig = array_merge($currentConfig, $customization);
            $strategy = new $strategyClass($mergedConfig);
        }
        
        return $strategy;
    }
    
    /**
     * Check if theme exists
     *
     * @param string $themeName Theme identifier
     * @return bool
     */
    public function hasTheme(string $themeName): bool {
        return isset($this->strategies[$themeName]);
    }
    
    /**
     * Get theme strategy instance (alias for getThemeStrategy)
     * Used by API controllers
     *
     * @param string $themeName Theme identifier
     * @return ThemeStrategyInterface
     */
    public function getTheme(string $themeName): ThemeStrategyInterface {
        return $this->getThemeStrategy($themeName);
    }
    
    /**
     * Get all registered themes
     *
     * @return array<string, ThemeStrategyInterface>
     */
    public function getAllThemes(): array {
        return $this->strategies;
    }
    
    /**
     * Get theme names
     *
     * @return array<string>
     */
    public function getThemeNames(): array {
        return array_keys($this->strategies);
    }
    
    /**
     * Render form with active theme
     *
     * @param Form $form Form model to render
     * @return array Theme configuration
     */
    public function renderWithTheme(Form $form): array {
        $strategy = $this->getActiveThemeStrategy();
        return $strategy->applyThemeStyles($form);
    }
    
    /**
     * Render form with specific theme
     *
     * @param Form $form Form model
     * @param string $themeName Theme identifier
     * @return array Theme configuration
     */
    public function renderWithSpecificTheme(Form $form, string $themeName): array {
        $strategy = $this->getThemeStrategy($themeName);
        return $strategy->applyThemeStyles($form);
    }
    
    /**
     * Get theme classes for form
     *
     * @param string|null $themeName Optional theme name, uses active if not specified
     * @return array
     */
    public function getThemeClasses(?string $themeName = null): array {
        $themeName = $themeName ?? $this->activeTheme;
        $strategy = $this->getThemeStrategy($themeName);
        return $strategy->getThemeClasses();
    }
    
    /**
     * Get field wrapper classes
     *
     * @param string $fieldType Field type
     * @param string|null $themeName Optional theme name
     * @return string
     */
    public function getFieldWrapperClasses(string $fieldType, ?string $themeName = null): string {
        $themeName = $themeName ?? $this->activeTheme;
        $strategy = $this->getThemeStrategy($themeName);
        return $strategy->getFieldWrapperClasses($fieldType);
    }
    
    /**
     * Get input classes
     *
     * @param string $fieldType Field type
     * @param bool $hasError Whether field has error
     * @param string|null $themeName Optional theme name
     * @return string
     */
    public function getInputClasses(string $fieldType, bool $hasError = false, ?string $themeName = null): string {
        $themeName = $themeName ?? $this->activeTheme;
        $strategy = $this->getThemeStrategy($themeName);
        return $strategy->getInputClasses($fieldType, $hasError);
    }
    
    /**
     * Get button classes
     *
     * @param string $buttonType Button type
     * @param string|null $themeName Optional theme name
     * @return string
     */
    public function getButtonClasses(string $buttonType = 'submit', ?string $themeName = null): string {
        $themeName = $themeName ?? $this->activeTheme;
        $strategy = $this->getThemeStrategy($themeName);
        return $strategy->getButtonClasses($buttonType);
    }
    
    /**
     * Get JavaScript configuration for all themes
     *
     * @return array
     */
    public function getJavaScriptConfig(): array {
        $config = [
            'activeTheme' => $this->activeTheme,
            'themes' => [],
        ];
        
        foreach ($this->strategies as $name => $strategy) {
            $config['themes'][$name] = $strategy->getJavaScriptConfig();
        }
        
        return $config;
    }
    
    /**
     * Initialize theme from saved option
     *
     * @return void
     */
    public function initialize(): void {
        $savedTheme = get_option('formax_active_theme', self::DEFAULT_THEME);
        if ($this->hasTheme($savedTheme)) {
            $this->activeTheme = $savedTheme;
        }
    }
    
    /**
     * Reset to default theme
     *
     * @return void
     */
    public function resetToDefault(): void {
        $this->setActiveTheme(self::DEFAULT_THEME);
    }
}
