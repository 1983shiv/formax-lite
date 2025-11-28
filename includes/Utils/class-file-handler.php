<?php
/**
 * File Upload Handler
 *
 * @package FormaX
 */

namespace FormaX\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FileHandler
 * 
 * Handles file uploads securely for FormaX forms
 */
class FileHandler {
    
    /**
     * Upload directory relative to wp-content/uploads
     */
    const UPLOAD_DIR = 'formax';
    
    /**
     * Allowed file types with their MIME types
     */
    const ALLOWED_TYPES = [
        // Images
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        
        // Documents
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt'  => 'text/plain',
        'csv'  => 'text/csv',
        
        // Archives
        'zip'  => 'application/zip',
        'rar'  => 'application/x-rar-compressed',
        '7z'   => 'application/x-7z-compressed',
        
        // Media
        'mp3'  => 'audio/mpeg',
        'wav'  => 'audio/wav',
        'mp4'  => 'video/mp4',
        'avi'  => 'video/x-msvideo',
        'mov'  => 'video/quicktime'
    ];
    
    /**
     * Max file size in bytes (default 10MB)
     */
    const MAX_FILE_SIZE = 10485760;
    
    /**
     * Initialize upload directory
     *
     * @return string|WP_Error Upload directory path or error
     */
    public static function initUploadDir() {
        $upload_dir = wp_upload_dir();
        $formax_dir = $upload_dir['basedir'] . '/' . self::UPLOAD_DIR;
        
        // Create directory if it doesn't exist
        if ( ! file_exists( $formax_dir ) ) {
            if ( ! wp_mkdir_p( $formax_dir ) ) {
                return new \WP_Error(
                    'upload_dir_failed',
                    'Failed to create upload directory'
                );
            }
        }
        
        // Create .htaccess for security
        self::createHtaccess( $formax_dir );
        
        // Create index.php for security
        self::createIndexFile( $formax_dir );
        
        return $formax_dir;
    }
    
    /**
     * Create .htaccess file to prevent direct access to uploaded files
     *
     * @param string $dir Directory path
     */
    private static function createHtaccess( $dir ) {
        $htaccess_file = $dir . '/.htaccess';
        
        if ( ! file_exists( $htaccess_file ) ) {
            $htaccess_content = "# FormaX Upload Security - Block all direct access\n";
            $htaccess_content .= "# Files must be accessed through the REST API endpoint with proper authentication\n";
            $htaccess_content .= "Order Deny,Allow\n";
            $htaccess_content .= "Deny from all\n";
            
            file_put_contents( $htaccess_file, $htaccess_content );
        }
    }
    
    /**
     * Create index.php file for security
     *
     * @param string $dir Directory path
     */
    private static function createIndexFile( $dir ) {
        $index_file = $dir . '/index.php';
        
        if ( ! file_exists( $index_file ) ) {
            file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
        }
    }
    
