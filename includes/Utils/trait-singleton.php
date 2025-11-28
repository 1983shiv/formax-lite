<?php
/**
 * Singleton Trait
 *
 * @package FormaX\Utils
 */

namespace FormaX\Utils;

/**
 * Singleton trait
 */
trait Singleton {
    
    /**
     * Single instance
     *
     * @var object
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @param mixed ...$args Constructor arguments.
     * @return object
     */
    public static function instance( ...$args ) {
        if ( null === self::$instance ) {
            self::$instance = new self( ...$args );
        }
        
        return self::$instance;
    }
    
    /**
     * Prevent cloning
     */
    private function __clone() {}
    
    /**
     * Prevent unserializing
     */
    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize singleton' );
    }
}
