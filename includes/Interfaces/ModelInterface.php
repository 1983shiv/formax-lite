<?php
/**
 * Model Interface
 *
 * Defines the contract that all models must implement
 * Following Interface Segregation Principle
 *
 * @package FormaX\Interfaces
 */

namespace FormaX\Interfaces;

/**
 * ModelInterface - Contract for all model classes
 */
interface ModelInterface {
    
    /**
     * Get the model's unique identifier
     *
     * @return int|null
     */
    public function getId(): ?int;
    
    /**
     * Set the model's unique identifier
     *
     * @param int $id
     * @return self
     */
    public function setId(int $id): self;
    
    /**
     * Get the model's creation timestamp
     *
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?\DateTime;
    
    /**
     * Set the model's creation timestamp
     *
     * @param \DateTime $createdAt
     * @return self
     */
    public function setCreatedAt(\DateTime $createdAt): self;
    
    /**
     * Get the model's last update timestamp
     *
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?\DateTime;
    
    /**
     * Set the model's last update timestamp
     *
     * @param \DateTime $updatedAt
     * @return self
     */
    public function setUpdatedAt(\DateTime $updatedAt): self;
    
    /**
     * Convert model to array representation
     *
     * @return array
     */
    public function toArray(): array;
    
    /**
     * Fill model attributes from array
     *
     * @param array $attributes
     * @return self
     */
    public function fill(array $attributes): self;
    
    /**
     * Validate model data
     *
     * @return bool
     */
    public function isValid(): bool;
    
    /**
     * Get validation errors
     *
     * @return array
     */
    public function getErrors(): array;
}