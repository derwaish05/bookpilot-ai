<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap bpai-wrap">
    <h1><?php esc_html_e( 'Demo Data', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div style="max-width:700px;">
        <div class="bpai-card">
            <div class="bpai-card-header">
                <h2 style="margin:0;">🏥 <?php esc_html_e( 'Healthcare Demo Data', 'bookpilot-ai' ); ?></h2>
            </div>
            <div style="padding:24px;">
                <p style="font-size:14px;margin-top:0;">
                    <?php esc_html_e( 'This will insert a full set of realistic healthcare demo data into your database, including:', 'bookpilot-ai' ); ?>
                </p>
                <ul style="font-size:13px;line-height:2;margin-left:20px;">
                    <li>🏥 <strong>8 Departments</strong> — Cardiology, Dermatology, Orthopedics, Neurology, General Practice, Pediatrics, Ophthalmology, ENT</li>
                    <li>💊 <strong>19 Medical Services</strong> — Consultations, diagnostics, procedures and more</li>
                    <li>⏱️ <strong>4 Timeslot Templates</strong> — Morning, Afternoon, Full Day, Saturday</li>
                    <li>👨‍⚕️ <strong>9 Doctors</strong> — With specialities, bios, schedules, and assigned services</li>
                    <li>🧑‍🤝‍🧑 <strong>12 Patients</strong> — Full profiles with address, DOB, medical notes, and tags</li>
                    <li>📅 <strong>28 Appointments</strong> — Past, today, upcoming, and cancelled bookings</li>
                </ul>

                <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:6px;padding:14px 16px;margin:16px 0;font-size:13px;">
                    ⚠️ <strong><?php esc_html_e( 'Note:', 'bookpilot-ai' ); ?></strong>
                    <?php esc_html_e( 'This adds data on top of your existing records. Running it multiple times will create duplicate entries. Use only on a fresh or test installation.', 'bookpilot-ai' ); ?>
                </div>

                <button type="button" id="bpai-seed-demo-btn" class="button button-primary" style="font-size:14px;padding:8px 24px;height:auto;">
                    🚀 <?php esc_html_e( 'Insert Healthcare Demo Data', 'bookpilot-ai' ); ?>
                </button>
            </div>
        </div>

        <div id="bpai-seed-results" style="display:none;margin-top:20px;" class="bpai-card">
            <div class="bpai-card-header">
                <h2 id="bpai-seed-results-title" style="margin:0;"></h2>
            </div>
            <div style="padding:16px 20px;">
                <div id="bpai-seed-log" style="font-family:monospace;font-size:12px;line-height:1.8;max-height:420px;overflow-y:auto;background:#f6f7f7;padding:12px;border-radius:4px;border:1px solid #e8ecf0;"></div>
                <div style="margin-top:14px;display:flex;gap:10px;">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-bookings' ) ); ?>" class="button button-primary"><?php esc_html_e( 'View Bookings', 'bookpilot-ai' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-staff' ) ); ?>" class="button"><?php esc_html_e( 'View Doctors', 'bookpilot-ai' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=bpai-customers' ) ); ?>" class="button"><?php esc_html_e( 'View Patients', 'bookpilot-ai' ); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery( function ( $ ) {
    $( '#bpai-seed-demo-btn' ).on( 'click', function () {
        var btn = $( this );
        btn.text( '⏳ Seeding data…' ).prop( 'disabled', true );
        $( '#bpai-seed-results' ).hide();

        $.post( bpaiAdmin.ajaxUrl, {
            action : 'bpai_seed_demo_data',
            nonce  : bpaiAdmin.nonce,
        }, function ( res ) {
            btn.text( '🚀 Insert Healthcare Demo Data' ).prop( 'disabled', false );

            var $results = $( '#bpai-seed-results' ).show();
            var success  = res.success && res.data;

            $( '#bpai-seed-results-title' ).text(
                success ? '✅ ' + res.data.message : '❌ Seeder error'
            );

            var logHtml = '';
            if ( success && res.data.log ) {
                $.each( res.data.log, function ( i, line ) {
                    logHtml += '<div>' + $( '<span>' ).text( line ).html() + '</div>';
                } );
            } else if ( res.data && res.data.message ) {
                logHtml = '<div style="color:#c00;">' + $( '<span>' ).text( res.data.message ).html() + '</div>';
            }
            $( '#bpai-seed-log' ).html( logHtml );

            $( 'html, body' ).animate( { scrollTop: $results.offset().top - 40 }, 300 );
        } ).fail( function () {
            btn.text( '🚀 Insert Healthcare Demo Data' ).prop( 'disabled', false );
            alert( 'Request failed. Please try again.' );
        } );
    } );
} );
</script>
