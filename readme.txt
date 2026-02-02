=== External Logistics Shipping for WooCommerce ===
Contributors: litonsarker
Tags: woocommerce, shipping, logistics, tracking, orders, management
Requires at least: 5.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce shipping integration for external logistics providers with real-time tracking, shipment management, and webhook-based status updates.

== Description ==

External Logistics Shipping for WooCommerce connects your WooCommerce store with external logistics providers to manage the complete shipment lifecycle directly from the WordPress admin area.

The plugin provides a dedicated shipment dashboard, real-time status synchronization using webhooks, and secure API communication for booking, tracking, and managing deliveries.

All shipment actions are handled through an external logistics API while keeping WooCommerce order data synchronized and up to date.

### Key Features

* Complete shipment lifecycle management
* Dedicated admin dashboard with shipment status grouping
* Real-time shipment status updates via webhooks
* Secure API-based communication with logistics providers
* Shipping label generation and printing
* Live shipment tracking information
* NDR (Non-Delivery Report) handling with reattempt options
* Multi-courier support (API-based)
* Translation-ready and multisite compatible
* Mobile-responsive admin interface

### Shipment Workflow

* **New Orders**: Fetch courier options, pricing, and ETA, then book shipments
* **Booked**: Print labels, track shipment progress, or cancel shipments
* **In Transit**: Monitor shipment tracking updates
* **NDR / Undelivered**: Request reattempts and update delivery details
* **Delivered / RTO / Returned**: View final shipment status and history

### Data & Privacy

This plugin communicates with external logistics APIs to process shipments and retrieve tracking updates. Only the data required for shipment processing is transmitted. No customer data is shared beyond what is necessary for logistics operations.

The plugin creates custom database tables for shipment tracking using WordPress database APIs.

== Installation ==

1. Upload the `external-logistics-shipping` folder to `/wp-content/plugins/`
2. Activate the plugin from the WordPress Plugins menu
3. Go to **WooCommerce → Logistics Orders → Settings**
4. Enter your API credentials
5. Configure webhook endpoints with your logistics provider

== Frequently Asked Questions ==

= Does this plugin work with all logistics providers? =

The plugin is compatible with logistics providers that offer REST APIs and webhook support. API credentials and endpoints must be configured according to the provider’s documentation.

= Does the plugin support real-time tracking? =

Yes. Shipment statuses are updated automatically through webhooks and can also be retrieved using manual API requests.

= Can shipping labels be printed from WordPress? =

Yes. Shipping labels can be generated and printed directly from the WooCommerce admin interface when supported by the logistics provider.

= How are failed deliveries handled? =

The plugin supports NDR (Non-Delivery Report) handling, including reattempt requests and delivery detail updates.

= Is this plugin free? =

Yes. This plugin is completely free and licensed under GPL v2 or later.

== Screenshots ==

1. Shipment dashboard grouped by shipment status
2. API and webhook settings screen
3. Courier selection and booking interface
4. Shipment tracking details view
5. Shipping label generation screen
6. NDR handling and reattempt options

== Changelog ==

= 1.0.0 =
* Initial public release
* Shipment booking and management via external logistics API
* Webhook-based shipment status synchronization
* Admin dashboard for shipment monitoring
* Shipping label generation
* Tracking and event history
* NDR handling with reattempt functionality
* Translation-ready architecture

== Upgrade Notice ==

= 1.0.0 =
Initial release.

== Support ==

Support is provided through the WordPress.org support forums.

== License ==

This plugin is licensed under the GNU General Public License v2.0 or later.
