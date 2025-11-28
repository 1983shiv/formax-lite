<?php
/**
 * Frontend API
 *
 * @package FormaX\Frontend
 */

namespace FormaX\Frontend;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Frontend_API class
 */
class Frontend_API {
    
    /**
     * Get public data
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public static function get_data( WP_REST_Request $request ) {
        $data = array(
            'status'  => 'success',
            'message' => __( 'Data retrieved successfully.', 'formax-lite' ),
            'data'    => array(
                'version' => FORMAX_VERSION,
            ),
        );
        
        return new WP_REST_Response( $data, 200 );
    }
    
    /**
     * Submit form
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public static function submit_form( WP_REST_Request $request ) {
        $data = $request->get_json_params();
        
        if ( empty( $data ) ) {
            return new WP_Error(
                'rest_invalid_data',
                __( 'Invalid form data.', 'formax-lite' ),
                array( 'status' => 400 )
            );
        }
        
        // Validate required fields
        if ( empty( $data['formId'] ) ) {
            return new WP_Error(
                'rest_missing_form_id',
                __( 'Form ID is required.', 'formax-lite' ),
                array( 'status' => 400 )
            );
        }
        
        if ( empty( $data['data'] ) ) {
            return new WP_Error(
                'rest_missing_form_data',
                __( 'Form data is required.', 'formax-lite' ),
                array( 'status' => 400 )
            );
        }
        
        // Use SubmissionsController to handle the submission
        $controller = new \FormaX\Controllers\SubmissionsController();
        return $controller->createSubmission( $request );
    }
}
