<?php
/**
 * Base Plugin Class
 *
 * @package FormaX\Core
 */

namespace FormaX\Core;

use FormaX\Utils\Singleton;
use FormaX\Admin\Admin;
use FormaX\Frontend\Frontend;
use FormaX\API\Endpoints;

/**
 * Base class
 */
class Base {
    use Singleton;
    
    /**
     * Loader instance
     *
     * @var Loader
     */
    protected $loader;
    
    /**
     * Admin instance
     *
     * @var Admin
     */
    protected $admin;
    
    /**
     * Frontend instance
     *
     * @var Frontend
     */
    protected $frontend;
    
    /**
     * API Endpoints instance
     *
     * @var Endpoints
     */
    protected $api;
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->loader = new Loader();
        
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_frontend_hooks();
        $this->define_api_hooks();
    }
    
    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        // Admin
        require_once FORMAX_PATH . 'includes/Admin/class-admin.php';
        require_once FORMAX_PATH . 'includes/Admin/class-admin-api.php';
        
        // Frontend
        require_once FORMAX_PATH . 'includes/Frontend/class-frontend.php';
        require_once FORMAX_PATH . 'includes/Frontend/class-frontend-api.php';
        
        // API
        require_once FORMAX_PATH . 'includes/API/class-rest-controller.php';
        require_once FORMAX_PATH . 'includes/API/class-endpoints.php';
        
        // Utils
        require_once FORMAX_PATH . 'includes/Utils/class-helpers.php';
    }
    
    /**
     * Define admin hooks
     */
    private function define_admin_hooks() {
        if ( is_admin() ) {
            $this->admin = Admin::instance( $this->loader );
        }
    }
    
    /**
     * Define frontend hooks
     */
    private function define_frontend_hooks() {
        if ( ! is_admin() ) {
            $this->frontend = Frontend::instance( $this->loader );
        }
    }
    
    /**
     * Define API hooks
     */
    private function define_api_hooks() {
        $this->api = Endpoints::instance( $this->loader );
        
        // Initialize notification service
        $this->init_notification_service();
    }
    
    /**
     * Initialize notification service
     */
    private function init_notification_service() {
        require_once FORMAX_PATH . 'includes/Services/EmailService.php';
        require_once FORMAX_PATH . 'includes/Services/NotificationService.php';
        require_once FORMAX_PATH . 'includes/Services/GDPRService.php';
        
        // Initialize the notification service to register hooks
        \FormaX\Services\NotificationService::instance();
    }
    
    /**
     * Run the plugin
     */
    public function run() {
        $this->loader->run();
    }
    
    /**
     * Get plugin version
     *
     * @return string
     */
    public function get_version() {
        return FORMAX_VERSION;
    }
}
