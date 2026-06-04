<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Front-end assets and public-facing AJAX handlers.
 */
class BPAI_Public {

    public static function init() {
        $instance = new self();
        add_action( 'wp_enqueue_scripts', array( $instance, 'enqueue_scripts' ) );

        // Public AJAX — logged in and guests
        $ajax_actions = array(
            'bpai_get_available_dates',
            'bpai_get_available_slots',
            'bpai_apply_coupon',
            'bpai_create_booking',
            'bpai_get_booking_details',
            'bpai_cancel_booking',
            'bpai_get_staff_by_service',
            'bpai_filter_staff',
            'bpai_get_services_by_staff',
        );

        foreach ( $ajax_actions as $action ) {
            add_action( 'wp_ajax_' . $action,        array( $instance, 'handle_' . $action ) );
            add_action( 'wp_ajax_nopriv_' . $action, array( $instance, 'handle_' . $action ) );
        }

        // Payment return handler
        add_action( 'init', array( $instance, 'handle_payment_return' ) );
    }

    // =========================================================================
    // ASSETS
    // =========================================================================

    public function enqueue_scripts() {
        // Load on pages with the shortcode OR Elementor widget
        global $post;
        $load = false;
        if ( is_a( $post, 'WP_Post' ) ) {
            if (
                has_shortcode( $post->post_content, 'bpai_booking_form' ) ||
                has_shortcode( $post->post_content, 'bpai_booking_list' ) ||
                ( defined( 'ELEMENTOR_VERSION' ) && \Elementor\Plugin::$instance->documents->get( $post->ID )?->is_built_with_elementor() )
            ) {
                $load = true;
            }
        }
        if ( ! $load ) return;

        wp_enqueue_style( 'bpai-public', BPAI_PLUGIN_URL . 'public/css/public.css', array(), BPAI_VERSION . '.4' );

        // Flatpickr calendar
        wp_enqueue_style( 'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.css', array(), '4.6.13' );
        wp_enqueue_script( 'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.js', array(), '4.6.13', true );

        // Stripe.js — loaded only when Stripe is enabled
        // Stripe.js MUST be loaded from js.stripe.com for PCI DSS compliance; bundling locally is prohibited.
        $stripe_publishable_key = '';
        if ( get_option( 'bpai_enable_stripe', 0 ) ) {
            // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent
            wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Stripe.js CDN does not use version params; always serves latest.
            $stripe_publishable_key = get_option( 'bpai_stripe_publishable_key', '' );
        }

        $deps = array( 'jquery', 'flatpickr' );
        if ( get_option( 'bpai_enable_stripe', 0 ) ) {
            $deps[] = 'stripe-js';
        }

        wp_enqueue_script( 'bpai-public', BPAI_PLUGIN_URL . 'public/js/public.js', $deps, BPAI_VERSION . '.4', true );

        $db              = new BPAI_Database();
        $payment_handler = new BPAI_Payment();

        wp_localize_script( 'bpai-public', 'bpaiPublic', array(
            'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
            'nonce'                 => wp_create_nonce( 'bpai_public_nonce' ),
            'currencySymbol'        => get_option( 'bpai_currency_symbol', '$' ),
            'dateFormat'            => get_option( 'bpai_date_format', 'Y-m-d' ),
            'timeFormat'            => get_option( 'bpai_time_format', 'H:i' ),
            'enableCoupons'         => (bool) get_option( 'bpai_enable_coupons', 1 ),
            'paymentMethods'        => $payment_handler->get_payment_methods(),
            'stripePublishableKey'  => $stripe_publishable_key,
            'i18n'                  => array(
                'selectService'      => __( 'Please select a service.', 'bookpilot-ai' ),
                'selectStaff'        => __( 'Please select a staff member.', 'bookpilot-ai' ),
                'selectDate'         => __( 'Please select a date.', 'bookpilot-ai' ),
                'selectTime'         => __( 'Please select a time slot.', 'bookpilot-ai' ),
                'enterName'          => __( 'Please enter your name.', 'bookpilot-ai' ),
                'enterEmail'         => __( 'Please enter a valid email.', 'bookpilot-ai' ),
                'acceptTerms'        => __( 'Please accept the terms.', 'bookpilot-ai' ),
                'bookingSuccess'     => __( 'Booking confirmed!', 'bookpilot-ai' ),
                'loadingSlots'       => __( 'Loading available slots...', 'bookpilot-ai' ),
                'applying'           => __( 'Applying...', 'bookpilot-ai' ),
                'submitting'         => __( 'Submitting...', 'bookpilot-ai' ),
                'noSlotsAvailable'   => __( 'No available slots on this date.', 'bookpilot-ai' ),
                'processingPayment'  => __( 'Processing payment...', 'bookpilot-ai' ),
                'stripeNotLoaded'    => __( 'Payment library not loaded. Please refresh and try again.', 'bookpilot-ai' ),
                'cardIncomplete'     => __( 'Please complete your card details.', 'bookpilot-ai' ),
            ),
        ) );
    }

