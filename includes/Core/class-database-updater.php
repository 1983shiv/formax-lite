<?php
/**
 * Database Updater
 *
 * Handles database schema updates and migrations
 *
 * @package FormaX\Core
 */

namespace FormaX\Core;

/**
 * Database Updater Class
 */
class DatabaseUpdater {
    
    /**
     * Run database updates
     */
    public static function update() {
        $current_version = get_option('formax_db_version', '1.0.0');
        
        // Only run updates if version has changed
        if (version_compare($current_version, FORMAX_VERSION, '>=')) {
            // Already up to date, no need to update option
            return;
        }
        
        // Check if we need to update to Phase 3 schema
        if (version_compare($current_version, '1.0.3', '<')) {
            self::updateToPhase3Schema();
        }
        
        // Update version only when changes were made
        update_option('formax_db_version', FORMAX_VERSION);
    }
    
    /**
     * Update submissions table to Phase 3 schema
     * Adds user_id, ip_address, user_agent columns if they don't exist
     */
    private static function updateToPhase3Schema() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'formax_submissions';
        
        // Check if table exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Checking table existence for migration
        $table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) );
        if (!$table_exists) {
            // Table doesn't exist, will be created by activator
            return;
        }
        
        // Get current columns
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Getting columns for migration
        $columns = $wpdb->get_results( "SHOW COLUMNS FROM " . esc_sql( $table_name ) );
        $column_names = wp_list_pluck($columns, 'Field');
        
        // Add user_id column if missing
        if (!in_array('user_id', $column_names)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Database migration adding column
            $wpdb->query( "ALTER TABLE " . esc_sql( $table_name ) . " ADD COLUMN user_id bigint(20) UNSIGNED DEFAULT NULL AFTER data" );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Database migration adding index
            $wpdb->query( "ALTER TABLE " . esc_sql( $table_name ) . " ADD KEY user_id (user_id)" );
        }
        
        // Add ip_address column if missing
        if (!in_array('ip_address', $column_names)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Database migration adding column
            $wpdb->query( "ALTER TABLE " . esc_sql( $table_name ) . " ADD COLUMN ip_address varchar(45) DEFAULT NULL AFTER user_id" );
        }
        
        // Add user_agent column if missing
        if (!in_array('user_agent', $column_names)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Database migration adding column
            $wpdb->query( "ALTER TABLE " . esc_sql( $table_name ) . " ADD COLUMN user_agent varchar(255) DEFAULT NULL AFTER ip_address" );
        }
        
        // Remove meta column if it exists (from old schema)
        if (in_array('meta', $column_names)) {
            // First, try to migrate data from meta to new columns if possible
            self::migrateMetaColumn($table_name);
            
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Database migration removing column
            $wpdb->query( "ALTER TABLE " . esc_sql( $table_name ) . " DROP COLUMN meta" );
        }
        
        // Note: Keep updated_at column as user wants to maintain it
    }
    
    /**
     * Migrate data from meta column to separate columns
     *
     * @param string $table_name Table name
     */
    private static function migrateMetaColumn($table_name) {
        global $wpdb;
        
        // Get all rows with meta data
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration query
        $rows = $wpdb->get_results(
            "SELECT id, meta 
            FROM " . esc_sql( $table_name ) . " 
            WHERE meta IS NOT NULL AND meta != ''",
        ARRAY_A);
        
        foreach ($rows as $row) {
            $meta = maybe_unserialize($row['meta']);
            if (!is_array($meta)) {
                $meta = json_decode($row['meta'], true);
            }
            
            if (is_array($meta)) {
                $update_data = [];
                
                if (isset($meta['user_id'])) {
                    $update_data['user_id'] = intval($meta['user_id']);
                }
                if (isset($meta['ip_address'])) {
                    $update_data['ip_address'] = $meta['ip_address'];
                }
                if (isset($meta['user_agent'])) {
                    $update_data['user_agent'] = substr($meta['user_agent'], 0, 255);
                }
                
                if (!empty($update_data)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration update
                    $wpdb->update(
                        $table_name,
                        $update_data,
                        array('id' => intval($row['id'])),
                        array('%d', '%s', '%s'),
                        array('%d')
                    );
                }
            }
        }
    }
}
