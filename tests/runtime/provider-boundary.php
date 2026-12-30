<?php
/**
 * Run only on a new, disposable Local database using wp eval-file.
 * No remote calls. Persist synthetic state for the deactivate/reactivate checks.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type()
	|| 'tpw-disposable-test.local' !== wp_parse_url( home_url(), PHP_URL_HOST )
	|| DB_NAME !== getenv( 'ILUNGU_SQUARE_DISPOSABLE_DB' )
	|| ! preg_match( '/^clubgw_[a-z0-9]{8}_[0-9]+$/D', DB_NAME )
	|| 'Local Club gateway review' !== get_option( 'blogname' ) ) {
	exit( 7 );
}

global $wpdb;
$table = $wpdb->prefix . 'ilungu_club_payment_methods';
$check = static function ( $condition, $message ) {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
};
$read_active = static fn() => $wpdb->get_var( $wpdb->prepare( 'SELECT active FROM %i WHERE slug = %s', $table, 'square' ) );
$phase       = $args[0] ?? '';
$sdk         = 'ilungu-square-gateway-web-payments';
$adapter     = 'ilungu-square-gateway-checkout';
$bootstrap   = 'ilungu-club-payments-bootstrap';
$preference  = 'ilungu_club_square_requested_active';
$token       = 'ilungu_club_square_access_token';
$enabled     = 'ilungu_club_square_enabled';
$mode        = 'ilungu_club_square_sandbox_mode';
$checkout    = [ 'activeMethods' => [ 'square' ], 'square' => [ 'secret' => 'must-not-leak' ] ];
$label       = 'Local card label';

$check( $wpdb->get_var( 'SELECT DATABASE()' ) === DB_NAME, 'Unexpected database.' );
$check( ! ilungu_club_payments_required(), 'A gateway alone must not show Payment Methods.' );
if ( 'absent' === $phase ) {
	$check( ! class_exists( 'iLungu_Square_Gateway' ), 'Unexpected card handler.' );
	$check( '0' === $read_active() && '1' === get_option( $preference ), 'Preference was lost on deactivation.' );
	$check( ! iLungu_Club_Payments_Manager::is_method_available( 'square' ), 'Orphaned method was offered.' );
	$check( iLungu_Club_Payments_Manager::is_method_usable( 'bacs' ), 'Bank transfer was lost.' );
	ilungu_club_enqueue_payments_assets( $checkout );
	$check( ! wp_script_is( $sdk, 'registered' ) && ! str_contains( wp_scripts()->get_data( $bootstrap, 'data' ), 'square' ), 'Orphaned checkout data.' );
	WP_CLI::success( 'Absent provider hidden, bank transfer retained.' );
	return;
}
$check( class_exists( 'iLungu_Square_Gateway' ), 'Provider did not load.' );
if ( 'restored' === $phase ) {
	$check( '1' === $read_active() && false === get_option( $preference ), 'Enabled preference was lost.' );
	$check( $label === iLungu_Square_Gateway_Settings::method_label(), 'Label changed.' );
	$check( iLungu_Square_Gateway::is_enabled(), 'Restored method unavailable.' );
	WP_CLI::success( 'Restored method and label.' );
	return;
}
$check( 'fresh' === $phase && '0' === $read_active() && false === get_option( $token ), 'Expected an untouched installation.' );
$check( ! iLungu_Square_Gateway::is_enabled(), 'Incomplete provider was enabled.' );
$check( 'ilungu-square-gateway-settings' === ilungu_club_get_payment_method_settings_page_slug( 'square' ), 'Wrong admin target.' );
$admin  = new iLungu_Square_Gateway_Admin( true );
$access = new ReflectionMethod( $admin, 'can_render_settings_route' );
wp_set_current_user( 0 );
$check( ! $access->invoke( $admin, 'ilungu-square-gateway-settings' ), 'Anonymous access.' );
wp_set_current_user( 1 );
$check( $access->invoke( $admin, 'ilungu-square-gateway-settings' ), 'Administrator denied.' );
$check( ! $access->invoke( $admin, 'unrelated' ), 'Unexpected settings route.' );

$settings = new iLungu_Square_Gateway_Settings();
$settings->register_settings();
update_option( $mode, '1' );
update_option( $token, "  synthetic%2Fvalue\n" );
update_option( $token, '' );
$check( 'synthetic%2Fvalue' === get_option( $token ) && 1 === (int) get_option( $mode ), 'Token or sandbox value changed.' );
update_option( 'ilungu_club_square_app_id', 'sandbox-local' );
update_option( 'ilungu_club_square_location_id', 'local' );
update_option( 'ilungu_club_label_square', $label );
require_once ABSPATH . 'wp-admin/includes/template.php';
$refuse_label = static function ( $query ) use ( $table ) {
	return str_starts_with( $query, 'UPDATE ' ) && str_contains( $query, $table ) && str_contains( $query, 'name' ) ? '' : $query;
};
add_filter( 'query', $refuse_label, 999 );
try {
	update_option( 'ilungu_club_label_square', 'Refused replacement' );
} finally {
	remove_filter( 'query', $refuse_label, 999 );
}
$check( $label === iLungu_Square_Gateway_Settings::method_label() && $label === get_option( 'ilungu_club_label_square' ), 'Failed label save reported success.' );
$check( ! empty( get_settings_errors( 'ilungu_club_payment_label' ) ), 'Missing label error.' );
ilungu_club_enqueue_payments_assets( $checkout );
$check( ! wp_script_is( $sdk, 'registered' ), 'Disabled provider loaded the SDK.' );
foreach ( [ 'account_name', 'account_number', 'sort_code' ] as $key ) {
	update_option( 'ilungu_club_bacs_' . $key, 'local' );
}
foreach ( [ 'square', 'bacs' ] as $slug ) {
	$check( 1 === $wpdb->update( $table, [ 'active' => 1 ], [ 'slug' => $slug ] ), 'Cannot initialise method.' );
}
update_option( $enabled, '1' );
$refuse = static function ( $query ) use ( $table ) {
	return str_starts_with( $query, 'UPDATE ' ) && str_contains( $query, $table ) && str_contains( $query, 'active' ) ? '' : $query;
};
add_filter( 'query', $refuse, 999 );
try {
	iLungu_Square_Gateway_Method::sync( false );
} finally {
	remove_filter( 'query', $refuse, 999 );
}
$check( '1' === $read_active() && '1' === get_option( $enabled ) && '1' === get_option( $preference ), 'Failed write lost the preference.' );
iLungu_Square_Gateway_Method::sync( false );
$check( '0' === $read_active() && '0' === get_option( $enabled ), 'Disable retry failed.' );
iLungu_Square_Gateway_Method::sync( true );
$check( '1' === $read_active() && false === get_option( $preference ), 'Enable retry failed.' );
ilungu_club_enqueue_payments_assets( [ 'activeMethods' => [ 'bacs' ] ] );
$check( ! wp_script_is( $sdk, 'registered' ), 'Unrelated checkout loaded the SDK.' );
$config = ilungu_club_get_payments_page_config();
$check( true === $config['square']['sandbox'] && 'sandbox-local' === $config['square']['appId'], 'Missing public sandbox fields.' );
ilungu_club_enqueue_payments_assets( $checkout );
ilungu_club_enqueue_payments_assets( $config );
$scripts = wp_scripts();
$data    = $scripts->get_data( $bootstrap, 'data' );
$check( ! str_contains( $data, 'must-not-leak' ) && ! str_contains( $data, 'synthetic' ), 'A private value reached checkout.' );
$check( 'https://sandbox.web.squarecdn.com/v1/square.js' === $scripts->registered[ $sdk ]->src, 'Incorrect SDK.' );
$check( null === $scripts->registered[ $sdk ]->ver && 1 === $scripts->get_data( $sdk, 'group' ), 'Unexpected SDK version or footer setting.' );
$check( [ $bootstrap, $sdk ] === $scripts->registered[ $adapter ]->deps, 'Invalid dependency order.' );
foreach ( [ $bootstrap, $sdk, $adapter ] as $handle ) {
	$check( 1 === count( array_keys( $scripts->queue, $handle, true ) ), 'Missing or duplicate payment script.' );
}
WP_CLI::success( 'Fresh install, roles, settings, refused write, recovery, offline checkout and SDK boundaries.' );
