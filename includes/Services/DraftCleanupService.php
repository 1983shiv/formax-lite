<?php
/**
 * Draft Cleanup Service
 *
 * Handles cleanup of expired drafts via WordPress cron
 *
 * @package FormaX\Services
 */

namespace FormaX\Services;

use FormaX\Repositories\DraftRepository;

/**
 * DraftCleanupService Class
 */
class DraftCleanupService {
    
    /**
     * Draft Repository
     *
     * @var DraftRepository
     */
    private $draftRepository;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->draftRepository = new DraftRepository();
        $this->registerHooks();
    }
    
    /**
     * Register WordPress hooks
     *
     * @return void
     */
    public function registerHooks() {
        // Register cron event handler
        add_action('formax_cleanup_expired_drafts', [$this, 'cleanupExpiredDrafts']);
    }
    
    /**
     * Clean up expired drafts
     *
     * @return void
     */
    public function cleanupExpiredDrafts() {
        $deleted = $this->draftRepository->deleteExpired();
        
        // Log cleanup activity
        if ($deleted > 0) {
        }
    }
}
