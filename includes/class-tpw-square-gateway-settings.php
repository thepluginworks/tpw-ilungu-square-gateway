<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class iLungu_Square_Gateway_Settings {

    public function register_hooks(): void {
        add_action( 'admin_init', [ $this, 'register_settings' ], 20 );
    }

    public function register_settings(): void {
        register_setting( 'ilungu_club_payment_settings', 'ilungu_club_square_app_id', [ 'sanitize_callback' => 'sanitize_text_field' ] );
        register_setting(
            'ilungu_club_payment_settings',
            'ilungu_club_square_access_token',
            [
                'sanitize_callback' => [ $this, 'save_access_token' ],
            ]
        );
        register_setting( 'ilungu_club_payment_settings', 'ilungu_club_square_location_id', [ 'sanitize_callback' => 'sanitize_text_field' ] );
        register_setting( 'ilungu_club_payment_settings', 'ilungu_club_square_sandbox_mode', [ 'sanitize_callback' => 'absint' ] );
        register_setting(
            'ilungu_club_payment_settings',
            'ilungu_club_label_square',
            [
                'sanitize_callback' => [ $this, 'save_method_label_square' ],
            ]
        );
        register_setting(
            'ilungu_club_payment_settings',
            'ilungu_club_surcharge_square_percent',
            [
                'sanitize_callback' => [ $this, 'sanitize_surcharge_value' ],
            ]
        );
        register_setting(
            'ilungu_club_payment_settings',
            'ilungu_club_surcharge_square_fixed',
            [
                'sanitize_callback' => [ $this, 'sanitize_surcharge_value' ],
            ]
        );
        register_setting(
            'ilungu_club_payment_settings',
            iLungu_Square_Gateway_Lifecycle::DELETE_DATA_OPTION,
            [
                'sanitize_callback' => [ 'iLungu_Square_Gateway_Lifecycle', 'sanitize_delete_data_on_uninstall' ],
            ]
        );
    }

    public function sanitize_surcharge_value( $value ) {
        $normalized = (float) $value;

        if ( $normalized < 0 ) {
            $normalized = 0;
        }

        return round( $normalized, 2 );
    }

    public function save_access_token( $value ): string {
        $token = trim( (string) $value );

        if ( '' !== $token ) {
            return $token;
        }

        return (string) get_option( 'ilungu_club_square_access_token', '' );
    }

    private static function load_registry(): void {
        if ( ! class_exists( 'iLungu_Club_Payment_DB' ) && defined( 'ILUNGU_CLUB_PATH' ) ) {
            $file = trailingslashit( ILUNGU_CLUB_PATH ) . 'modules/payments/class-tpw-payment-db.php';
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
    }

    public static function method_label(): string {
        self::load_registry();
        if ( is_callable( [ 'iLungu_Club_Payment_DB', 'get_method_name' ] ) ) {
            return (string) iLungu_Club_Payment_DB::get_method_name( 'square' );
        }

        return (string) get_option( 'ilungu_club_label_square', '' );
    }

    public function save_method_label_square( $value ): string {
        self::load_registry();
        if ( is_callable( [ 'iLungu_Club_Payment_DB', 'save_method_name' ] ) ) {
            return (string) iLungu_Club_Payment_DB::save_method_name( 'square', $value );
        }

        add_settings_error( 'ilungu_club_payment_label', 'registry_missing', __( 'Could not save the payment label. Check that iLungu Club is active and try again.', 'tpw-square-gateway' ) );
        return (string) get_option( 'ilungu_club_label_square', '' );
    }
}