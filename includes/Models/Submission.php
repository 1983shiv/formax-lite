<?php
/**
 * Submission Model
 *
 * Represents a form submission entity with validation and business logic
 * Following Single Responsibility Principle
 *
 * @package FormaX\Models
 */

namespace FormaX\Models;

use FormaX\Abstracts\AbstractModel;

/**
 * Submission Model Class
 */
class Submission extends AbstractModel {
    
    /**
     * Form ID this submission belongs to
     *
     * @var int|null
     */
    private ?int $formId = null;
    
    /**
     * Submission data (JSON)
     *
     * @var array
     */
    private array $data = [];
    
    /**
     * Submission metadata (JSON)
     *
     * @var array
     */
    private array $meta = [];
    
    /**
     * Submission status
     *
     * @var string
     */
    private string $status = 'unread';
    
    /**
     * Fillable attributes for mass assignment
     *
     * @var array
     */
    protected array $fillable = [
        'id',
        'form_id',
        'data',
        'meta',
        'status',
        'created_at',
        'updated_at'
    ];
    
    /**
     * Valid status values
     *
     * @var array
     */
    private const VALID_STATUSES = ['unread', 'read', 'spam', 'archived'];
    
    /**
     * Get form ID
     *
     * @return int|null
     */
    public function getFormId(): ?int {
        return $this->formId;
    }
    
    /**
     * Set form ID
     *
     * @param int $formId
     * @return self
     */
    public function setFormId(int $formId): self {
        $this->formId = $formId;
        return $this;
    }
    
    /**
     * Get submission data
     *
     * @return array
     */
    public function getData(): array {
        return $this->data;
    }
    
    /**
     * Set submission data
     *
     * @param array|string $data
     * @return self
     */
    public function setData($data): self {
        if (is_string($data)) {
            $this->data = json_decode($data, true) ?: [];
        } else {
            $this->data = $data ?: [];
        }
        return $this;
    }
    
    /**
     * Get a specific data value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getDataValue(string $key, $default = null) {
        return $this->data[$key] ?? $default;
    }
    
    /**
     * Set a specific data value
     *
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function setDataValue(string $key, $value): self {
        $this->data[$key] = $value;
        return $this;
    }
    
    /**
     * Get submission metadata
     *
     * @return array
     */
    public function getMeta(): array {
        return $this->meta;
    }
    
    /**
     * Set submission metadata
     *
     * @param array|string $meta
     * @return self
     */
    public function setMeta($meta): self {
        if (is_string($meta)) {
            $this->meta = json_decode($meta, true) ?: [];
        } else {
            $this->meta = $meta ?: [];
        }
        return $this;
    }
    
    /**
     * Get a specific meta value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getMetaValue(string $key, $default = null) {
        return $this->meta[$key] ?? $default;
    }
    
    /**
     * Set a specific meta value
     *
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function setMetaValue(string $key, $value): self {
        $this->meta[$key] = $value;
        return $this;
    }
    
    /**
     * Get submission status
     *
     * @return string
     */
    public function getStatus(): string {
        return $this->status;
    }
    
    /**
     * Set submission status
     *
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self {
        $this->status = $status;
        return $this;
    }
    
    /**
     * Check if submission is unread
     *
     * @return bool
     */
    public function isUnread(): bool {
        return $this->status === 'unread';
    }
    
    /**
     * Check if submission is read
     *
     * @return bool
     */
    public function isRead(): bool {
        return $this->status === 'read';
    }
    
    /**
     * Check if submission is spam
     *
     * @return bool
     */
    public function isSpam(): bool {
        return $this->status === 'spam';
    }
    
    /**
     * Mark as read
     *
     * @return self
     */
    public function markAsRead(): self {
        $this->status = 'read';
        return $this;
    }
    
    /**
     * Mark as spam
     *
     * @return self
     */
    public function markAsSpam(): self {
        $this->status = 'spam';
        return $this;
    }
    
    /**
     * Archive submission
     *
     * @return self
     */
    public function archive(): self {
        $this->status = 'archived';
        return $this;
    }
    
    /**
     * Get user IP address from meta
     *
     * @return string|null
     */
    public function getIpAddress(): ?string {
        return $this->getMetaValue('ip_address');
    }
    
