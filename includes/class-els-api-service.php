<?php
/**
 * API Service for Custom Logistics Shipping
 *
 * @package CustomLogisticsShipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CLS_API_Service {

    private $api_key;
    private $api_secret;
    private $api_endpoint;
    private $timeout = 30;

    public function __construct() {
        $this->api_key = get_option( 'els_api_key' );
        $this->api_secret = get_option( 'els_api_secret' );
        $this->api_endpoint = get_option( 'els_api_endpoint', 'https://api.logistics-provider.com/v1' );
    }

    public function is_configured() {
        return ! empty( $this->api_key ) && ! empty( $this->api_secret );
    }

    private function get_auth_headers() {
        $timestamp = time();
        $signature = hash_hmac( 'sha256', $this->api_key . $timestamp, $this->api_secret );
        
        return array(
            'X-API-Key' => $this->api_key,
            'X-Timestamp' => $timestamp,
            'X-Signature' => $signature,
            'Content-Type' => 'application/json',
        );
    }

    private function make_request( $method, $endpoint, $data = array() ) {
        if ( ! $this->is_configured() ) {
            return new WP_Error( 'api_not_configured', 'API credentials not configured' );
        }

        $url = rtrim( $this->api_endpoint, '/' ) . '/' . ltrim( $endpoint, '/' );
        
        $args = array(
            'method' => $method,
            'headers' => $this->get_auth_headers(),
            'timeout' => $this->timeout,
        );

        if ( in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) && ! empty( $data ) ) {
            $args['body'] = wp_json_encode( $data );
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        
        if ( 200 !== $response_code ) {
            return new WP_Error( 
                'api_error', 
                sprintf( 'API error: %d %s', $response_code, $response_body ),
                array( 'status_code' => $response_code )
            );
        }

        $data = json_decode( $response_body, true );
        if ( null === $data ) {
            return new WP_Error( 'invalid_response', 'Invalid JSON response from API' );
        }

        return $data;
    }

    public function get_courier_options( $order ) {
        $data = array(
            'origin' => array(
                'address' => $this->get_origin_address(),
                'contact' => $this->get_origin_contact(),
            ),
            'destination' => array(
                'address' => $order->get_address( 'shipping' ),
                'contact' => array(
                    'name' => $order->get_formatted_shipping_full_name(),
                    'phone' => $order->get_billing_phone(),
                    'email' => $order->get_billing_email(),
                ),
            ),
            'packages' => $this->get_package_data( $order ),
            'dimensions_unit' => get_option( 'woocommerce_dimension_unit', 'cm' ),
            'weight_unit' => get_option( 'woocommerce_weight_unit', 'kg' ),
        );

        return $this->make_request( 'POST', '/shipping/couriers', $data );
    }

    public function book_shipment( $order_id, $courier_id, $pickup_date = null ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return new WP_Error( 'invalid_order', 'Order not found' );
        }

        $data = array(
            'order_id' => $order_id,
            'courier_id' => $courier_id,
            'origin' => array(
                'address' => $this->get_origin_address(),
                'contact' => $this->get_origin_contact(),
            ),
            'destination' => array(
                'address' => $order->get_address( 'shipping' ),
                'contact' => array(
                    'name' => $order->get_formatted_shipping_full_name(),
                    'phone' => $order->get_billing_phone(),
                    'email' => $order->get_billing_email(),
                ),
            ),
            'packages' => $this->get_package_data( $order ),
            'pickup_date' => $pickup_date,
        );

        return $this->make_request( 'POST', '/shipping/book', $data );
    }

    public function cancel_shipment( $shipment_id ) {
        return $this->make_request( 'POST', "/shipping/{$shipment_id}/cancel" );
    }

    public function get_tracking_info( $shipment_id ) {
        return $this->make_request( 'GET', "/tracking/{$shipment_id}" );
    }

    public function get_shipping_label( $shipment_id ) {
        $response = $this->make_request( 'GET', "/shipping/{$shipment_id}/label" );
        
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        if ( isset( $response['label_url'] ) ) {
            return $response['label_url'];
        }

        if ( isset( $response['label_data'] ) ) {
            return $response['label_data'];
        }

        return new WP_Error( 'label_not_found', 'Shipping label not found' );
    }

    public function request_reattempt( $shipment_id, $new_delivery_date = null, $special_instructions = '' ) {
        $data = array();
        
        if ( $new_delivery_date ) {
            $data['new_delivery_date'] = $new_delivery_date;
        }
        
        if ( $special_instructions ) {
            $data['special_instructions'] = $special_instructions;
        }

        return $this->make_request( 'POST', "/shipping/{$shipment_id}/reattempt", $data );
    }

    public function update_delivery_address( $shipment_id, $new_address ) {
        return $this->make_request( 'POST', "/shipping/{$shipment_id}/update-address", $new_address );
    }

    private function get_origin_address() {
        return array(
            'address1' => get_option( 'woocommerce_store_address' ),
            'address2' => get_option( 'woocommerce_store_address_2' ),
            'city' => get_option( 'woocommerce_store_city' ),
            'state' => get_option( 'woocommerce_store_state' ),
            'postcode' => get_option( 'woocommerce_store_postcode' ),
            'country' => get_option( 'woocommerce_default_country' ),
        );
    }

    private function get_origin_contact() {
        return array(
            'name' => get_option( 'blogname' ),
            'phone' => get_option( 'woocommerce_store_phone', '' ),
            'email' => get_option( 'admin_email' ),
        );
    }

    private function get_package_data( $order ) {
        $packages = array();
        $weight = 0;
        $dimensions = array( 0, 0, 0 );

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) {
                continue;
            }

            $item_weight = $product->get_weight() ? $product->get_weight() * $item->get_quantity() : 0;
            $weight += $item_weight;

            if ( $product->has_dimensions() ) {
                $product_dims = array(
                    $product->get_length(),
                    $product->get_width(),
                    $product->get_height(),
                );
                
                for ( $i = 0; $i < 3; $i++ ) {
                    $dimensions[ $i ] += $product_dims[ $i ] * $item->get_quantity();
                }
            }
        }

        $packages[] = array(
            'weight' => $weight ?: 1,
            'length' => $dimensions[0] ?: 10,
            'width' => $dimensions[1] ?: 10,
            'height' => $dimensions[2] ?: 10,
            'description' => sprintf( 'Order #%s', $order->get_id() ),
        );

        return $packages;
    }

    public function test_connection() {
        return $this->make_request( 'GET', '/health' );
    }
}