<?php
/**
 * Themes Controller
 *
 * Handles REST API endpoints for theme management
 *
 * @package FormaX\Controllers
 */

namespace FormaX\Controllers;

use FormaX\Services\ThemeManager;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * ThemesController Class
 * 
 * Manages theme-related API endpoints
 */
class ThemesController extends BaseController {
    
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
     * Register REST routes
     *
     * @return void
     */
    public function registerRoutes(): void {
        // Get all available themes
        register_rest_route('formax/v1', '/themes', [
            'methods' => 'GET',
            'callback' => [$this, 'getThemes'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
        ]);
        
        // Get active theme
        register_rest_route('formax/v1', '/themes/active', [
            'methods' => 'GET',
            'callback' => [$this, 'getActiveTheme'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
        ]);
        
        // Set active theme
        register_rest_route('formax/v1', '/themes/active', [
            'methods' => 'POST',
            'callback' => [$this, 'setActiveTheme'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
            'args' => [
                'theme' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ]);
        
        // Get theme preview/configuration
        register_rest_route('formax/v1', '/themes/(?P<theme>[a-zA-Z0-9-_]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getThemeConfig'],
            'permission_callback' => [$this, 'checkAdminPermissions'],
        ]);
    }
    
    /**
     * Get all available themes
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function getThemes(WP_REST_Request $request): WP_REST_Response {
        $themes = [];
        $themeNames = $this->themeManager->getThemeNames();
        
        foreach ($themeNames as $themeName) {
            $strategy = $this->themeManager->getThemeStrategy($themeName);
            $themes[] = [
                'name' => $themeName,
                'label' => ucfirst($themeName),
                'classes' => $strategy->getThemeClasses(),
                'config' => $strategy->getJavaScriptConfig(),
                'responsive' => $strategy->isResponsive(),
            ];
        }
        
        return $this->successResponse([
            'themes' => $themes,
            'active' => $this->themeManager->getActiveTheme(),
        ]);
    }
    
    /**
     * Get active theme
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function getActiveTheme(WP_REST_Request $request): WP_REST_Response {
        $themeName = $this->themeManager->getActiveTheme();
        $strategy = $this->themeManager->getActiveThemeStrategy();
        
        return $this->successResponse([
            'theme' => $themeName,
            'label' => ucfirst($themeName),
            'classes' => $strategy->getThemeClasses(),
            'config' => $strategy->getJavaScriptConfig(),
        ]);
    }
    
    /**
     * Set active theme
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function setActiveTheme(WP_REST_Request $request) {
        $themeName = $request->get_param('theme');
        
        if (!$this->themeManager->hasTheme($themeName)) {
            return new WP_Error(
                'theme_not_found',
                sprintf('Theme "%s" not found', $themeName),
                ['status' => 404]
            );
        }
        
        $success = $this->themeManager->setActiveTheme($themeName);
        
        if (!$success) {
            return new WP_Error(
                'theme_activation_failed',
                'Failed to activate theme',
                ['status' => 500]
            );
        }
        
        return $this->successResponse([
            'message' => sprintf('Theme "%s" activated successfully', $themeName),
            'theme' => $themeName,
        ]);
    }
    
    /**
     * Get theme configuration
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function getThemeConfig(WP_REST_Request $request) {
        $themeName = $request->get_param('theme');
        
        if (!$this->themeManager->hasTheme($themeName)) {
            return new WP_Error(
                'theme_not_found',
                sprintf('Theme "%s" not found', $themeName),
                ['status' => 404]
            );
        }
        
        $strategy = $this->themeManager->getThemeStrategy($themeName);
        
        return $this->successResponse([
            'theme' => $themeName,
            'label' => ucfirst($themeName),
            'classes' => $strategy->getThemeClasses(),
            'config' => $strategy->getJavaScriptConfig(),
            'responsive' => $strategy->isResponsive(),
            'preview' => [
                'fieldWrapper' => $strategy->getFieldWrapperClasses('text'),
                'input' => $strategy->getInputClasses('text', false),
                'inputError' => $strategy->getInputClasses('text', true),
                'button' => $strategy->getButtonClasses('submit'),
            ],
        ]);
    }
    
    /**
     * Check admin permissions
     *
     * @return bool
     */
    public function checkAdminPermissions(): bool {
        return current_user_can('manage_options');
    }
}