    /**
     * Set user IP address in meta
     *
     * @param string $ipAddress
     * @return self
     */
    public function setIpAddress(string $ipAddress): self {
        $this->setMetaValue('ip_address', $ipAddress);
        return $this;
    }
    
    /**
     * Get user agent from meta
     *
     * @return string|null
     */
    public function getUserAgent(): ?string {
        return $this->getMetaValue('user_agent');
    }
    
    /**
     * Set user agent in meta
     *
     * @param string $userAgent
     * @return self
     */
    public function setUserAgent(string $userAgent): self {
        $this->setMetaValue('user_agent', $userAgent);
        return $this;
    }
    
    /**
     * Get referrer URL from meta
     *
     * @return string|null
     */
    public function getReferrer(): ?string {
        return $this->getMetaValue('referrer');
    }
    
    /**
     * Set referrer URL in meta
     *
     * @param string $referrer
     * @return self
     */
    public function setReferrer(string $referrer): self {
        $this->setMetaValue('referrer', $referrer);
        return $this;
    }
    
    /**
     * Convert model to array with proper JSON encoding
     *
     * @return array
     */
    public function toArray(): array {
        $array = parent::toArray();
        
        // Ensure data and meta are JSON encoded for database storage
        if (isset($array['data']) && is_array($array['data'])) {
            $array['data'] = json_encode($array['data']);
        }
        
        if (isset($array['meta']) && is_array($array['meta'])) {
            $array['meta'] = json_encode($array['meta']);
        }
        
        return $array;
    }
    
    /**
     * Get array representation for API responses (with decoded JSON)
     *
     * @return array
     */
    public function toApiArray(): array {
        $array = [];
        
        $array['id'] = $this->getId();
        $array['form_id'] = $this->getFormId();
        $array['data'] = $this->getData(); // Already decoded array
        $array['meta'] = $this->getMeta(); // Already decoded array
        $array['status'] = $this->getStatus();
        $array['created_at'] = $this->getCreatedAt() ? $this->getCreatedAt()->format('Y-m-d H:i:s') : null;
        $array['updated_at'] = $this->getUpdatedAt() ? $this->getUpdatedAt()->format('Y-m-d H:i:s') : null;
        
        return $array;
    }
    
    /**
     * Validate submission data
     *
     * @return void
     */
    protected function validate(): void {
        // Validate form ID
        if (empty($this->formId)) {
            $this->addError('form_id', 'Form ID is required.');
        } elseif ($this->formId <= 0) {
            $this->addError('form_id', 'Form ID must be a positive integer.');
        }
        
        // Validate status
        if (!in_array($this->status, self::VALID_STATUSES, true)) {
            $this->addError('status', 'Invalid status. Must be one of: ' . implode(', ', self::VALID_STATUSES));
        }
        
        // Validate data array
        if (!is_array($this->data)) {
            $this->addError('data', 'Submission data must be an array.');
        }
        // Note: Empty data is allowed - forms with no required fields can have empty submissions
        
        // Validate meta array
        if (!is_array($this->meta)) {
            $this->addError('meta', 'Submission meta must be an array.');
        }
        
        // Validate IP address format if provided
        $ipAddress = $this->getIpAddress();
        if ($ipAddress && !filter_var($ipAddress, FILTER_VALIDATE_IP)) {
            $this->addError('meta.ip_address', 'Invalid IP address format.');
        }
    }
    
    /**
     * Get formatted submission data for display
     *
     * @return array
     */
    public function getFormattedData(): array {
        $formatted = [];
        
        foreach ($this->data as $key => $value) {
            // Handle different value types
            if (is_array($value)) {
                $formatted[$key] = implode(', ', $value);
            } elseif (is_bool($value)) {
                $formatted[$key] = $value ? 'Yes' : 'No';
            } else {
                $formatted[$key] = (string) $value;
            }
        }
        
        return $formatted;
    }
    
    /**
     * Check if submission has a specific field value
     *
     * @param string $fieldId
     * @return bool
     */
    public function hasField(string $fieldId): bool {
        return array_key_exists($fieldId, $this->data);
    }
    
    /**
     * Get submission size in bytes (for storage analysis)
     *
     * @return int
     */
    public function getSize(): int {
        return strlen(json_encode($this->data)) + strlen(json_encode($this->meta));
    }
}