    /**
     * Enqueue Staff widget assets on demand (used by the [bpai_staff] shortcode
     * so it works on non-Elementor page builders). Idempotent.
     *
     * @param bool $needs_booking Also load the booking-modal flow assets.
     */
    public static function enqueue_staff_assets( $needs_booking = false ) {
        if ( ! wp_style_is( 'bpai-staff-widget', 'enqueued' ) ) {
            wp_enqueue_style( 'bpai-staff-widget', BPAI_PLUGIN_URL . 'elementor/css/staff-widget.css', array(), BPAI_VERSION . '.3' );
        }
        if ( ! wp_script_is( 'bpai-staff-widget', 'enqueued' ) ) {
            wp_enqueue_script( 'bpai-staff-widget', BPAI_PLUGIN_URL . 'elementor/js/staff-widget.js', array( 'jquery' ), BPAI_VERSION . '.2', true );
            wp_localize_script( 'bpai-staff-widget', 'bpaiStaffData', array(
                'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
                'currencySymbol' => get_option( 'bpai_currency_symbol', '$' ),
                'i18n'           => array(
                    'loading'    => __( 'Loading…', 'bookpilot-ai' ),
                    'error'      => __( 'Something went wrong. Please try again.', 'bookpilot-ai' ),
                    'noServices' => __( 'This staff member has no bookable services yet.', 'bookpilot-ai' ),
                ),
            ) );
        }

        if ( ! $needs_booking ) {
            return;
        }

        // Booking modal flow assets (widget.js + flatpickr + localized data).
        if ( ! wp_style_is( 'flatpickr', 'enqueued' ) ) {
            wp_enqueue_style( 'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.css', array(), '4.6.13' );
        }
        if ( ! wp_script_is( 'flatpickr', 'enqueued' ) ) {
            wp_enqueue_script( 'flatpickr', BPAI_PLUGIN_URL . 'public/lib/flatpickr/flatpickr.min.js', array(), '4.6.13', true );
        }
        if ( ! wp_style_is( 'bpai-elementor-widget', 'enqueued' ) ) {
            wp_enqueue_style( 'bpai-elementor-widget', BPAI_PLUGIN_URL . 'elementor/css/widget.css', array(), BPAI_VERSION . '.5' );
        }
        if ( ! wp_script_is( 'bpai-elementor-widget', 'enqueued' ) ) {
            $deps = array( 'jquery', 'flatpickr' );
            if ( get_option( 'bpai_enable_stripe', 0 ) ) {
                // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent, WordPress.WP.EnqueuedResourceParameters.MissingVersion
                wp_enqueue_script( 'stripe-js', 'https://js.stripe.com/v3/', array(), null, true );
                $deps[] = 'stripe-js';
            }
            wp_enqueue_script( 'bpai-elementor-widget', BPAI_PLUGIN_URL . 'elementor/js/widget.js', $deps, BPAI_VERSION . '.11', true );
            if ( function_exists( 'bpai_widget_localized_data' ) ) {
                wp_localize_script( 'bpai-elementor-widget', 'bpaiWidgetData', bpai_widget_localized_data() );
            }
        }
    }

