<?php
/**
 * Shortcode Handler
 *
 * Handles the [formax] shortcode for displaying forms on the frontend
 *
 * @package FormaX\Frontend
 */

namespace FormaX\Frontend;

use FormaX\Repositories\FormRepository;

/**
 * Shortcode Class
 */
class Shortcode {
    
    /**
     * Form Repository
     *
     * @var FormRepository
     */
    protected FormRepository $formRepository;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->formRepository = new FormRepository();
        $this->registerShortcode();
    }
    
    /**
     * Register shortcode
     *
     * @return void
     */
    public function registerShortcode(): void {
        add_shortcode('formax', [$this, 'renderForm']);
    }
    
    /**
     * Render form shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function renderForm($atts): string {
        // Parse shortcode attributes
        $atts = shortcode_atts([
            'id' => 0,
            'class' => '',
            'theme' => '' // Add theme parameter
        ], $atts, 'formax');
        
        $formId = (int) $atts['id'];
        $customClass = sanitize_text_field($atts['class']);
        $themeOverride = sanitize_text_field($atts['theme']);
        
        // Validate form ID
        if (empty($formId)) {
            return $this->renderError('Form ID is required. Usage: [formax id="1"]');
        }
        
        // Fetch form
        $form = $this->formRepository->find($formId);
        
        if (!$form) {
            return $this->renderError('Form not found');
        }
        
        // Check if form is active
        if ($form->getStatus() !== 'active') {
            return $this->renderError('This form is not currently available');
        }
        
        // Check if prevent caching is enabled
        $formSettings = $form->getSettings();
        $behaviorSettings = $formSettings['behavior'] ?? [];
        if (!empty($behaviorSettings['preventCaching'])) {
            // Send cache-control headers to prevent caching
            if (!headers_sent()) {
                header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
                header('Pragma: no-cache');
                header('Expires: 0');
            }
        }
        
        // Enqueue frontend assets
        $this->enqueueAssets();
        
        // Get theme configuration
        $themeManager = \FormaX\Services\ThemeManager::instance();
        $themeManager->initialize();
        
        // Use theme override if specified and valid, otherwise use active theme
        if (!empty($themeOverride) && $themeManager->hasTheme($themeOverride)) {
            $themeConfig = $themeManager->renderWithSpecificTheme($form, $themeOverride);
        } else {
            $themeConfig = $themeManager->renderWithTheme($form);
        }
        
        // Prepare form data for JavaScript
        $formData = [
            'id' => $form->getId(),
            'title' => $form->getTitle(),
            'description' => $form->getDescription(),
            'fields' => $form->getFields(),
            'status' => $form->getStatus(),
            'settings' => $form->getSettings(),
            'theme' => $themeConfig
        ];
        
        // Generate unique ID for this form instance
        $instanceId = 'formax-form-' . $formId . '-' . uniqid();
        
        // Get current user data for autofill
        $currentUser = null;
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $currentUser = [
                'id' => $user->ID,
                'email' => $user->user_email,
                'displayName' => $user->display_name,
                'firstName' => $user->first_name,
                'lastName' => $user->last_name,
            ];
        }
        
        // Get plugin settings for reCAPTCHA and other global settings
        $formaxSettings = get_option('formax_options', []);
        
        // Add form data to page with theme config
        wp_localize_script('formax-frontend', 'formaxData', [
            'apiUrl' => get_rest_url( null, 'formax/v1' ),
            'nonce' => wp_create_nonce('wp_rest'),
            'isPro' => defined('FORMAX_IS_PRO') && FORMAX_IS_PRO,
            'themeConfig' => $themeManager->getJavaScriptConfig(),
            'currentUser' => $currentUser,
            'isLoggedIn' => is_user_logged_in(),
            'settings' => $formaxSettings
        ]);
        
        // Build container classes with theme classes
        $containerClasses = 'formax-form-container';
        $themeClasses = implode(' ', $themeConfig['classes']);
        if (!empty($themeClasses)) {
            $containerClasses .= ' ' . $themeClasses;
        }
        if (!empty($customClass)) {
            $containerClasses .= ' ' . $customClass;
        }
        
        // Return HTML with embedded form data
        ob_start();
        ?>
        <div 
            id="<?php echo esc_attr($instanceId); ?>" 
            class="<?php echo esc_attr($containerClasses); ?>"
            data-form='<?php echo esc_attr(wp_json_encode($formData)); ?>'
        >
            <!-- React will render the form here -->
            <div class="nf-text-center nf-py-8 nf-text-gray-500">
                Loading form...
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render error message
     *
     * @param string $message Error message
     * @return string HTML output
     */
    protected function renderError(string $message): string {
        if (current_user_can('manage_options')) {
            return sprintf(
                '<div class="formax-error nf-p-4 nf-bg-red-50 nf-border nf-border-red-200 nf-rounded-lg nf-text-red-800">
                    <strong>FormaX Error:</strong> %s
                </div>',
                esc_html($message)
            );
        }
        
        // Don't show errors to non-admin users
        return '';
    }
    
    /**
     * Enqueue frontend assets
     *
     * @return void
     */
    protected function enqueueAssets(): void {
        // Determine which version to load (Pro or Lite)
        $is_pro = defined('FORMAX_IS_PRO') && FORMAX_IS_PRO;
        $css_file = $is_pro ? 'assets/dist/css/frontend-pro.css' : 'assets/dist/css/frontend.css';
        $script_file = $is_pro ? 'assets/dist/js/frontend-pro.js' : 'assets/dist/js/frontend.js';
        
      
        // Enqueue frontend JavaScript
        wp_enqueue_script(
            'formax-frontend',
            FORMAX_URL . $script_file,
            ['wp-element'],
            FORMAX_VERSION,
            true
        );
        
        // Enqueue frontend CSS
        wp_enqueue_style(
            'formax-frontend',
            FORMAX_URL . $css_file,
            [],
            FORMAX_VERSION
        );
    }
}

// Initialize shortcode
new Shortcode();
