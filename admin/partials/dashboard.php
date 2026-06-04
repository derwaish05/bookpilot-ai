<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters on admin-only page

$db       = new BPAI_Database();
$currency = get_option( 'bpai_currency_symbol', '$' );

// ── Date range (default: last 30 days) ────────────────────────────────────
$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : gmdate( 'Y-m-d', strtotime( '-29 days' ) );
$date_to   = isset( $_GET['date_to'] )   ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) )   : gmdate( 'Y-m-d' );
$range_days = max( 1, (int) round( ( strtotime( $date_to ) - strtotime( $date_from ) ) / 86400 ) + 1 );
$prev_to    = gmdate( 'Y-m-d', strtotime( $date_from ) - 86400 );
$prev_from  = gmdate( 'Y-m-d', strtotime( $prev_to ) - ( $range_days - 1 ) * 86400 );

// ── Total appointments ──────────────────────────────────────────────────────
$appts_cur  = $db->count_bookings( array( 'date_from' => $date_from, 'date_to' => $date_to ) );
$appts_prev = $db->count_bookings( array( 'date_from' => $prev_from, 'date_to' => $prev_to ) );
$appts_pct  = $appts_prev > 0 ? round( ( $appts_cur - $appts_prev ) / $appts_prev * 100 ) : ( $appts_cur > 0 ? 100 : 0 );

// Sparkline: daily counts
$sparkline_data = array();
for ( $i = 0; $i < min( $range_days, 30 ); $i++ ) {
    $d = gmdate( 'Y-m-d', strtotime( $date_from ) + $i * 86400 );
    $sparkline_data[] = $db->count_bookings( array( 'booking_date' => $d ) );
}

// ── Customers ──────────────────────────────────────────────────────────────
global $wpdb;
$cust_emails_cur = $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
    "SELECT DISTINCT customer_email FROM {$wpdb->prefix}bpai_bookings
     WHERE booking_date BETWEEN %s AND %s AND status != 'cancelled'",
    $date_from, $date_to
) );
$cust_total = count( $cust_emails_cur );

// "New" = first booking ever is within this range
$new_cust = 0;
foreach ( $cust_emails_cur as $email ) {
    $first = $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT MIN(booking_date) FROM {$wpdb->prefix}bpai_bookings WHERE customer_email = %s AND status != 'cancelled'",
        $email
    ) );
    if ( $first >= $date_from ) $new_cust++;
}
$ret_cust      = max( 0, $cust_total - $new_cust );
$cust_prev     = (int) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
    "SELECT COUNT(DISTINCT customer_email) FROM {$wpdb->prefix}bpai_bookings
     WHERE booking_date BETWEEN %s AND %s AND status != 'cancelled'",
    $prev_from, $prev_to
) );
$cust_pct = $cust_prev > 0 ? round( ( $cust_total - $cust_prev ) / $cust_prev * 100 ) : ( $cust_total > 0 ? 100 : 0 );

// ── Occupancy rate ──────────────────────────────────────────────────────────
$bookings_range = $db->get_bookings( array( 'date_from' => $date_from, 'date_to' => $date_to, 'per_page' => 9999 ) );
$occupied_mins  = 0;
foreach ( $bookings_range as $b ) {
    if ( $b->status === 'cancelled' ) continue;
    $s = strtotime( $b->booking_date . ' ' . $b->start_time );
    $e = strtotime( $b->booking_date . ' ' . $b->end_time );
    $occupied_mins += max( 0, ( $e - $s ) / 60 );
}

$staff_list      = $db->get_staff_list( 'active' );
$available_mins  = 0;
$avail_obj       = new BPAI_Availability();
for ( $i = 0; $i < $range_days; $i++ ) {
    $d   = gmdate( 'Y-m-d', strtotime( $date_from ) + $i * 86400 );
    $dow = (int) gmdate( 'w', strtotime( $d ) );
    foreach ( $staff_list as $staff ) {
        $info = $avail_obj->get_staff_working_info_public( $staff->id, $dow );
        if ( empty( $info['is_working'] ) ) continue;
        $s = strtotime( $d . ' ' . $info['start_time'] );
        $e = strtotime( $d . ' ' . $info['end_time'] );
        $available_mins += max( 0, ( $e - $s ) / 60 );
    }
}
$occ_rate = $available_mins > 0 ? round( $occupied_mins / $available_mins * 100, 1 ) : 0;
$occ_hrs  = round( $occupied_mins / 60, 1 );
$avail_hrs = round( $available_mins / 60 );
$occ_prev_pct = 0; // simplified

