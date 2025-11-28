<?php
/**
 * Admin API
 *
 * @package FormaX\Admin
 */

namespace FormaX\Admin;

use FormaX\Utils\Helpers;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Admin_API class
 */
class Admin_API {
    
    /**
     * Get admin settings
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public static function get_settings( $request ) {
        try {
            if ( ! current_user_can( 'manage_options' ) ) {
                return new \WP_Error(
                    'rest_forbidden',
                    __( 'You do not have permission to access admin settings.', 'formax-lite' ),
                    array( 'status' => 403 )
                );
            }
            
            $settings = get_option( 'formax_options', array() );
            
            // Ensure settings is an array
            if ( ! is_array( $settings ) ) {
                $settings = array();
            }
            
            return new \WP_REST_Response(
                array(
                    'success'  => true,
                    'settings' => $settings,
                ),
                200
            );
        } catch ( \Exception $e ) {
            return new \WP_Error(
                'rest_error',
                $e->getMessage(),
                array( 'status' => 500 )
            );
        }
    }
    
    /**
     * Update admin settings
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public static function update_settings( $request ) {
        try {
            if ( ! current_user_can( 'manage_options' ) ) {
                return new \WP_Error(
                    'rest_forbidden',
                    __( 'You do not have permission to update admin settings.', 'formax-lite' ),
                    array( 'status' => 403 )
                );
            }
            
            $settings = $request->get_json_params();
            
            if ( empty( $settings ) ) {
                return new \WP_Error(
                    'rest_invalid_data',
                    __( 'Invalid settings data.', 'formax-lite' ),
                    array( 'status' => 400 )
                );
            }
            
            $sanitized_settings = Helpers::sanitize_array( $settings );
            $updated = update_option( 'formax_options', $sanitized_settings );
            
            if ( $updated || get_option( 'formax_options' ) === $sanitized_settings ) {
                return new \WP_REST_Response(
                    array(
                        'success'  => true,
                        'message'  => __( 'Settings updated successfully.', 'formax-lite' ),
                        'settings' => $sanitized_settings,
                    ),
                    200
                );
            }
            
            return new \WP_Error(
                'rest_update_failed',
                __( 'Failed to update settings.', 'formax-lite' ),
                array( 'status' => 500 )
            );
        } catch ( \Exception $e ) {
            return new \WP_Error(
                'rest_error',
                $e->getMessage(),
                array( 'status' => 500 )
            );
        }
    }
}
