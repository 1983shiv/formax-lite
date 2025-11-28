<?php
/**
 * Form Model
 *
 * Represents a form entity with validation and business logic
 * Following Single Responsibility Principle
 *
 * @package FormaX\Models
 */

namespace FormaX\Models;

use FormaX\Abstracts\AbstractModel;

/**
 * Form Model Class
 */
class Form extends AbstractModel {
    
    /**
     * Form title
     *
     * @var string|null
     */
    private ?string $title = null;
    
    /**
     * Form description
     *
     * @var string|null
     */
    private ?string $description = null;
    
    /**
     * Form fields configuration (JSON)
     *
     * @var array
     */
    private array $fields = [];
    
    /**
     * Form settings configuration (JSON)
     *
     * @var array
     */
    private array $settings = [];
    
    /**
     * Form status
     *
     * @var string
     */
    private string $status = 'active';
    
    /**
     * User ID who created the form
     *
     * @var int|null
     */
    private ?int $createdBy = null;
    
    /**
     * Fillable attributes for mass assignment
     *
     * @var array
     */
    protected array $fillable = [
        'id',
        'title',
        'description', 
        'fields',
        'settings',
        'status',
        'created_by',
        'created_at',
        'updated_at'
    ];
    
    /**
     * Valid status values
     *
     * @var array
     */
    private const VALID_STATUSES = ['active', 'inactive', 'draft'];
    
    /**
     * Get form title
     *
     * @return string|null
     */
    public function getTitle(): ?string {
        return $this->title;
    }
    
    /**
     * Set form title
     *
     * @param string $title
     * @return self
     */
    public function setTitle(string $title): self {
        $this->title = $title;
        return $this;
    }
    
    /**
     * Get form description
     *
     * @return string|null
     */
    public function getDescription(): ?string {
        return $this->description;
    }
    
    /**
     * Set form description
     *
     * @param string|null $description
     * @return self
     */
    public function setDescription(?string $description): self {
        $this->description = $description;
        return $this;
    }
    
    /**
     * Get form fields
     *
     * @return array
     */
    public function getFields(): array {
        return $this->fields;
    }
    
    /**
     * Set form fields
     *
     * @param array|string $fields
     * @return self
     */
    public function setFields($fields): self {
        if (is_string($fields)) {
            $this->fields = json_decode($fields, true) ?: [];
        } else {
            $this->fields = $fields ?: [];
        }
        return $this;
    }
    
    /**
     * Add a field to the form
     *
     * @param array $field
     * @return self
     */
    public function addField(array $field): self {
        $this->fields[] = $field;
        return $this;
    }
    
    /**
     * Remove a field by index
     *
     * @param int $index
     * @return self
     */
    public function removeField(int $index): self {
        if (isset($this->fields[$index])) {
            unset($this->fields[$index]);
            $this->fields = array_values($this->fields); // Re-index array
        }
        return $this;
    }
    
    /**
     * Get form settings
     *
     * @return array
     */
    public function getSettings(): array {
        return $this->settings;
    }
    
    /**
     * Set form settings
     *
     * @param array|string $settings
     * @return self
     */
    public function setSettings($settings): self {
        if (is_string($settings)) {
            $this->settings = json_decode($settings, true) ?: [];
        } else {
            $this->settings = $settings ?: [];
        }
        return $this;
    }
    
    /**
     * Get a specific setting value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function getSetting(string $key, $default = null) {
        return $this->settings[$key] ?? $default;
    }
    
    /**
     * Set a specific setting value
     *
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function setSetting(string $key, $value): self {
        $this->settings[$key] = $value;
        return $this;
    }
    
    /**
     * Get email settings with fallback to global settings
     * 
     * @return array
     */
    public function getEmailSettings(): array {
        $emailSettings = $this->settings['email'] ?? [];
        
        // Always merge with global settings for proper fallback
        $globalSettings = get_option('formax_options', []);
        
        // If form-specific email settings are empty, use global settings
        if (empty($emailSettings)) {
            $enableAdminNotifications = $globalSettings['enable_admin_notifications'] ?? false;
            $enableUserNotifications = $globalSettings['enable_user_notifications'] ?? false;
            
            // Use global admin settings if enabled
            if ($enableAdminNotifications) {
                $emailSettings['admin_notifications'] = true;
                $emailSettings['admin_email'] = $globalSettings['admin_notification_email'] ?? get_option('admin_email');
                $emailSettings['admin_subject'] = $globalSettings['admin_email_subject'] ?? 'New Form Submission: {form_title}';
                $emailSettings['admin_message'] = ''; // Will use template system
            }
            
            // Use global user settings if enabled
            if ($enableUserNotifications) {
                $emailSettings['user_notifications'] = true;
                $emailSettings['user_subject'] = $globalSettings['user_email_subject'] ?? 'Thank you for your submission';
                // Don't set user_message here - let EmailService use the template system
                // The custom message will be passed separately to parseTemplate
            }
        }
        
        return $emailSettings;
    }    /**
     * Get form status
     *
     * @return string
     */
    public function getStatus(): string {
        return $this->status;
    }
    
