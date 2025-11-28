<?php
/**
 * Form Repository
 *
 * Handles all database operations for Form model
 * Following Repository pattern and Single Responsibility Principle
 *
 * @package FormaX\Repositories
 */

// phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter -- All queries use $wpdb->prepare() for safety

namespace FormaX\Repositories;

use FormaX\Abstracts\AbstractRepository;
use FormaX\Models\Form;
use FormaX\Interfaces\ModelInterface;

/**
 * FormRepository Class
 */
class FormRepository extends AbstractRepository {
    
    /**
     * Table name without prefix
     *
     * @var string
     */
    protected string $table = 'formax_forms';
    
    /**
     * Model class name
     *
     * @var string
     */
    protected string $modelClass = Form::class;
    
    /**
     * Find forms by status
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
     * Find active forms
     *
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findActive(array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        return $this->findByStatus('active', $orderBy, $limit, $offset);
    }
    
    /**
     * Find forms by user
     *
     * @param int $userId
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findByUser(int $userId, array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        return $this->findAll(['created_by' => $userId], $orderBy, $limit, $offset);
    }
    
    /**
     * Search forms by title
     *
     * @param string $search
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function searchByTitle(string $search, array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        $tableName = $this->getTableName();
        $sql = "SELECT * FROM {$tableName} WHERE title LIKE %s";
        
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
        
        $searchTerm = '%' . $this->wpdb->esc_like($search) . '%';
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL is prepared on the next line
        $sql = $this->wpdb->prepare($sql, $searchTerm);
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL was prepared above
        $rows = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        if (!$rows) {
            return [];
        }
        
        return array_map([$this, 'createModelFromArray'], $rows);
    }
    
    /**
     * Get forms with submission counts
     *
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function getWithSubmissionCounts(array $orderBy = ['created_at' => 'DESC'], ?int $limit = null, int $offset = 0): array {
        $formsTable = $this->getTableName();
        $submissionsTable = $this->wpdb->prefix . 'formax_submissions';
        
        $sql = "
            SELECT f.*, 
                   COALESCE(s.submission_count, 0) as submission_count
            FROM {$formsTable} f
            LEFT JOIN (
                SELECT form_id, COUNT(*) as submission_count 
                FROM {$submissionsTable} 
                WHERE status != 'spam'
                GROUP BY form_id
            ) s ON f.id = s.form_id
        ";
        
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
            $submissionCount = $row['submission_count'];
            unset($row['submission_count']);
            
            $form = $this->createModelFromArray($row);
            $results[] = [
                'form' => $form,
                'submission_count' => (int) $submissionCount
            ];
        }
        
        return $results;
    }
    
    /**
     * Count active forms
     *
     * @return int
     */
    public function countActive(): int {
        return $this->count(['status' => 'active']);
    }
    
    /**
     * Count forms by user
     *
     * @param int $userId
     * @return int
     */
    public function countByUser(int $userId): int {
        return $this->count(['created_by' => $userId]);
    }
    
    /**
     * Check if form title exists
     *
     * @param string $title
     * @param int|null $excludeId
     * @return bool
     */
    public function titleExists(string $title, ?int $excludeId = null): bool {
        $conditions = ['title' => $title];
        
        if ($excludeId) {
            $tableName = $this->getTableName();
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
            $sql = $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$tableName} WHERE title = %s AND id != %d",
                $title,
                $excludeId
            );
            
            return (int) $this->wpdb->get_var($sql) > 0;
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        }
        
        return $this->count($conditions) > 0;
    }
    
    /**
     * Duplicate a form
     *
     * @param int $formId
     * @param string|null $newTitle
     * @return Form|null
     */
    public function duplicate(int $formId, ?string $newTitle = null): ?Form {
        $originalForm = $this->find($formId);
        
        if (!$originalForm || !($originalForm instanceof Form)) {
            return null;
        }
        
        // Create new form with copied data
        $newForm = new Form();
        $newForm->setTitle($newTitle ?: $originalForm->getTitle() . ' (Copy)')
               ->setDescription($originalForm->getDescription())
               ->setFields($originalForm->getFields())
               ->setSettings($originalForm->getSettings())
               ->setStatus('draft') // New forms start as draft
               ->setCreatedBy($originalForm->getCreatedBy());
        
        if ($this->save($newForm)) {
            return $newForm;
        }
        
        return null;
    }
    
    /**
     * Get forms statistics
     *
     * @return array
     */
    public function getStatistics(): array {
        $tableName = $this->getTableName();
        
        $stats = [
            'total' => 0,
            'active' => 0,
            'inactive' => 0,
            'draft' => 0,
            'recent' => 0
        ];
        
        // Get counts by status
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $sql = "
            SELECT status, COUNT(*) as count 
            FROM {$tableName} 
            GROUP BY status
        ";
        
        $results = $this->wpdb->get_results($sql, 'ARRAY_A');
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        
        foreach ($results as $result) {
            $stats[$result['status']] = (int) $result['count'];
            $stats['total'] += (int) $result['count'];
        }
        
        // Get recent forms count (last 30 days)
        $thirtyDaysAgo = \gmdate('Y-m-d H:i:s', strtotime('-30 days'));
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $sql = $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$tableName} WHERE created_at >= %s",
            $thirtyDaysAgo
        );
        
        $stats['recent'] = (int) $this->wpdb->get_var($sql);
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        
        return $stats;
    }
    
    /**
     * Bulk update status
     *
     * @param array $formIds
     * @param string $status
     * @return bool
     */
    public function bulkUpdateStatus(array $formIds, string $status): bool {
        if (empty($formIds)) {
            return false;
        }
        
        $tableName = $this->getTableName();
        $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
        $sql = $this->wpdb->prepare(
            "UPDATE {$tableName} SET status = %s WHERE id IN ({$placeholders})",
            array_merge([$status], $formIds)
        );
        
        return $this->wpdb->query($sql) !== false;
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
    }
    
    /**
     * Delete forms older than specified days
     *
     * @param int $days
     * @param string $status
     * @return int Number of deleted forms
     */
    public function deleteOlderThan(int $days, string $status = 'draft'): int {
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
     * Create model instance from database array
     * Override to handle JSON decoding for fields and settings
     *
     * @param array $data
     * @return ModelInterface
     */
    protected function createModelFromArray(array $data): ModelInterface {
        // Decode JSON fields from database
        if (isset($data['fields']) && is_string($data['fields'])) {
            $data['fields'] = json_decode($data['fields'], true) ?: [];
        }
        
        if (isset($data['settings']) && is_string($data['settings'])) {
            $data['settings'] = json_decode($data['settings'], true) ?: [];
        }
        
        return parent::createModelFromArray($data);
    }
    
    /**
     * Prepare model data for database save
     * Override to handle JSON encoding for fields and settings
     *
     * @param ModelInterface $model
     * @return array
     */
    protected function prepareDataForSave(ModelInterface $model): array {
        $data = parent::prepareDataForSave($model);
        
        // Encode arrays to JSON for database storage
        if (isset($data['fields']) && is_array($data['fields'])) {
            $data['fields'] = json_encode($data['fields']);
        }
        
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data['settings'] = json_encode($data['settings']);
        }
        
        return $data;
    }
}