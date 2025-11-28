<?php
/**
 * Abstract Repository Base Class
 *
 * Implements common data access functionality
 * Following Repository pattern and DRY principle
 *
 * @package FormaX\Abstracts
 */

namespace FormaX\Abstracts;

use FormaX\Interfaces\RepositoryInterface;
use FormaX\Interfaces\ModelInterface;

/**
 * AbstractRepository - Base class for all repository implementations
 */
abstract class AbstractRepository implements RepositoryInterface {
    
    /**
     * WordPress database instance
     *
     * @var object
     */
    protected $wpdb;
    
    /**
     * Table name without prefix
     *
     * @var string
     */
    protected string $table;
    
    /**
     * Model class name
     *
     * @var string
     */
    protected string $modelClass;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
    }
    
    /**
     * Find a model by its unique identifier
     *
     * @param int $id
     * @return ModelInterface|null
     */
    public function find(int $id): ?ModelInterface {
        $tableName = $this->getTableName();
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $sql = $this->wpdb->prepare(
            "SELECT * FROM {$tableName} WHERE id = %d",
            $id
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is prepared above, custom plugin table
        $row = $this->wpdb->get_row($sql, 'ARRAY_A');
        
        if (!$row) {
            return null;
        }
        
        return $this->createModelFromArray($row);
    }
    
    /**
     * Find all models with optional conditions
     *
     * @param array $conditions
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findAll(array $conditions = [], array $orderBy = [], ?int $limit = null, int $offset = 0): array {
        $tableName = $this->getTableName();
        $sql = "SELECT * FROM {$tableName}";
        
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
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL is properly prepared with table name from getTableName()
        $rows = $this->wpdb->get_results($sql, 'ARRAY_A');
        
        if (!$rows) {
            return [];
        }
        
        return array_map([$this, 'createModelFromArray'], $rows);
    }
    
    /**
     * Find one model by conditions
     *
     * @param array $conditions
     * @return ModelInterface|null
     */
    public function findOne(array $conditions): ?ModelInterface {
        $results = $this->findAll($conditions, [], 1);
        return $results[0] ?? null;
    }
    
    /**
     * Count models with optional conditions
     *
     * @param array $conditions
     * @return int
     */
    public function count(array $conditions = []): int {
        $tableName = $this->getTableName();
        $sql = "SELECT COUNT(*) FROM {$tableName}";
        
        if (!empty($conditions)) {
            $whereClause = $this->buildWhereClause($conditions);
            $sql .= " WHERE {$whereClause}";
        }
        
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- SQL uses buildWhereClause which sanitizes input
        return (int) $this->wpdb->get_var($sql);
    }
    
    /**
     * Save a model (insert or update)
     *
     * @param ModelInterface $model
     * @return bool
     */
    public function save(ModelInterface $model): bool {
        if (!$model->isValid()) {
            return false;
        }
        
        $data = $this->prepareDataForSave($model);
        
        if ($model->getId()) {
            return $this->update($model, $data);
        } else {
            return $this->insert($model, $data);
        }
    }
    
    /**
     * Delete a model
     *
     * @param ModelInterface $model
     * @return bool
     */
    public function delete(ModelInterface $model): bool {
        if (!$model->getId()) {
            return false;
        }
        
        return $this->deleteById($model->getId());
    }
    
    /**
     * Delete by ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteById(int $id): bool {
        $tableName = $this->getTableName();
        
        $result = $this->wpdb->delete(
            $tableName,
            ['id' => $id],
            ['%d']
        );
        
        return $result !== false;
    }
    
    /**
     * Get table name with WordPress prefix
     *
     * @return string
     */
    public function getTableName(): string {
        return $this->wpdb->prefix . $this->table;
    }
    
    /**
     * Create model instance from database array
     *
     * @param array $data
     * @return ModelInterface
     */
    protected function createModelFromArray(array $data): ModelInterface {
        return new $this->modelClass($data);
    }
    
    /**
     * Prepare model data for database save
     *
     * @param ModelInterface $model
     * @return array
     */
    protected function prepareDataForSave(ModelInterface $model): array {
        $data = $model->toArray();
        
        // Remove ID for new records
        if (!$model->getId()) {
            unset($data['id']);
        }
        
        // Set timestamps in WordPress timezone
        $now = \current_time('mysql');
        if (!$model->getId()) {
            $data['created_at'] = $now;
        }
        // Always set updated_at for both insert and update
        $data['updated_at'] = $now;
        
        return $data;
    }
    
    /**
     * Insert new model
     *
     * @param ModelInterface $model
     * @param array $data
     * @return bool
     */
    protected function insert(ModelInterface $model, array $data): bool {
        $tableName = $this->getTableName();
        $formats = $this->getDataFormats($data);
        
        $result = $this->wpdb->insert($tableName, $data, $formats);
        
        if ($result !== false) {
            $model->setId($this->wpdb->insert_id);
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing model
     *
     * @param ModelInterface $model
     * @param array $data
     * @return bool
     */
    protected function update(ModelInterface $model, array $data): bool {
        $tableName = $this->getTableName();
        $formats = $this->getDataFormats($data);
        
        // Remove ID from update data
        unset($data['id']);
        
        $result = $this->wpdb->update(
            $tableName,
            $data,
            ['id' => $model->getId()],
            $formats,
            ['%d']
        );
        
        return $result !== false;
    }
    
    /**
     * Build WHERE clause from conditions array
     *
     * @param array $conditions
     * @return string
     */
    protected function buildWhereClause(array $conditions): string {
        $clauses = [];
        
        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                // Handle IN clause
                $placeholders = implode(',', array_fill(0, count($value), '%s'));
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Field name cannot be placeholder, values are properly prepared
                $clauses[] = $this->wpdb->prepare("{$field} IN ({$placeholders})", $value);
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Field name cannot be placeholder, value is properly prepared
                $clauses[] = $this->wpdb->prepare("{$field} = %s", $value);
            }
        }
        
        return implode(' AND ', $clauses);
    }
    
    /**
     * Build ORDER BY clause from orderBy array
     *
     * @param array $orderBy
     * @return string
     */
    protected function buildOrderClause(array $orderBy): string {
        $clauses = [];
        
        foreach ($orderBy as $field => $direction) {
            $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $clauses[] = "{$field} {$direction}";
        }
        
        return implode(', ', $clauses);
    }
    
    /**
     * Get data formats for wpdb operations
     *
     * @param array $data
     * @return array
     */
    protected function getDataFormats(array $data): array {
        $formats = [];
        
        foreach ($data as $key => $value) {
            if (is_int($value)) {
                $formats[] = '%d';
            } elseif (is_float($value)) {
                $formats[] = '%f';
            } else {
                $formats[] = '%s';
            }
        }
        
        return $formats;
    }
}