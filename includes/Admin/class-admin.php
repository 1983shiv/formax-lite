<?php
/**
 * Admin Class
 *
 * @package FormaX\Admin
 */

namespace FormaX\Admin;

use FormaX\Utils\Singleton;
use FormaX\Core\Loader;

/**
 * Admin class
 */
class Admin {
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
        $this->loader->add_action( 'admin_menu', $this, 'add_admin_menu' );
        $this->loader->add_action( 'admin_enqueue_scripts', $this, 'enqueue_assets' );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __( 'FormaX', 'formax-lite' ),
            __( 'FormaX', 'formax-lite' ),
            'manage_options',
            'formax',
            array( $this, 'render_admin_page' ),
            'dashicons-forms',
            30
        );
        
        add_submenu_page(
            'formax',
            __( 'Dashboard', 'formax-lite' ),
            __( 'Dashboard', 'formax-lite' ),
            'manage_options',
            'formax',
            array( $this, 'render_admin_page' )
        );
        
        add_submenu_page(
            'formax',
            __( 'All Forms', 'formax-lite' ),
            __( 'All Forms', 'formax-lite' ),
            'manage_options',
            'formax-forms',
            array( $this, 'render_admin_page' )
        );
        
        add_submenu_page(
            'formax',
            __( 'Submissions', 'formax-lite' ),
            __( 'Submissions', 'formax-lite' ),
            'manage_options',
            'formax-submissions',
            array( $this, 'render_admin_page' )
        );
        
        add_submenu_page(
            'formax',
            __( 'Settings', 'formax-lite' ),
            __( 'Settings', 'formax-lite' ),
            'manage_options',
            'formax-settings',
            array( $this, 'render_admin_page' )
        );
    }
    
    /**
     * Enqueue admin assets
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( $hook ) {
        // Only load on plugin pages
        if ( strpos( $hook, 'formax' ) === false ) {
            return;
        }
        
        // Enqueue WordPress React dependencies
        wp_enqueue_script( 'wp-element' );
        wp_enqueue_script( 'react' );
        wp_enqueue_script( 'react-dom' );
        
        // Determine which version to load (Pro or Lite)
        $is_pro = defined('FORMAX_IS_PRO') && FORMAX_IS_PRO;
        $css_file = $is_pro ? 'assets/dist/css/admin-pro.css' : 'assets/dist/css/admin.css';
        $script_file = $is_pro ? 'assets/dist/js/admin-pro.js' : 'assets/dist/js/admin.js';
        
        // Enqueue admin styles
        wp_enqueue_style(
            'formax-admin',
            FORMAX_URL . $css_file,
            array(),
            FORMAX_VERSION
        );
        
        // Enqueue admin script
        wp_enqueue_script(
            'formax-admin',
            FORMAX_URL . $script_file,
            array( 'wp-element', 'react', 'react-dom' ),
            FORMAX_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script(
            'formax-admin',
            'formaxAdmin',
            array(
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'restUrl'   => get_rest_url( null, 'formax/v1' ),
                'nonce'     => wp_create_nonce( 'wp_rest' ),
                'version'   => FORMAX_VERSION,
                'isPro'     => defined('FORMAX_IS_PRO') && FORMAX_IS_PRO,
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Admin page parameter, read-only for UI state
                'currentPage' => isset( $_GET['page'] ) ? sanitize_text_field( $_GET['page'] ) : 'formax',
                'adminEmail' => get_option( 'admin_email' ),
            )
        );
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        require_once FORMAX_PATH . 'includes/Admin/views/admin-page.php';
    }
}
