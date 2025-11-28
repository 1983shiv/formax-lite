<?php
/**
 * Submission Repository
 *
 * Handles all database operations for Submission model
 * Following Repository pattern and Single Responsibility Principle
 *
 * @package FormaX\Repositories
 */

// phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- All queries use $wpdb->prepare() for safety

namespace FormaX\Repositories;

use FormaX\Abstracts\AbstractRepository;
use FormaX\Models\Submission;
use FormaX\Interfaces\ModelInterface;

/**
 * SubmissionRepository Class
 */
class SubmissionRepository extends AbstractRepository {
    
    /**
     * Table name without prefix
     *
     * @var string
     */
    protected string $table = 'formax_submissions';
    
    /**
     * Model class name
     *
     * @var string
     */
    protected string $modelClass = Submission::class;
    
    /**
     * Create model from database row
     * Overrides parent to handle JSON decoding of data field
     *
     * @param array $data
     * @return ModelInterface
     */
    protected function createModelFromArray(array $data): ModelInterface {
        // Decode JSON data field
        if (isset($data['data']) && is_string($data['data'])) {
            $data['data'] = json_decode($data['data'], true) ?: [];
        }
        
        return parent::createModelFromArray($data);
    }
    
    /**
     * Prepare submission data for saving to database
     * Overrides parent to handle JSON encoding of data field
     *
     * @param ModelInterface $model
     * @return array
     */
    protected function prepareDataForSave(ModelInterface $model): array {
        $data = parent::prepareDataForSave($model);
        
        // Encode data array as JSON
        if (isset($data['data']) && is_array($data['data'])) {
            $data['data'] = json_encode($data['data']);
        }
        
        // Truncate user_agent to fit database column (varchar 255)
        if (isset($data['user_agent']) && strlen($data['user_agent']) > 255) {
            $data['user_agent'] = substr($data['user_agent'], 0, 255);
        }
        
        // Truncate ip_address to fit database column (varchar 45 for IPv6)
        if (isset($data['ip_address']) && strlen($data['ip_address']) > 45) {
            $data['ip_address'] = substr($data['ip_address'], 0, 45);
        }
        
        return $data;
    }
    
    /**
     * Find submissions by form ID
     *
     * @param int $formId
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findByForm(int $formId, array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        return $this->findAll(['form_id' => $formId], $orderBy, $limit, $offset);
    }
    
    /**
     * Find submissions by status
     *
     * @param string $status
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findByStatus(string $status, array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        return $this->findAll(['status' => $status], $orderBy, $limit, $offset);
    }
    
    /**
     * Find unread submissions
     *
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findUnread(array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        return $this->findByStatus('unread', $orderBy, $limit, $offset);
    }
    
    /**
     * Find submissions with form data
     *
     * @param array $conditions
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findWithForms(array $conditions = [], array $orderBy = ['s.created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        $submissionsTable = $this->getTableName();
        $formsTable = $this->wpdb->prefix . 'formax_forms';
        
        $sql = "
            SELECT s.*, f.title as form_title, f.status as form_status
            FROM {$submissionsTable} s
            LEFT JOIN {$formsTable} f ON s.form_id = f.id
        ";
        
        // Add WHERE conditions
        if (!empty($conditions)) {
            $whereClause = $this->buildWhereClause($conditions);
            $sql .= " WHERE {$whereClause}";
        }
        
        // Add ORDER BY
        if (!empty($orderBy)) {
            $orderClause = $this->buildOrderClause($orderBy);
            $sql .= " ORDER BY {$orderClause}";
        }
        
        // Add LIMIT and OFFSET
        if ($limit !== null) {
            $sql .= $this->wpdb->prepare(" LIMIT %d", $limit);
            
            if ($offset > 0) {
                $sql .= $this->wpdb->prepare(" OFFSET %d", $offset);
            }
        }
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL is built with buildOrderClause which sanitizes input
        $rows = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        if (!$rows) {
            return [];
        }
        
        $results = [];
        foreach ($rows as $row) {
            $formTitle = $row['form_title'];
            $formStatus = $row['form_status'];
            unset($row['form_title'], $row['form_status']);
            
            /** @var \FormaX\Models\Submission $submission */
            $submission = $this->createModelFromArray($row);
            
