<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( function_exists( 'ilungu_club_render_settings_header' ) ) {
    ilungu_club_render_settings_header( 'Square Payment Settings' );
}

$ilungu_square_currency_symbol = '£';
if ( function_exists( 'ilungu_club_get_currency_symbol' ) ) {
    $ilungu_square_currency_symbol = ilungu_club_get_currency_symbol();
} else {
    $ilungu_square_currency_symbol = get_option( 'ilungu_club_currency_symbol', '£' );
}

$ilungu_square_current_label = iLungu_Square_Gateway_Settings::method_label();

if ( ! is_string( $ilungu_square_current_label ) || '' == $ilungu_square_current_label ) {
    $ilungu_square_current_label = 'Pay by Card (via Square)';
}
?>
<div class="ilungu-club-admin-ui"><div class="wrap">
    <p><a href="<?php echo esc_url( ilungu_club_get_payment_methods_settings_url() ); ?>" class="button"><?php esc_html_e( 'Back to Payment Methods', 'tpw-square-gateway' ); ?></a></p>
    <?php if ( get_settings_errors( 'ilungu_club_payment_label' ) ) : ?>
        <?php settings_errors( 'ilungu_club_payment_label' ); ?>
    <?php elseif ( wp_list_filter( get_settings_errors( 'general' ), [ 'code' => 'settings_updated', 'type' => 'success' ] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Square settings updated successfully.', 'tpw-square-gateway' ); ?></p></div>
    <?php else : ?>
        <?php settings_errors( 'general' ); ?>
    <?php endif; ?>
    <form method="post" action="options.php">
        <?php settings_fields( 'ilungu_club_payment_settings' ); ?>
        <?php do_settings_sections( 'ilungu_club_payment_settings' ); ?>
        <table class="form-table">
            <tr>
                <th scope="row"><label for="ilungu_club_label_square"><?php esc_html_e( 'Label', 'tpw-square-gateway' ); ?></label></th>
                <td>
                    <input type="text" name="ilungu_club_label_square" id="ilungu_club_label_square" value="<?php echo esc_attr( $ilungu_square_current_label ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Shown on checkout.', 'tpw-square-gateway' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_square_app_id"><?php esc_html_e( 'Application ID', 'tpw-square-gateway' ); ?></label></th>
                <td><input type="text" name="ilungu_club_square_app_id" id="ilungu_club_square_app_id" value="<?php echo esc_attr( get_option( 'ilungu_club_square_app_id' ) ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_square_access_token"><?php esc_html_e( 'Access Token', 'tpw-square-gateway' ); ?></label></th>
                <td>
                    <input type="password" name="ilungu_club_square_access_token" id="ilungu_club_square_access_token" value="" class="regular-text" autocomplete="new-password" />
                    <p class="description"><?php esc_html_e( 'Leave blank to keep the existing access token. Enter a value only to replace it.', 'tpw-square-gateway' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_square_location_id"><?php esc_html_e( 'Location ID', 'tpw-square-gateway' ); ?></label></th>
                <td><input type="text" name="ilungu_club_square_location_id" id="ilungu_club_square_location_id" value="<?php echo esc_attr( get_option( 'ilungu_club_square_location_id' ) ); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_square_sandbox_mode"><?php esc_html_e( 'Sandbox Mode', 'tpw-square-gateway' ); ?></label></th>
                <td>
                    <input type="checkbox" name="ilungu_club_square_sandbox_mode" id="ilungu_club_square_sandbox_mode" value="1" <?php checked( '1', (string) get_option( 'ilungu_club_square_sandbox_mode' ), true ); ?> />
                    <label for="ilungu_club_square_sandbox_mode"><?php esc_html_e( 'Use Square Sandbox for testing', 'tpw-square-gateway' ); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_surcharge_square_percent"><?php esc_html_e( 'Surcharge (%)', 'tpw-square-gateway' ); ?></label></th>
                <td>
                    <input type="number" name="ilungu_club_surcharge_square_percent" id="ilungu_club_surcharge_square_percent" step="0.01" min="0" value="<?php echo esc_attr( get_option( 'ilungu_club_surcharge_square_percent', 0 ) ); ?>" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="ilungu_club_surcharge_square_fixed"><?php printf( esc_html__( 'Fixed (%s)', 'tpw-square-gateway' ), esc_html( $ilungu_square_currency_symbol ) ); ?></label></th>
                <td>
                    <input type="number" name="ilungu_club_surcharge_square_fixed" id="ilungu_club_surcharge_square_fixed" step="0.01" min="0" value="<?php echo esc_attr( get_option( 'ilungu_club_surcharge_square_fixed', 0 ) ); ?>" />
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Data retention', 'tpw-square-gateway' ); ?></th>
                <td>
                    <input type="hidden" name="ilungu_square_gateway_delete_data_on_uninstall" value="0" />
                    <label for="ilungu_square_gateway_delete_data_on_uninstall">
                        <input type="checkbox" name="ilungu_square_gateway_delete_data_on_uninstall" id="ilungu_square_gateway_delete_data_on_uninstall" value="1" <?php checked( iLungu_Square_Gateway_Lifecycle::is_delete_data_on_uninstall_enabled() ); ?> />
                        <?php esc_html_e( 'Delete all plugin data on uninstall', 'tpw-square-gateway' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'By default, deactivation and uninstall preserve data. When enabled, uninstall removes only Square Gateway-owned local runtime state. Existing Square settings, iLungu Club payment records, and Square provider records are preserved.', 'tpw-square-gateway' ); ?></p>
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>
</div></div>