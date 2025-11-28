<?php
/**
 * REST Controller Base
 *
 * @package FormaX\API
 */

namespace FormaX\API;

use WP_REST_Controller;

/**
 * REST_Controller class
 */
abstract class REST_Controller extends WP_REST_Controller {
    
    /**
     * API namespace
     *
     * @var string
     */
    protected $namespace = 'formax/v1';
    
    /**
     * Check if user can manage plugin
     *
     * @return bool
     */
    protected function check_manage_permission() {
        return current_user_can( 'manage_options' );
    }
    
    /**
     * Check if user is authenticated
     *
     * @return bool
     */
    protected function check_auth_permission() {
        return is_user_logged_in();
    }
    
    /**
     * Public permission callback (always true)
     *
     * @return bool
     */
    protected function check_public_permission() {
        return true;
    }
}
