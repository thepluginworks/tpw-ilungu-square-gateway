<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class iLungu_Square_Gateway_Legacy_Bridge {

    /**
     * @var bool
     */
    protected static $booted = false;

    public static function bootstrap(): void {
        if ( self::$booted ) {
            return;
        }

        if ( class_exists( self::target_class(), false ) ) {
            self::$booted = true;
            return;
        }

        class_alias( 'iLungu_Square_Gateway_Legacy_Bridge_Proxy', self::target_class() );

        self::$booted = true;
    }

    public static function is_booted(): bool {
        return self::$booted;
    }

    public static function target_class(): string {
        return 'iLungu_Square_Gateway';
    }

    public static function implementation_class(): string {
        return 'iLungu_Club_Square_Gateway_Legacy';
    }

    public static function load_core_implementation(): void {
        if ( class_exists( self::implementation_class(), false ) ) {
            return;
        }

        foreach ( self::implementation_paths() as $path ) {
            if ( ! file_exists( $path ) ) {
                continue;
            }

            require_once $path;

            if ( class_exists( self::implementation_class(), false ) ) {
                return;
            }
        }
    }

    protected static function implementation_paths(): array {
        $implementation_file = 'modules/payments/gateways/class-tpw-square-gateway.php';
        $paths               = array();

        if ( defined( 'ILUNGU_CLUB_PATH' ) ) {
            $paths[] = rtrim( (string) ILUNGU_CLUB_PATH, '/\\' ) . '/' . $implementation_file;
        }

        $paths[] = WP_PLUGIN_DIR . '/tpw-flexiclub/' . $implementation_file;
        $paths[] = WP_PLUGIN_DIR . '/tpw-ilungu-club/' . $implementation_file;

        return array_unique( $paths );
    }
}

class iLungu_Square_Gateway_Legacy_Bridge_Proxy {

    public static function is_enabled(): bool {
        return iLungu_Square_Gateway_Direct_HTTP_Client::is_enabled();
    }

    public static function label(): string {
        return iLungu_Square_Gateway_Direct_HTTP_Client::label();
    }

    public static function process_payment( array $args ) {
        return iLungu_Square_Gateway_Direct_HTTP_Client::process_payment( $args );
    }

    public static function __callStatic( string $name, array $arguments ) {
        if ( is_callable( [ 'iLungu_Square_Gateway_Direct_HTTP_Client', $name ] ) ) {
            return call_user_func_array( [ 'iLungu_Square_Gateway_Direct_HTTP_Client', $name ], $arguments );
        }

        iLungu_Square_Gateway_Legacy_Bridge::load_core_implementation();

        if ( ! is_callable( [ iLungu_Square_Gateway_Legacy_Bridge::implementation_class(), $name ] ) ) {
            throw new BadMethodCallException( 'Unknown method ' . $name );
        }

        return call_user_func_array( [ iLungu_Square_Gateway_Legacy_Bridge::implementation_class(), $name ], $arguments );
    }
}