    /**
     * Handle file upload
     *
     * @param array $file $_FILES array element
     * @param int   $form_id Form ID
     * @param string $field_id Field ID
     * @param array $field_config Field configuration (optional)
     * @return array|WP_Error Upload result or error
     */
    public static function handleUpload( $file, $form_id, $field_id, $field_config = null ) {
        // Check if Pro feature is available
        if ( ! ProFeatures::hasFileUpload() ) {
            return new \WP_Error(
                'pro_feature',
                'File upload is a Pro feature. Please upgrade to FormaX Pro.',
                [ 'status' => 403 ]
            );
        }
        
        // Validate file with field configuration
        $validation = self::validateFile( $file, $field_config );
        if ( is_wp_error( $validation ) ) {
            return $validation;
        }
        
        // Initialize upload directory
        $upload_dir = self::initUploadDir();
        if ( is_wp_error( $upload_dir ) ) {
            return $upload_dir;
        }
        
        // Create submission subdirectory
        $submission_dir = $upload_dir . '/submissions';
        if ( ! file_exists( $submission_dir ) ) {
            wp_mkdir_p( $submission_dir );
            // Add .htaccess to prevent direct access to submissions
            self::createHtaccess( $submission_dir );
            self::createIndexFile( $submission_dir );
        }
        
        // Get security settings from field configuration
        $sanitize_names = isset( $field_config['sanitizeNames'] ) ? $field_config['sanitizeNames'] : true;
        $encrypt_files = isset( $field_config['encryption'] ) ? $field_config['encryption'] : false;
        $access_level = isset( $field_config['accessLevel'] ) ? $field_config['accessLevel'] : 'private';
        
        // Generate filename with optional sanitization
        if ( $sanitize_names ) {
            // Use FileSecurity to sanitize filename
            $unique_filename = FileSecurity::sanitizeFilename( $file['name'] );
        } else {
            // Use WordPress default sanitization
            $file_info = pathinfo( $file['name'] );
            $extension = strtolower( $file_info['extension'] );
            $filename = sanitize_file_name( $file_info['filename'] );
            $unique_filename = $filename . '-' . time() . '-' . wp_generate_password( 8, false ) . '.' . $extension;
        }
        
        // Full path
        $target_path = $submission_dir . '/' . $unique_filename;
        
        // Move uploaded file
        // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- move_uploaded_file is the correct function for file uploads
        if ( ! move_uploaded_file( $file['tmp_name'], $target_path ) ) {
            return new \WP_Error(
                'upload_failed',
                'Failed to move uploaded file',
                [ 'status' => 500 ]
            );
        }
        
        // Encrypt file if enabled
        if ( $encrypt_files ) {
            $encrypt_result = FileSecurity::encryptFile( $target_path );
            
            if ( ! $encrypt_result['success'] ) {
                // Log warning but don't fail upload
            }
        }
        
        // Store file metadata
        $metadata = [
            'encrypted' => $encrypt_files,
            'access_level' => $access_level,
            'form_id' => $form_id,
            'field_id' => $field_id,
            'uploaded_at' => current_time( 'mysql' ),
            'sanitized' => $sanitize_names
        ];
        
        FileSecurity::storeMetadata( $target_path, $metadata );
        
        // Generate secure download URL through API endpoint
        // This ensures access control is enforced
        $file_url = rest_url( 'formax/v1/files/' . $unique_filename );
        
        return [
            'success'  => true,
            'filename' => $unique_filename,
            'path'     => $target_path,
            'url'      => $file_url,
            'size'     => $file['size'],
            'type'     => $file['type'],
            'uploaded' => current_time( 'mysql' ),
            'encrypted' => $encrypt_files,
            'access_level' => $access_level
        ];
    }
    
    /**
     * Handle multiple file uploads
     *
     * @param array $files Array of $_FILES elements
     * @param int   $form_id Form ID
     * @param string $field_id Field ID
     * @param array $field_config Field configuration (optional)
     * @return array Array of upload results
     */
    public static function handleMultipleUploads( $files, $form_id, $field_id, $field_config = null ) {
        $results = [];
        
        // Normalize $_FILES array structure
        $file_count = count( $files['name'] );
        
        for ( $i = 0; $i < $file_count; $i++ ) {
            $file = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i]
            ];
            
            // Skip empty files
            if ( empty( $file['name'] ) ) {
                continue;
            }
            
