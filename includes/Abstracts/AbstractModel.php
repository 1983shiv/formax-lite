<?php
/**
 * Abstract Model Base Class
 *
 * Implements common functionality for all models
 * Following DRY principle and Template Method pattern
 *
 * @package FormaX\Abstracts
 */

namespace FormaX\Abstracts;

use FormaX\Interfaces\ModelInterface;

/**
 * AbstractModel - Base class for all model implementations
 */
abstract class AbstractModel implements ModelInterface {
    
    /**
     * Model ID
     *
     * @var int|null
     */
    protected ?int $id = null;
    
    /**
     * Creation timestamp
     *
     * @var \DateTime|null
     */
    protected ?\DateTime $createdAt = null;
    
    /**
     * Last update timestamp
     *
     * @var \DateTime|null
     */
    protected ?\DateTime $updatedAt = null;
    
    /**
     * Validation errors
     *
     * @var array
     */
    protected array $errors = [];
    
    /**
     * Fillable attributes (for mass assignment protection)
     *
     * @var array
     */
    protected array $fillable = [];
    
    /**
     * Hidden attributes (excluded from array conversion)
     *
     * @var array
     */
    protected array $hidden = ['errors'];
    
    /**
     * Constructor
     *
     * @param array $attributes
     */
    public function __construct(array $attributes = []) {
        if (!empty($attributes)) {
            $this->fill($attributes);
        }
    }
    
    /**
     * Get the model's unique identifier
     *
     * @return int|null
     */
    public function getId(): ?int {
        return $this->id;
    }
    
    /**
     * Set the model's unique identifier
     *
     * @param int $id
     * @return self
     */
    public function setId(int $id): self {
        $this->id = $id;
        return $this;
    }
    
    /**
     * Get the model's creation timestamp
     *
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?\DateTime {
        return $this->createdAt;
    }
    
    /**
     * Set the model's creation timestamp
     *
     * @param \DateTime|string|null $createdAt
     * @return self
     */
    public function setCreatedAt($createdAt): self {
        if ($createdAt instanceof \DateTime) {
            $this->createdAt = $createdAt;
        } elseif (is_string($createdAt) && !empty($createdAt)) {
            try {
                // Parse date with WordPress timezone
                $this->createdAt = new \DateTime($createdAt, \wp_timezone());
            } catch (\Exception $e) {
                // Invalid date string, keep as null
                $this->createdAt = null;
            }
        } elseif ($createdAt === null) {
            // Allow null for new records
            $this->createdAt = null;
        }
        return $this;
    }
    
    /**
     * Get the model's last update timestamp
     *
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?\DateTime {
        return $this->updatedAt;
    }
    
    /**
     * Set the model's last update timestamp
     *
     * @param \DateTime|string|null $updatedAt
     * @return self
     */
    public function setUpdatedAt($updatedAt): self {
        if ($updatedAt instanceof \DateTime) {
            $this->updatedAt = $updatedAt;
        } elseif (is_string($updatedAt) && !empty($updatedAt)) {
            try {
                // Parse date with WordPress timezone
                $this->updatedAt = new \DateTime($updatedAt, \wp_timezone());
            } catch (\Exception $e) {
                // Invalid date string, keep as null
                $this->updatedAt = null;
            }
        } elseif ($updatedAt === null) {
            // Allow null for new records
            $this->updatedAt = null;
        }
        return $this;
    }
    
    /**
     * Convert model to array representation
     *
     * @return array
     */
    public function toArray(): array {
        $attributes = [];
        
        // Get all public properties and getters
        $reflection = new \ReflectionClass($this);
        $properties = $reflection->getProperties(\ReflectionProperty::IS_PROTECTED | \ReflectionProperty::IS_PRIVATE);
        
        foreach ($properties as $property) {
            $propertyName = $property->getName();
            
            // Skip hidden attributes
            if (in_array($propertyName, $this->hidden, true)) {
                continue;
            }
            
            // Try to get value via getter method
            $getterMethod = 'get' . ucfirst($propertyName);
            if (method_exists($this, $getterMethod)) {
                $value = $this->$getterMethod();
                
                // Convert DateTime objects to ISO 8601 format with timezone
                if ($value instanceof \DateTime) {
                    // Set to WordPress timezone
                    try {
                        $value->setTimezone(\wp_timezone());
                    } catch (\Exception $e) {
                        // Keep original timezone if wp_timezone fails
                    }
                    
                    $value = $value->format('c'); // ISO 8601 format (e.g., 2025-10-15T20:04:00+05:30)
                }
                
                $attributes[$this->camelToSnake($propertyName)] = $value;
            }
        }
        
        return $attributes;
    }
    
    /**
     * Fill model attributes from array
     *
     * @param array $attributes
     * @return self
     */
    public function fill(array $attributes): self {
        foreach ($attributes as $key => $value) {
            $propertyName = $this->snakeToCamel($key);
            
            // Check if attribute is fillable (if fillable array is defined)
            if (!empty($this->fillable) && !in_array($key, $this->fillable, true)) {
                continue;
            }
            
            // Try to set value via setter method
            $setterMethod = 'set' . ucfirst($propertyName);
            if (method_exists($this, $setterMethod)) {
                // Handle DateTime conversion
                if (($propertyName === 'createdAt' || $propertyName === 'updatedAt') && is_string($value)) {
                    $value = new \DateTime($value);
                }
                
                $this->$setterMethod($value);
            }
        }
        
        return $this;
    }
    
    /**
     * Validate model data
     *
     * @return bool
     */
    public function isValid(): bool {
        $this->errors = [];
        $this->validate();
        return empty($this->errors);
    }
    
    /**
     * Get validation errors
     *
     * @return array
     */
    public function getErrors(): array {
        return $this->errors;
    }
    
    /**
     * Add validation error
     *
     * @param string $field
     * @param string $message
     * @return void
     */
    protected function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    /**
     * Abstract method for model-specific validation
     * Each model should implement its own validation rules
     *
     * @return void
     */
    abstract protected function validate(): void;
    
    /**
     * Convert camelCase to snake_case
     *
     * @param string $input
     * @return string
     */
    private function camelToSnake(string $input): string {
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $input));
    }
    
    /**
     * Convert snake_case to camelCase
     *
     * @param string $input
     * @return string
     */
    private function snakeToCamel(string $input): string {
        return lcfirst(str_replace('_', '', ucwords($input, '_')));
    }
}