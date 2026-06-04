<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Payment processing: PayPal, Stripe (stub), WooCommerce (stub), Cash/Offline.
 */
class BPAI_Payment {

    /** @var BPAI_Database */
    private $db;

    public function __construct() {
        $this->db = new BPAI_Database();
        // Hook PayPal IPN listener
        add_action( 'init', array( $this, 'listen_for_paypal_ipn' ) );
        // Hook Stripe webhook listener
        add_action( 'init', array( $this, 'listen_for_stripe_webhook' ) );
    }

    /**
     * Return an array of enabled payment methods.
     *
     * @return array  Keys: method slug, values: display label.
     */
    public function get_payment_methods() {
        $methods = array();

        if ( get_option( 'bpai_enable_paypal', 0 ) ) {
            $methods['paypal'] = __( 'PayPal', 'bookpilot-ai' );
        }

        if ( get_option( 'bpai_enable_stripe', 0 ) ) {
            $methods['stripe'] = __( 'Credit / Debit Card (Stripe)', 'bookpilot-ai' );
        }

        if ( get_option( 'bpai_enable_cash', 1 ) ) {
            $methods['cash'] = __( 'Cash / Pay on Arrival', 'bookpilot-ai' );
        }

        // WooCommerce – only expose if enabled in settings AND WC is active
        if ( get_option( 'bpai_enable_woocommerce', 0 ) && class_exists( 'WooCommerce' ) ) {
            $methods['woocommerce'] = __( 'WooCommerce Checkout', 'bookpilot-ai' );
        }

        // Ensure there is always at least one method available
        if ( empty( $methods ) ) {
            $methods['cash'] = __( 'Cash / Pay on Arrival', 'bookpilot-ai' );
        }

        return $methods;
    }

    // =========================================================================
    // PayPal
    // =========================================================================

    /**
     * Build and return the PayPal payment URL for a booking.
     *
     * @param int   $booking_id
     * @param float $amount
     * @return string PayPal URL or empty string on failure.
     */
    public function process_paypal_payment( $booking_id, $amount ) {
        $paypal_email = get_option( 'bpai_paypal_email', '' );
        if ( empty( $paypal_email ) ) {
            return '';
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return '';
        }

        $sandbox  = (bool) get_option( 'bpai_paypal_sandbox', 1 );
        $base_url = $sandbox
            ? 'https://www.sandbox.paypal.com/cgi-bin/webscr'
            : 'https://www.paypal.com/cgi-bin/webscr';

        $currency = strtoupper( get_option( 'bpai_currency', 'USD' ) );

        $return_url = add_query_arg( array(
            'bpai_payment' => 'success',
            'booking_id'   => absint( $booking_id ),
            'bpai_nonce'   => wp_create_nonce( 'bpai_paypal_return_' . absint( $booking_id ) ),
        ), get_bloginfo( 'url' ) );

        $cancel_url = add_query_arg( array(
            'bpai_payment' => 'cancel',
            'booking_id'   => absint( $booking_id ),
        ), get_bloginfo( 'url' ) );

        $notify_url = add_query_arg( array(
            'bpai_ipn' => '1',
        ), admin_url( 'admin-ajax.php' ) );

        $params = array(
            'cmd'           => '_xclick',
            'business'      => $paypal_email,
            'item_name'     => sprintf(
                /* translators: 1: zero-padded booking ID, 2: service name */
                __( 'Booking #%1$s – %2$s', 'bookpilot-ai' ),
                str_pad( $booking_id, 6, '0', STR_PAD_LEFT ),
                $booking->service_name
            ),
            'item_number'   => $booking_id,
            'amount'        => number_format( floatval( $amount ), 2, '.', '' ),
            'currency_code' => $currency,
            'return'        => $return_url,
            'cancel_return' => $cancel_url,
            'notify_url'    => $notify_url,
            'custom'        => $booking_id,
            'no_shipping'   => 1,
        );

        return $base_url . '?' . http_build_query( $params );
    }

