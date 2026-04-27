<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.
/**
 * Variables available: $bookings, $message, $email, $currency_symbol, $date_format, $time_format
 */
?>
<div class="bpai-booking-list-wrap">
    <h3><?php esc_html_e( 'My Bookings', 'bookpilot-ai' ); ?></h3>

    <?php if ( ! is_user_logged_in() && empty( $bookings ) ) : ?>
        <!-- Email lookup form -->
        <form method="post" class="bpai-lookup-form">
            <?php wp_nonce_field( 'bpai_lookup_booking', 'bpai_lookup_nonce' ); ?>
            <div class="bpai-field-group">
                <label class="bpai-label"><?php esc_html_e( 'Enter your email address to view your bookings:', 'bookpilot-ai' ); ?></label>
                <div class="bpai-lookup-input-group">
                    <input type="email" name="bpai_lookup_email" class="bpai-input"
                           value="<?php echo esc_attr( $email ); ?>"
                           placeholder="you@example.com" required>
                    <button type="submit" class="bpai-btn bpai-btn-primary">
                        <?php esc_html_e( 'Find Bookings', 'bookpilot-ai' ); ?>
                    </button>
                </div>
            </div>
        </form>
    <?php endif; ?>

    <?php if ( $message ) : ?>
        <div class="bpai-notice bpai-notice-info"><?php echo esc_html( $message ); ?></div>
    <?php endif; ?>

    <?php if ( ! empty( $bookings ) ) : ?>
        <div class="bpai-my-bookings-table-wrap">
            <table class="bpai-my-bookings-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Booking ID', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Date & Time', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Price', 'bookpilot-ai' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $bookings as $booking ) : ?>
                        <tr>
                            <td><strong>#<?php echo esc_html( str_pad( $booking->id, 6, '0', STR_PAD_LEFT ) ); ?></strong></td>
                            <td><?php echo esc_html( $booking->service_name ); ?></td>
                            <td><?php echo esc_html( $booking->staff_name ?: '—' ); ?></td>
                            <td>
                                <?php echo esc_html( gmdate( $date_format, strtotime( $booking->booking_date ) ) ); ?><br>
                                <small>
                                    <?php echo esc_html( gmdate( $time_format, strtotime( $booking->start_time ) ) ); ?>
                                    &ndash;
                                    <?php echo esc_html( gmdate( $time_format, strtotime( $booking->end_time ) ) ); ?>
                                </small>
                            </td>
                            <td>
                                <span class="bpai-status-badge bpai-status-<?php echo esc_attr( $booking->status ); ?>">
                                    <?php echo esc_html( ucfirst( $booking->status ) ); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html( $currency_symbol . number_format( $booking->total_price, 2 ) ); ?></td>
                            <td>
                                <?php if ( in_array( $booking->status, array( 'pending', 'confirmed' ), true ) ) : ?>
                                    <button type="button" class="bpai-btn bpai-btn-sm bpai-btn-cancel"
                                            data-booking-id="<?php echo esc_attr( $booking->id ); ?>"
                                            data-email="<?php echo esc_attr( $booking->customer_email ); ?>">
                                        <?php esc_html_e( 'Cancel', 'bookpilot-ai' ); ?>
                                    </button>
                                <?php else : ?>
                                    <span style="color:#999; font-size:12px;"><?php esc_html_e( 'No actions', 'bookpilot-ai' ); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ( $email && ! $message ) : ?>
        <p class="bpai-no-bookings"><?php esc_html_e( 'No bookings found.', 'bookpilot-ai' ); ?></p>
    <?php endif; ?>
</div>
