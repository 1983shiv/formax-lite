<?php
/**
 * Plugin Name: FormaX Lite - Form Builder
 * Plugin URI: https://wordpress.org/plugins/formax-lite
 * Description: A modern, drag-and-drop WordPress form builder with React interface and advanced features
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Shiv Srivastsava
 * Author URI: https://github.com/1983shiv/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: formax-lite
 * Domain Path: /languages
 *
 * @package FormaX
 */

namespace FormaX;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Enable error logging for debugging
if (!defined('WP_DEBUG_LOG')) {
    define('WP_DEBUG_LOG', true);
}

// Check PHP version requirement
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    if (is_admin()) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p><strong>FormaX Plugin Error:</strong> This plugin requires PHP 7.4 or higher. You are running PHP ' . PHP_VERSION . '. Please contact your hosting provider to upgrade PHP.</p></div>';
        });
    }
    return; // Stop loading the plugin
}

// Define plugin constants
// define( 'FORMAX_VERSION', '1.0.0' );
define( 'FORMAX_VERSION', time() );
define( 'FORMAX_FILE', __FILE__ );
define( 'FORMAX_PATH', plugin_dir_path( __FILE__ ) );
define( 'FORMAX_URL', plugin_dir_url( __FILE__ ) );
define( 'FORMAX_BASENAME', plugin_basename( __FILE__ ) );
define( 'FORMAX_SLUG', 'formax-lite' );

// Define Pro version flag (will be replaced during build)
define( 'FORMAX_IS_PRO', false );

// Load Composer autoloader if available
if ( file_exists( FORMAX_PATH . 'vendor/autoload.php' ) ) {
    require_once FORMAX_PATH . 'vendor/autoload.php';
}

// Load core files
require_once FORMAX_PATH . 'includes/Interfaces/ModelInterface.php';
require_once FORMAX_PATH . 'includes/Interfaces/RepositoryInterface.php';
require_once FORMAX_PATH . 'includes/Interfaces/ControllerInterface.php';
require_once FORMAX_PATH . 'includes/Interfaces/ValidationResult.php';
require_once FORMAX_PATH . 'includes/Abstracts/AbstractModel.php';
require_once FORMAX_PATH . 'includes/Abstracts/AbstractRepository.php';
require_once FORMAX_PATH . 'includes/Abstracts/AbstractController.php';
require_once FORMAX_PATH . 'includes/Abstracts/AbstractValidator.php';
require_once FORMAX_PATH . 'includes/Models/Form.php';
require_once FORMAX_PATH . 'includes/Models/class-submission.php';
require_once FORMAX_PATH . 'includes/Models/Draft.php';
require_once FORMAX_PATH . 'includes/Repositories/FormRepository.php';
require_once FORMAX_PATH . 'includes/Repositories/SubmissionRepository.php';
require_once FORMAX_PATH . 'includes/Repositories/DraftRepository.php';
require_once FORMAX_PATH . 'includes/Validators/RequiredValidator.php';
require_once FORMAX_PATH . 'includes/Validators/EmailValidator.php';
require_once FORMAX_PATH . 'includes/Validators/MinLengthValidator.php';
require_once FORMAX_PATH . 'includes/Validators/MaxLengthValidator.php';
require_once FORMAX_PATH . 'includes/Validators/FileValidator.php';
require_once FORMAX_PATH . 'includes/Services/ValidationService.php';
require_once FORMAX_PATH . 'includes/Services/EmailService.php';
require_once FORMAX_PATH . 'includes/Services/NotificationService.php';
require_once FORMAX_PATH . 'includes/Services/GDPRService.php';
require_once FORMAX_PATH . 'includes/Services/DraftCleanupService.php';
require_once FORMAX_PATH . 'includes/Controllers/BaseController.php';
require_once FORMAX_PATH . 'includes/Controllers/FormsController.php';
require_once FORMAX_PATH . 'includes/Controllers/SubmissionsController.php';
require_once FORMAX_PATH . 'includes/Controllers/SubmissionsManagementController.php';
require_once FORMAX_PATH . 'includes/Controllers/GDPRController.php';
require_once FORMAX_PATH . 'includes/Controllers/DraftsController.php';
require_once FORMAX_PATH . 'includes/Controllers/ThemesController.php';
require_once FORMAX_PATH . 'includes/Controllers/ThemeCustomizerController.php';
require_once FORMAX_PATH . 'includes/Database/Migrations.php';
require_once FORMAX_PATH . 'includes/Core/Container.php';

// Load theme system (Phase 6)
require_once FORMAX_PATH . 'includes/Interfaces/ThemeStrategyInterface.php';
require_once FORMAX_PATH . 'includes/Themes/AbstractThemeStrategy.php';
require_once FORMAX_PATH . 'includes/Themes/DefaultThemeStrategy.php';
require_once FORMAX_PATH . 'includes/Themes/MinimalThemeStrategy.php';
require_once FORMAX_PATH . 'includes/Themes/ModernThemeStrategy.php';
require_once FORMAX_PATH . 'includes/Services/ThemeManager.php';

