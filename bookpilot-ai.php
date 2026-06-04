<?php
/**
 * Plugin Name:       BookPilot AI
 * Plugin URI:        https://wordpress.org/plugins/bookpilot-ai/
 * Description:       A comprehensive booking management system for WordPress. Manage services, staff, appointments, payments, and notifications from a single powerful dashboard.
 * Version:           1.1.3
 * Requires at least: 5.8
 * Requires PHP:      8.0
 * Author:            BrainStudioz
 * Author URI:        https://brainstudioz.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bookpilot-ai
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Plugin constants
define( 'BPAI_VERSION',    '1.1.3' );
define( 'BPAI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BPAI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BPAI_PLUGIN_FILE', __FILE__ );
define( 'BPAI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoload all plugin classes.
 */
function bpai_autoload_classes() {
    $includes = array(
        BPAI_PLUGIN_DIR . 'includes/class-database.php',
        BPAI_PLUGIN_DIR . 'includes/class-activator.php',
        BPAI_PLUGIN_DIR . 'includes/class-deactivator.php',
        BPAI_PLUGIN_DIR . 'includes/class-post-types.php',
        BPAI_PLUGIN_DIR . 'includes/class-availability.php',
        BPAI_PLUGIN_DIR . 'includes/class-notifications.php',
        BPAI_PLUGIN_DIR . 'includes/class-payment.php',
        BPAI_PLUGIN_DIR . 'includes/class-booking-manager.php',
        BPAI_PLUGIN_DIR . 'includes/class-staff-renderer.php',
        BPAI_PLUGIN_DIR . 'includes/class-shortcodes.php',
        BPAI_PLUGIN_DIR . 'includes/class-woocommerce.php',
    );

    foreach ( $includes as $file ) {
        if ( file_exists( $file ) ) {
            require_once $file;
        }
    }

    if ( is_admin() ) {
        $admin_file = BPAI_PLUGIN_DIR . 'admin/class-admin.php';
        if ( file_exists( $admin_file ) ) {
            require_once $admin_file;
        }
    }

    $public_file = BPAI_PLUGIN_DIR . 'public/class-public.php';
    if ( file_exists( $public_file ) ) {
        require_once $public_file;
    }
}

/**
 * Activation hook.
 */
function bpai_activate() {
    bpai_autoload_classes();
    BPAI_Activator::activate();
}
register_activation_hook( __FILE__, 'bpai_activate' );

/**
 * Deactivation hook.
 */
function bpai_deactivate() {
    bpai_autoload_classes();
    BPAI_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'bpai_deactivate' );

/**
 * Initialize the plugin after all plugins are loaded.
 */
function bpai_init() {
    bpai_autoload_classes();

    // Load text domain
    // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- kept for non-.org deployments; harmless on .org.
    load_plugin_textdomain(
        'bookpilot-ai',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );

    // Run DB upgrades for new installs / upgrades
    BPAI_Activator::maybe_upgrade();

    // Initialize core components
    BPAI_Post_Types::init();
    BPAI_Shortcodes::init();

    if ( is_admin() ) {
        BPAI_Admin::init();
    }

    BPAI_Public::init();

    // WooCommerce integration
    BPAI_WooCommerce::init();

    // Register Elementor category and widgets
    add_action( 'elementor/elements/categories_registered', 'bpai_register_elementor_category' );
    add_action( 'elementor/widgets/register', 'bpai_register_elementor_widget' );
    add_action( 'elementor/frontend/after_register_scripts', 'bpai_enqueue_elementor_assets' );
    add_action( 'elementor/editor/after_enqueue_scripts',    'bpai_enqueue_elementor_assets' );

    // Sample CSV downloads
    add_action( 'init', 'bpai_handle_sample_csv_download' );

    // Schedule cron for reminders
    if ( ! wp_next_scheduled( 'bpai_send_reminders' ) ) {
        wp_schedule_event( time(), 'hourly', 'bpai_send_reminders' );
    }
    add_action( 'bpai_send_reminders', 'bpai_process_reminders' );
}
add_action( 'plugins_loaded', 'bpai_init' );

