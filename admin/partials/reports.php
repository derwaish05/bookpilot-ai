<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$currency_symbol = get_option( 'bpai_currency_symbol', '$' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- admin-only date range filter; no state change performed.
$date_from       = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : gmdate( 'Y-m-01' );
$date_to         = isset( $_GET['date_to'] )   ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) )   : gmdate( 'Y-m-t' );
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$db   = new BPAI_Database();
$data = $db->get_report_data( $date_from, $date_to );

$summary    = $data['summary'];
$by_service = $data['by_service'];
$by_staff   = $data['by_staff'];
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Reports', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <!-- Date Range Filter -->
    <div class="bpai-card" style="margin-bottom:20px;">
        <div style="padding:15px;">
            <form method="get" action="" class="bpai-report-filter-form">
                <input type="hidden" name="page" value="bpai-reports">
                <label><strong><?php esc_html_e( 'From:', 'bookpilot-ai' ); ?></strong>
                    <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" class="bpai-filter-input">
                </label>
                <label><strong><?php esc_html_e( 'To:', 'bookpilot-ai' ); ?></strong>
                    <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" class="bpai-filter-input">
                </label>
                <button type="submit" class="button button-primary"><?php esc_html_e( 'Generate Report', 'bookpilot-ai' ); ?></button>
                <button type="button" id="bpai-export-csv-btn" class="button"
                        data-date-from="<?php echo esc_attr( $date_from ); ?>"
                        data-date-to="<?php echo esc_attr( $date_to ); ?>">
                    <span class="dashicons dashicons-download" style="vertical-align:middle;"></span>
                    <?php esc_html_e( 'Export CSV', 'bookpilot-ai' ); ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="bpai-stats-grid bpai-stats-grid-3">
        <div class="bpai-stat-card bpai-stat-blue">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-calendar-alt"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( number_format( $summary->total_bookings ?? 0 ) ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Total Bookings', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
        <div class="bpai-stat-card bpai-stat-green">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-money-alt"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $currency_symbol . number_format( floatval( $summary->total_revenue ?? 0 ), 2 ) ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Total Revenue', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
        <div class="bpai-stat-card bpai-stat-purple">
            <div class="bpai-stat-icon"><span class="dashicons dashicons-chart-line"></span></div>
            <div class="bpai-stat-content">
                <span class="bpai-stat-number"><?php echo esc_html( $currency_symbol . number_format( floatval( $summary->avg_booking_value ?? 0 ), 2 ) ); ?></span>
                <span class="bpai-stat-label"><?php esc_html_e( 'Avg. Booking Value', 'bookpilot-ai' ); ?></span>
            </div>
        </div>
    </div>

    <div class="bpai-report-row">
        <!-- By Service -->
        <div class="bpai-report-col">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Bookings by Service', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <?php if ( ! empty( $by_service ) ) : ?>
                        <canvas id="bpai-service-chart" height="250"></canvas>
                    <?php endif; ?>
                    <table class="widefat bpai-table" style="margin-top:15px;">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></th>
                                <th><?php esc_html_e( 'Bookings', 'bookpilot-ai' ); ?></th>
                                <th><?php esc_html_e( 'Revenue', 'bookpilot-ai' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $by_service ) ) : ?>
                                <tr><td colspan="3" style="text-align:center;"><?php esc_html_e( 'No data for this period.', 'bookpilot-ai' ); ?></td></tr>
                            <?php else : ?>
                                <?php foreach ( $by_service as $row ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $row->service_name ?: __( 'Unknown', 'bookpilot-ai' ) ); ?></td>
                                        <td><?php echo esc_html( $row->bookings_count ); ?></td>
                                        <td><?php echo esc_html( $currency_symbol . number_format( floatval( $row->revenue ), 2 ) ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- By Staff -->
        <div class="bpai-report-col">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'Bookings by Staff', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <table class="widefat bpai-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Staff Member', 'bookpilot-ai' ); ?></th>
                                <th><?php esc_html_e( 'Bookings', 'bookpilot-ai' ); ?></th>
                                <th><?php esc_html_e( 'Revenue', 'bookpilot-ai' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $by_staff ) ) : ?>
                                <tr><td colspan="3" style="text-align:center;"><?php esc_html_e( 'No data for this period.', 'bookpilot-ai' ); ?></td></tr>
                            <?php else : ?>
                                <?php foreach ( $by_staff as $row ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $row->staff_name ?: __( 'Unknown', 'bookpilot-ai' ) ); ?></td>
                                        <td><?php echo esc_html( $row->bookings_count ); ?></td>
                                        <td><?php echo esc_html( $currency_symbol . number_format( floatval( $row->revenue ), 2 ) ); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