// ── Revenue ────────────────────────────────────────────────────────────────
$revenue_days_cur  = array();
$revenue_days_prev = array();
$rev_labels        = array();
for ( $i = 0; $i < min( $range_days, 60 ); $i++ ) {
    $d     = gmdate( 'Y-m-d', strtotime( $date_from ) + $i * 86400 );
    $dp    = gmdate( 'Y-m-d', strtotime( $prev_from ) + $i * 86400 );
    $rev_c = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(total_price) FROM {$wpdb->prefix}bpai_bookings WHERE booking_date = %s AND payment_status = 'paid'", $d
    ) );
    $rev_p = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(total_price) FROM {$wpdb->prefix}bpai_bookings WHERE booking_date = %s AND payment_status = 'paid'", $dp
    ) );
    $revenue_days_cur[]  = $rev_c;
    $revenue_days_prev[] = $rev_p;
    $rev_labels[]        = gmdate( 'M j', strtotime( $d ) );
}
$rev_cur_total  = array_sum( $revenue_days_cur );
$rev_prev_total = array_sum( $revenue_days_prev );
$rev_pct        = $rev_prev_total > 0 ? round( ( $rev_cur_total - $rev_prev_total ) / $rev_prev_total * 100 ) : ( $rev_cur_total > 0 ? 100 : 0 );

// ── Daily occupancy heatmap (current month) ────────────────────────────────
$hm_month     = (int) gmdate( 'n' );
$hm_year      = (int) gmdate( 'Y' );
$hm_days      = (int) gmdate( 't' );
$hm_first_dow = (int) gmdate( 'w', mktime( 0, 0, 0, $hm_month, 1, $hm_year ) ); // 0=Sun
// Convert to Mon-first: 0=Mon…6=Sun
$hm_offset    = ( $hm_first_dow + 6 ) % 7;
$hm_data      = array();
for ( $d = 1; $d <= $hm_days; $d++ ) {
    $date_str = gmdate( 'Y-m-d', mktime( 0, 0, 0, $hm_month, $d, $hm_year ) );
    $cnt      = $db->count_bookings( array( 'booking_date' => $date_str ) );
    $hm_data[ $d ] = $cnt;
}
$hm_max = max( 1, max( array_values( $hm_data ) ) );

// ── Upcoming appointments ─────────────────────────────────────────────────
$upcoming = $db->get_bookings( array(
    'date_from' => gmdate( 'Y-m-d' ),
    'date_to'   => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
    'status'    => 'confirmed',
    'per_page'  => 10,
    'orderby'   => 'booking_date',
    'order'     => 'ASC',
) );

// ── Top trends: Employees ──────────────────────────────────────────────────
$trends_staff_page = max( 1, absint( $_GET['trends_page'] ?? 1 ) );
$trends_per_page   = 5;
$all_staff         = $db->get_staff_list( 'active' );
$trends_total      = count( $all_staff );
$trends_pages      = max( 1, (int) ceil( $trends_total / $trends_per_page ) );
$staff_slice       = array_slice( $all_staff, ( $trends_staff_page - 1 ) * $trends_per_page, $trends_per_page );
$max_appts         = 1;
$staff_trends      = array();
foreach ( $all_staff as $s ) {
    $sc = $db->count_bookings( array( 'staff_id' => $s->id, 'date_from' => $date_from, 'date_to' => $date_to ) );
    if ( $sc > $max_appts ) $max_appts = $sc;
}
foreach ( $staff_slice as $s ) {
    $sc  = $db->count_bookings( array( 'staff_id' => $s->id, 'date_from' => $date_from, 'date_to' => $date_to ) );
    $rev = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(total_price) FROM {$wpdb->prefix}bpai_bookings
         WHERE staff_id = %d AND booking_date BETWEEN %s AND %s AND payment_status = 'paid'",
        $s->id, $date_from, $date_to
    ) );
    $hrs = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))) / 3600
         FROM {$wpdb->prefix}bpai_bookings
         WHERE staff_id = %d AND booking_date BETWEEN %s AND %s AND status != 'cancelled'",
        $s->id, $date_from, $date_to
    ) );
    $pct = $max_appts > 0 ? round( $sc / $max_appts * 100 ) : 0;
    $staff_trends[] = compact( 's', 'sc', 'rev', 'hrs', 'pct' );
}