    /**
     * Set form status
     *
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self {
        $this->status = $status;
        return $this;
    }
    
    /**
     * Check if form is active
     *
     * @return bool
     */
    public function isActive(): bool {
        return $this->status === 'active';
    }
    
    /**
     * Check if form is draft
     *
     * @return bool
     */
    public function isDraft(): bool {
        return $this->status === 'draft';
    }
    
    /**
     * Get user ID who created the form
     *
     * @return int|null
     */
    public function getCreatedBy(): ?int {
        return $this->createdBy;
    }
    
    /**
     * Set user ID who created the form
     *
     * @param int|null $createdBy
     * @return self
     */
    public function setCreatedBy(?int $createdBy): self {
        $this->createdBy = $createdBy;
        return $this;
    }
    
    /**
     * Convert model to array with proper JSON encoding
     *
     * @return array
     */
    public function toArray(): array {
        $array = parent::toArray();
        
        
        // Ensure fields and settings are JSON encoded for database storage
        if (isset($array['fields']) && is_array($array['fields'])) {
            $array['fields'] = json_encode($array['fields']);
        }
        
        if (isset($array['settings']) && is_array($array['settings'])) {
            $array['settings'] = json_encode($array['settings']);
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
        $array['title'] = $this->getTitle();
        $array['description'] = $this->getDescription();
        $array['fields'] = $this->getFields(); // Already decoded array
        $array['settings'] = $this->getSettings(); // Already decoded array
        $array['status'] = $this->getStatus();
        $array['created_by'] = $this->getCreatedBy();
        $array['created_at'] = $this->getCreatedAt() ? $this->getCreatedAt()->format('Y-m-d H:i:s') : null;
        $array['updated_at'] = $this->getUpdatedAt() ? $this->getUpdatedAt()->format('Y-m-d H:i:s') : null;
        
        return $array;
    }
    
    /**
     * Validate form data
     *
     * @return void
     */
    protected function validate(): void {
        // Validate title
        if (empty($this->title)) {
            $this->addError('title', 'Form title is required.');
        } elseif (strlen($this->title) > 255) {
            $this->addError('title', 'Form title must be less than 255 characters.');
        }
        
        // Validate status
        if (!in_array($this->status, self::VALID_STATUSES, true)) {
            $this->addError('status', 'Invalid status. Must be one of: ' . implode(', ', self::VALID_STATUSES));
        }
        
        // Validate fields array
        if (!is_array($this->fields)) {
            $this->addError('fields', 'Fields must be an array.');
        } else {
            $this->validateFields();
        }
        
        // Validate settings array
        if (!is_array($this->settings)) {
            $this->addError('settings', 'Settings must be an array.');
        }
        
        // Validate created_by if provided
        if ($this->createdBy !== null && $this->createdBy <= 0) {
            $this->addError('created_by', 'Created by must be a valid user ID.');
        }
    }
    
    /**
     * Validate individual fields
     *
     * @return void
     */
    private function validateFields(): void {
        foreach ($this->fields as $index => $field) {
            if (!is_array($field)) {
                $this->addError("fields.{$index}", 'Each field must be an array.');
                continue;
            }
            
            // Validate required field properties
            if (empty($field['type'])) {
                $this->addError("fields.{$index}.type", 'Field type is required.');
            }
            
            if (empty($field['id'])) {
                $this->addError("fields.{$index}.id", 'Field ID is required.');
            }
            
            if (empty($field['label'])) {
                $this->addError("fields.{$index}.label", 'Field label is required.');
            }
        }
    }
    
    /**
     * Get field count
     *
     * @return int
     */
    public function getFieldCount(): int {
        return count($this->fields);
    }
    
    /**
     * Check if form has any fields
     *
     * @return bool
     */
    public function hasFields(): bool {
        return !empty($this->fields);
    }
    
    /**
     * Get field by ID
     *
     * @param string $fieldId
     * @return array|null
     */
    public function getFieldById(string $fieldId): ?array {
        foreach ($this->fields as $field) {
            if (isset($field['id']) && $field['id'] === $fieldId) {
                return $field;
            }
        }
        return null;
    }
}
