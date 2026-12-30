<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class iLungu_Square_Gateway_Core_Integration {

    public function register_hooks(): void {
        add_filter( 'ilungu_club_payment_gateways', [ $this, 'register_method' ] );
        add_filter( 'ilungu_club/payments_page_config', [ $this, 'checkout_config' ] );
        add_action( 'init', [ $this, 'restore_method' ], 20 );
        add_filter( 'ilungu_club/square_gateway_addon_active', [ $this, 'declare_addon_active' ], 100 );
        add_filter( 'ilungu_club/square_settings_route_owner', [ $this, 'claim_square_settings_owner' ], 100 );
        add_filter( 'ilungu_club/square_settings_registration_owner', [ $this, 'claim_square_settings_registration_owner' ], 100 );
        add_filter( 'ilungu_club/square_gateway_legacy_owner', [ $this, 'claim_legacy_owner' ], 100 );
        add_filter( 'ilungu_club/payments_page_config_localized', [ $this, 'enqueue_square_sdk_for_payments_page' ], 20, 2 );
    }

    public function register_method( array $methods ): array {
        $methods['square'] = [
            'name'          => 'Square',
            'settings_page' => iLungu_Square_Gateway_Admin::SQUARE_SETTINGS_PAGE_SLUG,
            'configured'    => [ $this, 'is_configured' ],
        ];
        return $methods;
    }

    public function is_configured(): bool {
        foreach ( [ 'app_id', 'location_id', 'access_token' ] as $key ) {
            $value = get_option( 'ilungu_club_square_' . $key, '' );
            if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
                return false;
            }
        }
        return true;
    }

    public function restore_method(): void {
        if ( ! method_exists( 'iLungu_Club_Payments_Manager', 'gateways' ) ) {
            return;
        }
        iLungu_Square_Gateway_Method::sync( true );
    }

    public function checkout_config( array $config ): array {
        // A configured but disabled gateway must not contact Square on other checkouts.
        if ( ! $this->config_contains_square_method( $config ) || ! $this->is_configured() ) {
            unset( $config['square'] );
            return $config;
        }

        $config['square'] = [
            'appId'      => get_option( 'ilungu_club_square_app_id' ),
            'locationId' => get_option( 'ilungu_club_square_location_id' ),
            'sandbox'    => '1' === (string) get_option( 'ilungu_club_square_sandbox_mode' ),
        ];
        return $config;
    }

    public function declare_addon_active( $active ): bool {
        return true;
    }

    public function claim_square_settings_owner( $owner ): string {
        return 'addon';
    }

    public function claim_square_settings_registration_owner( $owner ): string {
        return 'addon';
    }

    public function claim_legacy_owner( $owner ): string {
        return 'addon';
    }

    public function enqueue_square_sdk_for_payments_page( array $config, array $context ): array {
        if ( ! $this->should_enqueue_square_sdk( $config ) ) {
            return $config;
        }

        $provider_api = method_exists( 'iLungu_Club_Payments_Manager', 'gateways' );
        if ( $provider_api ) {
            if ( ! iLungu_Club_Payments_Manager::is_method_usable( 'square' ) ) {
                unset( $config['square'] );
                return $config;
            }
            // Never send private credentials from a custom configuration to the browser.
            $config = $this->checkout_config( $config );
            if ( empty( $config['square'] ) ) {
                return $config;
            }
        }

        $sdk_url = $this->get_square_sdk_url();

        if ( ! wp_script_is( 'ilungu-square-gateway-web-payments', 'registered' ) ) {
            wp_register_script( 'ilungu-square-gateway-web-payments', $sdk_url, array(), null, true );
        }

        if ( ! wp_script_is( 'ilungu-square-gateway-web-payments', 'enqueued' ) ) {
            wp_enqueue_script( 'ilungu-square-gateway-web-payments' );
        }

        if ( $provider_api ) {
            wp_enqueue_script(
                'ilungu-square-gateway-checkout',
                ILUNGU_SQUARE_GATEWAY_URL . 'assets/js/square-checkout.js',
                [ 'ilungu-club-payments-bootstrap', 'ilungu-square-gateway-web-payments' ],
                ILUNGU_SQUARE_GATEWAY_VERSION,
                true
            );
        }

        return $config;
    }

    protected function should_enqueue_square_sdk( array $config ): bool {
        return $this->config_contains_square_method( $config ) || ! empty( $config['square'] );
    }

    protected function config_contains_square_method( array $config ): bool {
        if ( empty( $config['activeMethods'] ) || ! is_array( $config['activeMethods'] ) ) {
            return false;
        }

        foreach ( $config['activeMethods'] as $method ) {
            if ( is_object( $method ) && isset( $method->slug ) ) {
                if ( 'square' === sanitize_key( (string) $method->slug ) ) {
                    return true;
                }

                continue;
            }

            if ( is_array( $method ) && isset( $method['slug'] ) ) {
                if ( 'square' === sanitize_key( (string) $method['slug'] ) ) {
                    return true;
                }

                continue;
            }

            if ( is_string( $method ) && 'square' === sanitize_key( $method ) ) {
                return true;
            }
        }

        return false;
    }

    protected function get_square_sdk_url(): string {
        $is_sandbox = '1' === (string) get_option( 'ilungu_club_square_sandbox_mode' );

        return $is_sandbox
            ? 'https://sandbox.web.squarecdn.com/v1/square.js'
            : 'https://web.squarecdn.com/v1/square.js';
    }

    public function get_phase(): string {
        return 'settings-registration-and-legacy-bridge';
    }
}