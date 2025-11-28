<?php
/**
 * Admin Page Template
 *
 * @package FormaX\Admin
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<!-- React will mount here without WordPress wrap/title -->
<div id="formax-admin-root"></div>

<noscript>
    <div class="notice notice-error">
        <p><?php esc_html_e( 'JavaScript is required to use this admin interface.', 'formax-lite' ); ?></p>
    </div>
</noscript>
