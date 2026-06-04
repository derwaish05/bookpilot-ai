<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db              = new BPAI_Database();
$currency_symbol = get_option( 'bpai_currency_symbol', '$' );
$date_format     = get_option( 'bpai_date_format', 'Y-m-d' );
$time_format     = get_option( 'bpai_time_format', 'H:i' );

// Filters — this page is already protected by WordPress admin authentication; nonce is not required for read-only filter params.
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$filter_status  = isset( $_GET['status'] )     ? sanitize_text_field( wp_unslash( $_GET['status'] ) )     : '';
$filter_service = isset( $_GET['service_id'] ) ? absint( $_GET['service_id'] )                            : 0;
$filter_staff   = isset( $_GET['staff_id'] )   ? absint( $_GET['staff_id'] )                              : 0;
$filter_from    = isset( $_GET['date_from'] )  ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) )  : '';
$filter_to      = isset( $_GET['date_to'] )    ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) )    : '';
$search         = isset( $_GET['s'] )          ? sanitize_text_field( wp_unslash( $_GET['s'] ) )          : '';
$current_page   = isset( $_GET['paged'] )      ? max( 1, absint( $_GET['paged'] ) )                       : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$per_page       = 20;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- all GET params below are read-only admin filters; no state changes occur.
$args = array(
    'status'       => $filter_status,
    'service_id'   => $filter_service,
    'staff_id'     => $filter_staff,
    'date_from'    => $filter_from,
    'date_to'      => $filter_to,
    'search'       => $search,
    'per_page'     => $per_page,
    'page'         => $current_page,
    'orderby'      => isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'id',
    'order'        => isset( $_GET['order'] )   ? sanitize_text_field( wp_unslash( $_GET['order'] ) )   : 'DESC',
);
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$bookings     = $db->get_bookings( $args );
$total        = $db->count_bookings( $args );
$total_pages  = ceil( $total / $per_page );
$services     = $db->get_services();
$staff_list   = $db->get_staff_list();
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Bookings', 'bookpilot-ai' ); ?></h1>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-create-booking' ) ); ?>" class="button button-primary page-title-action">
        + <?php esc_html_e( 'New Booking', 'bookpilot-ai' ); ?>
    </a>
    <hr class="wp-header-end">

    <div class="bpai-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="bpai-bookings">

            <input type="text" name="s" placeholder="<?php esc_attr_e( 'Order ID, name or email…', 'bookpilot-ai' ); ?>"
                   value="<?php echo esc_attr( $search ); ?>" class="bpai-filter-input">

            <select name="status" class="bpai-filter-select">
                <option value=""><?php esc_html_e( 'All Statuses', 'bookpilot-ai' ); ?></option>
                <?php foreach ( array( 'pending', 'confirmed', 'cancelled', 'completed' ) as $s ) : ?>
                    <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $filter_status, $s ); ?>>
                        <?php echo esc_html( ucfirst( $s ) ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="service_id" class="bpai-filter-select">
                <option value=""><?php esc_html_e( 'All Services', 'bookpilot-ai' ); ?></option>
                <?php foreach ( $services as $service ) : ?>
                    <option value="<?php echo esc_attr( $service->id ); ?>" <?php selected( $filter_service, $service->id ); ?>>
                        <?php echo esc_html( $service->name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="staff_id" class="bpai-filter-select">
                <option value=""><?php esc_html_e( 'All Staff', 'bookpilot-ai' ); ?></option>
                <?php foreach ( $staff_list as $staff ) : ?>
                    <option value="<?php echo esc_attr( $staff->id ); ?>" <?php selected( $filter_staff, $staff->id ); ?>>
                        <?php echo esc_html( $staff->name ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="date_from" value="<?php echo esc_attr( $filter_from ); ?>"
                   placeholder="<?php esc_attr_e( 'From date', 'bookpilot-ai' ); ?>" class="bpai-filter-input">

            <input type="date" name="date_to" value="<?php echo esc_attr( $filter_to ); ?>"
                   placeholder="<?php esc_attr_e( 'To date', 'bookpilot-ai' ); ?>" class="bpai-filter-input">

            <button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'bookpilot-ai' ); ?></button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" class="button">
                <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
            </a>
        </form>
    </div>

    <div class="bpai-card">
        <p class="bpai-total-count">
            <?php
            /* translators: 1: number of bookings on this page, 2: total matching bookings */
            printf( esc_html__( 'Showing %1$d of %2$d bookings', 'bookpilot-ai' ), absint( count( $bookings ) ), absint( $total ) );
            ?>
        </p>

        <?php
        // Build a sort URL helper
        $current_orderby = $args['orderby'];
        $current_order   = $args['order'];
        // Build the sort base from sanitized values only — never pass raw $_GET to add_query_arg.
        $sort_base = array(
            'page'       => 'bpai-bookings',
            'paged'      => 1,
            'status'     => $filter_status,
            'service_id' => $filter_service ?: '',
            'staff_id'   => $filter_staff ?: '',
            'date_from'  => $filter_from,
            'date_to'    => $filter_to,
            's'          => $search,
        );
        $sort_fn = function( $col ) use ( $current_orderby, $current_order, $sort_base ) {
            $next_order = ( $current_orderby === $col && $current_order === 'DESC' ) ? 'ASC' : 'DESC';
            $url = add_query_arg( array_merge( $sort_base, array( 'orderby' => $col, 'order' => $next_order ) ), admin_url( 'admin.php' ) );
            $indicator = '';
            if ( $current_orderby === $col ) {
                $indicator = $current_order === 'DESC' ? ' ▼' : ' ▲';
            }
            return array( 'url' => $url, 'indicator' => $indicator );
        };
        ?>
        <table class="widefat bpai-table" id="bpai-bookings-table">
            <thead>
                <tr>
                    <th class="check-column"><input type="checkbox" id="bpai-select-all"></th>
                    <th>
                        <?php $s = $sort_fn('id'); ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Order #', 'bookpilot-ai' ); echo esc_html( $s['indicator'] ); ?></a>
                    </th>
                    <th>
                        <?php $s = $sort_fn('customer_name'); ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Customer', 'bookpilot-ai' ); echo esc_html( $s['indicator'] ); ?></a>
                    </th>
                    <th><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></th>
                    <th>
                        <?php $s = $sort_fn('booking_date'); ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Date & Time', 'bookpilot-ai' ); echo esc_html( $s['indicator'] ); ?></a>
                    </th>
                    <th>
                        <?php $s = $sort_fn('status'); ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Status', 'bookpilot-ai' ); echo esc_html( $s['indicator'] ); ?></a>
                    </th>
                    <th><?php esc_html_e( 'Payment', 'bookpilot-ai' ); ?></th>
                    <th>
                        <?php $s = $sort_fn('total_price'); ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"><?php esc_html_e( 'Price', 'bookpilot-ai' ); echo esc_html( $s['indicator'] ); ?></a>
                    </th>
                    <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $bookings ) ) : ?>
                    <tr>
                        <td colspan="10" style="text-align:center; padding:30px;">
                            <?php esc_html_e( 'No bookings found.', 'bookpilot-ai' ); ?>
                        </td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $bookings as $booking ) : ?>
                        <tr data-booking-id="<?php echo esc_attr( $booking->id ); ?>">
                            <td class="check-column"><input type="checkbox" class="bpai-booking-cb" value="<?php echo esc_attr( $booking->id ); ?>"></td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings&booking_id=' . absint( $booking->id ) ) ); ?>">
                                    <strong>#<?php echo esc_html( str_pad( $booking->id, 6, '0', STR_PAD_LEFT ) ); ?></strong>
                                </a>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $booking->customer_name ); ?></strong><br>
                                <small><?php echo esc_html( $booking->customer_email ); ?></small><br>
                                <?php if ( $booking->customer_phone ) : ?>
                                    <small><?php echo esc_html( $booking->customer_phone ); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html( $booking->service_name ?? '—' ); ?></td>
                            <td><?php echo esc_html( $booking->staff_name ?? '—' ); ?></td>
                            <td>
                                <?php echo esc_html( gmdate( $date_format, strtotime( $booking->booking_date ) ) ); ?><br>
                                <small>
                                    <?php echo esc_html( gmdate( $time_format, strtotime( $booking->start_time ) ) ); ?>
                                    &ndash;
                                    <?php echo esc_html( gmdate( $time_format, strtotime( $booking->end_time ) ) ); ?>
                                </small>
                            </td>
                            <td>
                                <select class="bpai-status-select" data-booking-id="<?php echo esc_attr( $booking->id ); ?>">
                                    <?php foreach ( array( 'pending', 'confirmed', 'cancelled', 'completed' ) as $s ) : ?>
                                        <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $booking->status, $s ); ?>>
                                            <?php echo esc_html( ucfirst( $s ) ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <span class="bpai-badge bpai-badge-payment-<?php echo esc_attr( $booking->payment_status ); ?>">
                                    <?php echo esc_html( ucfirst( $booking->payment_status ) ); ?>
                                </span><br>
                                <small><?php echo esc_html( $booking->payment_method ); ?></small>
                            </td>
                            <td><?php echo esc_html( $currency_symbol . number_format( $booking->total_price, 2 ) ); ?></td>
                            <td class="bpai-actions">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings&booking_id=' . absint( $booking->id ) ) ); ?>"
                                   class="button button-small" title="<?php esc_attr_e( 'View', 'bookpilot-ai' ); ?>">
                                    <span class="dashicons dashicons-visibility"></span>
                                </a>
                                <button type="button" class="button button-small bpai-delete-booking"
                                        data-booking-id="<?php echo esc_attr( $booking->id ); ?>"
                                        title="<?php esc_attr_e( 'Delete', 'bookpilot-ai' ); ?>">
                                    <span class="dashicons dashicons-trash"></span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ( $total_pages > 1 ) : ?>
            <div class="bpai-pagination">
                <?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
                    <?php
                    // Build pagination URL from sanitized vars only.
                    $page_url = add_query_arg( array_merge( $sort_base, array( 'orderby' => $current_orderby, 'order' => $current_order, 'paged' => $i ) ), admin_url( 'admin.php' ) );
                    ?>
                    <a href="<?php echo esc_url( $page_url ); ?>"
                       class="button <?php echo ( $i === $current_page ) ? 'button-primary' : ''; ?>">
                        <?php echo esc_html( $i ); ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
