<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db      = new BPAI_Database();
$today   = gmdate( 'Y-m-d' );

$total_bookings   = $db->count_bookings();
$today_bookings   = $db->count_bookings( array( 'booking_date' => $today ) );
$pending_bookings = $db->count_bookings( array( 'status' => 'pending' ) );
$monthly_revenue  = $db->get_monthly_revenue();
$currency_symbol  = get_option( 'bpai_currency_symbol', '$' );

$recent_bookings = $db->get_bookings( array(
    'per_page' => 10,
    'orderby'  => 'created_at',
    'order'    => 'DESC',
) );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'BookPilot AI — Dashboard', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-stats-grid">
        <div class="bpai-stat-card bpai-stat-blue">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-calendar-alt"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $total_bookings ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Total Bookings', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
        <div class="bpai-stat-card bpai-stat-green">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-clock"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $today_bookings ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( "Today's Bookings", 'bookpilot-ai' ); ?></span>
            </div>
        </div>
        <div class="bpai-stat-card bpai-stat-orange">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-warning"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $pending_bookings ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Pending Bookings', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
        <div class="bpai-stat-card bpai-stat-purple">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-money-alt"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $currency_symbol . number_format( $monthly_revenue, 2 ) ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Revenue This Month', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
    </div>

    <div class="bpai-dashboard-row">
        <div class="bpai-dashboard-col bpai-col-wide">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Recent Bookings', 'bookpilot-ai' ); ?></h2>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" class="button button-secondary">
                        <?php esc_html_e( 'View All', 'bookpilot-ai' ); ?>
                    </a>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'ID', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Customer', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Date & Time', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Price', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $recent_bookings ) ) : ?>
                            <tr><td colspan="6" style="text-align:center; padding:20px;"><?php esc_html_e( 'No bookings yet.', 'bookpilot-ai' ); ?></td></tr>
                        <?php else : ?>
                            <?php foreach ( $recent_bookings as $booking ) : ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings&booking_id=' . absint( $booking->id ) ) ); ?>">
                                            #<?php echo esc_html( str_pad( $booking->id, 6, '0', STR_PAD_LEFT ) ); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html( $booking->customer_name ); ?></strong><br>
                                        <small><?php echo esc_html( $booking->customer_email ); ?></small>
                                    </td>
                                    <td><?php echo esc_html( $booking->service_name ); ?></td>
                                    <td>
                                        <?php echo esc_html( gmdate( get_option( 'bpai_date_format', 'Y-m-d' ), strtotime( $booking->booking_date ) ) ); ?>
                                        <br><small><?php echo esc_html( $booking->start_time ); ?></small>
                                    </td>
                                    <td>
                                        <span class="bpai-badge bpai-badge-<?php echo esc_attr( $booking->status ); ?>">
                                            <?php echo esc_html( ucfirst( $booking->status ) ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( $currency_symbol . number_format( $booking->total_price, 2 ) ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bpai-dashboard-col bpai-col-narrow">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Quick Actions', 'bookpilot-ai' ); ?></h2>
                </div>
                <div class="bpai-quick-actions">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-services' ) ); ?>" class="bpai-quick-action">
                        <span class="dashicons dashicons-tag"></span>
                        <?php esc_html_e( 'Add Service', 'bookpilot-ai' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-staff' ) ); ?>" class="bpai-quick-action">
                        <span class="dashicons dashicons-admin-users"></span>
                        <?php esc_html_e( 'Add Staff', 'bookpilot-ai' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-calendar' ) ); ?>" class="bpai-quick-action">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <?php esc_html_e( 'View Calendar', 'bookpilot-ai' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-reports' ) ); ?>" class="bpai-quick-action">
                        <span class="dashicons dashicons-chart-bar"></span>
                        <?php esc_html_e( 'View Reports', 'bookpilot-ai' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-settings' ) ); ?>" class="bpai-quick-action">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php esc_html_e( 'Settings', 'bookpilot-ai' ); ?>
                    </a>
                </div>
            </div>

            <div class="bpai-card" style="margin-top:20px;">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Shortcodes', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <p><strong><?php esc_html_e( 'Booking Form:', 'bookpilot-ai' ); ?></strong></p>
                    <code>[bpai_booking_form]</code>
                    <p style="margin-top:10px;"><strong><?php esc_html_e( 'My Bookings:', 'bookpilot-ai' ); ?></strong></p>
                    <code>[bpai_booking_list]</code>
                </div>
            </div>
        </div>
    </div>
</div>