// Load utility classes
require_once FORMAX_PATH . 'includes/Utils/trait-singleton.php';
require_once FORMAX_PATH . 'includes/Utils/class-helpers.php';
require_once FORMAX_PATH . 'includes/Utils/class-pro-features.php';
require_once FORMAX_PATH . 'includes/Utils/FileSecurity.php';
require_once FORMAX_PATH . 'includes/Utils/class-file-handler.php';

// Load controllers
require_once FORMAX_PATH . 'includes/Controllers/FileDownloadController.php';

// Legacy files for backward compatibility
require_once FORMAX_PATH . 'includes/Admin/class-admin.php';
require_once FORMAX_PATH . 'includes/Admin/class-admin-api.php';
require_once FORMAX_PATH . 'includes/Core/class-loader.php';
require_once FORMAX_PATH . 'includes/Core/class-base.php';
require_once FORMAX_PATH . 'includes/Core/class-activator.php';
require_once FORMAX_PATH . 'includes/Core/class-deactivator.php';
require_once FORMAX_PATH . 'includes/Core/class-database-updater.php';

/**
 * Plugin activation hook
 */
function activate_formax() {
    // Run database migrations
    $migrations = new Database\Migrations();
    $result = $migrations->run();
    
    if ( ! $result ) {
        wp_die( 'FormaX: Failed to create database tables. Please check your database permissions.' );
    }
    
    // Call legacy activator for any additional setup
    Core\Activator::activate();
    
    // Flush rewrite rules
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate_formax' );

/**
 * Plugin deactivation hook
 */
function deactivate_formax() {
    Core\Deactivator::deactivate();
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate_formax' );

/**
 * Plugin uninstall (when deleted)
 */
function uninstall_formax() {
    // Only run if this is actually an uninstall
    if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
        return;
    }
    
    // Ask user confirmation before deleting data
    $delete_data = get_option( 'formax_delete_data_on_uninstall', false );
    
    if ( $delete_data ) {
        // Drop database tables
        $migrations = new Database\Migrations();
        $migrations->dropTables();
        
        // Delete plugin options
        delete_option( 'formax_settings' );
        delete_option( 'formax_db_version' );
        delete_option( 'formax_delete_data_on_uninstall' );
    }
}
register_uninstall_hook( __FILE__, __NAMESPACE__ . '\\uninstall_formax' );

/**
 * Initialize the plugin
 */
function init_formax() {
    // Run database updates if needed
    Core\DatabaseUpdater::update();
    
    // Check if database migration is needed
    $migrations = new Database\Migrations();
    if ( $migrations->needsMigration() ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p><strong>FormaX:</strong> Database update required. Please deactivate and reactivate the plugin.</p>';
            echo '</div>';
        });
    }
    
    // Initialize NotificationService to register email hooks (singleton)
    // This MUST be initialized early so hooks are registered before any submissions
    Services\NotificationService::instance();
    
    // Initialize Draft Cleanup Service (for cron jobs) - only if Pro
    if (defined('FORMAX_IS_PRO') && FORMAX_IS_PRO) {
        try {
            new Services\DraftCleanupService();
        } catch (\Exception $e) {
            // Silently handle initialization errors
        }
    }
    
    // Initialize the main plugin class
    Core\Base::instance()->run();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\init_formax' );

/**
 * Enable cookie authentication for file download endpoint
 * This allows users to access files when logged in via browser
 */
/**
 * Authenticate users for file download endpoint using cookies
 * Uses rest_pre_dispatch to ensure user is set right before controller method runs
 */
add_filter( 'rest_pre_dispatch', function( $result, $server, $request ) {
    // Only apply to our file download endpoint
    $route = $request->get_route();
    
    if ( strpos( $route, '/formax/v1/files/' ) === false ) {
        return $result;
    }
    
    // Check if user is already authenticated
    if ( is_user_logged_in() ) {
        return $result;
    }
    
    // Try WordPress cookie authentication
    $cookie_user = wp_validate_auth_cookie( '', 'logged_in' );
    
    if ( $cookie_user ) {
        wp_set_current_user( $cookie_user );
    }
    
    return $result;
}, 10, 3 );

/**
 * Get the container instance
 *
 * @return Core\Container
 */
function container(): Core\Container {
    static $container = null;
    
    if ( $container === null ) {
        $container = new Core\Container();
        
        // Register core bindings
        $container->singleton( 'FormaX\\Repositories\\FormRepository', function() {
            return new Repositories\FormRepository();
        });
        
        $container->singleton( 'FormaX\\Repositories\\SubmissionRepository', function() {
            return new Repositories\SubmissionRepository();
        });
        
        $container->singleton( 'FormaX\\Database\\Migrations', function() {
            return new Database\Migrations();
        });
    }
    
    return $container;
}

/**
 * Get form repository instance
 *
 * @return Repositories\FormRepository
 */
function form_repository(): Repositories\FormRepository {
    return container()->make( 'FormaX\\Repositories\\FormRepository' );
}

/**
 * Get submission repository instance
 *
 * @return Repositories\SubmissionRepository
 */
function submission_repository(): Repositories\SubmissionRepository {
    return container()->make( 'FormaX\\Repositories\\SubmissionRepository' );
}


