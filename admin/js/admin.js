/* =============================================================================
   WP Booking Pro — Admin JavaScript
   ============================================================================= */
/* global jQuery, bpaiAdmin, bpaiCalendarEvents, bpaiServiceChartData, FullCalendar, Chart */

(function ( $ ) {
    'use strict';

    var bpai = {

        // ----------------------------------------------------------------
        // Init
        // ----------------------------------------------------------------
        init: function () {
            bpai.bindBookingActions();
            bpai.bindServiceActions();
            bpai.bindStaffActions();
            bpai.bindTimeslotActions();
            bpai.bindSettingsActions();
            bpai.bindCouponActions();
            bpai.bindCalendar();
            bpai.bindReports();
            bpai.bindScheduleToggles();
            bpai.initColorPicker();
            bpai.bindSelectAll();
        },

        // ----------------------------------------------------------------
        // Utility: AJAX helper
        // ----------------------------------------------------------------
        ajax: function ( action, data, successCb, errorCb ) {
            var payload = $.extend( { action: action, nonce: bpaiAdmin.nonce }, data );
            $.post( bpaiAdmin.ajaxUrl, payload )
                .done( function ( res ) {
                    if ( res.success ) {
                        if ( typeof successCb === 'function' ) successCb( res.data );
                    } else {
                        var msg = ( res.data && res.data.message ) ? res.data.message : bpaiAdmin.i18n.error;
                        if ( typeof errorCb === 'function' ) errorCb( msg );
                        else bpai.toast( msg, 'error' );
                    }
                } )
                .fail( function () {
                    var msg = bpaiAdmin.i18n.error;
                    if ( typeof errorCb === 'function' ) errorCb( msg );
                    else bpai.toast( msg, 'error' );
                } );
        },

        // ----------------------------------------------------------------
        // Toast notification
        // ----------------------------------------------------------------
        toast: function ( msg, type ) {
            var $notice = $( '<div class="notice notice-' + ( type === 'error' ? 'error' : 'success' ) + ' is-dismissible bpai-toast"><p>' + msg + '</p></div>' );
            $( '.bpai-wrap > .wp-header-end' ).after( $notice );
            setTimeout( function () { $notice.fadeOut( 400, function () { $notice.remove(); } ); }, 4000 );
        },

        // ----------------------------------------------------------------
        // Feedback inside a form
        // ----------------------------------------------------------------
        showFeedback: function ( $el, msg, type ) {
            $el.removeClass( 'success error' ).addClass( type ).html( msg ).show();
        },

        // ----------------------------------------------------------------
        // BOOKINGS
        // ----------------------------------------------------------------
        bindBookingActions: function () {
            // Inline status change in list
            $( document ).on( 'change', '.bpai-status-select', function () {
                var $select     = $( this );
                var booking_id  = $select.data( 'booking-id' );
                var new_status  = $select.val();

                bpai.ajax( 'bpai_update_booking_status', { booking_id: booking_id, status: new_status }, function ( data ) {
                    bpai.toast( data.message, 'success' );
                } );
            } );

            // Update status from detail page
            $( document ).on( 'click', '.bpai-update-status-btn', function () {
                var booking_id = $( this ).data( 'booking-id' );
                var new_status = $( '#bpai-update-status' ).val();

                bpai.ajax( 'bpai_update_booking_status', { booking_id: booking_id, status: new_status }, function ( data ) {
                    bpai.toast( data.message, 'success' );
                    location.reload();
                } );
            } );

            // Update payment status from detail page
            $( document ).on( 'click', '.bpai-update-payment-status-btn', function () {
                var booking_id     = $( this ).data( 'booking-id' );
                var payment_status = $( '#bpai-update-payment-status' ).val();

                bpai.ajax( 'bpai_update_payment_status', { booking_id: booking_id, payment_status: payment_status }, function ( data ) {
                    bpai.toast( data.message, 'success' );
                    location.reload();
                } );
            } );

            // Delete booking
            $( document ).on( 'click', '.bpai-delete-booking', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var booking_id  = $( this ).data( 'booking-id' );
                var redirect    = $( this ).data( 'redirect' ) || '';

                bpai.ajax( 'bpai_delete_booking', { booking_id: booking_id }, function ( data ) {
                    bpai.toast( data.message, 'success' );
                    if ( redirect ) {
                        setTimeout( function () { window.location = redirect; }, 1000 );
                    } else {
                        $( '#\\3' + booking_id + ' ' + '[data-booking-id="' + booking_id + '"]' ).closest( 'tr' ).fadeOut( 300, function () { $( this ).remove(); } );
                    }
                } );
            } );
        },

        // ----------------------------------------------------------------
        // SERVICES
        // ----------------------------------------------------------------
        bindServiceActions: function () {
            if ( ! $( '#bpai-save-service-btn' ).length ) return;

            // Save
            $( '#bpai-save-service-btn' ).on( 'click', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var data = {
                    service_id    : $( '#bpai-service-id' ).val(),
                    name          : $( '#bpai-service-name' ).val(),
                    description   : $( '#bpai-service-description' ).val(),
                    price         : $( '#bpai-service-price' ).val(),
                    capacity      : $( '#bpai-service-capacity' ).val(),
                    color         : $( '#bpai-service-color' ).val(),
                    feature_image : $( '#bpai-service-feature-image' ).val(),
                    status        : $( '#bpai-service-status' ).val(),
                };

                bpai.ajax( 'bpai_save_service', data, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-service-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Save Service' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-service-feedback' ), msg, 'error' );
                } );
            } );

            // Reset
            $( '#bpai-reset-service-btn' ).on( 'click', function () {
                $( '#bpai-service-id' ).val( '0' );
                $( '#bpai-service-name, #bpai-service-description' ).val( '' );
                $( '#bpai-service-duration' ).val( '60' );
                $( '#bpai-service-price' ).val( '0' );
                $( '#bpai-service-capacity' ).val( '1' );
                $( '#bpai-service-color' ).val( '#3498db' ).trigger( 'change' );
                $( '#bpai-service-status' ).val( 'active' );
                $( '#bpai-service-feature-image' ).val( '' );
                $( '#bpai-service-image-preview' ).attr( 'src', '' );
                $( '#bpai-service-image-wrap' ).hide();
                $( '#bpai-service-image-remove' ).hide();
                $( '#bpai-service-form-title' ).text( 'Add New Service' );
                $( '#bpai-service-feedback' ).hide();
            } );

            // Edit
            $( document ).on( 'click', '.bpai-edit-service', function () {
                var svc = $( this ).data( 'service' );
                $( '#bpai-service-id' ).val( svc.id );
                $( '#bpai-service-name' ).val( svc.name );
                $( '#bpai-service-description' ).val( svc.description );
                $( '#bpai-service-duration' ).val( svc.duration );
                $( '#bpai-service-price' ).val( svc.price );
                $( '#bpai-service-capacity' ).val( svc.capacity );
                $( '#bpai-service-color' ).val( svc.color ).trigger( 'change' );
                $( '#bpai-service-status' ).val( svc.status );

                // Feature image
                var img = svc.feature_image || '';
                $( '#bpai-service-feature-image' ).val( img );
                if ( img ) {
                    $( '#bpai-service-image-preview' ).attr( 'src', img );
                    $( '#bpai-service-image-wrap' ).show();
                    $( '#bpai-service-image-remove' ).show();
                } else {
                    $( '#bpai-service-image-preview' ).attr( 'src', '' );
                    $( '#bpai-service-image-wrap' ).hide();
                    $( '#bpai-service-image-remove' ).hide();
                }

                $( '#bpai-service-form-title' ).text( 'Edit Service: ' + svc.name );
                $( 'html, body' ).animate( { scrollTop: $( '#bpai-service-form-card' ).offset().top - 40 }, 300 );
            } );

            // Media uploader — Select Image
            $( document ).on( 'click', '#bpai-service-image-btn', function ( e ) {
                e.preventDefault();

                if ( typeof wp === 'undefined' || ! wp.media ) return;

                var frame = wp.media( {
                    title    : 'Select Feature Image',
                    button   : { text: 'Use this image' },
                    multiple : false,
                    library  : { type: 'image' },
                } );

                frame.on( 'select', function () {
                    var attachment = frame.state().get( 'selection' ).first().toJSON();
                    var url = attachment.sizes && attachment.sizes.medium
                        ? attachment.sizes.medium.url
                        : attachment.url;

                    $( '#bpai-service-feature-image' ).val( attachment.url );
                    $( '#bpai-service-image-preview' ).attr( 'src', url );
                    $( '#bpai-service-image-wrap' ).show();
                    $( '#bpai-service-image-remove' ).show();
                } );

                frame.open();
            } );

            // Remove image
            $( document ).on( 'click', '#bpai-service-image-remove', function () {
                $( '#bpai-service-feature-image' ).val( '' );
                $( '#bpai-service-image-preview' ).attr( 'src', '' );
                $( '#bpai-service-image-wrap' ).hide();
                $( this ).hide();
            } );

            // Delete
            $( document ).on( 'click', '.bpai-delete-service', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var service_id = $( this ).data( 'service-id' );
                bpai.ajax( 'bpai_delete_service', { service_id: service_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#service-row-' + service_id ).fadeOut( 300, function () { $( this ).remove(); } );
                } );
            } );
        },

        // ----------------------------------------------------------------
        // STAFF
        // ----------------------------------------------------------------
        bindStaffActions: function () {
            if ( ! $( '#bpai-save-staff-btn' ).length ) return;

            // Save
            $( '#bpai-save-staff-btn' ).on( 'click', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var services = [];
                $( '.bpai-staff-service:checked' ).each( function () {
                    services.push( $( this ).val() );
                } );

                var data = {
                    staff_id             : $( '#bpai-staff-id' ).val(),
                    name                 : $( '#bpai-staff-name' ).val(),
                    email                : $( '#bpai-staff-email' ).val(),
                    phone                : $( '#bpai-staff-phone' ).val(),
                    bio                  : $( '#bpai-staff-bio' ).val(),
                    photo                : $( '#bpai-staff-photo' ).val(),
                    status               : $( '#bpai-staff-status' ).val(),
                    timeslot_template_id : $( '#bpai-staff-timeslot-template' ).val() || '',
                    services             : services,
                };

                bpai.ajax( 'bpai_save_staff', data, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-staff-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Save Staff Member' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-staff-feedback' ), msg, 'error' );
                } );
            } );

            // Reset
            $( '#bpai-reset-staff-btn' ).on( 'click', function () {
                $( '#bpai-staff-id' ).val( '0' );
                $( '#bpai-staff-name, #bpai-staff-email, #bpai-staff-phone, #bpai-staff-bio, #bpai-staff-photo' ).val( '' );
                $( '#bpai-staff-status' ).val( 'active' );
                $( '#bpai-staff-timeslot-template' ).val( '' );
                $( '.bpai-staff-service' ).prop( 'checked', false );
                $( '#bpai-staff-form-title' ).text( 'Add New Staff Member' );
                $( '#bpai-staff-feedback' ).hide();
            } );

            // Edit — pre-fill all form fields from embedded data attribute
            $( document ).on( 'click', '.bpai-edit-staff', function () {
                var s = $( this ).data( 'staff' );
                $( '#bpai-staff-id' ).val( s.id );
                $( '#bpai-staff-name' ).val( s.name );
                $( '#bpai-staff-email' ).val( s.email );
                $( '#bpai-staff-phone' ).val( s.phone );
                $( '#bpai-staff-bio' ).val( s.bio );
                $( '#bpai-staff-photo' ).val( s.photo );
                $( '#bpai-staff-status' ).val( s.status );
                $( '#bpai-staff-timeslot-template' ).val( s.timeslot_template_id || '' );
                $( '.bpai-staff-service' ).prop( 'checked', false );
                if ( s.services && s.services.length ) {
                    $.each( s.services, function ( i, sid ) {
                        $( '.bpai-staff-service[value="' + sid + '"]' ).prop( 'checked', true );
                    } );
                }
                $( '#bpai-staff-form-title' ).text( 'Edit Staff Member: ' + s.name );
                $( '#bpai-staff-feedback' ).hide();
                $( 'html, body' ).animate( { scrollTop: $( '#bpai-staff-form-card' ).offset().top - 40 }, 300 );
            } );

            // Delete
            $( document ).on( 'click', '.bpai-delete-staff', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var staff_id = $( this ).data( 'staff-id' );
                bpai.ajax( 'bpai_delete_staff', { staff_id: staff_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#staff-row-' + staff_id ).fadeOut( 300, function () { $( this ).remove(); } );
                } );
            } );
        },

        // ----------------------------------------------------------------
        // TIME SLOT TEMPLATES
        // ----------------------------------------------------------------
        bindTimeslotActions: function () {

            // Ensure default time values are set via JS (HTML value attr is unreliable for time inputs)
            if ( $( '#bpai-timeslot-start' ).length ) {
                if ( ! $( '#bpai-timeslot-start' ).val() ) $( '#bpai-timeslot-start' ).val( '09:00' );
                if ( ! $( '#bpai-timeslot-end' ).val() )   $( '#bpai-timeslot-end' ).val( '17:00' );
            }

            // Save — delegated so it always works regardless of timing
            $( document ).on( 'click', '#bpai-save-timeslot-btn', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var days = [];
                $( '.bpai-timeslot-day:checked' ).each( function () {
                    days.push( $( this ).val() );
                } );

                var data = {
                    template_id   : $( '#bpai-timeslot-id' ).val(),
                    name          : $( '#bpai-timeslot-name' ).val(),
                    days          : days,
                    start_time    : $( '#bpai-timeslot-start' ).val() || '09:00',
                    end_time      : $( '#bpai-timeslot-end' ).val() || '17:00',
                    slot_duration : $( '#bpai-timeslot-duration' ).val(),
                };

                bpai.ajax( 'bpai_save_timeslot', data, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-timeslot-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Save Template' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-timeslot-feedback' ), msg, 'error' );
                } );
            } );

            // Reset
            $( document ).on( 'click', '#bpai-reset-timeslot-btn', function () {
                $( '#bpai-timeslot-id' ).val( '0' );
                $( '#bpai-timeslot-name' ).val( '' );
                $( '.bpai-timeslot-day' ).prop( 'checked', false );
                $( '#bpai-timeslot-start' ).val( '09:00' );
                $( '#bpai-timeslot-end' ).val( '17:00' );
                $( '#bpai-timeslot-duration' ).val( '30' );
                $( '#bpai-timeslot-form-title' ).text( 'Add New Template' );
                $( '#bpai-timeslot-feedback' ).hide();
            } );

            // Edit — load template data into form
            $( document ).on( 'click', '.bpai-edit-timeslot', function () {
                var tpl = $( this ).data( 'template' );
                $( '#bpai-timeslot-id' ).val( tpl.id );
                $( '#bpai-timeslot-name' ).val( tpl.name );
                $( '.bpai-timeslot-day' ).prop( 'checked', false );
                $.each( tpl.days, function ( i, day ) {
                    $( '.bpai-timeslot-day[value="' + day + '"]' ).prop( 'checked', true );
                } );
                $( '#bpai-timeslot-start' ).val( tpl.start_time );
                $( '#bpai-timeslot-end' ).val( tpl.end_time );
                $( '#bpai-timeslot-duration' ).val( tpl.slot_duration );
                $( '#bpai-timeslot-form-title' ).text( 'Edit Template: ' + tpl.name );
                $( 'html, body' ).animate( { scrollTop: $( '#bpai-timeslot-form-card' ).offset().top - 40 }, 300 );
            } );

            // Delete
            $( document ).on( 'click', '.bpai-delete-timeslot', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var template_id = $( this ).data( 'template-id' );
                bpai.ajax( 'bpai_delete_timeslot', { template_id: template_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#timeslot-row-' + template_id ).fadeOut( 300, function () { $( this ).remove(); } );
                } );
            } );
        },

        // ----------------------------------------------------------------
        // SCHEDULE TOGGLES
        // ----------------------------------------------------------------
        bindScheduleToggles: function () {
            $( document ).on( 'change', '.bpai-day-off', function () {
                var $row   = $( this ).closest( '.bpai-schedule-row' );
                var $times = $row.find( '.bpai-day-times' );
                if ( $( this ).is( ':checked' ) ) {
                    $times.addClass( 'bpai-hidden' );
                } else {
                    $times.removeClass( 'bpai-hidden' );
                }
            } );
        },

        // ----------------------------------------------------------------
        // SETTINGS
        // ----------------------------------------------------------------
        bindSettingsActions: function () {
            if ( ! $( '#bpai-save-settings-btn' ).length ) return;

            // Tab navigation
            $( '.bpai-tab-link' ).on( 'click', function ( e ) {
                e.preventDefault();
                var target = $( this ).data( 'tab' );
                $( '.bpai-tab-link' ).removeClass( 'active' );
                $( this ).addClass( 'active' );
                $( '.bpai-tab-panel' ).removeClass( 'active' );
                $( '[data-panel="' + target + '"]' ).addClass( 'active' );
            } );

            // Toggle conditional payment fields
            $( '.bpai-toggle-paypal' ).on( 'change', function () {
                $( '.bpai-paypal-fields' ).toggle( $( this ).is( ':checked' ) );
            } );
            $( '.bpai-toggle-stripe' ).on( 'change', function () {
                $( '.bpai-stripe-fields' ).toggle( $( this ).is( ':checked' ) );
            } );

            // Save settings
            $( '#bpai-save-settings-btn' ).on( 'click', function () {
                var btn  = $( this );
                var data = {};

                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                // Collect all named inputs / selects / textareas
                $( '.bpai-settings-content [name]' ).each( function () {
                    var name  = $( this ).attr( 'name' );
                    var $el   = $( this );
                    var value = '';

                    if ( $el.is( ':checkbox' ) ) {
                        value = $el.is( ':checked' ) ? '1' : '0';
                    } else {
                        value = $el.val();
                    }
                    data[ name ] = value;
                } );

                bpai.ajax( 'bpai_save_settings', data, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    var $fb = $( '#bpai-settings-feedback' );
                    $fb.removeClass( 'notice-error' ).addClass( 'notice-success' ).html( '<p>' + res.message + '</p>' ).show();
                    setTimeout( function () { $fb.fadeOut(); }, 3500 );
                }, function ( msg ) {
                    btn.text( 'Save Settings' ).prop( 'disabled', false );
                    var $fb = $( '#bpai-settings-feedback' );
                    $fb.removeClass( 'notice-success' ).addClass( 'notice-error' ).html( '<p>' + msg + '</p>' ).show();
                } );
            } );

            // Test email button
            $( document ).on( 'click', '#bpai-send-test-email-btn', function () {
                var $btn    = $( this );
                var $result = $( '#bpai-test-email-result' );

                $btn.text( 'Sending...' ).prop( 'disabled', true );
                $result.text( '' ).css( 'color', '#666' );

                bpai.ajax( 'bpai_send_test_email', {}, function ( res ) {
                    $btn.text( 'Send Test Email' ).prop( 'disabled', false );
                    $result.text( res.message ).css( 'color', '#27ae60' );
                }, function ( msg ) {
                    $btn.text( 'Send Test Email' ).prop( 'disabled', false );
                    $result.text( msg ).css( 'color', '#e74c3c' );
                } );
            } );
        },

        // ----------------------------------------------------------------
        // COUPONS
        // ----------------------------------------------------------------
        bindCouponActions: function () {
            if ( ! $( '#bpai-save-coupon-btn' ).length ) return;

            $( '#bpai-save-coupon-btn' ).on( 'click', function () {
                var btn  = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var data = {
                    code          : $( '#bpai-coupon-code' ).val().toUpperCase(),
                    discount_type : $( '#bpai-coupon-type' ).val(),
                    discount_value: $( '#bpai-coupon-value' ).val(),
                    min_amount    : $( '#bpai-coupon-min' ).val(),
                    max_uses      : $( '#bpai-coupon-max-uses' ).val(),
                    expiry_date   : $( '#bpai-coupon-expiry' ).val(),
                    status        : 'active',
                };

                bpai.ajax( 'bpai_save_coupon', data, function ( res ) {
                    btn.text( 'Create Coupon' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-coupon-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Create Coupon' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-coupon-feedback' ), msg, 'error' );
                } );
            } );

            $( document ).on( 'click', '.bpai-delete-coupon', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var coupon_id = $( this ).data( 'coupon-id' );
                bpai.ajax( 'bpai_delete_coupon', { coupon_id: coupon_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#coupon-row-' + coupon_id ).fadeOut( 300, function () { $( this ).remove(); } );
                } );
            } );
        },

        // ----------------------------------------------------------------
        // CALENDAR (FullCalendar 5)
        // ----------------------------------------------------------------
        bindCalendar: function () {
            var $calEl = document.getElementById( 'bpai-calendar' );
            if ( ! $calEl || typeof FullCalendar === 'undefined' ) return;

            var allEvents = ( typeof bpaiCalendarEvents !== 'undefined' ) ? bpaiCalendarEvents : [];

            var calendar = new FullCalendar.Calendar( $calEl, {
                initialView    : 'dayGridMonth',
                headerToolbar  : {
                    left   : 'prev,next today',
                    center : 'title',
                    right  : 'dayGridMonth,timeGridWeek,timeGridDay',
                },
                events         : allEvents,
                editable       : true,
                eventClick     : function ( info ) {
                    bpai.showCalendarModal( info.event );
                },
                eventDrop      : function ( info ) {
                    var booking_id = info.event.extendedProps.booking_id;
                    var new_date   = info.event.startStr.substring( 0, 10 );
                    var new_time   = info.event.startStr.substring( 11, 16 );

                    bpai.ajax( 'bpai_reschedule_booking', {
                        booking_id : booking_id,
                        new_date   : new_date,
                        new_time   : new_time,
                    }, function ( res ) {
                        bpai.toast( res.message, 'success' );
                    }, function ( msg ) {
                        bpai.toast( msg, 'error' );
                        info.revert();
                    } );
                },
            } );

            calendar.render();

            // Staff/service filters
            $( '#bpai-cal-staff-filter, #bpai-cal-service-filter' ).on( 'change', function () {
                var staff_id   = $( '#bpai-cal-staff-filter' ).val();
                var service_id = $( '#bpai-cal-service-filter' ).val();

                var filtered = allEvents.filter( function ( ev ) {
                    var ok = true;
                    // We'd need staff_id and service_id in extendedProps for real filtering
                    // For now filtering is a placeholder
                    return ok;
                } );

                calendar.removeAllEvents();
                calendar.addEventSource( filtered );
            } );
        },

        // ----------------------------------------------------------------
        // Calendar Modal
        // ----------------------------------------------------------------
        showCalendarModal: function ( event ) {
            var props     = event.extendedProps;
            var adminUrl  = bpaiAdmin.ajaxUrl.replace( 'admin-ajax.php', 'admin.php' );
            var detailUrl = adminUrl + '?page=bpai-bookings&booking_id=' + props.booking_id;

            var html = '<table>';
            html += '<tr><th>Customer</th><td>' + props.customer_name + '</td></tr>';
            html += '<tr><th>Service</th><td>' + props.service_name + '</td></tr>';
            html += '<tr><th>Staff</th><td>' + ( props.staff_name || 'N/A' ) + '</td></tr>';
            html += '<tr><th>Status</th><td><span class="bpai-badge bpai-badge-' + props.status + '">' + props.status + '</span></td></tr>';
            html += '</table>';

            $( '#bpai-cal-modal-body' ).html( html );
            $( '#bpai-cal-modal-title' ).text( event.title );
            $( '#bpai-cal-modal-view' ).attr( 'href', detailUrl );
            $( '#bpai-cal-modal' ).show();
        },

        // ----------------------------------------------------------------
        // REPORTS (Chart.js)
        // ----------------------------------------------------------------
        bindReports: function () {
            var $canvas = $( '#bpai-service-chart' );
            if ( ! $canvas.length || typeof Chart === 'undefined' || typeof bpaiServiceChartData === 'undefined' ) return;

            new Chart( $canvas[ 0 ].getContext( '2d' ), {
                type : 'bar',
                data : {
                    labels   : bpaiServiceChartData.labels,
                    datasets : [ {
                        label           : 'Bookings',
                        data            : bpaiServiceChartData.counts,
                        backgroundColor : 'rgba(52,152,219,.7)',
                        borderColor     : '#3498db',
                        borderWidth     : 1,
                    } ],
                },
                options : {
                    responsive : true,
                    plugins    : { legend: { display: false } },
                    scales     : { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
                },
            } );

            // Export CSV
            $( '#bpai-export-csv-btn' ).on( 'click', function () {
                var btn       = $( this );
                var date_from = btn.data( 'date-from' );
                var date_to   = btn.data( 'date-to' );
                var form      = $( '<form method="post" action="' + bpaiAdmin.ajaxUrl + '">' +
                    '<input name="action" value="bpai_export_bookings_csv">' +
                    '<input name="nonce" value="' + bpaiAdmin.nonce + '">' +
                    '<input name="date_from" value="' + date_from + '">' +
                    '<input name="date_to" value="' + date_to + '">' +
                    '</form>' );
                $( 'body' ).append( form );
                form.submit();
                form.remove();
            } );
        },

        // ----------------------------------------------------------------
        // Color Picker
        // ----------------------------------------------------------------
        initColorPicker: function () {
            if ( $.fn.wpColorPicker ) {
                $( '.bpai-color-picker' ).wpColorPicker();
            }
        },

        // ----------------------------------------------------------------
        // Select All checkbox
        // ----------------------------------------------------------------
        bindSelectAll: function () {
            $( '#bpai-select-all' ).on( 'change', function () {
                $( '.bpai-booking-cb' ).prop( 'checked', $( this ).is( ':checked' ) );
            } );
        },
    };

    // ----------------------------------------------------------------
    // Modal close
    // ----------------------------------------------------------------
    $( document ).on( 'click', '.bpai-modal-close, .bpai-modal-overlay', function () {
        $( '.bpai-modal' ).hide();
    } );

    // ----------------------------------------------------------------
    // Boot
    // ----------------------------------------------------------------
    $( document ).ready( function () {
        bpai.init();
    } );

} )( jQuery );
