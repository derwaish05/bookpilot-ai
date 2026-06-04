/* global bpaiStaffData, jQuery */
( function ( $ ) {
	'use strict';

	function initWrap( wrap ) {
		var $wrap = $( wrap );
		if ( $wrap.data( 'bpaiInit' ) ) {
			return;
		}
		$wrap.data( 'bpaiInit', true );

		var config    = $wrap.attr( 'data-config' );
		var nonce     = $wrap.attr( 'data-nonce' );
		var $results  = $wrap.find( '.bpai-sw-results' ).first();
		var activeCat = 0;
		var page      = 1;

		try {
			config = JSON.parse( config );
		} catch ( e ) {
			config = {};
		}

		// ── View switcher (client-side toggle, no AJAX) ──────────────────────
		function bindSwitcher() {
			$wrap.find( '.bpai-sw-sw-btn' ).off( 'click.bpai' ).on( 'click.bpai', function () {
				var mode = $( this ).data( 'switch' );
				$wrap.find( '.bpai-sw-sw-btn' ).removeClass( 'is-active' );
				$( this ).addClass( 'is-active' );
				$wrap.find( '.bpai-sw-view' ).removeClass( 'is-active' );
				$wrap.find( '.bpai-sw-view--' + mode ).addClass( 'is-active' );
			} );
		}

		// ── Pagination (delegated; markup is replaced on each load) ──────────
		$results.on( 'click', '.bpai-sw-page-btn', function () {
			var target = parseInt( $( this ).attr( 'data-page' ), 10 );
			if ( ! isNaN( target ) && target >= 1 ) {
				page = target;
				load();
			}
		} );

		// ── Book Now → open the service picker for this staff member ─────────
		var $booking = $wrap.find( '.bpai-sw-booking' ).first();
		var $picker  = $booking.find( '.bpai-sw-svc-picker' ).first();

		$results.on( 'click', '.bpai-sw-book[data-staff-id]', function () {
			openPicker( $( this ).attr( 'data-staff-id' ), $( this ).attr( 'data-staff-name' ) || '' );
		} );

		// Close the picker.
		$picker.on( 'click', '.bpai-sw-svc-close, .bpai-sw-svc-backdrop', function () {
			$picker.hide();
		} );

		// Pick a service → open the booking modal locked to this staff member.
		$picker.on( 'click', '.bpai-sw-svc-item', function () {
			var $i = $( this );
			$picker.hide();
			if ( window.BPAIBookingWidget && $booking.length ) {
				window.BPAIBookingWidget.openLockedStaff( $booking, {
					serviceId:    $i.attr( 'data-service-id' ),
					serviceName:  $i.attr( 'data-service-name' ),
					servicePrice: $i.attr( 'data-service-price' ),
					staffId:      $i.attr( 'data-staff-id' ),
					staffName:    $i.attr( 'data-staff-name' )
				} );
			}
		} );

		function openPicker( staffId, staffName ) {
			if ( ! $picker.length || ! bpaiStaffData || ! bpaiStaffData.ajaxUrl ) {
				return;
			}
			var nonce = $booking.attr( 'data-nonce' );
			var $list = $picker.find( '.bpai-sw-svc-list' );
			var $empty = $picker.find( '.bpai-sw-svc-empty' );
			var cur   = ( bpaiStaffData.currencySymbol || '' );

			$picker.find( '.bpai-sw-svc-staff-name' ).text( staffName );
			$empty.hide();
			$list.html( '<p class="bpai-sw-svc-loading">' + bpaiStaffData.i18n.loading + '</p>' );
			$picker.show();

			$.post( bpaiStaffData.ajaxUrl, {
				action: 'bpai_get_services_by_staff',
				nonce: nonce,
				staff_id: staffId
			} ).done( function ( res ) {
				$list.empty();
				if ( ! res || ! res.success || ! res.data || ! res.data.services.length ) {
					$empty.text( bpaiStaffData.i18n.noServices ).show();
					return;
				}
				$.each( res.data.services, function ( i, s ) {
					var price = ( typeof s.price === 'number' ) ? cur + s.price.toFixed( 2 ) : '';
					$list.append(
						'<button type="button" class="bpai-sw-svc-item"' +
						' data-service-id="' + s.id + '"' +
						' data-service-name="' + $( '<i>' ).text( s.name ).html() + '"' +
						' data-service-price="' + s.price + '"' +
						' data-staff-id="' + staffId + '"' +
						' data-staff-name="' + $( '<i>' ).text( staffName ).html() + '">' +
						'<span class="bpai-sw-svc-item-name">' + $( '<i>' ).text( s.name ).html() + '</span>' +
						'<span class="bpai-sw-svc-item-price">' + price + '</span>' +
						'</button>'
					);
				} );
			} ).fail( function () {
				$list.html( '<p class="bpai-sw-svc-empty">' + bpaiStaffData.i18n.error + '</p>' );
			} );
		}

		// ── Category chips ───────────────────────────────────────────────────
		$wrap.find( '.bpai-sw-chip' ).on( 'click', function () {
			$wrap.find( '.bpai-sw-chip' ).removeClass( 'is-active' );
			$( this ).addClass( 'is-active' );
			activeCat = parseInt( $( this ).attr( 'data-cat' ), 10 ) || 0;
			page = 1;
			load();
		} );

		// ── AJAX load ────────────────────────────────────────────────────────
		function load() {
			if ( ! bpaiStaffData || ! bpaiStaffData.ajaxUrl ) {
				return;
			}
			$results.addClass( 'is-loading' );

			$.post( bpaiStaffData.ajaxUrl, {
				action: 'bpai_filter_staff',
				nonce: nonce,
				config: JSON.stringify( config ),
				cat: activeCat,
				page: page
			} ).done( function ( res ) {
				if ( res && res.success && res.data && typeof res.data.html === 'string' ) {
					$results.html( res.data.html );
				} else {
					$results.html( '<p class="bpai-sw-empty">' + ( bpaiStaffData.i18n.error ) + '</p>' );
				}
			} ).fail( function () {
				$results.html( '<p class="bpai-sw-empty">' + ( bpaiStaffData.i18n.error ) + '</p>' );
			} ).always( function () {
				$results.removeClass( 'is-loading' );
				// Keep the user's current view (grid/list) after a reload.
				var current = $wrap.find( '.bpai-sw-sw-btn.is-active' ).data( 'switch' );
				if ( current ) {
					$results.find( '.bpai-sw-view' ).removeClass( 'is-active' );
					$results.find( '.bpai-sw-view--' + current ).addClass( 'is-active' );
				}
			} );
		}

		bindSwitcher();
	}

	function initAll( context ) {
		$( context || document ).find( '.bpai-sw-wrap' ).each( function () {
			initWrap( this );
		} );
	}

	$( function () {
		initAll( document );
	} );

	// Re-init inside the Elementor editor preview.
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/bpai_staff.default', function ( $scope ) {
			initAll( $scope );
		} );
	}
} )( jQuery );
