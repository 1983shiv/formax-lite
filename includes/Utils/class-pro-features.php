<?php
/**
 * FormaX Pro Features Helper
 *
 * @package FormaX
 */

namespace FormaX\Utils;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ProFeatures
 * 
 * Helper class to check Pro features availability
 */
class ProFeatures {
    
    /**
     * Check if current installation is Pro version
     *
     * @return bool
     */
    public static function isPro(): bool {
        return defined( 'FORMAX_IS_PRO' ) && FORMAX_IS_PRO === true;
    }
    
    /**
     * Check if file upload feature is available
     *
     * @return bool
     */
    public static function hasFileUpload(): bool {
        return self::isPro();
    }
    
    /**
     * Check if multi-step forms are available
     *
     * @return bool
     */
    public static function hasMultiStep(): bool {
        return self::isPro();
    }
    
    /**
     * Check if conditional logic is available
     *
     * @return bool
     */
    public static function hasConditionalLogic(): bool {
        return self::isPro();
    }
    
    /**
     * Check if payment integrations are available
     *
     * @return bool
     */
    public static function hasPayments(): bool {
        return self::isPro();
    }
    
    /**
     * Check if email marketing integrations are available
     *
     * @return bool
     */
    public static function hasIntegrations(): bool {
        return self::isPro();
    }
    
    /**
     * Get upgrade URL for lite version users
     *
     * @return string
     */
    public static function getUpgradeUrl(): string {
        return 'https://formax-plugin.com/pricing/';
    }
    
    /**
     * Show upgrade notice for a feature
     *
     * @param string $feature_name Feature name
     * @return string HTML upgrade notice
     */
    public static function getUpgradeNotice( string $feature_name ): string {
        if ( self::isPro() ) {
            return '';
        }
        
        $upgrade_url = self::getUpgradeUrl();
        
        return sprintf(
            '<div class="formax-upgrade-notice">
                <p><strong>%s</strong> is a Pro feature.</p>
                <a href="%s" target="_blank" class="button button-primary nf-text-white">Upgrade to Pro</a>
            </div>',
            esc_html( $feature_name ),
            esc_url( $upgrade_url )
        );
    }
    
    /**
     * Get list of Pro features
     *
     * @return array
     */
    public static function getProFeatures(): array {
        return [
            'file_upload' => [
                'name' => 'File Upload',
                'description' => 'Allow users to upload files with progress tracking',
                'icon' => 'upload'
            ],
            'multi_step' => [
                'name' => 'Multi-Step Forms',
                'description' => 'Create complex forms with multiple pages',
                'icon' => 'layers'
            ],
            'conditional_logic' => [
                'name' => 'Conditional Logic',
                'description' => 'Show/hide fields based on user input',
                'icon' => 'shuffle'
            ],
            'payments' => [
                'name' => 'Payment Integration',
                'description' => 'Accept payments via Stripe, PayPal, etc.',
                'icon' => 'credit-card'
            ],
            'integrations' => [
                'name' => 'Email Marketing',
                'description' => 'Connect with Mailchimp, ConvertKit, etc.',
                'icon' => 'mail'
            ],
            'advanced_fields' => [
                'name' => 'Advanced Fields',
                'description' => 'Signature, rating, calculation fields',
                'icon' => 'star'
            ]
        ];
    }
}
