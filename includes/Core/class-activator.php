<?php
/**
 * Plugin Activator
 *
 * @package FormaX\Core
 */

namespace FormaX\Core;

/**
 * Activator class
 */
class Activator {
    
    /**
     * Activate plugin
     */
    public static function activate() {
        // Create database tables
        self::createTables();
        
        // Set default options
        $default_options = array(
            'version'                       => FORMAX_VERSION,
            // Email notification defaults (using free tier templates)
            'enable_admin_notifications'    => false,
            'admin_notification_email'      => get_option('admin_email'),
            'admin_email_template'          => 'minimal', // Free default
            'admin_email_subject'           => 'New Form Submission: {form_title}',
            'enable_user_notifications'     => false,
            'user_email_template'           => 'simple', // Free default
            'user_email_subject'            => 'Thank you for your submission',
            'user_email_message'            => '',
        );
        
        if ( ! get_option( 'formax_options' ) ) {
            add_option( 'formax_options', $default_options );
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Set activation timestamp
        update_option( 'formax_activated_at', time() );
        
        // Schedule cron job for cleaning expired drafts
        if (!wp_next_scheduled('formax_cleanup_expired_drafts')) {
            wp_schedule_event(time(), 'daily', 'formax_cleanup_expired_drafts');
        }
        
        // Trigger activation action
        do_action( 'formax_activated' );
    }
    
    /**
     * Create database tables
     */
    private static function createTables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Forms table
        $forms_table = $wpdb->prefix . 'formax_forms';
        $forms_sql = "CREATE TABLE IF NOT EXISTS {$forms_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            fields longtext,
            settings longtext,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_by bigint(20) UNSIGNED,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status),
            KEY created_by (created_by),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Submissions table
        $submissions_table = $wpdb->prefix . 'formax_submissions';
        $submissions_sql = "CREATE TABLE IF NOT EXISTS {$submissions_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id bigint(20) UNSIGNED NOT NULL,
            data longtext NOT NULL,
            user_id bigint(20) UNSIGNED DEFAULT NULL,
            ip_address varchar(45),
            user_agent varchar(255),
            status varchar(20) NOT NULL DEFAULT 'unread',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY user_id (user_id),
            KEY status (status),
            KEY created_at (created_at),
            CONSTRAINT fk_form_id FOREIGN KEY (form_id) REFERENCES {$forms_table} (id) ON DELETE CASCADE
        ) $charset_collate;";
        
        // Drafts table for Save and Continue feature
        $drafts_table = $wpdb->prefix . 'formax_drafts';
        $drafts_sql = "CREATE TABLE IF NOT EXISTS {$drafts_table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id bigint(20) UNSIGNED NOT NULL,
            token varchar(64) NOT NULL,
            user_email varchar(255),
            user_id bigint(20) UNSIGNED DEFAULT NULL,
            draft_data longtext NOT NULL,
            ip_address varchar(45),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at datetime NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            PRIMARY KEY (id),
            UNIQUE KEY token (token),
            KEY form_id (form_id),
            KEY user_email (user_email),
            KEY expires_at (expires_at),
            KEY status (status),
            CONSTRAINT fk_draft_form_id FOREIGN KEY (form_id) REFERENCES {$forms_table} (id) ON DELETE CASCADE
        ) $charset_collate;";
        
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $forms_sql );
        dbDelta( $submissions_sql );
        dbDelta( $drafts_sql );
        
        // Update database version
        update_option( 'formax_db_version', FORMAX_VERSION );
    }
}
