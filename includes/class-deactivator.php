<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles plugin deactivation.
 * Tables and data are preserved on deactivation.
 * Data removal only happens on uninstall (uninstall.php).
 */
class BPAI_Deactivator {

    /**
     * Run on plugin deactivation.
     * Clears scheduled cron events only — preserves all data.
     */
    public static function deactivate() {
        // Clear the scheduled reminder cron event
        $timestamp = wp_next_scheduled( 'bpai_send_reminders' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'bpai_send_reminders' );
        }

        // Clear any plugin transients
        delete_transient( 'bpai_activated' );
        delete_transient( 'bpai_available_dates_cache' );
    }
}