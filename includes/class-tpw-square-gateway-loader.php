<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class iLungu_Square_Gateway_Loader {

    /**
     * @var iLungu_Square_Gateway_Loader|null
     */
    protected static $instance = null;

    /**
     * @var iLungu_Square_Gateway_Admin
     */
    protected $admin;

    /**
     * @var iLungu_Square_Gateway_Settings|null
     */
    protected $settings;

    /**
     * @var iLungu_Square_Gateway_Core_Integration|null
     */
    protected $core_integration;

    /**
     * @var iLungu_Square_Gateway_Compatibility_Loader|null
     */
    protected $compatibility_loader;

    /**
     * @var iLungu_Square_Gateway_Webhook_Controller|null
     */
    protected $webhook_controller;

    public static function bootstrap(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->init();
        }

        return self::$instance;
    }

    public static function activate(): void {
        if ( ! self::is_core_available() ) {
            iLungu_Square_Gateway_Admin::mark_core_missing_notice();
        }
    }

    public static function deactivate(): void {
        if ( method_exists( 'iLungu_Club_Payments_Manager', 'gateways' ) ) {
            iLungu_Square_Gateway_Method::sync( false );
        }
        delete_transient( iLungu_Square_Gateway_Admin::CORE_MISSING_NOTICE_TRANSIENT );
    }

    public static function is_core_available(): bool {
        if ( function_exists( 'ilungu_club_loaded_marker' ) ) {
            return true;
        }

        return defined( 'ILUNGU_CLUB_VERSION' );
    }

    protected function init(): void {
        $core_available = self::is_core_available();

        $this->admin = new iLungu_Square_Gateway_Admin( $core_available );
        $this->admin->register_hooks();

        if ( ! $core_available ) {
            return;
        }

        $this->settings = new iLungu_Square_Gateway_Settings();
        $this->settings->register_hooks();

        $this->core_integration = new iLungu_Square_Gateway_Core_Integration();
        $this->core_integration->register_hooks();

        $this->compatibility_loader = new iLungu_Square_Gateway_Compatibility_Loader();
        $this->compatibility_loader->register_hooks();

        $this->webhook_controller = new iLungu_Square_Gateway_Webhook_Controller();
        $this->webhook_controller->register_hooks();
    }
}