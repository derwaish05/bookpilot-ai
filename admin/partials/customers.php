<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db           = new BPAI_Database();
$currency     = get_option( 'bpai_currency_symbol', '$' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list search; no state change.
$search       = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination; no state change.
$current_page = max( 1, absint( $_GET['paged'] ?? 1 ) );
$per_page     = 20;

$customers    = $db->get_customers( array( 'search' => $search, 'per_page' => $per_page, 'page' => $current_page ) );
$total        = $db->count_customers( $search );
$total_pages  = max( 1, (int) ceil( $total / $per_page ) );

$base_url     = admin_url( 'admin.php?page=bpai-customers' );
$wp_users     = get_users( array( 'orderby' => 'display_name', 'order' => 'ASC', 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Customers', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <!-- Import / Export toolbar -->
    <div class="bpai-ie-toolbar" style="display:flex;gap:8px;align-items:center;margin-bottom:16px;flex-wrap:wrap;">
        <button type="button" class="button" id="bpai-export-customers-btn">
            <span class="dashicons dashicons-download" style="margin-top:3px;"></span>
            <?php esc_html_e( 'Export CSV', 'bookpilot-ai' ); ?>
        </button>
        <label class="button" style="cursor:pointer;margin:0;" for="bpai-import-customers-file">
            <span class="dashicons dashicons-upload" style="margin-top:3px;"></span>
            <?php esc_html_e( 'Import CSV', 'bookpilot-ai' ); ?>
        </label>
        <input type="file" id="bpai-import-customers-file" accept=".csv" style="display:none;">
        <a href="<?php echo esc_url( add_query_arg( array( 'bpai_sample' => 'customers', 'nonce' => wp_create_nonce( 'bpai_sample_csv' ) ), admin_url( 'admin-ajax.php' ) ) ); ?>"
           class="button button-link" style="text-decoration:none;">
            <?php esc_html_e( 'Download Sample CSV', 'bookpilot-ai' ); ?>
        </a>
        <span id="bpai-import-customers-status" style="font-size:13px;color:#3c763d;display:none;"></span>
    </div>

    <div class="bpai-two-col">

        <!-- ── Customer List ── -->
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0;"><?php esc_html_e( 'All Customers', 'bookpilot-ai' ); ?></h2>
                    <form method="get" style="margin-left:auto;display:flex;gap:6px;">
                        <input type="hidden" name="page" value="bpai-customers">
                        <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
                               placeholder="<?php esc_attr_e( 'Search name, email, phone…', 'bookpilot-ai' ); ?>"
                               class="widefat" style="width:220px;">
                        <button type="submit" class="button"><?php esc_html_e( 'Search', 'bookpilot-ai' ); ?></button>
                        <?php if ( $search ) : ?>
                            <a href="<?php echo esc_url( $base_url ); ?>" class="button"><?php esc_html_e( 'Clear', 'bookpilot-ai' ); ?></a>
                        <?php endif; ?>
                    </form>
                </div>

                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Total Appointments', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Last Appointment', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Payments', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $customers ) ) : ?>
                            <tr><td colspan="7" style="text-align:center;color:#999;padding:20px;">
                                <?php esc_html_e( 'No customers found.', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $customers as $customer ) :
                                $cdata   = wp_json_encode( array(
                                    'id'               => $customer->id,
                                    'name'             => $customer->name,
                                    'email'            => $customer->email,
                                    'phone'            => $customer->phone,
                                    'date_of_birth'    => $customer->date_of_birth ?? '',
                                    'tags'             => $customer->tags ?? '',
                                    'street_number'    => $customer->street_number ?? '',
                                    'street_address'   => $customer->street_address ?? '',
                                    'street_address_2' => $customer->street_address_2 ?? '',
                                    'city'             => $customer->city ?? '',
                                    'postal_code'      => $customer->postal_code ?? '',
                                    'state'            => $customer->state ?? '',
                                    'country'          => $customer->country ?? '',
                                    'profile_image'    => $customer->profile_image ?? '',
                                    'notes'            => $customer->notes,
                                    'wp_user_id'       => $customer->wp_user_id,
                                ) );
                            ?>
                            <tr id="customer-row-<?php echo esc_attr( $customer->id ); ?>">
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <?php if ( ! empty( $customer->profile_image ) ) : ?>
                                            <img src="<?php echo esc_url( $customer->profile_image ); ?>" alt=""
                                                 style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1px solid #e8ecf0;">
                                        <?php else : ?>
                                            <span style="width:36px;height:36px;border-radius:50%;background:#e8ecf0;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:15px;font-weight:600;color:#999;">
                                                <?php echo esc_html( mb_strtoupper( mb_substr( $customer->name, 0, 1 ) ) ); ?>
                                            </span>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo esc_html( $customer->name ); ?></strong>
                                            <br><small style="color:#999;"><?php echo esc_html( gmdate( 'M j, Y', strtotime( $customer->created_at ) ) ); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><a href="mailto:<?php echo esc_attr( $customer->email ); ?>"><?php echo esc_html( $customer->email ); ?></a></td>
                                <td><?php echo $customer->phone ? esc_html( $customer->phone ) : '<span style="color:#999">—</span>'; ?></td>
                                <!-- Total Appointments -->
                                <td style="text-align:center;">
                                    <?php $count = (int) $customer->booking_count; ?>
                                    <?php if ( $count > 0 ) : ?>
                                        <span class="bpai-badge" style="background:#e3f2fd;color:#1565c0;font-size:13px;padding:3px 10px;">
                                            <?php echo esc_html( $count ); ?>
                                        </span>
                                    <?php else : ?>
                                        <span style="color:#bbb;">0</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Last Appointment -->
                                <td>
                                    <?php if ( $customer->last_booking_date ) :
                                        $last_status = $customer->last_booking_status ?? '';
                                        $status_colors = array(
                                            'confirmed' => '#27ae60',
                                            'pending'   => '#f39c12',
                                            'cancelled' => '#e74c3c',
                                            'completed' => '#2271b1',
                                        );
                                        $sc = $status_colors[ $last_status ] ?? '#999';
                                    ?>
                                        <strong style="display:block;font-size:12px;">
                                            <?php echo esc_html( gmdate( 'M j, Y', strtotime( $customer->last_booking_date ) ) ); ?>
                                            <?php if ( $customer->last_booking_time ) : ?>
                                                <span style="color:#777;"><?php echo esc_html( substr( $customer->last_booking_time, 0, 5 ) ); ?></span>
                                            <?php endif; ?>
                                        </strong>
                                        <?php if ( ! empty( $customer->last_service_name ) ) : ?>
                                            <small style="color:#555;"><?php echo esc_html( $customer->last_service_name ); ?></small>
                                        <?php endif; ?>
                                        <?php if ( $last_status ) : ?>
                                            <span style="display:inline-block;margin-top:2px;padding:1px 7px;border-radius:10px;font-size:10px;background:<?php echo esc_attr( $sc ); ?>20;color:<?php echo esc_attr( $sc ); ?>;border:1px solid <?php echo esc_attr( $sc ); ?>40;">
                                                <?php echo esc_html( ucfirst( $last_status ) ); ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span style="color:#bbb;">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Payments -->
                                <td>
                                    <?php
                                    $paid   = (float) ( $customer->total_paid   ?? 0 );
                                    $unpaid = (float) ( $customer->total_unpaid ?? 0 );
                                    $total  = (float) ( $customer->total_spent  ?? 0 );
                                    ?>
                                    <?php if ( $total > 0 ) : ?>
                                        <strong style="display:block;font-size:13px;color:#27ae60;">
                                            <?php echo esc_html( $currency . number_format( $paid, 2 ) ); ?>
                                            <span style="font-weight:400;color:#999;font-size:11px;"><?php esc_html_e( 'paid', 'bookpilot-ai' ); ?></span>
                                        </strong>
                                        <?php if ( $unpaid > 0 ) : ?>
                                            <small style="color:#e67e22;">
                                                <?php echo esc_html( $currency . number_format( $unpaid, 2 ) ); ?>
                                                <?php esc_html_e( 'pending', 'bookpilot-ai' ); ?>
                                            </small>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span style="color:#bbb;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <button type="button" class="button button-small bpai-view-customer"
                                            data-customer-id="<?php echo esc_attr( $customer->id ); ?>">
                                        <?php esc_html_e( 'View', 'bookpilot-ai' ); ?>
                                    </button>
                                    <button type="button" class="button button-small bpai-edit-customer"
                                            data-customer='<?php echo esc_attr( $cdata ); ?>'>
                                        <?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?>
                                    </button>
                                    <button type="button" class="button button-small bpai-delete-customer"
                                            data-customer-id="<?php echo esc_attr( $customer->id ); ?>">
                                        <?php esc_html_e( 'Delete', 'bookpilot-ai' ); ?>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ( $total_pages > 1 ) : ?>
                <div style="padding:12px 15px;border-top:1px solid #e8ecf0;display:flex;align-items:center;gap:6px;">
                    <?php for ( $p = 1; $p <= $total_pages; $p++ ) :
                        $url = add_query_arg( array( 's' => $search, 'paged' => $p ), $base_url );
                        $active = $p === $current_page;
                    ?>
                    <a href="<?php echo esc_url( $url ); ?>"
                       style="padding:4px 10px;border:1px solid <?php echo $active ? '#2271b1' : '#ddd'; ?>;border-radius:4px;background:<?php echo $active ? '#2271b1' : '#fff'; ?>;color:<?php echo $active ? '#fff' : '#2271b1'; ?>;text-decoration:none;font-size:13px;">
                        <?php echo esc_html( $p ); ?>
                    </a>
                    <?php endfor; ?>
                    <span style="color:#999;font-size:12px;margin-left:6px;">
                        <?php
                        /* translators: 1: number of customers on this page, 2: total number of customers */
                        echo esc_html( sprintf( __( '%1$d of %2$d customers', 'bookpilot-ai' ), (int) $total, (int) $total ) );
                        ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Booking history panel (loaded via AJAX) -->
            <div id="bpai-customer-bookings-panel" style="display:none;" class="bpai-card" style="margin-top:16px;">
                <div class="bpai-card-header" style="display:flex;align-items:center;">
                    <h2 id="bpai-customer-bookings-title" style="margin:0;"></h2>
                    <button type="button" id="bpai-customer-bookings-close" class="button" style="margin-left:auto;">&times; <?php esc_html_e( 'Close', 'bookpilot-ai' ); ?></button>
                </div>
                <div id="bpai-customer-bookings-body" style="padding:15px;"></div>
            </div>
        </div>

        <!-- ── Add / Edit Form ── -->
        <div class="bpai-col-sidebar">
            <div class="bpai-card" id="bpai-customer-form-card">
                <div class="bpai-card-header">
                    <h2 id="bpai-customer-form-title"><?php esc_html_e( 'Add New Customer', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <input type="hidden" id="bpai-customer-id" value="0">

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Profile Image', 'bookpilot-ai' ); ?></label>
                        <div id="bpai-customer-photo-preview-wrap" style="display:none;margin-bottom:8px;">
                            <img id="bpai-customer-photo-preview" src="" alt=""
                                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;display:block;border:2px solid #e8ecf0;">
                        </div>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <button type="button" id="bpai-customer-photo-upload-btn" class="button">
                                <span class="dashicons dashicons-format-image" style="margin-top:3px;"></span>
                                <?php esc_html_e( 'Upload / Select Image', 'bookpilot-ai' ); ?>
                            </button>
                            <button type="button" id="bpai-customer-photo-remove-btn" class="button" style="display:none;color:#b32d2e;">
                                <?php esc_html_e( 'Remove', 'bookpilot-ai' ); ?>
                            </button>
                        </div>
                        <input type="hidden" id="bpai-customer-profile-image" value="">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Full Name *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-name" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Jane Smith', 'bookpilot-ai' ); ?>">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Email *', 'bookpilot-ai' ); ?></label>
                        <input type="email" id="bpai-customer-email" class="widefat">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-phone" class="widefat">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Date of Birth', 'bookpilot-ai' ); ?></label>
                        <input type="date" id="bpai-customer-dob" class="widefat">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Tags', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-tags" class="widefat" placeholder="<?php esc_attr_e( 'e.g. vip, returning, promo', 'bookpilot-ai' ); ?>">
                        <p class="description"><?php esc_html_e( 'Comma-separated tags.', 'bookpilot-ai' ); ?></p>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Street Number', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-street-number" class="widefat">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Street Address', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-street-address" class="widefat">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Additional Address', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-customer-street-address-2" class="widefat">
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'City', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-customer-city" class="widefat">
                        </div>
                        <div>
                            <label><?php esc_html_e( 'Postal Code', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-customer-postal-code" class="widefat">
                        </div>
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'State / Region', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-customer-state" class="widefat">
                        </div>
                        <div>
                            <label><?php esc_html_e( 'Country', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-customer-country" class="widefat">
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'WordPress User', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-customer-wp-user" class="widefat">
                            <option value="0"><?php esc_html_e( '— None —', 'bookpilot-ai' ); ?></option>
                            <?php foreach ( $wp_users as $u ) : ?>
                                <option value="<?php echo esc_attr( $u->ID ); ?>">
                                    <?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Notes', 'bookpilot-ai' ); ?></label>
                        <textarea id="bpai-customer-notes" class="widefat" rows="3" placeholder="<?php esc_attr_e( 'Internal notes…', 'bookpilot-ai' ); ?>"></textarea>
                    </div>

                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-customer-btn" class="button button-primary">
                            <?php esc_html_e( 'Save Customer', 'bookpilot-ai' ); ?>
                        </button>
                        <button type="button" id="bpai-reset-customer-btn" class="button">
                            <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-customer-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>

    </div>
</div>
