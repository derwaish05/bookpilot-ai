<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registers and renders front-end shortcodes.
 */
class BPAI_Shortcodes {

    public static function init() {
        add_shortcode( 'bpai_booking_form', array( __CLASS__, 'render_booking_form' ) );
        add_shortcode( 'bpai_booking_list', array( __CLASS__, 'render_booking_list' ) );
        add_shortcode( 'bpai_staff',        array( __CLASS__, 'render_staff' ) );
    }

    /**
     * Render the Staff listing (same output as the Elementor Staff widget).
     *
     * Works in any page builder that supports shortcodes — Gutenberg, WPBakery,
     * Divi, Beaver Builder and the Classic editor.
     *
     * Attributes:
     *   layout="card|overlay|minimal|classic|compact"
     *   view="grid|list"            columns="1-6"
     *   photo_shape="circle|square|cover"
     *   per_page="6"                categories="1,2,3"   (staff category IDs)
     *   show_categories="no"        (clickable AJAX filter chips)
     *   show_switcher="yes"         orderby="name|date|random|display_order"
     *   order="ASC|DESC"            pagination="yes"
     *   show_photo="yes"  show_bio="yes"  show_services="yes"  show_button="yes"
     *   button_text="Book Now"      book_action="modal|url"   button_url=""
     *
     * @param array $atts
     * @return string HTML
     */
    public static function render_staff( $atts ) {
        if ( ! class_exists( 'BPAI_Staff_Renderer' ) ) {
            return '';
        }

        $a = shortcode_atts( array(
            'layout'          => 'card',
            'view'            => 'grid',
            'columns'         => 3,
            'photo_shape'     => 'circle',
            'per_page'        => 6,
            'categories'      => '',
            'show_categories' => 'no',
            'show_switcher'   => 'yes',
            'orderby'         => 'name',
            'order'           => 'ASC',
            'pagination'      => 'yes',
            'show_photo'      => 'yes',
            'show_bio'        => 'yes',
            'show_services'   => 'yes',
            'show_button'     => 'yes',
            'button_text'     => __( 'Book Now', 'bookpilot-ai' ),
            'book_action'     => 'modal',
            'button_url'      => '',
        ), $atts, 'bpai_staff' );

        $is_yes = static function ( $v ) {
            return in_array( strtolower( (string) $v ), array( 'yes', 'true', '1', 'on' ), true );
        };

        $cats = array_filter( array_map( 'absint', array_map( 'trim', explode( ',', (string) $a['categories'] ) ) ) );

        $cfg = BPAI_Staff_Renderer::normalize_config( array(
            'layout'          => $a['layout'],
            'view'            => $a['view'],
            'cols'            => $a['columns'],
            'photo_shape'     => $a['photo_shape'],
            'per_page'        => $a['per_page'],
            'orderby'         => $a['orderby'],
            'order'           => $a['order'],
            'allowed_cats'    => $cats,
            'show_pagination' => $is_yes( $a['pagination'] ),
            'show_photo'      => $is_yes( $a['show_photo'] ),
            'show_bio'        => $is_yes( $a['show_bio'] ),
            'show_services'   => $is_yes( $a['show_services'] ),
            'show_btn'        => $is_yes( $a['show_button'] ),
            'btn_text'        => $a['button_text'],
            'btn_url_tpl'     => $a['button_url'],
            'book_action'     => $a['book_action'],
        ) );

        // Ensure front-end assets are present even outside Elementor.
        if ( class_exists( 'BPAI_Public' ) && method_exists( 'BPAI_Public', 'enqueue_staff_assets' ) ) {
            BPAI_Public::enqueue_staff_assets( $cfg['show_btn'] && $cfg['book_action'] === 'modal' );
        }

        return BPAI_Staff_Renderer::render_wrap( $cfg, array(
            'show_switcher' => $is_yes( $a['show_switcher'] ),
            'show_chips'    => $is_yes( $a['show_categories'] ),
        ) );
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
