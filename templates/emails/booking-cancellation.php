<?php
/**
 * Booking Cancellation Email Template
 *
 * Variables available:
 *   $booking         (object)
 *   $company_name    (string)
 *   $currency_symbol (string)
 *   $message         (string)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$date_format    = get_option( 'bpai_date_format', 'Y-m-d' );
$time_format    = get_option( 'bpai_time_format', 'H:i' );
$site_url       = get_bloginfo( 'url' );
$booking_ref    = '#' . str_pad( $booking->id, 6, '0', STR_PAD_LEFT );
$booking_date_f = gmdate( $date_format, strtotime( $booking->booking_date ) );
$start_time_f   = gmdate( $time_format, strtotime( $booking->booking_date . ' ' . $booking->start_time ) );
$end_time_f     = gmdate( $time_format, strtotime( $booking->booking_date . ' ' . $booking->end_time ) );

// The reason placeholder may be set on the $booking object or passed via notification context
$reason = isset( $booking->cancellation_reason ) ? $booking->cancellation_reason : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $company_name ); ?> — Booking Cancelled</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, Helvetica, sans-serif; background: #f4f6f8; color: #333; }
  .email-wrapper { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
  .email-header { background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: #fff; padding: 36px 30px; text-align: center; }
  .email-header .icon-wrap { width: 58px; height: 58px; background: rgba(255,255,255,.2); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px; }
  .email-header h1 { font-size: 22px; font-weight: 700; margin-bottom: 4px; }
  .email-header p  { font-size: 14px; opacity: .88; }
  .email-body { padding: 32px 30px; }
  .greeting { font-size: 16px; color: #1e293b; margin-bottom: 22px; line-height: 1.6; }
  .booking-ref { display: inline-block; background: #fef2f2; color: #dc2626; font-size: 13px; font-weight: 700; padding: 5px 14px; border-radius: 20px; margin-bottom: 22px; letter-spacing: .5px; font-family: monospace; border: 1px solid #fca5a5; }
  .section-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #94a3b8; margin-bottom: 12px; }
  .detail-table { width: 100%; border-collapse: collapse; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; margin-bottom: 26px; }
  .detail-table tr { border-bottom: 1px solid #f1f5f9; }
  .detail-table tr:last-child { border-bottom: none; }
  .detail-table td { padding: 12px 16px; font-size: 14px; }
  .detail-table td:first-child { color: #64748b; font-weight: 600; width: 38%; background: #f8fafc; }
  .detail-table td:last-child { color: #1e293b; font-weight: 500; }
  .cancelled-badge { display: inline-block; background: #fee2e2; color: #991b1b; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px; text-transform: uppercase; }
  .reason-box { background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 14px 16px; margin-bottom: 26px; font-size: 14px; color: #7f1d1d; }
  .reason-box strong { display: block; margin-bottom: 4px; color: #991b1b; }
  .apology-box { background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 14px 16px; margin-bottom: 26px; font-size: 14px; color: #14532d; }
  .apology-box strong { display: block; font-size: 15px; color: #15803d; margin-bottom: 5px; }
  .divider { border: none; border-top: 1px solid #f1f5f9; margin: 24px 0; }
  .cta-section { text-align: center; margin: 28px 0 20px; }
  .cta-btn { display: inline-block; background: #2563eb; color: #fff !important; text-decoration: none; padding: 13px 30px; border-radius: 8px; font-size: 15px; font-weight: 700; }
  .footer-note { font-size: 13px; color: #64748b; background: #f8fafc; border-radius: 8px; padding: 14px 16px; }
  .email-footer { background: #f4f6f8; padding: 20px 30px; text-align: center; font-size: 12px; color: #94a3b8; }
  .email-footer a { color: #64748b; text-decoration: none; }
</style>
</head>
<body>
<div class="email-wrapper">

  <div class="email-header">
    <div class="icon-wrap">
      <svg width="28" height="28" fill="none" stroke="#fff" stroke-width="2.5" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </div>
    <h1>Booking Cancelled</h1>
    <p>Your appointment has been cancelled.</p>
  </div>

  <div class="email-body">

    <p class="greeting">
      Dear <strong><?php echo esc_html( $booking->customer_name ); ?></strong>,<br>
      We're writing to confirm that your booking with <strong><?php echo esc_html( $company_name ); ?></strong> has been cancelled.
    </p>

    <div class="booking-ref">Cancelled Booking: <?php echo esc_html( $booking_ref ); ?></div>

    <?php if ( ! empty( $reason ) ) : ?>
    <div class="reason-box">
      <strong>Cancellation Reason:</strong>
      <?php echo nl2br( esc_html( $reason ) ); ?>
    </div>
    <?php endif; ?>

    <p class="section-title">Cancelled Appointment Details</p>
    <table class="detail-table">
      <tr>
        <td>Service</td>
        <td><?php echo esc_html( $booking->service_name ); ?></td>
      </tr>
      <?php if ( ! empty( $booking->staff_name ) ) : ?>
      <tr>
        <td>Staff Member</td>
        <td><?php echo esc_html( $booking->staff_name ); ?></td>
      </tr>
      <?php endif; ?>
      <tr>
        <td>Date</td>
        <td><?php echo esc_html( $booking_date_f ); ?></td>
      </tr>
      <tr>
        <td>Time</td>
        <td><?php echo esc_html( $start_time_f . ' – ' . $end_time_f ); ?></td>
      </tr>
      <tr>
        <td>Amount</td>
        <td><?php echo esc_html( $currency_symbol . number_format( floatval( $booking->total_price ), 2 ) ); ?></td>
      </tr>
      <tr>
        <td>Status</td>
        <td><span class="cancelled-badge">Cancelled</span></td>
      </tr>
    </table>

    <div class="apology-box">
      <strong>We apologise for any inconvenience.</strong>
      If you have any questions about your cancellation or would like to rebook, please don't hesitate to get in touch with us.
    </div>

    <hr class="divider">

    <div class="cta-section">
      <a href="<?php echo esc_url( $site_url ); ?>" class="cta-btn">Book a New Appointment</a>
    </div>

    <div class="footer-note">
      If you believe this cancellation was made in error, please contact us immediately.<br>
      Thank you for choosing <?php echo esc_html( $company_name ); ?>.
    </div>

  </div>

  <div class="email-footer">
    &copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $company_name ); ?> &nbsp;|&nbsp;
    <a href="<?php echo esc_url( $site_url ); ?>"><?php echo esc_url( $site_url ); ?></a>
  </div>

</div>
</body>
</html>
