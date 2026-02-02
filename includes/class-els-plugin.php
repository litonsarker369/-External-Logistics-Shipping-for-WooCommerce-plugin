<?php
/**
 * Main Plugin Class for External Logistics Shipping
 *
 * @package ExternalLogisticsShipping
 * @author Liton Sarker
 * @copyright 2025 Liton Sarker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ELS_Plugin {

    public function __construct() {
        add_action( 'plugins_loaded', array( $this, 'init' ) );
    }

    public function init() {
        // Wait for WooCommerce to be fully loaded
        if ( ! did_action( 'woocommerce_loaded' ) ) {
            add_action( 'woocommerce_loaded', array( $this, 'woocommerce_loaded' ) );
            return;
        }
        
        $this->woocommerce_loaded();
    }
    
    public function woocommerce_loaded() {
        $this->define_constants();
        $this->includes();
        $this->init_hooks();
    }

    private function define_constants() {
        define( 'ELS_PLUGIN_DIR', plugin_dir_path( dirname( __FILE__ ) ) );
        define( 'ELS_PLUGIN_URL', plugin_dir_url( dirname( __FILE__ ) ) );
    }

    private function includes() {
        require_once __DIR__ . '/class-els-database.php';
        require_once __DIR__ . '/class-els-api-service.php';
        require_once __DIR__ . '/class-els-shipping-method.php';
        require_once __DIR__ . '/class-els-admin-dashboard.php';
        require_once __DIR__ . '/class-els-webhook-handler.php';
    }

    private function init_hooks() {
        add_filter( 'woocommerce_shipping_methods', array( $this, 'add_shipping_method' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        
        if ( is_admin() ) {
            new ELS_Admin_Dashboard();
        }
        
        new ELS_Webhook_Handler();
    }

    public function add_shipping_method( $methods ) {
        $methods['external_logistics_shipping'] = 'ELS_Shipping_Method';
        return $methods;
    }

    public function init_textdomain() {
        // WordPress 4.6+ automatically loads translations for plugins hosted on wordpress.org
        // Manual loading is no longer required and is discouraged
    }

    public function register_settings() {
        register_setting( 
            'els_settings', 
            'els_api_key',
            array(
                'sanitize_callback' => 'sanitize_text_field',
                'type' => 'string',
                'description' => 'External Logistics API Key'
            )
        );
        register_setting( 
            'els_settings', 
            'els_api_secret',
            array(
                'sanitize_callback' => 'sanitize_text_field',
                'type' => 'string',
                'description' => 'External Logistics API Secret'
            )
        );
        register_setting( 
            'els_settings', 
            'els_api_endpoint',
            array(
                'sanitize_callback' => 'esc_url_raw',
                'type' => 'string',
                'description' => 'External Logistics API Endpoint'
            )
        );
        register_setting( 
            'els_settings', 
            'els_webhook_secret',
            array(
                'sanitize_callback' => 'sanitize_text_field',
                'type' => 'string',
                'description' => 'External Logistics Webhook Secret'
            )
        );
    }
}