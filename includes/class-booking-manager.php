<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * High-level booking operations: create, update status, cancel, apply coupons.
 */
class BPAI_Booking_Manager {

    /** @var BPAI_Database */
    private $db;

    /** @var BPAI_Availability */
    private $availability;

    /** @var BPAI_Notifications */
    private $notifications;

    public function __construct() {
        $this->db            = new BPAI_Database();
        $this->availability  = new BPAI_Availability();
        $this->notifications = new BPAI_Notifications();
    }

    /**
     * Create a new booking after full validation.
     *
     * @param array $data {
     *     @type int    $service_id
     *     @type int    $staff_id
     *     @type string $customer_name
     *     @type string $customer_email
     *     @type string $customer_phone
     *     @type string $booking_date    Y-m-d
     *     @type string $start_time      H:i
     *     @type string $payment_method  paypal|stripe|cash
     *     @type string $notes
     *     @type string $coupon_code     (optional)
     * }
     * @return array  [ 'success' => bool, 'booking_id' => int, 'error' => string ]
     */
    public function create_booking( $data ) {
        // --- Validate required fields ---
        $required = array( 'service_id', 'customer_name', 'customer_email', 'booking_date', 'start_time' );
        foreach ( $required as $field ) {
            if ( empty( $data[ $field ] ) ) {
                return array(
                    'success'    => false,
                    'booking_id' => 0,
                    /* translators: %s is the name of the required field */
                    'error'      => sprintf( __( 'Required field missing: %s', 'bookpilot-ai' ), $field ),
                );
            }
        }

        if ( ! is_email( $data['customer_email'] ) ) {
            return array( 'success' => false, 'booking_id' => 0, 'error' => __( 'Invalid email address.', 'bookpilot-ai' ) );
        }

        // --- Load service ---
        $service = $this->db->get_service( absint( $data['service_id'] ) );
        if ( ! $service || $service->status !== 'active' ) {
            return array( 'success' => false, 'booking_id' => 0, 'error' => __( 'Service not available.', 'bookpilot-ai' ) );
        }

        // --- Auto-assign staff when "Any Staff" (id=0) is selected ---
        if ( empty( $data['staff_id'] ) ) {
            $staff_list = $this->db->get_staff_by_service( absint( $data['service_id'] ) );
            if ( empty( $staff_list ) ) {
                return array( 'success' => false, 'booking_id' => 0, 'error' => __( 'No staff available for this service.', 'bookpilot-ai' ) );
            }
            $data['staff_id'] = absint( $staff_list[0]->id );
        }

        // --- Calculate end_time from slot template duration ---
        $staff    = $this->db->get_staff( absint( $data['staff_id'] ) );
        $duration = 60; // fallback
        if ( $staff && ! empty( $staff->timeslot_template_id ) ) {
            $template = $this->db->get_timeslot_template( absint( $staff->timeslot_template_id ) );
            if ( $template ) {
                $duration = absint( $template->slot_duration );
            }
        }

        $start_ts = strtotime( $data['booking_date'] . ' ' . $data['start_time'] );
        $end_ts   = $start_ts + ( $duration * 60 );
        $end_time = gmdate( 'H:i', $end_ts );

        // --- Check availability ---
        $is_available = $this->availability->is_slot_available(
            absint( $data['staff_id'] ),
            sanitize_text_field( $data['booking_date'] ),
            sanitize_text_field( $data['start_time'] ),
            $end_time,
            absint( $service->capacity )
        );

        if ( ! $is_available ) {
            return array( 'success' => false, 'booking_id' => 0, 'error' => __( 'The selected time slot is no longer available.', 'bookpilot-ai' ) );
        }

        // --- Handle coupon ---
        $discount_amount = 0.00;
        $coupon_code     = '';
        $base_price      = floatval( $service->price );

        if ( ! empty( $data['coupon_code'] ) && get_option( 'bpai_enable_coupons', 1 ) ) {
            $coupon_result = $this->apply_coupon( $data['coupon_code'], $base_price );
            if ( $coupon_result['valid'] ) {
                $discount_amount = $coupon_result['discount'];
                $coupon_code     = strtoupper( sanitize_text_field( $data['coupon_code'] ) );
            }
        }

        $total_price = max( 0, $base_price - $discount_amount );

        // --- Determine initial status ---
        $payment_method = sanitize_text_field( $data['payment_method'] ?? 'cash' );
        $initial_status = ( $payment_method === 'cash' ) ? 'confirmed' : 'pending';
        $payment_status = ( $payment_method === 'cash' ) ? 'pending' : 'unpaid';

        // --- Insert booking ---
        $booking_id = $this->db->create_booking( array(
            'service_id'      => absint( $data['service_id'] ),
            'staff_id'        => absint( $data['staff_id'] ),
            'customer_name'   => sanitize_text_field( $data['customer_name'] ),
            'customer_email'  => sanitize_email( $data['customer_email'] ),
            'customer_phone'  => sanitize_text_field( $data['customer_phone'] ?? '' ),
            'booking_date'    => sanitize_text_field( $data['booking_date'] ),
            'start_time'      => sanitize_text_field( $data['start_time'] ),
            'end_time'        => $end_time,
            'status'          => $initial_status,
            'payment_status'  => $payment_status,
            'payment_method'  => $payment_method,
            'total_price'     => $total_price,
            'notes'           => sanitize_textarea_field( $data['notes'] ?? '' ),
            'coupon_code'     => $coupon_code,
            'discount_amount' => $discount_amount,
        ) );

        if ( ! $booking_id ) {
            return array( 'success' => false, 'booking_id' => 0, 'error' => __( 'Could not save booking. Please try again.', 'bookpilot-ai' ) );
        }

        // --- Increment coupon usage ---
        if ( $coupon_code ) {
            $coupon = $this->db->get_coupon_by_code( $coupon_code );
            if ( $coupon ) {
                $this->db->increment_coupon_usage( $coupon->id );
            }
        }

        // --- Send notifications ---
        $this->notifications->send_booking_confirmation( $booking_id );

        // --- Fire action hook ---
        do_action( 'bpai_booking_created', $booking_id, $data );

        return array( 'success' => true, 'booking_id' => $booking_id, 'error' => '', 'total_price' => $total_price );
    }

