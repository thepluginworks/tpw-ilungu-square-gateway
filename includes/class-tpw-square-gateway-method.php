<?php
/**
 * Keep the saved method preference across gateway activation and deactivation.
 *
 * @package iLungu_Square_Gateway
 */

defined( 'ABSPATH' ) || exit;

final class iLungu_Square_Gateway_Method {
    /**
     * Probe the current site's storage without reusing earlier results.
     *
     * @return string|null Matching name, or null on absence or failure.
     */
    private static function payment_table_name_if_present() {
        global $wpdb;

        if ( ! $wpdb || ! isset( $wpdb->prefix ) ) {
            return null;
        }

        $table = $wpdb->prefix . 'ilungu_club_payment_methods';
        $wpdb->flush();
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
        return $table_exists;
    }

    /**
     * Reconcile only an installed Club registry. Never overwrite a saved label or preference.
     *
     * @param bool $addon_active Whether the add-on is connected.
     */
    public static function sync( bool $addon_active ): void {
        global $wpdb;
        $table_exists = self::payment_table_name_if_present();
        if ( null === $table_exists ) {
            return;
        }
        $table = $wpdb->prefix . 'ilungu_club_payment_methods';
        if ( $table_exists !== $table ) {
            return;
        }

        $wpdb->flush();
        $has_active = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM %i LIKE %s", $table, 'active' ) );
        if ( 'active' !== $has_active ) {
            return;
        }

        $wpdb->flush();
        $raw_active = $wpdb->get_var( $wpdb->prepare( "SELECT active FROM %i WHERE slug = %s LIMIT 1", $table, 'square' ) );
        if ( null === $raw_active ) {
            if ( ! $addon_active || ! empty( $wpdb->last_error ) ) {
                return;
            }
            // Club may have been installed before the provider. The unique slug protects concurrent starts.
            $added = $wpdb->insert(
                $table,
                [
                    'name'       => 'Pay by Card (via Square)',
                    'slug'       => 'square',
                    'sort_order' => 4,
                    'active'     => 0,
                    'created_at' => current_time( 'mysql' ),
                ]
            );
            if ( false === $added ) {
                return;
            }
            $raw_active = '0';
        }

        $current_active = self::value_is_enabled( $raw_active ) ? '1' : '0';
        $remembered_preference = get_option( 'ilungu_club_square_requested_active', null );
        $has_remembered_preference = false !== $remembered_preference && null !== $remembered_preference && '' !== $remembered_preference;

        if ( ! $addon_active ) {
            if ( ! $has_remembered_preference
                && ! update_option( 'ilungu_club_square_requested_active', $current_active, false )
                && (string) get_option( 'ilungu_club_square_requested_active' ) !== $current_active ) {
                return;
            }

            if ( '1' === $current_active && ! self::write_square_state( $table, 0 ) ) {
                return;
            }
            // The saved preference survives even if this option needs a later retry.
            if ( self::value_is_enabled( get_option( 'ilungu_club_square_enabled', '0' ) ) ) {
                update_option( 'ilungu_club_square_enabled', '0', false );
            }
            return;
        }

        if ( ! $has_remembered_preference ) {
            return;
        }

        $restore_active = self::value_is_enabled( $remembered_preference ) ? 1 : 0;
        if ( (int) $raw_active !== $restore_active ) {
            if ( ! self::write_square_state( $table, $restore_active ) ) {
                // Keep the preference so the next request can retry.
                return;
            }
        }

        if ( ! update_option( 'ilungu_club_square_enabled', (string) $restore_active, false )
            && (string) get_option( 'ilungu_club_square_enabled' ) !== (string) $restore_active ) {
            return;
        }
        delete_option( 'ilungu_club_square_requested_active' );
    }

    private static function write_square_state( $table, int $active ): bool {
        global $wpdb;
        $changed = $wpdb->update( $table, [ 'active' => $active ], [ 'slug' => 'square' ], [ '%d' ], [ '%s' ] );
        if ( 0 !== $changed ) {
            return 1 === $changed;
        }

        // Another request may have completed the change. A missing row is never zero.
        $saved = $wpdb->get_var( $wpdb->prepare( 'SELECT active FROM %i WHERE slug = %s LIMIT 1', $table, 'square' ) );
        return null !== $saved && (string) $saved === (string) $active;
    }

    /**
     * Determine whether a stored flag value represents an enabled state.
     *
     * @param mixed $value Stored value.
     * @return bool
     */
    private static function value_is_enabled( $value ) : bool {
        return in_array( strtolower( (string) $value ), [ '1', 'yes', 'on', 'true', 'enabled' ], true );
    }
}
