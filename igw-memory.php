<?php
/**
 * Plugin Name: IGW Memory & Under Construction
 * Description: Displays memory limits, current memory usage, IP address, PHP version, active theme, database version and size. Now includes an Under Construction mode with bypass URL for site maintenance.
 * Version: 2.4
 * Author: iGlobalWeb
 * Plugin URI: https://www.iglobalweb.com/igw-memory
 * Author URI: https://www.iglobalweb.com
 * License: GPLv3
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 * Disclaimer: This plugin is provided as-is, without any warranty.
 */

defined('ABSPATH') or die('Hey, you can not access this file, you silly human');

class IGW_Memory_Plugin {
    private $wp_memory_limit;
    private $php_memory_limit;
    private $total_memory_usage;
    private $total_memory_usaged;
    private $wp_memory_usage_percent;
    private $php_memory_usage_percent;
    private $option_name = 'igw_under_construction_settings';

    public function __construct() {
        $this->calculate_memory_values();
        add_action('admin_menu', array($this, 'add_memory_usage_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('admin_head', array($this, 'add_footer_styles'));
        
        // Under Construction hooks
        add_action('init', array($this, 'check_under_construction'));
        add_action('admin_post_igw_toggle_construction', array($this, 'handle_toggle_construction'));
        add_action('admin_post_igw_regenerate_bypass', array($this, 'handle_regenerate_bypass'));
        add_action('admin_post_igw_toggle_branding', array($this, 'handle_toggle_branding'));
    }

    public function enqueue_styles($hook) {
        if ('toplevel_page_igw-memory' !== $hook && 'tools_page_memory-usage-info' !== $hook) {
            return;
        }
        wp_enqueue_style('igw-memory-css', plugin_dir_url(__FILE__) . 'igw-memory.css', array(), '2.4');
    }

    public function add_footer_styles() {
        echo '<style>
        .igw-footer-link {
            color: #00d4ff;
            font-weight: 600;
            text-decoration: none;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(0, 212, 255, 0.1);
            border: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.3s ease;
            position: relative;
            margin-right: 5px;
        }
        .igw-footer-link:hover {
            background: rgba(0, 212, 255, 0.2);
            border-color: rgba(0, 212, 255, 0.6);
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 212, 255, 0.2);
        }
        .igw-footer-link::before {
            content: \'🚀\';
            margin-right: 5px;
            animation: rocket 2s infinite;
        }
        @keyframes rocket {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-2px); }
        }
        .igw-footer-tooltip {
            position: relative;
            display: inline-block;
        }
        .igw-footer-tooltip:hover .igw-tooltip-text {
            visibility: visible;
            opacity: 1;
        }
        .igw-tooltip-text {
            visibility: hidden;
            width: 120px;
            background-color: #0f2027;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
            border: 1px solid rgba(0, 212, 255, 0.3);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            font-size: 12px;
        }
        .igw-tooltip-text::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: rgba(0, 212, 255, 0.3) transparent transparent transparent;
        }
        </style>';
    }

    private function calculate_memory_values() {
        $this->wp_memory_limit = size_format(wp_convert_hr_to_bytes(WP_MEMORY_LIMIT));
        $this->php_memory_limit = size_format(wp_convert_hr_to_bytes(ini_get('memory_limit')));
        $this->total_memory_usage = memory_get_usage(true);
        $this->total_memory_usaged = size_format($this->total_memory_usage);
        $this->wp_memory_usage_percent = round(($this->total_memory_usage / wp_convert_hr_to_bytes(WP_MEMORY_LIMIT)) * 100);
        $this->php_memory_usage_percent = round(($this->total_memory_usage / wp_convert_hr_to_bytes(ini_get('memory_limit'))) * 100);
    }

    public function get_memory_values() {
        return array(
            'wp_memory_limit' => $this->wp_memory_limit,
            'php_memory_limit' => $this->php_memory_limit,
            'total_memory_usage' => $this->total_memory_usage,
            'total_memory_usaged' => $this->total_memory_usaged,
            'wp_memory_usage_percent' => $this->wp_memory_usage_percent,
            'php_memory_usage_percent' => $this->php_memory_usage_percent
        );
    }

    public function add_memory_usage_menu() {
        add_menu_page(
            'IGW Memory & UnderConstruction',
            'IGW Memory',
            'manage_options',
            'igw-memory',
            array($this, 'memory_usage_info'),
            'dashicons-database',
            30
        );
    }

    private function get_settings() {
        $defaults = array(
            'enabled' => false,
            'bypass_key' => wp_generate_password(16, false),
            'show_branding' => true
        );
        $settings = get_option($this->option_name, array());
        return wp_parse_args($settings, $defaults);
    }

    private function update_settings($settings) {
        update_option($this->option_name, $settings);
    }

    public function handle_toggle_construction() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('igw_toggle_construction');
        
        $settings = $this->get_settings();
        $settings['enabled'] = isset($_POST['enabled']) && $_POST['enabled'] === '1';
        $this->update_settings($settings);
        
        wp_redirect(add_query_arg('updated', 'true', wp_get_referer()));
        exit;
    }

    public function handle_toggle_branding() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('igw_toggle_branding');
        
        $settings = $this->get_settings();
        $settings['show_branding'] = isset($_POST['show_branding']) && $_POST['show_branding'] === '1';
        $this->update_settings($settings);
        
        wp_redirect(add_query_arg('updated', 'true', wp_get_referer()));
        exit;
    }

    public function handle_regenerate_bypass() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('igw_regenerate_bypass');
        
        $settings = $this->get_settings();
        $settings['bypass_key'] = wp_generate_password(16, false);
        $this->update_settings($settings);
        
        wp_redirect(add_query_arg('updated', 'true', wp_get_referer()));
        exit;
    }

    public function check_under_construction() {
        $settings = $this->get_settings();
        
        // Check if under construction is enabled
        if (empty($settings['enabled'])) {
            return;
        }
        
        // 🔥 IMPROVED: Check if this is the login page using multiple methods
        if ($this->is_login_page()) {
            return;
        }
        
        // Allow bypass via URL parameter
        if (isset($_GET['igw_bypass']) && $_GET['igw_bypass'] === $settings['bypass_key']) {
            setcookie('igw_bypass', $settings['bypass_key'], time() + 3600, COOKIEPATH, COOKIE_DOMAIN, false, true);
            return;
        }
        
        // Check bypass cookie
        if (isset($_COOKIE['igw_bypass']) && $_COOKIE['igw_bypass'] === $settings['bypass_key']) {
            return;
        }
        
        // Allow admins to bypass
        if (current_user_can('manage_options')) {
            return;
        }
        
        // Allow AJAX and REST requests
        if (wp_doing_ajax() || defined('REST_REQUEST')) {
            return;
        }
        
        // Show under construction page
        $this->render_under_construction();
        exit;
    }

    /**
     * Check if current page is the login page (supports custom login URLs)
     *
     * @return bool
     */
    private function is_login_page() {
        $request_uri = $_SERVER['REQUEST_URI'];
        
        // 1. Check standard WordPress login pages
        if (strpos($request_uri, 'wp-login.php') !== false) {
            return true;
        }
        
        // 2. Check for wp-admin (but not admin-ajax.php or admin-post.php)
        if (strpos($request_uri, '/wp-admin/') !== false) {
            // Exclude admin-ajax.php and admin-post.php
            if (strpos($request_uri, 'admin-ajax.php') === false && 
                strpos($request_uri, 'admin-post.php') === false) {
                return true;
            }
        }
        
        // 3. Check for custom login slugs from security plugins
        $login_slug = $this->get_custom_login_slug();
        if ($login_slug) {
            // Check if the URI contains the login slug
            if (strpos($request_uri, '/' . $login_slug) !== false) {
                return true;
            }
            
            // Check if the URI ends with the login slug
            if (strpos($request_uri, $login_slug) !== false) {
                return true;
            }
        }
        
        // 4. Check for common login patterns
        if (strpos($request_uri, 'login') !== false) {
            // Make sure it's not a plugin path
            if (strpos($request_uri, '/wp-content/') === false && 
                strpos($request_uri, '/wp-includes/') === false) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Detect custom login page slug from common security plugins
     *
     * @return string|null
     */
    private function get_custom_login_slug() {
        // Check for Defender's custom login URL
        if (defined('DEFENDER_LOGIN_SLUG')) {
            return DEFENDER_LOGIN_SLUG;
        }
        
        // Check Defender's option
        $defender_login_slug = get_site_option('wd_custom_login_slug', '');
        if (!empty($defender_login_slug)) {
            return $defender_login_slug;
        }
        
        // Check for Wordfence's custom login
        if (defined('WFWAF_LOGIN_SLUG')) {
            return WFWAF_LOGIN_SLUG;
        }
        
        // Check for iThemes Security / Solid Security
        if (function_exists('itsec_get_login_slug')) {
            return itsec_get_login_slug();
        }
        
        // Check for WP Cerber
        if (defined('CERBER_LOGIN_SLUG')) {
            return CERBER_LOGIN_SLUG;
        }
        
        // Try to get from options (common storage location for custom login slugs)
        $login_slug = get_option('custom_login_slug', '');
        if (!empty($login_slug)) {
            return $login_slug;
        }
        
        // Check for WPS Hide Login plugin
        $wps_hide_login = get_option('whl_page', '');
        if (!empty($wps_hide_login)) {
            return $wps_hide_login;
        }
        
        // Check for LoginPress custom login URL
        $loginpress = get_option('loginpress_custom_login_url', '');
        if (!empty($loginpress)) {
            return $loginpress;
        }
        
        return null;
    }

    private function get_domain_name() {
        $home_url = home_url();
        $parsed = parse_url($home_url);
        return isset($parsed['host']) ? $parsed['host'] : 'iglobalweb.com';
    }

    private function render_under_construction() {
        $domain = $this->get_domain_name();
        $settings = $this->get_settings();
        $show_branding = $settings['show_branding'];
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($domain); ?> • Under Construction</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    background: radial-gradient(circle at 20% 20%, #0a0f1f, #03050b);
                    min-height: 100vh;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
                    padding: 1.5rem;
                    position: relative;
                    overflow-x: hidden;
                }
                a { color: #fefefe; text-decoration: none;}
                body::before {
                    content: '';
                    position: fixed;
                    inset: 0;
                    background-image: 
                        linear-gradient(rgba(0, 255, 255, 0.02) 1px, transparent 1px),
                        linear-gradient(90deg, rgba(0, 255, 255, 0.02) 1px, transparent 1px);
                    background-size: 40px 40px;
                    pointer-events: none;
                    z-index: 0;
                    animation: gridPulse 8s infinite alternate ease-in-out;
                }
                @keyframes gridPulse {
                    0% { opacity: 0.2; }
                    100% { opacity: 0.6; }
                }
                .container {
                    position: relative;
                    z-index: 10;
                    max-width: 900px;
                    width: 100%;
                    background: rgba(8, 14, 29, 0.55);
                    backdrop-filter: blur(12px) saturate(180%);
                    -webkit-backdrop-filter: blur(12px) saturate(180%);
                    border: 1px solid rgba(0, 255, 255, 0.15);
                    border-radius: 3.5rem;
                    padding: 3rem 2.5rem;
                    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.8), 0 0 0 1px rgba(0, 255, 255, 0.08) inset, 0 0 40px rgba(0, 180, 255, 0.1);
                    transition: box-shadow 0.3s;
                    animation: floatIn 1s cubic-bezier(0.23, 1, 0.32, 1);
                }
                @keyframes floatIn {
                    0% { opacity: 0; transform: translateY(40px) scale(0.96); }
                    100% { opacity: 1; transform: translateY(0) scale(1); }
                }
                .brand {
                    display: flex;
                    align-items: center;
                    gap: 0.6rem;
                    margin-bottom: 2rem;
                    border-bottom: 1px solid rgba(0, 255, 255, 0.1);
                    padding-bottom: 1.5rem;
                }
                .brand-icon {
                    display: flex;
                    gap: 0.2rem;
                }
                .brand-icon span {
                    display: block;
                    width: 10px;
                    height: 10px;
                    background: #00e5ff;
                    border-radius: 2px;
                    box-shadow: 0 0 12px #00e5ff88;
                    animation: blinkBlock 1.8s infinite alternate;
                }
                .brand-icon span:nth-child(2) {
                    animation-delay: 0.3s;
                    background: #3b82f6;
                    box-shadow: 0 0 12px #3b82f688;
                }
                .brand-icon span:nth-child(3) {
                    animation-delay: 0.6s;
                    background: #a855f7;
                    box-shadow: 0 0 12px #a855f788;
                }
                @keyframes blinkBlock {
                    0% { opacity: 0.3; transform: scale(0.8); }
                    100% { opacity: 1; transform: scale(1.2); }
                }
                .brand h1 {
                    font-weight: 500;
                    font-size: 1.9rem;
                    letter-spacing: -0.02em;
                    background: linear-gradient(135deg, #b0f0ff, #7aa9ff);
                    -webkit-background-clip: text;
                    background-clip: text;
                    color: transparent;
                    text-shadow: 0 0 20px rgba(0, 150, 255, 0.2);
                }
                .brand h1 small {
                    font-weight: 300;
                    font-size: 0.9rem;
                    background: none;
                    color: rgba(160, 200, 255, 0.6);
                    margin-left: 0.75rem;
                    letter-spacing: 0.1em;
                }
                .content {
                    display: flex;
                    flex-direction: column;
                    gap: 2.2rem;
                }
                .status-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.75rem;
                    background: rgba(0, 255, 255, 0.04);
                    border: 1px solid rgba(0, 255, 255, 0.15);
                    padding: 0.5rem 1.6rem 0.5rem 1.2rem;
                    border-radius: 100px;
                    width: fit-content;
                    font-size: 0.9rem;
                    font-weight: 400;
                    letter-spacing: 0.3px;
                    color: #b0e0ff;
                    backdrop-filter: blur(4px);
                    box-shadow: 0 0 20px rgba(0, 150, 255, 0.05);
                }
                .status-dot {
                    display: inline-block;
                    width: 10px;
                    height: 10px;
                    background: #00ffc3;
                    border-radius: 50%;
                    box-shadow: 0 0 20px #00ffc3;
                    animation: pulseDot 1.8s infinite ease-in-out;
                }
                @keyframes pulseDot {
                    0% { opacity: 0.3; transform: scale(0.8); }
                    50% { opacity: 1; transform: scale(1.3); }
                    100% { opacity: 0.3; transform: scale(0.8); }
                }
                .main-headline {
                    font-size: clamp(2.2rem, 9vw, 4.2rem);
                    font-weight: 600;
                    letter-spacing: -0.03em;
                    line-height: 1.2;
                }
                .main-headline .domain {
                    display: block;
                    font-size: 0.6em;
                    font-weight: 300;
                    background: linear-gradient(145deg, #f0faff, #9bc9ff);
                    -webkit-background-clip: text;
                    background-clip: text;
                    color: transparent;
                    text-shadow: 0 0 30px rgba(0, 160, 255, 0.15);
                    margin-bottom: 0.2rem;
                }
                .main-headline .status-text {
                    display: block;
                    background: linear-gradient(145deg, #f0faff, #9bc9ff);
                    -webkit-background-clip: text;
                    background-clip: text;
                    color: transparent;
                    text-shadow: 0 0 30px rgba(0, 160, 255, 0.15);
                }
                .sub-text {
                    font-size: 1.2rem;
                    font-weight: 300;
                    color: rgba(190, 220, 255, 0.8);
                    max-width: 500px;
                    line-height: 1.6;
                    border-left: 3px solid #00e5ff40;
                    padding-left: 1.5rem;
                    backdrop-filter: blur(2px);
                }
                .tech-strip {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 1.4rem 2rem;
                    margin: 0.5rem 0 0.2rem;
                    padding: 1rem 0;
                    border-top: 1px solid rgba(0, 255, 255, 0.05);
                    border-bottom: 1px solid rgba(0, 255, 255, 0.05);
                }
                .tech-item {
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    color: #88b9ff;
                    font-size: 0.9rem;
                    font-weight: 300;
                    letter-spacing: 0.02em;
                }
                .tech-item i {
                    display: inline-block;
                    width: 6px;
                    height: 6px;
                    background: #00e5ff;
                    border-radius: 1px;
                    box-shadow: 0 0 15px #00e5ff;
                    animation: spinBlock 3s infinite linear;
                }
                @keyframes spinBlock {
                    0% { transform: rotate(0deg) scale(1); opacity: 0.4; }
                    50% { transform: rotate(180deg) scale(1.6); opacity: 1; }
                    100% { transform: rotate(360deg) scale(1); opacity: 0.4; }
                }
                .progress-glitch {
                    margin-top: 0.6rem;
                    width: 100%;
                    height: 5px;
                    background: rgba(0, 255, 255, 0.08);
                    border-radius: 10px;
                    overflow: hidden;
                    position: relative;
                    box-shadow: 0 0 15px rgba(0, 150, 255, 0.1);
                }
                .progress-glitch::after {
                    content: '';
                    position: absolute;
                    inset: 0;
                    width: 40%;
                    background: linear-gradient(90deg, #00e5ff, #3b82f6, #a855f7, #00e5ff);
                    background-size: 300% 100%;
                    border-radius: 10px;
                    animation: glitchMove 2.8s infinite linear;
                    filter: blur(0.6px);
                    box-shadow: 0 0 25px #00a6ff;
                }
                @keyframes glitchMove {
                    0% { left: -30%; width: 30%; }
                    30% { left: 10%; width: 50%; }
                    60% { left: 40%; width: 35%; }
                    100% { left: 100%; width: 30%; }
                }
                .footer-links {
                    display: flex;
                    flex-wrap: wrap;
                    justify-content: space-between;
                    align-items: center;
                    margin-top: 2.2rem;
                    padding-top: 1.2rem;
                    border-top: 1px solid rgba(0, 255, 255, 0.08);
                }
                .contact-pulse {
                    display: flex;
                    align-items: center;
                    gap: 1.2rem;
                }
                .contact-pulse a {
                    color: #a0ccff;
                    text-decoration: none;
                    font-weight: 300;
                    font-size: 0.95rem;
                    letter-spacing: 0.3px;
                    transition: 0.2s;
                    border-bottom: 1px solid transparent;
                    padding-bottom: 0.1rem;
                }
                .contact-pulse a:hover {
                    color: #d0ecff;
                    border-bottom-color: #00e5ff;
                    text-shadow: 0 0 20px #00a6ff55;
                }
                <?php if (!$show_branding) : ?>
                .footer-links {
                    justify-content: flex-end;
                }
                <?php endif; ?>
                .glow-btn {
                    background: rgba(0, 200, 255, 0.03);
                    border: 1px solid #00e5ff40;
                    padding: 0.7rem 1.8rem;
                    border-radius: 60px;
                    color: #c0e0ff;
                    font-weight: 400;
                    font-size: 0.9rem;
                    backdrop-filter: blur(4px);
                    cursor: default;
                    transition: 0.3s;
                    display: flex;
                    align-items: center;
                    gap: 0.6rem;
                    box-shadow: 0 0 20px rgba(0, 150, 255, 0.05);
                }
                .glow-btn span {
                    display: inline-block;
                    width: 6px;
                    height: 6px;
                    background: #0ff;
                    border-radius: 50%;
                    animation: pulseDot 1.5s infinite;
                }
                .glow-btn:hover {
                    background: rgba(0, 255, 255, 0.05);
                    border-color: #00e5ff80;
                    box-shadow: 0 0 40px #00a6ff20;
                }
                .orb {
                    position: fixed;
                    border-radius: 50%;
                    filter: blur(60px);
                    opacity: 0.15;
                    pointer-events: none;
                    z-index: 0;
                }
                .orb-1 {
                    width: 300px;
                    height: 300px;
                    background: #0055ff;
                    top: -5%;
                    left: -5%;
                    animation: orbFloat 18s infinite alternate ease-in-out;
                }
                .orb-2 {
                    width: 400px;
                    height: 400px;
                    background: #7b2ffc;
                    bottom: -10%;
                    right: -5%;
                    animation: orbFloat 22s infinite alternate-reverse ease-in-out;
                }
                .orb-3 {
                    width: 200px;
                    height: 200px;
                    background: #00ccff;
                    top: 40%;
                    right: 15%;
                    animation: orbFloat 14s infinite alternate ease-in-out;
                    opacity: 0.08;
                }
                @keyframes orbFloat {
                    0% { transform: translate(0, 0) scale(1); }
                    100% { transform: translate(30px, -40px) scale(1.2); }
                }
                @media (max-width: 600px) {
                    .container {
                        padding: 2rem 1.5rem;
                        border-radius: 2rem;
                    }
                    .brand h1 {
                        font-size: 1.5rem;
                    }
                    .sub-text {
                        font-size: 1rem;
                        padding-left: 1rem;
                    }
                    .footer-links {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 1.2rem;
                    }
                    .contact-pulse {
                        flex-wrap: wrap;
                    }
                }
                .glitch-txt {
                    display: inline-block;
                    position: relative;
                    color:#DEDEDE;
                }
                .glitch-txt::after {
                    content: '▌';
                    animation: typeBlink 1s step-end infinite;
                    color: #00e5ff;
                    margin-left: 4px;
                    opacity: 0.6;
                }
                @keyframes typeBlink {
                    0%, 100% { opacity: 0; }
                    50% { opacity: 1; }
                }
            </style>
        </head>
        <body>
            <div class="orb orb-1"></div>
            <div class="orb orb-2"></div>
            <div class="orb orb-3"></div>

            <div class="container">
                <div class="brand">
                    <div class="brand-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <h1><span class="domain"><?php echo esc_html($domain); ?></span> <small>• dev</small></h1>
                </div>

                <div class="content">
                    <div class="status-badge">
                        <span class="status-dot"></span>
                        <span>status: building next-gen experience</span>
                    </div>

                    <div class="main-headline">
                        <span class="status-text"><span class="glitch-txt">under construction</span></span>
                    </div>

                    <div class="sub-text">
                        we're crafting something powerful, secure, and 
                        <span style="color: #9acdff; font-weight: 400;">intelligent</span>.  
                        our team is pushing pixels & protocols.
                    </div>

                    <div class="tech-strip">
                        <span class="tech-item"><i></i> cloud-native</span>
                        <span class="tech-item"><i></i> AI ready</span>
                        <span class="tech-item"><i></i> zero-trust</span>
                        <span class="tech-item"><i></i> edge deployed</span>
                        <span class="tech-item"><i></i> quantum safe</span>
                    </div>

                    <div class="progress-glitch"></div>

                    <div class="footer-links">
                        <?php if ($show_branding) : ?>
                        <div class="contact-pulse">
                            <a href="https://www.iglobalweb.com">Powered by iGlobalWeb</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
    }

    public function memory_usage_info() {
        wp_enqueue_style('igw-memory-css', plugin_dir_url(__FILE__) . 'igw-memory.css', array(), '2.2');
        
        $settings = $this->get_settings();
        $bypass_url = add_query_arg('igw_bypass', $settings['bypass_key'], home_url());
        $is_enabled = $settings['enabled'];
        $show_branding = $settings['show_branding'];
        
        echo '<div class="igw-memory-container">';
        echo '<h1>🚀 Memory & System Dashboard</h1>';
        
        // Under Construction Card
        echo '<div class="igw-row">';
        echo '<div class="igw-col" style="min-width: 100%;">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator ' . ($is_enabled ? 'igw-status-warning' : 'igw-status-online') . '"></span>Under Construction / Maintenance  Mode</h2></div>';
        echo '<div class="igw-card-body">';
        
        // Enable/Disable toggle
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display: flex; flex-wrap: wrap; gap: 20px; align-items: center; margin-bottom: 20px;">';
        wp_nonce_field('igw_toggle_construction');
        echo '<input type="hidden" name="action" value="igw_toggle_construction">';
        echo '<div style="display: flex; align-items: center; gap: 15px;">';
        echo '<label class="igw-toggle-switch">';
        echo '<input type="checkbox" name="enabled" value="1" ' . checked($is_enabled, true, false) . ' onchange="this.form.submit()">';
        echo '<span class="igw-toggle-slider"></span>';
        echo '</label>';
        echo '<span style="color: #fff; font-weight: 500;">' . ($is_enabled ? '🟢 Enabled' : '🔴 Disabled') . '</span>';
        echo '</div>';
        echo '</form>';
        echo '<div style="margin-top: 20px;">';
        echo '<p style="color: rgba(255,255,255,0.7);">Disable public access to the site (WordPress admins will still be able to access) </p>';
        echo '</div>';
        
        // Branding toggle
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display: flex; flex-wrap: wrap; gap: 20px; align-items: center; margin-bottom: 20px; border-top: 1px solid rgba(0, 212, 255, 0.1); padding-top: 20px;">';
        wp_nonce_field('igw_toggle_branding');
        echo '<input type="hidden" name="action" value="igw_toggle_branding">';
        echo '<div style="display: flex; align-items: center; gap: 15px;">';
        echo '<label class="igw-toggle-switch">';
        echo '<input type="checkbox" name="show_branding" value="1" ' . checked($show_branding, true, false) . ' onchange="this.form.submit()">';
        echo '<span class="igw-toggle-slider"></span>';
        echo '</label>';
        echo '<span style="color: #fff; font-weight: 500;">' . ($show_branding ? '✅ "Powered by iGlobalWeb" visible' : '❌ Branding hidden') . '</span>';
        echo '</div>';
        echo '</form>';
        
        echo '<div style="margin-top: 20px;">';
        echo '<p style="color: rgba(255,255,255,0.7);"><strong>Bypass URL:</strong> Share this link with clients to bypass the under construction page.</p>';
        echo '<div class="igw-bypass-url">';
        echo '<a href="' . esc_url($bypass_url) . '" target="_blank">' . esc_html($bypass_url) . '</a>';
        echo '</div>';
        
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top: 10px;">';
        wp_nonce_field('igw_regenerate_bypass');
        echo '<input type="hidden" name="action" value="igw_regenerate_bypass">';
        echo '<button type="submit" class="button" style="background: rgba(0, 212, 255, 0.2); color: #00d4ff; border: 1px solid rgba(0, 212, 255, 0.3); padding: 8px 20px; border-radius: 4px; cursor: pointer;">🔄 Regenerate Bypass Key</button>';
        echo '</form>';
        echo '</div>';
        
        echo '</div></div></div>';
        echo '</div>';
        
        // Rest of the dashboard (Server Info, Memory Usage, etc.)
        echo '<div class="igw-row">';
        // Server Info
        echo '<div class="igw-col">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator igw-status-online"></span>Server Information</h2></div>';
        echo '<div class="igw-card-body">';
        
        echo '<div class="igw-metric">';
        echo '<strong>Server IP</strong>';
        echo '<div class="igw-metric-value">';
        echo esc_html(filter_var(wp_unslash($_SERVER['SERVER_ADDR'] ?? ''), FILTER_VALIDATE_IP) ?: 'N/A');
        echo '</div></div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>PHP Version</strong>';
        echo '<div class="igw-metric-value">' . esc_html(phpversion()) . '</div></div>';
        
        global $wp_version;
        echo '<div class="igw-metric">';
        echo '<strong>WordPress Version</strong>';
        echo '<div class="igw-metric-value">' . esc_html($wp_version) . '</div></div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>Memory Limit</strong>';
        echo '<div class="igw-metric-value">' . esc_html(size_format(wp_convert_hr_to_bytes(ini_get('memory_limit')))) . '</div></div>';
        
        echo '</div></div></div>';

        // Memory Usage Card
        echo '<div class="igw-col">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator igw-status-online"></span>Memory Usage</h2></div>';
        echo '<div class="igw-card-body">';
        
        echo '<div class="igw-metric">';
        echo '<strong>WP Memory Usage</strong>';
        echo '<div class="igw-metric-value">' . esc_html($this->total_memory_usaged) . ' of ' . esc_html($this->wp_memory_limit);
        
        $wp_badge_class = 'igw-badge-';
        if ($this->wp_memory_usage_percent > 90) {
            $wp_badge_class .= 'high';
            echo '<span class="igw-badge ' . $wp_badge_class . '">CRITICAL</span>';
        } elseif ($this->wp_memory_usage_percent > 70) {
            $wp_badge_class .= 'medium';
            echo '<span class="igw-badge ' . $wp_badge_class . '">WARNING</span>';
        } else {
            $wp_badge_class .= 'low';
            echo '<span class="igw-badge ' . $wp_badge_class . '">OK</span>';
        }
        
        echo '</div>';
        echo '<div class="igw-progress-bar">';
        echo '<div class="igw-progress-fill" style="width: ' . esc_attr($this->wp_memory_usage_percent) . '%"></div>';
        echo '</div>';
        echo '<div class="igw-metric-value" style="text-align: right; font-size: 0.9em;">' . esc_html($this->wp_memory_usage_percent) . '%</div>';
        echo '</div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>PHP Memory Usage</strong>';
        echo '<div class="igw-metric-value">' . esc_html($this->total_memory_usaged) . ' of ' . esc_html($this->php_memory_limit) . '</div>';
        echo '<div class="igw-progress-bar">';
        echo '<div class="igw-progress-fill" style="width: ' . esc_attr($this->php_memory_usage_percent) . '%"></div>';
        echo '</div>';
        echo '<div class="igw-metric-value" style="text-align: right; font-size: 0.9em;">' . esc_html($this->php_memory_usage_percent) . '%</div>';
        echo '</div>';
        
        echo '</div></div></div>';
        echo '</div>';

        // Second Row - Active Plugins
        echo '<div class="igw-row">';
        echo '<div class="igw-col">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator igw-status-online"></span>Active Plugins (' . count(get_option('active_plugins')) . ')</h2></div>';
        echo '<div class="igw-card-body">';
        
        $active_plugins = get_option('active_plugins');
        if (!empty($active_plugins)) {
            echo '<table class="igw-table">';
            echo '<thead><tr><th>Plugin Name</th><th>Status</th><th>Memory</th></tr></thead>';
            echo '<tbody>';
            
            foreach ($active_plugins as $plugin) {
                $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
                $plugin_memory = memory_get_usage(true);
                
                echo '<tr>';
                echo '<td><strong>' . esc_html($plugin_data['Name']) . '</strong><br>';
                echo '<small style="color: rgba(255,255,255,0.6);">' . esc_html($plugin_data['Version']) . '</small></td>';
                echo '<td><span class="igw-badge igw-badge-low">ACTIVE</span></td>';
                echo '<td>' . esc_html(size_format($plugin_memory)) . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
        } else {
            echo '<p style="text-align: center; color: rgba(255,255,255,0.6);">No active plugins found.</p>';
        }
        
        echo '</div></div></div>';
        echo '</div>';

        // Third Row - Theme & Database
        echo '<div class="igw-row">';
        
        echo '<div class="igw-col">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator igw-status-online"></span>Active Theme</h2></div>';
        echo '<div class="igw-card-body">';
        
        $active_theme = wp_get_theme();
        echo '<div class="igw-metric">';
        echo '<strong>Theme Name</strong>';
        echo '<div class="igw-metric-value">' . esc_html($active_theme->get('Name')) . '</div></div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>Theme Version</strong>';
        echo '<div class="igw-metric-value">' . esc_html($active_theme->get('Version')) . '</div></div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>Author</strong>';
        echo '<div class="igw-metric-value">' . esc_html($active_theme->get('Author')) . '</div></div>';
        
        echo '</div></div></div>';

        echo '<div class="igw-col">';
        echo '<div class="igw-card">';
        echo '<div class="igw-card-header"><h2><span class="igw-status-indicator igw-status-online"></span>Database Information</h2></div>';
        echo '<div class="igw-card-body">';
        
        global $wpdb;
        
        echo '<div class="igw-metric">';
        echo '<strong>Database Version</strong>';
        echo '<div class="igw-metric-value">' . esc_html($wpdb->db_version()) . '</div></div>';
        
        echo '<div class="igw-metric">';
        echo '<strong>Database Host</strong>';
        echo '<div class="igw-metric-value">' . esc_html(DB_HOST) . '</div></div>';
        
        $tables = wp_cache_get('database_tables_status', 'database');
        if (false === $tables) {
            $tables = $wpdb->get_results("SHOW TABLE STATUS");
            wp_cache_set('database_tables_status', $tables, 'database', 3600);
        }
        $total_size = 0;
        foreach ($tables as $table) {
            $total_size += $table->Data_length + $table->Index_length;
        }
        
        echo '<div class="igw-metric">';
        echo '<strong>Total Database Size</strong>';
        echo '<div class="igw-metric-value">' . esc_html(size_format($total_size)) . '</div></div>';
        
        echo '</div></div></div>';
        echo '</div>';

        echo '<div class="igw-footer">';
        echo '<p>🔧 IGW Memory & UnderConstruction v2.2 | ';
        echo '<a href="https://www.iglobalweb.com/" target="_blank">Documentation</a> | ';
        echo '<a href="https://square.link/u/93D69qT5" target="_blank">💖 Support Development</a>';
        echo '</p></div>';

        echo '</div>';
        
        echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            const progressBars = document.querySelectorAll(".igw-progress-fill");
            progressBars.forEach(bar => {
                const currentWidth = bar.style.width;
                bar.style.width = "0%";
                setTimeout(() => {
                    bar.style.width = currentWidth;
                }, 100);
            });
            
            const cards = document.querySelectorAll(".igw-card");
            cards.forEach(card => {
                card.addEventListener("mouseenter", function() {
                    this.style.transform = "translateY(-5px)";
                });
                card.addEventListener("mouseleave", function() {
                    this.style.transform = "translateY(0)";
                });
            });
        });
        </script>';
    }
}

// Instantiate the plugin
$igw_memory = new IGW_Memory_Plugin();

// Get memory values for footer
$memory_values = $igw_memory->get_memory_values();
$igw_wp_memory_limit = $memory_values['wp_memory_limit'];
$igw_php_memory_limit = $memory_values['php_memory_limit'];
$igw_total_memory_usaged = $memory_values['total_memory_usaged'];
$igw_wp_memory_usage_percent = $memory_values['wp_memory_usage_percent'];
$igw_php_memory_usage_percent = $memory_values['php_memory_usage_percent'];

function igw_memory_usage_summary() {
    global $igw_total_memory_usaged, $igw_wp_memory_limit, $igw_wp_memory_usage_percent, $igw_php_memory_limit, $igw_php_memory_usage_percent;
    
    $dashboard_url = admin_url('admin.php?page=igw-memory');
    
    echo '<span class="igw-footer-tooltip">';
    echo '<a href="' . esc_url($dashboard_url) . '" class="igw-footer-link" title="View Detailed Memory Dashboard">Dashboard</a>';
    
    echo '<span style="margin: 0 5px;">Server IP: <b style="color: #00d4ff;">' . esc_html(filter_var(wp_unslash($_SERVER['SERVER_ADDR'] ?? ''), FILTER_VALIDATE_IP) ?: 'N/A') . '</b></span> | ';
    echo '<span style="margin: 0 5px;">PHP: <b style="color: #00d4ff;">' . esc_html(phpversion()) . '</b></span> | ';
    
    echo '<span style="margin: 0 5px;">Memory: ';
    echo '<span style="display: inline-block; width: 40px; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; margin: 0 5px; vertical-align: middle; overflow: hidden;">';
    echo '<span style="display: block; height: 100%; width: ' . esc_attr($igw_wp_memory_usage_percent) . '%; background: ';
    
    if ($igw_wp_memory_usage_percent > 90) {
        echo '#FF0000';
    } elseif ($igw_wp_memory_usage_percent > 70) {
        echo '#FF6600';
    } else {
        echo '#00d4ff';
    }
    
    echo ';"></span></span>';
    echo '<b style="margin: 0 5px;">' . esc_html($igw_wp_memory_usage_percent) . '%</b>';
    echo '</span>';
    
    echo '<span class="igw-footer-label"> | Memory Limits: </span>';
    echo '<span class="igw-footer-value"><b style="color: #00d4ff;">';
    echo esc_html($igw_total_memory_usaged) . ' / ' . esc_html($igw_wp_memory_limit);
    echo '</b></span>';
}
add_filter('admin_footer_text', 'igw_memory_usage_summary', 999);

function igw_memory_setting_links($links) {
    $dashboard_link = '<a href="' . esc_url(admin_url('admin.php?page=igw-memory')) . '" style="color: #0073aa;font-weight: 600;">Dashboard</a>';
    $donate_link = '<a href="https://square.link/u/93D69qT5" target="_blank" style="color: #00a32a;font-weight: 600;">Donate</a>';
    array_unshift($links, $dashboard_link);
    $links[] = $donate_link;
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'igw_memory_setting_links');