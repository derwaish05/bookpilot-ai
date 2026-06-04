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
            bpai.bindCategoryActions();
            bpai.bindNotificationActions();
            bpai.bindCustomerActions();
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
                    category_id   : $( '#bpai-service-category' ).val() || '',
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
                $( '#bpai-service-color' ).val( '#3858e9' ).trigger( 'change' );
                $( '#bpai-service-category' ).val( '' );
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
                $( '#bpai-service-category' ).val( svc.category_id || '' );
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
        // ----------------------------------------------------------------
        // NEW BOOKING MODAL
        // ----------------------------------------------------------------
        bindNewBookingModal: function () {
            if ( ! $( '#bpai-new-booking-btn' ).length ) return;

            var selectedCustomers = {}; // id → { id, name, email }

            function openModal() {
                $( '#bpai-new-booking-modal' ).fadeIn( 150 );
                $( 'body' ).css( 'overflow', 'hidden' );
            }
            function closeModal() {
                $( '#bpai-new-booking-modal' ).fadeOut( 150 );
                $( 'body' ).css( 'overflow', '' );
                resetModal();
            }
            function resetModal() {
                selectedCustomers = {};
                renderTags();
                $( '.bpai-nb-cust-cb' ).prop( 'checked', false );
                $( '#bpai-nb-customer-search' ).val( '' );
                $( '.bpai-nb-cust-option' ).show();
                $( '#bpai-nb-customer-dropdown' ).hide();
                $( '#bpai-nb-category' ).val( '' );
                $( '#bpai-nb-service' ).val( '' ).find( 'option' ).show();
                $( '#bpai-nb-staff' ).html( '<option value="">— Select service first —</option>' ).prop( 'disabled', true );
                $( '#bpai-nb-date' ).val( '' ).prop( 'disabled', true );
                $( '#bpai-nb-time' ).html( '<option value="">— Pick a date first —</option>' ).prop( 'disabled', true );
                $( '#bpai-nb-notes' ).val( '' );
                $( '#bpai-nb-notify' ).prop( 'checked', true );
                $( '#bpai-nb-feedback' ).hide();
                $( '#bpai-nb-submit' ).prop( 'disabled', false ).text( 'Book' );
            }

            // ── Tag renderer ──
            function renderTags() {
                var $tags = $( '#bpai-nb-customer-tags' ).empty();
                $.each( selectedCustomers, function ( id, c ) {
                    var tag = $( '<span>' ).css( {
                        display: 'inline-flex', alignItems: 'center', gap: '4px',
                        background: '#e3f2fd', color: '#1565c0', borderRadius: '20px',
                        padding: '2px 10px', fontSize: '12px', fontWeight: '500',
                    } ).text( c.name );
                    var x = $( '<button>' ).css( {
                        background: 'none', border: 'none', cursor: 'pointer',
                        color: '#1565c0', fontWeight: 'bold', padding: '0 0 0 4px', fontSize: '14px',
                    } ).html( '&times;' ).on( 'click', function ( e ) {
                        e.stopPropagation();
                        delete selectedCustomers[ id ];
                        $( '.bpai-nb-cust-cb[value="' + id + '"]' ).prop( 'checked', false );
                        renderTags();
                    } );
                    tag.append( x );
                    $tags.append( tag );
                } );
            }

            // ── Open / close ──
            $( '#bpai-new-booking-btn' ).on( 'click', openModal );
            $( '#bpai-nb-close, #bpai-nb-cancel' ).on( 'click', closeModal );
            $( '#bpai-new-booking-modal' ).on( 'click', function ( e ) {
                if ( $( e.target ).is( '#bpai-new-booking-modal' ) ) closeModal();
            } );

            // ── Customer dropdown toggle ──
            $( '#bpai-nb-customer-box' ).on( 'click', function () {
                $( '#bpai-nb-customer-dropdown' ).toggle();
                $( '#bpai-nb-customer-search' ).focus();
            } );
            $( document ).on( 'click', function ( e ) {
                if ( ! $( e.target ).closest( '#bpai-nb-customer-select' ).length ) {
                    $( '#bpai-nb-customer-dropdown' ).hide();
                }
            } );

            // ── Customer search ──
            $( '#bpai-nb-customer-search' ).on( 'input', function () {
                var q = $( this ).val().toLowerCase();
                $( '.bpai-nb-cust-option' ).each( function () {
                    $( this ).toggle( $( this ).data( 'name' ).indexOf( q ) !== -1 );
                } );
            } );

            // ── Customer checkbox ──
            $( document ).on( 'change', '.bpai-nb-cust-cb', function () {
                var id   = $( this ).val();
                var $row = $( this ).closest( '.bpai-nb-cust-option' );
                var name = $row.find( 'strong' ).text();
                var email = $row.find( 'small' ).text();
                if ( $( this ).is( ':checked' ) ) {
                    selectedCustomers[ id ] = { id: id, name: name, email: email };
                } else {
                    delete selectedCustomers[ id ];
                }
                renderTags();
            } );

            // ── "+ Customer" quick-add ──
            $( '#bpai-nb-add-customer' ).on( 'click', function () {
                window.open( bpaiAdmin.ajaxUrl.replace( 'admin-ajax.php', 'admin.php?page=bpai-customers' ), '_blank' );
            } );

            // ── Category → filter services ──
            $( '#bpai-nb-category' ).on( 'change', function () {
                var catId = $( this ).val();
                $( '#bpai-nb-service option' ).each( function () {
                    var optCat = $( this ).data( 'category' ) || '';
                    $( this ).toggle( ! catId || String( optCat ) === catId || $( this ).val() === '' );
                } );
                $( '#bpai-nb-service' ).val( '' ).trigger( 'change' );
            } );

            // ── Service → load staff ──
            $( '#bpai-nb-service' ).on( 'change', function () {
                var serviceId = $( this ).val();
                var $staff = $( '#bpai-nb-staff' );
                $staff.html( '<option value="">Loading…</option>' ).prop( 'disabled', true );
                $( '#bpai-nb-date' ).val( '' ).prop( 'disabled', true );
                $( '#bpai-nb-time' ).html( '<option value="">— Pick a date first —</option>' ).prop( 'disabled', true );

                if ( ! serviceId ) {
                    $staff.html( '<option value="">— Select service first —</option>' );
                    return;
                }

                $.post( bpaiAdmin.ajaxUrl, {
                    action: 'bpai_admin_get_staff_by_service',
                    nonce: bpaiAdmin.nonce,
                    service_id: serviceId,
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
                } );
            } );

            // ── Staff → enable date ──
            $( '#bpai-nb-staff' ).on( 'change', function () {
                var staffId = $( this ).val();
                $( '#bpai-nb-date' ).prop( 'disabled', ! staffId ).val( '' );
                $( '#bpai-nb-time' ).html( '<option value="">— Pick a date first —</option>' ).prop( 'disabled', true );
            } );

            // ── Date → load time slots ──
            $( '#bpai-nb-date' ).on( 'change', function () {
                var date      = $( this ).val();
                var serviceId = $( '#bpai-nb-service' ).val();
                var staffId   = $( '#bpai-nb-staff' ).val();
                var $time     = $( '#bpai-nb-time' );

                $time.html( '<option value="">Loading slots…</option>' ).prop( 'disabled', true );

                if ( ! date || ! serviceId || ! staffId ) return;

                $.post( bpaiAdmin.ajaxUrl, {
                    action: 'bpai_admin_get_slots',
                    nonce: bpaiAdmin.nonce,
                    service_id: serviceId,
                    staff_id: staffId,
                    date: date,
                }, function ( res ) {
                    if ( res.success && res.data.slots.length ) {
                        var opts = '<option value="">— Select time —</option>';
                        $.each( res.data.slots, function ( i, slot ) {
                            opts += '<option value="' + slot.start + '">' + slot.start.substr( 0, 5 ) + ' – ' + slot.end.substr( 0, 5 ) + '</option>';
                        } );
                        $time.html( opts ).prop( 'disabled', false );
                    } else {
                        $time.html( '<option value="">No slots available</option>' );
                    }
                } );
            } );

            // ── Submit ──
            $( '#bpai-nb-submit' ).on( 'click', function () {
                var btn = $( this );
                var customerIds = Object.keys( selectedCustomers );

                if ( ! customerIds.length ) {
                    showFeedback( 'Please select at least one customer.', 'error' ); return;
                }
                if ( ! $( '#bpai-nb-service' ).val() ) {
                    showFeedback( 'Please select a service.', 'error' ); return;
                }
                if ( ! $( '#bpai-nb-staff' ).val() ) {
                    showFeedback( 'Please select an employee.', 'error' ); return;
                }
                if ( ! $( '#bpai-nb-date' ).val() ) {
                    showFeedback( 'Please select a date.', 'error' ); return;
                }
                if ( ! $( '#bpai-nb-time' ).val() ) {
                    showFeedback( 'Please select a time.', 'error' ); return;
                }

                btn.text( 'Booking…' ).prop( 'disabled', true );

                var postData = {
                    action          : 'bpai_admin_create_booking',
                    nonce           : bpaiAdmin.nonce,
                    customer_ids    : customerIds,
                    service_id      : $( '#bpai-nb-service' ).val(),
                    staff_id        : $( '#bpai-nb-staff' ).val(),
                    booking_date    : $( '#bpai-nb-date' ).val(),
                    start_time      : $( '#bpai-nb-time' ).val(),
                    notes           : $( '#bpai-nb-notes' ).val(),
                    notify_customer : $( '#bpai-nb-notify' ).is( ':checked' ) ? '1' : '',
                    payment_method  : 'cash',
                };

                $.post( bpaiAdmin.ajaxUrl, postData, function ( res ) {
                    if ( res.success ) {
                        showFeedback( res.data.message, 'success' );
                        btn.text( 'Book' ).prop( 'disabled', false );
                        setTimeout( function () { location.reload(); }, 1200 );
                    } else {
                        showFeedback( res.data.message, 'error' );
                        btn.text( 'Book' ).prop( 'disabled', false );
                    }
                } ).fail( function () {
                    showFeedback( 'Request failed. Please try again.', 'error' );
                    btn.text( 'Book' ).prop( 'disabled', false );
                } );
            } );

            function showFeedback( msg, type ) {
                var $fb = $( '#bpai-nb-feedback' );
                $fb.text( msg ).css( {
                    background : type === 'success' ? '#d4edda' : '#f8d7da',
                    color      : type === 'success' ? '#155724' : '#721c24',
                    border     : '1px solid ' + ( type === 'success' ? '#c3e6cb' : '#f5c6cb' ),
                } ).show();
            }
        },

        bindStaffActions: function () {
            // ── Export ──
            $( '#bpai-export-staff-btn' ).on( 'click', function () {
                var form = $( '<form>', { method: 'POST', action: bpaiAdmin.ajaxUrl } );
                form.append( $( '<input>', { type: 'hidden', name: 'action', value: 'bpai_export_staff_csv' } ) );
                form.append( $( '<input>', { type: 'hidden', name: 'nonce',  value: bpaiAdmin.nonce } ) );
                $( 'body' ).append( form );
                form.submit().remove();
            } );

            // ── Import ──
            $( '#bpai-import-staff-file' ).on( 'change', function () {
                var file = this.files[0];
                if ( ! file ) return;
                var $status = $( '#bpai-import-staff-status' );
                $status.text( 'Uploading…' ).show().css( 'color', '#999' );

                var fd = new FormData();
                fd.append( 'action', 'bpai_import_staff_csv' );
                fd.append( 'nonce',  bpaiAdmin.nonce );
                fd.append( 'csv_file', file );

                $.ajax( {
                    url         : bpaiAdmin.ajaxUrl,
                    type        : 'POST',
                    data        : fd,
                    processData : false,
                    contentType : false,
                    success: function ( res ) {
                        if ( res.success ) {
                            $status.text( res.data.message ).css( 'color', '#3c763d' );
                            setTimeout( function () { location.reload(); }, 1500 );
                        } else {
                            $status.text( res.data.message ).css( 'color', '#c00' );
                        }
                    },
                    error: function () {
                        $status.text( 'Upload failed.' ).css( 'color', '#c00' );
                    },
                } );
                $( this ).val( '' );
            } );

            if ( ! $( '#bpai-save-staff-btn' ).length ) return;

            // WP user dropdown toggle
            $( '#bpai-staff-user-select' ).on( 'change', function () {
                $( '#bpai-wp-user-create-wrap' ).toggle( $( this ).val() === '__create__' );
            } );

            // Photo upload via WP media library
            var bpaiStaffMediaFrame;
            $( '#bpai-staff-photo-upload-btn' ).on( 'click', function ( e ) {
                e.preventDefault();
                if ( bpaiStaffMediaFrame ) {
                    bpaiStaffMediaFrame.open();
                    return;
                }
                bpaiStaffMediaFrame = wp.media( {
                    title    : 'Select Staff Photo',
                    button   : { text: 'Use this image' },
                    library  : { type: 'image' },
                    multiple : false,
                } );
                bpaiStaffMediaFrame.on( 'select', function () {
                    var attachment = bpaiStaffMediaFrame.state().get( 'selection' ).first().toJSON();
                    var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
                    $( '#bpai-staff-photo' ).val( attachment.url );
                    $( '#bpai-staff-photo-preview' ).attr( 'src', url );
                    $( '#bpai-staff-photo-preview-wrap' ).show();
                    $( '#bpai-staff-photo-remove-btn' ).show();
                } );
                bpaiStaffMediaFrame.open();
            } );

            $( '#bpai-staff-photo-remove-btn' ).on( 'click', function () {
                $( '#bpai-staff-photo' ).val( '' );
                $( '#bpai-staff-photo-preview' ).attr( 'src', '' );
                $( '#bpai-staff-photo-preview-wrap' ).hide();
                $( this ).hide();
            } );

            // Save
            $( '#bpai-save-staff-btn' ).on( 'click', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var services = [];
                $( '.bpai-staff-service:checked' ).each( function () {
                    services.push( $( this ).val() );
                } );

                var userSelectVal = $( '#bpai-staff-user-select' ).val();
                var wpUserMode    = userSelectVal === '__create__' ? 'create' : ( userSelectVal ? 'existing' : 'none' );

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
                    wp_user_mode         : wpUserMode,
                    user_id              : wpUserMode === 'existing' ? userSelectVal : '',
                    new_wp_username      : wpUserMode === 'create' ? $( '#bpai-new-wp-username' ).val() : '',
                    new_wp_password      : wpUserMode === 'create' ? $( '#bpai-new-wp-password' ).val() : '',
                    category_id          : $( '#bpai-staff-category' ).val() || '',
                    display_order        : $( '#bpai-staff-display-order' ).val() || 0,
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
                $( '#bpai-staff-name, #bpai-staff-email, #bpai-staff-phone, #bpai-staff-bio' ).val( '' );
                $( '#bpai-staff-photo' ).val( '' );
                $( '#bpai-staff-photo-preview' ).attr( 'src', '' );
                $( '#bpai-staff-photo-preview-wrap, #bpai-staff-photo-remove-btn' ).hide();
                $( '#bpai-staff-status' ).val( 'active' );
                $( '#bpai-staff-timeslot-template' ).val( '' );
                $( '.bpai-staff-service' ).prop( 'checked', false );
                $( '#bpai-staff-form-title' ).text( 'Add New Staff Member' );
                $( '#bpai-staff-feedback' ).hide();
                $( '#bpai-staff-user-select' ).val( '' );
                $( '#bpai-wp-user-create-wrap' ).hide();
                $( '#bpai-new-wp-username, #bpai-new-wp-password' ).val( '' );
                $( '#bpai-staff-category' ).val( '' );
                $( '#bpai-staff-display-order' ).val( '0' );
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
                if ( s.photo ) {
                    $( '#bpai-staff-photo-preview' ).attr( 'src', s.photo );
                    $( '#bpai-staff-photo-preview-wrap' ).show();
                    $( '#bpai-staff-photo-remove-btn' ).show();
                } else {
                    $( '#bpai-staff-photo-preview' ).attr( 'src', '' );
                    $( '#bpai-staff-photo-preview-wrap, #bpai-staff-photo-remove-btn' ).hide();
                }
                $( '#bpai-staff-status' ).val( s.status );
                $( '#bpai-staff-category' ).val( s.category_id || '' );
                $( '#bpai-staff-display-order' ).val( s.display_order || 0 );
                $( '#bpai-staff-timeslot-template' ).val( s.timeslot_template_id || '' );
                $( '.bpai-staff-service' ).prop( 'checked', false );
                if ( s.services && s.services.length ) {
                    $.each( s.services, function ( i, sid ) {
                        $( '.bpai-staff-service[value="' + sid + '"]' ).prop( 'checked', true );
                    } );
                }

                // WP user
                $( '#bpai-new-wp-username, #bpai-new-wp-password' ).val( '' );
                $( '#bpai-wp-user-create-wrap' ).hide();
                if ( s.user_id && parseInt( s.user_id ) > 0 ) {
                    $( '#bpai-staff-user-select' ).val( s.user_id );
                } else {
                    $( '#bpai-staff-user-select' ).val( '' );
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
        // NOTIFICATIONS
        // ----------------------------------------------------------------
        bindNotificationActions: function () {
            var hasList   = $( '#bpai-notif-tbody' ).length;
            var hasEditor = $( '#bpai-save-notification-btn' ).length;
            if ( ! hasList && ! hasEditor ) return;

            // ── List page: toggle / delete / test ──
            $( document ).on( 'change', '.bpai-notif-toggle', function () {
                var $cb = $( this );
                bpai.ajax( 'bpai_toggle_notification', {
                    notification_id: $cb.data( 'id' ),
                    enabled: $cb.is( ':checked' ) ? 1 : 0
                }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                }, function ( msg ) {
                    $cb.prop( 'checked', ! $cb.is( ':checked' ) );
                    bpai.toast( msg, 'error' );
                } );
            } );

            $( document ).on( 'click', '.bpai-delete-notification', function () {
                if ( ! window.confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var id = $( this ).data( 'id' );
                bpai.ajax( 'bpai_delete_notification', { notification_id: id }, function ( res ) {
                    $( '#notif-row-' + id ).fadeOut( 300, function () { $( this ).remove(); } );
                    bpai.toast( res.message, 'success' );
                } );
            } );

            $( document ).on( 'click', '.bpai-test-notification', function () {
                var id    = $( this ).data( 'id' );
                var email = window.prompt( 'Send a test email to:', '' );
                if ( email === null ) return;
                bpai.ajax( 'bpai_send_test_notification', { notification_id: id, email: email }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                } );
            } );

            // ── Edit page only ──
            if ( ! hasEditor ) return;

            var listUrl = $( '#bpai-notif-form-card' ).data( 'list-url' ) || '';

            // Track whether the subject or the body editor was used last.
            var insertTarget = 'body';
            $( document ).on( 'focus', '#bpai-notif-subject', function () { insertTarget = 'subject'; } );
            $( document ).on( 'mousedown keyup', '#wp-bpai-notif-body-wrap', function () { insertTarget = 'body'; } );

            function getBody() {
                var ed = window.tinymce && tinymce.get( 'bpai-notif-body' );
                if ( ed && ! ed.isHidden() ) return ed.getContent();
                return $( '#bpai-notif-body' ).val();
            }
            function insertIntoBody( token ) {
                var ed = window.tinymce && tinymce.get( 'bpai-notif-body' );
                if ( ed && ! ed.isHidden() ) { ed.insertContent( token ); return; }
                var el = document.getElementById( 'bpai-notif-body' );
                if ( ! el ) return;
                var s = el.selectionStart || 0, e = el.selectionEnd || 0;
                el.value = el.value.substring( 0, s ) + token + el.value.substring( e );
            }

            function applyType() {
                var type = $( 'input[name="bpai-notif-type"]:checked' ).val();
                if ( type === 'scheduled' ) {
                    $( '#bpai-notif-action-row' ).hide();
                    $( '#bpai-notif-scheduled-row' ).show();
                    $( '#bpai-notif-trigger' ).val( 'scheduled' );
                } else {
                    $( '#bpai-notif-action-row' ).show();
                    $( '#bpai-notif-scheduled-row' ).hide();
                    $( '#bpai-notif-trigger' ).val( $( '.bpai-action-event.bpai-action-active' ).data( 'event' ) || 'approved' );
                }
            }
            function applyRecipients() {
                $( '#bpai-notif-custom-email-row' ).toggle( $( '.bpai-notif-recipient[value="custom"]' ).is( ':checked' ) );
            }

            $( document ).on( 'change', 'input[name="bpai-notif-type"]', applyType );
            $( document ).on( 'change', '.bpai-notif-recipient', applyRecipients );

            $( document ).on( 'click', '.bpai-action-event', function () {
                $( '.bpai-action-event' ).removeClass( 'bpai-action-active' );
                $( this ).addClass( 'bpai-action-active' );
                $( '#bpai-notif-trigger' ).val( $( this ).data( 'event' ) );
            } );

            $( document ).on( 'click', '.bpai-ph-chip', function () {
                var token = $( this ).data( 'token' );
                if ( insertTarget === 'subject' ) {
                    var el = document.getElementById( 'bpai-notif-subject' );
                    var s = el.selectionStart || 0, e = el.selectionEnd || 0;
                    el.value = el.value.substring( 0, s ) + token + el.value.substring( e );
                    el.focus();
                    el.setSelectionRange( s + token.length, s + token.length );
                } else {
                    insertIntoBody( token );
                }
            } );

            $( document ).on( 'click', '#bpai-save-notification-btn', function () {
                var $btn = $( this );

                var recipients  = $( '.bpai-notif-recipient:checked' ).map( function () { return this.value; } ).get();
                var services    = $( '.bpai-notif-service:checked' ).map( function () { return this.value; } ).get();
                var isScheduled = $( 'input[name="bpai-notif-type"]:checked' ).val() === 'scheduled';

                $btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var data = {
                    notification_id    : $( '#bpai-notif-id' ).val(),
                    name               : $( '#bpai-notif-name' ).val(),
                    trigger_event      : $( '#bpai-notif-trigger' ).val(),
                    recipients         : recipients.join( ',' ),
                    custom_email       : $( '#bpai-notif-custom-email' ).val(),
                    timing_type        : isScheduled ? $( '#bpai-notif-timing-type' ).val() : 'immediate',
                    timing_offset      : isScheduled ? ( $( '#bpai-notif-offset' ).val() || 0 ) : 0,
                    appointment_status : $( '#bpai-notif-status' ).val(),
                    services           : services.join( ',' ),
                    send_only          : $( '#bpai-notif-send-only' ).is( ':checked' ) ? 1 : 0,
                    subject            : $( '#bpai-notif-subject' ).val(),
                    body               : getBody(),
                    enabled            : $( 'input[name="bpai-notif-state"]:checked' ).val()
                };

                bpai.ajax( 'bpai_save_notification', data, function ( res ) {
                    bpai.showFeedback( $( '#bpai-notif-feedback' ), res.message, 'success' );
                    setTimeout( function () { window.location.href = listUrl || ( '?page=bpai-notifications' ); }, 600 );
                }, function ( msg ) {
                    $btn.text( 'Save Notification' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-notif-feedback' ), msg, 'error' );
                } );
            } );

            applyType();
            applyRecipients();
        },

        // ----------------------------------------------------------------
        // CUSTOMERS
        // ----------------------------------------------------------------
        bindCustomerActions: function () {
            if ( ! $( '#bpai-save-customer-btn' ).length && ! $( '#bpai-export-customers-btn' ).length ) return;

            // ── Profile image uploader ──
            var bpaiCustomerMediaFrame;
            $( document ).on( 'click', '#bpai-customer-photo-upload-btn', function ( e ) {
                e.preventDefault();
                if ( typeof wp === 'undefined' || ! wp.media ) return;
                if ( bpaiCustomerMediaFrame ) { bpaiCustomerMediaFrame.open(); return; }
                bpaiCustomerMediaFrame = wp.media( {
                    title   : 'Select Profile Image',
                    button  : { text: 'Use this image' },
                    library : { type: 'image' },
                    multiple: false,
                } );
                bpaiCustomerMediaFrame.on( 'select', function () {
                    var att = bpaiCustomerMediaFrame.state().get( 'selection' ).first().toJSON();
                    var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
                    $( '#bpai-customer-profile-image' ).val( att.url );
                    $( '#bpai-customer-photo-preview' ).attr( 'src', url );
                    $( '#bpai-customer-photo-preview-wrap' ).show();
                    $( '#bpai-customer-photo-remove-btn' ).show();
                } );
                bpaiCustomerMediaFrame.open();
            } );

            $( document ).on( 'click', '#bpai-customer-photo-remove-btn', function () {
                $( '#bpai-customer-profile-image' ).val( '' );
                $( '#bpai-customer-photo-preview' ).attr( 'src', '' );
                $( '#bpai-customer-photo-preview-wrap' ).hide();
                $( this ).hide();
            } );

            // ── Export ──
            $( '#bpai-export-customers-btn' ).on( 'click', function () {
                var form = $( '<form>', { method: 'POST', action: bpaiAdmin.ajaxUrl } );
                form.append( $( '<input>', { type: 'hidden', name: 'action', value: 'bpai_export_customers_csv' } ) );
                form.append( $( '<input>', { type: 'hidden', name: 'nonce',  value: bpaiAdmin.nonce } ) );
                $( 'body' ).append( form );
                form.submit().remove();
            } );

            // ── Import ──
            $( '#bpai-import-customers-file' ).on( 'change', function () {
                var file = this.files[0];
                if ( ! file ) return;
                var $status = $( '#bpai-import-customers-status' );
                $status.text( 'Uploading…' ).show().css( 'color', '#999' );

                var fd = new FormData();
                fd.append( 'action', 'bpai_import_customers_csv' );
                fd.append( 'nonce',  bpaiAdmin.nonce );
                fd.append( 'csv_file', file );

                $.ajax( {
                    url         : bpaiAdmin.ajaxUrl,
                    type        : 'POST',
                    data        : fd,
                    processData : false,
                    contentType : false,
                    success: function ( res ) {
                        if ( res.success ) {
                            $status.text( res.data.message ).css( 'color', '#3c763d' );
                            setTimeout( function () { location.reload(); }, 1500 );
                        } else {
                            $status.text( res.data.message ).css( 'color', '#c00' );
                        }
                    },
                    error: function () {
                        $status.text( 'Upload failed.' ).css( 'color', '#c00' );
                    },
                } );
                $( this ).val( '' );
            } );

            if ( ! $( '#bpai-save-customer-btn' ).length ) return;

            // Save
            $( '#bpai-save-customer-btn' ).on( 'click', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );
                bpai.ajax( 'bpai_save_customer', {
                    customer_id      : $( '#bpai-customer-id' ).val(),
                    name             : $( '#bpai-customer-name' ).val(),
                    email            : $( '#bpai-customer-email' ).val(),
                    phone            : $( '#bpai-customer-phone' ).val(),
                    date_of_birth    : $( '#bpai-customer-dob' ).val(),
                    tags             : $( '#bpai-customer-tags' ).val(),
                    profile_image    : $( '#bpai-customer-profile-image' ).val(),
                    street_number    : $( '#bpai-customer-street-number' ).val(),
                    street_address   : $( '#bpai-customer-street-address' ).val(),
                    street_address_2 : $( '#bpai-customer-street-address-2' ).val(),
                    city             : $( '#bpai-customer-city' ).val(),
                    postal_code      : $( '#bpai-customer-postal-code' ).val(),
                    state            : $( '#bpai-customer-state' ).val(),
                    country          : $( '#bpai-customer-country' ).val(),
                    notes            : $( '#bpai-customer-notes' ).val(),
                    wp_user_id       : $( '#bpai-customer-wp-user' ).val(),
                }, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-customer-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Save Customer' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-customer-feedback' ), msg, 'error' );
                } );
            } );

            // Reset
            $( '#bpai-reset-customer-btn' ).on( 'click', function () {
                $( '#bpai-customer-id' ).val( '0' );
                $( '#bpai-customer-name, #bpai-customer-email, #bpai-customer-phone, #bpai-customer-notes' ).val( '' );
                $( '#bpai-customer-dob, #bpai-customer-tags' ).val( '' );
                $( '#bpai-customer-profile-image' ).val( '' );
                $( '#bpai-customer-photo-preview' ).attr( 'src', '' );
                $( '#bpai-customer-photo-preview-wrap, #bpai-customer-photo-remove-btn' ).hide();
                $( '#bpai-customer-street-number, #bpai-customer-street-address, #bpai-customer-street-address-2' ).val( '' );
                $( '#bpai-customer-city, #bpai-customer-postal-code, #bpai-customer-state, #bpai-customer-country' ).val( '' );
                $( '#bpai-customer-wp-user' ).val( '0' );
                $( '#bpai-customer-form-title' ).text( 'Add New Customer' );
                $( '#bpai-customer-feedback' ).hide();
            } );

            // Edit
            $( document ).on( 'click', '.bpai-edit-customer', function () {
                var c = $( this ).data( 'customer' );
                $( '#bpai-customer-id' ).val( c.id );
                $( '#bpai-customer-name' ).val( c.name );
                $( '#bpai-customer-email' ).val( c.email );
                $( '#bpai-customer-phone' ).val( c.phone );
                $( '#bpai-customer-dob' ).val( c.date_of_birth || '' );
                $( '#bpai-customer-tags' ).val( c.tags || '' );
                var profileImg = c.profile_image || '';
                $( '#bpai-customer-profile-image' ).val( profileImg );
                if ( profileImg ) {
                    $( '#bpai-customer-photo-preview' ).attr( 'src', profileImg );
                    $( '#bpai-customer-photo-preview-wrap' ).show();
                    $( '#bpai-customer-photo-remove-btn' ).show();
                } else {
                    $( '#bpai-customer-photo-preview' ).attr( 'src', '' );
                    $( '#bpai-customer-photo-preview-wrap, #bpai-customer-photo-remove-btn' ).hide();
                }
                $( '#bpai-customer-street-number' ).val( c.street_number || '' );
                $( '#bpai-customer-street-address' ).val( c.street_address || '' );
                $( '#bpai-customer-street-address-2' ).val( c.street_address_2 || '' );
                $( '#bpai-customer-city' ).val( c.city || '' );
                $( '#bpai-customer-postal-code' ).val( c.postal_code || '' );
                $( '#bpai-customer-state' ).val( c.state || '' );
                $( '#bpai-customer-country' ).val( c.country || '' );
                $( '#bpai-customer-notes' ).val( c.notes );
                $( '#bpai-customer-wp-user' ).val( c.wp_user_id || '0' );
                $( '#bpai-customer-form-title' ).text( 'Edit Customer: ' + c.name );
                $( '#bpai-customer-feedback' ).hide();
                $( 'html, body' ).animate( { scrollTop: $( '#bpai-customer-form-card' ).offset().top - 40 }, 300 );
            } );

            // Delete
            $( document ).on( 'click', '.bpai-delete-customer', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var customer_id = $( this ).data( 'customer-id' );
                bpai.ajax( 'bpai_delete_customer', { customer_id: customer_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#customer-row-' + customer_id ).fadeOut( 300, function () { $( this ).remove(); } );
                    $( '#bpai-customer-bookings-panel' ).hide();
                } );
            } );

            // View bookings
            $( document ).on( 'click', '.bpai-view-customer', function () {
                var customer_id = $( this ).data( 'customer-id' );
                var $panel = $( '#bpai-customer-bookings-panel' );
                var $body  = $( '#bpai-customer-bookings-body' );
                $body.html( '<p style="padding:10px;color:#999;">Loading…</p>' );
                $panel.show();
                $( 'html, body' ).animate( { scrollTop: $panel.offset().top - 40 }, 300 );

                bpai.ajax( 'bpai_get_customer_bookings', { customer_id: customer_id }, function ( res ) {
                    var c = res.customer;
                    $( '#bpai-customer-bookings-title' ).text( c.name + ' — Booking History' );
                    if ( ! res.bookings || ! res.bookings.length ) {
                        $body.html( '<p style="color:#999;padding:10px;">No bookings yet.</p>' );
                        return;
                    }
                    var rows = '';
                    $.each( res.bookings, function ( i, b ) {
                        var statusClass = 'bpai-badge-' + b.status;
                        rows += '<tr>' +
                            '<td>#' + String( b.id ).padStart( 6, '0' ) + '</td>' +
                            '<td>' + ( b.service_name || '—' ) + '</td>' +
                            '<td>' + ( b.staff_name || '—' ) + '</td>' +
                            '<td>' + b.booking_date + ' ' + b.start_time.substr( 0, 5 ) + '</td>' +
                            '<td><span class="bpai-badge ' + statusClass + '">' + b.status + '</span></td>' +
                            '<td>' + b.total_price + '</td>' +
                            '</tr>';
                    } );
                    $body.html(
                        '<table class="widefat bpai-table"><thead><tr>' +
                        '<th>#</th><th>Service</th><th>Staff</th><th>Date & Time</th><th>Status</th><th>Price</th>' +
                        '</tr></thead><tbody>' + rows + '</tbody></table>'
                    );
                }, function ( msg ) {
                    $body.html( '<p style="color:#c00;padding:10px;">' + msg + '</p>' );
                } );
            } );

            // Close bookings panel
            $( '#bpai-customer-bookings-close' ).on( 'click', function () {
                $( '#bpai-customer-bookings-panel' ).hide();
            } );
        },

        // ----------------------------------------------------------------
        // CATEGORIES
        // ----------------------------------------------------------------
        bindCategoryActions: function () {
            if ( ! $( '#bpai-save-category-btn' ).length ) return;

            // Save
            $( '#bpai-save-category-btn' ).on( 'click', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var data = {
                    category_id : $( '#bpai-category-id' ).val(),
                    name        : $( '#bpai-category-name' ).val(),
                    type        : $( '#bpai-category-type' ).val(),
                    color       : $( '#bpai-category-color' ).val(),
                    description : $( '#bpai-category-description' ).val(),
                };

                bpai.ajax( 'bpai_save_category', data, function ( res ) {
                    btn.text( bpaiAdmin.i18n.saved ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-category-feedback' ), res.message, 'success' );
                    setTimeout( function () { location.reload(); }, 900 );
                }, function ( msg ) {
                    btn.text( 'Save Category' ).prop( 'disabled', false );
                    bpai.showFeedback( $( '#bpai-category-feedback' ), msg, 'error' );
                } );
            } );

            // Reset
            $( '#bpai-reset-category-btn' ).on( 'click', function () {
                $( '#bpai-category-id' ).val( '0' );
                $( '#bpai-category-name, #bpai-category-description' ).val( '' );
                $( '#bpai-category-type' ).val( 'both' );
                $( '#bpai-category-color' ).val( '#6c757d' ).trigger( 'change' );
                $( '#bpai-category-form-title' ).text( 'Add New Category' );
                $( '#bpai-category-feedback' ).hide();
            } );

            // Edit
            $( document ).on( 'click', '.bpai-edit-category', function () {
                var c = $( this ).data( 'category' );
                $( '#bpai-category-id' ).val( c.id );
                $( '#bpai-category-name' ).val( c.name );
                $( '#bpai-category-type' ).val( c.type );
                $( '#bpai-category-color' ).val( c.color ).trigger( 'change' );
                $( '#bpai-category-description' ).val( c.description );
                $( '#bpai-category-form-title' ).text( 'Edit Category: ' + c.name );
                $( '#bpai-category-feedback' ).hide();
                $( 'html, body' ).animate( { scrollTop: $( '#bpai-category-form-card' ).offset().top - 40 }, 300 );
            } );

            // Delete
            $( document ).on( 'click', '.bpai-delete-category', function () {
                if ( ! confirm( bpaiAdmin.i18n.confirmDelete ) ) return;
                var category_id = $( this ).data( 'category-id' );
                bpai.ajax( 'bpai_delete_category', { category_id: category_id }, function ( res ) {
                    bpai.toast( res.message, 'success' );
                    $( '#category-row-' + category_id ).fadeOut( 300, function () { $( this ).remove(); } );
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

            // Custom duration toggle
            $( '#bpai-timeslot-duration' ).on( 'change', function () {
                $( '#bpai-timeslot-custom-wrap' ).toggle( $( this ).val() === 'custom' );
            } );

            // Save — delegated so it always works regardless of timing
            $( document ).on( 'click', '#bpai-save-timeslot-btn', function () {
                var btn = $( this );
                btn.text( bpaiAdmin.i18n.saving ).prop( 'disabled', true );

                var days = [];
                $( '.bpai-timeslot-day:checked' ).each( function () {
                    days.push( $( this ).val() );
                } );

                // Resolve custom duration to minutes
                var durationVal = $( '#bpai-timeslot-duration' ).val();
                if ( durationVal === 'custom' ) {
                    var customNum  = parseInt( $( '#bpai-timeslot-custom-value' ).val(), 10 ) || 1;
                    var customUnit = $( '#bpai-timeslot-custom-unit' ).val();
                    var unitMins   = { minute: 1, hour: 60, day: 1440, week: 10080 };
                    durationVal    = customNum * ( unitMins[ customUnit ] || 1 );
                }

                var data = {
                    template_id   : $( '#bpai-timeslot-id' ).val(),
                    name          : $( '#bpai-timeslot-name' ).val(),
                    days          : days,
                    start_time    : $( '#bpai-timeslot-start' ).val() || '09:00',
                    end_time      : $( '#bpai-timeslot-end' ).val() || '17:00',
                    slot_duration : durationVal,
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
                $( '#bpai-timeslot-custom-wrap' ).hide();
                $( '#bpai-timeslot-custom-value' ).val( '' );
                $( '#bpai-timeslot-custom-unit' ).val( 'minute' );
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

                // Restore duration: try preset first, else fall back to Custom
                var presetOptions = [ '15', '30', '45', '60', '90', '120' ];
                var storedMins    = String( tpl.slot_duration );
                if ( presetOptions.indexOf( storedMins ) !== -1 ) {
                    $( '#bpai-timeslot-duration' ).val( storedMins );
                    $( '#bpai-timeslot-custom-wrap' ).hide();
                    $( '#bpai-timeslot-custom-value' ).val( '' );
                    $( '#bpai-timeslot-custom-unit' ).val( 'minute' );
                } else {
                    $( '#bpai-timeslot-duration' ).val( 'custom' );
                    $( '#bpai-timeslot-custom-wrap' ).show();
                    // Pick the largest clean unit
                    var mins = parseInt( storedMins, 10 ) || 1;
                    var unit = 'minute', val = mins;
                    if ( mins % 10080 === 0 ) { unit = 'week';   val = mins / 10080; }
                    else if ( mins % 1440 === 0 ) { unit = 'day';    val = mins / 1440;  }
                    else if ( mins % 60   === 0 ) { unit = 'hour';   val = mins / 60;    }
                    $( '#bpai-timeslot-custom-value' ).val( val );
                    $( '#bpai-timeslot-custom-unit' ).val( unit );
                }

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
            var tooltip   = document.getElementById( 'bpai-cal-tooltip' );
            var ttTimer;

            // ── FullCalendar instance ──
            var calendar = new FullCalendar.Calendar( $calEl, {
                initialView : 'dayGridMonth',
                headerToolbar: false,
                height      : 'auto',
                editable    : true,
                events      : allEvents,

                // Custom event render
                eventContent: function ( arg ) {
                    var props = arg.event.extendedProps;
                    var color = arg.event.backgroundColor || '#3858e9';
                    var time  = props.start_time || arg.event.startStr.substring(11,16) || '';
                    var ampm  = '';
                    if ( time ) {
                        var h = parseInt( time.split(':')[0], 10 );
                        var m = time.split(':')[1];
                        ampm = ( h >= 12 ? (h===12?12:h-12) + ':' + m + ' pm' : (h===0?12:h) + ':' + m + ' am' );
                    }
                    var svcName = props.service_name || arg.event.title;
                    var el = document.createElement('div');
                    el.className = 'bpai-cal-event';
                    el.innerHTML =
                        '<span class="bpai-cal-event-dot" style="background:' + color + ';"></span>' +
                        '<span class="bpai-cal-event-text"><strong>' + ampm + '</strong>' + svcName + '</span>';
                    return { domNodes: [ el ] };
                },

                // Hover tooltip
                eventMouseEnter: function ( info ) {
                    clearTimeout( ttTimer );
                    var p     = info.event.extendedProps;
                    var color = info.event.backgroundColor || '#3858e9';
                    var time  = ( p.start_time || '' ) + ( p.end_time ? ' – ' + p.end_time : '' );
                    var mins  = 0;
                    if ( p.start_time && p.end_time ) {
                        var s = p.start_time.split(':'), e = p.end_time.split(':');
                        mins  = ( parseInt(e[0],10)*60 + parseInt(e[1],10) ) - ( parseInt(s[0],10)*60 + parseInt(s[1],10) );
                    }
                    var durStr = mins >= 60 ? Math.floor(mins/60) + 'h' + (mins%60?(' '+mins%60+'min'):'') : (mins ? mins+'min' : '');
                    tooltip.innerHTML =
                        '<div class="bpai-tt-title"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:' + color + ';margin-right:6px;"></span>' + ( p.service_name || '' ) + ( durStr ? ' <small style="color:#8494b4;font-weight:400;">(' + durStr + ')</small>' : '' ) + '</div>' +
                        ( time ? '<div class="bpai-tt-row"><span class="bpai-tt-icon">🕐</span>' + time + '</div>' : '' ) +
                        ( p.customer_name ? '<div class="bpai-tt-row"><span class="bpai-tt-icon">👤</span>' + p.customer_name + '</div>' : '' ) +
                        ( p.staff_name ? '<div class="bpai-tt-row"><span class="bpai-tt-icon">📋</span>' + p.staff_name + '</div>' : '' );

                    var rect = info.el.getBoundingClientRect();
                    tooltip.style.left = ( rect.left + window.scrollX + rect.width / 2 - 130 ) + 'px';
                    tooltip.style.top  = ( rect.bottom + window.scrollY + 6 ) + 'px';
                    tooltip.style.display = 'block';
                    setTimeout( function(){ tooltip.style.opacity = '1'; }, 10 );
                },

                eventMouseLeave: function () {
                    ttTimer = setTimeout( function () {
                        tooltip.style.opacity = '0';
                        setTimeout( function(){ tooltip.style.display = 'none'; }, 120 );
                    }, 80 );
                },

                // Click → slide panel
                eventClick: function ( info ) {
                    info.jsEvent.preventDefault();
                    tooltip.style.opacity = '0';
                    tooltip.style.display = 'none';
                    bpai.openCalendarPanel( info.event.extendedProps.booking_id );
                },

                // Click on empty day cell → show available slots
                dateClick: function ( info ) {
                    bpai.showCalendarDaySlots( info.dateStr );
                },

                // Drag to reschedule
                eventDrop: function ( info ) {
                    var booking_id = info.event.extendedProps.booking_id;
                    var new_date   = info.event.startStr.substring( 0, 10 );
                    var new_time   = info.event.startStr.substring( 11, 16 );
                    bpai.ajax( 'bpai_reschedule_booking', { booking_id: booking_id, new_date: new_date, new_time: new_time },
                        function ( res ) { bpai.toast( res.message, 'success' ); },
                        function ( msg ) { bpai.toast( msg, 'error' ); info.revert(); }
                    );
                },
            } );

            calendar.render();

            // ── Custom toolbar buttons ──
            function updateTitle() {
                var d   = calendar.getDate();
                var v   = calendar.view.type;
                var mo  = [ 'January','February','March','April','May','June','July','August','September','October','November','December' ];
                var lbl = v === 'dayGridMonth' ? mo[ d.getMonth() ] + ' ' + d.getFullYear()
                        : v === 'timeGridWeek' ? 'Week of ' + mo[ d.getMonth() ] + ' ' + d.getDate() + ', ' + d.getFullYear()
                        : mo[ d.getMonth() ] + ' ' + d.getDate() + ', ' + d.getFullYear();
                $( '#bpai-cal-title' ).text( lbl );
            }
            updateTitle();

            $( '#bpai-cal-today-btn' ).on( 'click', function () { calendar.today(); updateTitle(); } );
            $( '#bpai-cal-prev' ).on( 'click', function ()      { calendar.prev();  updateTitle(); } );
            $( '#bpai-cal-next' ).on( 'click', function ()      { calendar.next();  updateTitle(); } );
            $( '#bpai-cal-view-select' ).on( 'change', function () {
                calendar.changeView( $( this ).val() ); updateTitle();
            } );

            // Filter panel toggle
            $( '#bpai-cal-filter-btn' ).on( 'click', function (e) {
                e.stopPropagation();
                $( '#bpai-cal-filter-panel' ).toggle();
            } );
            $( document ).on( 'click', function (e) {
                if ( ! $( e.target ).closest( '#bpai-cal-filter-panel, #bpai-cal-filter-btn' ).length ) {
                    $( '#bpai-cal-filter-panel' ).hide();
                }
            } );

            // Filters
            $( '#bpai-cal-staff-filter, #bpai-cal-service-filter' ).on( 'change', function () {
                var staffId   = $( '#bpai-cal-staff-filter' ).val();
                var serviceId = $( '#bpai-cal-service-filter' ).val();
                var filtered  = allEvents.filter( function ( ev ) {
                    var p = ev.extendedProps || {};
                    return ( ! staffId   || String( p.staff_id   || '' ) === staffId   )
                        && ( ! serviceId || String( p.service_id || '' ) === serviceId );
                } );
                calendar.removeAllEvents();
                calendar.addEventSource( filtered );
            } );

            // Close panel
            $( '#bpai-cal-panel-close, #bpai-cal-panel-overlay' ).on( 'click', function () {
                $( '#bpai-cal-panel' ).removeClass( 'is-open' );
                $( '#bpai-cal-panel-overlay' ).removeClass( 'is-open' );
            } );
        },

        // ----------------------------------------------------------------
        // Calendar detail panel
        // ----------------------------------------------------------------
        openCalendarPanel: function ( bookingId ) {
            var $panel  = $( '#bpai-cal-panel' );
            var $body   = $( '#bpai-cal-panel-body' );
            var $overlay = $( '#bpai-cal-panel-overlay' );

            $body.addClass('loading').html('<div class="bpai-panel-spinner"></div>');
            $panel.addClass('is-open');
            $overlay.addClass('is-open');

            $.post( bpaiAdmin.ajaxUrl, {
                action     : 'bpai_get_booking_detail',
                nonce      : bpaiAdmin.nonce,
                booking_id : bookingId,
            }, function ( res ) {
                $body.removeClass('loading');
                if ( ! res.success ) { $body.html('<p style="padding:20px;color:#c00;">' + res.data.message + '</p>'); return; }

                var b        = res.data.booking;
                var c        = res.data.customer || {};
                var dur      = res.data.service_duration || 0;
                var svcColor = res.data.service_color || '#3858e9';
                var currency = res.data.currency || '$';
                var adminUrl = bpaiAdmin.ajaxUrl.replace('admin-ajax.php','admin.php');

                // Format time
                function fmt12( t ) {
                    if ( ! t ) return '';
                    var p = t.split(':'), h = parseInt(p[0],10), m = p[1];
                    return ( h%12||12 ) + ':' + m + ( h >= 12 ? ' pm' : ' am' );
                }
                var timeRange = fmt12( b.start_time ) + ( b.end_time ? ' - ' + fmt12( b.end_time ) : '' );
                var durStr    = dur >= 60 ? ( Math.floor(dur/60) + 'h' + (dur%60 ? dur%60+'min':'') ) : ( dur ? dur+'min' : '' );
                var dateStr   = '';
                if ( b.booking_date ) {
                    var dp = b.booking_date.split('-');
                    var mo = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                    dateStr = mo[parseInt(dp[1],10)-1] + ' ' + parseInt(dp[2],10) + ', ' + dp[0];
                }

                // Status style
                var statusMap = { confirmed:'Approved', pending:'Pending', cancelled:'Cancelled', completed:'Completed' };
                var statusLabel = statusMap[ b.status ] || b.status;
                var statusCls   = 'status-' + b.status;

                // Payment status style
                var payColors  = { paid:'#27ae60', unpaid:'#f39c12', pending:'#f39c12', failed:'#e74c3c', refunded:'#8494b4' };
                var payIcons   = { paid:'✅', unpaid:'🔄', pending:'🔄', failed:'❌', refunded:'↩️' };
                var payColor   = payColors[ b.payment_status ] || '#8494b4';

                // Build HTML
                var html = '';

                // ── Service hero ──
                html += '<div class="bpai-panel-hero">';
                html += '<div class="bpai-panel-hero-id">ID: ' + b.id + '</div>';
                html += '<div class="bpai-panel-svc-icon" style="background:' + svcColor + '22;">';
                html += '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="' + svcColor + '" stroke-width="1.5"><rect x="3" y="4" width="18" height="17" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="16" y1="2" x2="16" y2="6"/></svg>';
                html += '<span class="bpai-panel-svc-dot" style="background:' + svcColor + ';"></span>';
                html += '</div>';
                html += '<div class="bpai-panel-svc-name">' + ( b.service_name || '—' ) + '</div>';
                html += '<div class="bpai-panel-meta">';
                if ( dateStr )  html += '<span class="bpai-panel-meta-item">📅 ' + dateStr + '</span>';
                if ( timeRange) html += '<span class="bpai-panel-meta-item">🕐 ' + timeRange + '</span>';
                if ( durStr )   html += '<span class="bpai-panel-meta-item">⏱ ' + durStr + '</span>';
                if ( b.staff_name ) html += '<span class="bpai-panel-meta-item">👨‍⚕️ ' + b.staff_name + '</span>';
                html += '</div>';
                html += '</div>';

                // ── Note ──
                html += '<div class="bpai-panel-section">';
                html += '<div class="bpai-panel-note-row"><span style="display:flex;align-items:center;gap:8px;">💬 ' + ( b.notes || 'Note' ) + '</span><span>+</span></div>';
                html += '</div>';

                // ── Actions ──
                html += '<div class="bpai-panel-section">';
                html += '<div class="bpai-panel-actions">';
                html += '<button class="bpai-panel-edit-btn" onclick="window.location.href=\'' + adminUrl + '?page=bpai-bookings&booking_id=' + b.id + '\'">' + '✏️ Edit appointment' + '</button>';
                html += '<button class="bpai-panel-status-btn ' + statusCls + '" id="bpai-panel-status-toggle">✓ ' + statusLabel + ' ⌄</button>';
                html += '</div>';
                // Status dropdown
                html += '<div id="bpai-panel-status-dropdown" style="display:none;margin-top:8px;background:#fff;border:1px solid #e8ecf0;border-radius:8px;overflow:hidden;">';
                var statuses = {confirmed:'Approved', pending:'Pending', completed:'Completed', cancelled:'Cancelled'};
                for ( var st in statuses ) {
                    if ( statuses.hasOwnProperty(st) ) {
                        html += '<div class="bpai-panel-status-option" data-status="' + st + '" data-booking-id="' + b.id + '" style="padding:10px 14px;cursor:pointer;font-size:13px;' + ( b.status === st ? 'background:#f0f4ff;font-weight:600;' : '' ) + '">' + statuses[st] + '</div>';
                    }
                }
                html += '</div>';
                html += '</div>';

                // ── Customer ──
                html += '<div class="bpai-panel-customer">';
                html += '<div class="bpai-panel-cust-head"><span class="bpai-panel-cust-name">' + b.customer_name + '</span>' + ( c.id ? '<span class="bpai-panel-cust-id">ID: ' + c.id + '</span>' : '' ) + '</div>';
                html += '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">';
                if ( b.customer_phone ) html += '<span class="bpai-panel-badge">📞 ' + b.customer_phone + '</span>';
                if ( b.customer_email ) html += '<span class="bpai-panel-badge">✉️ ' + b.customer_email + '</span>';
                html += '</div>';
                if ( c.date_of_birth || c.tags ) {
                    html += '<div class="bpai-panel-cust-grid">';
                    if ( c.date_of_birth ) html += '<div class="bpai-panel-cust-field"><label>Date of birth</label><span>' + c.date_of_birth + '</span></div>';
                    if ( c.tags ) html += '<div class="bpai-panel-cust-field"><label>Tags</label><span>' + c.tags + '</span></div>';
                    if ( c.city ) html += '<div class="bpai-panel-cust-field"><label>City</label><span>' + c.city + '</span></div>';
                    html += '</div>';
                }
                html += '<div class="bpai-panel-note-row" style="margin-top:10px;"><span style="display:flex;align-items:center;gap:8px;">💬 ' + ( c.notes || 'Note' ) + '</span><span>+</span></div>';
                html += '<div style="margin-top:12px;">';
                html += '<button class="bpai-panel-edit-btn" onclick="window.location.href=\'' + adminUrl + '?page=bpai-customers\'">' + '✏️ Edit customer' + '</button>';
                html += '</div></div>';

                // ── Total people ──
                html += '<div class="bpai-panel-summary-row"><strong style="display:flex;align-items:center;gap:6px;">👥 Total people</strong><span style="background:#e8ecff;color:#2f3ec8;border-radius:20px;padding:2px 12px;font-weight:700;">1</span></div>';

                // ── Payments ──
                html += '<div class="bpai-panel-section">';
                html += '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">';
                html += '<strong style="display:flex;align-items:center;gap:6px;">🛒 Payments</strong>';
                html += '<span class="bpai-panel-pay-amount">🛒 ' + currency + parseFloat(b.total_price||0).toFixed(2) + '</span>';
                html += '</div>';
                html += '<div class="bpai-panel-pay-row"><span>Status</span><span style="color:' + payColor + ';font-weight:600;">' + ( payIcons[b.payment_status]||'' ) + ' ' + (b.payment_status||'—') + '</span></div>';
                html += '<div class="bpai-panel-pay-row"><span>Payment method</span><span>🖥 ' + ( b.payment_method || '—' ) + '</span></div>';
                html += '</div>';

                $body.html( html );

                // Status toggle
                $( '#bpai-panel-status-toggle' ).on( 'click', function(e) {
                    e.stopPropagation();
                    $( '#bpai-panel-status-dropdown' ).toggle();
                } );
                $( '.bpai-panel-status-option' ).on( 'click', function() {
                    var newStatus = $( this ).data('status');
                    var bid       = $( this ).data('booking-id');
                    bpai.ajax( 'bpai_update_booking_status', { booking_id: bid, status: newStatus }, function(r) {
                        bpai.toast( r.message, 'success' );
                        bpai.openCalendarPanel( bid );
                    } );
                } );
                $( document ).on( 'click.statuspanel', function() { $( '#bpai-panel-status-dropdown' ).hide(); } );

            } );
        },

        // ----------------------------------------------------------------
        // Calendar: available slots for a day
        // ----------------------------------------------------------------
        showCalendarDaySlots: function ( dateStr ) {
            var $panel   = $( '#bpai-cal-panel' );
            var $body    = $( '#bpai-cal-panel-body' );
            var $overlay = $( '#bpai-cal-panel-overlay' );
            var staffId  = $( '#bpai-cal-staff-filter' ).val()   || 0;
            var svcId    = $( '#bpai-cal-service-filter' ).val()  || 0;

            $body.addClass('loading').html('<div class="bpai-panel-spinner"></div>');
            $panel.addClass('is-open');
            $overlay.addClass('is-open');

            // Format display date
            var dp = dateStr.split('-');
            var mo = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            var dateDisp = mo[ parseInt(dp[1],10)-1 ] + ' ' + parseInt(dp[2],10) + ', ' + dp[0];

            $.post( bpaiAdmin.ajaxUrl, {
                action     : 'bpai_admin_get_day_slots',
                nonce      : bpaiAdmin.nonce,
                date       : dateStr,
                staff_id   : staffId,
                service_id : svcId,
            }, function ( res ) {
                $body.removeClass('loading');
                if ( ! res.success ) {
                    $body.html('<p style="padding:20px;color:#999;">No available slots for this day.</p>');
                    return;
                }

                var adminUrl = bpaiAdmin.ajaxUrl.replace('admin-ajax.php','admin.php');
                var html = '<div style="padding:20px;">';
                html += '<div style="font-size:16px;font-weight:700;color:#1a2340;margin-bottom:6px;">📅 ' + dateDisp + '</div>';
                html += '<div style="font-size:13px;color:#8494b4;margin-bottom:18px;">' + ( res.data.total + ' available slot' + (res.data.total!==1?'s':'') ) + '</div>';

                if ( ! res.data.groups || ! res.data.groups.length ) {
                    html += '<p style="color:#999;font-size:13px;">No available slots.</p>';
                } else {
                    $.each( res.data.groups, function( i, g ) {
                        html += '<div style="margin-bottom:18px;">';
                        html += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">';
                        if ( g.photo ) {
                            html += '<img src="' + g.photo + '" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">';
                        } else {
                            html += '<span style="width:32px;height:32px;border-radius:50%;background:#e8ecff;color:#2f3ec8;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;">' + g.staff_name.charAt(0) + '</span>';
                        }
                        html += '<div><strong style="font-size:13px;color:#1a2340;">' + g.staff_name + '</strong>';
                        if ( g.service_name ) html += '<div style="font-size:11px;color:#8494b4;">' + g.service_name + '</div>';
                        html += '</div></div>';
                        html += '<div style="display:flex;flex-wrap:wrap;gap:8px;">';
                        $.each( g.slots, function( j, slot ) {
                            var link = adminUrl + '?page=bpai-create-booking&date=' + dateStr + '&staff_id=' + g.staff_id + '&service_id=' + g.service_id + '&time=' + slot.start;
                            html += '<a href="' + link + '" style="background:#f0f4ff;color:#2f3ec8;border:1px solid #c7d2fe;border-radius:6px;padding:5px 12px;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;">' + slot.start.substr(0,5) + '</a>';
                        } );
                        html += '</div></div>';
                    } );
                }

                html += '<div style="margin-top:18px;">';
                html += '<a href="' + adminUrl + '?page=bpai-create-booking&date=' + dateStr + '" class="button button-primary" style="font-size:13px;">+ Book Appointment</a>';
                html += '</div></div>';

                $body.html( html );
            } );
        },

        // Old modal — kept as no-op so nothing breaks
        showCalendarModal: function () {},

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
                        borderColor     : '#3858e9',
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