            $result = self::handleUpload( $file, $form_id, $field_id, $field_config );
            $results[] = $result;
        }
        
        return $results;
    }
    
    /**
     * Validate uploaded file
     *
     * @param array $file $_FILES array element
     * @param array $field_config Field configuration (optional)
     * @return bool|WP_Error True if valid, WP_Error otherwise
     */
    public static function validateFile( $file, $field_config = null ) {
        // Check for upload errors
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            return new \WP_Error(
                'upload_error',
                self::getUploadErrorMessage( $file['error'] ),
                [ 'status' => 400 ]
            );
        }
        
        // Check file size - use field-specific limit if provided
        $max_size = self::MAX_FILE_SIZE; // Default
        if ( $field_config && isset( $field_config['maxSize'] ) ) {
            $max_size = (int) $field_config['maxSize'] * 1024 * 1024; // Convert MB to bytes
        }
        
        if ( $file['size'] > $max_size ) {
            $max_mb = $max_size / 1048576;
            $file_mb = round( $file['size'] / 1048576, 2 );
            return new \WP_Error(
                'file_too_large',
                sprintf( 'File is too large. Maximum allowed size is %sMB. Your file is %sMB.', $max_mb, $file_mb ),
                [ 'status' => 400 ]
            );
        }
        
        // Check file type - use field-specific types if provided
        $allowed_types = self::ALLOWED_TYPES;
        if ( $field_config && isset( $field_config['allowedTypes'] ) && is_array( $field_config['allowedTypes'] ) ) {
            $field_types = [];
            foreach ( $field_config['allowedTypes'] as $type ) {
                $type = strtolower( trim( str_replace( '.', '', $type ) ) );
                if ( array_key_exists( $type, self::ALLOWED_TYPES ) ) {
                    $field_types[$type] = self::ALLOWED_TYPES[$type];
                }
            }
            if ( ! empty( $field_types ) ) {
                $allowed_types = $field_types;
            }
        }
        
        $file_info = pathinfo( $file['name'] );
        $extension = strtolower( $file_info['extension'] );
        
        if ( ! array_key_exists( $extension, $allowed_types ) ) {
            $allowed_list = implode( ', ', array_keys( $allowed_types ) );
            return new \WP_Error(
                'invalid_file_type',
                sprintf( 'File type "%s" is not allowed. Allowed types: %s', $extension, $allowed_list ),
                [ 'status' => 400 ]
            );
        }
        
        // Verify MIME type
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        $mime_type = finfo_file( $finfo, $file['tmp_name'] );
        finfo_close( $finfo );
        
        if ( $mime_type !== $allowed_types[$extension] ) {
            return new \WP_Error(
                'mime_type_mismatch',
                'File MIME type does not match extension',
                [ 'status' => 400 ]
            );
        }
        
        return true;
    }
    
    /**
     * Get upload error message
     *
     * @param int $error_code PHP upload error code
     * @return string Error message
     */
    private static function getUploadErrorMessage( $error_code ) {
        switch ( $error_code ) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File is too large for server upload limits. Please choose a smaller file or contact your administrator to increase the upload limit.';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds the maximum allowed size for this form. Please choose a smaller file.';
            case UPLOAD_ERR_PARTIAL:
                return 'File upload was interrupted. Please try uploading again.';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was selected for upload.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Server configuration error: missing temporary folder. Please contact your administrator.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Server error: unable to save file. Please try again or contact your administrator.';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload blocked by server security settings. Please contact your administrator.';
            default:
                return 'An unknown error occurred during file upload. Please try again.';
        }
    }
    
    /**
     * Delete uploaded file
     *
     * @param string $file_path Path to file
     * @return bool True on success, false on failure
     */
    public static function deleteFile( $file_path ) {
        if ( file_exists( $file_path ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Required for file deletion
            return unlink( $file_path );
        }
        return false;
    }
    
    /**
     * Get allowed file types for specific field
     *
     * @param array $field_config Field configuration
     * @return array Allowed file types
     */
    public static function getAllowedTypes( $field_config = [] ) {
        // Check if field has custom allowed types
        if ( ! empty( $field_config['allowedTypes'] ) ) {
            $custom_types = array_map( 'strtolower', $field_config['allowedTypes'] );
            return array_intersect_key( self::ALLOWED_TYPES, array_flip( $custom_types ) );
        }
        
        return self::ALLOWED_TYPES;
    }
    
    /**
     * Get max file size for specific field
     *
     * @param array $field_config Field configuration
     * @return int Max file size in bytes
     */
    public static function getMaxFileSize( $field_config = [] ) {
        // Check if field has custom max size
        if ( ! empty( $field_config['maxSize'] ) ) {
            return (int) $field_config['maxSize'];
        }
        
        return self::MAX_FILE_SIZE;
    }
    
    /**
     * Format file size for display
     *
     * @param int $bytes File size in bytes
     * @return string Formatted file size
     */
    public static function formatFileSize( $bytes ) {
        if ( $bytes >= 1073741824 ) {
            return number_format( $bytes / 1073741824, 2 ) . ' GB';
        } elseif ( $bytes >= 1048576 ) {
            return number_format( $bytes / 1048576, 2 ) . ' MB';
        } elseif ( $bytes >= 1024 ) {
            return number_format( $bytes / 1024, 2 ) . ' KB';
        }
        return $bytes . ' bytes';
    }
    
    /**
     * Get server upload limits
     *
     * @return array Server upload configuration
     */
    public static function getServerUploadLimits() {
        $upload_max_filesize = wp_convert_hr_to_bytes( ini_get( 'upload_max_filesize' ) );
        $post_max_size = wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );
        $memory_limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
        
        // The effective limit is the smallest of these values
        $effective_limit = min( $upload_max_filesize, $post_max_size );
        
        return [
            'upload_max_filesize' => $upload_max_filesize,
            'post_max_size' => $post_max_size,
            'memory_limit' => $memory_limit,
            'effective_limit' => $effective_limit,
            'effective_limit_formatted' => self::formatFileSize( $effective_limit )
        ];
    }
}
