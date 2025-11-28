<?php
/**
 * Database Migrations
 *
 * Handles database schema creation and updates
 * Following Single Responsibility Principle
 *
 * @package FormaX\Database
 */

namespace FormaX\Database;

/**
 * Migrations Class
 */
class Migrations {
    
    /**
     * WordPress database instance
     *
     * @var object
     */
    private $wpdb;
    
    /**
     * Charset collate for tables
     *
     * @var string
     */
    private string $charsetCollate;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->charsetCollate = $wpdb->get_charset_collate();
    }
    
    /**
     * Run all migrations
     *
     * @return bool
     */
    public function run(): bool {
        try {
            $this->createFormsTable();
            $this->createSubmissionsTable();
            
            // Update version option to track migration state
            \update_option('formax_db_version', '1.0.0');
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Create forms table
     *
     * @return bool
     */
    private function createFormsTable(): bool {
        $tableName = $this->wpdb->prefix . 'formax_forms';
        
        $sql = "CREATE TABLE {$tableName} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            fields longtext,
            settings longtext,
            status enum('active','inactive','draft') DEFAULT 'active',
            created_by bigint(20) unsigned,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_created_by (created_by),
            KEY idx_created_at (created_at),
            KEY idx_title (title(50))
        ) {$this->charsetCollate};";
        
        return $this->executeDDL($sql);
    }
    
    /**
     * Create submissions table
     *
     * @return bool
     */
    private function createSubmissionsTable(): bool {
        $tableName = $this->wpdb->prefix . 'formax_submissions';
        
        // Note: dbDelta doesn't handle CONSTRAINT syntax well, so we create table first
        // then add foreign key separately
        $sql = "CREATE TABLE {$tableName} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id bigint(20) unsigned NOT NULL,
            data longtext NOT NULL,
            user_id bigint(20) unsigned DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent varchar(255) DEFAULT NULL,
            meta longtext,
            status enum('unread','read','spam','archived') DEFAULT 'unread',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_form_id (form_id),
            KEY idx_user_id (user_id),
            KEY idx_status (status),
            KEY idx_created_at (created_at),
            KEY idx_form_status (form_id, status)
        ) {$this->charsetCollate};";
        
        $result = $this->executeDDL($sql);
        
        // Add foreign key constraint separately (dbDelta doesn't handle it well)
        if ($result) {
            $formsTable = $this->wpdb->prefix . 'formax_forms';
            
            // Check if foreign key already exists
            $fkExists = $this->wpdb->get_var(
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Parameters are being prepared by wpdb->prepare() call below
                $this->wpdb->prepare(
                    "SELECT CONSTRAINT_NAME 
                    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                    WHERE TABLE_SCHEMA = %s 
                    AND TABLE_NAME = %s 
                    AND CONSTRAINT_NAME = 'fk_submission_form'",
                    DB_NAME, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- WordPress DB constant
                    $tableName // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Variable being passed to prepare()
                )
            );
            
            if (!$fkExists) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table names from schema, ALTER TABLE for migration
                $this->wpdb->query(
                    "ALTER TABLE " . esc_sql( $tableName ) . " 
                    ADD CONSTRAINT fk_submission_form 
                    FOREIGN KEY (form_id) 
                    REFERENCES " . esc_sql( $formsTable ) . " (id) 
                    ON DELETE CASCADE"
                );
                
                if ($this->wpdb->last_error) {
                    // Foreign key failed, but table exists - don't fail
                }
            }
        }
        
        return $result;
    }
    
    /**
     * Execute DDL statement safely
     *
     * @param string $sql
     * @return bool
     */
    private function executeDDL(string $sql): bool {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $result = \dbDelta($sql);
        
        // Check if there were any errors
        if ($this->wpdb->last_error) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Drop all tables (for uninstall)
     *
     * @return bool
     */
    public function dropTables(): bool {
        try {
            // Drop in reverse order due to foreign key constraints
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Controlled table drop for uninstall
            $this->wpdb->query( "DROP TABLE IF EXISTS " . esc_sql( $this->wpdb->prefix . 'formax_submissions' ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Controlled table drop for uninstall
            $this->wpdb->query( "DROP TABLE IF EXISTS " . esc_sql( $this->wpdb->prefix . 'formax_forms' ) );
            
            // Remove version option
            \delete_option('formax_db_version');
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Check if migration is needed
     *
     * @return bool
     */
    public function needsMigration(): bool {
        $currentVersion = \get_option('formax_db_version', '0.0.0');
        $targetVersion = '1.0.0';
        
        return version_compare($currentVersion, $targetVersion, '<');
    }
    
    /**
     * Check if tables exist
     *
     * @return bool
     */
    public function tablesExist(): bool {
        $formsTable = $this->wpdb->prefix . 'formax_forms';
        $submissionsTable = $this->wpdb->prefix . 'formax_submissions';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- One-time table existence check with prepare()
        $formsExists = $this->wpdb->get_var( $this->wpdb->prepare( "SHOW TABLES LIKE %s", $formsTable ) ) === $formsTable;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- One-time table existence check with prepare()
        $submissionsExists = $this->wpdb->get_var( $this->wpdb->prepare( "SHOW TABLES LIKE %s", $submissionsTable ) ) === $submissionsTable;
        
        return $formsExists && $submissionsExists;
    }
    
    /**
     * Get table info for debugging
     *
     * @return array
     */
    public function getTableInfo(): array {
        $info = [];
        
        $tables = [
            'forms' => $this->wpdb->prefix . 'formax_forms',
            'submissions' => $this->wpdb->prefix . 'formax_submissions'
        ];
        
        foreach ($tables as $key => $tableName) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Debug query with escaped table name
            $exists = $this->wpdb->get_var("SHOW TABLES LIKE '" . esc_sql( $tableName ) . "'") === $tableName;
            $info[$key] = [
                'name' => $tableName,
                'exists' => $exists,
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Debug query with escaped table name
                'rows' => $exists ? (int) $this->wpdb->get_var("SELECT COUNT(*) FROM " . esc_sql( $tableName )) : 0
            ];
        }
        
        $info['db_version'] = \get_option('formax_db_version', 'not set');
        
        return $info;
    }
    
    /**
     * Verify table structure integrity
     *
     * @return array
     */
    public function verifyIntegrity(): array {
        $results = [
            'forms_table' => false,
            'submissions_table' => false,
            'foreign_key' => false,
            'indexes' => false
        ];
        
        // Check forms table structure
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Structure verification query
        $formsColumns = $this->wpdb->get_results( "SHOW COLUMNS FROM " . esc_sql( $this->wpdb->prefix . 'formax_forms' ) );
        $expectedFormsColumns = ['id', 'title', 'description', 'fields', 'settings', 'status', 'created_by', 'created_at', 'updated_at'];
        $actualFormsColumns = array_column($formsColumns, 'Field');
        
        $results['forms_table'] = empty(array_diff($expectedFormsColumns, $actualFormsColumns));
        
        // Check submissions table structure
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Structure verification query
        $submissionsColumns = $this->wpdb->get_results( "SHOW COLUMNS FROM " . esc_sql( $this->wpdb->prefix . 'formax_submissions' ) );
        $expectedSubmissionsColumns = ['id', 'form_id', 'data', 'meta', 'status', 'created_at', 'updated_at'];
        $actualSubmissionsColumns = array_column($submissionsColumns, 'Field');
        
        $results['submissions_table'] = empty(array_diff($expectedSubmissionsColumns, $actualSubmissionsColumns));
        
        // Check foreign key constraint
        $foreignKeys = $this->wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.LikeWildcardsInQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Foreign key check
            $this->wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() for safety
                "SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = %s 
                AND CONSTRAINT_NAME LIKE 'fk_%%'", // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.LikeWildcardsInQuery -- Escaped wildcard
                $this->wpdb->prefix . 'formax_submissions' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name variable
            )
        );
        
        $results['foreign_key'] = !empty($foreignKeys);
        
        // Check indexes
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Index verification query
        $formsIndexes = $this->wpdb->get_results( "SHOW INDEX FROM " . esc_sql( $this->wpdb->prefix . 'formax_forms' ) . " WHERE Key_name != 'PRIMARY'" );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Index verification query
        $submissionsIndexes = $this->wpdb->get_results( "SHOW INDEX FROM " . esc_sql( $this->wpdb->prefix . 'formax_submissions' ) . " WHERE Key_name != 'PRIMARY'" );
        
        $results['indexes'] = count($formsIndexes) >= 3 && count($submissionsIndexes) >= 3;
        
        return $results;
    }
    
    /**
     * Repair database issues
     *
     * @return bool
     */
    public function repair(): bool {
        try {
            // Re-run migrations to fix any issues
            return $this->run();
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Get database statistics
     *
     * @return array
     */
    public function getStatistics(): array {
        $stats = [
            'forms_count' => 0,
            'submissions_count' => 0,
            'database_size' => 0,
            'last_submission' => null
        ];
        
        if ($this->tablesExist()) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Statistics query
            $stats['forms_count'] = (int) $this->wpdb->get_var( "SELECT COUNT(*) FROM " . esc_sql( $this->wpdb->prefix . 'formax_forms' ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Statistics query
            $stats['submissions_count'] = (int) $this->wpdb->get_var( "SELECT COUNT(*) FROM " . esc_sql( $this->wpdb->prefix . 'formax_submissions' ) );
            
            // Get database size
            $dbSize = $this->wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Size calculation
                $this->wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() for safety
                    "SELECT SUM(data_length + index_length) as size 
                    FROM information_schema.tables 
                    WHERE table_schema = DATABASE() 
                    AND table_name IN (%s, %s)",
                    $this->wpdb->prefix . 'formax_forms', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name
                    $this->wpdb->prefix . 'formax_submissions' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name
                )
            );
            
            if (!empty($dbSize)) {
                $stats['database_size'] = (int) $dbSize[0]->size;
            }
            
            // Get last submission date
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Last submission query
            $lastSubmission = $this->wpdb->get_var( "SELECT created_at FROM " . esc_sql( $this->wpdb->prefix . 'formax_submissions' ) . " ORDER BY created_at DESC LIMIT 1" );
            $stats['last_submission'] = $lastSubmission;
        }
        
        return $stats;
    }
}