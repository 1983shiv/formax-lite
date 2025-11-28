<?php
/**
 * File Security Handler
 *
 * @package FormaX
 * @subpackage Utils
 * @since 1.0.0
 */

namespace FormaX\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FileSecurity
 * 
 * Handles file security operations including encryption, access control, and filename sanitization
 */
class FileSecurity {

    /**
     * Encryption algorithm
     */
    const CIPHER_METHOD = 'aes-256-cbc';

    /**
     * Get or generate encryption key
     *
     * @return string Encryption key
     */
    private static function getEncryptionKey() {
        $key = get_option( 'formax_encryption_key' );
        
        if ( ! $key ) {
            // Generate new 32-byte key
            $key = bin2hex( openssl_random_pseudo_bytes( 32 ) );
            update_option( 'formax_encryption_key', $key, false );
        }
        
        return hex2bin( $key );
    }

    /**
     * Encrypt file at rest
     *
     * @param string $file_path Full path to file
     * @return array Result array with success status and message
     */
    public static function encryptFile( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return [
                'success' => false,
                'message' => 'File not found'
            ];
        }

        // Check if OpenSSL is available
        if ( ! function_exists( 'openssl_encrypt' ) ) {
            return [
                'success' => false,
                'message' => 'OpenSSL extension not available'
            ];
        }

