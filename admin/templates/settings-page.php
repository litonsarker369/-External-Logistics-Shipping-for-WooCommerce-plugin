<?php
/**
 * Settings page template
 *
 * @package CustomLogisticsShipping
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="wrap cls-settings-page">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field( 'cls_settings_nonce' ); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="cls_api_key"><?php esc_html_e( 'API Key', 'custom-logistics-shipping' ); ?></label>
                </th>
                <td>
                    <input type="text" id="cls_api_key" name="cls_api_key" 
                           value="<?php echo esc_attr( $api_key ); ?>" 
                           class="regular-text" required>
                    <p class="description"><?php esc_html_e( 'Your logistics provider API key', 'custom-logistics-shipping' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="cls_api_secret"><?php esc_html_e( 'API Secret', 'custom-logistics-shipping' ); ?></label>
                </th>
                <td>
                    <input type="password" id="cls_api_secret" name="cls_api_secret" 
                           value="<?php echo esc_attr( $api_secret ); ?>" 
                           class="regular-text" required>
                    <p class="description"><?php esc_html_e( 'Your logistics provider API secret', 'custom-logistics-shipping' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="cls_api_endpoint"><?php esc_html_e( 'API Endpoint', 'custom-logistics-shipping' ); ?></label>
                </th>
                <td>
                    <input type="url" id="cls_api_endpoint" name="cls_api_endpoint" 
                           value="<?php echo esc_url( $api_endpoint ); ?>" 
                           class="regular-text" required>
                    <p class="description"><?php esc_html_e( 'Base URL for the logistics API', 'custom-logistics-shipping' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="cls_webhook_secret"><?php esc_html_e( 'Webhook Secret', 'custom-logistics-shipping' ); ?></label>
                </th>
                <td>
                    <input type="password" id="cls_webhook_secret" name="cls_webhook_secret" 
                           value="<?php echo esc_attr( $webhook_secret ); ?>" 
                           class="regular-text">
                    <p class="description"><?php esc_html_e( 'Secret for validating incoming webhooks', 'custom-logistics-shipping' ); ?></p>
                </td>
            </tr>
        </table>
        
        <h2><?php esc_html_e( 'Webhook Configuration', 'custom-logistics-shipping' ); ?></h2>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <?php esc_html_e( 'Webhook URL', 'custom-logistics-shipping' ); ?>
                </th>
                <td>
                    <code><?php echo esc_url( home_url( '/wp-json/cls/v1/webhook' ) ); ?></code>
                    <p class="description">
                        <?php esc_html_e( 'Configure this URL in your logistics provider to receive status updates', 'custom-logistics-shipping' ); ?>
                    </p>
                </td>
            </tr>
        </table>
        
        <?php submit_button( __( 'Save Settings', 'custom-logistics-shipping' ), 'primary', 'submit' ); ?>
    </form>
    
    <h2><?php esc_html_e( 'API Connection Test', 'custom-logistics-shipping' ); ?></h2>
    <p>
        <button type="button" id="cls-test-connection" class="button">
            <?php esc_html_e( 'Test Connection', 'custom-logistics-shipping' ); ?>
        </button>
        <span id="cls-test-result"></span>
    </p>
</div>