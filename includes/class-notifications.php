<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles all email notifications for bookings.
 */
class BPAI_Notifications {

    /** @var BPAI_Database */
    private $db;

    public function __construct() {
        $this->db = new BPAI_Database();
    }

    /**
     * Send booking confirmation to customer and admin.
     *
     * @param int $booking_id
     * @return bool
     */
    public function send_booking_confirmation( $booking_id ) {
        if ( ! get_option( 'bpai_enable_email_notifications', 1 ) ) {
            return false;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return false;
        }

        $placeholders = $this->build_placeholders( $booking );
        $subject      = $this->replace_placeholders( get_option( 'bpai_confirmation_subject', 'Booking Confirmation – {service_name}' ), $placeholders );
        $template     = get_option( 'bpai_confirmation_template', '' );

        if ( empty( trim( $template ) ) ) {
            $template = "Hi {customer_name},\n\nYour booking is confirmed!\n\nBooking Details:\n• Service: {service_name}\n• Staff: {staff_name}\n• Date: {date}\n• Time: {time}\n• Total: {price}\n• Reference: {booking_id}\n\nIf you need to change or cancel your appointment please contact us.\n\nThank you,\n{company_name}";
        }

        $message      = $this->replace_placeholders( $template, $placeholders );
        $html_message = $this->build_html_email( $subject, $message, $booking, '#27ae60' );

        // Send to customer
        $customer_sent = $this->send_email( $booking->customer_email, $subject, $html_message );

        // Send to admin
        $admin_email   = get_option( 'bpai_admin_email', get_option( 'admin_email' ) );
        $admin_subject = sprintf( 'New Booking: %s by %s', $booking->service_name, $booking->customer_name );
        $admin_html    = $this->build_admin_email( $booking );
        $this->send_email( $admin_email, $admin_subject, $admin_html );

        return $customer_sent;
    }

    /**
     * Send booking reminder to customer.
     *
     * @param int $booking_id
     * @return bool
     */
    public function send_booking_reminder( $booking_id ) {
        if ( ! get_option( 'bpai_enable_email_notifications', 1 ) ) {
            return false;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return false;
        }

        $placeholders = $this->build_placeholders( $booking );
        $subject      = $this->replace_placeholders( get_option( 'bpai_reminder_subject', 'Reminder: Your appointment tomorrow – {service_name}' ), $placeholders );
        $template     = get_option( 'bpai_reminder_template', '' );

        if ( empty( trim( $template ) ) ) {
            $template = "Hi {customer_name},\n\nThis is a friendly reminder about your upcoming appointment.\n\nAppointment Details:\n• Service: {service_name}\n• Staff: {staff_name}\n• Date: {date}\n• Time: {time}\n• Reference: {booking_id}\n\nWe look forward to seeing you!\n\n{company_name}";
        }

        $message      = $this->replace_placeholders( $template, $placeholders );
        $html_message = $this->build_html_email( $subject, $message, $booking, '#3498db' );

        return $this->send_email( $booking->customer_email, $subject, $html_message );
    }

    /**
     * Send cancellation notice to customer.
     *
     * @param int    $booking_id
     * @param string $reason     Optional cancellation reason.
     * @return bool
     */
    public function send_cancellation_notice( $booking_id, $reason = '' ) {
        if ( ! get_option( 'bpai_enable_email_notifications', 1 ) ) {
            return false;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return false;
        }

        $placeholders = $this->build_placeholders( $booking );
        if ( $reason ) {
            $placeholders['{reason}'] = esc_html( $reason );
        }

        $subject      = $this->replace_placeholders( get_option( 'bpai_cancellation_subject', 'Booking Cancelled – {service_name}' ), $placeholders );
        $template     = get_option( 'bpai_cancellation_template', '' );

        if ( empty( trim( $template ) ) ) {
            $template = "Hi {customer_name},\n\nYour booking has been cancelled.\n\nCancelled Booking:\n• Service: {service_name}\n• Date: {date}\n• Time: {time}\n• Reference: {booking_id}\n\nIf you did not request this cancellation or have any questions, please contact us.\n\n{company_name}";
        }

        $message      = $this->replace_placeholders( $template, $placeholders );
        $html_message = $this->build_html_email( $subject, $message, $booking, '#e74c3c' );

        // Notify customer
        $customer_sent = $this->send_email( $booking->customer_email, $subject, $html_message );

        // Notify admin
        $admin_email = get_option( 'bpai_admin_email', get_option( 'admin_email' ) );
        $this->send_email( $admin_email, $subject, $html_message );

        return $customer_sent;
    }

