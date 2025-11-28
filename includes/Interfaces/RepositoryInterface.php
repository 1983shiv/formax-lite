<?php
/**
 * Repository Interface
 *
 * Defines the contract for data access layer
 * Following Dependency Inversion Principle
 *
 * @package FormaX\Interfaces
 */

namespace FormaX\Interfaces;

/**
 * RepositoryInterface - Contract for all repository classes
 */
interface RepositoryInterface {
    
    /**
     * Find a model by its unique identifier
     *
     * @param int $id
     * @return ModelInterface|null
     */
    public function find(int $id): ?ModelInterface;
    
    /**
     * Find all models with optional conditions
     *
     * @param array $conditions
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findAll(array $conditions = [], array $orderBy = [], ?int $limit = null, int $offset = 0): array;
    
    /**
     * Find one model by conditions
     *
     * @param array $conditions
     * @return ModelInterface|null
     */
    public function findOne(array $conditions): ?ModelInterface;
    
    /**
     * Count models with optional conditions
     *
     * @param array $conditions
     * @return int
     */
    public function count(array $conditions = []): int;
    
    /**
     * Save a model (insert or update)
     *
     * @param ModelInterface $model
     * @return bool
     */
    public function save(ModelInterface $model): bool;
    
    /**
     * Delete a model
     *
     * @param ModelInterface $model
     * @return bool
     */
    public function delete(ModelInterface $model): bool;
    
    /**
     * Delete by ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteById(int $id): bool;
    
    /**
     * Get table name
     *
     * @return string
     */
    public function getTableName(): string;
}