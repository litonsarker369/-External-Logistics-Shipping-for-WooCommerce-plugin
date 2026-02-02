<?php
/**
 * WooCommerce Shipping Method for Custom Logistics
 *
 * @package CustomLogisticsShipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Ensure WooCommerce is fully loaded
if ( ! did_action( 'woocommerce_loaded' ) || ! class_exists( 'WC_Shipping_Method' ) ) {
    return;
}

class CLS_Shipping_Method extends WC_Shipping_Method {

    public $api_service;

    public function __construct( $instance_id = 0 ) {
        $this->id                 = 'custom_logistics_shipping';
        $this->instance_id        = $instance_id;
        $this->method_title       = __( 'Custom Logistics Shipping', 'custom-logistics-shipping' );
        $this->method_description = __( 'Shipping through external logistics API with real-time tracking', 'custom-logistics-shipping' );
        
        $this->supports = array(
            'shipping-zones',
            'instance-settings',
            'instance-settings-modal',
        );

        $this->init();
    }

    public function init() {
        $this->init_form_fields();
        $this->init_settings();
        
        $this->enabled  = $this->get_option( 'enabled' );
        $this->title    = $this->get_option( 'title' );
        
        $this->api_service = new CLS_API_Service();
        
        add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    public function init_form_fields() {
        $this->instance_form_fields = array(
            'enabled' => array(
                'title'   => __( 'Enable', 'custom-logistics-shipping' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable this shipping method', 'custom-logistics-shipping' ),
                'default' => 'yes',
            ),
            'title' => array(
                'title'       => __( 'Title', 'custom-logistics-shipping' ),
                'type'        => 'text',
                'description' => __( 'This controls the title which the user sees during checkout.', 'custom-logistics-shipping' ),
                'default'     => __( 'Custom Logistics', 'custom-logistics-shipping' ),
                'desc_tip'    => true,
            ),
            'free_shipping_threshold' => array(
                'title'       => __( 'Free Shipping Threshold', 'custom-logistics-shipping' ),
                'type'        => 'price',
                'description' => __( 'Set a minimum order amount for free shipping. Leave empty to disable.', 'custom-logistics-shipping' ),
                'default'     => '',
                'desc_tip'    => true,
            ),
            'show_estimated_delivery' => array(
                'title'       => __( 'Show Estimated Delivery', 'custom-logistics-shipping' ),
                'type'        => 'checkbox',
                'label'       => __( 'Show estimated delivery date to customers', 'custom-logistics-shipping' ),
                'default'     => 'yes',
            ),
        );
    }

    public function calculate_shipping( $package = array() ) {
        if ( ! $this->api_service->is_configured() ) {
            return;
        }

        $rate = array(
            'id'      => $this->id,
            'label'   => $this->title,
            'cost'    => 0,
            'package' => $package,
        );

        $cart_total = WC()->cart->get_subtotal();
        $free_threshold = $this->get_option( 'free_shipping_threshold' );
        
        if ( $free_threshold && $cart_total >= $free_threshold ) {
            $rate['cost'] = 0;
            $rate['label'] .= ' ' . __( '(Free)', 'custom-logistics-shipping' );
        } else {
            $estimated_cost = $this->get_estimated_cost( $package );
            $rate['cost'] = $estimated_cost;
        }

        $this->add_rate( $rate );
    }

    private function get_estimated_cost( $package ) {
        $mock_order = new WC_Order();
        $mock_order->set_shipping_address_1( $package['destination']['address_1'] );
        $mock_order->set_shipping_address_2( $package['destination']['address_2'] );
        $mock_order->set_shipping_city( $package['destination']['city'] );
        $mock_order->set_shipping_state( $package['destination']['state'] );
        $mock_order->set_shipping_postcode( $package['destination']['postcode'] );
        $mock_order->set_shipping_country( $package['destination']['country'] );

        $options = $this->api_service->get_courier_options( $mock_order );
        
        if ( is_wp_error( $options ) || empty( $options['couriers'] ) ) {
            return 10.00;
        }

        return min( wp_list_pluck( $options['couriers'], 'price' ) );
    }

    public function is_available( $package ) {
        if ( ! $this->enabled ) {
            return false;
        }

        if ( ! $this->api_service->is_configured() ) {
            return false;
        }

        return apply_filters( 'woocommerce_shipping_' . $this->id . '_is_available', true, $package, $this );
    }

    public function get_available_couriers( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return array();
        }

        $response = $this->api_service->get_courier_options( $order );
        
        if ( is_wp_error( $response ) || empty( $response['couriers'] ) ) {
            return array();
        }

        return $response['couriers'];
    }

    public function book_shipment( $order_id, $courier_id ) {
        $response = $this->api_service->book_shipment( $order_id, $courier_id );
        
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        if ( ! empty( $response['shipment_id'] ) ) {
            CLS_Database::create_shipment(
                $order_id,
                $response['shipment_id'],
                $response['courier_name'],
                $response['tracking_number'] ?? '',
                'booked'
            );

            CLS_Database::log_shipment_event(
                $response['shipment_id'],
                'shipment_booked',
                $response
            );

            do_action( 'cls_shipment_booked', $order_id, $response );
        }

        return $response;
    }

    public function cancel_shipment( $order_id ) {
        $shipment = CLS_Database::get_shipment_by_order( $order_id );
        
        if ( ! $shipment ) {
            return new WP_Error( 'shipment_not_found', 'No shipment found for this order' );
        }

        $response = $this->api_service->cancel_shipment( $shipment->shipment_id );
        
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        CLS_Database::update_shipment_status( $shipment->shipment_id, 'cancelled' );
        CLS_Database::log_shipment_event( $shipment->shipment_id, 'shipment_cancelled', $response );

        do_action( 'cls_shipment_cancelled', $order_id, $shipment->shipment_id );

        return $response;
    }

    public function get_shipping_label( $order_id ) {
        $shipment = CLS_Database::get_shipment_by_order( $order_id );
        
        if ( ! $shipment ) {
            return new WP_Error( 'shipment_not_found', 'No shipment found for this order' );
        }

        return $this->api_service->get_shipping_label( $shipment->shipment_id );
    }

    public function get_tracking_info( $order_id ) {
        $shipment = CLS_Database::get_shipment_by_order( $order_id );
        
        if ( ! $shipment ) {
            return new WP_Error( 'shipment_not_found', 'No shipment found for this order' );
        }

        return $this->api_service->get_tracking_info( $shipment->shipment_id );
    }
}