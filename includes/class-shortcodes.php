<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers and renders front-end shortcodes.
 */
class BPAI_Shortcodes {

    public static function init() {
        add_shortcode( 'bpai_booking_form', array( __CLASS__, 'render_booking_form' ) );
        add_shortcode( 'bpai_booking_list', array( __CLASS__, 'render_booking_list' ) );
    }

    /**
     * Render the multi-step booking form.
     *
     * Attributes:
     *   service_id=""  Pre-select a service (optional)
     *   staff_id=""    Pre-select a staff member (optional)
     *
     * @param array $atts
     * @return string HTML
     */
    public static function render_booking_form( $atts ) {
        $atts = shortcode_atts( array(
            'service_id' => 0,
            'staff_id'   => 0,
        ), $atts, 'bpai_booking_form' );

        $service_id = absint( $atts['service_id'] );
        $staff_id   = absint( $atts['staff_id'] );

        if ( get_option( 'bpai_enable_user_accounts', 0 ) && ! is_user_logged_in() ) {
            $login_url = wp_login_url( get_permalink() );
            return '<div class="bpai-login-required"><p>' .
                sprintf(
                    /* translators: %s: URL to the login page */
                    wp_kses( __( 'Please <a href="%s">log in</a> to make a booking.', 'bookpilot-ai' ), array( 'a' => array( 'href' => array() ) ) ),
                    esc_url( $login_url )
                ) .
                '</p></div>';
        }

        $db               = new BPAI_Database();
        $services         = $db->get_services( 'active' );
        $payment          = new BPAI_Payment();
        $payment_methods  = $payment->get_payment_methods();
        $currency_symbol  = get_option( 'bpai_currency_symbol', '$' );
        $enable_coupons   = (bool) get_option( 'bpai_enable_coupons', 1 );

        ob_start();
        include BPAI_PLUGIN_DIR . 'public/partials/booking-form.php';
        return ob_get_clean();
    }

    /**
     * Render a list of the current user's bookings (or allow email lookup).
     *
     * @param array $atts
     * @return string HTML
     */
    public static function render_booking_list( $atts ) {
        $atts = shortcode_atts( array(), $atts, 'bpai_booking_list' );

        $db       = new BPAI_Database();
        $bookings = array();
        $message  = '';
        $email    = '';

        // If user is logged in, fetch their bookings by email
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $email        = $current_user->user_email;
            $all_bookings = $db->get_bookings( array( 'per_page' => 50, 'orderby' => 'booking_date', 'order' => 'DESC' ) );
            $bookings     = array_filter( $all_bookings, function( $b ) use ( $email ) {
                return strtolower( $b->customer_email ) === strtolower( $email );
            } );
        } elseif ( ! empty( $_POST['bpai_lookup_email'] ) && check_admin_referer( 'bpai_lookup_booking', 'bpai_lookup_nonce' ) ) {
            $email        = sanitize_email( wp_unslash( $_POST['bpai_lookup_email'] ) );
            $all_bookings = $db->get_bookings( array( 'per_page' => 50, 'orderby' => 'booking_date', 'order' => 'DESC' ) );
            $bookings     = array_filter( $all_bookings, function( $b ) use ( $email ) {
                return strtolower( $b->customer_email ) === strtolower( $email );
            } );
            if ( empty( $bookings ) ) {
                $message = __( 'No bookings found for that email address.', 'bookpilot-ai' );
            }
        }

        $currency_symbol = get_option( 'bpai_currency_symbol', '$' );
        $date_format     = get_option( 'bpai_date_format', 'Y-m-d' );
        $time_format     = get_option( 'bpai_time_format', 'H:i' );

        ob_start();
        include BPAI_PLUGIN_DIR . 'public/partials/booking-list.php';
        return ob_get_clean();
    }
}
