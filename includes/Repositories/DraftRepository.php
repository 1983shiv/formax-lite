<?php
/**
 * Draft Repository
 *
 * Handles all database operations for Draft model
 *
 * @package FormaX\Repositories
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Repository uses custom plugin tables

namespace FormaX\Repositories;

use FormaX\Abstracts\AbstractRepository;
use FormaX\Models\Draft;
use FormaX\Interfaces\ModelInterface;

/**
 * DraftRepository Class
 */
class DraftRepository extends AbstractRepository {
    
    /**
     * Table name without prefix
     *
     * @var string
     */
    protected string $table = 'formax_drafts';
    
    /**
     * Model class name
     *
     * @var string
     */
    protected string $modelClass = Draft::class;
    
    /**
     * Create model from database row
     *
     * @param array $data
     * @return ModelInterface
     */
    protected function createModelFromArray(array $data): ModelInterface {
        // Decode JSON draft_data field
        if (isset($data['draft_data']) && is_string($data['draft_data'])) {
            $data['draft_data'] = json_decode($data['draft_data'], true) ?: [];
        }
        
        return parent::createModelFromArray($data);
    }
    
    /**
     * Prepare draft data for saving to database
     *
     * @param ModelInterface $model
     * @return array
     */
    protected function prepareDataForSave(ModelInterface $model): array {
        $data = parent::prepareDataForSave($model);
        
        // Encode draft_data array as JSON
        if (isset($data['draft_data']) && is_array($data['draft_data'])) {
            $data['draft_data'] = json_encode($data['draft_data']);
        }
        
        // Truncate ip_address to fit database column
        if (isset($data['ip_address']) && strlen($data['ip_address']) > 45) {
            $data['ip_address'] = substr($data['ip_address'], 0, 45);
        }
        
        return $data;
    }
    
    /**
     * Find draft by token
     *
     * @param string $token
     * @return Draft|null
     */
    public function findByToken($token) {
        global $wpdb;
        
        $table = $wpdb->prefix . $this->table;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE token = %s", $token),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        if (!$row) {
            return null;
        }
        
        return $this->createModelFromArray($row);
    }
    
    /**
     * Find active drafts by form ID
     *
     * @param int $formId
     * @param array $orderBy
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function findByForm($formId, $orderBy = ['created_at' => 'DESC'], $limit = null, $offset = 0) {
        return $this->findAll(['form_id' => $formId, 'status' => 'active'], $orderBy, $limit, $offset);
    }
    
    /**
     * Find draft by email and form
     *
     * @param string $email
     * @param int $formId
     * @return Draft|null
     */
    public function findByEmailAndForm($email, $formId) {
        global $wpdb;
        
        $table = $wpdb->prefix . $this->table;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_email = %s AND form_id = %d AND status = 'active' ORDER BY updated_at DESC LIMIT 1",
                $email,
                $formId
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        
        if (!$row) {
            return null;
        }
        
        return $this->createModelFromArray($row);
    }
    
    /**
     * Delete expired drafts
     *
     * @return int Number of deleted drafts
     */
    public function deleteExpired() {
        global $wpdb;
        
        $table = $wpdb->prefix . $this->table;
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $result = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table} WHERE expires_at < %s OR status = %s",
                current_time('mysql'),
                'submitted'
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    
    /**
     * Mark draft as completed
     *
     * @param int $id
     * @return bool
     */
    public function markAsCompleted($id) {
        global $wpdb;
        
        $table = $wpdb->prefix . $this->table;
        
        $result = $wpdb->update(
            $table,
            ['status' => 'completed'],
            ['id' => $id],
            ['%s'],
            ['%d']
        );
        
        return $result !== false;
    }
    
    /**
     * Count drafts by form
     *
     * @param int $formId
     * @param string $status
     * @return int
     */
    public function countByForm($formId, $status = 'active') {
        global $wpdb;
        
        $table = $wpdb->prefix . $this->table;
        
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE form_id = %d AND status = %s",
                $formId,
                $status
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
}
