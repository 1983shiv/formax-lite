<?php
/**
 * Theme Customizer Controller
 *
 * Handles theme customization settings API endpoints
 *
 * @package FormaX\Controllers
 */

namespace FormaX\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use FormaX\Services\ThemeManager;

/**
 * ThemeCustomizerController
 */
class ThemeCustomizerController {
    
    /**
     * REST API namespace
     *
     * @var string
     */
    private string $namespace = 'formax/v1';
    
    /**
     * Theme Manager instance
     *
     * @var ThemeManager
     */
    private ThemeManager $themeManager;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->themeManager = ThemeManager::instance();
    }
    
    /**
     * Register routes
     */
    public function registerRoutes(): void {
        // Get theme customization settings
        register_rest_route($this->namespace, '/themes/(?P<theme>[a-zA-Z0-9-_]+)/customize', [
            'methods' => 'GET',
            'callback' => [$this, 'getCustomization'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
        
        // Save theme customization settings
        register_rest_route($this->namespace, '/themes/(?P<theme>[a-zA-Z0-9-_]+)/customize', [
            'methods' => 'POST',
            'callback' => [$this, 'saveCustomization'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
        
        // Reset theme customization to defaults
        register_rest_route($this->namespace, '/themes/(?P<theme>[a-zA-Z0-9-_]+)/customize/reset', [
            'methods' => 'POST',
            'callback' => [$this, 'resetCustomization'],
            'permission_callback' => [$this, 'checkPermission'],
        ]);
    }
    
    /**
     * Check user permission
     *
     * @return bool
     */
    public function checkPermission(): bool {
        return current_user_can('manage_options');
    }
    
    /**
     * Get theme customization settings
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function getCustomization(WP_REST_Request $request): WP_REST_Response {
        $theme = $request->get_param('theme');
        
        if (!$this->themeManager->hasTheme($theme)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Theme not found'
            ], 404);
        }
        
        $customization = get_option("formax_theme_customize_{$theme}", []);
        
        // Get default settings from theme strategy
        $themeStrategy = $this->themeManager->getTheme($theme);
        $defaultConfig = $themeStrategy->getJavaScriptConfig();
        
        // Merge with saved customization
        $settings = array_merge($defaultConfig['config'] ?? [], $customization);
        
        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'theme' => $theme,
                'settings' => $settings,
                'defaults' => $defaultConfig['config'] ?? [],
            ]
        ], 200);
    }
    
    /**
     * Save theme customization settings
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function saveCustomization(WP_REST_Request $request): WP_REST_Response {
        $theme = $request->get_param('theme');
        $settings = $request->get_json_params();
        
        if (!$this->themeManager->hasTheme($theme)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Theme not found'
            ], 404);
        }
        
        // Validate and sanitize settings
        $sanitized = $this->sanitizeSettings($settings);
        
        // Save to database
        update_option("formax_theme_customize_{$theme}", $sanitized);
        
        // Clear any theme caches if needed
        wp_cache_delete("formax_theme_{$theme}");
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Theme customization saved successfully',
            'data' => $sanitized
        ], 200);
    }
    
    /**
     * Reset theme customization to defaults
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function resetCustomization(WP_REST_Request $request): WP_REST_Response {
        $theme = $request->get_param('theme');
        
        if (!$this->themeManager->hasTheme($theme)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Theme not found'
            ], 404);
        }
        
        // Delete customization
        delete_option("formax_theme_customize_{$theme}");
        
        // Clear cache
        wp_cache_delete("formax_theme_{$theme}");
        
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Theme reset to defaults successfully'
        ], 200);
    }
    
    /**
     * Sanitize customization settings
     *
     * @param array $settings
     * @return array
     */
    private function sanitizeSettings(array $settings): array {
        $sanitized = [];
        
        // Color settings
        if (isset($settings['primaryColor'])) {
            $sanitized['primaryColor'] = sanitize_hex_color($settings['primaryColor']);
        }
        if (isset($settings['secondaryColor'])) {
            $sanitized['secondaryColor'] = sanitize_hex_color($settings['secondaryColor']);
        }
        if (isset($settings['accentColor'])) {
            $sanitized['accentColor'] = sanitize_hex_color($settings['accentColor']);
        }
        if (isset($settings['textColor'])) {
            $sanitized['textColor'] = sanitize_hex_color($settings['textColor']);
        }
        if (isset($settings['backgroundColor'])) {
            $sanitized['backgroundColor'] = sanitize_hex_color($settings['backgroundColor']);
        }
        if (isset($settings['borderColor'])) {
            $sanitized['borderColor'] = sanitize_hex_color($settings['borderColor']);
        }
        
        // Border settings
        if (isset($settings['borderWidth'])) {
            $sanitized['borderWidth'] = max(0, min(8, intval($settings['borderWidth'])));
        }
        if (isset($settings['borderStyle'])) {
            $sanitized['borderStyle'] = in_array($settings['borderStyle'], ['solid', 'dashed', 'dotted']) 
                ? $settings['borderStyle'] 
                : 'solid';
        }
        
        // Border radius
        if (isset($settings['borderRadius'])) {
            $sanitized['borderRadius'] = in_array($settings['borderRadius'], ['none', 'small', 'medium', 'large', 'full']) 
                ? $settings['borderRadius'] 
                : 'medium';
        }
        
        // Spacing
        if (isset($settings['spacing'])) {
            $sanitized['spacing'] = in_array($settings['spacing'], ['compact', 'medium', 'spacious']) 
                ? $settings['spacing'] 
                : 'medium';
        }
        
        // Field size
        if (isset($settings['fieldSize'])) {
            $sanitized['fieldSize'] = in_array($settings['fieldSize'], ['small', 'medium', 'large']) 
                ? $settings['fieldSize'] 
                : 'medium';
        }
        
        // Font settings
        if (isset($settings['fontSize'])) {
            $sanitized['fontSize'] = in_array($settings['fontSize'], ['small', 'medium', 'large']) 
                ? $settings['fontSize'] 
                : 'medium';
        }
        if (isset($settings['fontWeight'])) {
            $sanitized['fontWeight'] = in_array($settings['fontWeight'], ['light', 'normal', 'medium', 'semibold', 'bold']) 
                ? $settings['fontWeight'] 
                : 'normal';
        }
        
        // Shadow settings
        if (isset($settings['shadowSize'])) {
            $sanitized['shadowSize'] = in_array($settings['shadowSize'], ['none', 'small', 'medium', 'large']) 
                ? $settings['shadowSize'] 
                : 'medium';
        }
        
        // Boolean settings
        if (isset($settings['responsive'])) {
            $sanitized['responsive'] = (bool) $settings['responsive'];
        }
        
        return $sanitized;
    }
}
