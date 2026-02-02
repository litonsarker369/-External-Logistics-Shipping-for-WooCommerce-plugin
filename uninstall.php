<?php
/**
 * Uninstall procedure for External Logistics Shipping for WooCommerce
 *
 * @package ExternalLogisticsShipping
 * @author Liton Sarker
 * @copyright 2025 Liton Sarker (nfagency369@gmail.com)
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove plugin options
delete_option( 'els_api_key' );
delete_option( 'els_api_secret' );
delete_option( 'els_api_endpoint' );
delete_option( 'els_webhook_secret' );

// Remove database tables
global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}els_shipments" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}els_shipment_events" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}els_courier_options" );

// Clear any cached data
wp_cache_flush();