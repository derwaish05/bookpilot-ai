<?php
/**
 * Booking Reminder Email Template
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( $company_name ); ?> — Appointment Reminder</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, Helvetica, sans-serif; background: #f4f6f8; color: #333; }
  .email-wrapper { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
  .email-header { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #fff; padding: 36px 30px; text-align: center; }
  .email-header .icon-wrap { width: 58px; height: 58px; background: rgba(255,255,255,.2); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px; }
  .email-header h1 { font-size: 22px; font-weight: 700; margin-bottom: 4px; }
  .email-header p  { font-size: 14px; opacity: .88; }
  .email-body { padding: 32px 30px; }
  .greeting { font-size: 16px; color: #1e293b; margin-bottom: 22px; line-height: 1.6; }
  .booking-ref { display: inline-block; background: #fffbeb; color: #d97706; font-size: 13px; font-weight: 700; padding: 5px 14px; border-radius: 20px; margin-bottom: 22px; letter-spacing: .5px; font-family: monospace; border: 1px solid #fde68a; }
  .section-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #94a3b8; margin-bottom: 12px; }
  .detail-table { width: 100%; border-collapse: collapse; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; margin-bottom: 26px; }
  .detail-table tr { border-bottom: 1px solid #f1f5f9; }
  .detail-table tr:last-child { border-bottom: none; }
  .detail-table td { padding: 12px 16px; font-size: 14px; }
  .detail-table td:first-child { color: #64748b; font-weight: 600; width: 38%; background: #f8fafc; }
  .detail-table td:last-child { color: #1e293b; font-weight: 500; }
  .highlight-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 16px 18px; margin-bottom: 26px; }
  .highlight-box strong { display: block; font-size: 15px; color: #92400e; margin-bottom: 4px; }
  .highlight-box p { font-size: 14px; color: #78350f; margin: 0; }
  .divider { border: none; border-top: 1px solid #f1f5f9; margin: 24px 0; }
  .cta-section { text-align: center; margin: 28px 0 20px; }
  .cta-btn { display: inline-block; background: #f59e0b; color: #fff !important; text-decoration: none; padding: 13px 30px; border-radius: 8px; font-size: 15px; font-weight: 700; }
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
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
      </svg>
    </div>
    <h1>Appointment Reminder</h1>
    <p>Your appointment is coming up tomorrow!</p>
  </div>

  <div class="email-body">

    <p class="greeting">
      Hi <strong><?php echo esc_html( $booking->customer_name ); ?></strong>,<br>
      This is a friendly reminder that you have an appointment scheduled for <strong>tomorrow</strong> with <?php echo esc_html( $company_name ); ?>.
    </p>

    <div class="booking-ref">Reference: <?php echo esc_html( $booking_ref ); ?></div>

    <div class="highlight-box">
      <strong>
        <?php echo esc_html( $booking_date_f ); ?> at <?php echo esc_html( $start_time_f ); ?>
      </strong>
      <p>
        <?php echo esc_html( $booking->service_name ); ?>
        <?php if ( ! empty( $booking->staff_name ) ) : ?>
          &nbsp;&mdash;&nbsp; with <?php echo esc_html( $booking->staff_name ); ?>
        <?php endif; ?>
      </p>
    </div>

    <p class="section-title">Your Appointment Details</p>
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
        <td>Duration</td>
        <td><?php echo esc_html( $booking->service_duration ?? '—' ); ?> min</td>
      </tr>
    </table>

    <hr class="divider">

    <div class="cta-section">
      <a href="<?php echo esc_url( $site_url ); ?>" class="cta-btn">Visit Our Website</a>
    </div>

    <div class="footer-note">
      If you need to reschedule or cancel, please contact us as soon as possible.<br>
      We look forward to seeing you!
    </div>

  </div>

  <div class="email-footer">
    &copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $company_name ); ?> &nbsp;|&nbsp;
    <a href="<?php echo esc_url( $site_url ); ?>"><?php echo esc_url( $site_url ); ?></a>
  </div>

</div>
</body>
</html>
