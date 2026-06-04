<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db         = new BPAI_Database();
$services   = $db->get_services( 'active' );
$categories = $db->get_categories( 'service' );
$customers  = $db->get_customers( array( 'per_page' => 9999 ) );
$currency   = get_option( 'bpai_currency_symbol', '$' );
?>
<div class="wrap bpai-wrap">

    <!-- Page header -->
    <h1 class="wp-heading-inline">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>"
           style="font-size:14px;font-weight:400;color:#50575e;text-decoration:none;margin-right:6px;">
            &#8592; <?php esc_html_e( 'Bookings', 'bookpilot-ai' ); ?>
        </a>
        <?php esc_html_e( 'Create Booking', 'bookpilot-ai' ); ?>
    </h1>
    <hr class="wp-header-end">

    <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;margin-top:20px;align-items:start;">

        <!-- ── Main form ─────────────────────────────────────────────────── -->
        <div class="bpai-card">
            <div class="bpai-card-header">
                <h2 style="margin:0;"><?php esc_html_e( 'Appointment Details', 'bookpilot-ai' ); ?></h2>
            </div>
            <div style="padding:24px;display:flex;flex-direction:column;gap:20px;">

                <!-- Customers -->
                <div>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                        <label style="font-weight:600;font-size:13px;">
                            <?php esc_html_e( 'Patients / Customers', 'bookpilot-ai' ); ?>
                            <span style="color:#e74c3c;">*</span>
                        </label>
                        <button type="button" id="bpai-nb-add-customer"
                                style="margin-left:auto;background:#2271b1;color:#fff;border:none;border-radius:6px;padding:6px 14px;cursor:pointer;font-size:12px;font-weight:600;display:flex;align-items:center;gap:5px;">
                            <span style="font-size:16px;line-height:1;">+</span>
                            <?php esc_html_e( 'Customer', 'bookpilot-ai' ); ?>
                        </button>
                    </div>

                    <div id="bpai-nb-customer-select" style="position:relative;">
                        <div id="bpai-nb-customer-box"
                             style="border:1px solid #c3c4c7;border-radius:6px;padding:10px 38px 10px 14px;cursor:text;background:#fff;position:relative;min-height:42px;">
                            <input type="text" id="bpai-nb-customer-search"
                                   placeholder="<?php esc_attr_e( 'Search by name or email…', 'bookpilot-ai' ); ?>"
                                   style="border:none;outline:none;width:100%;font-size:13px;background:transparent;">
                            <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#888;pointer-events:none;font-size:11px;">&#9660;</span>
                        </div>

                        <div id="bpai-nb-customer-tags" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>

                        <div id="bpai-nb-customer-dropdown"
                             style="display:none;position:absolute;top:calc(100% + 2px);left:0;right:0;background:#fff;border:1px solid #c3c4c7;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,.12);max-height:260px;overflow-y:auto;z-index:9999;">
                            <?php foreach ( $customers as $cust ) :
                                $avatar = ! empty( $cust->profile_image )
                                    ? '<img src="' . esc_url( $cust->profile_image ) . '" style="width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0;">'
                                    : '<span style="width:32px;height:32px;border-radius:50%;background:#e3f2fd;color:#1565c0;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;">' . esc_html( mb_strtoupper( mb_substr( $cust->name, 0, 1 ) ) ) . '</span>';
                            ?>
                            <label class="bpai-nb-cust-option"
                                   data-name="<?php echo esc_attr( strtolower( $cust->name . ' ' . $cust->email ) ); ?>"
                                   style="display:flex;align-items:center;padding:10px 14px;cursor:pointer;gap:12px;border-bottom:1px solid #f4f4f4;">
                                <input type="checkbox" class="bpai-nb-cust-cb" value="<?php echo esc_attr( $cust->id ); ?>"
                                       data-name="<?php echo esc_attr( $cust->name ); ?>"
                                       data-email="<?php echo esc_attr( $cust->email ); ?>"
                                       style="width:16px;height:16px;flex-shrink:0;">
                                <?php echo $avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span>
                                    <strong style="display:block;font-size:13px;"><?php echo esc_html( $cust->name ); ?></strong>
                                    <small style="color:#888;"><?php echo esc_html( $cust->email ); ?></small>
                                </span>
                            </label>
                            <?php endforeach; ?>
                            <?php if ( empty( $customers ) ) : ?>
                            <div style="padding:14px;color:#999;font-size:13px;text-align:center;">
                                <?php esc_html_e( 'No customers yet. Click "+ Customer" to add one.', 'bookpilot-ai' ); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Category -->
                <div>
                    <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                        <?php esc_html_e( 'Category', 'bookpilot-ai' ); ?>
                    </label>
                    <select id="bpai-nb-category" class="widefat">
                        <option value=""><?php esc_html_e( '— All categories —', 'bookpilot-ai' ); ?></option>
                        <?php foreach ( $categories as $cat ) : ?>
                            <option value="<?php echo esc_attr( $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Service -->
                <div>
                    <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                        <?php esc_html_e( 'Service', 'bookpilot-ai' ); ?> <span style="color:#e74c3c;">*</span>
                    </label>
                    <select id="bpai-nb-service" class="widefat">
                        <option value=""><?php esc_html_e( '— Select a service —', 'bookpilot-ai' ); ?></option>
                        <?php foreach ( $services as $svc ) : ?>
                            <option value="<?php echo esc_attr( $svc->id ); ?>"
                                    data-category="<?php echo esc_attr( $svc->category_id ?? '' ); ?>"
                                    data-price="<?php echo esc_attr( $svc->price ); ?>"
                                    data-duration="<?php echo esc_attr( $svc->duration ); ?>">
                                <?php echo esc_html( $svc->name ); ?>
                                (<?php echo esc_html( $currency . number_format( $svc->price, 2 ) ); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Employee -->
                <div>
                    <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                        <?php esc_html_e( 'Employee', 'bookpilot-ai' ); ?> <span style="color:#e74c3c;">*</span>
                    </label>
                    <select id="bpai-nb-staff" class="widefat" disabled>
                        <option value=""><?php esc_html_e( '— Select a service first —', 'bookpilot-ai' ); ?></option>
                    </select>
                </div>

                <!-- Date & Time -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div>
                        <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                            <?php esc_html_e( 'Date', 'bookpilot-ai' ); ?> <span style="color:#e74c3c;">*</span>
                        </label>
                        <input type="date" id="bpai-nb-date" class="widefat" disabled
                               min="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
                    </div>
                    <div>
                        <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                            <?php esc_html_e( 'Time', 'bookpilot-ai' ); ?> <span style="color:#e74c3c;">*</span>
                        </label>
                        <select id="bpai-nb-time" class="widefat" disabled>
                            <option value=""><?php esc_html_e( '— Pick a date first —', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>
                </div>

                <!-- Notify + Notes -->
                <div>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;font-weight:600;margin-bottom:14px;">
                        <input type="checkbox" id="bpai-nb-notify" checked style="width:16px;height:16px;">
                        <?php esc_html_e( 'Notify the customer(s)', 'bookpilot-ai' ); ?>
                    </label>
                    <label style="display:block;font-weight:600;font-size:13px;margin-bottom:6px;">
                        <?php esc_html_e( 'Note (internal)', 'bookpilot-ai' ); ?>
                    </label>
                    <textarea id="bpai-nb-notes" class="widefat" rows="3"
                              placeholder="<?php esc_attr_e( 'Optional internal note…', 'bookpilot-ai' ); ?>"></textarea>
                </div>

                <div id="bpai-nb-feedback" style="display:none;padding:12px 16px;border-radius:6px;font-size:13px;"></div>

                <!-- Actions -->
                <div style="display:flex;gap:10px;padding-top:4px;">
                    <button type="button" id="bpai-nb-submit" class="button button-primary" style="padding:8px 28px;font-size:14px;height:auto;">
                        <?php esc_html_e( 'Book Appointment', 'bookpilot-ai' ); ?>
                    </button>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" class="button" style="padding:8px 20px;font-size:14px;height:auto;">
                        <?php esc_html_e( 'Cancel', 'bookpilot-ai' ); ?>
                    </a>
                </div>

            </div>
        </div><!-- /.bpai-card main -->

        <!-- ── Summary sidebar ───────────────────────────────────────────── -->
        <div>
            <div class="bpai-card" id="bpai-nb-summary-card" style="display:none;">
                <div class="bpai-card-header"><h2 style="margin:0;font-size:15px;"><?php esc_html_e( 'Summary', 'bookpilot-ai' ); ?></h2></div>
                <div style="padding:16px 20px;font-size:13px;line-height:2;">
                    <div id="bpai-nb-sum-service"  style="display:none;"><strong><?php esc_html_e( 'Service:', 'bookpilot-ai' ); ?></strong> <span></span></div>
                    <div id="bpai-nb-sum-staff"    style="display:none;"><strong><?php esc_html_e( 'Doctor:', 'bookpilot-ai' ); ?></strong> <span></span></div>
                    <div id="bpai-nb-sum-datetime" style="display:none;"><strong><?php esc_html_e( 'Date & Time:', 'bookpilot-ai' ); ?></strong> <span></span></div>
                    <div id="bpai-nb-sum-patients" style="display:none;"><strong><?php esc_html_e( 'Patients:', 'bookpilot-ai' ); ?></strong> <span></span></div>
                    <div id="bpai-nb-sum-price"    style="display:none;"><strong><?php esc_html_e( 'Price:', 'bookpilot-ai' ); ?></strong> <span></span></div>
                </div>
            </div>
        </div>

    </div><!-- /grid -->

</div><!-- /.wrap -->

<!-- ══════════════ ADD CUSTOMER POPUP ══════════════ -->
<div id="bpai-add-cust-modal" style="display:none;position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.55);overflow-y:auto;">
    <div style="background:#fff;border-radius:10px;width:100%;max-width:480px;margin:60px auto;box-shadow:0 8px 40px rgba(0,0,0,.2);">

        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 22px;border-bottom:1px solid #e8ecf0;">
            <h3 style="margin:0;font-size:16px;"><?php esc_html_e( 'Add New Customer', 'bookpilot-ai' ); ?></h3>
            <button type="button" id="bpai-add-cust-close" style="background:none;border:none;font-size:22px;cursor:pointer;color:#666;line-height:1;">&times;</button>
        </div>

        <div style="padding:20px 22px;display:flex;flex-direction:column;gap:14px;">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Full Name *', 'bookpilot-ai' ); ?></label>
                    <input type="text" id="bpai-ac-name" class="widefat" placeholder="<?php esc_attr_e( 'Jane Smith', 'bookpilot-ai' ); ?>">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></label>
                    <input type="text" id="bpai-ac-phone" class="widefat" placeholder="+1 555 0100">
                </div>
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Email *', 'bookpilot-ai' ); ?></label>
                <input type="email" id="bpai-ac-email" class="widefat">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Date of Birth', 'bookpilot-ai' ); ?></label>
                    <input type="date" id="bpai-ac-dob" class="widefat">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'City', 'bookpilot-ai' ); ?></label>
                    <input type="text" id="bpai-ac-city" class="widefat">
                </div>
            </div>

            <div>
                <label style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Notes', 'bookpilot-ai' ); ?></label>
                <textarea id="bpai-ac-notes" class="widefat" rows="2" placeholder="<?php esc_attr_e( 'Allergies, preferences…', 'bookpilot-ai' ); ?>"></textarea>
            </div>

            <div id="bpai-ac-feedback" style="display:none;padding:10px 12px;border-radius:6px;font-size:12px;"></div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;padding:14px 22px;border-top:1px solid #e8ecf0;">
            <button type="button" id="bpai-add-cust-cancel" class="button"><?php esc_html_e( 'Cancel', 'bookpilot-ai' ); ?></button>
            <button type="button" id="bpai-add-cust-save" class="button button-primary"><?php esc_html_e( 'Save & Select', 'bookpilot-ai' ); ?></button>
        </div>
    </div>
</div>

<script>
jQuery( function ( $ ) {

    var selectedCustomers = {};
    var currency = '<?php echo esc_js( $currency ); ?>';

    /* ── helpers ─────────────────────────────────────────────────────────── */
    function renderTags() {
        var $tags = $( '#bpai-nb-customer-tags' ).empty();
        $.each( selectedCustomers, function ( id, c ) {
            var tag = $( '<span>' ).css( {
                display: 'inline-flex', alignItems: 'center', gap: '4px',
                background: '#e3f2fd', color: '#1565c0', borderRadius: '20px',
                padding: '3px 12px', fontSize: '12px', fontWeight: '600',
            } ).text( c.name );
            $( '<button>' ).css( {
                background: 'none', border: 'none', cursor: 'pointer',
                color: '#1565c0', fontWeight: 'bold', padding: '0 0 0 4px', fontSize: '15px',
            } ).html( '&times;' ).on( 'click', function ( e ) {
                e.stopPropagation();
                delete selectedCustomers[ id ];
                $( '.bpai-nb-cust-cb[value="' + id + '"]' ).prop( 'checked', false );
                renderTags();
                updateSummary();
            } ).appendTo( tag );
            $tags.append( tag );
        } );
    }

    function updateSummary() {
        var svcText  = $( '#bpai-nb-service option:selected' ).text().trim();
        var staffText = $( '#bpai-nb-staff option:selected' ).text().trim();
        var date     = $( '#bpai-nb-date' ).val();
        var timeText = $( '#bpai-nb-time option:selected' ).text().trim();
        var price    = $( '#bpai-nb-service option:selected' ).data( 'price' );
        var patients = $.map( selectedCustomers, function ( c ) { return c.name; } ).join( ', ' );
        var count    = Object.keys( selectedCustomers ).length;

        var hasAny = svcText || staffText || date || patients;
        $( '#bpai-nb-summary-card' ).toggle( !! hasAny );

        toggleSum( '#bpai-nb-sum-service',  svcText   && svcText  !== '— Select a service first —' ? svcText  : '' );
        toggleSum( '#bpai-nb-sum-staff',    staffText && staffText !== '— Select service first —'  ? staffText : '' );
        toggleSum( '#bpai-nb-sum-datetime', date ? date + ( timeText ? '  ' + timeText : '' ) : '' );
        toggleSum( '#bpai-nb-sum-patients', patients );
        if ( price && count ) {
            toggleSum( '#bpai-nb-sum-price', currency + parseFloat( price ).toFixed( 2 ) + ( count > 1 ? ' × ' + count : '' ) );
        } else {
            $( '#bpai-nb-sum-price' ).hide();
        }
    }

    function toggleSum( sel, val ) {
        $( sel ).toggle( !! val ).find( 'span' ).text( val );
    }

    function showFeedback( msg, type ) {
        $( '#bpai-nb-feedback' ).text( msg ).css( {
            background : type === 'success' ? '#d4edda' : '#f8d7da',
            color      : type === 'success' ? '#155724' : '#721c24',
            border     : '1px solid ' + ( type === 'success' ? '#c3e6cb' : '#f5c6cb' ),
        } ).show();
    }

    /* ── Customer dropdown ────────────────────────────────────────────────── */
    $( '#bpai-nb-customer-box' ).on( 'click', function () {
        $( '#bpai-nb-customer-dropdown' ).toggle();
        $( '#bpai-nb-customer-search' ).focus();
    } );

    $( document ).on( 'click', function ( e ) {
        if ( ! $( e.target ).closest( '#bpai-nb-customer-select' ).length ) {
            $( '#bpai-nb-customer-dropdown' ).hide();
        }
    } );

    $( '#bpai-nb-customer-search' ).on( 'input', function () {
        var q = $( this ).val().toLowerCase();
        $( '.bpai-nb-cust-option' ).each( function () {
            $( this ).toggle( ! q || $( this ).data( 'name' ).indexOf( q ) !== -1 );
        } );
        $( '#bpai-nb-customer-dropdown' ).show();
    } );

    $( document ).on( 'change', '.bpai-nb-cust-cb', function () {
        var id    = $( this ).val();
        var cname = $( this ).data( 'name' );
        var email = $( this ).data( 'email' );
        if ( $( this ).is( ':checked' ) ) {
            selectedCustomers[ id ] = { id: id, name: cname, email: email };
        } else {
            delete selectedCustomers[ id ];
        }
        renderTags();
        updateSummary();
    } );

    /* ── Cascading dropdowns ──────────────────────────────────────────────── */
    $( '#bpai-nb-category' ).on( 'change', function () {
        var catId = $( this ).val();
        $( '#bpai-nb-service option' ).each( function () {
            $( this ).toggle( ! catId || String( $( this ).data( 'category' ) || '' ) === catId || $( this ).val() === '' );
        } );
        $( '#bpai-nb-service' ).val( '' ).trigger( 'change' );
    } );

    $( '#bpai-nb-service' ).on( 'change', function () {
        var sid    = $( this ).val();
        var $staff = $( '#bpai-nb-staff' );
        $staff.html( '<option value="">Loading…</option>' ).prop( 'disabled', true );
        $( '#bpai-nb-date' ).val( '' ).prop( 'disabled', true );
        $( '#bpai-nb-time' ).html( '<option value="">— Pick a date first —</option>' ).prop( 'disabled', true );

        if ( ! sid ) {
            $staff.html( '<option value="">— Select a service first —</option>' );
            updateSummary();
            return;
        }

        $.post( bpaiAdmin.ajaxUrl, {
            action: 'bpai_admin_get_staff_by_service', nonce: bpaiAdmin.nonce, service_id: sid,
        }, function ( res ) {
            if ( res.success && res.data.staff.length ) {
                var opts = '<option value="">— Select employee —</option>';
                $.each( res.data.staff, function ( i, s ) {
                    opts += '<option value="' + s.id + '">' + s.name + '</option>';
                } );
                $staff.html( opts ).prop( 'disabled', false );
            } else {
                $staff.html( '<option value="">No staff for this service</option>' );
            }
            updateSummary();
        } );
    } );

    $( '#bpai-nb-staff' ).on( 'change', function () {
        $( '#bpai-nb-date' ).prop( 'disabled', ! $( this ).val() ).val( '' );
        $( '#bpai-nb-time' ).html( '<option value="">— Pick a date first —</option>' ).prop( 'disabled', true );
        updateSummary();
    } );

    $( '#bpai-nb-date' ).on( 'change', function () {
        var date = $( this ).val();
        var sid  = $( '#bpai-nb-service' ).val();
        var stid = $( '#bpai-nb-staff' ).val();
        var $t   = $( '#bpai-nb-time' );
        $t.html( '<option value="">Loading…</option>' ).prop( 'disabled', true );

        if ( ! date || ! sid || ! stid ) return;

        $.post( bpaiAdmin.ajaxUrl, {
            action: 'bpai_admin_get_slots', nonce: bpaiAdmin.nonce,
            service_id: sid, staff_id: stid, date: date,
        }, function ( res ) {
            if ( res.success && res.data.slots.length ) {
                var opts = '<option value="">— Select time —</option>';
                $.each( res.data.slots, function ( i, s ) {
                    opts += '<option value="' + s.start + '">' + s.start.substr(0,5) + ' – ' + s.end.substr(0,5) + '</option>';
                } );
                $t.html( opts ).prop( 'disabled', false );
            } else {
                $t.html( '<option value="">No slots available</option>' );
            }
            updateSummary();
        } );
    } );

    $( '#bpai-nb-time' ).on( 'change', updateSummary );

    /* ── Submit ───────────────────────────────────────────────────────────── */
    $( '#bpai-nb-submit' ).on( 'click', function () {
        var btn = $( this );
        $( '#bpai-nb-feedback' ).hide();

        var custIds = Object.keys( selectedCustomers );
        if ( ! custIds.length ) { showFeedback( 'Please select at least one customer.', 'error' ); return; }
        if ( ! $( '#bpai-nb-service' ).val() ) { showFeedback( 'Please select a service.', 'error' ); return; }
        if ( ! $( '#bpai-nb-staff' ).val() )   { showFeedback( 'Please select an employee.', 'error' ); return; }
        if ( ! $( '#bpai-nb-date' ).val() )     { showFeedback( 'Please select a date.', 'error' ); return; }
        if ( ! $( '#bpai-nb-time' ).val() )     { showFeedback( 'Please select a time.', 'error' ); return; }

        btn.text( 'Booking…' ).prop( 'disabled', true );

        $.post( bpaiAdmin.ajaxUrl, {
            action          : 'bpai_admin_create_booking',
            nonce           : bpaiAdmin.nonce,
            customer_ids    : custIds,
            service_id      : $( '#bpai-nb-service' ).val(),
            staff_id        : $( '#bpai-nb-staff' ).val(),
            booking_date    : $( '#bpai-nb-date' ).val(),
            start_time      : $( '#bpai-nb-time' ).val(),
            notes           : $( '#bpai-nb-notes' ).val(),
            notify_customer : $( '#bpai-nb-notify' ).is( ':checked' ) ? '1' : '',
            payment_method  : 'cash',
        }, function ( res ) {
            if ( res.success ) {
                showFeedback( res.data.message + ' Redirecting…', 'success' );
                setTimeout( function () {
                    window.location.href = bpaiAdmin.ajaxUrl.replace( 'admin-ajax.php', 'admin.php?page=bpai-bookings' );
                }, 1400 );
            } else {
                showFeedback( res.data.message, 'error' );
                btn.text( 'Book Appointment' ).prop( 'disabled', false );
            }
        } ).fail( function () {
            showFeedback( 'Request failed. Please try again.', 'error' );
            btn.text( 'Book Appointment' ).prop( 'disabled', false );
        } );
    } );

    /* ── Add Customer popup ───────────────────────────────────────────────── */
    function openAddCustomerModal() {
        $( '#bpai-ac-name, #bpai-ac-phone, #bpai-ac-email, #bpai-ac-city, #bpai-ac-notes, #bpai-ac-dob' ).val( '' );
        $( '#bpai-ac-feedback' ).hide();
        $( '#bpai-add-cust-save' ).text( 'Save & Select' ).prop( 'disabled', false );
        $( '#bpai-add-cust-modal' ).fadeIn( 150 );
        $( '#bpai-ac-name' ).focus();
    }

    function closeAddCustomerModal() {
        $( '#bpai-add-cust-modal' ).fadeOut( 150 );
    }

    $( '#bpai-nb-add-customer' ).on( 'click', openAddCustomerModal );
    $( '#bpai-add-cust-close, #bpai-add-cust-cancel' ).on( 'click', closeAddCustomerModal );
    $( '#bpai-add-cust-modal' ).on( 'click', function ( e ) {
        if ( $( e.target ).is( '#bpai-add-cust-modal' ) ) closeAddCustomerModal();
    } );

    $( '#bpai-add-cust-save' ).on( 'click', function () {
        var btn   = $( this );
        var $fb   = $( '#bpai-ac-feedback' );
        var name  = $( '#bpai-ac-name' ).val().trim();
        var email = $( '#bpai-ac-email' ).val().trim();

        if ( ! name )  { $fb.text( 'Name is required.' ).css( { background: '#f8d7da', color: '#721c24', border: '1px solid #f5c6cb' } ).show(); return; }
        if ( ! email ) { $fb.text( 'Email is required.' ).css( { background: '#f8d7da', color: '#721c24', border: '1px solid #f5c6cb' } ).show(); return; }

        btn.text( 'Saving…' ).prop( 'disabled', true );

        $.post( bpaiAdmin.ajaxUrl, {
            action        : 'bpai_save_customer',
            nonce         : bpaiAdmin.nonce,
            customer_id   : 0,
            name          : name,
            email         : email,
            phone         : $( '#bpai-ac-phone' ).val(),
            date_of_birth : $( '#bpai-ac-dob' ).val(),
            city          : $( '#bpai-ac-city' ).val(),
            notes         : $( '#bpai-ac-notes' ).val(),
        }, function ( res ) {
            if ( res.success ) {
                var newId = res.data.customer_id;

                // Inject new option into dropdown
                var avatar = '<span style="width:32px;height:32px;border-radius:50%;background:#e3f2fd;color:#1565c0;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;flex-shrink:0;">' + name.charAt(0).toUpperCase() + '</span>';
                var $opt = $( '<label>' ).addClass( 'bpai-nb-cust-option' )
                    .attr( 'data-name', ( name + ' ' + email ).toLowerCase() )
                    .css( { display: 'flex', alignItems: 'center', padding: '10px 14px', cursor: 'pointer', gap: '12px', borderBottom: '1px solid #f4f4f4' } )
                    .html(
                        '<input type="checkbox" class="bpai-nb-cust-cb" value="' + newId + '" data-name="' + $( '<span>' ).text( name ).html() + '" data-email="' + $( '<span>' ).text( email ).html() + '" style="width:16px;height:16px;flex-shrink:0;" checked>' +
                        avatar +
                        '<span><strong style="display:block;font-size:13px;">' + $( '<span>' ).text( name ).html() + '</strong><small style="color:#888;">' + $( '<span>' ).text( email ).html() + '</small></span>'
                    );
                $( '#bpai-nb-customer-dropdown' ).prepend( $opt );

                // Auto-select the new customer
                selectedCustomers[ newId ] = { id: newId, name: name, email: email };
                renderTags();
                updateSummary();

                closeAddCustomerModal();
            } else {
                $fb.text( res.data.message ).css( { background: '#f8d7da', color: '#721c24', border: '1px solid #f5c6cb' } ).show();
                btn.text( 'Save & Select' ).prop( 'disabled', false );
            }
        } ).fail( function () {
            $fb.text( 'Request failed.' ).css( { background: '#f8d7da', color: '#721c24', border: '1px solid #f5c6cb' } ).show();
            btn.text( 'Save & Select' ).prop( 'disabled', false );
        } );
    } );

} );
</script>
