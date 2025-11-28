<?php
/**
 * Email Templates Service
 * 
 * Provides optimized email templates with caching
 * 
 * @package FormaX\Services
 */

namespace FormaX\Services;

class EmailTemplates {
    
    /**
     * Cache for compiled templates (improves performance)
     */
    private static $templateCache = [];
    
    /**
     * Get admin email template
     */
    public static function getAdminTemplate($templateType = 'professional') {
        $cacheKey = "admin_{$templateType}";
        
        if (isset(self::$templateCache[$cacheKey])) {
            return self::$templateCache[$cacheKey];
        }
        
        $template = '';
        
        switch ($templateType) {
            case 'minimal':
                $template = self::getAdminMinimal();
                break;
            case 'detailed':
                $template = self::getAdminDetailed();
                break;
            case 'professional':
            default:
                $template = self::getAdminProfessional();
                break;
        }
        
        self::$templateCache[$cacheKey] = $template;
        return $template;
    }
    
    /**
     * Get user email template
     */
    public static function getUserTemplate($templateType = 'friendly') {
        $cacheKey = "user_{$templateType}";
        
        if (isset(self::$templateCache[$cacheKey])) {
            return self::$templateCache[$cacheKey];
        }
        
        $template = '';
        
        switch ($templateType) {
            case 'professional':
                $template = self::getUserProfessional();
                break;
            case 'simple':
                $template = self::getUserSimple();
                break;
            case 'friendly':
            default:
                $template = self::getUserFriendly();
                break;
        }
        
        self::$templateCache[$cacheKey] = $template;
        return $template;
    }
    
    /**
     * Admin Template: Professional
     */
    private static function getAdminProfessional() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f5f5f5; padding: 20px;">
            <div style="background-color: #ffffff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <div style="border-bottom: 3px solid #0073aa; padding-bottom: 20px; margin-bottom: 20px;">
                    <h2 style="color: #0073aa; margin: 0;">New Form Submission</h2>
                    <p style="color: #666; margin: 5px 0 0 0;">Form: {form_title}</p>
                </div>
                
                <div style="background-color: #f9f9f9; border-left: 4px solid #0073aa; padding: 15px; margin: 20px 0;">
                    <p style="margin: 0; color: #333;"><strong>Submission ID:</strong> #{submission_id}</p>
                    <p style="margin: 5px 0 0 0; color: #333;"><strong>Submitted:</strong> {submission_date}</p>
                    <p style="margin: 5px 0 0 0; color: #333;"><strong>IP Address:</strong> {user_ip}</p>
                </div>
                
                <h3 style="color: #333; border-bottom: 2px solid #eee; padding-bottom: 10px;">Submission Details</h3>
                {submission_details}
                
                {custom_message}
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center;">
                    <a href="' . admin_url('admin.php?page=formax-submissions') . '" style="display: inline-block; background-color: #0073aa; color: #ffffff; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                        View in Dashboard
                    </a>
                </div>
                
