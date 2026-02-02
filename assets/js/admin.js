jQuery(document).ready(function($) {
    
    // Modal handling
    $('.cls-modal').on('click', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
    
    $('.cls-modal-close').on('click', function() {
        $(this).closest('.cls-modal').hide();
    });
    
    // Action button handling
    $('.cls-action-btn').on('click', function() {
        var action = $(this).data('action');
        var orderId = $(this).data('order-id');
        
        switch(action) {
            case 'book':
                showBookShipmentModal(orderId);
                break;
            case 'cancel':
                cancelShipment(orderId);
                break;
            case 'tracking':
                showTrackingModal(orderId);
                break;
            case 'print_label':
                printLabel(orderId);
                break;
            case 'reattempt':
                showReattemptModal(orderId);
                break;
            case 'update_address':
                showUpdateAddressModal(orderId);
                break;
        }
    });
    
    function showBookShipmentModal(orderId) {
        var modal = $('#cls-book-shipment-modal');
        var modalBody = modal.find('.cls-modal-body');
        
        modalBody.html('<p><?php esc_html_e( 'Loading courier options...', 'custom-logistics-shipping' ); ?></p>');
        modal.show();
        
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_get_courier_options',
                order_id: orderId,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderCourierOptions(response.data.couriers, orderId);
                } else {
                    modalBody.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                }
            },
            error: function() {
                modalBody.html('<div class="notice notice-error"><p><?php esc_html_e( 'Error loading courier options', 'custom-logistics-shipping' ); ?></p></div>');
            }
        });
    }
    
    function renderCourierOptions(couriers, orderId) {
        var modal = $('#cls-book-shipment-modal');
        var modalBody = modal.find('.cls-modal-body');
        var html = '<form id="cls-book-shipment-form">';
        
        couriers.forEach(function(courier) {
            html += '<div class="cls-courier-option" data-courier-id="' + courier.id + '">' +
                   '<div class="cls-courier-option-header">' +
                   '<div class="cls-courier-option-name">' + courier.name + '</div>' +
                   '<div class="cls-courier-option-price">' + formatPrice(courier.price) + '</div>' +
                   '</div>';
            
            if (courier.service_type) {
                html += '<div class="cls-courier-option-details">' + courier.service_type + '</div>';
            }
            
            if (courier.eta_days) {
                html += '<div class="cls-courier-option-eta"><?php esc_html_e( 'Estimated Delivery:', 'custom-logistics-shipping' ); ?> ' + courier.eta_days + ' <?php esc_html_e( 'days', 'custom-logistics-shipping' ); ?></div>';
            }
            
            html += '</div>';
        });
        
        html += '<div style="margin-top: 20px;">' +
               '<input type="hidden" id="cls-courier-id" name="courier_id" required>' +
               '<input type="hidden" id="cls-order-id" name="order_id" value="' + orderId + '">' +
               '<button type="submit" class="button button-primary"><?php esc_html_e( 'Book Shipment', 'custom-logistics-shipping' ); ?></button>' +
               ' <button type="button" class="button cls-modal-close"><?php esc_html_e( 'Cancel', 'custom-logistics-shipping' ); ?></button>' +
               '</div></form>';
        
        modalBody.html(html);
        
        $('.cls-courier-option').on('click', function() {
            $('.cls-courier-option').removeClass('selected');
            $(this).addClass('selected');
            $('#cls-courier-id').val($(this).data('courier-id'));
        });
        
        $('#cls-book-shipment-form').on('submit', function(e) {
            e.preventDefault();
            bookShipment(orderId, $('#cls-courier-id').val());
        });
    }
    
    function bookShipment(orderId, courierId) {
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_book_shipment',
                order_id: orderId,
                courier_id: courierId,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert('<?php esc_html_e( 'Error booking shipment', 'custom-logistics-shipping' ); ?>');
            }
        });
    }
    
    function cancelShipment(orderId) {
        if (!confirm('<?php esc_html_e( 'Are you sure you want to cancel this shipment?', 'custom-logistics-shipping' ); ?>')) {
            return;
        }
        
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_cancel_shipment',
                order_id: orderId,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert('<?php esc_html_e( 'Error cancelling shipment', 'custom-logistics-shipping' ); ?>');
            }
        });
    }
    
    function showTrackingModal(orderId) {
        var modal = $('#cls-tracking-modal');
        var modalBody = modal.find('.cls-modal-body');
        var trackingContent = $('#cls-tracking-content');
        
        trackingContent.html('<p><?php esc_html_e( 'Loading tracking information...', 'custom-logistics-shipping' ); ?></p>');
        modal.show();
        
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_get_tracking',
                order_id: orderId,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    renderTrackingEvents(response.data.tracking);
                } else {
                    trackingContent.html('<div class="notice notice-error"><p>' + response.data.message + '</p></div>');
                }
            },
            error: function() {
                trackingContent.html('<div class="notice notice-error"><p><?php esc_html_e( 'Error loading tracking information', 'custom-logistics-shipping' ); ?></p></div>');
            }
        });
    }
    
    function renderTrackingEvents(tracking) {
        var trackingContent = $('#cls-tracking-content');
        var html = '';
        
        if (!tracking || !tracking.events || tracking.events.length === 0) {
            trackingContent.html('<p><?php esc_html_e( 'No tracking events available', 'custom-logistics-shipping' ); ?></p>');
            return;
        }
        
        tracking.events.forEach(function(event) {
            html += '<div class="cls-tracking-event">' +
                   '<div class="cls-tracking-event-date">' + formatDateTime(event.date) + '</div>';
            
            if (event.location) {
                html += '<div class="cls-tracking-event-location">' + event.location + '</div>';
            }
            
            html += '<div class="cls-tracking-event-description">' + event.description + '</div>' +
                   '</div>';
        });
        
        trackingContent.html(html);
    }
    
    function printLabel(orderId) {
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_print_label',
                order_id: orderId,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    window.open(response.data.label_url, '_blank');
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert('<?php esc_html_e( 'Error generating shipping label', 'custom-logistics-shipping' ); ?>');
            }
        });
    }
    
    function showReattemptModal(orderId) {
        var modal = $('#cls-book-shipment-modal');
        var modalBody = modal.find('.cls-modal-body');
        
        var html = '<h3><?php esc_html_e( 'Request Reattempt', 'custom-logistics-shipping' ); ?></h3>' +
                   '<form id="cls-reattempt-form">' +
                   '<p><label><?php esc_html_e( 'New Delivery Date (optional):', 'custom-logistics-shipping' ); ?></label></p>' +
                   '<input type="date" name="new_delivery_date" class="regular-text"><br><br>' +
                   '<p><label><?php esc_html_e( 'Special Instructions:', 'custom-logistics-shipping' ); ?></label></p>' +
                   '<textarea name="special_instructions" rows="3" class="large-text"></textarea><br><br>' +
                   '<input type="hidden" name="order_id" value="' + orderId + '">' +
                   '<button type="submit" class="button button-primary"><?php esc_html_e( 'Request Reattempt', 'custom-logistics-shipping' ); ?></button>' +
                   ' <button type="button" class="button cls-modal-close"><?php esc_html_e( 'Cancel', 'custom-logistics-shipping' ); ?></button>' +
                   '</form>';
        
        modalBody.html(html);
        modal.show();
        
        $('#cls-reattempt-form').on('submit', function(e) {
            e.preventDefault();
            requestReattempt(orderId, $(this).serialize());
        });
    }
    
    function requestReattempt(orderId, formData) {
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_request_reattempt',
                form_data: formData,
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php esc_html_e( 'Reattempt requested successfully', 'custom-logistics-shipping' ); ?>');
                    location.reload();
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert('<?php esc_html_e( 'Error requesting reattempt', 'custom-logistics-shipping' ); ?>');
            }
        });
    }
    
    // Settings page - test connection
    $('#cls-test-connection').on('click', function() {
        var button = $(this);
        var resultSpan = $('#cls-test-result');
        
        button.prop('disabled', true);
        resultSpan.text('<?php esc_html_e( 'Testing...', 'custom-logistics-shipping' ); ?>');
        
        $.ajax({
            url: CLS_Ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cls_test_connection',
                nonce: CLS_Ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    resultSpan.removeClass('cls-test-connection-error').addClass('cls-test-connection-success');
                    resultSpan.text('<?php esc_html_e( 'Connection successful!', 'custom-logistics-shipping' ); ?>');
                } else {
                    resultSpan.removeClass('cls-test-connection-success').addClass('cls-test-connection-error');
                    resultSpan.text(response.data.message || '<?php esc_html_e( 'Connection failed', 'custom-logistics-shipping' ); ?>');
                }
            },
            error: function() {
                resultSpan.removeClass('cls-test-connection-success').addClass('cls-test-connection-error');
                resultSpan.text('<?php esc_html_e( 'Connection error', 'custom-logistics-shipping' ); ?>');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });
    
    // Utility functions
    function formatPrice(price) {
        var formattedPrice = parseFloat(price).toFixed(2);
        return '<?php echo get_woocommerce_currency_symbol(); ?>' + formattedPrice;
    }
    
    function formatDateTime(dateString) {
        var date = new Date(dateString);
        return date.toLocaleString();
    }
});