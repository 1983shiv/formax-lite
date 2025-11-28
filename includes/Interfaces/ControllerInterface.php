<?php
/**
 * Form Controller Interface
 *
 * Defines the contract for form controllers
 * Following Interface Segregation Principle
 *
 * @package FormaX\Interfaces
 */

namespace FormaX\Interfaces;

/**
 * ControllerInterface - Contract for all controller classes
 */
interface ControllerInterface {
    
    /**
     * Register REST API routes
     *
     * @return void
     */
    public function registerRoutes(): void;
    
    /**
     * Get API namespace
     *
     * @return string
     */
    public function getNamespace(): string;
    
    /**
     * Get base route
     *
     * @return string
     */
    public function getRoute(): string;
}