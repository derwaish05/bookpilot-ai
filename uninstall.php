<?php
/**
 * BookPilot AI — Uninstall Script
 *
 * Executed automatically by WordPress when the plugin is deleted from
 * the Plugins screen (not merely deactivated). Removes all database
 * tables and plugin options created by the plugin.
 *
 * @package WP_Booking_Pro
 */

// WordPress safety gate — bail if not called from WP uninstall context.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- uninstall script, variables are local to this file.
global $wpdb;

// -------------------------------------------------------------------------
// 1. Drop all custom tables
// -------------------------------------------------------------------------
$tables = array(
    $wpdb->prefix . 'bpai_bookings',
    $wpdb->prefix . 'bpai_services',
    $wpdb->prefix . 'bpai_staff',
    $wpdb->prefix . 'bpai_staff_services',
    $wpdb->prefix . 'bpai_staff_schedules',
    $wpdb->prefix . 'bpai_holidays',
    $wpdb->prefix . 'bpai_coupons',
);

foreach ( $tables as $table ) {
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
    $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

// -------------------------------------------------------------------------
// 2. Delete all plugin options
// -------------------------------------------------------------------------
$options = array(
    'bpai_db_version',
    'bpai_company_name',
    'bpai_timezone',
    'bpai_date_format',
    'bpai_time_format',
    'bpai_slot_step',
    'bpai_booking_lead_time',
    'bpai_max_advance_days',
    'bpai_currency',
    'bpai_currency_symbol',
    'bpai_enable_paypal',
    'bpai_paypal_email',
    'bpai_paypal_sandbox',
    'bpai_enable_stripe',
    'bpai_stripe_publishable_key',
    'bpai_stripe_secret_key',
    'bpai_stripe_webhook_secret',
    'bpai_enable_cash',
    'bpai_enable_email_notifications',
    'bpai_admin_email',
    'bpai_confirmation_subject',
    'bpai_confirmation_template',
    'bpai_reminder_subject',
    'bpai_reminder_template',
    'bpai_cancellation_subject',
    'bpai_cancellation_template',
    'bpai_enable_coupons',
    'bpai_enable_user_accounts',
    'bpai_google_calendar_api_key',
    'bpai_wc_product_id',
);

foreach ( $options as $option ) {
    delete_option( $option );
}

// -------------------------------------------------------------------------
// 3. Remove any plugin transients
// -------------------------------------------------------------------------
delete_transient( 'bpai_activated' );
delete_transient( 'bpai_available_dates_cache' );

// -------------------------------------------------------------------------
// 4. Clear scheduled cron events
// -------------------------------------------------------------------------
$cron_timestamp = wp_next_scheduled( 'bpai_send_reminders' );
if ( $cron_timestamp ) {
    wp_unschedule_event( $cron_timestamp, 'bpai_send_reminders' );
}
wp_clear_scheduled_hook( 'bpai_send_reminders' );
