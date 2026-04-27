/* =============================================================================
   WP Booking Pro — Public Booking Form JavaScript
   Version: 1.0.0
   ============================================================================= */
/* global jQuery, bpaiPublic, flatpickr */

( function ( $ ) {
    'use strict';

    var WPBPBooking = {

        /* ----------------------------------------------------------------
         * State
         * -------------------------------------------------------------- */
        currentStep      : 1,
        selectedService  : null,   // { id, name, duration, price }
        selectedStaff    : 0,      // 0 = Any
        selectedDate     : '',
        selectedSlot     : null,   // { start_time, end_time }
        couponCode       : '',
        discountAmount   : 0,
        finalPrice       : 0,
        bookingResult    : null,   // server response after booking creation
        flatpickrInstance: null,
        availableDates   : [],
        stripeInstance   : null,   // Stripe.js instance
        stripeCard       : null,   // Stripe card element

        /* ----------------------------------------------------------------
         * Bootstrap
         * -------------------------------------------------------------- */
        init: function () {
            if ( ! $( '#bpai-booking-form' ).length ) return;
            WPBPBooking.bindServiceSelection();
            WPBPBooking.bindStaffSelection();
            WPBPBooking.bindNavigationButtons();
            WPBPBooking.bindPaymentMethodToggle();
            WPBPBooking.bindCoupon();
            WPBPBooking.bindSubmit();
            WPBPBooking.bindBookAnother();
            WPBPBooking.bindCancelBooking();
        },

        /* ----------------------------------------------------------------
         * Step management
         * -------------------------------------------------------------- */
        showStep: function ( n ) {
            $( '.bpai-form-step' ).removeClass( 'active' );
            $( '.bpai-form-step[data-step="' + n + '"]' ).addClass( 'active' );

            // Update step indicator
            $( '.bpai-step' ).each( function () {
                var stepNum = parseInt( $( this ).data( 'step' ), 10 );
                $( this ).removeClass( 'active completed' );
                if ( stepNum === n ) {
                    $( this ).addClass( 'active' );
                } else if ( stepNum < n ) {
                    $( this ).addClass( 'completed' );
                }
            } );

            // Update connector lines
            $( '.bpai-step-line' ).removeClass( 'completed' );
            $( '.bpai-step-line' ).each( function ( index ) {
                if ( index < n - 1 ) {
                    $( this ).addClass( 'completed' );
                }
            } );

            WPBPBooking.currentStep = n;

            // Scroll to top of form
            var $form = $( '#bpai-booking-form' );
            if ( $form.length ) {
                $( 'html, body' ).animate( { scrollTop: $form.offset().top - 30 }, 300 );
            }
        },

        /* ----------------------------------------------------------------
         * Loading overlay
         * -------------------------------------------------------------- */
        showLoading: function () {
            if ( ! $( '#bpai-booking-form .bpai-loading-overlay' ).length ) {
                $( '#bpai-booking-form' ).append(
                    '<div class="bpai-loading-overlay"><div class="bpai-spinner"></div></div>'
                );
            }
        },

        hideLoading: function () {
            $( '#bpai-booking-form .bpai-loading-overlay' ).remove();
        },

        /* ----------------------------------------------------------------
         * Error / notice display
         * -------------------------------------------------------------- */
        showError: function ( msg ) {
            var $notice = $( '#bpai-notice' );
            $notice.removeClass( 'bpai-notice-success bpai-notice-info' )
                   .addClass( 'bpai-notice-error' )
                   .html( msg )
                   .show();
        },

        showSuccess: function ( msg ) {
            var $notice = $( '#bpai-notice' );
            $notice.removeClass( 'bpai-notice-error bpai-notice-info' )
                   .addClass( 'bpai-notice-success' )
                   .html( msg )
                   .show();
        },

        hideNotice: function () {
            $( '#bpai-notice' ).hide().html( '' );
        },

        /* ----------------------------------------------------------------
         * AJAX helper
         * -------------------------------------------------------------- */
        ajax: function ( action, data, successCb, errorCb ) {
            var payload = $.extend( {
                action : action,
                nonce  : bpaiPublic.nonce,
            }, data );

            $.post( bpaiPublic.ajaxUrl, payload )
                .done( function ( res ) {
                    if ( res.success ) {
                        if ( typeof successCb === 'function' ) successCb( res.data );
                    } else {
                        var msg = ( res.data && res.data.message )
                            ? res.data.message
                            : bpaiPublic.i18n.error || 'An error occurred.';
                        if ( typeof errorCb === 'function' ) errorCb( msg );
                    }
                } )
                .fail( function () {
                    var msg = bpaiPublic.i18n.error || 'An error occurred.';
                    if ( typeof errorCb === 'function' ) errorCb( msg );
                } );
        },

        /* ----------------------------------------------------------------
         * Helpers
         * -------------------------------------------------------------- */
        formatCurrency: function ( amount ) {
            var symbol = bpaiPublic.currencySymbol || '$';
            return symbol + parseFloat( amount ).toFixed( 2 );
        },

        formatTime: function ( timeStr ) {
            if ( ! timeStr ) return '';
            var parts = timeStr.split( ':' );
            if ( parts.length < 2 ) return timeStr;

            if ( bpaiPublic.timeFormat && bpaiPublic.timeFormat.indexOf( 'A' ) !== -1 ) {
                var h = parseInt( parts[0], 10 );
                var m = parts[1];
                var ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12;
                if ( h === 0 ) h = 12;
                return h + ':' + m + ' ' + ampm;
            }
            return parts[0] + ':' + parts[1];
        },

        /* ----------------------------------------------------------------
         * STEP 1 — Service Selection
         * -------------------------------------------------------------- */
        bindServiceSelection: function () {
            // Click anywhere on card or Select button
            $( document ).on( 'click', '.bpai-service-card, .bpai-select-service', function ( e ) {
                e.stopPropagation();
                var $card = $( this ).hasClass( 'bpai-service-card' )
                    ? $( this )
                    : $( this ).closest( '.bpai-service-card' );

                var serviceId   = parseInt( $card.data( 'service-id' ), 10 );
                var serviceName = $card.data( 'service-name' );
                var duration    = parseInt( $card.data( 'service-duration' ), 10 );
                var price       = parseFloat( $card.data( 'service-price' ) );

                WPBPBooking.selectService( serviceId, serviceName, duration, price );
            } );

            // Service search filter
            $( '#bpai-service-search' ).on( 'input', function () {
                var term = $( this ).val().toLowerCase();
                $( '.bpai-service-card' ).each( function () {
                    var name = $( this ).data( 'service-name' ).toLowerCase();
                    $( this ).toggle( name.indexOf( term ) !== -1 );
                } );
            } );
        },

        selectService: function ( id, name, duration, price ) {
            WPBPBooking.selectedService = { id: id, name: name, duration: duration, price: price };
            WPBPBooking.finalPrice      = price;
            WPBPBooking.discountAmount  = 0;
            WPBPBooking.couponCode      = '';

            $( '.bpai-service-card' ).removeClass( 'selected' );
            $( '.bpai-service-card[data-service-id="' + id + '"]' ).addClass( 'selected' );

            // Fetch staff for this service
            WPBPBooking.loadStaffForService( id );

            // Reset downstream state
            WPBPBooking.selectedStaff = 0;
            WPBPBooking.selectedDate  = '';
            WPBPBooking.selectedSlot  = null;

            // Reset date picker
            if ( WPBPBooking.flatpickrInstance ) {
                WPBPBooking.flatpickrInstance.clear();
                WPBPBooking.flatpickrInstance.destroy();
                WPBPBooking.flatpickrInstance = null;
            }

            $( '#bpai-slots-container' ).hide();
            $( '#bpai-slots-grid' ).html( '' );
            WPBPBooking.hideNotice();
            WPBPBooking.showStep( 2 );
        },

        /* ----------------------------------------------------------------
         * STEP 2 — Staff loading
         * -------------------------------------------------------------- */
        loadStaffForService: function ( serviceId ) {
            var $grid = $( '#bpai-staff-grid' );

            // Keep "Any Staff" card, remove previously loaded staff
            $grid.find( '.bpai-staff-card:not([data-staff-id="0"])' ).remove();

            WPBPBooking.ajax(
                'bpai_get_staff_by_service',
                { service_id: serviceId },
                function ( data ) {
                    var staff = data.staff || [];
                    staff.forEach( function ( s ) {
                        var avatar = s.photo
                            ? '<img src="' + s.photo + '" alt="' + s.name + '">'
                            : '<svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';

                        var $card = $(
                            '<div class="bpai-staff-card" data-staff-id="' + s.id + '">' +
                            '<div class="bpai-staff-avatar">' + avatar + '</div>' +
                            '<span>' + s.name + '</span>' +
                            '</div>'
                        );
                        $grid.append( $card );
                    } );

                    // Init calendar after staff cards ready
                    WPBPBooking.initCalendar();
                },
                function () {
                    WPBPBooking.initCalendar();
                }
            );
        },

        /* ----------------------------------------------------------------
         * STEP 2 — Staff Selection
         * -------------------------------------------------------------- */
        bindStaffSelection: function () {
            $( document ).on( 'click', '#bpai-staff-grid .bpai-staff-card', function () {
                $( '#bpai-staff-grid .bpai-staff-card' ).removeClass( 'selected' );
                $( this ).addClass( 'selected' );
                WPBPBooking.selectedStaff = parseInt( $( this ).data( 'staff-id' ), 10 );

                // Refresh available dates
                WPBPBooking.selectedDate = '';
                WPBPBooking.selectedSlot = null;
                $( '#bpai-slots-container' ).hide();
                $( '#bpai-slots-grid' ).html( '' );

                if ( WPBPBooking.flatpickrInstance ) {
                    var currentDate = WPBPBooking.flatpickrInstance.currentMonth;
                    var currentYear = WPBPBooking.flatpickrInstance.currentYear;
                    WPBPBooking.flatpickrInstance.clear();
                    WPBPBooking.fetchAvailableDates(
                        currentMonth + 1,
                        currentYear,
                        WPBPBooking.flatpickrInstance
                    );
                }
            } );
        },

        /* ----------------------------------------------------------------
         * STEP 2 — Date Picker (Flatpickr)
         * -------------------------------------------------------------- */
        initCalendar: function () {
            var $input = $( '#bpai-date-picker' );
            if ( ! $input.length ) return;
            if ( typeof flatpickr === 'undefined' ) return;

            if ( WPBPBooking.flatpickrInstance ) {
                WPBPBooking.flatpickrInstance.destroy();
            }

            var today    = new Date();
            var minDate  = new Date( today.getTime() );
            var maxDate  = new Date( today.getTime() + ( 60 * 24 * 60 * 60 * 1000 ) );

            WPBPBooking.flatpickrInstance = flatpickr( $input[0], {
                dateFormat     : 'Y-m-d',
                minDate        : 'today',
                maxDate        : maxDate,
                disableMobile  : false,
                onReady        : function ( selectedDates, dateStr, fp ) {
                    WPBPBooking.fetchAvailableDates(
                        fp.currentMonth + 1,
                        fp.currentYear,
                        fp
                    );
                },
                onMonthChange  : function ( selectedDates, dateStr, fp ) {
                    WPBPBooking.fetchAvailableDates(
                        fp.currentMonth + 1,
                        fp.currentYear,
                        fp
                    );
                },
                onDayCreate    : function ( dObj, dStr, fp, dayElem ) {
                    var dateStr = flatpickr.formatDate( dayElem.dateObj, 'Y-m-d' );
                    if ( WPBPBooking.availableDates.indexOf( dateStr ) !== -1 ) {
                        dayElem.classList.add( 'bpai-available' );
                    }
                },
                onChange       : function ( selectedDates, dateStr ) {
                    if ( dateStr ) {
                        WPBPBooking.selectedDate = dateStr;
                        WPBPBooking.selectedSlot = null;
                        WPBPBooking.fetchTimeSlots( dateStr );
                    }
                },
            } );
        },

        fetchAvailableDates: function ( month, year, fp ) {
            if ( ! WPBPBooking.selectedService ) return;

            WPBPBooking.ajax(
                'bpai_get_available_dates',
                {
                    service_id : WPBPBooking.selectedService.id,
                    staff_id   : WPBPBooking.selectedStaff,
                    month      : month,
                    year       : year,
                },
                function ( data ) {
                    WPBPBooking.availableDates = data.available_dates || [];
                    // Re-render calendar days to apply .bpai-available class
                    if ( fp && fp.redraw ) {
                        fp.redraw();
                    }
                }
            );
        },

        /* ----------------------------------------------------------------
         * STEP 2 — Time Slots
         * -------------------------------------------------------------- */
        fetchTimeSlots: function ( date ) {
            if ( ! WPBPBooking.selectedService ) return;

            var $container = $( '#bpai-slots-container' );
            var $grid      = $( '#bpai-slots-grid' );

            $grid.html( '<div class="bpai-no-slots">' + bpaiPublic.i18n.loadingSlots + '</div>' );
            $container.show();

            WPBPBooking.ajax(
                'bpai_get_available_slots',
                {
                    service_id : WPBPBooking.selectedService.id,
                    staff_id   : WPBPBooking.selectedStaff,
                    date       : date,
                },
                function ( data ) {
                    WPBPBooking.renderTimeSlots( data.slots || [] );
                },
                function ( msg ) {
                    $grid.html( '<div class="bpai-no-slots">' + msg + '</div>' );
                }
            );
        },

        renderTimeSlots: function ( slots ) {
            var $grid = $( '#bpai-slots-grid' );
            $grid.html( '' );

            if ( ! slots || slots.length === 0 ) {
                $grid.html( '<div class="bpai-no-slots">' + bpaiPublic.i18n.noSlotsAvailable + '</div>' );
                return;
            }

            slots.forEach( function ( slot ) {
                var available  = slot.available;
                var extraClass = available ? '' : ' bpai-slot-taken';
                var disabled   = available ? '' : ' disabled';
                var label      = WPBPBooking.formatTime( slot.start_time );

                var $btn = $(
                    '<button type="button" class="bpai-time-slot' + extraClass + '"' + disabled + ' ' +
                    'data-start="' + slot.start_time + '" data-end="' + slot.end_time + '">' +
                    label +
                    '</button>'
                );
                $grid.append( $btn );
            } );
        },

        /* ----------------------------------------------------------------
         * STEP 2 — Slot Click
         * -------------------------------------------------------------- */
        bindNavigationButtons: function () {
            // Time slot selection
            $( document ).on( 'click', '.bpai-time-slot:not(.bpai-slot-taken)', function () {
                $( '.bpai-time-slot' ).removeClass( 'selected' );
                $( this ).addClass( 'selected' );
                WPBPBooking.selectedSlot = {
                    start_time : $( this ).data( 'start' ),
                    end_time   : $( this ).data( 'end' ),
                };
            } );

            // Back buttons
            $( document ).on( 'click', '.bpai-btn-back', function () {
                var target = parseInt( $( this ).data( 'target' ), 10 );
                WPBPBooking.hideNotice();
                WPBPBooking.showStep( target );
            } );

            // Next buttons
            $( document ).on( 'click', '.bpai-btn-next', function () {
                var target = parseInt( $( this ).data( 'target' ), 10 );
                WPBPBooking.hideNotice();

                if ( target === 3 ) {
                    // Validate step 2
                    if ( ! WPBPBooking.selectedDate ) {
                        WPBPBooking.showError( bpaiPublic.i18n.selectDate );
                        return;
                    }
                    if ( ! WPBPBooking.selectedSlot ) {
                        WPBPBooking.showError( bpaiPublic.i18n.selectTime );
                        return;
                    }
                    WPBPBooking.updateSummary();
                }

                if ( target === 4 ) {
                    // Validate step 3
                    var name  = $.trim( $( '#bpai-customer-name' ).val() );
                    var email = $.trim( $( '#bpai-customer-email' ).val() );

                    if ( ! name ) {
                        $( '#bpai-customer-name' ).addClass( 'error' ).focus();
                        WPBPBooking.showError( bpaiPublic.i18n.enterName );
                        return;
                    }
                    if ( ! email || ! WPBPBooking.isValidEmail( email ) ) {
                        $( '#bpai-customer-email' ).addClass( 'error' ).focus();
                        WPBPBooking.showError( bpaiPublic.i18n.enterEmail );
                        return;
                    }

                    $( '#bpai-customer-name, #bpai-customer-email' ).removeClass( 'error' );
                    WPBPBooking.updateBookingSummaryBox();
                }

                WPBPBooking.showStep( target );
            } );

            // Remove error class on input
            $( document ).on( 'input', '.bpai-input.error', function () {
                $( this ).removeClass( 'error' );
            } );
        },

        isValidEmail: function ( email ) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );
        },

        /* ----------------------------------------------------------------
         * STEP 3 — Summary updates
         * -------------------------------------------------------------- */
        updateSummary: function () {
            var price    = WPBPBooking.selectedService ? parseFloat( WPBPBooking.selectedService.price ) : 0;
            var discount = WPBPBooking.discountAmount || 0;
            var total    = Math.max( 0, price - discount );

            WPBPBooking.finalPrice = total;

            $( '#bpai-summary-base' ).text( WPBPBooking.formatCurrency( price ) );

            if ( discount > 0 ) {
                $( '#bpai-discount-row' ).show();
                $( '#bpai-summary-discount' ).text( '−' + WPBPBooking.formatCurrency( discount ) );
            } else {
                $( '#bpai-discount-row' ).hide();
            }

            $( '#bpai-summary-total' ).text( WPBPBooking.formatCurrency( total ) );
        },

        /* ----------------------------------------------------------------
         * STEP 3 — Coupon
         * -------------------------------------------------------------- */
        bindCoupon: function () {
            $( document ).on( 'click', '#bpai-apply-coupon', function () {
                var code  = $.trim( $( '#bpai-coupon-code' ).val() ).toUpperCase();
                var $msg  = $( '#bpai-coupon-msg' );
                var price = WPBPBooking.selectedService ? parseFloat( WPBPBooking.selectedService.price ) : 0;

                if ( ! code ) return;

                $( '#bpai-apply-coupon' ).text( bpaiPublic.i18n.applying ).prop( 'disabled', true );

                WPBPBooking.ajax(
                    'bpai_apply_coupon',
                    { coupon_code: code, service_price: price },
                    function ( data ) {
                        $( '#bpai-apply-coupon' ).text( 'Apply' ).prop( 'disabled', false );
                        WPBPBooking.couponCode     = code;
                        WPBPBooking.discountAmount = parseFloat( data.discount );
                        WPBPBooking.finalPrice     = parseFloat( data.total );

                        $msg.removeClass( 'error' )
                            .addClass( 'success' )
                            .html( data.message )
                            .show();

                        WPBPBooking.updateSummary();
                    },
                    function ( msg ) {
                        $( '#bpai-apply-coupon' ).text( 'Apply' ).prop( 'disabled', false );
                        WPBPBooking.couponCode     = '';
                        WPBPBooking.discountAmount = 0;
                        WPBPBooking.updateSummary();

                        $msg.removeClass( 'success' )
                            .addClass( 'error' )
                            .html( msg )
                            .show();
                    }
                );
            } );

            // Clear error on coupon input change
            $( document ).on( 'input', '#bpai-coupon-code', function () {
                $( '#bpai-coupon-msg' ).hide().html( '' ).removeClass( 'success error' );
                WPBPBooking.couponCode     = '';
                WPBPBooking.discountAmount = 0;
                WPBPBooking.updateSummary();
            } );
        },

        /* ----------------------------------------------------------------
         * STEP 4 — Booking Summary Box
         * -------------------------------------------------------------- */
        updateBookingSummaryBox: function () {
            var $box = $( '#bpai-booking-summary-box' );
            if ( ! $box.length ) return;

            var s       = WPBPBooking.selectedService;
            var price   = s ? parseFloat( s.price ) : 0;
            var disc    = WPBPBooking.discountAmount;
            var total   = WPBPBooking.finalPrice;

            var staffName = $( '#bpai-staff-grid .bpai-staff-card.selected span' ).text() || 'Any';

            var html  = '<h4>Booking Summary</h4>';
            html += '<div class="bpai-summary-row"><span>Service</span><strong>' + ( s ? s.name : '—' ) + '</strong></div>';
            html += '<div class="bpai-summary-row"><span>Staff</span><strong>' + staffName + '</strong></div>';
            html += '<div class="bpai-summary-row"><span>Date</span><strong>' + ( WPBPBooking.selectedDate || '—' ) + '</strong></div>';
            html += '<div class="bpai-summary-row"><span>Time</span><strong>' + ( WPBPBooking.selectedSlot ? WPBPBooking.formatTime( WPBPBooking.selectedSlot.start_time ) + ' – ' + WPBPBooking.formatTime( WPBPBooking.selectedSlot.end_time ) : '—' ) + '</strong></div>';

            if ( disc > 0 ) {
                html += '<div class="bpai-summary-row"><span>Price</span><strong>' + WPBPBooking.formatCurrency( price ) + '</strong></div>';
                html += '<div class="bpai-summary-row"><span>Discount</span><strong style="color:#10b981;">−' + WPBPBooking.formatCurrency( disc ) + '</strong></div>';
            }

            html += '<div class="bpai-summary-row"><span>Total</span><strong>' + WPBPBooking.formatCurrency( total ) + '</strong></div>';

            $box.html( html );

            // Show/hide offline instructions based on selected payment
            WPBPBooking.handlePaymentMethodChange();
        },

        /* ----------------------------------------------------------------
         * STEP 4 — Payment method toggle (bound once in init)
         * -------------------------------------------------------------- */
        bindPaymentMethodToggle: function () {
            $( document ).on( 'change', 'input[name="bpai_payment_method"]', function () {
                var method = $( this ).val();

                // Cash instructions
                if ( method === 'cash' ) {
                    $( '#bpai-offline-instructions' ).show();
                } else {
                    $( '#bpai-offline-instructions' ).hide();
                }

                // Stripe card element
                if ( method === 'stripe' ) {
                    $( '#bpai-stripe-card-wrap' ).show();
                    WPBPBooking.mountStripeCard();
                } else {
                    $( '#bpai-stripe-card-wrap' ).hide();
                }
            } );
        },

        handlePaymentMethodChange: function () {
            // Trigger initial state based on selected radio
            var method = $( 'input[name="bpai_payment_method"]:checked' ).val() || 'cash';
            $( '#bpai-offline-instructions' ).toggle( method === 'cash' );
            $( '#bpai-stripe-card-wrap' ).toggle( method === 'stripe' );
            if ( method === 'stripe' ) {
                WPBPBooking.mountStripeCard();
            }
        },

        /* ----------------------------------------------------------------
         * Stripe — initialize and mount card element
         * -------------------------------------------------------------- */
        mountStripeCard: function () {
            if ( ! bpaiPublic.stripePublishableKey ) return;
            if ( typeof Stripe === 'undefined' ) return;

            // Create Stripe instance once
            if ( ! WPBPBooking.stripeInstance ) {
                WPBPBooking.stripeInstance = Stripe( bpaiPublic.stripePublishableKey );
            }

            // Mount card element once
            if ( ! WPBPBooking.stripeCard ) {
                var elements = WPBPBooking.stripeInstance.elements();
                WPBPBooking.stripeCard = elements.create( 'card', {
                    style: {
                        base: {
                            fontSize       : '16px',
                            color          : '#333',
                            fontFamily     : 'inherit',
                            '::placeholder': { color: '#aaa' },
                        },
                        invalid: { color: '#e74c3c' },
                    },
                } );
                WPBPBooking.stripeCard.mount( '#bpai-stripe-card-element' );

                WPBPBooking.stripeCard.on( 'change', function ( event ) {
                    var $err = $( '#bpai-stripe-card-errors' );
                    if ( event.error ) {
                        $err.text( event.error.message ).show();
                    } else {
                        $err.text( '' ).hide();
                    }
                } );
            }
        },

        /* ----------------------------------------------------------------
         * STEP 4 — Submit Booking
         * -------------------------------------------------------------- */
        bindSubmit: function () {
            $( document ).on( 'click', '#bpai-submit-booking', function () {
                WPBPBooking.hideNotice();

                // Terms check
                if ( $( '#bpai-terms-accept' ).length && ! $( '#bpai-terms-accept' ).is( ':checked' ) ) {
                    WPBPBooking.showError( bpaiPublic.i18n.acceptTerms );
                    return;
                }

                var paymentMethod = $( 'input[name="bpai_payment_method"]:checked' ).val() || 'cash';

                // Stripe: validate card element is mounted
                if ( paymentMethod === 'stripe' ) {
                    if ( typeof Stripe === 'undefined' || ! bpaiPublic.stripePublishableKey ) {
                        WPBPBooking.showError( bpaiPublic.i18n.stripeNotLoaded );
                        return;
                    }
                    if ( ! WPBPBooking.stripeCard ) {
                        WPBPBooking.showError( bpaiPublic.i18n.cardIncomplete );
                        return;
                    }
                }

                var $btn     = $( '#bpai-submit-booking' );
                var $spinner = $btn.find( '.bpai-btn-spinner' );

                $btn.prop( 'disabled', true );
                $spinner.show();

                var data = {
                    service_id     : WPBPBooking.selectedService ? WPBPBooking.selectedService.id : 0,
                    staff_id       : WPBPBooking.selectedStaff,
                    customer_name  : $.trim( $( '#bpai-customer-name' ).val() ),
                    customer_email : $.trim( $( '#bpai-customer-email' ).val() ),
                    customer_phone : $.trim( $( '#bpai-customer-phone' ).val() ),
                    booking_date   : WPBPBooking.selectedDate,
                    start_time     : WPBPBooking.selectedSlot ? WPBPBooking.selectedSlot.start_time : '',
                    payment_method : paymentMethod,
                    notes          : $.trim( $( '#bpai-notes' ).val() ),
                    coupon_code    : WPBPBooking.couponCode,
                };

                WPBPBooking.ajax(
                    'bpai_create_booking',
                    data,
                    function ( res ) {
                        WPBPBooking.bookingResult = res;

                        // PayPal — redirect to PayPal checkout
                        if ( res.redirect ) {
                            window.location.href = res.redirect;
                            return;
                        }

                        // Stripe — confirm card payment client-side
                        if ( res.client_secret && WPBPBooking.stripeInstance && WPBPBooking.stripeCard ) {
                            $btn.text( bpaiPublic.i18n.processingPayment ).prop( 'disabled', true );

                            WPBPBooking.stripeInstance.confirmCardPayment( res.client_secret, {
                                payment_method: { card: WPBPBooking.stripeCard },
                            } ).then( function ( result ) {
                                $btn.prop( 'disabled', false ).find( '.bpai-btn-spinner' ).hide();
                                $btn.html( '<span class="bpai-btn-spinner" style="display:none;"></span>' + ( bpaiPublic.i18n.confirmBooking || 'Confirm Booking' ) );

                                if ( result.error ) {
                                    WPBPBooking.showError( result.error.message );
                                } else if ( result.paymentIntent && result.paymentIntent.status === 'succeeded' ) {
                                    WPBPBooking.showConfirmation( res );
                                }
                            } );
                            return;
                        }

                        // Cash / other — show confirmation immediately
                        $btn.prop( 'disabled', false );
                        $spinner.hide();
                        WPBPBooking.showConfirmation( res );
                    },
                    function ( msg ) {
                        $btn.prop( 'disabled', false );
                        $spinner.hide();
                        WPBPBooking.showError( msg );
                    }
                );
            } );
        },

        /* ----------------------------------------------------------------
         * STEP 5 — Confirmation
         * -------------------------------------------------------------- */
        showConfirmation: function ( res ) {
            $( '#bpai-confirmation-ref' ).text( 'Reference: ' + res.booking_ref );

            var s       = WPBPBooking.selectedService;
            var details = '';
            details += '<div class="bpai-confirmation-detail-row"><span>Service</span><strong>' + ( s ? s.name : '—' ) + '</strong></div>';

            var staffName = $( '#bpai-staff-grid .bpai-staff-card.selected span' ).text() || 'Any';
            details += '<div class="bpai-confirmation-detail-row"><span>Staff</span><strong>' + staffName + '</strong></div>';
            details += '<div class="bpai-confirmation-detail-row"><span>Date</span><strong>' + ( WPBPBooking.selectedDate || '—' ) + '</strong></div>';

            if ( WPBPBooking.selectedSlot ) {
                details += '<div class="bpai-confirmation-detail-row"><span>Time</span><strong>' +
                    WPBPBooking.formatTime( WPBPBooking.selectedSlot.start_time ) + ' – ' +
                    WPBPBooking.formatTime( WPBPBooking.selectedSlot.end_time ) + '</strong></div>';
            }

            details += '<div class="bpai-confirmation-detail-row"><span>Total Paid</span><strong>' +
                WPBPBooking.formatCurrency( res.total_price ) + '</strong></div>';

            $( '#bpai-confirmation-details' ).html( details );

            // ICS link
            if ( res.ics_url ) {
                $( '#bpai-ics-download' ).attr( 'href', res.ics_url );
            } else {
                $( '#bpai-ics-download' ).hide();
            }

            WPBPBooking.showStep( 5 );
        },

        /* ----------------------------------------------------------------
         * Book Another
         * -------------------------------------------------------------- */
        bindBookAnother: function () {
            $( document ).on( 'click', '#bpai-book-another', function () {
                // Reset all state
                WPBPBooking.selectedService = null;
                WPBPBooking.selectedStaff   = 0;
                WPBPBooking.selectedDate    = '';
                WPBPBooking.selectedSlot    = null;
                WPBPBooking.couponCode      = '';
                WPBPBooking.discountAmount  = 0;
                WPBPBooking.finalPrice      = 0;
                WPBPBooking.bookingResult   = null;

                // Reset form fields
                $( '#bpai-customer-name, #bpai-customer-email, #bpai-customer-phone, #bpai-notes' ).val( '' );
                $( '#bpai-coupon-code' ).val( '' );
                $( '#bpai-coupon-msg' ).hide().html( '' );
                $( '#bpai-terms-accept' ).prop( 'checked', false );
                $( '.bpai-service-card' ).removeClass( 'selected' );
                $( '#bpai-staff-grid .bpai-staff-card' ).removeClass( 'selected' );
                $( '#bpai-staff-grid .bpai-staff-card[data-staff-id="0"]' ).addClass( 'selected' );
                $( '#bpai-slots-container' ).hide();
                $( '#bpai-slots-grid' ).html( '' );
                $( '#bpai-booking-summary-box' ).html( '' );
                $( '#bpai-summary-base, #bpai-summary-total' ).text( '—' );
                $( '#bpai-summary-discount' ).text( '' );
                $( '#bpai-discount-row' ).hide();

                if ( WPBPBooking.flatpickrInstance ) {
                    WPBPBooking.flatpickrInstance.clear();
                }

                // Destroy Stripe card so it re-mounts fresh next time
                if ( WPBPBooking.stripeCard ) {
                    WPBPBooking.stripeCard.unmount();
                    WPBPBooking.stripeCard = null;
                }
                $( '#bpai-stripe-card-wrap' ).hide();
                $( '#bpai-stripe-card-errors' ).text( '' ).hide();

                WPBPBooking.availableDates = [];
                WPBPBooking.hideNotice();
                WPBPBooking.showStep( 1 );
            } );
        },

        /* ----------------------------------------------------------------
         * My Bookings — Cancel
         * -------------------------------------------------------------- */
        bindCancelBooking: function () {
            $( document ).on( 'click', '.bpai-btn-cancel', function () {
                if ( ! confirm( 'Are you sure you want to cancel this booking?' ) ) return;

                var $btn       = $( this );
                var bookingId  = $btn.data( 'booking-id' );
                var email      = $btn.data( 'email' );

                $btn.prop( 'disabled', true ).text( 'Cancelling...' );

                WPBPBooking.ajax(
                    'bpai_cancel_booking',
                    { booking_id: bookingId, email: email },
                    function ( data ) {
                        $btn.closest( 'tr' ).find( '.bpai-status-badge' )
                            .removeClass()
                            .addClass( 'bpai-status-badge bpai-status-cancelled' )
                            .text( 'Cancelled' );
                        $btn.closest( 'td' ).html( '<span style="color:#999;font-size:12px;">Cancelled</span>' );
                    },
                    function ( msg ) {
                        alert( msg );
                        $btn.prop( 'disabled', false ).text( 'Cancel' );
                    }
                );
            } );
        },
    };

    /* ----------------------------------------------------------------
     * Boot on DOM ready
     * -------------------------------------------------------------- */
    $( document ).ready( function () {
        WPBPBooking.init();
    } );

} )( jQuery );