/**
 * Process scheduled reminder emails.
 */
function bpai_process_reminders() {
    $notifications = new BPAI_Notifications();
    // Data-driven: sends all enabled scheduled (before/after) notifications
    // whose window has been reached, deduped via the notification log.
    $notifications->process_scheduled();
}

/**
 * Register BookPilot AI custom Elementor category.
 */
function bpai_register_elementor_category( $elements_manager ) {
    $elements_manager->add_category(
        'bookpilot-ai',
        [
            'title' => esc_html__( 'BookPilot AI', 'bookpilot-ai' ),
            'icon'  => 'eicon-calendar',
        ]
    );
}

/**
 * Register BookPilot AI Elementor widget.
 */
function bpai_register_elementor_widget( $widgets_manager ) {
    $widget_file = BPAI_PLUGIN_DIR . 'elementor/class-booking-widget.php';
    if ( file_exists( $widget_file ) ) {
        require_once $widget_file;
        $widgets_manager->register( new BPAI_Elementor_Widget() );
    }

    $staff_widget_file = BPAI_PLUGIN_DIR . 'elementor/class-staff-widget.php';
    if ( file_exists( $staff_widget_file ) ) {
        require_once $staff_widget_file;
        $widgets_manager->register( new BPAI_Elementor_Staff_Widget() );
    }
}

/**
 * Enqueue Elementor widget assets (CSS + JS + localized data).
 */
function bpai_enqueue_elementor_assets() {
    wp_enqueue_style(
        'bpai-elementor-widget',
        BPAI_PLUGIN_URL . 'elementor/css/widget.css',
        array(),
        BPAI_VERSION . '.5'
    );

    wp_enqueue_style(
        'bpai-staff-widget',
        BPAI_PLUGIN_URL . 'elementor/css/staff-widget.css',
        array(),
        BPAI_VERSION . '.3'
    );

    wp_enqueue_script(
        'bpai-staff-widget',
        BPAI_PLUGIN_URL . 'elementor/js/staff-widget.js',
        array( 'jquery' ),
        BPAI_VERSION . '.2',
        true
    );

    wp_localize_script( 'bpai-staff-widget', 'bpaiStaffData', array(
        'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
        'currencySymbol' => get_option( 'bpai_currency_symbol', '$' ),
        'i18n'           => array(
            'loading'   => __( 'Loading…', 'bookpilot-ai' ),
            'error'     => __( 'Something went wrong. Please try again.', 'bookpilot-ai' ),
            'noServices'=> __( 'This staff member has no bookable services yet.', 'bookpilot-ai' ),
        ),
    ) );

    // Flatpickr (reuse same handles as public)
    wp_enqueue_style(  'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.css', array(), '4.6.13' );
    wp_enqueue_script( 'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.js',  array(), '4.6.13', true );

    // Stripe (conditional)
    // Stripe.js MUST be loaded from js.stripe.com for PCI DSS compliance; bundling locally is prohibited.
    $stripe_key = '';
    if ( get_option( 'bpai_enable_stripe', 0 ) ) {
        // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Stripe.js CDN does not use version params; always serves latest.
        wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', array(), null, true );
        $stripe_key = get_option( 'bpai_stripe_publishable_key', '' );
    }

    $deps = array( 'jquery', 'flatpickr' );
    if ( get_option( 'bpai_enable_stripe', 0 ) ) {
        $deps[] = 'stripe-js';
    }

    wp_enqueue_script(
        'bpai-elementor-widget',
        BPAI_PLUGIN_URL . 'elementor/js/widget.js',
        $deps,
        BPAI_VERSION . '.11',
        true
    );

    wp_localize_script( 'bpai-elementor-widget', 'bpaiWidgetData', bpai_widget_localized_data() );
}

/**
 * Build the localized data array consumed by the booking widget JS
 * (bpaiWidgetData). Shared between the Elementor enqueue and the shortcode
 * enqueue so the booking flow behaves identically everywhere.
 *
 * @return array
 */
