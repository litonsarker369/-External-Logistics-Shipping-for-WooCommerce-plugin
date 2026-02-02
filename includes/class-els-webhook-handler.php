<?php
/**
 * Webhook Handler for Custom Logistics Shipping
 *
 * @package CustomLogisticsShipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Ensure WooCommerce is fully loaded
if ( ! did_action( 'woocommerce_loaded' ) || ! class_exists( 'WP_REST_Request' ) ) {
    return;
}

class CLS_Webhook_Handler {

    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_webhook_endpoint' ) );
    }

    public function register_webhook_endpoint() {
        register_rest_route(
            'cls/v1',
            '/webhook',
            array(
                'methods' => 'POST',
                'callback' => array( $this, 'handle_webhook' ),
                'permission_callback' => array( $this, 'verify_webhook_signature' ),
            )
        );
    }

    public function verify_webhook_signature( WP_REST_Request $request ) {
        $webhook_secret = get_option( 'cls_webhook_secret' );
        
        if ( empty( $webhook_secret ) ) {
            return new WP_Error( 
                'webhook_not_configured', 
                'Webhook secret not configured', 
                array( 'status' => 500 ) 
            );
        }

        $signature = $request->get_header( 'X-Webhook-Signature' );
        if ( ! $signature ) {
            return new WP_Error( 
                'invalid_signature', 
                'Missing webhook signature', 
                array( 'status' => 401 ) 
            );
        }

        $payload = $request->get_body();
        $expected_signature = hash_hmac( 'sha256', $payload, $webhook_secret );

        if ( ! hash_equals( $expected_signature, $signature ) ) {
            return new WP_Error( 
                'invalid_signature', 
                'Invalid webhook signature', 
                array( 'status' => 401 ) 
            );
        }

        return true;
    }

    public function handle_webhook( WP_REST_Request $request ) {
        $data = json_decode( $request->get_body(), true );
        
        if ( ! $data || empty( $data['event_type'] ) || empty( $data['shipment_id'] ) ) {
            return new WP_Error( 
                'invalid_payload', 
                'Invalid webhook payload', 
                array( 'status' => 400 ) 
            );
        }

        $event_type = sanitize_text_field( $data['event_type'] );
        $shipment_id = sanitize_text_field( $data['shipment_id'] );

        $log_data = array(
            'webhook_data' => $data,
            'received_at' => current_time( 'mysql' ),
        );

        CLS_Database::log_shipment_event( $shipment_id, 'webhook_' . $event_type, $log_data );

        $result = $this->process_webhook_event( $event_type, $data );

        if ( is_wp_error( $result ) ) {
            return new WP_Error( 
                'webhook_processing_failed', 
                $result->get_error_message(), 
                array( 'status' => 500 ) 
            );
        }

        return array( 
            'status' => 'success', 
            'message' => 'Webhook processed successfully' 
        );
    }

    private function process_webhook_event( $event_type, $data ) {
        $shipment_id = $data['shipment_id'];
        
        $shipment = CLS_Database::get_shipment_by_shipment_id( $shipment_id );
        if ( ! $shipment ) {
            return new WP_Error( 'shipment_not_found', 'Shipment not found' );
        }

        $order = wc_get_order( $shipment->order_id );
        if ( ! $order ) {
            return new WP_Error( 'order_not_found', 'Order not found' );
        }

        switch ( $event_type ) {
            case 'shipment_booked':
                return $this->handle_shipment_booked( $shipment_id, $data );
                
            case 'shipment_cancelled':
                return $this->handle_shipment_cancelled( $shipment_id, $data );
                
            case 'in_transit':
                return $this->handle_in_transit( $shipment_id, $data );
                
            case 'out_for_delivery':
                return $this->handle_out_for_delivery( $shipment_id, $data );
                
            case 'delivered':
                return $this->handle_delivered( $shipment_id, $data );
                
            case 'ndr':
                return $this->handle_ndr( $shipment_id, $data );
                
            case 'rto':
                return $this->handle_rto( $shipment_id, $data );
                
            case 'returned':
                return $this->handle_returned( $shipment_id, $data );
                
            case 'tracking_update':
                return $this->handle_tracking_update( $shipment_id, $data );
                
            default:
                return new WP_Error( 'unknown_event', 'Unknown webhook event type' );
        }
    }

    private function handle_shipment_booked( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'booked', $data );
        
        if ( ! empty( $data['tracking_number'] ) ) {
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'cls_shipments',
                array( 'tracking_number' => $data['tracking_number'] ),
                array( 'shipment_id' => $shipment_id ),
                array( '%s' ),
                array( '%s' )
            );
        }

        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->add_order_note( 
                sprintf( 
                    __( 'Shipment booked successfully. Tracking: %s', 'custom-logistics-shipping' ),
                    $data['tracking_number'] ?? $shipment_id
                ) 
            );
        }

        do_action( 'cls_webhook_shipment_booked', $shipment_id, $data );
        
        return true;
    }

    private function handle_shipment_cancelled( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'cancelled', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->add_order_note( __( 'Shipment cancelled via logistics provider', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_shipment_cancelled', $shipment_id, $data );
        
        return true;
    }

    private function handle_in_transit( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'in_transit', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->add_order_note( __( 'Shipment is now in transit', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_in_transit', $shipment_id, $data );
        
        return true;
    }

    private function handle_out_for_delivery( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'out_for_delivery', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->add_order_note( __( 'Shipment is out for delivery', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_out_for_delivery', $shipment_id, $data );
        
        return true;
    }

    private function handle_delivered( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'delivered', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->update_status( 'completed' );
            $order->add_order_note( __( 'Shipment delivered successfully', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_delivered', $shipment_id, $data );
        
        return true;
    }

    private function handle_ndr( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'ndr', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->add_order_note( 
                sprintf( 
                    __( 'NDR/Undelivered: %s', 'custom-logistics-shipping' ),
                    $data['reason'] ?? 'Reason not specified'
                ) 
            );
        }

        do_action( 'cls_webhook_ndr', $shipment_id, $data );
        
        return true;
    }

    private function handle_rto( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'rto', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->update_status( 'failed' );
            $order->add_order_note( __( 'Shipment returned to origin (RTO)', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_rto', $shipment_id, $data );
        
        return true;
    }

    private function handle_returned( $shipment_id, $data ) {
        CLS_Database::update_shipment_status( $shipment_id, 'returned', $data );
        
        $order = wc_get_order( CLS_Database::get_order_id_by_shipment_id( $shipment_id ) );
        if ( $order ) {
            $order->update_status( 'refunded' );
            $order->add_order_note( __( 'Shipment returned to sender', 'custom-logistics-shipping' ) );
        }

        do_action( 'cls_webhook_returned', $shipment_id, $data );
        
        return true;
    }

    private function handle_tracking_update( $shipment_id, $data ) {
        if ( ! empty( $data['status'] ) ) {
            CLS_Database::update_shipment_status( $shipment_id, $data['status'], $data );
        }

        do_action( 'cls_webhook_tracking_update', $shipment_id, $data );
        
        return true;
    }
}