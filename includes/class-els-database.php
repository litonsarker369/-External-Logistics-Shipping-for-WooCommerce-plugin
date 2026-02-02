<?php
/**
 * Database handler for External Logistics Shipping
 *
 * @package ExternalLogisticsShipping
 * @author Liton Sarker
 * @copyright 2025 Liton Sarker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ELS_Database {

    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = array();

        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}els_shipments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned NOT NULL,
            shipment_id varchar(100) NOT NULL,
            tracking_number varchar(100),
            courier varchar(100),
            status varchar(50) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            shipment_data longtext,
            PRIMARY KEY (id),
            UNIQUE KEY shipment_id (shipment_id),
            KEY order_id (order_id),
            KEY status (status)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}els_shipment_events (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            shipment_id varchar(100) NOT NULL,
            event_type varchar(50) NOT NULL,
            event_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY shipment_id (shipment_id),
            KEY event_type (event_type)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}els_courier_options (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned NOT NULL,
            courier_id varchar(100) NOT NULL,
            courier_name varchar(100) NOT NULL,
            price decimal(10,2) NOT NULL,
            eta_days int,
            service_type varchar(100),
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id)
        ) $charset_collate;";

        if ( ! function_exists( 'dbDelta' ) ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }
        dbDelta( $sql );
    }

    public static function get_shipment_by_order( $order_id ) {
        global $wpdb;
        
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}els_shipments WHERE order_id = %d",
            $order_id
        ) );
    }

    public static function get_shipment_by_shipment_id( $shipment_id ) {
        global $wpdb;
        
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}els_shipments WHERE shipment_id = %s",
            $shipment_id
        ) );
    }

    public static function get_order_id_by_shipment_id( $shipment_id ) {
        global $wpdb;
        
        return $wpdb->get_var( $wpdb->prepare(
            "SELECT order_id FROM {$wpdb->prefix}els_shipments WHERE shipment_id = %s",
            $shipment_id
        ) );
    }

    public static function create_shipment( $order_id, $shipment_id, $courier, $tracking_number = '', $status = 'new' ) {
        global $wpdb;
        
        return $wpdb->insert(
            $wpdb->prefix . 'els_shipments',
            array(
                'order_id' => $order_id,
                'shipment_id' => $shipment_id,
                'courier' => $courier,
                'tracking_number' => $tracking_number,
                'status' => $status,
                'created_at' => current_time( 'mysql' ),
                'updated_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
    }

    public static function update_shipment_status( $shipment_id, $status, $data = array() ) {
        global $wpdb;
        
        $update_data = array(
            'status' => $status,
            'updated_at' => current_time( 'mysql' ),
        );
        
        if ( ! empty( $data ) ) {
            $update_data['shipment_data'] = wp_json_encode( $data );
        }
        
        return $wpdb->update(
            $wpdb->prefix . 'els_shipments',
            $update_data,
            array( 'shipment_id' => $shipment_id ),
            array( '%s', '%s', '%s' ),
            array( '%s' )
        );
    }

    public static function get_shipments_by_status( $status = '' ) {
        global $wpdb;
        
        $sql = "SELECT s.*, p.post_title as order_title 
                FROM {$wpdb->prefix}els_shipments s
                JOIN {$wpdb->posts} p ON s.order_id = p.ID";
        
        if ( ! empty( $status ) ) {
            $sql .= $wpdb->prepare( " WHERE s.status = %s", $status );
        }
        
        $sql .= " ORDER BY s.updated_at DESC";
        
        return $wpdb->get_results( $sql );
    }

    public static function log_shipment_event( $shipment_id, $event_type, $event_data ) {
        global $wpdb;
        
        return $wpdb->insert(
            $wpdb->prefix . 'els_shipment_events',
            array(
                'shipment_id' => $shipment_id,
                'event_type' => $event_type,
                'event_data' => wp_json_encode( $event_data ),
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s' )
        );
    }

    public static function save_courier_options( $order_id, $options ) {
        global $wpdb;
        
        foreach ( $options as $option ) {
            $wpdb->insert(
                $wpdb->prefix . 'els_courier_options',
                array(
                    'order_id' => $order_id,
                    'courier_id' => $option['id'],
                    'courier_name' => $option['name'],
                    'price' => $option['price'],
                    'eta_days' => isset( $option['eta_days'] ) ? $option['eta_days'] : null,
                    'service_type' => isset( $option['service_type'] ) ? $option['service_type'] : '',
                ),
                array( '%d', '%s', '%s', '%f', '%d', '%s' )
            );
        }
    }
}