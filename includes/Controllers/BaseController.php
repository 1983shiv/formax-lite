<?php
namespace FormaX\Controllers;

use WP_REST_Response;

/**
 * Base Controller for REST API endpoints
 */
abstract class BaseController
{
    /**
     * Return success response
     */
    protected function successResponse(array $data = [], int $status = 200): WP_REST_Response
    {
        return new WP_REST_Response([
            'success' => true,
            'data' => $data
        ], $status);
    }

    /**
     * Return error response
     */
    protected function errorResponse(string $message, int $status = 400): WP_REST_Response
    {
        return new WP_REST_Response([
            'success' => false,
            'error' => $message
        ], $status);
    }

    /**
     * Validate required fields
     */
    protected function validateRequired(array $data, array $required): array
    {
        $missing = [];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    /**
     * Sanitize array data
     */
    protected function sanitizeArray(array $data, array $sanitizers): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (isset($sanitizers[$key])) {
                $sanitized[$key] = call_user_func($sanitizers[$key], $value);
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }
        return $sanitized;
    }

    /**
     * Check if Pro version is active
     */
    protected function isPro(): bool
    {
        return defined('FORMAX_IS_PRO') && FORMAX_IS_PRO === true;
    }
}