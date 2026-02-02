# Custom Logistics Shipping for WooCommerce

A comprehensive WooCommerce shipping plugin that manages shipment lifecycles through an external logistics API with real-time status synchronization.

## Features

### Order Management Dashboard
- **Dedicated Orders Page**: Groups orders by shipment status (New, Booked, In Transit, Delivered, etc.)
- **Real-time Status Updates**: Live order status tracking via webhooks
- **Action-based Interface**: Context-sensitive actions based on current shipment status

### Shipment Lifecycle Management

#### New Orders
- Fetch available courier options with pricing and ETA
- Select courier and book pickup via external API
- Automatic status synchronization

#### Booked Shipments  
- Print shipping labels directly from admin
- View detailed tracking information
- Cancel shipments when needed
- Access courier tracking links

#### In Transit
- Real-time tracking and status updates
- View delivery progress and checkpoints

#### NDR / Undelivered
- Request delivery reattempts
- Update delivery address and schedule
- Special instruction handling

#### Final Statuses (Delivered / RTO / Returned)
- Read-only status display
- Complete tracking history
- Automatic order status updates

### Technical Features
- **Secure API Integration**: HMAC-based authentication with configurable secrets
- **Webhook System**: Real-time status updates with signature validation
- **Database Tracking**: Comprehensive shipment and event logging
- **WordPress Standards**: Follows coding standards and security best practices
- **Modular Architecture**: Clean, extensible codebase

## Installation

1. Upload the plugin files to `/wp-content/plugins/custom-logistics-shipping/`
2. Activate the plugin through the WordPress admin interface
3. Configure your logistics API credentials in **Logistics Orders → Settings**
4. Set up the webhook URL in your logistics provider dashboard

## Configuration

### API Settings
- **API Key**: Your logistics provider API key
- **API Secret**: Secret for HMAC signature generation  
- **API Endpoint**: Base URL for the logistics API
- **Webhook Secret**: Secret for validating incoming webhooks

### Webhook Configuration
Configure this webhook URL in your logistics provider:
```
https://yoursite.com/wp-json/cls/v1/webhook
```

## Usage

### Setting Up Shipping Zones
1. Go to **WooCommerce → Settings → Shipping**
2. Add a new shipping zone or edit existing
3. Add "Custom Logistics Shipping" method
4. Configure method settings (free shipping thresholds, etc.)

### Managing Orders
1. Navigate to **Logistics Orders** in WordPress admin
2. View orders grouped by shipment status
3. Use action buttons to book shipments, print labels, or manage exceptions
4. Real-time status updates will automatically sync via webhooks

### Order Processing Workflow
1. **New Order**: Appears in "New Orders" - click "Book Shipment"
2. **Courier Selection**: Choose from available options with pricing/ETA
3. **Shipment Booked**: Print label, track progress, cancel if needed
4. **In Transit**: Monitor real-time tracking updates
5. **NDR**: Handle delivery exceptions with reattempt/address updates
6. **Completed**: Final status automatically updates WooCommerce order

## API Integration

The plugin integrates with external logistics APIs for:

- **Courier Options**: GET `/shipping/couriers` - fetch available shipping options
- **Shipment Booking**: POST `/shipping/book` - create new shipments
- **Tracking**: GET `/tracking/{id}` - retrieve shipment status
- **Labels**: GET `/shipping/{id}/label` - download shipping labels
- **Management**: POST endpoints for cancellation, reattempts, address updates

## Security Features

- HMAC signature verification for all API requests
- Webhook signature validation
- Secure credential storage using WordPress options
- User permission checking for admin actions
- Input sanitization and output escaping
- Nonce verification for AJAX requests

## Database Schema

### `wp_cls_shipments`
- Stores shipment information linked to WooCommerce orders
- Tracks status, courier details, and tracking numbers
- Timestamps for creation and updates

### `wp_cls_shipment_events` 
- Complete event log for all shipment activities
- Webhook events, user actions, and status changes
- Detailed tracking history

### `wp_cls_courier_options`
- Available shipping options for orders
- Pricing, ETA, and service type details
- Used for courier selection interface

## Development

### Code Structure
- `includes/` - Core PHP classes
- `admin/templates/` - Admin interface templates  
- `assets/` - CSS and JavaScript files
- Follows WordPress plugin development standards

### Extending the Plugin
- Action hooks for shipment lifecycle events
- Filter hooks for API request/response modification
- Modular class architecture for easy extension

## Requirements

- WordPress 5.0+
- WooCommerce 5.0+
- PHP 7.4+
- External logistics API access

## License

GPL v2 or later

## Support

For support or questions:
- Check the plugin documentation
- Review WooCommerce integration guides
- Contact your logistics provider for API issues