// ── Top trends: Services ───────────────────────────────────────────────────
$all_services  = $db->get_services( 'active' );
$svc_max       = 1;
foreach ( $all_services as $sv ) {
    $c = $db->count_bookings( array( 'service_id' => $sv->id, 'date_from' => $date_from, 'date_to' => $date_to ) );
    if ( $c > $svc_max ) $svc_max = $c;
}
$svc_trends = array();
foreach ( array_slice( $all_services, 0, 5 ) as $sv ) {
    $sc  = $db->count_bookings( array( 'service_id' => $sv->id, 'date_from' => $date_from, 'date_to' => $date_to ) );
    $rev = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(total_price) FROM {$wpdb->prefix}bpai_bookings
         WHERE service_id = %d AND booking_date BETWEEN %s AND %s AND payment_status = 'paid'",
        $sv->id, $date_from, $date_to
    ) );
    $hrs = (float) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin dashboard stats on a custom table; query is prepared.
        "SELECT SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time))) / 3600
         FROM {$wpdb->prefix}bpai_bookings
         WHERE service_id = %d AND booking_date BETWEEN %s AND %s AND status != 'cancelled'",
        $sv->id, $date_from, $date_to
    ) );
    $pct = $svc_max > 0 ? round( $sc / $svc_max * 100 ) : 0;
    $svc_trends[] = compact( 'sv', 'sc', 'rev', 'hrs', 'pct' );
}