                <p style="color: #999; font-size: 12px; text-align: center; margin-top: 20px;">
                    {site_name} • Powered by FormaX
                </p>
            </div>
        </div>';
    }
    
    /**
     * Admin Template: Minimal
     */
    private static function getAdminMinimal() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2 style="color: #333; font-size: 20px; margin-bottom: 15px;">New Submission: {form_title}</h2>
            <p style="color: #666; font-size: 14px; margin-bottom: 20px;">Submission #{submission_id} • {submission_date}</p>
            
            {submission_details}
            
            {custom_message}
            
            <p style="margin-top: 20px;">
                <a href="' . admin_url('admin.php?page=formax-submissions') . '" style="color: #0073aa; text-decoration: none;">View Details →</a>
            </p>
        </div>';
    }
    
    /**
     * Admin Template: Detailed
     */
    private static function getAdminDetailed() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 650px; margin: 0 auto; background-color: #fafafa; padding: 25px;">
            <div style="background-color: #ffffff; border: 1px solid #ddd; border-radius: 6px; padding: 25px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; margin: -25px -25px 25px -25px; border-radius: 6px 6px 0 0;">
                    <h1 style="margin: 0; font-size: 24px;">📝 New Form Submission</h1>
                    <p style="margin: 5px 0 0 0; opacity: 0.9;">{form_title}</p>
                </div>
                
                <table style="width: 100%; margin-bottom: 20px; border-collapse: collapse;">
                    <tr style="background-color: #f9f9f9;">
                        <td style="padding: 12px; border: 1px solid #eee; font-weight: bold; width: 140px;">Submission ID</td>
                        <td style="padding: 12px; border: 1px solid #eee;">#{submission_id}</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; border: 1px solid #eee; font-weight: bold;">Date & Time</td>
                        <td style="padding: 12px; border: 1px solid #eee;">{submission_date}</td>
                    </tr>
                    <tr style="background-color: #f9f9f9;">
                        <td style="padding: 12px; border: 1px solid #eee; font-weight: bold;">IP Address</td>
                        <td style="padding: 12px; border: 1px solid #eee;">{user_ip}</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px; border: 1px solid #eee; font-weight: bold;">Site</td>
                        <td style="padding: 12px; border: 1px solid #eee;"><a href="{site_url}" style="color: #667eea; text-decoration: none;">{site_name}</a></td>
                    </tr>
                </table>
                
                <h3 style="color: #333; margin-top: 25px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #667eea;">📋 Form Data</h3>
                {submission_details}
                
                {custom_message}
                
                <div style="text-align: center; margin-top: 30px;">
                    <a href="' . admin_url('admin.php?page=formax-submissions') . '" style="display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 14px 35px; text-decoration: none; border-radius: 25px; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        Open Dashboard
                    </a>
                </div>
                
                <p style="color: #999; font-size: 11px; text-align: center; margin-top: 25px; padding-top: 15px; border-top: 1px solid #eee;">
                    This email was sent by FormaX Form Builder from {site_name}
                </p>
            </div>
        </div>';
    }
    
    /**
     * User Template: Friendly
     */
    private static function getUserFriendly() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f0f9ff; padding: 20px;">
            <div style="background-color: #ffffff; border-radius: 12px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <div style="text-align: center; margin-bottom: 25px;">
                    <div style="font-size: 48px; margin-bottom: 10px;">✨</div>
                    <h2 style="color: #0ea5e9; margin: 0;">Thank You!</h2>
                </div>
                
                <p style="color: #333; font-size: 16px; line-height: 1.6;">{name}</p>
                
                <p style="color: #555; font-size: 15px; line-height: 1.7;">
                    We have received your submission and appreciate you taking the time to contact us. 
                    Our team will review your message and get back to you as soon as possible.
                </p>
                
                <div style="background-color: #f0f9ff; border-left: 4px solid #0ea5e9; padding: 15px; margin: 25px 0; border-radius: 4px;">
                    <p style="margin: 0; color: #333; font-size: 14px;"><strong>📝 Your Submission Details:</strong></p>
                    {submission_details}
                </div>
                
                {custom_message}
                
                <p style="color: #555; font-size: 14px; line-height: 1.6;">
                    If you have any questions in the meantime, feel free to reply to this email.
                </p>
                
                <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                    <p style="color: #0ea5e9; font-weight: bold; margin: 0 0 5px 0;">Best regards,</p>
                    <p style="color: #666; margin: 0;">The {site_name} Team</p>
                    <p style="color: #999; font-size: 12px; margin: 10px 0 0 0;">
                        <a href="{site_url}" style="color: #0ea5e9; text-decoration: none;">{site_url}</a>
                    </p>
                </div>
            </div>
        </div>';
    }
    
    /**
     * User Template: Professional
     */
    private static function getUserProfessional() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background-color: #ffffff; border: 1px solid #ddd; border-radius: 4px; padding: 30px;">
                <h2 style="color: #333; margin: 0 0 20px 0; font-size: 22px;">Submission Confirmation</h2>
                
                <p style="color: #333; font-size: 15px; line-height: 1.6;">{name}</p>
                
                <p style="color: #555; font-size: 14px; line-height: 1.7;">
                    This email confirms that we have received your form submission. 
                    A member of our team will review your information and respond accordingly.
                </p>
                
                <div style="background-color: #f9f9f9; border: 1px solid #e5e5e5; padding: 20px; margin: 20px 0;">
                    <h3 style="color: #333; margin: 0 0 15px 0; font-size: 16px;">Submission Summary</h3>
                    {submission_details}
                    <p style="color: #666; font-size: 13px; margin: 15px 0 0 0;">
                        <strong>Submitted:</strong> {submission_date}
                    </p>
                </div>
                
                {custom_message}
                
                <p style="color: #555; font-size: 14px; line-height: 1.6;">
                    Please do not reply to this automated message. If you need assistance, 
                    please contact us directly through our website.
                </p>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e5e5;">
                    <p style="color: #666; font-size: 13px; margin: 0;">Sincerely,</p>
                    <p style="color: #333; font-size: 14px; font-weight: bold; margin: 5px 0;">{site_name}</p>
                    <p style="color: #999; font-size: 12px; margin: 10px 0 0 0;">{site_url}</p>
                </div>
            </div>
        </div>';
    }
    
    /**
     * User Template: Simple
     */
    private static function getUserSimple() {
        return '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2 style="color: #333; font-size: 20px; margin-bottom: 15px;">Hi there! 👋</h2>
            
            <p style="color: #555; font-size: 15px; line-height: 1.6;">
                Thanks for reaching out! We\'ve received your message and will get back to you soon.
            </p>
            
            <div style="background-color: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p style="color: #333; font-size: 13px; margin: 0 0 10px 0;"><strong>What you submitted:</strong></p>
                {submission_details}
            </div>
            
            {custom_message}
            
            <p style="color: #555; font-size: 14px;">
                — {site_name}
            </p>
        </div>';
    }
}
