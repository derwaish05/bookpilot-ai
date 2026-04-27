<?php
/**
 * Plugin Name:       BookPilot AI
 * Plugin URI:        https://wordpress.org/plugins/bookpilot-ai/
 * Description:       A comprehensive booking management system for WordPress. Manage services, staff, appointments, payments, and notifications from a single powerful dashboard.
 * Version:           1.0.0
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
define( 'BPAI_VERSION',    '1.0.0' );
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

    // Register Elementor widget
    add_action( 'elementor/widgets/register', 'bpai_register_elementor_widget' );
    add_action( 'elementor/frontend/after_register_scripts', 'bpai_enqueue_elementor_assets' );
    add_action( 'elementor/editor/after_enqueue_scripts',    'bpai_enqueue_elementor_assets' );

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
    $db            = new BPAI_Database();
    $notifications = new BPAI_Notifications();
    $tomorrow      = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

    $bookings = $db->get_bookings( array(
        'booking_date' => $tomorrow,
        'status'       => 'confirmed',
        'per_page'     => 999,
    ) );

    if ( ! empty( $bookings ) ) {
        foreach ( $bookings as $booking ) {
            $notifications->send_booking_reminder( $booking->id );
        }
    }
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
}

/**
 * Enqueue Elementor widget assets (CSS + JS + localized data).
 */
function bpai_enqueue_elementor_assets() {
    wp_enqueue_style(
        'bpai-elementor-widget',
        BPAI_PLUGIN_URL . 'elementor/css/widget.css',
        array(),
        BPAI_VERSION . '.4'
    );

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
        BPAI_VERSION . '.10',
        true
    );

    $payment_handler = new BPAI_Payment();

    $wc_enabled     = BPAI_WooCommerce::is_enabled();
    $wc_checkout_url = $wc_enabled && function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '';

    wp_localize_script( 'bpai-elementor-widget', 'bpaiWidgetData', array(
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
    ) );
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