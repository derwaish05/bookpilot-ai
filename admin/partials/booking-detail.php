<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin-only read-only display; capability check is in render_bookings().
$booking_id      = absint( $_GET['booking_id'] ?? 0 );
$db              = new BPAI_Database();
$booking         = $db->get_booking( $booking_id );
$currency_symbol = get_option( 'bpai_currency_symbol', '$' );
$date_format     = get_option( 'bpai_date_format', 'Y-m-d' );
$time_format     = get_option( 'bpai_time_format', 'H:i' );

if ( ! $booking ) {
    echo '<div class="wrap"><p>' . esc_html__( 'Booking not found.', 'bookpilot-ai' ) . '</p></div>';
    return;
}
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline">
        <?php
        /* translators: %s is the zero-padded booking reference number, e.g. 000042 */
        printf( esc_html__( 'Booking #%s', 'bookpilot-ai' ), esc_html( str_pad( $booking->id, 6, '0', STR_PAD_LEFT ) ) );
        ?>
    </h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" class="page-title-action">
        &larr; <?php esc_html_e( 'Back to Bookings', 'bookpilot-ai' ); ?>
    </a>
    <hr class="wp-header-end">

    <div class="bpai-detail-grid">

        <div class="bpai-detail-main">
            <!-- Customer Info -->
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'Customer Information', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="bpai-detail-table">
                    <tr>
                        <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $booking->customer_name ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Email', 'bookpilot-ai' ); ?></th>
                        <td><a href="mailto:<?php echo esc_attr( $booking->customer_email ); ?>"><?php echo esc_html( $booking->customer_email ); ?></a></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $booking->customer_phone ?: '—' ); ?></td>
                    </tr>
                </table>
            </div>

            <!-- Booking Info -->
            <div class="bpai-card" style="margin-top:20px;">
                <div class="bpai-card-header">
                    <h2><span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Booking Details', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="bpai-detail-table">
                    <tr>
                        <th><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $booking->service_name ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $booking->staff_name ?: '—' ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Date', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( gmdate( $date_format, strtotime( $booking->booking_date ) ) ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Time', 'bookpilot-ai' ); ?></th>
                        <td>
                            <?php echo esc_html( gmdate( $time_format, strtotime( $booking->start_time ) ) ); ?>
                            &ndash;
                            <?php echo esc_html( gmdate( $time_format, strtotime( $booking->end_time ) ) ); ?>
                        </td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Notes', 'bookpilot-ai' ); ?></th>
                        <td><?php echo nl2br( esc_html( $booking->notes ?: '—' ) ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Created', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $booking->created_at ) ) ); ?></td>
                    </tr>
                </table>
            </div>

            <!-- Payment Info -->
            <div class="bpai-card" style="margin-top:20px;">
                <div class="bpai-card-header">
                    <h2><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Payment Information', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="bpai-detail-table">
                    <tr>
                        <th><?php esc_html_e( 'Base Price', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $currency_symbol . number_format( $booking->total_price + $booking->discount_amount, 2 ) ); ?></td>
                    </tr>
                    <?php if ( $booking->coupon_code ) : ?>
                        <tr>
                            <th><?php esc_html_e( 'Coupon', 'bookpilot-ai' ); ?></th>
                            <td><?php echo esc_html( $booking->coupon_code ); ?> (−<?php echo esc_html( $currency_symbol . number_format( $booking->discount_amount, 2 ) ); ?>)</td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th><?php esc_html_e( 'Total', 'bookpilot-ai' ); ?></th>
                        <td><strong><?php echo esc_html( $currency_symbol . number_format( $booking->total_price, 2 ) ); ?></strong></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Payment Method', 'bookpilot-ai' ); ?></th>
                        <td><?php echo esc_html( $booking->payment_method ?: '—' ); ?></td>
                    </tr>
                    <tr>
                        <th><?php esc_html_e( 'Payment Status', 'bookpilot-ai' ); ?></th>
                        <td>
                            <span class="bpai-badge bpai-badge-payment-<?php echo esc_attr( $booking->payment_status ); ?>">
                                <?php echo esc_html( ucfirst( $booking->payment_status ) ); ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="bpai-detail-sidebar">
            <!-- Status -->
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Booking Status', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <p>
                        <span class="bpai-badge bpai-badge-<?php echo esc_attr( $booking->status ); ?>" style="font-size:14px; padding:6px 14px;">
                            <?php echo esc_html( ucfirst( $booking->status ) ); ?>
                        </span>
                    </p>
                    <label for="bpai-update-status" style="display:block; margin-top:15px; font-weight:600;">
                        <?php esc_html_e( 'Change Status:', 'bookpilot-ai' ); ?>
                    </label>
                    <select id="bpai-update-status" style="width:100%; margin-top:5px;">
                        <?php foreach ( array( 'pending', 'confirmed', 'cancelled', 'completed' ) as $s ) : ?>
                            <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $booking->status, $s ); ?>>
                                <?php echo esc_html( ucfirst( $s ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="button button-primary bpai-update-status-btn"
                            data-booking-id="<?php echo esc_attr( $booking->id ); ?>"
                            style="margin-top:10px; width:100%;">
                        <?php esc_html_e( 'Update Status', 'bookpilot-ai' ); ?>
                    </button>
                </div>
            </div>

            <!-- Payment Status -->
            <div class="bpai-card" style="margin-top:15px;">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Payment Status', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <p>
                        <span class="bpai-badge bpai-badge-payment-<?php echo esc_attr( $booking->payment_status ); ?>" id="bpai-payment-status-badge" style="font-size:14px; padding:6px 14px;">
                            <?php echo esc_html( ucfirst( $booking->payment_status ) ); ?>
                        </span>
                    </p>
                    <label for="bpai-update-payment-status" style="display:block; margin-top:15px; font-weight:600;">
                        <?php esc_html_e( 'Change Payment Status:', 'bookpilot-ai' ); ?>
                    </label>
                    <select id="bpai-update-payment-status" style="width:100%; margin-top:5px;">
                        <?php foreach ( array( 'unpaid', 'pending', 'paid', 'failed', 'refunded' ) as $ps ) : ?>
                            <option value="<?php echo esc_attr( $ps ); ?>" <?php selected( $booking->payment_status, $ps ); ?>>
                                <?php echo esc_html( ucfirst( $ps ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="button button-primary bpai-update-payment-status-btn"
                            data-booking-id="<?php echo esc_attr( $booking->id ); ?>"
                            style="margin-top:10px; width:100%;">
                        <?php esc_html_e( 'Update Payment Status', 'bookpilot-ai' ); ?>
                    </button>
                </div>
            </div>

            <!-- Actions -->
            <div class="bpai-card" style="margin-top:15px;">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <a href="mailto:<?php echo esc_attr( $booking->customer_email ); ?>" class="button" style="width:100%; margin-bottom:8px; text-align:center; display:block;">
                        <span class="dashicons dashicons-email" style="vertical-align:middle;"></span>
                        <?php esc_html_e( 'Email Customer', 'bookpilot-ai' ); ?>
                    </a>
                    <button type="button" class="button bpai-delete-booking" style="width:100%; color:#b32d2e;"
                            data-booking-id="<?php echo esc_attr( $booking->id ); ?>"
                            data-redirect="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>">
                        <span class="dashicons dashicons-trash" style="vertical-align:middle;"></span>
                        <?php esc_html_e( 'Delete Booking', 'bookpilot-ai' ); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
