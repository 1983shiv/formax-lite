<?php
/**
 * Abstract Controller Base Class
 *
 * Implements common functionality for REST API controllers
 * Following DRY principle and Template Method pattern
 *
 * @package FormaX\Abstracts
 */

namespace FormaX\Abstracts;

use FormaX\Interfaces\ControllerInterface;

/**
 * AbstractController - Base class for all controller implementations
 */
abstract class AbstractController implements ControllerInterface {
    
    /**
     * API namespace
     *
     * @var string
     */
    protected string $namespace = 'formax/v1';
    
    /**
     * Base route
     *
     * @var string
     */
    protected string $route = '';
    
    /**
     * Get API namespace
     *
     * @return string
     */
    public function getNamespace(): string {
        return $this->namespace;
    }
    
    /**
     * Get base route
     *
     * @return string
     */
    public function getRoute(): string {
        return $this->route;
    }
    
    /**
     * Register REST API routes
     * This method should be implemented by child classes
     *
     * @return void
     */
    abstract public function registerRoutes(): void;
    
    /**
     * Check if user has permission for the request
     *
     * @param \WP_REST_Request $request
     * @return bool
     */
    public function checkPermissions(\WP_REST_Request $request): bool {
        return current_user_can('manage_options');
    }
    
    /**
     * Sanitize request data
     *
     * @param array $data
     * @return array
     */
    protected function sanitizeData(array $data): array {
        return array_map(function($value) {
            if (is_string($value)) {
                return sanitize_text_field($value);
            } elseif (is_array($value)) {
                return $this->sanitizeData($value);
            }
            return $value;
        }, $data);
    }
    
    /**
     * Return success response
     *
     * @param mixed $data
     * @param string $message
     * @param int $status
     * @return \WP_REST_Response
     */
    protected function successResponse($data = null, string $message = '', int $status = 200): \WP_REST_Response {
        $response = [
            'success' => true,
            'data' => $data
        ];
        
        if (!empty($message)) {
            $response['message'] = $message;
        }
        
        return new \WP_REST_Response($response, $status);
    }
    
    /**
     * Return error response
     *
     * @param string $message
     * @param int $status
     * @param array $errors
     * @return \WP_Error|\WP_REST_Response
     */
    protected function errorResponse(string $message, int $status = 400, array $errors = []) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        
        return new \WP_REST_Response($response, $status);
    }
    
    /**
     * Validate required fields
     *
     * @param array $data
     * @param array $required
     * @return array|null Array of errors or null if valid
     */
    protected function validateRequired(array $data, array $required): ?array {
        $errors = [];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[$field] = "The {$field} field is required.";
            }
        }
        
        return empty($errors) ? null : $errors;
    }
    
    /**
     * Get pagination parameters from request
     *
     * @param \WP_REST_Request $request
     * @return array
     */
    protected function getPaginationParams(\WP_REST_Request $request): array {
        $page = max(1, (int) $request->get_param('page'));
        $perPage = min(100, max(1, (int) $request->get_param('per_page')));
        
        return [
            'page' => $page,
            'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage
        ];
    }
    
    /**
     * Add pagination headers to response
     *
     * @param \WP_REST_Response $response
     * @param array $params
     * @param int $total
     * @return \WP_REST_Response
     */
    protected function addPaginationHeaders(\WP_REST_Response $response, array $params, int $total): \WP_REST_Response {
        $totalPages = ceil($total / $params['per_page']);
        
        $response->header('X-WP-Total', $total);
        $response->header('X-WP-TotalPages', $totalPages);
        
        return $response;
    }
    
    /**
     * Register a REST route
     *
     * @param string $route
     * @param array $args
     * @return void
     */
    protected function registerRoute(string $route, array $args): void {
        register_rest_route($this->namespace, $this->route . $route, $args);
    }
}