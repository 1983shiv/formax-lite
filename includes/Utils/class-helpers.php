<?php
/**
 * Helper Functions
 *
 * @package FormaX\Utils
 */

namespace FormaX\Utils;

/**
 * Helpers class
 */
class Helpers {
    
    /**
     * Sanitize array recursively
     *
     * @param array $array Input array.
     * @return array
     */
    public static function sanitize_array( $array ) {
        if ( ! is_array( $array ) ) {
            return array();
        }
        
        $sanitized = array();
        
        foreach ( $array as $key => $value ) {
            $key = sanitize_key( $key );
            
            if ( is_array( $value ) ) {
                $sanitized[ $key ] = self::sanitize_array( $value );
            } else {
                $sanitized[ $key ] = sanitize_text_field( $value );
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Check if current user can manage plugin
     *
     * @return bool
     */
    public static function current_user_can_manage() {
        return current_user_can( 'manage_options' );
    }
    
    /**
     * Get plugin option
     *
     * @param string $key     Option key.
     * @param mixed  $default Default value.
     * @return mixed
     */
    public static function get_option( $key, $default = null ) {
        $options = get_option( 'formax_options', array() );
        return isset( $options[ $key ] ) ? $options[ $key ] : $default;
    }
    
    /**
     * Update plugin option
     *
     * @param string $key   Option key.
     * @param mixed  $value Option value.
     * @return bool
     */
    public static function update_option( $key, $value ) {
        $options         = get_option( 'formax_options', array() );
        $options[ $key ] = $value;
        return update_option( 'formax_options', $options );
    }
    
    /**
     * Delete plugin option
     *
     * @param string $key Option key.
     * @return bool
     */
    public static function delete_option( $key ) {
        $options = get_option( 'formax_options', array() );
        
        if ( isset( $options[ $key ] ) ) {
            unset( $options[ $key ] );
            return update_option( 'formax_options', $options );
        }
        
        return false;
    }
}
