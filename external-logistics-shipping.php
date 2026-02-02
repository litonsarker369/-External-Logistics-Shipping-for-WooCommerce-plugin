<?php
/**
 * Plugin Name: External Logistics Shipping for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/external-logistics-shipping-woocommerce/
 * Description: Complete WooCommerce shipping solution for external logistics providers with real-time tracking, order management, and webhook integration.
 * Version: 1.0.0
 * Author: Liton Sarker
 * Author URI: https://profiles.wordpress.org/litonsarker/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: external-logistics-shipping-for-woocommerce
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.8
 * Requires at least: 5.2
 * Tested up to: 6.9
 * Requires PHP: 7.4
 *
 * @package ExternalLogisticsShipping
 *
 * Copyright 2025 Liton Sarker (email: nfagency369@gmail.com)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ELS_VERSION', '1.0.0' );

function els_external_logistics_shipping() {
    static $plugin = null;
    
    if ( null === $plugin ) {
        require_once __DIR__ . '/includes/class-els-plugin.php';
        $plugin = new ELS_Plugin();
    }
    
    return $plugin;
}

// Initialize plugin
els_external_logistics_shipping();

// Activation hook
register_activation_hook( __FILE__, function() {
    require_once __DIR__ . '/includes/class-els-database.php';
    ELS_Database::create_tables();
    flush_rewrite_rules();
} );

// Deactivation hook
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
} );

// Deactivation hook
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
} );