function bpai_widget_localized_data() {
    $payment_handler = new BPAI_Payment();
    $wc_enabled      = BPAI_WooCommerce::is_enabled();
    $wc_checkout_url = $wc_enabled && function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '';
    $stripe_key      = get_option( 'bpai_enable_stripe', 0 ) ? get_option( 'bpai_stripe_publishable_key', '' ) : '';

    return array(
        'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
        'currencySymbol'       => get_option( 'bpai_currency_symbol', '$' ),
        'enableCoupons'        => (bool) get_option( 'bpai_enable_coupons', 1 ),
        'paymentMethods'       => $payment_handler->get_payment_methods(),
        'stripePublishableKey' => $stripe_key,
        'woocommerceEnabled'   => $wc_enabled,
        'checkoutUrl'          => $wc_checkout_url,
        'i18n'                 => array(
            'selectStaff'       => __( 'Please select a staff member.', 'bookpilot-ai' ),
            'selectDate'        => __( 'Please select a date.',         'bookpilot-ai' ),
            'selectTime'        => __( 'Please select a time slot.',    'bookpilot-ai' ),
            'enterName'         => __( 'Please enter your name.',       'bookpilot-ai' ),
            'enterEmail'        => __( 'Please enter a valid email.',   'bookpilot-ai' ),
            'noStaff'           => __( 'No staff available for this service.', 'bookpilot-ai' ),
            'noSlots'           => __( 'No available slots on this date.',     'bookpilot-ai' ),
            'error'             => __( 'Something went wrong. Please try again.', 'bookpilot-ai' ),
            'applying'          => __( 'Applying…',   'bookpilot-ai' ),
            'apply'             => __( 'Apply',        'bookpilot-ai' ),
            'submitting'        => __( 'Submitting…', 'bookpilot-ai' ),
            'confirmBooking'    => __( 'Confirm Booking', 'bookpilot-ai' ),
            'couponApplied'     => __( 'Coupon applied!', 'bookpilot-ai' ),
            'couponInvalid'     => __( 'Invalid coupon code.', 'bookpilot-ai' ),
            'processingPayment' => __( 'Processing payment…', 'bookpilot-ai' ),
            'stripeNotLoaded'   => __( 'Payment library not loaded. Please refresh.', 'bookpilot-ai' ),
            'proceedCheckout'   => __( 'Proceed to Checkout', 'bookpilot-ai' ),
            'addingToCart'      => __( 'Adding to cart…', 'bookpilot-ai' ),
        ),
    );
}

/**
 * Return the database instance (helper).
 */
function bpai_db() {
    static $instance = null;
    if ( null === $instance ) {
        $instance = new BPAI_Database();
    }
    return $instance;
}

/**
 * Serve sample CSV templates for customers and staff.
 */
function bpai_handle_sample_csv_download() {
    if ( empty( $_GET['bpai_sample'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
    if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'bpai_sample_csv' ) ) {
        wp_die( esc_html__( 'Invalid request.', 'bookpilot-ai' ) );
    }

    $type = sanitize_key( $_GET['bpai_sample'] );

    if ( 'customers' === $type ) {
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=customers-sample.csv' );
        $out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv( $out, array( 'Name', 'Email', 'Phone', 'Date of Birth', 'Tags', 'Street Number', 'Street Address', 'Additional Address', 'City', 'Postal Code', 'State', 'Country', 'Notes', 'WP User ID' ) );
        fputcsv( $out, array( 'Jane Smith', 'jane@example.com', '+1 555 0100', '1990-06-15', 'vip,returning', '12', 'Main St', 'Apt 3', 'Springfield', '62701', 'Illinois', 'US', '', '0' ) );
        fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    if ( 'staff' === $type ) {
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=staff-sample.csv' );
        $out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv( $out, array( 'Name', 'Email', 'Phone', 'Bio', 'Photo', 'Status', 'WP User ID', 'Category ID', 'Timeslot Template ID' ) );
        fputcsv( $out, array( 'John Doe', 'john@example.com', '+1 555 0200', 'Senior therapist', '', 'active', '0', '', '' ) );
        fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }
}