    // =========================================================================
    // AJAX HANDLERS
    // =========================================================================

    /**
     * Get available dates for a month/year/service/staff combo.
     */
    public function handle_bpai_get_available_dates() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $service_id = absint( $_POST['service_id'] ?? 0 );
        $staff_id   = absint( $_POST['staff_id'] ?? 0 );
        $month      = absint( $_POST['month'] ?? gmdate( 'n' ) );
        $year       = absint( $_POST['year'] ?? gmdate( 'Y' ) );

        $availability   = new BPAI_Availability();
        $available_dates = $availability->get_available_dates( $service_id, $staff_id, $month, $year );

        wp_send_json_success( array( 'available_dates' => $available_dates ) );
    }

    /**
     * Get available time slots for a specific date.
     */
    public function handle_bpai_get_available_slots() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $service_id = absint( $_POST['service_id'] ?? 0 );
        $staff_id   = absint( $_POST['staff_id'] ?? 0 );
        $date       = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) );

        if ( ! $service_id || ! $date ) {
            wp_send_json_error( array( 'message' => __( 'Missing required parameters.', 'bookpilot-ai' ) ) );
        }

        // Auto-pick first available staff when none specified (calendar view)
        if ( ! $staff_id ) {
            $db         = new BPAI_Database();
            $staff_list = $db->get_staff_by_service( $service_id );
            if ( empty( $staff_list ) ) {
                wp_send_json_error( array( 'message' => __( 'No staff available for this service.', 'bookpilot-ai' ) ) );
            }
            $staff_id = absint( $staff_list[0]->id );
        }

        $availability = new BPAI_Availability();
        $slots        = $availability->get_available_slots( $service_id, $staff_id, $date );

        wp_send_json_success( array( 'slots' => $slots, 'staff_id' => $staff_id ) );
    }

    /**
     * Apply a coupon code and return discount.
     */
    public function handle_bpai_apply_coupon() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $code    = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );
        $price   = floatval( $_POST['service_price'] ?? 0 );
        $manager = new BPAI_Booking_Manager();
        $result  = $manager->apply_coupon( $code, $price );

        if ( $result['valid'] ) {
            wp_send_json_success( array(
                'message'  => $result['message'],
                'discount' => $result['discount'],
                'total'    => max( 0, $price - $result['discount'] ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => $result['message'] ) );
        }
    }

    /**
     * Create a booking from the public form.
     */
    public function handle_bpai_create_booking() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        if ( get_option( 'bpai_enable_user_accounts', 0 ) && ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in to make a booking.', 'bookpilot-ai' ) ) );
        }

        $data    = array(
            'service_id'     => absint( $_POST['service_id'] ?? 0 ),
            'staff_id'       => absint( $_POST['staff_id'] ?? 0 ),
            'customer_name'  => sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? '' ) ),
            'customer_email' => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
            'customer_phone' => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
            'booking_date'   => sanitize_text_field( wp_unslash( $_POST['booking_date'] ?? '' ) ),
            'start_time'     => sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) ),
            'payment_method' => sanitize_text_field( wp_unslash( $_POST['payment_method'] ?? 'cash' ) ),
            'notes'          => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'coupon_code'    => sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) ),
        );

        $manager = new BPAI_Booking_Manager();
        $result  = $manager->create_booking( $data );

        if ( ! $result['success'] ) {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }

        $booking_id = $result['booking_id'];
        $response   = array(
            'booking_id'  => $booking_id,
            'booking_ref' => '#' . str_pad( $booking_id, 6, '0', STR_PAD_LEFT ),
            'total_price' => $result['total_price'],
            'message'     => __( 'Booking created successfully!', 'bookpilot-ai' ),
        );

        // Handle payment redirect
        $payment_method = $data['payment_method'];
        if ( $payment_method !== 'cash' ) {
            $payment_handler = new BPAI_Payment();
            $pay_result      = $payment_handler->process_payment( $booking_id, $payment_method, $result['total_price'] );
            if ( $pay_result['success'] && ! empty( $pay_result['redirect'] ) ) {
                $response['redirect'] = $pay_result['redirect'];
            } elseif ( isset( $pay_result['client_secret'] ) ) {
                $response['client_secret'] = $pay_result['client_secret'];
            }
        }

        // ICS download link
        $response['ics_url'] = add_query_arg( array(
            'bpai_ics'   => 1,
            'booking_id' => $booking_id,
            'nonce'      => wp_create_nonce( 'bpai_ics_' . $booking_id ),
        ), home_url() );

        wp_send_json_success( $response );
    }

    /**
     * Get booking details for the customer (by booking ID + email verification).
     */
    public function handle_bpai_get_booking_details() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $email      = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $db         = new BPAI_Database();
        $booking    = $db->get_booking( $booking_id );

        if ( ! $booking || strtolower( $booking->customer_email ) !== strtolower( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Booking not found.', 'bookpilot-ai' ) ) );
        }

        wp_send_json_success( array( 'booking' => $booking ) );
    }

    /**
     * Customer-initiated cancellation.
     */
    public function handle_bpai_cancel_booking() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $email      = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        $db         = new BPAI_Database();
        $booking    = $db->get_booking( $booking_id );

        if ( ! $booking || strtolower( $booking->customer_email ) !== strtolower( $email ) ) {
            wp_send_json_error( array( 'message' => __( 'Booking not found.', 'bookpilot-ai' ) ) );
        }

        $manager = new BPAI_Booking_Manager();
        $result  = $manager->cancel_booking( $booking_id, __( 'Cancelled by customer.', 'bookpilot-ai' ) );

        if ( $result['success'] ) {
            wp_send_json_success( array( 'message' => __( 'Booking cancelled.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }
    }

    /**
     * Get staff members that offer a given service (for step 2 of the booking form).
     */
    public function handle_bpai_get_staff_by_service() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $service_id = absint( $_POST['service_id'] ?? 0 );
        $db         = new BPAI_Database();
        $staff      = $db->get_staff_by_service( $service_id );

        $staff_data = array_map( function( $s ) {
            return array(
                'id'    => $s->id,
                'name'  => $s->name,
                'photo' => $s->photo,
                'bio'   => $s->bio,
            );
        }, $staff );

        wp_send_json_success( array( 'staff' => $staff_data ) );
    }

    /**
     * Staff widget AJAX filter / pagination handler.
     * Re-renders the grid + list views for a chosen category and page.
     */
    public function handle_bpai_filter_staff() {
        check_ajax_referer( 'bpai_staff_filter', 'nonce' );

        if ( ! class_exists( 'BPAI_Staff_Renderer' ) ) {
            wp_send_json_error( array( 'message' => __( 'Staff renderer unavailable.', 'bookpilot-ai' ) ) );
        }

        // Raw JSON blob; each field is individually sanitised by normalize_config() below.
        $raw        = json_decode( wp_unslash( $_POST['config'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded then each field sanitised.
        $raw        = is_array( $raw ) ? $raw : array();
        $raw        = is_array( $raw ) ? $raw : array();
        $active_cat = absint( $_POST['cat'] ?? 0 );
        $page       = max( 1, absint( $_POST['page'] ?? 1 ) );

        // Re-sanitize the config server-side — never trust the client blindly.
        $cfg  = BPAI_Staff_Renderer::normalize_config( $raw );
        $html = BPAI_Staff_Renderer::render_results( $cfg, $active_cat, $page );

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Return the active services offered by a given staff member.
     * Powers the Staff widget "Book Now" → service picker.
     */
    public function handle_bpai_get_services_by_staff() {
        check_ajax_referer( 'bpai_public_nonce', 'nonce' );

        $staff_id = absint( $_POST['staff_id'] ?? 0 );
        if ( ! $staff_id ) {
            wp_send_json_error( array( 'message' => __( 'Missing staff member.', 'bookpilot-ai' ) ) );
        }

        $db          = new BPAI_Database();
        $service_ids = $db->get_staff_service_ids( $staff_id );
        $services    = array();

        foreach ( $service_ids as $sid ) {
            $svc = $db->get_service( $sid );
            if ( $svc && ( $svc->status ?? 'active' ) === 'active' ) {
                $services[] = array(
                    'id'    => (int) $svc->id,
                    'name'  => $svc->name,
                    'price' => (float) $svc->price,
                );
            }
        }

        wp_send_json_success( array( 'services' => $services ) );
    }

    // =========================================================================
    // ICS / Payment return
    // =========================================================================

    /**
     * Handle PayPal payment return and ICS calendar download.
     */
    public function handle_payment_return() {
        // ICS download
        if ( isset( $_GET['bpai_ics'] ) && isset( $_GET['booking_id'] ) ) {
            $booking_id = absint( $_GET['booking_id'] );
            $nonce      = sanitize_text_field( wp_unslash( $_GET['nonce'] ?? '' ) );

            if ( ! wp_verify_nonce( $nonce, 'bpai_ics_' . $booking_id ) ) {
                wp_die( esc_html__( 'Invalid request.', 'bookpilot-ai' ) );
            }

            $db      = new BPAI_Database();
            $booking = $db->get_booking( $booking_id );

            if ( ! $booking ) {
                wp_die( esc_html__( 'Booking not found.', 'bookpilot-ai' ) );
            }

            $this->output_ics( $booking );
            exit;
        }

        // PayPal return
        if ( isset( $_GET['bpai_payment'] ) ) {
            $status     = sanitize_text_field( wp_unslash( $_GET['bpai_payment'] ) );
            $booking_id = absint( wp_unslash( $_GET['booking_id'] ?? 0 ) );
            $nonce      = sanitize_text_field( wp_unslash( $_GET['bpai_nonce'] ?? '' ) );

            // Verify per-booking nonce to confirm this return URL was legitimately issued.
            if ( $status === 'success' && $booking_id && wp_verify_nonce( $nonce, 'bpai_paypal_return_' . $booking_id ) ) {
                $db = new BPAI_Database();
                $db->update_booking( $booking_id, array( 'payment_status' => 'paid', 'status' => 'confirmed' ) );
            }
        }
    }

    /**
     * Output ICS file for a booking.
     *
     * @param object $booking
     */
    private function output_ics( $booking ) {
        $company    = get_option( 'bpai_company_name', get_bloginfo( 'name' ) );
        $uid        = 'bpai-' . $booking->id . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
        $dtstart    = gmdate( 'Ymd\THis\Z', strtotime( $booking->booking_date . ' ' . $booking->start_time ) );
        $dtend      = gmdate( 'Ymd\THis\Z', strtotime( $booking->booking_date . ' ' . $booking->end_time ) );
        $dtstamp    = gmdate( 'Ymd\THis\Z' );

        $summary = sprintf(
            '%s — %s',
            $booking->service_name,
            $company
        );

        header( 'Content-Type: text/calendar; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=booking-' . $booking->id . '.ics' );

        echo "BEGIN:VCALENDAR\r\n";
        echo "VERSION:2.0\r\n";
        echo "PRODID:-//BookPilot AI//BookPilot AI//EN\r\n";
        echo "BEGIN:VEVENT\r\n";
        echo "UID:" . esc_html( $uid ) . "\r\n";
        echo "DTSTAMP:" . esc_html( $dtstamp ) . "\r\n";
        echo "DTSTART:" . esc_html( $dtstart ) . "\r\n";
        echo "DTEND:" . esc_html( $dtend ) . "\r\n";
        echo "SUMMARY:" . esc_html( $summary ) . "\r\n";
        echo "DESCRIPTION:" . esc_html( 'Staff: ' . ( $booking->staff_name ?: 'N/A' ) ) . "\r\n";
        echo "END:VEVENT\r\n";
        echo "END:VCALENDAR\r\n";
    }
}
