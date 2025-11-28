<?php
/**
 * Submission Model
 *
 * Represents a form submission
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
     * Form ID
     *
     * @var int
     */
    protected int $formId;
    
    /**
     * Submission data (JSON)
     *
     * @var array
     */
    protected array $data = [];
    
    /**
     * User ID (if logged in)
     *
     * @var int|null
     */
    protected ?int $userId = null;
    
    /**
     * IP Address
     *
     * @var string|null
     */
    protected ?string $ipAddress = null;
    
    /**
     * User Agent
     *
     * @var string|null
     */
    protected ?string $userAgent = null;
    
    /**
     * Status (read/unread)
     *
     * @var string
     */
    protected string $status = 'unread';
    
    /**
     * Updated At timestamp
     *
     * @var \DateTime|null
     */
    protected ?\DateTime $updatedAt = null;
    
    /**
     * Fillable attributes
     *
     * @var array
     */
    protected array $fillable = [
        'id',
        'form_id',
        'data',
        'user_id',
        'ip_address',
        'user_agent',
        'status',
        'created_at',
        'updated_at',
    ];
    
    /**
     * Get form ID
     *
     * @return int
     */
    public function getFormId(): int {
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
            $this->data = $data;
        }
        return $this;
    }
    
    /**
     * Get user ID
     *
     * @return int|null
     */
    public function getUserId(): ?int {
        return $this->userId;
    }
    
    /**
     * Set user ID
     *
     * @param int|null $userId
     * @return self
     */
    public function setUserId(?int $userId): self {
        $this->userId = $userId;
        return $this;
    }
    
    /**
     * Get IP address
     *
     * @return string|null
     */
    public function getIpAddress(): ?string {
        return $this->ipAddress;
    }
    
    /**
     * Set IP address
     *
     * @param string|null $ipAddress
     * @return self
     */
    public function setIpAddress(?string $ipAddress): self {
        $this->ipAddress = $ipAddress;
        return $this;
    }
    
    /**
     * Get user agent
     *
     * @return string|null
     */
    public function getUserAgent(): ?string {
        return $this->userAgent;
    }
    
    /**
     * Set user agent
     *
     * @param string|null $userAgent
     * @return self
     */
    public function setUserAgent(?string $userAgent): self {
        $this->userAgent = $userAgent ? substr($userAgent, 0, 255) : null;
        return $this;
    }
    
    /**
     * Get status
     *
     * @return string
     */
    public function getStatus(): string {
        return $this->status;
    }
    
    /**
     * Set status
     *
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self {
        $this->status = $status;
        return $this;
    }
    
    /**
     * Get updated at timestamp
     *
     * @return \DateTime|null
     */
    public function getUpdatedAt(): ?\DateTime {
        return $this->updatedAt;
    }
    
    /**
     * Set updated at timestamp
     *
     * @param \DateTime|string|null $updatedAt
     * @return self
     */
    public function setUpdatedAt($updatedAt): self {
        if (is_string($updatedAt)) {
            $this->updatedAt = new \DateTime($updatedAt);
        } else {
            $this->updatedAt = $updatedAt;
        }
        return $this;
    }
    
    /**
     * Validate submission
     *
     * @return void
     */
    protected function validate(): void {
        // Form ID is required
        if (empty($this->formId)) {
            $this->errors['form_id'] = 'Form ID is required';
        }
        
        // Data must be an array (empty is allowed for forms with no required fields)
        if (!is_array($this->data)) {
            $this->errors['data'] = 'Submission data must be an array';
        }
        
        // Status must be valid
        if (!in_array($this->status, ['read', 'unread', 'archived'], true)) {
            $this->errors['status'] = 'Invalid status';
        }
    }
    
    /**
     * Convert data array to JSON for API response
     *
     * @return array
     */
    public function toApiArray(): array {
        $array = $this->toArray();
        
        // Ensure data is decoded array, not JSON string
        if (isset($array['data']) && is_string($array['data'])) {
            $array['data'] = json_decode($array['data'], true) ?: [];
        }
        
        return $array;
    }
}
