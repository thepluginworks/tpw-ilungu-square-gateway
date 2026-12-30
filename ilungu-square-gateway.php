<?php
/**
 * Plugin Name: iLungu Square Gateway
 * Plugin URI: https://thepluginworks.com/
 * Description: Square payment gateway add-on for iLungu Club with direct HTTP payment processing and frontend SDK ownership.
 * Author: ThePluginWorks
 * Author URI: https://thepluginworks.com/
 * Version: 2.0.0
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: tpw-square-gateway
 * Domain Path: /languages
 * Requires PHP: 8.3
 * Requires at least: 6.5
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ILUNGU_SQUARE_GATEWAY_PLUGIN_VERSION' ) ) {
    define( 'ILUNGU_SQUARE_GATEWAY_PLUGIN_VERSION', '2.0.0' );
}

if ( ! defined( 'ILUNGU_SQUARE_GATEWAY_VERSION' ) ) {
    define( 'ILUNGU_SQUARE_GATEWAY_VERSION', ILUNGU_SQUARE_GATEWAY_PLUGIN_VERSION );
}

if ( ! defined( 'ILUNGU_SQUARE_GATEWAY_PATH' ) ) {
    define( 'ILUNGU_SQUARE_GATEWAY_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'ILUNGU_SQUARE_GATEWAY_URL' ) ) {
    define( 'ILUNGU_SQUARE_GATEWAY_URL', plugin_dir_url( __FILE__ ) );
}

require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-method.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-loader.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-updater.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-core-integration.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-compatibility-loader.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-direct-http-client.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-legacy-bridge.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-admin.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-settings.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-webhook-controller.php';
require_once ILUNGU_SQUARE_GATEWAY_PATH . 'includes/class-tpw-square-gateway-lifecycle.php';

register_activation_hook( __FILE__, 'ilungu_square_gateway_activate' );
function ilungu_square_gateway_activate() {
    iLungu_Square_Gateway_Loader::activate();
}

register_deactivation_hook( __FILE__, 'ilungu_square_gateway_deactivate' );
function ilungu_square_gateway_deactivate() {
    iLungu_Square_Gateway_Loader::deactivate();
}

add_action( 'init', 'ilungu_square_gateway_load_textdomain' );
function ilungu_square_gateway_load_textdomain() {
    load_plugin_textdomain( 'tpw-square-gateway', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

add_action( 'plugins_loaded', 'ilungu_square_gateway_bootstrap', 20 );
function ilungu_square_gateway_bootstrap() {
    iLungu_Square_Gateway_Updater::init();
    iLungu_Square_Gateway_Loader::bootstrap();
}