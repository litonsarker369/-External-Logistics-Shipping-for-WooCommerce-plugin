<?php
/**
 * Orders page template
 *
 * @package CustomLogisticsShipping
 */

defined( 'ABSPATH' ) || exit;

$allowed_html = array(
    'div' => array( 'class' => array() ),
    'h1' => array(),
    'h2' => array(),
    'form' => array( 'method' => array() ),
    'select' => array( 'name' => array(), 'id' => array() ),
    'option' => array( 'value' => array(), 'selected' => array() ),
    'table' => array( 'class' => array() ),
    'thead' => array(),
    'tbody' => array(),
    'tr' => array( 'class' => array() ),
    'th' => array( 'class' => array() ),
    'td' => array( 'class' => array() ),
    'a' => array( 'href' => array(), 'class' => array(), 'data-order-id' => array() ),
    'span' => array( 'class' => array() ),
    'button' => array( 'type' => array(), 'class' => array(), 'data-action' => array(), 'data-order-id' => array() ),
);

?>
<div class="wrap cls-orders-page">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
    
    <form method="get">
        <input type="hidden" name="page" value="cls-orders">
        <select name="status" id="cls-status-filter">
            <?php foreach ( $statuses as $status_key => $status_label ) : ?>
                <option value="<?php echo esc_attr( $status_key ); ?>" <?php selected( $current_status, $status_key ); ?>>
                    <?php echo esc_html( $status_label ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="button"><?php esc_html_e( 'Filter', 'custom-logistics-shipping' ); ?></button>
    </form>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Order', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Customer', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Status', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Courier', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Tracking', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Updated', 'custom-logistics-shipping' ); ?></th>
                <th><?php esc_html_e( 'Actions', 'custom-logistics-shipping' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $shipments ) ) : ?>
                <tr>
                    <td colspan="7"><?php esc_html_e( 'No shipments found.', 'custom-logistics-shipping' ); ?></td>
                </tr>
            <?php else : ?>
                <?php foreach ( $shipments as $shipment ) : ?>
                    <?php 
                    $order = wc_get_order( $shipment->order_id );
                    $status_class = CLS_Admin_Dashboard::get_status_badge_class( $shipment->status );
                    $status_label = CLS_Admin_Dashboard::get_status_label( $shipment->status );
                    $actions = CLS_Admin_Dashboard::get_status_actions( $shipment->status, $shipment->order_id );
                    ?>
                    <tr>
                        <td>
                            <strong><a href="<?php echo esc_url( admin_url( 'post.php?post=' . $shipment->order_id . '&action=edit' ) ); ?>">
                                #<?php echo esc_html( $shipment->order_id ); ?>
                            </a></strong><br>
                            <?php echo esc_html( $shipment->order_title ); ?>
                        </td>
                        <td>
                            <?php if ( $order ) : ?>
                                <?php echo esc_html( $order->get_formatted_shipping_full_name() ); ?><br>
                                <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_state() ); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo esc_attr( $status_class ); ?>">
                                <?php echo esc_html( $status_label ); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $shipment->courier ); ?></td>
                        <td>
                            <?php if ( $shipment->tracking_number ) : ?>
                                <code><?php echo esc_html( $shipment->tracking_number ); ?></code>
                            <?php else : ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $shipment->updated_at ) ) ); ?></td>
                        <td>
                            <?php foreach ( $actions as $action ) : ?>
                                <button type="button" 
                                        class="button <?php echo esc_attr( $action['class'] ); ?> cls-action-btn"
                                        data-action="<?php echo esc_attr( $action['action'] ); ?>"
                                        data-order-id="<?php echo esc_attr( $shipment->order_id ); ?>">
                                    <?php echo esc_html( $action['label'] ); ?>
                                </button>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal for booking shipment -->
<div id="cls-book-shipment-modal" class="cls-modal" style="display: none;">
    <div class="cls-modal-content">
        <div class="cls-modal-header">
            <h2><?php esc_html_e( 'Book Shipment', 'custom-logistics-shipping' ); ?></h2>
            <span class="cls-modal-close">&times;</span>
        </div>
        <div class="cls-modal-body">
            <p><?php esc_html_e( 'Loading courier options...', 'custom-logistics-shipping' ); ?></p>
        </div>
    </div>
</div>

<!-- Modal for tracking info -->
<div id="cls-tracking-modal" class="cls-modal" style="display: none;">
    <div class="cls-modal-content">
        <div class="cls-modal-header">
            <h2><?php esc_html_e( 'Tracking Information', 'custom-logistics-shipping' ); ?></h2>
            <span class="cls-modal-close">&times;</span>
        </div>
        <div class="cls-modal-body">
            <div id="cls-tracking-content"></div>
        </div>
    </div>
</div>