    /**
     * Listen for PayPal IPN on every request.
     */
    public function listen_for_paypal_ipn() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- PayPal IPN is an external server-to-server callback; nonce verification is not applicable.
        if ( ! empty( $_GET['bpai_ipn'] ) ) {
            $this->handle_paypal_ipn();
            exit;
        }
    }

    /**
     * Verify and process a PayPal IPN notification.
     */
    public function handle_paypal_ipn() {
        // Read the IPN post data
        $raw_post = file_get_contents( 'php://input' );
        if ( empty( $raw_post ) ) {
            status_header( 400 );
            return;
        }

        // Verify with PayPal
        $sandbox  = (bool) get_option( 'bpai_paypal_sandbox', 1 );
        $ipn_url  = $sandbox
            ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr'
            : 'https://ipnpb.paypal.com/cgi-bin/webscr';

        $response = wp_remote_post( $ipn_url, array(
            'method'  => 'POST',
            'timeout' => 30,
            'body'    => 'cmd=_notify-validate&' . $raw_post,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
        ) );

        if ( is_wp_error( $response ) || wp_remote_retrieve_body( $response ) !== 'VERIFIED' ) {
            status_header( 400 );
            return;
        }

        // Parse IPN fields
        parse_str( $raw_post, $ipn_data );

        $payment_status = strtolower( $ipn_data['payment_status'] ?? '' );
        $booking_id     = absint( $ipn_data['custom'] ?? 0 );

        if ( ! $booking_id ) {
            status_header( 400 );
            return;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            status_header( 400 );
            return;
        }

        // Verify amount
        $paid_amount = floatval( $ipn_data['mc_gross'] ?? 0 );
        $expected    = floatval( $booking->total_price );
        if ( abs( $paid_amount - $expected ) > 0.01 ) {
            status_header( 400 );
            return;
        }

        if ( $payment_status === 'completed' ) {
            $this->db->update_booking( $booking_id, array(
                'payment_status' => 'paid',
                'payment_method' => 'paypal',
                'status'         => 'confirmed',
            ) );

            do_action( 'bpai_payment_completed', $booking_id, 'paypal', $paid_amount );
        } elseif ( in_array( $payment_status, array( 'refunded', 'reversed', 'chargedback' ), true ) ) {
            $this->db->update_booking( $booking_id, array(
                'payment_status' => 'refunded',
            ) );
        }

        status_header( 200 );
    }

    // =========================================================================
    // Stripe (placeholder – requires stripe-php SDK or direct API calls)
    // =========================================================================

    /**
     * Create a Stripe PaymentIntent and return the client secret.
     * Requires the Stripe PHP library to be present.
     *
     * @param int   $booking_id
     * @param float $amount
     * @return array  [ 'client_secret' => string ] or [ 'error' => string ]
     */
    public function process_stripe_payment( $booking_id, $amount ) {
        $secret_key = get_option( 'bpai_stripe_secret_key', '' );
        if ( empty( $secret_key ) ) {
            return array( 'error' => __( 'Stripe is not configured.', 'bookpilot-ai' ) );
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return array( 'error' => __( 'Booking not found.', 'bookpilot-ai' ) );
        }

        $currency    = strtolower( get_option( 'bpai_currency', 'USD' ) );
        $amount_cent = (int) round( floatval( $amount ) * 100 );

        $response = wp_remote_post( 'https://api.stripe.com/v1/payment_intents', array(
            'method'  => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $secret_key,
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ),
            'body' => array(
                'amount'   => $amount_cent,
                'currency' => $currency,
                'metadata' => array(
                    'booking_id'    => $booking_id,
                    'customer_name' => $booking->customer_name,
                ),
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array( 'error' => $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $body['error'] ) ) {
            return array( 'error' => $body['error']['message'] ?? __( 'Stripe error.', 'bookpilot-ai' ) );
        }

        return array( 'client_secret' => $body['client_secret'] ?? '' );
    }

    /**
     * Listen for Stripe webhook on every request (?bpai_stripe_wh=1).
     */
    public function listen_for_stripe_webhook() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Stripe webhooks are external server-to-server callbacks; nonce verification is not applicable.
        if ( ! empty( $_GET['bpai_stripe_wh'] ) ) {
            $this->handle_stripe_webhook();
            exit;
        }
    }

    /**
     * Handle Stripe webhook events with signature verification.
     */
    public function handle_stripe_webhook() {
        $wh_secret = get_option( 'bpai_stripe_webhook_secret', '' );

        // Mandatory: refuse to process the webhook unless a signing secret is configured.
        // Without this, the public endpoint could be hit by anyone to flip booking
        // payment_status/status, since this callback is authenticated only by the
        // Stripe-Signature HMAC.
        if ( empty( $wh_secret ) ) {
            status_header( 401 );
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Stripe webhook signature must be kept verbatim for HMAC comparison; sanitizing would corrupt the hash.
        $sig = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) ? wp_unslash( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) : '';
        if ( empty( $sig ) ) {
            status_header( 401 );
            return;
        }

        $payload = file_get_contents( 'php://input' );

        $timestamp  = null;
        $signatures = array();

        foreach ( explode( ',', $sig ) as $part ) {
            $part = trim( $part );
            if ( strncmp( $part, 't=', 2 ) === 0 ) {
                $timestamp = substr( $part, 2 );
            } elseif ( strncmp( $part, 'v1=', 3 ) === 0 ) {
                $signatures[] = substr( $part, 3 );
            }
        }

        if ( $timestamp === null || empty( $signatures ) ) {
            status_header( 400 );
            return;
        }

        $signed_payload = $timestamp . '.' . $payload;
        $expected       = hash_hmac( 'sha256', $signed_payload, $wh_secret );

        $signature_valid = false;
        foreach ( $signatures as $candidate ) {
            if ( hash_equals( $expected, $candidate ) ) {
                $signature_valid = true;
                break;
            }
        }

        if ( ! $signature_valid ) {
            status_header( 400 );
            return;
        }

        $event = json_decode( $payload, true );
        if ( empty( $event['type'] ) ) {
            status_header( 400 );
            return;
        }

        if ( $event['type'] === 'payment_intent.succeeded' ) {
            $intent     = $event['data']['object'];
            $booking_id = absint( isset( $intent['metadata']['booking_id'] ) ? $intent['metadata']['booking_id'] : 0 );

            if ( $booking_id ) {
                $this->db->update_booking( $booking_id, array(
                    'payment_status' => 'paid',
                    'payment_method' => 'stripe',
                    'status'         => 'confirmed',
                ) );
                do_action( 'bpai_payment_completed', $booking_id, 'stripe', floatval( $intent['amount'] ) / 100 );
            }
        } elseif ( $event['type'] === 'payment_intent.payment_failed' ) {
            $intent     = $event['data']['object'];
            $booking_id = absint( isset( $intent['metadata']['booking_id'] ) ? $intent['metadata']['booking_id'] : 0 );

            if ( $booking_id ) {
                $this->db->update_booking( $booking_id, array(
                    'payment_status' => 'failed',
                    'status'         => 'cancelled',
                ) );
            }
        }

        status_header( 200 );
    }

    // =========================================================================
    // WooCommerce (placeholder)
    // =========================================================================

    /**
     * Create a WooCommerce order for a booking and return the checkout URL.
     *
     * @param int   $booking_id
     * @param float $amount
     * @return string Checkout URL or empty string.
     */
    public function process_woocommerce_payment( $booking_id, $amount ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return '';
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return '';
        }

        // Create a product if it doesn't exist
        $product_id = get_option( 'bpai_wc_product_id', 0 );
        if ( ! $product_id || ! wc_get_product( $product_id ) ) {
            $product = new WC_Product_Simple();
            $product->set_name( __( 'Booking Service', 'bookpilot-ai' ) );
            $product->set_regular_price( $amount );
            $product->set_catalog_visibility( 'hidden' );
            $product->set_virtual( true );
            $product_id = $product->save();
            update_option( 'bpai_wc_product_id', $product_id );
        } else {
            $product = wc_get_product( $product_id );
            $product->set_regular_price( $amount );
            $product->save();
        }

        // Add to cart and redirect to checkout
        WC()->cart->empty_cart();
        WC()->cart->add_to_cart( $product_id, 1, 0, array(), array(
            'bpai_booking_id' => $booking_id,
        ) );

        return wc_get_checkout_url();
    }

    // =========================================================================
    // Cash / Offline
    // =========================================================================

    /**
     * Mark a booking as awaiting offline payment.
     *
     * @param int $booking_id
     * @return bool
     */
    public function handle_offline_payment( $booking_id ) {
        return $this->db->update_booking( $booking_id, array(
            'payment_status' => 'pending',
            'payment_method' => 'cash',
            'status'         => 'confirmed',
        ) );
    }

    // =========================================================================
    // Shared helper
    // =========================================================================

    /**
     * Process payment for a booking based on the selected method.
     *
     * @param int    $booking_id
     * @param string $method  paypal|stripe|cash|woocommerce
     * @param float  $amount
     * @return array  [ 'success' => bool, 'redirect' => string, 'error' => string ]
     */
    public function process_payment( $booking_id, $method, $amount ) {
        switch ( $method ) {
            case 'paypal':
                $url = $this->process_paypal_payment( $booking_id, $amount );
                if ( $url ) {
                    return array( 'success' => true, 'redirect' => $url, 'error' => '' );
                }
                return array( 'success' => false, 'redirect' => '', 'error' => __( 'PayPal configuration error.', 'bookpilot-ai' ) );

            case 'stripe':
                $result = $this->process_stripe_payment( $booking_id, $amount );
                if ( isset( $result['error'] ) ) {
                    return array( 'success' => false, 'redirect' => '', 'error' => $result['error'] );
                }
                return array( 'success' => true, 'redirect' => '', 'client_secret' => $result['client_secret'], 'error' => '' );

            case 'woocommerce':
                $url = $this->process_woocommerce_payment( $booking_id, $amount );
                if ( $url ) {
                    return array( 'success' => true, 'redirect' => $url, 'error' => '' );
                }
                return array( 'success' => false, 'redirect' => '', 'error' => __( 'WooCommerce is not active.', 'bookpilot-ai' ) );

            case 'cash':
            default:
                $this->handle_offline_payment( $booking_id );
                return array( 'success' => true, 'redirect' => '', 'error' => '' );
        }
    }
}
