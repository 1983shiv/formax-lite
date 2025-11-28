<?php
/**
 * Plugin Deactivator
 *
 * @package FormaX\Core
 */

namespace FormaX\Core;

/**
 * Deactivator class
 */
class Deactivator {
    
    /**
     * Deactivate plugin
     */
    public static function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Trigger deactivation action
        do_action( 'formax_deactivated' );
    }
}
