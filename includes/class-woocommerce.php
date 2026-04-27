<?php
/**
 * WooCommerce integration for BookPilot AI.
 *
 * When enabled, the booking widget skips the built-in payment step and sends
 * the booking data to the WooCommerce cart instead. WooCommerce then handles
 * checkout, payment, and the order confirmation email. A booking record is
 * created in our table when the WooCommerce order is placed, and its status
 * stays in sync as the order status changes.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class BPAI_WooCommerce {

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    public static function init() {
        if ( ! self::is_enabled() ) return;

        // Cart display
        add_filter( 'woocommerce_add_cart_item_data',             array( __CLASS__, 'add_cart_item_data' ),    10, 2 );
        add_filter( 'woocommerce_get_item_data',                  array( __CLASS__, 'get_item_data' ),         10, 2 );
        add_action( 'woocommerce_before_calculate_totals',        array( __CLASS__, 'set_cart_item_price' ),   20    );

        // Order item meta labels (admin + frontend order details)
        add_filter( 'woocommerce_hidden_order_itemmeta',          array( __CLASS__, 'hidden_order_itemmeta' )       );
        add_filter( 'woocommerce_order_item_display_meta_key',    array( __CLASS__, 'display_meta_key' ),      10, 3 );
        add_filter( 'woocommerce_order_item_display_meta_value',  array( __CLASS__, 'display_meta_value' ),    10, 3 );

        // Persist data into the order
        add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'add_order_item_meta' ),  10, 4 );

        // Create booking when order is placed
        add_action( 'woocommerce_checkout_order_processed',        array( __CLASS__, 'create_booking_from_order' ), 10, 3 );

        // Keep booking status in sync with order status
        add_action( 'woocommerce_order_status_changed',            array( __CLASS__, 'sync_booking_status' ),  10, 4 );

        // AJAX: add to cart from the booking widget
        add_action( 'wp_ajax_bpai_wc_add_to_cart',        array( __CLASS__, 'handle_add_to_cart' ) );
        add_action( 'wp_ajax_nopriv_bpai_wc_add_to_cart', array( __CLASS__, 'handle_add_to_cart' ) );
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public static function is_enabled() {
        return (bool) get_option( 'bpai_enable_woocommerce', 0 ) && class_exists( 'WooCommerce' );
    }

    /**
     * Return the ID of the hidden "Booking" WooCommerce product, creating it
     * on first call.
     */
    public static function get_or_create_product() {
        $product_id = (int) get_option( 'bpai_wc_product_id', 0 );

        if ( $product_id ) {
            $product = wc_get_product( $product_id );
            if ( $product ) return $product_id;
        }

        $product = new WC_Product_Simple();
        $product->set_name( __( 'Booking', 'bookpilot-ai' ) );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'hidden' );
        $product->set_price( 0 );
        $product->set_regular_price( 0 );
        $product->set_virtual( true );
        $product->set_sold_individually( true );
        $product_id = $product->save();

        update_option( 'bpai_wc_product_id', $product_id );
        return $product_id;
    }

    // -------------------------------------------------------------------------
    // AJAX – add to cart
    // -------------------------------------------------------------------------

    public static function handle_add_to_cart() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        if ( ! WC()->cart ) {
            wp_send_json_error( array( 'message' => __( 'WooCommerce cart not available.', 'bookpilot-ai' ) ) );
        }

        $booking_data = array(
            'service_id'     => absint( $_POST['service_id']     ?? 0 ),
            'service_name'   => sanitize_text_field( wp_unslash( $_POST['service_name']   ?? '' ) ),
            'staff_id'       => absint( $_POST['staff_id']       ?? 0 ),
            'staff_name'     => sanitize_text_field( wp_unslash( $_POST['staff_name']     ?? '' ) ),
            'booking_date'   => sanitize_text_field( wp_unslash( $_POST['booking_date']   ?? '' ) ),
            'start_time'     => sanitize_text_field( wp_unslash( $_POST['start_time']     ?? '' ) ),
            'end_time'       => sanitize_text_field( wp_unslash( $_POST['end_time']       ?? '' ) ),
            'customer_name'  => sanitize_text_field( wp_unslash( $_POST['customer_name']  ?? '' ) ),
            'customer_email' => sanitize_email( wp_unslash( $_POST['customer_email']      ?? '' ) ),
            'customer_phone' => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
            'notes'          => sanitize_textarea_field( wp_unslash( $_POST['notes']      ?? '' ) ),
            'total_price'    => round( floatval( $_POST['total_price']        ?? 0 ), 2 ),
            'coupon_code'    => sanitize_text_field( wp_unslash( $_POST['coupon_code']    ?? '' ) ),
            'discount'       => round( floatval( $_POST['discount']           ?? 0 ), 2 ),
        );

        if ( ! $booking_data['service_id'] || ! $booking_data['booking_date'] || ! $booking_data['start_time'] ) {
            wp_send_json_error( array( 'message' => __( 'Missing required booking details.', 'bookpilot-ai' ) ) );
        }

        $product_id = self::get_or_create_product();

        // Remove any existing booking from the cart so only one slot is reserved
        foreach ( WC()->cart->get_cart() as $key => $item ) {
            if ( ! empty( $item['bpai_booking'] ) ) {
                WC()->cart->remove_cart_item( $key );
            }
        }

        $cart_key = WC()->cart->add_to_cart(
            $product_id,
            1,          // qty
            0,          // variation id
            array(),    // variation
            array( 'bpai_booking' => $booking_data )
        );

        if ( $cart_key ) {
            wp_send_json_success( array( 'checkout_url' => wc_get_checkout_url() ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not add booking to cart. Please try again.', 'bookpilot-ai' ) ) );
        }
    }

    // -------------------------------------------------------------------------
    // Cart hooks
    // -------------------------------------------------------------------------

    /**
     * The booking array is passed as the 5th argument to add_to_cart() and
     * already lands inside $cart_item_data — nothing extra to do here.
     */
    public static function add_cart_item_data( $cart_item_data, $product_id ) {
        return $cart_item_data;
    }

    /**
     * Display booking details inside the cart and checkout pages.
     */
    public static function get_item_data( $item_data, $cart_item ) {
        if ( empty( $cart_item['bpai_booking'] ) ) return $item_data;

        $b = $cart_item['bpai_booking'];

        $rows = array(
            __( 'Service', 'bookpilot-ai' ) => $b['service_name'] ?? '',
            __( 'Staff',   'bookpilot-ai' ) => $b['staff_name']   ?? '',
            __( 'Date',    'bookpilot-ai' ) => $b['booking_date'] ?? '',
            __( 'Time',    'bookpilot-ai' ) => trim( ( $b['start_time'] ?? '' ) . ' – ' . ( $b['end_time'] ?? '' ), ' –' ),
        );

        foreach ( $rows as $key => $value ) {
            if ( $value !== '' ) {
                $item_data[] = array( 'key' => $key, 'value' => wc_clean( $value ) );
            }
        }

        return $item_data;
    }

    /**
     * Set the cart item price to the booking total so WooCommerce charges the
     * correct amount.
     */
    public static function set_cart_item_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

        foreach ( $cart->get_cart() as $cart_item ) {
            if ( ! empty( $cart_item['bpai_booking'] ) ) {
                $price = floatval( $cart_item['bpai_booking']['total_price'] ?? 0 );
                $cart_item['data']->set_price( $price );
            }
        }
    }

    // -------------------------------------------------------------------------
    // Order hooks
    // -------------------------------------------------------------------------

    /**
     * Copy booking data into order item meta so it survives cart clearing.
     */
    public static function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( empty( $values['bpai_booking'] ) ) return;

        $b = $values['bpai_booking'];
        foreach ( $b as $key => $value ) {
            $item->add_meta_data( '_bpai_' . $key, $value, true );
        }
        // Flag so we can find these items later
        $item->add_meta_data( '_bpai_booking', '1', true );
    }

    /**
     * Create a WPBP booking record when a WooCommerce order is placed.
     *
     * We write directly to the DB here instead of going through
     * BPAI_Booking_Manager::create_booking() because:
     *  - Availability was already validated when the customer selected the slot.
     *  - Re-running the check can produce false negatives (e.g. the staff has
     *    no timeslot template, or the slot count changed between cart & checkout).
     *  - The manager also re-applies coupons; discounts are already baked into
     *    the price the customer paid via WooCommerce.
     */
    public static function create_booking_from_order( $order_id, $posted_data, $order ) {
        // Re-fetch from DB to guarantee all line-item meta is present.
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $db = new BPAI_Database();

        foreach ( $order->get_items() as $item ) {
            // Only process our booking items.
            if ( ! $item->get_meta( '_bpai_booking' ) ) continue;

            // Idempotency guard — never create two bookings for the same order item.
            if ( $item->get_meta( '_bpai_booking_id' ) ) continue;

            $service_id   = (int) $item->get_meta( '_bpai_service_id' );
            $staff_id     = (int) $item->get_meta( '_bpai_staff_id' );
            $booking_date = $item->get_meta( '_bpai_booking_date' );
            $start_time   = $item->get_meta( '_bpai_start_time' );

            // Skip silently if critical data is missing (shouldn't happen in normal flow).
            if ( ! $service_id || ! $booking_date || ! $start_time ) continue;

            // Use the end_time that was stored at add-to-cart time; fall back to
            // recalculating from the staff's timeslot template duration.
            $end_time = $item->get_meta( '_bpai_end_time' );
            if ( ! $end_time ) {
                $duration = 60; // default 1 hour
                if ( $staff_id ) {
                    $staff = $db->get_staff( $staff_id );
                    if ( $staff && ! empty( $staff->timeslot_template_id ) ) {
                        $template = $db->get_timeslot_template( absint( $staff->timeslot_template_id ) );
                        if ( $template ) $duration = absint( $template->slot_duration );
                    }
                }
                $end_time = gmdate( 'H:i', strtotime( $booking_date . ' ' . $start_time ) + $duration * 60 );
            }

            // Fall back to WooCommerce billing details if the customer's data was
            // not captured (e.g. guest checkout with no separate booking fields).
            $customer_name  = (string) $item->get_meta( '_bpai_customer_name' );
            $customer_email = (string) $item->get_meta( '_bpai_customer_email' );
            $customer_phone = (string) $item->get_meta( '_bpai_customer_phone' );

            if ( $customer_name === '' ) {
                $customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
            }
            if ( $customer_email === '' ) {
                $customer_email = $order->get_billing_email();
            }
            if ( $customer_phone === '' ) {
                $customer_phone = $order->get_billing_phone();
            }

            $booking_id = $db->create_booking( array(
                'service_id'      => $service_id,
                'staff_id'        => $staff_id,
                'customer_name'   => sanitize_text_field( $customer_name ),
                'customer_email'  => sanitize_email( $customer_email ),
                'customer_phone'  => sanitize_text_field( $customer_phone ),
                'booking_date'    => sanitize_text_field( $booking_date ),
                'start_time'      => sanitize_text_field( $start_time ),
                'end_time'        => sanitize_text_field( $end_time ),
                'status'          => 'pending',
                'payment_status'  => 'unpaid',
                'payment_method'  => 'woocommerce',
                'total_price'     => round( floatval( $item->get_meta( '_bpai_total_price' ) ), 2 ),
                'notes'           => sanitize_textarea_field( (string) $item->get_meta( '_bpai_notes' ) ),
                'coupon_code'     => sanitize_text_field( (string) $item->get_meta( '_bpai_coupon_code' ) ),
                'discount_amount' => round( floatval( $item->get_meta( '_bpai_discount' ) ), 2 ),
            ) );

            if ( ! $booking_id ) continue;

            // Link the booking ID to the order item for status sync.
            $item->update_meta_data( '_bpai_booking_id', $booking_id );
            $item->save();

            // Send the booking confirmation email.
            $notifications = new BPAI_Notifications();
            $notifications->send_booking_confirmation( $booking_id );

            $order->add_order_note( sprintf(
                /* translators: %s is the zero-padded booking ID */
                __( 'BookPilot AI: Booking #%s created.', 'bookpilot-ai' ),
                str_pad( $booking_id, 6, '0', STR_PAD_LEFT )
            ) );
        }
    }

    /**
     * Keep the booking status in sync when the WooCommerce order status changes.
     */
    public static function sync_booking_status( $order_id, $from, $to, $order ) {
        $map = array(
            'pending'    => array( 'status' => 'pending',   'payment_status' => 'unpaid' ),
            'on-hold'    => array( 'status' => 'pending',   'payment_status' => 'unpaid' ),
            'processing' => array( 'status' => 'confirmed', 'payment_status' => 'paid'   ),
            'completed'  => array( 'status' => 'completed', 'payment_status' => 'paid'   ),
            'cancelled'  => array( 'status' => 'cancelled', 'payment_status' => 'unpaid' ),
            'refunded'   => array( 'status' => 'cancelled', 'payment_status' => 'unpaid' ),
            'failed'     => array( 'status' => 'cancelled', 'payment_status' => 'unpaid' ),
        );

        if ( ! isset( $map[ $to ] ) ) return;

        // Re-fetch to ensure item meta (including _bpai_booking_id) is loaded from DB.
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        $db = new BPAI_Database();

        foreach ( $order->get_items() as $item ) {
            $booking_id = (int) $item->get_meta( '_bpai_booking_id' );
            if ( ! $booking_id ) continue;

            $db->update_booking( $booking_id, $map[ $to ] );
        }
    }

    // -------------------------------------------------------------------------
    // Order item meta display
    // -------------------------------------------------------------------------

    /**
     * Keys that should never be shown in the order details UI.
     * These are internal IDs and flags used for processing only.
     */
    public static function hidden_order_itemmeta( $hidden ) {
        $hidden[] = '_bpai_booking';
        $hidden[] = '_bpai_booking_id';
        $hidden[] = '_bpai_service_id';
        $hidden[] = '_bpai_staff_id';
        $hidden[] = '_bpai_discount';
        $hidden[] = '_bpai_coupon_code';
        return $hidden;
    }

    /**
     * Replace raw meta keys with human-readable labels in order details.
     */
    public static function display_meta_key( $display_key, $meta, $item ) {
        $labels = array(
            '_bpai_service_name'   => __( 'Service',          'bookpilot-ai' ),
            '_bpai_staff_name'     => __( 'Staff Member',     'bookpilot-ai' ),
            '_bpai_booking_date'   => __( 'Appointment Date', 'bookpilot-ai' ),
            '_bpai_start_time'     => __( 'Start Time',       'bookpilot-ai' ),
            '_bpai_end_time'       => __( 'End Time',         'bookpilot-ai' ),
            '_bpai_customer_name'  => __( 'Customer Name',    'bookpilot-ai' ),
            '_bpai_customer_email' => __( 'Customer Email',   'bookpilot-ai' ),
            '_bpai_customer_phone' => __( 'Customer Phone',   'bookpilot-ai' ),
            '_bpai_total_price'    => __( 'Booking Total',    'bookpilot-ai' ),
            '_bpai_notes'          => __( 'Notes',            'bookpilot-ai' ),
        );

        return $labels[ $meta->key ] ?? $display_key;
    }

    /**
     * Format meta values for display (e.g. price with currency symbol).
     */
    public static function display_meta_value( $display_value, $meta, $item ) {
        if ( $meta->key === '_bpai_total_price' ) {
            $symbol = get_option( 'bpai_currency_symbol', '$' );
            return esc_html( $symbol . number_format( floatval( $meta->value ), 2 ) );
        }

        return $display_value;
    }
}
