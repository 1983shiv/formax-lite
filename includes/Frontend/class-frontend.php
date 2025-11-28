<?php
/**
 * Frontend Class
 *
 * @package FormaX\Frontend
 */

namespace FormaX\Frontend;

use FormaX\Utils\Singleton;
use FormaX\Core\Loader;

/**
 * Frontend class
 */
class Frontend {
    use Singleton;
    
    /**
     * Loader instance
     *
     * @var Loader
     */
    protected $loader;
    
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
        $this->loader->add_action( 'wp_enqueue_scripts', $this, 'enqueue_assets' );
        $this->loader->add_action( 'init', $this, 'register_shortcode' );
        
        // Initialize shortcode handler
        $this->loader->add_action( 'init', $this, 'init_shortcode_handler' );
    }
    
    /**
     * Initialize shortcode handler
     */
    public function init_shortcode_handler() {
        require_once FORMAX_PATH . 'includes/Frontend/class-shortcode.php';
    }
    
    /**
     * Register shortcode
     */
    public function register_shortcode() {
        add_shortcode( 'formax', array( $this, 'render_shortcode' ) );
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        // Enqueue WordPress React dependencies
        wp_enqueue_script( 'wp-element' );
        
        // Determine which version to load (Pro or Lite)
        $is_pro = defined('FORMAX_IS_PRO') && FORMAX_IS_PRO;
        $css_file = $is_pro ? 'assets/dist/css/frontend-pro.css' : 'assets/dist/css/frontend.css';
        $script_file = $is_pro ? 'assets/dist/js/frontend-pro.js' : 'assets/dist/js/frontend.js';
        
        // Enqueue frontend CSS
        wp_enqueue_style(
            'formax-frontend',
            FORMAX_URL . $css_file,
            array(),
            FORMAX_VERSION
        );
        
        // Enqueue frontend script
        wp_enqueue_script(
            'formax-frontend',
            FORMAX_URL . $script_file,
            array( 'wp-element' ),
            FORMAX_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script(
            'formax-frontend',
            'formaxFrontend',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'restUrl' => get_rest_url( null, 'formax/v1' ),
                'nonce'   => wp_create_nonce( 'wp_rest' ),
                'version' => FORMAX_VERSION,
                'isPro'   => defined('FORMAX_IS_PRO') && FORMAX_IS_PRO,
            )
        );
        
        // Get current user data for autofill
        $currentUser = null;
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $currentUser = array(
                'id' => $user->ID,
                'email' => $user->user_email,
                'displayName' => $user->display_name,
                'firstName' => $user->first_name,
                'lastName' => $user->last_name,
            );
        }
        
        // Also add formaxData for backward compatibility
        wp_localize_script(
            'formax-frontend',
            'formaxData',
            array(
                'apiUrl' => get_rest_url( null, 'formax/v1' ),
                'nonce'  => wp_create_nonce( 'wp_rest' ),
                'isPro'  => defined('FORMAX_IS_PRO') && FORMAX_IS_PRO,
                'serverMaxSize' => \FormaX\Utils\FileHandler::getServerUploadLimits()['effective_limit_formatted'],
                'currentUser' => $currentUser,
                'isLoggedIn' => is_user_logged_in(),
                'settings' => get_option('formax_options', [])
            )
        );
    }
    
    /**
     * Render shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'id'   => '',
                'type' => 'default',
            ),
            $atts,
            'formax'
        );
        
        ob_start();
        require FORMAX_PATH . 'includes/Frontend/views/shortcode.php';
        return ob_get_clean();
    }
}