    /**
     * Build placeholder key => value map for a booking.
     *
     * @param object $booking
     * @return array
     */
    private function build_placeholders( $booking ) {
        $currency_symbol = get_option( 'bpai_currency_symbol', '$' );
        $date_format     = get_option( 'bpai_date_format', 'Y-m-d' );
        $time_format     = get_option( 'bpai_time_format', 'H:i' );

        return array(
            '{customer_name}'   => esc_html( $booking->customer_name ),
            '{customer_email}'  => esc_html( $booking->customer_email ),
            '{customer_phone}'  => esc_html( $booking->customer_phone ?? '' ),
            '{service_name}'    => esc_html( $booking->service_name ),
            '{staff_name}'      => esc_html( isset( $booking->staff_name ) && $booking->staff_name ? $booking->staff_name : __( 'N/A', 'bookpilot-ai' ) ),
            '{date}'            => gmdate( $date_format, strtotime( $booking->booking_date ) ),
            '{time}'            => gmdate( $time_format, strtotime( $booking->booking_date . ' ' . $booking->start_time ) ),
            '{start_time}'      => gmdate( $time_format, strtotime( $booking->booking_date . ' ' . $booking->start_time ) ),
            '{end_time}'        => gmdate( $time_format, strtotime( $booking->booking_date . ' ' . $booking->end_time ) ),
            '{price}'           => $currency_symbol . number_format( floatval( $booking->total_price ), 2 ),
            '{booking_id}'      => '#' . str_pad( $booking->id, 6, '0', STR_PAD_LEFT ),
            '{status}'          => ucfirst( $booking->status ),
            '{payment_method}'  => esc_html( ucfirst( isset( $booking->payment_method ) ? $booking->payment_method : '' ) ),
            '{notes}'           => esc_html( $booking->notes ?? '' ),
            '{company_name}'    => esc_html( get_option( 'bpai_company_name', get_bloginfo( 'name' ) ) ),
            '{site_url}'        => esc_url( home_url() ),
            '{reason}'          => '',
        );
    }