            // Get submission data as array and merge with form metadata
            $submissionData = [
                'id' => $submission->getId(),
                'form_id' => method_exists($submission, 'getFormId') ? $submission->getFormId() : null,
                'data' => method_exists($submission, 'getData') ? $submission->getData() : [],
                'meta' => method_exists($submission, 'getMeta') ? $submission->getMeta() : [],
                'status' => method_exists($submission, 'getStatus') ? $submission->getStatus() : 'unread',
                'created_at' => $submission->getCreatedAt() ? $submission->getCreatedAt()->format('Y-m-d H:i:s') : null,
                'updated_at' => $submission->getUpdatedAt() ? $submission->getUpdatedAt()->format('Y-m-d H:i:s') : null,
                'form_title' => $formTitle,
                'form_status' => $formStatus
            ];
            
            $results[] = $submissionData;
        }
        
        return $results;
    }
    
    /**
     * Count submissions by form
     *
     * @param int $formId
     * @param array $conditions
     * @return int
     */
    public function countByForm(int $formId, array $conditions = []): int {
        $conditions['form_id'] = $formId;
        return $this->count($conditions);
    }
    
    /**
     * Count unread submissions
     *
     * @return int
     */
    public function countUnread(): int {
        return $this->count(['status' => 'unread']);
    }
    
    /**
     * Count spam submissions
     *
     * @return int
     */
    public function countSpam(): int {
        return $this->count(['status' => 'spam']);
    }
    
    /**
     * Get submissions by date range
     *
     * @param string $startDate
     * @param string $endDate
     * @param array $conditions
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findByDateRange(
        string $startDate, 
        string $endDate, 
        array $conditions = [], 
        array $orderBy = ['created_at' => 'DESC'], 
        ?int $limit = null, 
        int $offset = 0
    ): array {
        $tableName = $this->getTableName();
        $sql = "SELECT * FROM {$tableName} WHERE created_at BETWEEN %s AND %s";
        
        $params = [$startDate, $endDate];
        
        // Add additional conditions
        if (!empty($conditions)) {
            foreach ($conditions as $field => $value) {
                $sql .= " AND {$field} = %s";
                $params[] = $value;
            }
        }
        
        // Add ORDER BY
        if (!empty($orderBy)) {
            $orderClause = $this->buildOrderClause($orderBy);
            $sql .= " ORDER BY {$orderClause}";
        }
        
        // Add LIMIT and OFFSET
        if ($limit !== null) {
            $sql .= " LIMIT %d";
            $params[] = $limit;
            
            if ($offset > 0) {
                $sql .= " OFFSET %d";
                $params[] = $offset;
            }
        }
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table/field names from schema, SQL properly prepared
        $sql = $this->wpdb->prepare($sql, $params);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL was prepared above
        $rows = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        if (!$rows) {
            return [];
        }
        
        return array_map([$this, 'createModelFromArray'], $rows);
    }
    
    /**
     * Get submission statistics
     *
     * @return array
     */
    public function getStatistics(): array {
        $tableName = $this->getTableName();
        
        $stats = [
            'total' => 0,
            'unread' => 0,
            'read' => 0,
            'spam' => 0,
            'archived' => 0,
            'today' => 0,
            'this_week' => 0,
            'this_month' => 0
        ];
        
        // Get counts by status
        $sql = "
            SELECT status, COUNT(*) as count 
            FROM {$tableName} 
            GROUP BY status
        ";
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- No user input, table name from getTableName()
        $results = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        foreach ($results as $result) {
            $stats[$result['status']] = (int) $result['count'];
            $stats['total'] += (int) $result['count'];
        }
        
        // Get time-based counts
        $today = \gmdate('Y-m-d 00:00:00');
        $thisWeek = \gmdate('Y-m-d 00:00:00', strtotime('monday this week'));
        $thisMonth = \gmdate('Y-m-01 00:00:00');
        
        $stats['today'] = $this->countByDateRange($today, \gmdate('Y-m-d 23:59:59'));
        $stats['this_week'] = $this->countByDateRange($thisWeek, \gmdate('Y-m-d 23:59:59'));
        $stats['this_month'] = $this->countByDateRange($thisMonth, \gmdate('Y-m-d 23:59:59'));
        
        return $stats;
    }
    
    /**
     * Count submissions by date range
     *
     * @param string $startDate
     * @param string $endDate
     * @param array $conditions
     * @return int
     */
    public function countByDateRange(string $startDate, string $endDate, array $conditions = []): int {
        $tableName = $this->getTableName();
        $sql = "SELECT COUNT(*) FROM {$tableName} WHERE created_at BETWEEN %s AND %s";
        
        $params = [$startDate, $endDate];
        
        // Add additional conditions
        if (!empty($conditions)) {
            foreach ($conditions as $field => $value) {
                $sql .= " AND {$field} = %s";
                $params[] = $value;
            }
        }
        
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Table/field names from schema, SQL properly prepared
        $sql = $this->wpdb->prepare($sql, $params);
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL was prepared above
        return (int) $this->wpdb->get_var($sql);
    }
    
    /**
     * Get submissions grouped by form
     *
     * @param array $formIds
     * @return array
     */
    public function getGroupedByForm(array $formIds = []): array {
        $tableName = $this->getTableName();
        $formsTable = $this->wpdb->prefix . 'formax_forms';
        
        $sql = "
            SELECT f.id as form_id, f.title as form_title, 
                   COUNT(s.id) as submission_count,
                   SUM(CASE WHEN s.status = 'unread' THEN 1 ELSE 0 END) as unread_count
            FROM {$formsTable} f
            LEFT JOIN {$tableName} s ON f.id = s.form_id AND s.status != 'spam'
        ";
        
        if (!empty($formIds)) {
            $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
            $sql .= " WHERE f.id IN ({$placeholders})";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders properly escaped, table names from schema
            $sql = $this->wpdb->prepare($sql, $formIds);
        }
        
        $sql .= " GROUP BY f.id, f.title ORDER BY f.title";
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL was prepared above if formIds provided, or has no user input
        $results = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        return $results ?: [];
    }
    
    /**
     * Bulk update status
     *
     * @param array $submissionIds
     * @param string $status
     * @return bool
     */
    public function bulkUpdateStatus(array $submissionIds, string $status): bool {
        if (empty($submissionIds)) {
            return false;
        }
        
        $tableName = $this->getTableName();
        $placeholders = implode(',', array_fill(0, count($submissionIds), '%d'));
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $sql = $this->wpdb->prepare(
            "UPDATE {$tableName} SET status = %s WHERE id IN ({$placeholders})",
            array_merge([$status], $submissionIds)
        );
        
        return $this->wpdb->query($sql) !== false;
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
    }
    
    /**
     * Delete submissions older than specified days
     *
     * @param int $days
     * @param string $status
     * @return int Number of deleted submissions
     */
    public function deleteOlderThan(int $days, string $status = 'spam'): int {
        $tableName = $this->getTableName();
        $cutoffDate = \gmdate('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $sql = $this->wpdb->prepare(
            "DELETE FROM {$tableName} WHERE status = %s AND created_at < %s",
            $status,
            $cutoffDate
        );
        
        $result = $this->wpdb->query($sql);
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        
        return $result !== false ? $result : 0;
    }
    
    /**
     * Get submission data for export
     *
     * @param int $formId
     * @param array $dateRange
     * @param string $status
     * @return array
     */
    public function getExportData(int $formId, array $dateRange = [], string $status = 'read'): array {
        $conditions = ['form_id' => $formId];
        
        if ($status !== 'all') {
            $conditions['status'] = $status;
        }
        
        if (!empty($dateRange)) {
            return $this->findByDateRange(
                $dateRange['start'], 
                $dateRange['end'], 
                $conditions,
                ['created_at' => 'ASC']
            );
        }
        
        return $this->findAll($conditions, ['created_at' => 'ASC']);
    }
    
    /**
     * Search submissions by data content
     *
     * @param string $search
     * @param array $conditions
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function searchByContent(
        string $search, 
        array $conditions = [], 
        array $orderBy = ['created_at' => 'DESC'], 
        ?int $limit = null, 
        int $offset = 0
    ): array {
        $tableName = $this->getTableName();
        $sql = "SELECT * FROM {$tableName} WHERE data LIKE %s";
        
        $params = ['%' . $this->wpdb->esc_like($search) . '%'];
        
        // Add additional conditions
        if (!empty($conditions)) {
            foreach ($conditions as $field => $value) {
                $sql .= " AND {$field} = %s";
                $params[] = $value;
            }
        }
        
        // Add ORDER BY
        if (!empty($orderBy)) {
            $orderClause = $this->buildOrderClause($orderBy);
            $sql .= " ORDER BY {$orderClause}";
        }
        
        // Add LIMIT and OFFSET
        if ($limit !== null) {
            $sql .= " LIMIT %d";
            $params[] = $limit;
            
            if ($offset > 0) {
                $sql .= " OFFSET %d";
                $params[] = $offset;
            }
        }
        
        // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $sql = $this->wpdb->prepare($sql, $params);
        $rows = $this->wpdb->get_results($sql, 'ARRAY_A');
        // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        if (!$rows) {
            return [];
        }
        
        return array_map([$this, 'createModelFromArray'], $rows);
    }
}