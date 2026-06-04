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

    /** Accent colors per trigger event, used for the HTML email header. */
    private function accent_for( $event ) {
        $map = array(
            'approved'    => '#27ae60',
            'pending'     => '#f39c12',
            'cancelled'   => '#e74c3c',
            'rejected'    => '#e74c3c',
            'rescheduled' => '#3858e9',
            'reminder'    => '#3858e9',
            'follow_up'   => '#8e44ad',
        );
        return $map[ $event ] ?? '#3858e9';
    }

    /**
     * Fire all enabled, immediate notifications for an event.
     *
     * @param string $event      Trigger slug (approved, pending, cancelled, …).
     * @param int    $booking_id
     * @param array  $extra       Optional extra placeholder values (e.g. reason).
     * @return bool  True if at least one email was sent.
     */
    public function trigger( $event, $booking_id, $extra = array() ) {
        if ( ! get_option( 'bpai_enable_email_notifications', 1 ) ) {
            return false;
        }

        $booking = $this->db->get_booking( $booking_id );
        if ( ! $booking ) {
            return false;
        }

        $notifications = $this->db->get_notifications( array(
            'trigger_event' => $event,
            'enabled'       => 1,
            'channel'       => 'email',
            'timing_type'   => 'immediate',
        ) );

        // Apply service + appointment-status filters, then send-only exclusivity.
        $candidates = array();
        foreach ( $notifications as $notification ) {
            if ( $this->notification_matches_booking( $notification, $booking ) ) {
                $candidates[] = $notification;
            }
        }
        $candidates = $this->apply_send_only( $candidates );

        $sent_any = false;
        foreach ( $candidates as $notification ) {
            if ( $this->send_notification_row( $notification, $booking, $extra ) ) {
                $sent_any = true;
            }
        }
        return $sent_any;
    }

    /**
     * Does a notification's service + appointment-status filters match a booking?
     *
     * @param object $notification
     * @param object $booking
     * @return bool
     */
    private function notification_matches_booking( $notification, $booking ) {
        // Appointment status filter.
        $status = $notification->appointment_status ?? 'any';
        if ( $status && $status !== 'any' && isset( $booking->status ) && $booking->status !== $status ) {
            return false;
        }

        // Service filter ('' = all services).
        $svc = isset( $notification->services ) ? trim( (string) $notification->services ) : '';
        if ( $svc !== '' ) {
            $ids = array_values( array_filter( array_map( 'absint', explode( ',', $svc ) ) ) );
            if ( ! empty( $ids ) && ( empty( $booking->service_id ) || ! in_array( (int) $booking->service_id, $ids, true ) ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * If any matching notification is flagged "send only this" for specific
     * services, suppress the generic (all-services) ones for this booking.
     *
     * @param array $candidates
     * @return array
     */
    private function apply_send_only( $candidates ) {
        $exclusive = false;
        foreach ( $candidates as $n ) {
            if ( (int) ( $n->send_only ?? 0 ) === 1 && trim( (string) ( $n->services ?? '' ) ) !== '' ) {
                $exclusive = true;
                break;
            }
        }
        if ( ! $exclusive ) {
            return $candidates;
        }
        return array_values( array_filter( $candidates, function ( $n ) {
            return trim( (string) ( $n->services ?? '' ) ) !== '';
        } ) );
    }

    /**
     * Cron entry point: send scheduled (before / after) notifications whose
     * window has been reached, deduping via the notification log.
     *
     * @return void
     */
    public function process_scheduled() {
        if ( ! get_option( 'bpai_enable_email_notifications', 1 ) ) {
            return;
        }

        $notifications = $this->db->get_notifications( array(
            'enabled' => 1,
            'channel' => 'email',
        ) );

        $now = current_time( 'timestamp' );

        foreach ( $notifications as $notification ) {
            if ( ! in_array( $notification->timing_type, array( 'before', 'after' ), true ) ) {
                continue;
            }

            $offset_secs = (int) $notification->timing_offset * 60;

            // Pull a reasonable window of bookings around now to evaluate.
            $bookings = $this->db->get_bookings( array(
                'per_page'  => 500,
                'date_from' => gmdate( 'Y-m-d', $now - DAY_IN_SECONDS * 3 ),
                'date_to'   => gmdate( 'Y-m-d', $now + DAY_IN_SECONDS * 30 ),
            ) );

            foreach ( $bookings as $booking ) {
                if ( ! in_array( $booking->status, array( 'confirmed', 'completed' ), true ) ) {
                    continue;
                }
                if ( ! $this->notification_matches_booking( $notification, $booking ) ) {
                    continue;
                }

                $appt_ts = strtotime( $booking->booking_date . ' ' . $booking->start_time );
                if ( ! $appt_ts ) {
                    continue;
                }

                $target_ts = ( $notification->timing_type === 'before' )
                    ? $appt_ts - $offset_secs
                    : $appt_ts + $offset_secs;

                // Due when we've passed the target time but no more than one cron interval ago,
                // and (for 'before') the appointment hasn't already happened.
                $is_due = ( $now >= $target_ts ) && ( $now - $target_ts <= HOUR_IN_SECONDS * 2 );
                if ( $notification->timing_type === 'before' && $now > $appt_ts ) {
                    $is_due = false;
                }
                if ( ! $is_due ) {
                    continue;
                }

                if ( $this->db->notification_already_sent( $notification->id, $booking->id ) ) {
                    continue;
                }

                if ( $this->send_notification_row( $notification, $booking ) ) {
                    $this->db->log_notification_sent( $notification->id, $booking->id );
                }
            }
        }
    }

    /**
     * Render and send a single notification row for a booking.
     *
     * @param object $notification
     * @param object $booking
     * @param array  $extra
     * @return bool
     */
    private function send_notification_row( $notification, $booking, $extra = array() ) {
        $placeholders = $this->build_placeholders( $booking );
        if ( ! empty( $extra['reason'] ) ) {
            $placeholders['{reason}'] = esc_html( $extra['reason'] );
        }

        $subject = $this->replace_placeholders( $notification->subject, $placeholders );
        $message = $this->replace_placeholders( $notification->body, $placeholders );
        $is_html = ( $message !== wp_strip_all_tags( $message ) );
        $html    = $this->build_html_email( $subject, $message, $booking, $this->accent_for( $notification->trigger_event ), $is_html );

        $sent = false;
        foreach ( $this->recipient_types( $notification ) as $type ) {
            $to = $this->resolve_recipient_email( $type, $notification, $booking );
            if ( ! empty( $to ) && $this->send_email( $to, $subject, $html ) ) {
                $sent = true;
            }
        }
        return $sent;
    }

    /**
     * The list of recipient types for a notification (CSV with legacy fallback).
     *
     * @param object $notification
     * @return array
     */
    private function recipient_types( $notification ) {
        $raw = ! empty( $notification->recipients ) ? $notification->recipients : ( $notification->recipient ?? 'customer' );
        $out = array();
        foreach ( explode( ',', (string) $raw ) as $r ) {
            $r = trim( $r );
            if ( $r !== '' && ! in_array( $r, $out, true ) ) {
                $out[] = $r;
            }
        }
        return $out ? $out : array( 'customer' );
    }

    /**
     * Resolve the destination email for one recipient type.
     *
     * @param string $type
     * @param object $notification
     * @param object $booking
     * @return string
     */
    private function resolve_recipient_email( $type, $notification, $booking ) {
        switch ( $type ) {
            case 'admin':
                return get_option( 'bpai_admin_email', get_option( 'admin_email' ) );
            case 'employee':
                if ( ! empty( $booking->staff_id ) ) {
                    $staff = $this->db->get_staff( $booking->staff_id );
                    if ( $staff && ! empty( $staff->email ) ) {
                        return $staff->email;
                    }
                }
                return '';
            case 'custom':
                return $notification->custom_email;
            case 'customer':
            default:
                return $booking->customer_email;
        }
    }

    /**
     * Send a test email for a notification using the most recent booking
     * (or sample data when there are no bookings yet).
     *
     * @param int    $notification_id
     * @param string $to
     * @return bool
     */
    public function send_test( $notification_id, $to ) {
        $notification = $this->db->get_notification( $notification_id );
        if ( ! $notification || ! is_email( $to ) ) {
            return false;
        }

        $recent  = $this->db->get_bookings( array( 'per_page' => 1, 'orderby' => 'id', 'order' => 'DESC' ) );
        $booking = ! empty( $recent ) ? $recent[0] : (object) array(
            'id'             => 0,
            'customer_name'  => 'Jane Doe',
            'customer_email' => $to,
            'customer_phone' => '+1 555 0100',
            'service_name'   => 'Sample Service',
            'staff_name'     => 'Sample Staff',
            'staff_id'       => 0,
            'booking_date'   => gmdate( 'Y-m-d' ),
            'start_time'     => '10:00:00',
            'end_time'       => '11:00:00',
            'total_price'    => 0,
            'status'         => 'confirmed',
            'payment_method' => 'cash',
            'notes'          => '',
        );

        $placeholders = $this->build_placeholders( $booking );
        $subject      = '[TEST] ' . $this->replace_placeholders( $notification->subject, $placeholders );
        $message      = $this->replace_placeholders( $notification->body, $placeholders );
        $is_html      = ( $message !== wp_strip_all_tags( $message ) );
        $html         = $this->build_html_email( $subject, $message, $booking, $this->accent_for( $notification->trigger_event ), $is_html );

        return $this->send_email( $to, $subject, $html );
    }

    /**
     * Send booking confirmation (fires the "approved" event notifications).
     *
     * @param int $booking_id
     * @return bool
     */
    public function send_booking_confirmation( $booking_id ) {
        return $this->trigger( 'approved', $booking_id );
    }

    /**
     * Send booking reminder (immediate, ignores scheduling — for manual use).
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
        $notifications = $this->db->get_notifications( array(
            'trigger_event' => 'reminder',
            'enabled'       => 1,
            'channel'       => 'email',
        ) );
        $sent = false;
        foreach ( $notifications as $notification ) {
            if ( $this->send_notification_row( $notification, $booking ) ) {
                $sent = true;
            }
        }
        return $sent;
    }

    /**
     * Send cancellation notice (fires the "cancelled" event notifications).
     *
     * @param int    $booking_id
     * @param string $reason
     * @return bool
     */
    public function send_cancellation_notice( $booking_id, $reason = '' ) {
        return $this->trigger( 'cancelled', $booking_id, array( 'reason' => $reason ) );
    }

    /**
     * Send rescheduled notice (fires the "rescheduled" event notifications).
     *
     * @param int $booking_id
     * @return bool
     */
    public function send_rescheduled_notice( $booking_id ) {
        return $this->trigger( 'rescheduled', $booking_id );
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

        $staff_email = '';
        if ( ! empty( $booking->staff_id ) ) {
            $staff = $this->db->get_staff( $booking->staff_id );
            if ( $staff && ! empty( $staff->email ) ) {
                $staff_email = $staff->email;
            }
        }

        return array(
            '{customer_name}'   => esc_html( $booking->customer_name ),
            '{customer_email}'  => esc_html( $booking->customer_email ),
            '{customer_phone}'  => esc_html( $booking->customer_phone ?? '' ),
            '{service_name}'    => esc_html( $booking->service_name ),
            '{staff_name}'      => esc_html( isset( $booking->staff_name ) && $booking->staff_name ? $booking->staff_name : __( 'N/A', 'bookpilot-ai' ) ),
            '{staff_email}'     => esc_html( $staff_email ),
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
    private function build_html_email( $title, $message, $booking, $accent = '#27ae60', $is_html = false ) {
        $company      = esc_html( get_option( 'bpai_company_name', get_bloginfo( 'name' ) ) );
        // Rich-text bodies are already wp_kses_post-sanitised on save; plain
        // bodies get newline → <br> conversion with escaping.
        $body_text    = $is_html ? wp_kses_post( $message ) : nl2br( esc_html( $message ) );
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
