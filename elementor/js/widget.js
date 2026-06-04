/* ==========================================================================
   WP Booking Pro — Elementor Widget JavaScript
   ========================================================================== */
(function ($) {
    'use strict';

    var WPBPWidget = {

        // ── State ─────────────────────────────────────────────────────────────
        state: {
            serviceId:    0,
            serviceName:  '',
            servicePrice: 0,
            staffId:      0,
            staffName:    '',
            date:         '',
            startTime:    '',
            endTime:      '',
            name:         '',
            email:        '',
            phone:        '',
            notes:        '',
            paymentMethod: 'cash',
            couponCode:   '',
            discount:     0,
            totalPrice:   0,
            bookingId:    0,
            step:         1,
        },

        stripeInstance: null,
        stripeCard:     null,
        flatpickrInst:  null,
        calYear:        new Date().getFullYear(),
        calMonth:       new Date().getMonth() + 1,   // 1-12
        calAvailDates:  [],
        calSelectedDate: '',

        // ── Init ──────────────────────────────────────────────────────────────
        init: function () {
            $(document).on('click', '.bpai-el-sw-btn',        WPBPWidget.onViewSwitch);
            $(document).on('input', '.bpai-el-search',        WPBPWidget.onSearch);
            $(document).on('click', '.bpai-el-open-modal',    WPBPWidget.onOpenModal);
            $(document).on('click', '.bpai-el-modal-backdrop', WPBPWidget.onCloseModal);
            $(document).on('click', '.bpai-el-modal-close',   WPBPWidget.onCloseModal);
            $(document).on('click', '.bpai-el-next-step',     WPBPWidget.onNextStep);
            $(document).on('click', '.bpai-el-prev-step',     WPBPWidget.onPrevStep);
            $(document).on('click', '.bpai-el-staff-card',    WPBPWidget.onSelectStaff);
            $(document).on('click', '.bpai-el-slot-chip',     WPBPWidget.onSelectSlot);
            $(document).on('click', '.bpai-el-apply-coupon',  WPBPWidget.onApplyCoupon);
            $(document).on('click', '.bpai-el-submit-booking',WPBPWidget.onSubmitBooking);
            $(document).on('click', '.bpai-el-book-another',  WPBPWidget.onBookAnother);
            $(document).on('click', '.bpai-el-pm-option',     WPBPWidget.onSelectPayment);

            // Calendar — use delegated .bpai-el-cal-day (check is-available inside handler)
            $(document).on('change', '.bpai-el-cal-svc-dd',      WPBPWidget.onCalServiceChange);
            $(document).on('click',  '.bpai-el-cal-prev',         WPBPWidget.onCalPrev);
            $(document).on('click',  '.bpai-el-cal-next',         WPBPWidget.onCalNext);
            $(document).on('click',  '.bpai-el-cal-day',          WPBPWidget.onCalDayClick);
            $(document).on('click',  '.bpai-el-cal-slots-close',  WPBPWidget.onCalSlotsClose);
            $(document).on('click',  '.bpai-el-cal-slot-chip',    WPBPWidget.onCalSlotPick);

            // Keyboard close
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape') WPBPWidget.onCloseModal();
            });

            // Init calendar views that are already active (fetch first, render after)
            $('.bpai-el-view--calendar.is-active').each(function () {
                var $wrap = $(this).closest('.bpai-el-wrap');
                WPBPWidget.fetchCalAvailDates($wrap);
            });
        },

        // ── View Switcher ──────────────────────────────────────────────────────
        onViewSwitch: function () {
            var $btn   = $(this);
            var target = $btn.data('switch');
            var $wrap  = $btn.closest('.bpai-el-wrap');

            $wrap.find('.bpai-el-sw-btn').removeClass('is-active');
            $btn.addClass('is-active');

            $wrap.find('.bpai-el-view').removeClass('is-active');
            $wrap.find('.bpai-el-view--' + target).addClass('is-active');

            // Initialise calendar on first show (fetch available dates, then render)
            if (target === 'calendar') {
                WPBPWidget.calAvailDates   = [];
                WPBPWidget.calSelectedDate = '';
                WPBPWidget.calYear  = new Date().getFullYear();
                WPBPWidget.calMonth = new Date().getMonth() + 1;
                $wrap.find('.bpai-el-cal-slots-panel').hide();
                WPBPWidget.fetchCalAvailDates($wrap);
            }
        },

        // ── Search Filter ──────────────────────────────────────────────────────
        onSearch: function () {
            var q    = $(this).val().toLowerCase().trim();
            var $view = $(this).closest('.bpai-el-view');
            var $cards = $view.find('.bpai-el-service-card, .bpai-el-service-row');
            var anyVisible = false;

            $cards.each(function () {
                var name = $(this).data('name') || '';
                var match = !q || name.toLowerCase().indexOf(q) !== -1;
                $(this).toggle(match);
                if (match) anyVisible = true;
            });

            $view.find('.bpai-el-no-results').toggle(!anyVisible);
        },

        // ── Modal ──────────────────────────────────────────────────────────────
        onOpenModal: function () {
            var $btn  = $(this);
            var $wrap = $btn.closest('.bpai-el-wrap');
            var $modal = $wrap.find('.bpai-el-modal');

            // Reset everything — state + UI
            WPBPWidget.resetModal($modal);

            WPBPWidget.state.serviceId    = parseInt($btn.data('service-id'), 10);
            WPBPWidget.state.serviceName  = $btn.data('service-name') || '';
            WPBPWidget.state.servicePrice = parseFloat($btn.data('service-price')) || 0;
            WPBPWidget.state.totalPrice   = WPBPWidget.state.servicePrice;

            $modal.find('.bpai-el-modal-service-name').text(WPBPWidget.state.serviceName);

            WPBPWidget.showModal($modal);
            WPBPWidget.goToStep($modal, 1);
            WPBPWidget.loadStaff($wrap, $modal);
        },

        showModal: function ($modal) {
            $modal.show();
            $('body').css('overflow', 'hidden');
        },

        /**
         * Open the booking modal locked to a specific staff member and service.
         * Used by the Staff widget's "Book Now" → service picker flow. Skips the
         * staff-selection step entirely and jumps to Date & Time.
         *
         * @param {jQuery} $wrap A .bpai-el-wrap containing the modal (carries data-nonce).
         * @param {Object} opts  { serviceId, serviceName, servicePrice, staffId, staffName }
         */
        openLockedStaff: function ($wrap, opts) {
            var $modal = $wrap.find('.bpai-el-modal');
            if (!$modal.length) return;

            WPBPWidget.resetModal($modal);

            WPBPWidget.state.serviceId    = parseInt(opts.serviceId, 10) || 0;
            WPBPWidget.state.serviceName  = opts.serviceName || '';
            WPBPWidget.state.servicePrice = parseFloat(opts.servicePrice) || 0;
            WPBPWidget.state.totalPrice   = WPBPWidget.state.servicePrice;
            WPBPWidget.state.staffId      = parseInt(opts.staffId, 10) || 0;
            WPBPWidget.state.staffName    = opts.staffName || '';

            $modal.find('.bpai-el-modal-service-name').text(WPBPWidget.state.serviceName);

            // Mark the modal as staff-locked so the Staff step is skipped/hidden.
            $modal.addClass('bpai-el-staff-locked');

            WPBPWidget.showModal($modal);
            WPBPWidget.goToStep($modal, 2);
        },

        onCloseModal: function () {
            var $modal = $('.bpai-el-modal');
            WPBPWidget.resetModal($modal);
            $modal.removeClass('bpai-el-staff-locked');
            $modal.hide();
            $('body').css('overflow', '');
        },

        resetModal: function ($modal) {
            // Unmount Stripe card
            if (WPBPWidget.stripeCard) {
                WPBPWidget.stripeCard.unmount();
                WPBPWidget.stripeCard = null;
            }
            // Destroy flatpickr
            if (WPBPWidget.flatpickrInst) {
                WPBPWidget.flatpickrInst.destroy();
                WPBPWidget.flatpickrInst = null;
            }

            // Reset all input fields
            $modal.find('.bpai-el-customer-name, .bpai-el-customer-email, .bpai-el-customer-phone').val('');
            $modal.find('.bpai-el-customer-notes').val('');
            $modal.find('.bpai-el-coupon-input').val('');
            $modal.find('.bpai-el-date-input').val('');

            // Clear dynamic content
            $modal.find('.bpai-el-staff-grid').empty();
            $modal.find('.bpai-el-slots-grid').empty();
            $modal.find('.bpai-el-slots-wrap').hide();
            $modal.find('.bpai-el-pm-list').empty();
            $modal.find('.bpai-el-stripe-card-wrap').hide();
            $modal.find('.bpai-el-stripe-card-el').empty();

            // Clear feedback/messages
            $modal.find('.bpai-el-notice').hide().removeClass('is-error is-success').text('');
            $modal.find('.bpai-el-coupon-msg').removeClass('is-error is-success').text('');
            $modal.find('.bpai-el-stripe-card-error').text('');

            // Clear summary/confirmation
            $modal.find('.bpai-el-sum-discount-row').hide();
            $modal.find('.bpai-el-confirm-table').empty();
            $modal.find('.bpai-el-confirm-ref').text('');
            $modal.find('.bpai-el-modal-service-name').text('');

            // Reset step back to 1
            $modal.find('.bpai-el-step').removeClass('is-active is-done');
            $modal.find('.bpai-el-step[data-step="1"]').addClass('is-active');
            $modal.find('.bpai-el-step-bar-fill').css('width', '0%');

            // Reset panels
            $modal.find('.bpai-el-panel').removeClass('is-active');
            $modal.find('.bpai-el-panel[data-panel="1"]').addClass('is-active');

            // Disable continue buttons that need a selection
            $modal.find('.bpai-el-panel[data-panel="1"] .bpai-el-next-step').prop('disabled', true);
            $modal.find('.bpai-el-panel[data-panel="2"] .bpai-el-next-step').prop('disabled', true);

            // Reset submit button text
            $modal.find('.bpai-el-submit-booking')
                  .prop('disabled', false)
                  .text(bpaiWidgetData.i18n.confirmBooking || 'Confirm Booking');

            // Reset state
            WPBPWidget.resetState();
        },

        // ── Steps ──────────────────────────────────────────────────────────────
        goToStep: function ($modal, step) {
            WPBPWidget.state.step = step;

            // Update step indicator
            $modal.find('.bpai-el-step').each(function () {
                var n = parseInt($(this).data('step'), 10);
                $(this).removeClass('is-active is-done');
                if (n === step)       $(this).addClass('is-active');
                else if (n < step)    $(this).addClass('is-done');
            });

            // Fill step bars
            $modal.find('.bpai-el-step-bar').each(function (i) {
                $(this).find('.bpai-el-step-bar-fill').css('width', (i + 1) < step ? '100%' : '0%');
            });

            // Show panel
            $modal.find('.bpai-el-panel').removeClass('is-active');
            $modal.find('.bpai-el-panel[data-panel="' + step + '"]').addClass('is-active');

            // Panel-specific init
            if (step === 2) { WPBPWidget.initDatePicker($modal); }
            if (step === 4) { WPBPWidget.initPaymentStep($modal); }

            // WooCommerce: relabel step-3 next button
            if (step === 3 && bpaiWidgetData.woocommerceEnabled) {
                $modal.find('.bpai-el-panel[data-panel="3"] .bpai-el-next-step')
                      .text(bpaiWidgetData.i18n.proceedCheckout || 'Proceed to Checkout');
            }
        },

        // ── WooCommerce checkout ────────────────────────────────────────────────
        wcAddToCart: function ($modal) {
            var $wrap  = $modal.closest('.bpai-el-wrap');
            var $btn   = $modal.find('.bpai-el-panel[data-panel="3"] .bpai-el-next-step');
            var $notice = $modal.find('.bpai-el-notice');

            $notice.hide().removeClass('is-error is-success');
            $btn.prop('disabled', true).text(bpaiWidgetData.i18n.addingToCart || 'Adding to cart…');

            $.post(bpaiWidgetData.ajaxUrl, {
                action:         'bpai_wc_add_to_cart',
                nonce:          $wrap.data('nonce'),
                service_id:     WPBPWidget.state.serviceId,
                service_name:   WPBPWidget.state.serviceName,
                staff_id:       WPBPWidget.state.staffId,
                staff_name:     WPBPWidget.state.staffName,
                booking_date:   WPBPWidget.state.date,
                start_time:     WPBPWidget.state.startTime,
                end_time:       WPBPWidget.state.endTime,
                customer_name:  WPBPWidget.state.name,
                customer_email: WPBPWidget.state.email,
                customer_phone: WPBPWidget.state.phone,
                notes:          WPBPWidget.state.notes,
                total_price:    WPBPWidget.state.totalPrice,
                coupon_code:    WPBPWidget.state.couponCode,
                discount:       WPBPWidget.state.discount,
            }, function (res) {
                if (res.success && res.data.checkout_url) {
                    window.location.href = res.data.checkout_url;
                } else {
                    $btn.prop('disabled', false)
                        .text(bpaiWidgetData.i18n.proceedCheckout || 'Proceed to Checkout');
                    $notice.addClass('is-error')
                           .text((res.data && res.data.message) || bpaiWidgetData.i18n.error)
                           .show();
                }
            }).fail(function () {
                $btn.prop('disabled', false)
                    .text(bpaiWidgetData.i18n.proceedCheckout || 'Proceed to Checkout');
                $notice.addClass('is-error').text(bpaiWidgetData.i18n.error).show();
            });
        },

        onNextStep: function () {
            var $modal = $(this).closest('.bpai-el-modal');
            var step   = WPBPWidget.state.step;

            if (!WPBPWidget.validateStep($modal, step)) return;

            // WooCommerce flow: after customer info step, add to cart and redirect
            if (step === 3 && bpaiWidgetData.woocommerceEnabled) {
                WPBPWidget.wcAddToCart($modal);
                return;
            }

            var nextStep = step + 1;
            // Skip date/time step when already pre-filled from calendar slot pick
            if (step === 1 && WPBPWidget._calPrefilledDate && WPBPWidget._calPrefilledTime) {
                nextStep = 3;
            }

            if (nextStep === 4) { WPBPWidget.fillSummary($modal); }

            WPBPWidget.goToStep($modal, nextStep);
        },

        onPrevStep: function () {
            var $modal = $(this).closest('.bpai-el-modal');
            var step   = WPBPWidget.state.step;
            var prevStep = step - 1;
            // Skip date/time step when going back if it was pre-filled from calendar
            if (step === 3 && WPBPWidget._calPrefilledDate && WPBPWidget._calPrefilledTime) {
                prevStep = 1;
            }
            // Staff-locked flow (Staff widget): never return to the staff step.
            if ($modal.hasClass('bpai-el-staff-locked') && prevStep < 2) {
                return;
            }
            WPBPWidget.goToStep($modal, prevStep);
        },

        validateStep: function ($modal, step) {
            if (step === 1) {
                if (!WPBPWidget.state.staffId) {
                    WPBPWidget.flashMsg($modal, bpaiWidgetData.i18n.selectStaff, 'error'); return false;
                }
            }
            if (step === 2) {
                if (!WPBPWidget.state.date) {
                    WPBPWidget.flashMsg($modal, bpaiWidgetData.i18n.selectDate, 'error'); return false;
                }
                if (!WPBPWidget.state.startTime) {
                    WPBPWidget.flashMsg($modal, bpaiWidgetData.i18n.selectTime, 'error'); return false;
                }
            }
            if (step === 3) {
                var name  = $modal.find('.bpai-el-customer-name').val().trim();
                var email = $modal.find('.bpai-el-customer-email').val().trim();
                if (!name)                          { WPBPWidget.flashMsg($modal, bpaiWidgetData.i18n.enterName, 'error'); return false; }
                if (!WPBPWidget.isEmail(email))     { WPBPWidget.flashMsg($modal, bpaiWidgetData.i18n.enterEmail, 'error'); return false; }
                WPBPWidget.state.name  = name;
                WPBPWidget.state.email = email;
                WPBPWidget.state.phone = $modal.find('.bpai-el-customer-phone').val().trim();
                WPBPWidget.state.notes = $modal.find('.bpai-el-customer-notes').val().trim();
            }
            return true;
        },

        // ── Staff ──────────────────────────────────────────────────────────────
        loadStaff: function ($wrap, $modal, preSelectedStaffId) {
            var $grid = $modal.find('.bpai-el-staff-grid');
            var $load = $modal.find('.bpai-el-staff-loading');
            var $next = $modal.find('.bpai-el-panel[data-panel="1"] .bpai-el-next-step');

            $grid.empty();
            $load.show();
            $next.prop('disabled', true);

            $.post(bpaiWidgetData.ajaxUrl, {
                action:     'bpai_get_staff_by_service',
                nonce:      $wrap.data('nonce'),
                service_id: WPBPWidget.state.serviceId,
            }, function (res) {
                $load.hide();
                if (!res.success || !res.data.staff.length) {
                    $grid.html('<p style="color:var(--bpai-el-muted);font-size:14px;">' + bpaiWidgetData.i18n.noStaff + '</p>');
                    return;
                }
                $.each(res.data.staff, function (i, s) {
                    var initials  = (s.name || '?').charAt(0).toUpperCase();
                    var photoHtml = s.photo
                        ? '<img src="' + s.photo + '" alt="' + s.name + '">'
                        : initials;
                    var isPreSelected = preSelectedStaffId && parseInt(s.id, 10) === preSelectedStaffId;
                    $grid.append(
                        '<div class="bpai-el-staff-card' + (isPreSelected ? ' is-selected' : '') + '"' +
                        ' data-staff-id="' + s.id + '" data-staff-name="' + s.name + '">' +
                        '<div class="bpai-el-staff-avatar">' + photoHtml + '</div>' +
                        '<p class="bpai-el-staff-name">' + s.name + '</p>' +
                        '</div>'
                    );
                    if (isPreSelected) {
                        WPBPWidget.state.staffId   = parseInt(s.id, 10);
                        WPBPWidget.state.staffName = s.name;
                        $next.prop('disabled', false);
                    }
                });
            }).fail(function () { $load.hide(); });
        },

        onSelectStaff: function () {
            var $card  = $(this);
            var $panel = $card.closest('.bpai-el-panel');
            $card.closest('.bpai-el-staff-grid').find('.bpai-el-staff-card').removeClass('is-selected');
            $card.addClass('is-selected');
            WPBPWidget.state.staffId   = parseInt($card.data('staff-id'), 10);
            WPBPWidget.state.staffName = $card.data('staff-name') || '';
            $panel.find('.bpai-el-next-step').prop('disabled', false);
        },

        // ── Date Picker ────────────────────────────────────────────────────────
        initDatePicker: function ($modal) {
            if (WPBPWidget.flatpickrInst) return; // already inited

            var $wrap  = $modal.closest('.bpai-el-wrap');
            var $input = $modal.find('.bpai-el-date-input');
            var $next  = $modal.find('.bpai-el-panel[data-panel="2"] .bpai-el-next-step');

            $next.prop('disabled', true);

            WPBPWidget.flatpickrInst = flatpickr($input[0], {
                minDate: 'today',
                dateFormat: 'Y-m-d',
                disableMobile: true,
                appendTo: document.body,
                positionElement: $input[0],
                onDayCreate: function (dObj, dStr, fp, dayElem) {
                    // Highlight available dates with a dot (fetched async)
                    var d = dayElem.dateObj;
                    var str = WPBPWidget.dateStr(d.getFullYear(), d.getMonth() + 1, d.getDate());
                    if (WPBPWidget._availDates && WPBPWidget._availDates.indexOf(str) !== -1) {
                        dayElem.classList.add('bpai-fp-available');
                    }
                },
                onMonthChange: function (dates, str, fp) {
                    WPBPWidget.fetchAvailableDates($wrap, $modal, fp);
                },
                onYearChange: function (dates, str, fp) {
                    WPBPWidget.fetchAvailableDates($wrap, $modal, fp);
                },
                onChange: function (dates, str) {
                    if (!str) return;
                    WPBPWidget.state.date      = str;
                    WPBPWidget.state.startTime = '';
                    WPBPWidget.state.endTime   = '';
                    $next.prop('disabled', true);
                    WPBPWidget.loadSlots($wrap, $modal, str);
                },
            });

            // Load available dates for the current month (for dot highlights only)
            WPBPWidget.fetchAvailableDates($wrap, $modal, WPBPWidget.flatpickrInst);
        },

        fetchAvailableDates: function ($wrap, $modal, fp) {
            $.post(bpaiWidgetData.ajaxUrl, {
                action:     'bpai_get_available_dates',
                nonce:      $wrap.data('nonce'),
                service_id: WPBPWidget.state.serviceId,
                staff_id:   WPBPWidget.state.staffId,
                month:      fp.currentMonth + 1,
                year:       fp.currentYear,
            }, function (res) {
                WPBPWidget._availDates = (res.success && res.data.available_dates) ? res.data.available_dates : [];
                // Re-render days to apply dot highlights — does NOT restrict selection
                if (fp && fp.redraw) { fp.redraw(); }
            });
        },

        loadSlots: function ($wrap, $modal, date) {
            var $slotsWrap = $modal.find('.bpai-el-slots-wrap');
            var $grid      = $modal.find('.bpai-el-slots-grid');
            var $loading   = $modal.find('.bpai-el-slots-loading');

            $slotsWrap.show();
            $loading.show();
            $grid.empty();

            $.post(bpaiWidgetData.ajaxUrl, {
                action:     'bpai_get_available_slots',
                nonce:      $wrap.data('nonce'),
                service_id: WPBPWidget.state.serviceId,
                staff_id:   WPBPWidget.state.staffId,
                date:       date,
            }, function (res) {
                $loading.hide();
                if (!res.success || !res.data.slots.length) {
                    $grid.html('<p style="color:var(--bpai-el-muted);font-size:13px;">' + bpaiWidgetData.i18n.noSlots + '</p>');
                    return;
                }
                $.each(res.data.slots, function (i, slot) {
                    var unavail = !slot.available ? ' is-booked' : '';
                    $grid.append(
                        '<button class="bpai-el-slot-chip' + unavail + '"' +
                        (!slot.available ? ' disabled' : '') +
                        ' data-start="' + slot.start_time + '" data-end="' + slot.end_time + '">' +
                        slot.start_time + '</button>'
                    );
                });
            }).fail(function () {
                $loading.hide();
                $grid.html('<p style="color:#e74c3c;font-size:13px;">' + bpaiWidgetData.i18n.error + '</p>');
            });
        },

        onSelectSlot: function () {
            var $chip  = $(this);
            var $modal = $chip.closest('.bpai-el-modal');
            var $next  = $modal.find('.bpai-el-panel[data-panel="2"] .bpai-el-next-step');

            if ($chip.hasClass('is-booked')) return;

            $chip.closest('.bpai-el-slots-grid').find('.bpai-el-slot-chip').removeClass('is-selected');
            $chip.addClass('is-selected');

            WPBPWidget.state.startTime = $chip.data('start');
            WPBPWidget.state.endTime   = $chip.data('end');
            $next.prop('disabled', false);
        },

        // ── Summary & Payment ──────────────────────────────────────────────────
        fillSummary: function ($modal) {
            var currency = bpaiWidgetData.currencySymbol;
            $modal.find('.bpai-el-sum-service').text(WPBPWidget.state.serviceName);
            $modal.find('.bpai-el-sum-staff').text(WPBPWidget.state.staffName);
            $modal.find('.bpai-el-sum-datetime').text(WPBPWidget.state.date + '  ' + WPBPWidget.state.startTime);
            $modal.find('.bpai-el-sum-price').text(currency + parseFloat(WPBPWidget.state.totalPrice).toFixed(2));
        },

        initPaymentStep: function ($modal) {
            var $pm = $modal.find('.bpai-el-pm-list');
            if ($pm.find('.bpai-el-pm-option').length) return; // already built

            // get_payment_methods() returns a plain object {paypal:'PayPal', cash:'Cash...'}
            // Convert to [{id, label}] array so we can iterate with index
            var raw = bpaiWidgetData.paymentMethods || {};
            var methods = [];
            $.each(raw, function (id, label) {
                methods.push({ id: id, label: label });
            });

            if (!methods.length) {
                methods = [{ id: 'cash', label: 'Cash / Pay on Arrival' }];
            }

            $pm.empty();
            $.each(methods, function (i, m) {
                $pm.append(
                    '<label class="bpai-el-pm-option' + (i === 0 ? ' is-selected' : '') + '">' +
                    '<input type="radio" name="bpai_el_pm" value="' + m.id + '"' + (i === 0 ? ' checked' : '') + '> ' +
                    m.label +
                    '</label>'
                );
            });

            WPBPWidget.state.paymentMethod = methods[0].id;
            WPBPWidget.handlePaymentMethodChange($modal, WPBPWidget.state.paymentMethod);
        },

        onSelectPayment: function () {
            var $opt   = $(this);
            var $modal = $opt.closest('.bpai-el-modal');
            $opt.closest('.bpai-el-pm-list').find('.bpai-el-pm-option').removeClass('is-selected');
            $opt.addClass('is-selected');
            var method = $opt.find('input[type="radio"]').val();
            WPBPWidget.state.paymentMethod = method;
            WPBPWidget.handlePaymentMethodChange($modal, method);
        },

        handlePaymentMethodChange: function ($modal, method) {
            var $stripeWrap = $modal.find('.bpai-el-stripe-card-wrap');
            if (method === 'stripe') {
                $stripeWrap.show();
                WPBPWidget.mountStripeCard($modal);
            } else {
                $stripeWrap.hide();
            }
        },

        mountStripeCard: function ($modal) {
            if (typeof Stripe === 'undefined' || !bpaiWidgetData.stripePublishableKey) return;
            if (!WPBPWidget.stripeInstance) {
                WPBPWidget.stripeInstance = Stripe(bpaiWidgetData.stripePublishableKey);
            }
            if (WPBPWidget.stripeCard) return; // already mounted

            var elements = WPBPWidget.stripeInstance.elements();
            WPBPWidget.stripeCard = elements.create('card', {
                style: {
                    base: {
                        fontSize: '15px',
                        color: '#2c3e50',
                        '::placeholder': { color: '#aab7c4' },
                    },
                    invalid: { color: '#e74c3c' },
                },
            });
            WPBPWidget.stripeCard.mount($modal.find('.bpai-el-stripe-card-el')[0]);
            WPBPWidget.stripeCard.on('change', function (e) {
                $modal.find('.bpai-el-stripe-card-error').text(e.error ? e.error.message : '');
            });
        },

        // ── Coupon ─────────────────────────────────────────────────────────────
        onApplyCoupon: function () {
            var $btn   = $(this);
            var $modal = $btn.closest('.bpai-el-modal');
            var $wrap  = $btn.closest('.bpai-el-wrap');
            var code   = $modal.find('.bpai-el-coupon-input').val().trim();
            var $msg   = $modal.find('.bpai-el-coupon-msg');

            if (!code) return;
            $btn.prop('disabled', true).text(bpaiWidgetData.i18n.applying);

            $.post(bpaiWidgetData.ajaxUrl, {
                action:        'bpai_apply_coupon',
                nonce:         $wrap.data('nonce'),
                coupon_code:   code,
                service_price: WPBPWidget.state.servicePrice,
            }, function (res) {
                $btn.prop('disabled', false).text(bpaiWidgetData.i18n.apply || 'Apply');
                if (res.success) {
                    WPBPWidget.state.discount    = parseFloat(res.data.discount) || 0;
                    WPBPWidget.state.totalPrice  = parseFloat(res.data.total) || 0;
                    WPBPWidget.state.couponCode  = code;

                    $msg.removeClass('is-error').addClass('is-success')
                        .text(res.data.message || bpaiWidgetData.i18n.couponApplied);

                    // Update summary
                    var currency = bpaiWidgetData.currencySymbol;
                    $modal.find('.bpai-el-sum-discount-row').show();
                    $modal.find('.bpai-el-sum-discount').text('−' + currency + WPBPWidget.state.discount.toFixed(2));
                    $modal.find('.bpai-el-sum-price').text(currency + WPBPWidget.state.totalPrice.toFixed(2));
                } else {
                    $msg.removeClass('is-success').addClass('is-error')
                        .text(res.data.message || bpaiWidgetData.i18n.couponInvalid);
                }
            }).fail(function () {
                $btn.prop('disabled', false).text(bpaiWidgetData.i18n.apply || 'Apply');
            });
        },

        // ── Submit Booking ─────────────────────────────────────────────────────
        onSubmitBooking: function () {
            var $btn   = $(this);
            var $modal = $btn.closest('.bpai-el-modal');
            var $wrap  = $btn.closest('.bpai-el-wrap');
            var $notice = $modal.find('.bpai-el-notice');

            $notice.hide().removeClass('is-error is-success');
            $btn.prop('disabled', true).text(bpaiWidgetData.i18n.submitting || 'Submitting…');

            var postData = {
                action:         'bpai_create_booking',
                nonce:          $wrap.data('nonce'),
                service_id:     WPBPWidget.state.serviceId,
                staff_id:       WPBPWidget.state.staffId,
                customer_name:  WPBPWidget.state.name,
                customer_email: WPBPWidget.state.email,
                customer_phone: WPBPWidget.state.phone,
                booking_date:   WPBPWidget.state.date,
                start_time:     WPBPWidget.state.startTime,
                payment_method: WPBPWidget.state.paymentMethod,
                notes:          WPBPWidget.state.notes,
                coupon_code:    WPBPWidget.state.couponCode,
            };

            var doSubmit = function () {
                $.post(bpaiWidgetData.ajaxUrl, postData, function (res) {
                    $btn.prop('disabled', false).text(bpaiWidgetData.i18n.confirmBooking || 'Confirm Booking');

                    if (!res.success) {
                        $notice.addClass('is-error').text(res.data.message || 'Error.').show();
                        return;
                    }

                    WPBPWidget.state.bookingId = res.data.booking_id;

                    // Payment routing
                    if (res.data.redirect) {
                        window.location.href = res.data.redirect;
                        return;
                    }
                    if (res.data.client_secret && WPBPWidget.stripeCard) {
                        WPBPWidget.processStripePayment($modal, $wrap, res.data.client_secret, $btn, $notice);
                        return;
                    }

                    // Cash / success
                    WPBPWidget.showConfirmation($modal, res.data);

                }).fail(function () {
                    $btn.prop('disabled', false).text(bpaiWidgetData.i18n.confirmBooking || 'Confirm Booking');
                    $notice.addClass('is-error').text(bpaiWidgetData.i18n.error || 'Request failed.').show();
                });
            };

            doSubmit();
        },

        processStripePayment: function ($modal, $wrap, clientSecret, $btn, $notice) {
            if (!WPBPWidget.stripeInstance || !WPBPWidget.stripeCard) {
                $btn.prop('disabled', false);
                $notice.addClass('is-error').text(bpaiWidgetData.i18n.stripeNotLoaded || 'Payment not ready.').show();
                return;
            }
            $btn.text(bpaiWidgetData.i18n.processingPayment || 'Processing…');

            WPBPWidget.stripeInstance.confirmCardPayment(clientSecret, {
                payment_method: { card: WPBPWidget.stripeCard }
            }).then(function (result) {
                $btn.prop('disabled', false).text(bpaiWidgetData.i18n.confirmBooking || 'Confirm Booking');
                if (result.error) {
                    $notice.addClass('is-error').text(result.error.message).show();
                } else {
                    WPBPWidget.showConfirmation($modal, { booking_id: WPBPWidget.state.bookingId });
                }
            });
        },

        showConfirmation: function ($modal, data) {
            var currency = bpaiWidgetData.currencySymbol;
            var ref      = '#' + String(data.booking_id).padStart(6, '0');

            $modal.find('.bpai-el-confirm-ref').text('Booking Reference: ' + ref);

            var detailHtml =
                '<div class="bpai-el-summary-row"><span>Service</span><strong>' + WPBPWidget.state.serviceName + '</strong></div>' +
                '<div class="bpai-el-summary-row"><span>Staff</span><strong>' + WPBPWidget.state.staffName + '</strong></div>' +
                '<div class="bpai-el-summary-row"><span>Date & Time</span><strong>' + WPBPWidget.state.date + ' ' + WPBPWidget.state.startTime + '</strong></div>' +
                '<div class="bpai-el-summary-row"><span>Total</span><strong>' + currency + parseFloat(WPBPWidget.state.totalPrice).toFixed(2) + '</strong></div>';

            $modal.find('.bpai-el-confirm-table').html(detailHtml);

            if (data.ics_url) {
                $modal.find('.bpai-el-ics-link').attr('href', data.ics_url);
            }

            WPBPWidget.goToStep($modal, 5);
        },

        onBookAnother: function () {
            WPBPWidget.onCloseModal();
        },

        // ── Calendar Logic ─────────────────────────────────────────────────────
        renderCalendar: function ($wrap) {
            var $title = $wrap.find('.bpai-el-cal-title');
            var $days  = $wrap.find('.bpai-el-cal-days');

            var y = WPBPWidget.calYear;
            var m = WPBPWidget.calMonth;  // 1-12

            var monthNames = ['January','February','March','April','May','June',
                              'July','August','September','October','November','December'];
            $title.text(monthNames[m - 1] + ' ' + y);

            var firstDay = new Date(y, m - 1, 1).getDay(); // 0=Sun
            var startOfWeek = parseInt($('body').data('bpai-week-start') || 0, 10);
            var daysInMonth = new Date(y, m, 0).getDate();

            // Shift offset for start of week
            var offset = (firstDay - startOfWeek + 7) % 7;

            var today    = new Date(); today.setHours(0,0,0,0);
            var todayStr = WPBPWidget.dateStr(today.getFullYear(), today.getMonth() + 1, today.getDate());

            var html = '';
            for (var i = 0; i < offset; i++) {
                html += '<div class="bpai-el-cal-day is-empty"></div>';
            }
            for (var d = 1; d <= daysInMonth; d++) {
                var dateStr  = WPBPWidget.dateStr(y, m, d);
                var dayDate  = new Date(y, m - 1, d);
                var isPast   = dayDate < today;
                var isToday  = dateStr === todayStr;
                var isAvail  = !isPast && WPBPWidget.calAvailDates.indexOf(dateStr) !== -1;
                var isSel    = dateStr === WPBPWidget.calSelectedDate;

                var cls = 'bpai-el-cal-day';
                if (isPast)  cls += ' is-past';
                if (isToday) cls += ' is-today';
                if (isAvail) cls += ' is-available';
                if (isSel)   cls += ' is-selected';

                var dot = isAvail ? '<span class="bpai-el-day-dot"></span>' : '';
                html += '<div class="' + cls + '" data-date="' + dateStr + '">' + d + dot + '</div>';
            }

            $days.html(html);
            // NOTE: do NOT call fetchCalAvailDates here — callers do that themselves
        },

        fetchCalAvailDates: function ($wrap) {
            var serviceId = parseInt($wrap.find('.bpai-el-cal-svc-dd').val() || 0, 10);
            var $loading  = $wrap.find('.bpai-el-cal-loading');

            // Render skeleton first (no available dots yet)
            WPBPWidget.renderCalendar($wrap);
            $loading.show();

            $.post(bpaiWidgetData.ajaxUrl, {
                action:     'bpai_get_available_dates',
                nonce:      $wrap.data('nonce'),
                service_id: serviceId || 0,
                staff_id:   0,
                month:      WPBPWidget.calMonth,
                year:       WPBPWidget.calYear,
            }, function (res) {
                $loading.hide();
                WPBPWidget.calAvailDates = res.success ? (res.data.available_dates || []) : [];
                // Re-render with availability markers (no further AJAX triggered)
                WPBPWidget.renderCalendar($wrap);
            }).fail(function () { $loading.hide(); });
        },

        onCalServiceChange: function () {
            var $wrap       = $(this).closest('.bpai-el-wrap');
            var currentDate = WPBPWidget.calSelectedDate;

            WPBPWidget.calAvailDates = [];
            WPBPWidget.fetchCalAvailDates($wrap);

            // If a date was already selected, reload its slots with the new service
            if (currentDate) {
                WPBPWidget.calSelectedDate = currentDate;
                WPBPWidget.loadCalSlots($wrap, currentDate);
            } else {
                $wrap.find('.bpai-el-cal-slots-panel').hide();
            }
        },

        onCalPrev: function () {
            var $wrap = $(this).closest('.bpai-el-wrap');
            WPBPWidget.calMonth--;
            if (WPBPWidget.calMonth < 1) { WPBPWidget.calMonth = 12; WPBPWidget.calYear--; }
            WPBPWidget.calSelectedDate = '';
            $wrap.find('.bpai-el-cal-slots-panel').hide();
            WPBPWidget.fetchCalAvailDates($wrap);
        },

        onCalNext: function () {
            var $wrap = $(this).closest('.bpai-el-wrap');
            WPBPWidget.calMonth++;
            if (WPBPWidget.calMonth > 12) { WPBPWidget.calMonth = 1; WPBPWidget.calYear++; }
            WPBPWidget.calSelectedDate = '';
            $wrap.find('.bpai-el-cal-slots-panel').hide();
            WPBPWidget.fetchCalAvailDates($wrap);
        },

        onCalDayClick: function () {
            var $day  = $(this);

            // Only respond to available (future, non-past) days
            if ($day.hasClass('is-past') || $day.hasClass('is-empty') || !$day.data('date')) return;
            // If no available dates are loaded yet, allow all future dates; otherwise restrict
            if (WPBPWidget.calAvailDates.length > 0 && !$day.hasClass('is-available')) return;

            var $wrap = $day.closest('.bpai-el-wrap');
            var date  = $day.data('date');

            WPBPWidget.calSelectedDate = date;
            $wrap.find('.bpai-el-cal-day').removeClass('is-selected');
            $day.addClass('is-selected');

            WPBPWidget.loadCalSlots($wrap, date);
        },

        loadCalSlots: function ($wrap, date) {
            var $panel     = $wrap.find('.bpai-el-cal-slots-panel');
            var $list      = $wrap.find('.bpai-el-cal-slots-list');
            var $title     = $wrap.find('.bpai-el-cal-slots-date');
            var $dd        = $wrap.find('.bpai-el-cal-svc-dd');
            var serviceId  = parseInt($dd.val() || 0, 10);

            $title.text(date);
            $panel.show();

            // If no service selected, prompt the user and highlight the dropdown
            if (!serviceId) {
                $list.html(
                    '<span style="color:var(--bpai-el-primary);font-size:13px;font-weight:600;">' +
                    '&#9650; Please select a service above to see available times.' +
                    '</span>'
                );
                $dd.style && ($dd[0].style.outline = '2px solid var(--bpai-el-primary)');
                $dd.addClass('bpai-el-dd-highlight');
                setTimeout(function () { $dd.removeClass('bpai-el-dd-highlight'); }, 2000);
                return;
            }

            $list.html('<span style="color:var(--bpai-el-muted);font-size:13px;">Loading slots…</span>');

            $.post(bpaiWidgetData.ajaxUrl, {
                action:     'bpai_get_available_slots',
                nonce:      $wrap.data('nonce'),
                service_id: serviceId || 0,
                staff_id:   0,
                date:       date,
            }, function (res) {
                $list.empty();
                if (!res.success || !res.data.slots.length) {
                    $list.html('<span style="color:var(--bpai-el-muted);font-size:13px;">' + (bpaiWidgetData.i18n.noSlots || 'No slots available.') + '</span>');
                    return;
                }
                // Server may return resolved staff_id (auto-pick)
                var resolvedStaffId = res.data.staff_id || 0;
                $.each(res.data.slots, function (i, slot) {
                    if (!slot.available) return;
                    $list.append(
                        '<button class="bpai-el-cal-slot-chip"' +
                        ' data-date="' + date + '"' +
                        ' data-start="' + slot.start_time + '"' +
                        ' data-end="' + slot.end_time + '"' +
                        ' data-service-id="' + serviceId + '"' +
                        ' data-staff-id="' + resolvedStaffId + '">' +
                        slot.start_time + '</button>'
                    );
                });
            });
        },

        onCalSlotsClose: function () {
            var $wrap = $(this).closest('.bpai-el-wrap');
            $wrap.find('.bpai-el-cal-slots-panel').hide();
            WPBPWidget.calSelectedDate = '';
            $wrap.find('.bpai-el-cal-day').removeClass('is-selected');
        },

        onCalSlotPick: function () {
            var $chip      = $(this);
            var $wrap      = $chip.closest('.bpai-el-wrap');
            var svcId      = parseInt($chip.data('service-id') || $wrap.find('.bpai-el-cal-svc-dd').val() || 0, 10);
            var resolvedStaffId = parseInt($chip.data('staff-id') || 0, 10);

            // Find service details
            var $opt     = $wrap.find('.bpai-el-cal-svc-dd option[value="' + svcId + '"]');
            var svcName  = $opt.data('name') || $opt.text().split(' — ')[0].trim();
            var svcPrice = parseFloat($opt.data('price') || 0);

            var $modal = $wrap.find('.bpai-el-modal');

            // Reset UI + state before opening
            WPBPWidget.resetModal($modal);

            // Restore pre-filled state cleared by resetModal
            WPBPWidget.state.serviceId    = svcId;
            WPBPWidget.state.serviceName  = svcName;
            WPBPWidget.state.servicePrice = svcPrice;
            WPBPWidget.state.totalPrice   = svcPrice;
            WPBPWidget.state.date         = $chip.data('date');
            WPBPWidget.state.startTime    = $chip.data('start');
            WPBPWidget.state.endTime      = $chip.data('end');
            WPBPWidget._calPrefilledDate  = WPBPWidget.state.date;
            WPBPWidget._calPrefilledTime  = WPBPWidget.state.startTime;

            $modal.find('.bpai-el-modal-service-name').text(svcName);

            WPBPWidget.showModal($modal);
            WPBPWidget.goToStep($modal, 1);
            WPBPWidget.loadStaff($wrap, $modal, resolvedStaffId);
        },

        // ── Helpers ────────────────────────────────────────────────────────────
        resetState: function () {
            WPBPWidget.state = {
                serviceId: 0, serviceName: '', servicePrice: 0,
                staffId: 0, staffName: '',
                date: '', startTime: '', endTime: '',
                name: '', email: '', phone: '', notes: '',
                paymentMethod: 'cash', couponCode: '', discount: 0,
                totalPrice: 0, bookingId: 0, step: 1,
            };
            WPBPWidget._calPrefilledDate = '';
            WPBPWidget._calPrefilledTime = '';
        },

        isEmail: function (v) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
        },

        dateStr: function (y, m, d) {
            return y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        },

        flashMsg: function ($modal, msg, type) {
            var $notice = $modal.find('.bpai-el-notice');
            $notice.removeClass('is-error is-success')
                   .addClass('is-' + type)
                   .text(msg)
                   .show();
            setTimeout(function () { $notice.fadeOut(400); }, 3500);
        },
    };

    // Expose for the Staff widget's "Book Now" → locked-staff booking flow.
    window.BPAIBookingWidget = WPBPWidget;

    // ── Boot ───────────────────────────────────────────────────────────────────
    $(document).ready(function () {
        WPBPWidget.init();
    });

    // Re-init after Elementor editor renders a widget
    $(window).on('elementor/frontend/init', function () {
        if (window.elementorFrontend) {
            elementorFrontend.hooks.addAction('frontend/element_ready/bpai_booking.default', function ($scope) {
                // Calendar views inside the freshly-rendered scope
                $scope.find('.bpai-el-view--calendar.is-active').each(function () {
                    WPBPWidget.calYear  = new Date().getFullYear();
                    WPBPWidget.calMonth = new Date().getMonth() + 1;
                    WPBPWidget.renderCalendar($scope.find('.bpai-el-wrap'));
                });
            });
        }
    });

})(jQuery);
