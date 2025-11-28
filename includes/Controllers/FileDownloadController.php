<?php
/**
 * File Download Controller
 *
 * @package FormaX
 * @subpackage Controllers
 * @since 1.0.0
 */

namespace FormaX\Controllers;

use FormaX\Utils\FileSecurity;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FileDownloadController
 * 
 * Handles secure file downloads with access control and decryption
 */
class FileDownloadController {

    /**
     * Register REST API routes
     */
    public static function registerRoutes() {
        register_rest_route( 'formax/v1', '/files/(?P<filename>[a-zA-Z0-9_\-\.]+)', [
            'methods'  => \WP_REST_Server::READABLE,
            'callback' => [ __CLASS__, 'downloadFile' ],
            'permission_callback' => function() {
                // Allow access - we'll check permissions inside the callback
                // This is needed because WordPress cookie auth doesn't work for direct browser requests
                return true;
            },
            'args' => [
                'filename' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_file_name',
                    'validate_callback' => function( $param ) {
                        // Allow alphanumeric, underscores, hyphens, and dots
                        return ! empty( $param ) && preg_match( '/^[a-zA-Z0-9_\-\.]+$/', $param );
                    }
                ]
            ]
        ] );
    }

    /**
     * Handle file download request
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error Response or error
     */
    public static function downloadFile( $request ) {
        $filename = $request->get_param( 'filename' );
        
        // Debug logging
        
        // Get upload directory
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/formax/submissions/' . $filename;
        
        
        // Check if file exists
        if ( ! file_exists( $file_path ) ) {
            return new \WP_Error(
                'file_not_found',
                'File not found: ' . $filename,
                [ 'status' => 404 ]
            );
        }
        
        
        // Debug: Check current user
        $current_user = wp_get_current_user();
        
        // Get file metadata
        $metadata = FileSecurity::getMetadata( $file_path );
        
        if ( ! $metadata ) {
            // No metadata - check default permissions
            $access_level = 'private';
        } else {
            $access_level = isset( $metadata['access_level'] ) ? $metadata['access_level'] : 'private';
        }
        
        // Check access permissions
        $has_access = FileSecurity::checkAccess( $access_level, $metadata['form_id'] ?? null );
        
        
        if ( ! $has_access ) {
            return new \WP_Error(
                'access_denied',
                'You do not have permission to access this file',
                [ 'status' => 403 ]
            );
        }
        
        // Check if file is encrypted
        $is_encrypted = $metadata && isset( $metadata['encrypted'] ) && $metadata['encrypted'];
        
        
        if ( $is_encrypted ) {
            // Decrypt file
            $decrypt_result = FileSecurity::decryptFile( $file_path );
            
            if ( ! $decrypt_result['success'] ) {
                return new \WP_Error(
                    'decryption_failed',
                    $decrypt_result['message'],
                    [ 'status' => 500 ]
                );
            }
            
            $file_contents = $decrypt_result['contents'];
        } else {
            // Read file normally
            $file_contents = file_get_contents( $file_path );
        }
        
        // Get file MIME type
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        $mime_type = finfo_file( $finfo, $file_path );
        finfo_close( $finfo );
        
        
        // Send file with appropriate headers
        header( 'Content-Type: ' . $mime_type );
        header( 'Content-Length: ' . strlen( $file_contents ) );
        header( 'Content-Disposition: attachment; filename="' . basename( $filename ) . '"' );
        header( 'Cache-Control: private, max-age=0, no-cache' );
        header( 'Pragma: public' );
        
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- File contents are binary data, not HTML
        echo $file_contents;
        exit;
    }

    /**
     * Generate secure download URL for a file
     *
     * @param string $filename File name
     * @return string Download URL
     */
    public static function getDownloadUrl( $filename ) {
        return rest_url( 'formax/v1/files/' . $filename );
    }
}