    /**
     * Update the status of a booking and fire notifications if appropriate.
     *
     * @param int    $booking_id
     * @param string $status  pending|confirmed|cancelled|completed
     * @return bool
     */
    public function update_booking_status( $booking_id, $status ) {
        $allowed = array( 'pending', 'confirmed', 'cancelled', 'completed' );
        $status  = sanitize_text_field( $status );

        if ( ! in_array( $status, $allowed, true ) ) {
            return false;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return false;
        }

        $result = $this->db->update_booking( $booking_id, array( 'status' => $status ) );

        if ( $result ) {
            if ( $status === 'confirmed' && $booking->status !== 'confirmed' ) {
                $this->notifications->send_booking_confirmation( $booking_id );
            } elseif ( $status === 'cancelled' && $booking->status !== 'cancelled' ) {
                $this->notifications->send_cancellation_notice( $booking_id );
            }

            do_action( 'bpai_booking_status_changed', $booking_id, $status, $booking->status );
        }

        return $result;
    }

    /**
     * Cancel a booking with an optional reason.
     *
     * @param int    $booking_id
     * @param string $reason
     * @return array  [ 'success' => bool, 'error' => string ]
     */
    public function cancel_booking( $booking_id, $reason = '' ) {
        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return array( 'success' => false, 'error' => __( 'Booking not found.', 'bookpilot-ai' ) );
        }

        if ( $booking->status === 'cancelled' ) {
            return array( 'success' => false, 'error' => __( 'Booking is already cancelled.', 'bookpilot-ai' ) );
        }

        $result = $this->db->update_booking( $booking_id, array( 'status' => 'cancelled' ) );

        if ( $result ) {
            $this->notifications->send_cancellation_notice( $booking_id, $reason );
            do_action( 'bpai_booking_cancelled', $booking_id, $reason );
        }

        return array( 'success' => $result, 'error' => $result ? '' : __( 'Could not cancel booking.', 'bookpilot-ai' ) );
    }

    /**
     * Validate and apply a coupon, returning the discount amount.
     *
     * @param string $code
     * @param float  $service_price
     * @return array  [ 'valid' => bool, 'discount' => float, 'message' => string ]
     */
    public function apply_coupon( $code, $service_price ) {
        if ( ! get_option( 'bpai_enable_coupons', 1 ) ) {
            return array( 'valid' => false, 'discount' => 0, 'message' => __( 'Coupons are not enabled.', 'bookpilot-ai' ) );
        }

        return $this->db->validate_coupon( $code, $service_price );
    }

    /**
     * Reschedule a booking to a new date/time after availability check.
     *
     * @param int    $booking_id
     * @param string $new_date       Y-m-d
     * @param string $new_start_time H:i
     * @return array  [ 'success' => bool, 'error' => string ]
     */
    public function reschedule_booking( $booking_id, $new_date, $new_start_time ) {
        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return array( 'success' => false, 'error' => __( 'Booking not found.', 'bookpilot-ai' ) );
        }

        $service = $this->db->get_service( $booking->service_id );
        if ( ! $service ) {
            return array( 'success' => false, 'error' => __( 'Service not found.', 'bookpilot-ai' ) );
        }

        $new_start_ts = strtotime( $new_date . ' ' . $new_start_time );
        $new_end_ts   = $new_start_ts + ( absint( $service->duration ) * 60 );
        $new_end_time = gmdate( 'H:i', $new_end_ts );

        $available = $this->availability->is_slot_available(
            $booking->staff_id,
            $new_date,
            $new_start_time,
            $new_end_time,
            absint( $service->capacity ),
            $booking_id
        );

        if ( ! $available ) {
            return array( 'success' => false, 'error' => __( 'The new time slot is not available.', 'bookpilot-ai' ) );
        }

        $result = $this->db->update_booking( $booking_id, array(
            'booking_date' => $new_date,
            'start_time'   => $new_start_time,
            'end_time'     => $new_end_time,
        ) );

        if ( $result ) {
            $this->notifications->send_rescheduled_notice( $booking_id );
            do_action( 'bpai_booking_rescheduled', $booking_id, $new_date, $new_start_time );
        }

        return array( 'success' => $result, 'error' => $result ? '' : __( 'Reschedule failed.', 'bookpilot-ai' ) );
    }
}
