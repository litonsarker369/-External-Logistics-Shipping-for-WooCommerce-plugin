<?php
/**
 * Admin Dashboard for Custom Logistics Shipping
 *
 * @package CustomLogisticsShipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Ensure WooCommerce is fully loaded
if ( ! did_action( 'woocommerce_loaded' ) ) {
    return;
}

class CLS_Admin_Dashboard {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_ajax_cls_book_shipment', array( $this, 'ajax_book_shipment' ) );
        add_action( 'wp_ajax_cls_cancel_shipment', array( $this, 'ajax_cancel_shipment' ) );
        add_action( 'wp_ajax_cls_get_tracking', array( $this, 'ajax_get_tracking' ) );
        add_action( 'wp_ajax_cls_print_label', array( $this, 'ajax_print_label' ) );
        add_action( 'wp_ajax_cls_get_courier_options', array( $this, 'ajax_get_courier_options' ) );
        add_action( 'wp_ajax_cls_request_reattempt', array( $this, 'ajax_request_reattempt' ) );
        add_action( 'wp_ajax_cls_test_connection', array( $this, 'ajax_test_connection' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            __( 'Logistics Orders', 'custom-logistics-shipping' ),
            __( 'Logistics Orders', 'custom-logistics-shipping' ),
            'manage_woocommerce',
            'cls-orders',
            array( $this, 'render_orders_page' ),
            'dashicons-archive',
            56
        );

        add_submenu_page(
            'cls-orders',
            __( 'Settings', 'custom-logistics-shipping' ),
            __( 'Settings', 'custom-logistics-shipping' ),
            'manage_woocommerce',
            'cls-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function enqueue_scripts( $hook ) {
        if ( strpos( $hook, 'cls-' ) !== false ) {
            wp_enqueue_style( 'cls-admin-style', CLS_PLUGIN_URL . 'assets/css/admin.css', array(), CLS_VERSION );
            wp_enqueue_script( 'cls-admin-script', CLS_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), CLS_VERSION, true );
            
            wp_localize_script( 'cls-admin-script', 'CLS_Ajax', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'cls_ajax_nonce' ),
            ) );
        }
    }

    public function render_orders_page() {
        $current_status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';
        
        $statuses = array(
            'all' => __( 'All Orders', 'custom-logistics-shipping' ),
            'new' => __( 'New Orders', 'custom-logistics-shipping' ),
            'booked' => __( 'Booked Shipments', 'custom-logistics-shipping' ),
            'in_transit' => __( 'In Transit', 'custom-logistics-shipping' ),
            'ndr' => __( 'NDR/Undelivered', 'custom-logistics-shipping' ),
            'delivered' => __( 'Delivered', 'custom-logistics-shipping' ),
            'rto' => __( 'RTO', 'custom-logistics-shipping' ),
            'returned' => __( 'Returned', 'custom-logistics-shipping' ),
            'cancelled' => __( 'Cancelled', 'custom-logistics-shipping' ),
        );

        $shipments = CLS_Database::get_shipments_by_status( 'all' === $current_status ? '' : $current_status );
        
        include CLS_PLUGIN_DIR . 'admin/templates/orders-page.php';
    }

    public function render_settings_page() {
        if ( isset( $_POST['submit'] ) ) {
            check_admin_referer( 'cls_settings_nonce' );
            
            update_option( 'cls_api_key', sanitize_text_field( $_POST['cls_api_key'] ) );
            update_option( 'cls_api_secret', sanitize_text_field( $_POST['cls_api_secret'] ) );
            update_option( 'cls_api_endpoint', esc_url_raw( $_POST['cls_api_endpoint'] ) );
            update_option( 'cls_webhook_secret', sanitize_text_field( $_POST['cls_webhook_secret'] ) );
            
            echo '<div class="notice notice-success"><p>' . __( 'Settings saved successfully!', 'custom-logistics-shipping' ) . '</p></div>';
        }

        $api_key = get_option( 'cls_api_key' );
        $api_secret = get_option( 'cls_api_secret' );
        $api_endpoint = get_option( 'cls_api_endpoint', 'https://api.logistics-provider.com/v1' );
        $webhook_secret = get_option( 'cls_webhook_secret' );
        
        include CLS_PLUGIN_DIR . 'admin/templates/settings-page.php';
    }

    public function ajax_book_shipment() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        $order_id = intval( $_POST['order_id'] );
        $courier_id = sanitize_text_field( $_POST['courier_id'] );
        
        $shipping_method = new CLS_Shipping_Method();
        $response = $shipping_method->book_shipment( $order_id, $courier_id );
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'message' => __( 'Shipment booked successfully', 'custom-logistics-shipping' ), 'data' => $response ) );
    }

    public function ajax_cancel_shipment() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        $order_id = intval( $_POST['order_id'] );
        
        $shipping_method = new CLS_Shipping_Method();
        $response = $shipping_method->cancel_shipment( $order_id );
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'message' => __( 'Shipment cancelled successfully', 'custom-logistics-shipping' ) ) );
    }

    public function ajax_get_tracking() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        $order_id = intval( $_POST['order_id'] );
        
        $shipping_method = new CLS_Shipping_Method();
        $response = $shipping_method->get_tracking_info( $order_id );
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'tracking' => $response ) );
    }

    public function ajax_print_label() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        $order_id = intval( $_POST['order_id'] );
        
        $shipping_method = new CLS_Shipping_Method();
        $response = $shipping_method->get_shipping_label( $order_id );
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'label_url' => $response ) );
    }

    public function ajax_get_courier_options() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        $order_id = intval( $_POST['order_id'] );
        
        $shipping_method = new CLS_Shipping_Method();
        $options = $shipping_method->get_available_couriers( $order_id );
        
        wp_send_json_success( array( 'couriers' => $options ) );
    }

    public function ajax_request_reattempt() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        parse_str( $_POST['form_data'], $form_data );
        $order_id = intval( $form_data['order_id'] );
        
        $shipment = CLS_Database::get_shipment_by_order( $order_id );
        if ( ! $shipment ) {
            wp_send_json_error( array( 'message' => __( 'Shipment not found', 'custom-logistics-shipping' ) ) );
        }

        $api_service = new CLS_API_Service();
        $response = $api_service->request_reattempt( $shipment->shipment_id, $form_data['new_delivery_date'] ?? null, $form_data['special_instructions'] ?? '' );
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        CLS_Database::log_shipment_event( $shipment->shipment_id, 'reattempt_requested', $response );
        
        wp_send_json_success( array( 'message' => __( 'Reattempt requested successfully', 'custom-logistics-shipping' ) ) );
    }

    public function ajax_test_connection() {
        check_ajax_referer( 'cls_ajax_nonce', 'nonce' );
        
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( __( 'Permission denied', 'custom-logistics-shipping' ) );
        }

        $api_service = new CLS_API_Service();
        $response = $api_service->test_connection();
        
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array( 'message' => $response->get_error_message() ) );
        }
        
        wp_send_json_success( array( 'message' => __( 'Connection successful', 'custom-logistics-shipping' ) ) );
    }

    public static function get_status_badge_class( $status ) {
        $classes = array(
            'new' => 'badge-new',
            'booked' => 'badge-booked',
            'in_transit' => 'badge-in-transit',
            'ndr' => 'badge-ndr',
            'delivered' => 'badge-delivered',
            'rto' => 'badge-rto',
            'returned' => 'badge-returned',
            'cancelled' => 'badge-cancelled',
        );
        
        return isset( $classes[ $status ] ) ? $classes[ $status ] : 'badge-default';
    }

    public static function get_status_label( $status ) {
        $labels = array(
            'new' => __( 'New', 'custom-logistics-shipping' ),
            'booked' => __( 'Booked', 'custom-logistics-shipping' ),
            'in_transit' => __( 'In Transit', 'custom-logistics-shipping' ),
            'ndr' => __( 'NDR/Undelivered', 'custom-logistics-shipping' ),
            'delivered' => __( 'Delivered', 'custom-logistics-shipping' ),
            'rto' => __( 'RTO', 'custom-logistics-shipping' ),
            'returned' => __( 'Returned', 'custom-logistics-shipping' ),
            'cancelled' => __( 'Cancelled', 'custom-logistics-shipping' ),
        );
        
        return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
    }

    public static function get_status_actions( $status, $order_id ) {
        $actions = array();
        
        switch ( $status ) {
            case 'new':
                $actions[] = array(
                    'action' => 'book',
                    'label' => __( 'Book Shipment', 'custom-logistics-shipping' ),
                    'class' => 'button-primary',
                );
                break;
                
            case 'booked':
                $actions[] = array(
                    'action' => 'print_label',
                    'label' => __( 'Print Label', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                $actions[] = array(
                    'action' => 'tracking',
                    'label' => __( 'Tracking', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                $actions[] = array(
                    'action' => 'cancel',
                    'label' => __( 'Cancel', 'custom-logistics-shipping' ),
                    'class' => 'button-cancel',
                );
                break;
                
            case 'in_transit':
                $actions[] = array(
                    'action' => 'tracking',
                    'label' => __( 'Tracking', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                break;
                
            case 'ndr':
                $actions[] = array(
                    'action' => 'reattempt',
                    'label' => __( 'Request Reattempt', 'custom-logistics-shipping' ),
                    'class' => 'button-primary',
                );
                $actions[] = array(
                    'action' => 'update_address',
                    'label' => __( 'Update Address', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                $actions[] = array(
                    'action' => 'tracking',
                    'label' => __( 'Tracking', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                break;
                
            case 'delivered':
            case 'rto':
            case 'returned':
                $actions[] = array(
                    'action' => 'tracking',
                    'label' => __( 'Tracking', 'custom-logistics-shipping' ),
                    'class' => 'button',
                );
                break;
        }
        
        return $actions;
    }
}