// ── Helper: pct badge ──────────────────────────────────────────────────────
function bpai_pct_badge( $pct ) {
    $color = $pct >= 0 ? '#27ae60' : '#e74c3c';
    $arrow = $pct >= 0 ? '&#8593;' : '&#8595;';
    return '<span style="display:inline-flex;align-items:center;gap:3px;font-size:12px;font-weight:600;color:' . $color . ';background:' . $color . '18;border-radius:20px;padding:2px 8px;">'
        . $arrow . ' ' . abs( $pct ) . '%</span>';
}
function bpai_fmt_hrs( $hrs ) {
    $h = floor( $hrs );
    $m = round( ( $hrs - $h ) * 60 );
    return $h . 'h' . ( $m ? $m . 'min' : '' );
}
?>
<div class="wrap bpai-wrap">
<style>
/* Dashboard — aligned to plugin theme (admin.css) */
.bpai-dash { --primary:#3858e9; --green:#27ae60; --orange:#f39c12; --red:#e74c3c; --dark:#2c3e50; --text:#555; --muted:#7f8c8d; --border:#e0e0e0; --bg:#f8f9fa; }
.bpai-dash-topbar { display:flex;align-items:center;gap:8px;margin-bottom:20px;flex-wrap:wrap; }
.bpai-daterange { display:flex;align-items:center;gap:6px;border:1px solid #ccc;border-radius:4px;padding:5px 12px;background:#fff;font-size:13px;color:var(--dark);height:34px; }
.bpai-daterange input[type=date] { border:none;outline:none;font-size:13px;color:var(--dark);background:transparent;cursor:pointer; }
.bpai-stats-row { display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:20px; }
.bpai-stat-box { background:#fff;border:1px solid var(--border);border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.05);padding:18px;position:relative;overflow:hidden; }
.bpai-stat-box h4 { margin:0 0 6px;font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px; }
.bpai-stat-box .bpai-stat-num { font-size:26px;font-weight:700;color:var(--dark);display:flex;align-items:center;gap:10px; }
.bpai-stat-sparkline { position:absolute;bottom:0;right:0;width:130px;height:55px;opacity:.85; }
.bpai-stat-detail { margin-top:10px;font-size:12px;color:var(--muted); }
.bpai-stat-detail .bpai-stat-bar { height:4px;background:var(--border);border-radius:2px;margin-top:3px;overflow:hidden; }
.bpai-stat-detail .bpai-stat-bar-fill { height:100%;border-radius:2px;background:var(--primary); }
.bpai-dash-mid { display:grid;grid-template-columns:1fr 340px;gap:16px;margin-bottom:20px; }
/* Reuse .bpai-card from admin.css — add padding override */
.bpai-dash-section { background:#fff;border:1px solid var(--border);border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.05);padding:18px; }
.bpai-dash-section h3 { margin:0 0 14px;font-size:14px;font-weight:700;color:var(--dark); }
/* Heatmap */
.bpai-hm-grid { display:grid;grid-template-columns:repeat(7,1fr);gap:3px;margin-bottom:6px; }
.bpai-hm-cell { width:100%;aspect-ratio:1;border-radius:3px;background:#f0f0f1; }
.bpai-hm-day-labels { display:grid;grid-template-columns:repeat(7,1fr);gap:3px; }
.bpai-hm-day-labels span { font-size:10px;color:var(--muted);text-align:center; }
/* Upcoming table — extends .bpai-table */
.bpai-dash-table { width:100%;border-collapse:collapse;font-size:13px; }
.bpai-dash-table th { padding:8px 10px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;border-bottom:2px solid var(--border);background:var(--bg); }
.bpai-dash-table td { padding:10px 10px;border-bottom:1px solid #f0f0f0;color:var(--dark);vertical-align:middle; }
.bpai-dash-table tr:last-child td { border-bottom:none; }
.bpai-dash-table tr:hover td { background:#fafbfc; }
/* Trends */
.bpai-trends-tabs { display:flex;gap:0;margin-bottom:14px;border:1px solid var(--border);border-radius:4px;overflow:hidden;width:fit-content; }
.bpai-trends-tab { padding:6px 16px;font-size:13px;font-weight:600;cursor:pointer;color:var(--text);background:transparent;border:none;transition:all .15s; }
.bpai-trends-tab.active { background:transparent;color:var(--primary);border-bottom:2px solid var(--primary); }
.bpai-trends-pct-bar { height:5px;background:var(--border);border-radius:2px;min-width:80px;overflow:hidden; }
.bpai-trends-pct-bar-fill { height:100%;background:var(--primary);border-radius:2px; }
.bpai-trends-pagination { display:flex;align-items:center;gap:6px;margin-top:14px;font-size:13px;color:var(--text); }
.bpai-trends-pagination a { display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border:1px solid var(--border);border-radius:4px;color:var(--dark);text-decoration:none;font-size:13px; }
.bpai-trends-pagination a:hover,.bpai-trends-pagination a.active { background:var(--primary);border-color:var(--primary);color:#fff; }
@media (max-width:960px) { .bpai-stats-row { grid-template-columns:1fr 1fr; } .bpai-dash-mid { grid-template-columns:1fr; } }
@media (max-width:640px) { .bpai-stats-row { grid-template-columns:1fr; } }
</style>

<div class="bpai-dash">

    <!-- ── Top bar ── -->
    <div class="bpai-dash-topbar">
        <form method="get" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <input type="hidden" name="page" value="bookpilot-ai">
            <div class="bpai-daterange">
                <span class="dashicons dashicons-calendar-alt" style="color:#8494b4;font-size:16px;"></span>
                <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>">
                <span style="color:#c0c8d8;">–</span>
                <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>">
            </div>
            <button type="submit" class="button button-primary">
                <span class="dashicons dashicons-search" style="margin-top:3px;"></span>
                <?php esc_html_e( 'Filter', 'bookpilot-ai' ); ?>
            </button>
        </form>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-create-booking' ) ); ?>"
           class="button button-primary" style="margin-left:auto;padding:6px 16px;">
            + <?php esc_html_e( 'New Booking', 'bookpilot-ai' ); ?>
        </a>
    </div>

    <!-- ── Stats row ── -->
    <div class="bpai-stats-row">

        <!-- Total appointments -->
        <div class="bpai-stat-box">
            <h4><?php esc_html_e( 'Total appointments', 'bookpilot-ai' ); ?></h4>
            <div class="bpai-stat-num">
                <?php echo esc_html( $appts_cur ); ?>
                <?php echo bpai_pct_badge( $appts_pct ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <canvas class="bpai-stat-sparkline" id="bpai-spark-appts"></canvas>
        </div>

        <!-- Customers -->
        <div class="bpai-stat-box">
            <h4><?php esc_html_e( 'Customers', 'bookpilot-ai' ); ?></h4>
            <div class="bpai-stat-num">
                <?php echo esc_html( $cust_total ); ?>
                <?php echo bpai_pct_badge( $cust_pct ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="bpai-stat-detail">
                <div style="display:flex;justify-content:space-between;margin-bottom:2px;">
                    <span>● <?php esc_html_e( 'New', 'bookpilot-ai' ); ?> <strong><?php echo esc_html( $new_cust ); ?></strong></span>
                    <span><?php echo $cust_total > 0 ? esc_html( round( $new_cust / $cust_total * 100 ) ) : 0; ?>%</span>
                </div>
                <div class="bpai-stat-bar"><div class="bpai-stat-bar-fill" style="width:<?php echo esc_attr( $cust_total > 0 ? round( $new_cust / $cust_total * 100 ) : 0 ); ?>%;background:#27ae60;"></div></div>
                <div style="display:flex;justify-content:space-between;margin-top:5px;margin-bottom:2px;">
                    <span>● <?php esc_html_e( 'Returning', 'bookpilot-ai' ); ?> <strong><?php echo esc_html( $ret_cust ); ?></strong></span>
                    <span><?php echo $cust_total > 0 ? esc_html( round( $ret_cust / $cust_total * 100 ) ) : 0; ?>%</span>
                </div>
                <div class="bpai-stat-bar"><div class="bpai-stat-bar-fill" style="width:<?php echo esc_attr( $cust_total > 0 ? round( $ret_cust / $cust_total * 100 ) : 0 ); ?>%;background:var(--primary);"></div></div>
            </div>
        </div>

        <!-- Occupancy rate -->
        <div class="bpai-stat-box">
            <h4><?php esc_html_e( 'Occupancy rate', 'bookpilot-ai' ); ?></h4>
            <div class="bpai-stat-num">
                <?php echo esc_html( $occ_rate ); ?>%
                <?php echo bpai_pct_badge( $occ_prev_pct ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="bpai-stat-detail">
                <div style="display:flex;justify-content:space-between;margin-bottom:2px;">
                    <span>■ <?php esc_html_e( 'Occupied', 'bookpilot-ai' ); ?> <strong><?php echo esc_html( bpai_fmt_hrs( $occ_hrs ) ); ?></strong></span>
                    <span><?php echo esc_html( $occ_rate ); ?>%</span>
                </div>
                <div class="bpai-stat-bar"><div class="bpai-stat-bar-fill" style="width:<?php echo esc_attr( min(100,$occ_rate) ); ?>%;background:var(--primary);"></div></div>
                <div style="display:flex;justify-content:space-between;margin-top:5px;margin-bottom:2px;">
                    <span>■ <?php esc_html_e( 'Available', 'bookpilot-ai' ); ?> <strong><?php echo esc_html( bpai_fmt_hrs( $avail_hrs ) ); ?></strong></span>
                    <span><?php echo esc_html( $avail_hrs > 0 ? round( ( $avail_hrs - $occ_hrs ) / $avail_hrs * 100, 1 ) : 100 ); ?>%</span>
                </div>
                <div class="bpai-stat-bar"><div class="bpai-stat-bar-fill" style="width:<?php echo esc_attr( $avail_hrs > 0 ? min(100,round(($avail_hrs-$occ_hrs)/$avail_hrs*100,1)) : 100 ); ?>%;background:#c0c8d8;"></div></div>
            </div>
        </div>

    </div><!-- /.bpai-stats-row -->

    <!-- ── Revenue + Daily occupancy ── -->
    <div class="bpai-dash-mid">

        <div class="bpai-dash-section">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                <div>
                    <h3 style="margin-bottom:4px;"><?php esc_html_e( 'Revenue', 'bookpilot-ai' ); ?></h3>
                    <div style="font-size:26px;font-weight:800;color:#1a2340;display:flex;align-items:center;gap:10px;">
                        <?php echo esc_html( $currency . number_format( $rev_cur_total, 2 ) ); ?>
                        <?php echo bpai_pct_badge( $rev_pct ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                </div>
                <div style="display:flex;gap:14px;font-size:12px;color:#8494b4;margin-top:6px;">
                    <span><span style="display:inline-block;width:14px;height:3px;background:var(--primary);border-radius:2px;vertical-align:middle;margin-right:4px;"></span>
                        <?php esc_html_e( 'This range', 'bookpilot-ai' ); ?> <strong style="color:#1a2340;"><?php echo esc_html( $currency . number_format( $rev_cur_total, 2 ) ); ?></strong></span>
                    <span><span style="display:inline-block;width:14px;height:3px;background:#c0c8d8;border-radius:2px;vertical-align:middle;margin-right:4px;"></span>
                        <?php esc_html_e( 'Previous range', 'bookpilot-ai' ); ?> <strong style="color:#1a2340;"><?php echo esc_html( $currency . number_format( $rev_prev_total, 2 ) ); ?></strong></span>
                </div>
            </div>
            <canvas id="bpai-revenue-chart" style="width:100%;max-height:220px;"></canvas>
        </div>

        <!-- Daily occupancy heatmap -->
        <div class="bpai-dash-section">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <h3 style="margin:0;"><?php esc_html_e( 'Daily occupancy', 'bookpilot-ai' ); ?></h3>
                <span style="font-size:13px;font-weight:600;color:#8494b4;"><?php echo esc_html( gmdate( 'M, Y' ) ); ?></span>
            </div>
            <?php
            $total_cells = $hm_offset + $hm_days;
            $grid_cells  = (int) ceil( $total_cells / 7 ) * 7;
            echo '<div class="bpai-hm-grid">';
            for ( $cell = 0; $cell < $grid_cells; $cell++ ) {
                $day_num = $cell - $hm_offset + 1;
                if ( $day_num < 1 || $day_num > $hm_days ) {
                    echo '<div class="bpai-hm-cell" style="background:#f8f9ff;"></div>';
                } else {
                    $cnt      = $hm_data[ $day_num ] ?? 0;
                    $alpha    = $cnt > 0 ? min( 1, 0.3 + ( $cnt / $hm_max ) * 0.7 ) : 0;
                    $is_today = (int) gmdate( 'j' ) === $day_num;
                    $bg       = $cnt > 0 ? 'rgba(52,152,219,' . $alpha . ')' : '#f0f0f1';
                    $border   = $is_today ? 'border:2px solid #3858e9;' : '';
                    $title    = 'title="' . esc_attr( gmdate( 'M j', mktime( 0,0,0,$hm_month,$day_num,$hm_year ) ) . ': ' . $cnt . ' appt' . ($cnt!==1?'s':'') ) . '"';
                    echo '<div class="bpai-hm-cell" style="background:' . esc_attr( $bg ) . ';' . esc_attr( $border ) . '" ' . $title . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
            }
            echo '</div>';
            ?>
            <div class="bpai-hm-day-labels">
                <?php foreach ( array( 'M', 'T', 'W', 'T', 'F', 'S', 'S' ) as $dl ) : ?>
                    <span><?php echo esc_html( $dl ); ?></span>
                <?php endforeach; ?>
            </div>
            <p style="font-size:11px;color:#8494b4;margin:12px 0 0;display:flex;align-items:flex-start;gap:6px;">
                <span class="dashicons dashicons-info" style="font-size:14px;width:14px;height:14px;flex-shrink:0;margin-top:1px;"></span>
                <?php esc_html_e( 'This widget shows monthly data instead of using the global date range.', 'bookpilot-ai' ); ?>
            </p>
        </div>

    </div><!-- /.bpai-dash-mid -->

    <!-- ── Upcoming appointments ── -->
    <div class="bpai-dash-section" style="margin-bottom:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <h3 style="margin:0;"><?php esc_html_e( 'Upcoming appointments', 'bookpilot-ai' ); ?></h3>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" style="font-size:13px;color:var(--primary);text-decoration:none;font-weight:600;"><?php esc_html_e( 'View all →', 'bookpilot-ai' ); ?></a>
        </div>
        <?php if ( empty( $upcoming ) ) : ?>
            <p style="color:#8494b4;font-size:13px;"><?php esc_html_e( 'No upcoming appointments.', 'bookpilot-ai' ); ?></p>
        <?php else : ?>
        <table class="bpai-dash-table">
            <thead><tr>
                <th><?php esc_html_e( 'DATE', 'bookpilot-ai' ); ?></th>
                <th><?php esc_html_e( 'TIME', 'bookpilot-ai' ); ?></th>
                <th><?php esc_html_e( 'CUSTOMER', 'bookpilot-ai' ); ?></th>
                <th><?php esc_html_e( 'EMPLOYEE', 'bookpilot-ai' ); ?></th>
                <th><?php esc_html_e( 'SERVICE', 'bookpilot-ai' ); ?></th>
                <th><?php esc_html_e( 'DURATION', 'bookpilot-ai' ); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ( $upcoming as $b ) :
                $svc      = $db->get_service( $b->service_id );
                $dur_mins = $svc ? (int) $svc->duration : 0;
                $dur_str  = bpai_fmt_hrs( $dur_mins / 60 );
                $dp       = explode( '-', $b->booking_date );
                $mo_names = array('','January','February','March','April','May','June','July','August','September','October','November','December');
                $date_str = $mo_names[ (int)$dp[1] ] . ' ' . (int)$dp[2] . ', ' . $dp[0];
                $h        = (int) substr( $b->start_time, 0, 2 );
                $m        = substr( $b->start_time, 3, 2 );
                $t_fmt    = ( $h % 12 ?: 12 ) . ':' . $m . ' ' . ( $h >= 12 ? 'pm' : 'am' );
            ?>
            <tr>
                <td style="font-weight:500;color:#1a2340;"><?php echo esc_html( $date_str ); ?></td>
                <td><?php echo esc_html( $t_fmt ); ?></td>
                <td><?php echo esc_html( $b->customer_name ); ?></td>
                <td>
                    <span style="display:flex;align-items:center;gap:6px;">
                        <span class="dashicons dashicons-admin-users" style="color:#8494b4;font-size:14px;width:14px;height:14px;"></span>
                        <?php echo esc_html( $b->staff_name ?: '—' ); ?>
                    </span>
                </td>
                <td><?php echo esc_html( $b->service_name ?: '—' ); ?></td>
                <td><?php echo esc_html( $dur_str ?: '—' ); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- ── Top trends ── -->
    <div class="bpai-dash-section" style="margin-bottom:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <h3 style="margin:0;"><?php esc_html_e( 'Top trends', 'bookpilot-ai' ); ?></h3>
        </div>

        <div class="bpai-trends-tabs">
            <button class="bpai-trends-tab active" onclick="bpaiShowTrend('employees',this)"><?php esc_html_e( 'Employees', 'bookpilot-ai' ); ?></button>
            <button class="bpai-trends-tab" onclick="bpaiShowTrend('services',this)"><?php esc_html_e( 'Services', 'bookpilot-ai' ); ?></button>
        </div>

        <!-- Employees table -->
        <div id="bpai-trend-employees">
            <table class="bpai-dash-table">
                <thead><tr>
                    <th><?php esc_html_e( 'EMPLOYEE', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( '# OF APPOINTMENTS', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'SUM OF PAYMENTS', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( '# OF HOURS', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'PERCENTAGE OF LOAD', 'bookpilot-ai' ); ?></th>
                </tr></thead>
                <tbody>
                <?php if ( empty( $staff_trends ) ) : ?>
                    <tr><td colspan="5" style="text-align:center;color:#8494b4;padding:20px;"><?php esc_html_e( 'No data for this period.', 'bookpilot-ai' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $staff_trends as $row ) : ?>
                    <tr>
                        <td>
                            <span style="display:flex;align-items:center;gap:8px;">
                                <?php if ( ! empty( $row['s']->photo ) ) : ?>
                                    <img src="<?php echo esc_url( $row['s']->photo ); ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">
                                <?php else : ?>
                                    <span class="dashicons dashicons-admin-users" style="color:#8494b4;font-size:16px;width:16px;height:16px;"></span>
                                <?php endif; ?>
                                <?php echo esc_html( $row['s']->name ); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $row['sc'] ); ?></td>
                        <td><?php echo esc_html( $currency . number_format( (float)$row['rev'], 2 ) ); ?></td>
                        <td><?php echo esc_html( bpai_fmt_hrs( (float)$row['hrs'] ) ?: '0h' ); ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="bpai-trends-pct-bar" style="flex:1;">
                                    <div class="bpai-trends-pct-bar-fill" style="width:<?php echo esc_attr( $row['pct'] ); ?>%;"></div>
                                </div>
                                <span style="font-size:12px;font-weight:700;color:#1a2340;min-width:32px;"><?php echo esc_html( $row['pct'] ); ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
            <?php if ( $trends_pages > 1 ) : ?>
            <div class="bpai-trends-pagination">
                <span><?php echo esc_html( sprintf( 'Total %d', $trends_total ) ); ?></span>
                <?php
                $base_url = add_query_arg( array( 'page' => 'bookpilot-ai', 'date_from' => $date_from, 'date_to' => $date_to ), admin_url( 'admin.php' ) );
                if ( $trends_staff_page > 1 ) :
                    echo '<a href="' . esc_url( add_query_arg( 'trends_page', $trends_staff_page - 1, $base_url ) ) . '">&#8249;</a>';
                endif;
                for ( $p = 1; $p <= $trends_pages; $p++ ) :
                    $cls = ( $p === $trends_staff_page ) ? ' active' : '';
                    echo '<a href="' . esc_url( add_query_arg( 'trends_page', $p, $base_url ) ) . '" class="' . esc_attr( $cls ) . '">' . esc_html( $p ) . '</a>';
                endfor;
                if ( $trends_staff_page < $trends_pages ) :
                    echo '<a href="' . esc_url( add_query_arg( 'trends_page', $trends_staff_page + 1, $base_url ) ) . '">&#8250;</a>';
                endif;
                ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Services table -->
        <div id="bpai-trend-services" style="display:none;">
            <table class="bpai-dash-table">
                <thead><tr>
                    <th><?php esc_html_e( 'SERVICE', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( '# OF APPOINTMENTS', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'REVENUE', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( '# OF HOURS', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'PERCENTAGE OF LOAD', 'bookpilot-ai' ); ?></th>
                </tr></thead>
                <tbody>
                <?php if ( empty( $svc_trends ) ) : ?>
                    <tr><td colspan="5" style="text-align:center;color:#8494b4;padding:20px;"><?php esc_html_e( 'No data for this period.', 'bookpilot-ai' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ( $svc_trends as $row ) : ?>
                    <tr>
                        <td>
                            <span style="display:flex;align-items:center;gap:8px;">
                                <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?php echo esc_attr( $row['sv']->color ?? '#3858e9' ); ?>;"></span>
                                <?php echo esc_html( $row['sv']->name ); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html( $row['sc'] ); ?></td>
                        <td><?php echo esc_html( $currency . number_format( (float)$row['rev'], 2 ) ); ?></td>
                        <td><?php echo esc_html( bpai_fmt_hrs( (float)$row['hrs'] ) ?: '0h' ); ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="bpai-trends-pct-bar" style="flex:1;">
                                    <div class="bpai-trends-pct-bar-fill" style="width:<?php echo esc_attr( $row['pct'] ); ?>%;"></div>
                                </div>
                                <span style="font-size:12px;font-weight:700;color:#1a2340;min-width:32px;"><?php echo esc_html( $row['pct'] ); ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div><!-- top trends -->

</div><!-- .bpai-dash -->

<script>
// Tab switcher
function bpaiShowTrend(tab, btn) {
    document.getElementById('bpai-trend-employees').style.display = tab === 'employees' ? '' : 'none';
    document.getElementById('bpai-trend-services').style.display  = tab === 'services'  ? '' : 'none';
    document.querySelectorAll('.bpai-trends-tab').forEach(function(b){ b.classList.remove('active'); });
    btn.classList.add('active');
}

// Charts (Chart.js)
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    // Sparkline – total appointments
    var sparkCtx = document.getElementById('bpai-spark-appts');
    if (sparkCtx) {
        new Chart(sparkCtx, {
            type: 'line',
            data: {
                labels: <?php echo wp_json_encode( array_keys( $sparkline_data ) ); ?>,
                datasets: [{ data: <?php echo wp_json_encode( array_values( $sparkline_data ) ); ?>, borderColor: '#27ae60', borderWidth: 2, fill: true, backgroundColor: 'rgba(39,174,96,.15)', tension: .4, pointRadius: 0 }]
            },
            options: { plugins:{legend:{display:false}}, scales:{x:{display:false},y:{display:false}}, animation:false }
        });
    }

    // Revenue line chart
    var revCtx = document.getElementById('bpai-revenue-chart');
    if (revCtx) {
        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: <?php echo wp_json_encode( $rev_labels ); ?>,
                datasets: [
                    { label: '<?php echo esc_js( __( 'This range', 'bookpilot-ai' ) ); ?>', data: <?php echo wp_json_encode( $revenue_days_cur ); ?>, borderColor: '#3858e9', borderWidth: 2.5, fill: false, tension: .4, pointRadius: 0, pointHoverRadius: 5 },
                    { label: '<?php echo esc_js( __( 'Previous range', 'bookpilot-ai' ) ); ?>', data: <?php echo wp_json_encode( $revenue_days_prev ); ?>, borderColor: '#c0c8d8', borderWidth: 1.5, borderDash: [4,4], fill: false, tension: .4, pointRadius: 0 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#8494b4', font: { size: 11 }, maxTicksLimit: 8 } },
                    y: { grid: { color: '#f0f2f8' }, ticks: { color: '#8494b4', font: { size: 11 }, callback: function(v){ return '<?php echo esc_js( $currency ); ?>' + v.toFixed(0); } } }
                }
            }
        });
    }
});
</script>
</div>