        try {
            // Read file contents
            $file_contents = file_get_contents( $file_path );
            
            if ( $file_contents === false ) {
                return [
                    'success' => false,
                    'message' => 'Failed to read file'
                ];
            }

            // Get encryption key
            $encryption_key = self::getEncryptionKey();

            // Generate initialization vector
            $iv_length = openssl_cipher_iv_length( self::CIPHER_METHOD );
            $iv = openssl_random_pseudo_bytes( $iv_length );

            // Encrypt the data
            $encrypted = openssl_encrypt(
                $file_contents,
                self::CIPHER_METHOD,
                $encryption_key,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ( $encrypted === false ) {
                return [
                    'success' => false,
                    'message' => 'Encryption failed'
                ];
            }

            // Combine IV and encrypted data
            $encrypted_data = $iv . $encrypted;

            // Save encrypted file
            $result = file_put_contents( $file_path, $encrypted_data );

            if ( $result === false ) {
                return [
                    'success' => false,
                    'message' => 'Failed to save encrypted file'
                ];
            }

            return [
                'success' => true,
                'message' => 'File encrypted successfully',
                'encrypted_path' => $file_path
            ];

        } catch ( \Exception $e ) {
            return [
                'success' => false,
                'message' => 'Encryption error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Decrypt file when accessing
     *
     * @param string $file_path Full path to encrypted file
     * @return array Result array with success status and decrypted contents
     */
    public static function decryptFile( $file_path ) {
        if ( ! file_exists( $file_path ) ) {
            return [
                'success' => false,
                'message' => 'File not found'
            ];
        }

        if ( ! function_exists( 'openssl_decrypt' ) ) {
            return [
                'success' => false,
                'message' => 'OpenSSL extension not available'
            ];
        }

        try {
            // Read encrypted file
            $encrypted_data = file_get_contents( $file_path );
            
            if ( $encrypted_data === false ) {
                return [
                    'success' => false,
                    'message' => 'Failed to read file'
                ];
            }

            // Get encryption key
            $encryption_key = self::getEncryptionKey();

            // Extract IV
            $iv_length = openssl_cipher_iv_length( self::CIPHER_METHOD );
            $iv = substr( $encrypted_data, 0, $iv_length );
            $encrypted = substr( $encrypted_data, $iv_length );

            // Decrypt
            $decrypted = openssl_decrypt(
                $encrypted,
                self::CIPHER_METHOD,
                $encryption_key,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ( $decrypted === false ) {
                return [
                    'success' => false,
                    'message' => 'Decryption failed'
                ];
            }

            return [
                'success' => true,
                'contents' => $decrypted,
                'message' => 'File decrypted successfully'
            ];

        } catch ( \Exception $e ) {
            return [
                'success' => false,
                'message' => 'Decryption error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Sanitize filename
     *
     * @param string $filename Original filename
     * @param array $options Sanitization options
     * @return string Sanitized filename
     */
    public static function sanitizeFilename( $filename, $options = [] ) {
        $defaults = [
            'lowercase' => true,
            'remove_special' => true,
            'max_length' => 200,
            'replace_spaces' => '_',
            'add_timestamp' => true
        ];

        $options = array_merge( $defaults, $options );

        // Get file extension
        $pathinfo = pathinfo( $filename );
        $name = isset( $pathinfo['filename'] ) ? $pathinfo['filename'] : '';
        $ext = isset( $pathinfo['extension'] ) ? '.' . $pathinfo['extension'] : '';

        // Convert to lowercase
        if ( $options['lowercase'] ) {
            $name = strtolower( $name );
            $ext = strtolower( $ext );
        }

        // Replace spaces
        $name = str_replace( ' ', $options['replace_spaces'], $name );

        // Remove special characters
        if ( $options['remove_special'] ) {
            // Keep only alphanumeric, underscore, and hyphen
            $name = preg_replace( '/[^a-zA-Z0-9_-]/', '', $name );
        }

        // Remove multiple consecutive underscores/hyphens
        $name = preg_replace( '/[-_]+/', '_', $name );

        // Trim leading/trailing underscores or hyphens
        $name = trim( $name, '_-' );

        // If name is empty after sanitization, use default
        if ( empty( $name ) ) {
            $name = 'file';
        }

        // Add timestamp to prevent duplicates
        if ( $options['add_timestamp'] ) {
            $name = $name . '_' . time();
        }

        // Trim to max length (accounting for extension)
        $max_name_length = $options['max_length'] - strlen( $ext );
        if ( strlen( $name ) > $max_name_length ) {
            $name = substr( $name, 0, $max_name_length );
        }

        return $name . $ext;
    }

    /**
     * Check if user has access to file based on access level
     *
     * @param string $access_level Access level (private, authenticated, public)
     * @param int $form_id Form ID (optional, for future use)
     * @return bool Whether user has access
     */
    public static function checkAccess( $access_level, $form_id = null ) {
        switch ( $access_level ) {
            case 'public':
                // Anyone can access
                return true;

            case 'authenticated':
                // Must be logged in
                return is_user_logged_in();

            case 'private':
            default:
                // Must be admin or have specific capability
                return current_user_can( 'manage_options' );
        }
    }

    /**
     * Check if file is encrypted based on metadata
     *
     * @param string $file_path Full path to file
     * @return bool Whether file is encrypted
     */
    public static function isEncrypted( $file_path ) {
        // Check if encryption metadata exists
        $meta_file = $file_path . '.meta';
        
        if ( file_exists( $meta_file ) ) {
            $meta = json_decode( file_get_contents( $meta_file ), true );
            return isset( $meta['encrypted'] ) && $meta['encrypted'] === true;
        }

        return false;
    }

    /**
     * Store file metadata
     *
     * @param string $file_path Full path to file
     * @param array $metadata Metadata to store
     * @return bool Success status
     */
    public static function storeMetadata( $file_path, $metadata ) {
        $meta_file = $file_path . '.meta';
        $json = json_encode( $metadata, JSON_PRETTY_PRINT );
        
        return file_put_contents( $meta_file, $json ) !== false;
    }

    /**
     * Get file metadata
     *
     * @param string $file_path Full path to file
     * @return array|null Metadata or null if not found
     */
    public static function getMetadata( $file_path ) {
        $meta_file = $file_path . '.meta';
        
        if ( ! file_exists( $meta_file ) ) {
            return null;
        }

        $json = file_get_contents( $meta_file );
        return json_decode( $json, true );
    }
}
