<?php
/**
 * Draft Model
 *
 * Represents a form draft entity for Save and Continue feature
 *
 * @package FormaX\Models
 */

namespace FormaX\Models;

use FormaX\Abstracts\AbstractModel;

/**
 * Draft Model Class
 */
class Draft extends AbstractModel {
    
    /**
     * Form ID this draft belongs to
     *
     * @var int|null
     */
    private $formId = null;
    
    /**
     * Unique token for resuming draft
     *
     * @var string|null
     */
    private $token = null;
    
    /**
     * User email for sending resume link
     *
     * @var string|null
     */
    private $userEmail = null;
    
    /**
     * User ID if logged in
     *
     * @var int|null
     */
    private $userId = null;
    
    /**
     * Draft data (JSON)
     *
     * @var array
     */
    private $draftData = [];
    
    /**
     * IP address
     *
     * @var string|null
     */
    private $ipAddress = null;
    
    /**
     * Expiration datetime
     *
     * @var string|null
     */
    private $expiresAt = null;
    
    /**
     * Draft status
     *
     * @var string
     */
    private $status = 'active';
    
    /**
     * Fillable attributes for mass assignment
     *
     * @var array
     */
    protected array $fillable = [
        'id',
        'form_id',
        'token',
        'user_email',
        'user_id',
        'draft_data',
        'ip_address',
        'created_at',
        'updated_at',
        'expires_at',
        'status'
    ];
    
    /**
     * Valid status values
     *
     * @var array
     */
    private const VALID_STATUSES = ['active', 'completed', 'expired'];
    
    /**
     * Get form ID
     *
     * @return int|null
     */
    public function getFormId() {
        return $this->formId;
    }
    
    /**
     * Set form ID
     *
     * @param int $formId
     * @return self
     */
    public function setFormId($formId) {
        $this->formId = $formId;
        return $this;
    }
    
    /**
     * Get token
     *
     * @return string|null
     */
    public function getToken() {
        return $this->token;
    }
    
    /**
     * Set token
     *
     * @param string $token
     * @return self
     */
    public function setToken($token) {
        $this->token = $token;
        return $this;
    }
    
    /**
     * Get user email
     *
     * @return string|null
     */
    public function getUserEmail() {
        return $this->userEmail;
    }
    
    /**
     * Set user email
     *
     * @param string|null $userEmail
     * @return self
     */
    public function setUserEmail($userEmail) {
        $this->userEmail = $userEmail;
        return $this;
    }
    
    /**
     * Get user ID
     *
     * @return int|null
     */
    public function getUserId() {
        return $this->userId;
    }
    
    /**
     * Set user ID
     *
     * @param int|null $userId
     * @return self
     */
    public function setUserId($userId) {
        $this->userId = $userId;
        return $this;
    }
    
    /**
     * Get draft data
     *
     * @return array
     */
    public function getDraftData() {
        return $this->draftData;
    }
    
    /**
     * Set draft data
     *
     * @param array $draftData
     * @return self
     */
    public function setDraftData($draftData) {
        $this->draftData = $draftData;
        return $this;
    }
    
    /**
     * Get IP address
     *
     * @return string|null
     */
    public function getIpAddress() {
        return $this->ipAddress;
    }
    
    /**
     * Set IP address
     *
     * @param string|null $ipAddress
     * @return self
     */
    public function setIpAddress($ipAddress) {
        $this->ipAddress = $ipAddress;
        return $this;
    }
    
    /**
     * Get expiration datetime
     *
     * @return string|null
     */
    public function getExpiresAt() {
        return $this->expiresAt;
    }
    
    /**
     * Set expiration datetime
     *
     * @param string $expiresAt
     * @return self
     */
    public function setExpiresAt($expiresAt) {
        $this->expiresAt = $expiresAt;
        return $this;
    }
    
    /**
     * Get status
     *
     * @return string
     */
    public function getStatus() {
        return $this->status;
    }
    
    /**
     * Set status
     *
     * @param string $status
     * @return self
     * @throws \InvalidArgumentException
     */
    public function setStatus($status) {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    /* translators: 1: invalid status value, 2: comma-separated list of valid statuses */
                    esc_html__('Invalid status: %1$s. Must be one of: %2$s', 'formax-lite'),
                    esc_html($status),
                    esc_html(implode(', ', self::VALID_STATUSES))
                )
            );
        }
        $this->status = $status;
        return $this;
    }
    
    /**
     * Check if draft is expired
     *
     * @return bool
     */
    public function isExpired() {
        if (!$this->expiresAt) {
            return false;
        }
        return strtotime($this->expiresAt) < time();
    }
    
    /**
     * Generate unique token
     *
     * @return string
     */
    public static function generateToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Convert model to array
     *
     * @return array
     */
    public function toArray(): array {
        return [
            'id' => $this->getId(),
            'form_id' => $this->formId,
            'token' => $this->token,
            'user_email' => $this->userEmail,
            'user_id' => $this->userId,
            'draft_data' => $this->draftData,
            'ip_address' => $this->ipAddress,
            'created_at' => $this->getCreatedAt(),
            'updated_at' => $this->getUpdatedAt(),
            'expires_at' => $this->expiresAt,
            'status' => $this->status
        ];
    }
    
    /**
     * Populate model from array
     *
     * @param array $data
     * @return self
     */
    public function fromArray($data) {
        foreach ($data as $key => $value) {
            if (in_array($key, $this->fillable, true)) {
                switch ($key) {
                    case 'id':
                        $this->setId($value);
                        break;
                    case 'form_id':
                        $this->setFormId($value);
                        break;
                    case 'token':
                        $this->setToken($value);
                        break;
                    case 'user_email':
                        $this->setUserEmail($value);
                        break;
                    case 'user_id':
                        $this->setUserId($value);
                        break;
                    case 'draft_data':
                        $this->setDraftData(is_string($value) ? json_decode($value, true) : $value);
                        break;
                    case 'ip_address':
                        $this->setIpAddress($value);
                        break;
                    case 'created_at':
                        $this->setCreatedAt($value);
                        break;
                    case 'updated_at':
                        $this->setUpdatedAt($value);
                        break;
                    case 'expires_at':
                        $this->setExpiresAt($value);
                        break;
                    case 'status':
                        $this->setStatus($value);
                        break;
                }
            }
        }
        return $this;
    }
    
    /**
     * Validate draft data
     *
     * @return void
     */
    protected function validate(): void {
        // Validate form ID
        if (empty($this->formId)) {
            $this->addError('form_id', 'Form ID is required.');
        }
        
        // Validate token (should be 64 characters hex)
        if (!empty($this->token) && !preg_match('/^[a-f0-9]{64}$/', $this->token)) {
            $this->addError('token', 'Token must be a 64-character hexadecimal string.');
        }
        
        // Validate email if provided
        if (!empty($this->userEmail) && !filter_var($this->userEmail, FILTER_VALIDATE_EMAIL)) {
            $this->addError('user_email', 'Invalid email address.');
        }
        
        // Validate status
        if (!in_array($this->status, self::VALID_STATUSES, true)) {
            $this->addError('status', 'Invalid status. Must be one of: ' . implode(', ', self::VALID_STATUSES));
        }
        
        // Validate draft data
        if (!is_array($this->draftData)) {
            $this->addError('draft_data', 'Draft data must be an array.');
        }
        
        // Validate expires_at
        if (!empty($this->expiresAt)) {
            // Check if it's a valid datetime string
            $date = \DateTime::createFromFormat('Y-m-d H:i:s', $this->expiresAt);
            if (!$date) {
                $this->addError('expires_at', 'Invalid expiration date format.');
            }
        }
    }
}
