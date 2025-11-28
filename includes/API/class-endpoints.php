<?php
/**
 * API Endpoints
 *
 * @package FormaX\API
 */

namespace FormaX\API;

use FormaX\Utils\Singleton;
use FormaX\Core\Loader;
use FormaX\Admin\Admin_API;
use FormaX\Frontend\Frontend_API;

/**
 * Endpoints class
 */
class Endpoints {
    use Singleton;
    
    /**
     * Loader instance
     *
     * @var Loader
     */
    protected $loader;
    
    /**
     * API namespace
     *
     * @var string
     */
    protected $namespace = 'formax/v1';
    
    /**
     * Constructor
     *
     * @param Loader $loader Loader instance.
     */
    private function __construct( Loader $loader ) {
        $this->loader = $loader;
        $this->register_hooks();
    }
    
    /**
     * Register hooks
     */
    private function register_hooks() {
        $this->loader->add_action( 'rest_api_init', $this, 'register_routes' );
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Register Forms Controller routes
        $forms_controller = new \FormaX\Controllers\FormsController( new \FormaX\Repositories\FormRepository() );
        $forms_controller->registerRoutes();
        
        // Register Submissions Management Controller routes FIRST (Phase 5 - Admin)
        // This should be registered before SubmissionsController to handle GET /submissions
        // with form titles and proper pagination for admin panel
        $submissions_management_controller = new \FormaX\Controllers\SubmissionsManagementController();
        $submissions_management_controller->registerRoutes();
        
        // Register Submissions Controller routes (Frontend form submission POST)
        // This handles the POST /submissions endpoint for frontend form submissions
        $submissions_controller = new \FormaX\Controllers\SubmissionsController();
        $submissions_controller->registerRoutes();
        
        // Register Drafts Controller routes (Save and Continue feature)
        $drafts_controller = new \FormaX\Controllers\DraftsController();
        $drafts_controller->registerRoutes();
        
        // Register File Download Controller routes (Secure file access)
        \FormaX\Controllers\FileDownloadController::registerRoutes();
        
        // Register GDPR Controller routes
        $gdpr_controller = new \FormaX\Controllers\GDPRController();
        $gdpr_controller->registerRoutes();
        
        // Register Themes Controller routes (Phase 6)
        $themes_controller = new \FormaX\Controllers\ThemesController();
        $themes_controller->registerRoutes();
        
        // Register Theme Customizer Controller routes (Phase 6 - Customization)
        $theme_customizer_controller = new \FormaX\Controllers\ThemeCustomizerController();
        $theme_customizer_controller->registerRoutes();
        
        // Health check endpoint
        register_rest_route(
            $this->namespace,
            '/health',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'health_check' ),
                'permission_callback' => '__return_true',
            )
        );
        
        // Admin endpoints
        register_rest_route(
            $this->namespace,
            '/admin/settings',
            array(
                array(
                    'methods'             => 'GET',
                    'callback'            => array( 'FormaX\Admin\Admin_API', 'get_settings' ),
                    'permission_callback' => function() {
                        return current_user_can( 'manage_options' );
                    },
                ),
                array(
                    'methods'             => 'POST',
                    'callback'            => array( 'FormaX\Admin\Admin_API', 'update_settings' ),
                    'permission_callback' => function() {
                        return current_user_can( 'manage_options' );
                    },
                ),
            )
        );
        
        // Frontend endpoints
        register_rest_route(
            $this->namespace,
            '/data',
            array(
                'methods'             => 'GET',
                'callback'            => array( 'FormaX\Frontend\Frontend_API', 'get_data' ),
                'permission_callback' => '__return_true',
            )
        );
        
        register_rest_route(
            $this->namespace,
            '/submit',
            array(
                'methods'             => 'POST',
                'callback'            => array( 'FormaX\Frontend\Frontend_API', 'submit_form' ),
                'permission_callback' => '__return_true',
            )
        );
    }
    
    /**
     * Health check endpoint
     *
     * @return array
     */
    public function health_check() {
        return array(
            'status'    => 'ok',
            'version'   => FORMAX_VERSION,
            'timestamp' => current_time( 'mysql' ),
            'endpoints' => array(
                'health'   => rest_url( $this->namespace . '/health' ),
                'settings' => rest_url( $this->namespace . '/admin/settings' ),
                'data'     => rest_url( $this->namespace . '/data' ),
                'submit'   => rest_url( $this->namespace . '/submit' ),
            ),
        );
    }
}
