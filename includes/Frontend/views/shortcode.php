<?php
/**
 * Frontend Shortcode Template
 *
 * @package NinjaFormPlugin\Frontend
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div class="ninjaform-wrapper" data-id="<?php echo esc_attr( $atts['id'] ); ?>" data-type="<?php echo esc_attr( $atts['type'] ); ?>">
    <!-- React will mount here -->
    <div id="ninjaform-frontend-root" data-form-id="<?php echo esc_attr( $atts['id'] ); ?>"></div>
    
    <noscript>
        <div class="ninjaform-notice">
            <p><?php esc_html_e( 'JavaScript is required to use this form.', 'formax-lite' ); ?></p>
        </div>
    </noscript>
</div>