    /**
     * Replace placeholder tokens in a string.
     *
     * @param string $template
     * @param array  $placeholders
     * @return string
     */
    private function replace_placeholders( $template, $placeholders ) {
        return str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );
    }

    /**
     * Build a styled HTML email for the customer.
     *
     * @param string $title   Email heading / subject.
     * @param string $message Plain-text body (newlines converted to <br>).
     * @param object $booking
     * @param string $accent  Hex color for the header bar.
     * @return string HTML string.
     */
    private function build_html_email( $title, $message, $booking, $accent = '#27ae60' ) {
        $company      = esc_html( get_option( 'bpai_company_name', get_bloginfo( 'name' ) ) );
        $body_text    = nl2br( esc_html( $message ) );
        $site_url     = esc_url( home_url() );
        $accent_esc   = esc_attr( $accent );

        // Booking details table rows
        $currency     = get_option( 'bpai_currency_symbol', '$' );
        $date_fmt     = get_option( 'bpai_date_format', 'Y-m-d' );
        $time_fmt     = get_option( 'bpai_time_format', 'H:i' );
        $rows = array(
            __( 'Reference', 'bookpilot-ai' ) => '#' . str_pad( $booking->id, 6, '0', STR_PAD_LEFT ),
            __( 'Service',   'bookpilot-ai' ) => esc_html( $booking->service_name ),
            __( 'Staff',     'bookpilot-ai' ) => esc_html( $booking->staff_name ?: __( 'N/A', 'bookpilot-ai' ) ),
            __( 'Date',      'bookpilot-ai' ) => esc_html( gmdate( $date_fmt, strtotime( $booking->booking_date ) ) ),
            __( 'Time',      'bookpilot-ai' ) => esc_html( gmdate( $time_fmt, strtotime( $booking->booking_date . ' ' . $booking->start_time ) ) ),
            __( 'Total',     'bookpilot-ai' ) => esc_html( $currency . number_format( floatval( $booking->total_price ), 2 ) ),
            __( 'Status',    'bookpilot-ai' ) => esc_html( ucfirst( $booking->status ) ),
        );

        $detail_rows = '';
        foreach ( $rows as $label => $value ) {
            $detail_rows .= '<tr>
                <td style="padding:8px 12px;border-bottom:1px solid #f0f0f0;color:#666;font-size:14px;width:35%;">' . esc_html( $label ) . '</td>
                <td style="padding:8px 12px;border-bottom:1px solid #f0f0f0;font-size:14px;font-weight:600;color:#333;">' . $value . '</td>
            </tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:30px 0;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">

  <!-- Header -->
  <tr><td style="background:' . $accent_esc . ';padding:30px 40px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;">' . $company . '</h1>
    <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:15px;">' . esc_html( $title ) . '</p>
  </td></tr>

  <!-- Message body -->
  <tr><td style="padding:30px 40px;color:#444;font-size:15px;line-height:1.7;">
    ' . $body_text . '
  </td></tr>

  <!-- Details table -->
  <tr><td style="padding:0 40px 30px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e8e8e8;border-radius:6px;overflow:hidden;">
      ' . $detail_rows . '
    </table>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#f8f8f8;padding:20px 40px;text-align:center;border-top:1px solid #eee;">
    <p style="margin:0;color:#999;font-size:12px;">&copy; ' . gmdate( 'Y' ) . ' <a href="' . $site_url . '" style="color:#999;">' . $company . '</a>. All rights reserved.</p>
  </td></tr>

</table>
</td></tr>
</table>
</body></html>';
    }

    /**
     * Build a plain admin notification email.
     *
     * @param object $booking
     * @return string HTML string.
     */
    private function build_admin_email( $booking ) {
        $placeholders = $this->build_placeholders( $booking );
        $title        = sprintf( 'New Booking #%s', str_pad( $booking->id, 6, '0', STR_PAD_LEFT ) );
        $message      = "A new booking has been made.\n\nCustomer: {customer_name} ({customer_email})\nPhone: {customer_phone}\nService: {service_name}\nStaff: {staff_name}\nDate: {date}\nTime: {time}\nTotal: {price}\nPayment: {payment_method}\nNotes: {notes}";
        $message = $this->replace_placeholders( $message, $placeholders );

        return $this->build_html_email( $title, $message, $booking, '#2c3e50' );
    }

    /**
     * Send an HTML email via wp_mail().
     *
     * @param string $to
     * @param string $subject
     * @param string $html_message
     * @return bool
     */
    private function send_email( $to, $subject, $html_message ) {
        if ( empty( $to ) || ! is_email( $to ) ) {
            return false;
        }

        $company    = get_option( 'bpai_company_name', get_bloginfo( 'name' ) );
        $from_email = get_option( 'admin_email' );

        // Strip anything that could break the From header
        $company    = preg_replace( '/[<>\r\n]/', '', $company );
        $from_email = sanitize_email( $from_email );

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $company . ' <' . $from_email . '>',
        );

        // Hook to capture failure details
        $error_msg = '';
        $fail_cb   = function( $wp_error ) use ( &$error_msg ) {
            $error_msg = $wp_error->get_error_message();
        };
        add_action( 'wp_mail_failed', $fail_cb );

        $sent = wp_mail( $to, $subject, $html_message, $headers );

        remove_action( 'wp_mail_failed', $fail_cb );

        if ( ! $sent && $error_msg ) {
            error_log( '[BookPilot AI by BrainStudioz] wp_mail failed to ' . $to . ': ' . $error_msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional mail failure logging for diagnostics.
        }

        return $sent;
    }
}
