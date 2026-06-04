<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Admin panel: menus, scripts, AJAX handlers.
 */
class BPAI_Admin {

    public static function init() {
        $instance = new self();
        add_action( 'admin_menu',            array( $instance, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $instance, 'enqueue_scripts' ) );
        add_action( 'admin_notices',         array( $instance, 'activation_notice' ) );

        // AJAX handlers
        $ajax_actions = array(
            'bpai_update_booking_status',
            'bpai_update_payment_status',
            'bpai_get_booking_detail',
            'bpai_delete_booking',
            'bpai_save_service',
            'bpai_delete_service',
            'bpai_save_staff',
            'bpai_delete_staff',
            'bpai_save_settings',
            'bpai_get_reports_data',
            'bpai_export_bookings_csv',
            'bpai_reschedule_booking',
            'bpai_save_coupon',
            'bpai_delete_coupon',
            'bpai_save_holiday',
            'bpai_delete_holiday',
            'bpai_get_calendar_events',
            'bpai_save_timeslot',
            'bpai_delete_timeslot',
            'bpai_send_test_email',
            'bpai_admin_get_slots',
            'bpai_admin_get_day_slots',
            'bpai_admin_get_staff_by_service',
            'bpai_admin_create_booking',
            'bpai_seed_demo_data',
            'bpai_save_category',
            'bpai_delete_category',
            'bpai_save_notification',
            'bpai_delete_notification',
            'bpai_toggle_notification',
            'bpai_send_test_notification',
            'bpai_save_customer',
            'bpai_delete_customer',
            'bpai_get_customer_bookings',
            'bpai_export_customers_csv',
            'bpai_import_customers_csv',
            'bpai_export_staff_csv',
            'bpai_import_staff_csv',
        );

        foreach ( $ajax_actions as $action ) {
            add_action( 'wp_ajax_' . $action, array( $instance, 'handle_ajax_' . $action ) );
        }
    }

    // =========================================================================
    // MENUS
    // =========================================================================

    public function register_menus() {
        add_menu_page(
            __( 'BookPilot AI', 'bookpilot-ai' ),
            __( 'BookPilot AI', 'bookpilot-ai' ),
            'manage_options',
            'bookpilot-ai',
            array( $this, 'render_dashboard' ),
            'dashicons-calendar-alt',
            30
        );

        add_submenu_page( 'bookpilot-ai', __( 'Dashboard', 'bookpilot-ai' ),  __( 'Dashboard', 'bookpilot-ai' ),  'manage_options', 'bookpilot-ai',    array( $this, 'render_dashboard' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Calendar', 'bookpilot-ai' ),   __( 'Calendar', 'bookpilot-ai' ),   'manage_options', 'bpai-calendar',  array( $this, 'render_calendar' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Appointments', 'bookpilot-ai' ), __( 'Appointments', 'bookpilot-ai' ), 'manage_options', 'bpai-bookings', array( $this, 'render_bookings' ) );
        // Hidden — only reachable via "+ New Booking" link
        add_submenu_page( null, __( 'Create Booking', 'bookpilot-ai' ), '', 'manage_options', 'bpai-create-booking', array( $this, 'render_create_booking' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Staff Members', 'bookpilot-ai' ), __( 'Staff Members', 'bookpilot-ai' ), 'manage_options', 'bpai-staff', array( $this, 'render_staff' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Services', 'bookpilot-ai' ),   __( 'Services', 'bookpilot-ai' ),   'manage_options', 'bpai-services',   array( $this, 'render_services' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Customers', 'bookpilot-ai' ),  __( 'Customers', 'bookpilot-ai' ),  'manage_options', 'bpai-customers',  array( $this, 'render_customers' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Notifications', 'bookpilot-ai' ), __( 'Notifications', 'bookpilot-ai' ), 'manage_options', 'bpai-notifications', array( $this, 'render_notifications' ) );
        // Hidden — reached via "Add Notification" / "Edit" links.
        add_submenu_page( null, __( 'Edit Notification', 'bookpilot-ai' ), '', 'manage_options', 'bpai-notification-edit', array( $this, 'render_notification_edit' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Time Slots', 'bookpilot-ai' ), __( 'Time Slots', 'bookpilot-ai' ),  'manage_options', 'bpai-timeslots',  array( $this, 'render_timeslots' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Coupons', 'bookpilot-ai' ),    __( 'Coupons', 'bookpilot-ai' ),    'manage_options', 'bpai-coupons',    array( $this, 'render_coupons' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Reports', 'bookpilot-ai' ),    __( 'Reports', 'bookpilot-ai' ),    'manage_options', 'bpai-reports',    array( $this, 'render_reports' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Categories', 'bookpilot-ai' ), __( 'Categories', 'bookpilot-ai' ), 'manage_options', 'bpai-categories', array( $this, 'render_categories' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Settings', 'bookpilot-ai' ),   __( 'Settings', 'bookpilot-ai' ),   'manage_options', 'bpai-settings',   array( $this, 'render_settings' ) );
        add_submenu_page( 'bookpilot-ai', __( 'Demo Data', 'bookpilot-ai' ),   __( 'Demo Data', 'bookpilot-ai' ),   'manage_options', 'bpai-demo-data',  array( $this, 'render_demo_data' ) );
    }

    // =========================================================================
    // SCRIPTS & STYLES
    // =========================================================================

    public function enqueue_scripts( $hook ) {
        $bpai_pages = array(
            'toplevel_page_bookpilot-ai',
            'bookpilot-ai_page_bpai-bookings',
            'bookpilot-ai_page_bpai-services',
            'bookpilot-ai_page_bpai-staff',
            'bookpilot-ai_page_bpai-customers',
            'admin_page_bpai-create-booking',
            'bookpilot-ai_page_bpai-demo-data',
            'bookpilot-ai_page_bpai-categories',
            'bookpilot-ai_page_bpai-notifications',
            'admin_page_bpai-notification-edit',
            'bookpilot-ai_page_bpai-timeslots',
            'bookpilot-ai_page_bpai-calendar',
            'bookpilot-ai_page_bpai-coupons',
            'bookpilot-ai_page_bpai-reports',
            'bookpilot-ai_page_bpai-settings',
        );

        if ( ! in_array( $hook, $bpai_pages, true ) ) {
            return;
        }

        // Admin CSS
        wp_enqueue_style( 'bpai-admin', BPAI_PLUGIN_URL . 'admin/css/admin.css', array(), BPAI_VERSION . '.4' );
        wp_enqueue_style( 'wp-color-picker' );

        // Admin JS
        wp_enqueue_script( 'bpai-admin', BPAI_PLUGIN_URL . 'admin/js/admin.js', array( 'jquery', 'wp-color-picker' ), BPAI_VERSION . '.7', true );

        // Media uploader (services, staff, customers and create-booking pages)
        if ( in_array( $hook, array( 'bookpilot-ai_page_bpai-services', 'bookpilot-ai_page_bpai-staff', 'bookpilot-ai_page_bpai-customers', 'admin_page_bpai-create-booking' ), true ) ) {
            wp_enqueue_media();
        }

        // FullCalendar (calendar page only)
        if ( $hook === 'bookpilot-ai_page_bpai-calendar' ) {
            wp_enqueue_style( 'fullcalendar', BPAI_PLUGIN_URL . 'admin/lib/fullcalendar/fullcalendar.min.css', array(), '5.11.5' );
            wp_enqueue_script( 'fullcalendar', BPAI_PLUGIN_URL . 'admin/lib/fullcalendar/fullcalendar.min.js', array(), '5.11.5', true );

            $db           = new BPAI_Database();
            $all_bookings = $db->get_bookings( array(
                'per_page' => 9999,
                'date_from' => gmdate( 'Y-m-01', strtotime( '-3 months' ) ),
                'date_to'   => gmdate( 'Y-m-t', strtotime( '+6 months' ) ),
            ) );
            $status_colors = array(
                'pending'   => '#f39c12',
                'confirmed' => '#27ae60',
                'cancelled' => '#e74c3c',
                'completed' => '#3858e9',
            );
            $calendar_events = array();
            foreach ( $all_bookings as $booking ) {
                $color             = $status_colors[ $booking->status ] ?? '#95a5a6';
                $calendar_events[] = array(
                    'id'              => $booking->id,
                    'title'           => $booking->customer_name . ' — ' . $booking->service_name,
                    'start'           => $booking->booking_date . 'T' . $booking->start_time,
                    'end'             => $booking->booking_date . 'T' . $booking->end_time,
                    'backgroundColor' => $color,
                    'borderColor'     => $color,
                    'extendedProps'   => array(
                        'booking_id'     => $booking->id,
                        'customer_name'  => $booking->customer_name,
                        'customer_email' => $booking->customer_email,
                        'service_name'   => $booking->service_name,
                        'staff_name'     => $booking->staff_name,
                        'status'         => $booking->status,
                        'total_price'    => $booking->total_price,
                    ),
                );
            }
            wp_add_inline_script( 'fullcalendar', 'var bpaiCalendarEvents = ' . wp_json_encode( $calendar_events ) . ';', 'before' );
        }

        // Chart.js (dashboard + reports)
        if ( in_array( $hook, array( 'toplevel_page_bookpilot-ai', 'bookpilot-ai_page_bpai-reports' ), true ) ) {
            wp_enqueue_script( 'chartjs', BPAI_PLUGIN_URL . 'admin/lib/chart.min.js', array(), '4.5.1', true );
        }

        if ( $hook === 'bookpilot-ai_page_bpai-reports' ) {

            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- admin-only date range filter; no state change.
            $date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : gmdate( 'Y-m-01' );
            $date_to   = isset( $_GET['date_to'] )   ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) )   : gmdate( 'Y-m-t' );
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            $db         = new BPAI_Database();
            $data       = $db->get_report_data( $date_from, $date_to );
            $by_service = $data['by_service'];
            if ( ! empty( $by_service ) ) {
                $chart_data = array(
                    'labels'  => array_map( function( $r ) { return $r->service_name ?: 'Unknown'; }, $by_service ),
                    'counts'  => array_map( function( $r ) { return (int) $r->bookings_count; }, $by_service ),
                    'revenue' => array_map( function( $r ) { return (float) $r->revenue; }, $by_service ),
                );
                wp_add_inline_script( 'chartjs', 'var bpaiServiceChartData = ' . wp_json_encode( $chart_data ) . ';', 'before' );
            }
        }

        wp_localize_script( 'bpai-admin', 'bpaiAdmin', array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'bpai_admin_nonce' ),
            'i18n'     => array(
                'confirmDelete'  => __( 'Are you sure you want to delete this?', 'bookpilot-ai' ),
                'confirmCancel'  => __( 'Are you sure you want to cancel this booking?', 'bookpilot-ai' ),
                'saving'         => __( 'Saving...', 'bookpilot-ai' ),
                'saved'          => __( 'Saved!', 'bookpilot-ai' ),
                'error'          => __( 'An error occurred. Please try again.', 'bookpilot-ai' ),
            ),
        ) );
    }

    // =========================================================================
    // PAGE RENDERERS
    // =========================================================================

    public function render_dashboard() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/dashboard.php';
    }

    public function render_bookings() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        // Restrict to the two known partial names to prevent path traversal.
        $allowed_views = array( 'booking-detail', 'bookings-list' );
        $view          = isset( $_GET['booking_id'] ) ? 'booking-detail' : 'bookings-list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! in_array( $view, $allowed_views, true ) ) {
            wp_die( esc_html__( 'Invalid view.', 'bookpilot-ai' ) );
        }
        include BPAI_PLUGIN_DIR . 'admin/partials/' . $view . '.php';
    }

    public function render_services() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/services.php';
    }

    public function render_staff() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/staff.php';
    }

    public function render_timeslots() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/timeslots.php';
    }

    public function render_calendar() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/calendar.php';
    }

    public function render_coupons() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/coupons.php';
    }

    public function render_reports() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/reports.php';
    }

    public function render_settings() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/settings.php';
    }

    public function render_customers() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/customers.php';
    }

    public function render_create_booking() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/booking-create.php';
    }

    public function render_categories() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/categories.php';
    }

    public function render_notifications() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/notifications.php';
    }

    public function render_notification_edit() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/notification-edit.php';
    }

    public function render_demo_data() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );
        include BPAI_PLUGIN_DIR . 'admin/partials/demo-data.php';
    }

    // =========================================================================
    // ADMIN NOTICE
    // =========================================================================

    public function activation_notice() {
        if ( get_transient( 'bpai_activated' ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            printf(
                wp_kses(
                    /* translators: %s = settings page URL */
                    __( 'BookPilot AI activated! <a href="%s">Configure your settings</a> to get started.', 'bookpilot-ai' ),
                    array( 'a' => array( 'href' => array() ) )
                ),
                esc_url( admin_url( 'admin.php?page=bpai-settings' ) )
            );
            echo '</p></div>';
            delete_transient( 'bpai_activated' );
        }
    }

    // =========================================================================
    // AJAX: BOOKINGS
    // =========================================================================

    public function handle_ajax_bpai_update_booking_status() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $status     = sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) );
        $manager    = new BPAI_Booking_Manager();
        $result     = $manager->update_booking_status( $booking_id, $status );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Status updated.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not update status.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_update_payment_status() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $booking_id     = absint( $_POST['booking_id'] ?? 0 );
        $payment_status = sanitize_text_field( wp_unslash( $_POST['payment_status'] ?? '' ) );
        $allowed        = array( 'unpaid', 'pending', 'paid', 'failed', 'refunded' );

        if ( ! in_array( $payment_status, $allowed, true ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid payment status.', 'bookpilot-ai' ) ) );
        }

        $db     = new BPAI_Database();
        $result = $db->update_booking( $booking_id, array( 'payment_status' => $payment_status ) );

        if ( $result !== false ) {
            wp_send_json_success( array( 'message' => __( 'Payment status updated.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not update payment status.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_get_booking_detail() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $db         = new BPAI_Database();
        $booking    = $db->get_booking( $booking_id );

        if ( $booking ) {
            // Enrich with service duration and customer record
            $service  = $db->get_service( $booking->service_id );
            $customer = $booking->customer_id ? $db->get_customer( (int) $booking->customer_id ) : null;

            wp_send_json_success( array(
                'booking'          => $booking,
                'service_duration' => $service ? (int) $service->duration : 0,
                'service_color'    => $service ? $service->color : '#3858e9',
                'customer'         => $customer,
                'currency'         => get_option( 'bpai_currency_symbol', '$' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Booking not found.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_booking() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $db         = new BPAI_Database();
        $result     = $db->delete_booking( $booking_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Booking deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete booking.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_reschedule_booking() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $booking_id = absint( $_POST['booking_id'] ?? 0 );
        $new_date   = sanitize_text_field( wp_unslash( $_POST['new_date'] ?? '' ) );
        $new_time   = sanitize_text_field( wp_unslash( $_POST['new_time'] ?? '' ) );
        $manager    = new BPAI_Booking_Manager();
        $result     = $manager->reschedule_booking( $booking_id, $new_date, $new_time );

        if ( $result['success'] ) {
            wp_send_json_success( array( 'message' => __( 'Booking rescheduled.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => $result['error'] ) );
        }
    }

    // =========================================================================
    // AJAX: SERVICES
    // =========================================================================

    public function handle_ajax_bpai_save_service() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db         = new BPAI_Database();
        $service_id = absint( $_POST['service_id'] ?? 0 );
        $data       = array(
            'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'description'   => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
            'price'         => floatval( $_POST['price'] ?? 0 ),
            'capacity'      => absint( $_POST['capacity'] ?? 1 ),
            'color'         => sanitize_hex_color( wp_unslash( $_POST['color'] ?? '#3858e9' ) ),
            'feature_image' => esc_url_raw( wp_unslash( $_POST['feature_image'] ?? '' ) ),
            'status'        => sanitize_text_field( wp_unslash( $_POST['status'] ?? 'active' ) ),
            'category_id'   => ! empty( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : null,
        );

        if ( empty( $data['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Service name is required.', 'bookpilot-ai' ) ) );
        }

        if ( $service_id > 0 ) {
            $result = $db->update_service( $service_id, $data );
            $id     = $service_id;
        } else {
            $result = $db->create_service( $data );
            $id     = $result;
        }

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Service saved.', 'bookpilot-ai' ), 'service_id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save service.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_service() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db         = new BPAI_Database();
        $service_id = absint( $_POST['service_id'] ?? 0 );
        $result     = $db->delete_service( $service_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Service deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete service.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // AJAX: STAFF
    // =========================================================================

    public function handle_ajax_bpai_save_staff() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db       = new BPAI_Database();
        $staff_id = absint( $_POST['staff_id'] ?? 0 );

        $services   = isset( $_POST['services'] ) ? array_map( 'absint', (array) $_POST['services'] ) : array();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nested array sanitized field-by-field in BPAI_Database::save_staff_schedules().
        $schedules  = isset( $_POST['schedules'] ) ? wp_unslash( (array) $_POST['schedules'] ) : array();

        $wp_user_mode = sanitize_text_field( wp_unslash( $_POST['wp_user_mode'] ?? 'none' ) );
        $user_id      = 0;

        if ( 'existing' === $wp_user_mode ) {
            $user_id = absint( $_POST['user_id'] ?? 0 );
            if ( $user_id && ! get_userdata( $user_id ) ) {
                wp_send_json_error( array( 'message' => __( 'Selected WordPress user does not exist.', 'bookpilot-ai' ) ) );
            }
        } elseif ( 'create' === $wp_user_mode ) {
            $new_username = sanitize_user( wp_unslash( $_POST['new_wp_username'] ?? '' ) );
            $new_email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
            // Passwords must not be altered by sanitisation; only unslashed.
            $new_password = isset( $_POST['new_wp_password'] ) ? (string) wp_unslash( $_POST['new_wp_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw password intentionally not sanitised.

            if ( empty( $new_username ) ) {
                wp_send_json_error( array( 'message' => __( 'Username is required to create a new WordPress user.', 'bookpilot-ai' ) ) );
            }
            if ( username_exists( $new_username ) ) {
                wp_send_json_error( array( 'message' => __( 'That username is already taken.', 'bookpilot-ai' ) ) );
            }
            if ( empty( $new_password ) ) {
                $new_password = wp_generate_password( 12, true );
            }
            $created = wp_create_user( $new_username, $new_password, $new_email );
            if ( is_wp_error( $created ) ) {
                wp_send_json_error( array( 'message' => $created->get_error_message() ) );
            }
            $user_id = $created;
        }

        $data = array(
            'name'                 => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'email'                => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'phone'                => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'bio'                  => sanitize_textarea_field( wp_unslash( $_POST['bio'] ?? '' ) ),
            'photo'                => esc_url_raw( wp_unslash( $_POST['photo'] ?? '' ) ),
            'status'               => sanitize_text_field( wp_unslash( $_POST['status'] ?? 'active' ) ),
            'services'             => $services,
            'timeslot_template_id' => ! empty( $_POST['timeslot_template_id'] ) ? absint( $_POST['timeslot_template_id'] ) : null,
            'user_id'              => $user_id,
            'category_id'          => ! empty( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : null,
            'display_order'        => absint( $_POST['display_order'] ?? 0 ),
        );

        if ( empty( $data['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Staff name is required.', 'bookpilot-ai' ) ) );
        }

        if ( $staff_id > 0 ) {
            $result = $db->update_staff( $staff_id, $data );
            $id     = $staff_id;
        } else {
            $result = $db->create_staff( $data );
            $id     = $result;
        }

        if ( $result && ! empty( $schedules ) ) {
            $clean_schedules = array();
            foreach ( $schedules as $day => $sched ) {
                $clean_schedules[] = array(
                    'day_of_week' => absint( $day ),
                    'start_time'  => sanitize_text_field( $sched['start_time'] ?? '09:00:00' ),
                    'end_time'    => sanitize_text_field( $sched['end_time'] ?? '17:00:00' ),
                    'is_day_off'  => absint( $sched['is_day_off'] ?? 0 ),
                );
            }
            $db->save_staff_schedules( $id, $clean_schedules );
        }

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Staff member saved.', 'bookpilot-ai' ), 'staff_id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save staff member.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_staff() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db       = new BPAI_Database();
        $staff_id = absint( $_POST['staff_id'] ?? 0 );
        $result   = $db->delete_staff( $staff_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Staff member deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete staff member.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // AJAX: SETTINGS
    // =========================================================================

    public function handle_ajax_bpai_save_settings() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $fields = array(
            'company_name'               => 'sanitize_text_field',
            'timezone'                   => 'sanitize_text_field',
            'date_format'                => 'sanitize_text_field',
            'time_format'                => 'sanitize_text_field',
            'booking_lead_time'          => 'absint',
            'max_advance_days'           => 'absint',
            'currency'                   => 'sanitize_text_field',
            'currency_symbol'            => 'sanitize_text_field',
            'enable_paypal'              => 'absint',
            'paypal_email'               => 'sanitize_email',
            'paypal_sandbox'             => 'absint',
            'enable_stripe'              => 'absint',
            'stripe_publishable_key'     => 'sanitize_text_field',
            'stripe_secret_key'          => 'sanitize_text_field',
            'stripe_webhook_secret'      => 'sanitize_text_field',
            'enable_cash'                => 'absint',
            'enable_email_notifications' => 'absint',
            'admin_email'                => 'sanitize_email',
            'confirmation_subject'       => 'sanitize_text_field',
            'confirmation_template'      => 'sanitize_textarea_field',
            'reminder_subject'           => 'sanitize_text_field',
            'reminder_template'          => 'sanitize_textarea_field',
            'cancellation_subject'       => 'sanitize_text_field',
            'cancellation_template'      => 'sanitize_textarea_field',
            'enable_coupons'             => 'absint',
            'enable_user_accounts'       => 'absint',
            'enable_woocommerce'         => 'absint',
            'google_calendar_api_key'    => 'sanitize_text_field',
        );

        // Checkbox fields must be explicitly saved as 0 when unchecked (not present in POST)
        $checkbox_fields = array(
            'enable_paypal', 'paypal_sandbox', 'enable_stripe',
            'enable_cash', 'enable_email_notifications', 'enable_coupons', 'enable_user_accounts',
            'enable_woocommerce',
        );

        foreach ( $fields as $key => $sanitizer ) {
            if ( in_array( $key, $checkbox_fields, true ) ) {
                update_option( 'bpai_' . $key, ! empty( $_POST[ $key ] ) && $_POST[ $key ] !== '0' ? 1 : 0 );
            } elseif ( isset( $_POST[ $key ] ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via the $sanitizer callable (e.g. sanitize_text_field, sanitize_email).
                update_option( 'bpai_' . $key, $sanitizer( wp_unslash( $_POST[ $key ] ) ) );
            }
        }

        wp_send_json_success( array( 'message' => __( 'Settings saved.', 'bookpilot-ai' ) ) );
    }

    public function handle_ajax_bpai_send_test_email() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $to      = sanitize_email( get_option( 'bpai_admin_email', get_option( 'admin_email' ) ) );
        $company = get_option( 'bpai_company_name', get_bloginfo( 'name' ) );
        $subject = sprintf( '[%s] Test Email', $company );

        $body = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:30px;background:#f4f4f4;">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:8px;padding:30px;">
  <h2 style="color:#27ae60;margin-top:0;">Test Email</h2>
  <p>This is a test email from <strong>' . esc_html( $company ) . '</strong>.</p>
  <p>If you received this, your WordPress email (wp_mail) is working correctly.</p>
  <p style="color:#999;font-size:12px;">Sent at: ' . current_time( 'Y-m-d H:i:s' ) . '</p>
</div></body></html>';

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $company . ' <' . get_option( 'admin_email' ) . '>',
        );

        // Capture wp_mail_failed errors
        $mail_error = '';
        $fail_cb    = function( $error ) use ( &$mail_error ) {
            $mail_error = $error->get_error_message();
        };
        add_action( 'wp_mail_failed', $fail_cb );

        $sent = wp_mail( $to, $subject, $body, $headers );

        remove_action( 'wp_mail_failed', $fail_cb );

        if ( $sent ) {
                /* translators: %s is the recipient email address */
            wp_send_json_success( array( 'message' => sprintf( __( 'Test email sent to %s. Please check your inbox.', 'bookpilot-ai' ), $to ) ) );
        } else {
            $err_msg = $mail_error ?: __( 'wp_mail() returned false. Check your server mail configuration or install an SMTP plugin (e.g. WP Mail SMTP).', 'bookpilot-ai' );
            wp_send_json_error( array( 'message' => $err_msg ) );
        }
    }

    // =========================================================================
    // AJAX: REPORTS
    // =========================================================================

    public function handle_ajax_bpai_get_reports_data() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $date_from = sanitize_text_field( wp_unslash( $_POST['date_from'] ?? gmdate( 'Y-m-01' ) ) );
        $date_to   = sanitize_text_field( wp_unslash( $_POST['date_to'] ?? gmdate( 'Y-m-t' ) ) );
        $db        = new BPAI_Database();
        $data      = $db->get_report_data( $date_from, $date_to );

        wp_send_json_success( $data );
    }

    public function handle_ajax_bpai_export_bookings_csv() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );

        $date_from = sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) );
        $date_to   = sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) );
        $db        = new BPAI_Database();

        $args = array( 'per_page' => 9999, 'page' => 1 );
        if ( $date_from ) $args['date_from'] = $date_from;
        if ( $date_to )   $args['date_to']   = $date_to;

        $bookings = $db->get_bookings( $args );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=bookings-' . gmdate( 'Y-m-d' ) . '.csv' );

        $output = fopen( 'php://output', 'w' );
        fputcsv( $output, array( 'ID', 'Customer', 'Email', 'Phone', 'Service', 'Staff', 'Date', 'Start Time', 'End Time', 'Status', 'Payment Status', 'Total Price', 'Notes', 'Created At' ) );

        foreach ( $bookings as $booking ) {
            fputcsv( $output, array(
                $booking->id,
                $booking->customer_name,
                $booking->customer_email,
                $booking->customer_phone,
                $booking->service_name,
                $booking->staff_name,
                $booking->booking_date,
                $booking->start_time,
                $booking->end_time,
                $booking->status,
                $booking->payment_status,
                $booking->total_price,
                $booking->notes,
                $booking->created_at,
            ) );
        }

        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- writing to php://output for CSV download; WP_Filesystem does not support this stream.
        exit;
    }

    // =========================================================================
    // AJAX: COUPONS
    // =========================================================================

    public function handle_ajax_bpai_save_coupon() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db   = new BPAI_Database();
        $data = array(
            'code'           => sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ),
            'discount_type'  => sanitize_text_field( wp_unslash( $_POST['discount_type'] ?? 'percent' ) ),
            'discount_value' => floatval( $_POST['discount_value'] ?? 0 ),
            'min_amount'     => floatval( $_POST['min_amount'] ?? 0 ),
            'max_uses'       => absint( $_POST['max_uses'] ?? 0 ),
            'expiry_date'    => sanitize_text_field( wp_unslash( $_POST['expiry_date'] ?? '' ) ),
            'status'         => sanitize_text_field( wp_unslash( $_POST['status'] ?? 'active' ) ),
        );

        if ( empty( $data['code'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Coupon code is required.', 'bookpilot-ai' ) ) );
        }

        $result = $db->create_coupon( $data );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Coupon saved.', 'bookpilot-ai' ), 'coupon_id' => $result ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save coupon. Code may already exist.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_coupon() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db        = new BPAI_Database();
        $coupon_id = absint( $_POST['coupon_id'] ?? 0 );
        $result    = $db->delete_coupon( $coupon_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Coupon deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete coupon.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // AJAX: HOLIDAYS
    // =========================================================================

    public function handle_ajax_bpai_save_holiday() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db   = new BPAI_Database();
        $data = array(
            'date'     => sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ),
            'reason'   => sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) ),
            'staff_id' => ! empty( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : null,
        );

        $result = $db->create_holiday( $data );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Holiday saved.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save holiday.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_holiday() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db         = new BPAI_Database();
        $holiday_id = absint( $_POST['holiday_id'] ?? 0 );
        $result     = $db->delete_holiday( $holiday_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Holiday deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete holiday.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // AJAX: TIMESLOT TEMPLATES
    // =========================================================================

    public function handle_ajax_bpai_save_timeslot() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $template_id = absint( $_POST['template_id'] ?? 0 );

        $days = isset( $_POST['days'] ) ? array_map( 'absint', (array) $_POST['days'] ) : array();

        $start_time = sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) );
        $end_time   = sanitize_text_field( wp_unslash( $_POST['end_time'] ?? '' ) );

        $data = array(
            'name'          => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'days'          => $days,
            'start_time'    => ! empty( $start_time ) ? $start_time : '09:00:00',
            'end_time'      => ! empty( $end_time )   ? $end_time   : '17:00:00',
            'slot_duration' => absint( $_POST['slot_duration'] ?? 30 ),
        );

        if ( empty( $data['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Template name is required.', 'bookpilot-ai' ) ) );
        }

        if ( empty( $data['days'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Please select at least one day.', 'bookpilot-ai' ) ) );
        }

        if ( $template_id > 0 ) {
            $result = $db->update_timeslot_template( $template_id, $data );
            $id     = $template_id;
        } else {
            $result = $db->create_timeslot_template( $data );
            $id     = $result;
        }

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Time slot template saved.', 'bookpilot-ai' ), 'template_id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save time slot template.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_timeslot() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $template_id = absint( $_POST['template_id'] ?? 0 );
        $result      = $db->delete_timeslot_template( $template_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Time slot template deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete time slot template.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // AJAX: CALENDAR EVENTS
    // =========================================================================

    /**
     * Return all bookings formatted as FullCalendar events JSON.
     * Accepts optional date_from / date_to filters via POST.
     */
    public function handle_ajax_bpai_get_calendar_events() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $date_from = sanitize_text_field( wp_unslash( $_POST['date_from'] ?? gmdate( 'Y-m-01', strtotime( '-3 months' ) ) ) );
        $date_to   = sanitize_text_field( wp_unslash( $_POST['date_to']   ?? gmdate( 'Y-m-t', strtotime( '+6 months' ) ) ) );
        $staff_id  = absint( $_POST['staff_id']   ?? 0 );
        $service_id = absint( $_POST['service_id'] ?? 0 );

        $db   = new BPAI_Database();
        $args = array(
            'per_page'  => 9999,
            'date_from' => $date_from,
            'date_to'   => $date_to,
        );
        if ( $staff_id )   $args['staff_id']   = $staff_id;
        if ( $service_id ) $args['service_id'] = $service_id;

        $bookings = $db->get_bookings( $args );

        $status_colors = array(
            'pending'   => '#f39c12',
            'confirmed' => '#27ae60',
            'cancelled' => '#e74c3c',
            'completed' => '#3858e9',
        );

        $events = array();
        foreach ( $bookings as $booking ) {
            $color    = $status_colors[ $booking->status ] ?? '#95a5a6';
            $events[] = array(
                'id'              => $booking->id,
                'title'           => $booking->customer_name . ' — ' . ( $booking->service_name ?? '' ),
                'start'           => $booking->booking_date . 'T' . $booking->start_time,
                'end'             => $booking->booking_date . 'T' . $booking->end_time,
                'backgroundColor' => $color,
                'borderColor'     => $color,
                'extendedProps'   => array(
                    'booking_id'     => $booking->id,
                    'customer_name'  => $booking->customer_name,
                    'customer_email' => $booking->customer_email,
                    'customer_phone' => $booking->customer_phone,
                    'service_name'   => $booking->service_name,
                    'staff_name'     => $booking->staff_name,
                    'status'         => $booking->status,
                    'payment_status' => $booking->payment_status,
                    'payment_method' => $booking->payment_method,
                    'total_price'    => $booking->total_price,
                    'start_time'     => substr( $booking->start_time, 0, 5 ),
                    'end_time'       => substr( $booking->end_time, 0, 5 ),
                ),
            );
        }

        wp_send_json_success( array( 'events' => $events ) );
    }

    // =========================================================================
    // CATEGORIES
    // =========================================================================

    public function handle_ajax_bpai_save_category() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $category_id = absint( $_POST['category_id'] ?? 0 );

        $data = array(
            'name'        => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'type'        => sanitize_text_field( wp_unslash( $_POST['type'] ?? 'both' ) ),
            'color'       => sanitize_hex_color( wp_unslash( $_POST['color'] ?? '#6c757d' ) ),
            'description' => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
        );

        if ( empty( $data['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Category name is required.', 'bookpilot-ai' ) ) );
        }

        if ( $category_id > 0 ) {
            $result = $db->update_category( $category_id, $data );
            $id     = $category_id;
        } else {
            $result = $db->create_category( $data );
            $id     = $result;
        }

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Category saved.', 'bookpilot-ai' ), 'category_id' => $id, 'name' => $data['name'], 'color' => $data['color'] ?? '#6c757d' ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save category.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_category() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $category_id = absint( $_POST['category_id'] ?? 0 );
        $result      = $db->delete_category( $category_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Category deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete category.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // NOTIFICATIONS
    // =========================================================================

    public function handle_ajax_bpai_save_notification() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db              = new BPAI_Database();
        $notification_id = absint( $_POST['notification_id'] ?? 0 );

        $data = array(
            'name'               => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'trigger_event'      => sanitize_text_field( wp_unslash( $_POST['trigger_event'] ?? 'custom' ) ),
            'recipients'         => sanitize_text_field( wp_unslash( $_POST['recipients'] ?? ( $_POST['recipient'] ?? 'customer' ) ) ),
            'custom_email'       => sanitize_email( wp_unslash( $_POST['custom_email'] ?? '' ) ),
            'subject'            => sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ),
            'body'               => wp_kses_post( wp_unslash( $_POST['body'] ?? '' ) ),
            'enabled'            => ! empty( $_POST['enabled'] ) ? 1 : 0,
            'timing_type'        => sanitize_text_field( wp_unslash( $_POST['timing_type'] ?? 'immediate' ) ),
            'timing_offset'      => absint( $_POST['timing_offset'] ?? 0 ),
            'appointment_status' => sanitize_text_field( wp_unslash( $_POST['appointment_status'] ?? 'any' ) ),
            'services'           => sanitize_text_field( wp_unslash( $_POST['services'] ?? '' ) ),
            'send_only'          => ! empty( $_POST['send_only'] ) ? 1 : 0,
        );

        if ( empty( $data['name'] ) || empty( $data['subject'] ) || empty( trim( $data['body'] ) ) ) {
            wp_send_json_error( array( 'message' => __( 'Name, subject and message are required.', 'bookpilot-ai' ) ) );
        }

        if ( $notification_id > 0 ) {
            $result = $db->update_notification( $notification_id, $data );
            $id     = $notification_id;
        } else {
            $data['is_custom'] = 1;
            $result            = $db->create_notification( $data );
            $id                = $result;
        }

        if ( $result !== false ) {
            wp_send_json_success( array( 'message' => __( 'Notification saved.', 'bookpilot-ai' ), 'notification_id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save notification.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_delete_notification() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db = new BPAI_Database();
        $id = absint( $_POST['notification_id'] ?? 0 );

        if ( $db->delete_notification( $id ) ) {
            wp_send_json_success( array( 'message' => __( 'Notification deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete notification.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_toggle_notification() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db      = new BPAI_Database();
        $id      = absint( $_POST['notification_id'] ?? 0 );
        $enabled = ! empty( $_POST['enabled'] );

        if ( $db->set_notification_enabled( $id, $enabled ) ) {
            wp_send_json_success( array( 'message' => __( 'Updated.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not update notification.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_send_test_notification() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $id = absint( $_POST['notification_id'] ?? 0 );
        $to = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
        if ( empty( $to ) ) {
            $current = wp_get_current_user();
            $to      = $current->user_email;
        }

        $notifications = new BPAI_Notifications();
        if ( $notifications->send_test( $id, $to ) ) {
            /* translators: %s: email address */
            wp_send_json_success( array( 'message' => sprintf( __( 'Test email sent to %s.', 'bookpilot-ai' ), $to ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not send test email. Check the address and your mail setup.', 'bookpilot-ai' ) ) );
        }
    }

    // =========================================================================
    // CUSTOMERS
    // =========================================================================

    public function handle_ajax_bpai_save_customer() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $customer_id = absint( $_POST['customer_id'] ?? 0 );

        $data = array(
            'name'             => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'email'            => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'phone'            => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'date_of_birth'    => sanitize_text_field( wp_unslash( $_POST['date_of_birth'] ?? '' ) ),
            'country'          => sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ),
            'state'            => sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) ),
            'postal_code'      => sanitize_text_field( wp_unslash( $_POST['postal_code'] ?? '' ) ),
            'city'             => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
            'street_address'   => sanitize_text_field( wp_unslash( $_POST['street_address'] ?? '' ) ),
            'street_address_2' => sanitize_text_field( wp_unslash( $_POST['street_address_2'] ?? '' ) ),
            'street_number'    => sanitize_text_field( wp_unslash( $_POST['street_number'] ?? '' ) ),
            'tags'             => sanitize_text_field( wp_unslash( $_POST['tags'] ?? '' ) ),
            'profile_image'    => esc_url_raw( wp_unslash( $_POST['profile_image'] ?? '' ) ),
            'notes'            => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'wp_user_id'       => absint( $_POST['wp_user_id'] ?? 0 ),
        );

        if ( empty( $data['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Customer name is required.', 'bookpilot-ai' ) ) );
        }
        if ( empty( $data['email'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Customer email is required.', 'bookpilot-ai' ) ) );
        }

        if ( $customer_id > 0 ) {
            $result = $db->update_customer( $customer_id, $data );
            $id     = $customer_id;
        } else {
            $result = $db->create_customer( $data );
            $id     = $result;
        }

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Customer saved.', 'bookpilot-ai' ), 'customer_id' => $id ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not save customer. Email may already exist.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_export_customers_csv() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );

        $db        = new BPAI_Database();
        $customers = $db->get_customers( array( 'per_page' => 99999, 'page' => 1 ) );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=customers-' . gmdate( 'Y-m-d' ) . '.csv' );

        $output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv( $output, array( 'ID', 'Name', 'Email', 'Phone', 'Date of Birth', 'Tags', 'Street Number', 'Street Address', 'Additional Address', 'City', 'Postal Code', 'State', 'Country', 'Notes', 'WP User ID', 'Created At' ) );
        foreach ( $customers as $c ) {
            fputcsv( $output, array(
                $c->id,
                $c->name,
                $c->email,
                $c->phone,
                $c->date_of_birth ?? '',
                $c->tags ?? '',
                $c->street_number ?? '',
                $c->street_address ?? '',
                $c->street_address_2 ?? '',
                $c->city ?? '',
                $c->postal_code ?? '',
                $c->state ?? '',
                $c->country ?? '',
                $c->notes,
                $c->wp_user_id,
                $c->created_at,
            ) );
        }
        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    public function handle_ajax_bpai_import_customers_csv() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file uploaded.', 'bookpilot-ai' ) ) );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- tmp_name is a server path
        $tmp = $_FILES['csv_file']['tmp_name'];
        $handle = fopen( $tmp, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        if ( ! $handle ) {
            wp_send_json_error( array( 'message' => __( 'Could not read file.', 'bookpilot-ai' ) ) );
        }

        $db      = new BPAI_Database();
        $header  = null;
        $imported = 0;
        $skipped  = 0;

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            if ( ! $header ) { $header = array_map( 'strtolower', array_map( 'trim', $row ) ); continue; }
            $map = array_combine( $header, $row );

            $email = sanitize_email( $map['email'] ?? '' );
            if ( ! $email ) { $skipped++; continue; }

            $data = array(
                'name'             => sanitize_text_field( $map['name'] ?? '' ),
                'email'            => $email,
                'phone'            => sanitize_text_field( $map['phone'] ?? '' ),
                'date_of_birth'    => sanitize_text_field( $map['date of birth'] ?? $map['date_of_birth'] ?? '' ),
                'tags'             => sanitize_text_field( $map['tags'] ?? '' ),
                'street_number'    => sanitize_text_field( $map['street number'] ?? $map['street_number'] ?? '' ),
                'street_address'   => sanitize_text_field( $map['street address'] ?? $map['street_address'] ?? '' ),
                'street_address_2' => sanitize_text_field( $map['additional address'] ?? $map['street_address_2'] ?? '' ),
                'city'             => sanitize_text_field( $map['city'] ?? '' ),
                'postal_code'      => sanitize_text_field( $map['postal code'] ?? $map['postal_code'] ?? '' ),
                'state'            => sanitize_text_field( $map['state'] ?? '' ),
                'country'          => sanitize_text_field( $map['country'] ?? '' ),
                'notes'            => sanitize_textarea_field( $map['notes'] ?? '' ),
                'wp_user_id'       => absint( $map['wp user id'] ?? $map['wp_user_id'] ?? 0 ),
            );

            $result = $db->get_or_create_customer( $data );
            $result ? $imported++ : $skipped++;
        }
        fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        wp_send_json_success( array(
            'message' => sprintf(
                /* translators: 1: imported count, 2: skipped count */
                __( 'Import complete. %1$d imported / updated, %2$d skipped.', 'bookpilot-ai' ),
                $imported, $skipped
            ),
        ) );
    }

    public function handle_ajax_bpai_delete_customer() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $customer_id = absint( $_POST['customer_id'] ?? 0 );
        $result      = $db->delete_customer( $customer_id );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Customer deleted.', 'bookpilot-ai' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Could not delete customer.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_export_staff_csv() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Access denied.', 'bookpilot-ai' ) );

        $db         = new BPAI_Database();
        $staff_list = $db->get_staff_list();

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=staff-' . gmdate( 'Y-m-d' ) . '.csv' );

        $output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fputcsv( $output, array( 'ID', 'Name', 'Email', 'Phone', 'Bio', 'Photo', 'Status', 'WP User ID', 'Category ID', 'Timeslot Template ID' ) );
        foreach ( $staff_list as $s ) {
            fputcsv( $output, array(
                $s->id,
                $s->name,
                $s->email,
                $s->phone,
                $s->bio,
                $s->photo,
                $s->status,
                $s->user_id ?? 0,
                $s->category_id ?? '',
                $s->timeslot_template_id ?? '',
            ) );
        }
        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    public function handle_ajax_bpai_import_staff_csv() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file uploaded.', 'bookpilot-ai' ) ) );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $tmp    = $_FILES['csv_file']['tmp_name'];
        $handle = fopen( $tmp, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        if ( ! $handle ) {
            wp_send_json_error( array( 'message' => __( 'Could not read file.', 'bookpilot-ai' ) ) );
        }

        $db       = new BPAI_Database();
        $header   = null;
        $imported = 0;
        $skipped  = 0;

        while ( ( $row = fgetcsv( $handle ) ) !== false ) {
            if ( ! $header ) { $header = array_map( 'strtolower', array_map( 'trim', $row ) ); continue; }
            $map = array_combine( $header, $row );

            $name = sanitize_text_field( $map['name'] ?? '' );
            if ( ! $name ) { $skipped++; continue; }

            $data = array(
                'name'                 => $name,
                'email'                => sanitize_email( $map['email'] ?? '' ),
                'phone'                => sanitize_text_field( $map['phone'] ?? '' ),
                'bio'                  => sanitize_textarea_field( $map['bio'] ?? '' ),
                'photo'                => esc_url_raw( $map['photo'] ?? '' ),
                'status'               => in_array( $map['status'] ?? '', array( 'active', 'inactive' ), true ) ? $map['status'] : 'active',
                'user_id'              => absint( $map['wp user id'] ?? $map['user_id'] ?? 0 ),
                'category_id'          => ! empty( $map['category id'] ?? $map['category_id'] ?? '' ) ? absint( $map['category id'] ?? $map['category_id'] ) : null,
                'timeslot_template_id' => ! empty( $map['timeslot template id'] ?? $map['timeslot_template_id'] ?? '' ) ? absint( $map['timeslot template id'] ?? $map['timeslot_template_id'] ) : null,
            );

            $result = $db->create_staff( $data );
            $result ? $imported++ : $skipped++;
        }
        fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        wp_send_json_success( array(
            'message' => sprintf(
                /* translators: 1: imported count, 2: skipped count */
                __( 'Import complete. %1$d imported, %2$d skipped.', 'bookpilot-ai' ),
                $imported, $skipped
            ),
        ) );
    }

    // =========================================================================
    // DEMO DATA SEEDER
    // =========================================================================

    public function handle_ajax_bpai_seed_demo_data() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => 'Access denied.' ) );

        require_once BPAI_PLUGIN_DIR . 'includes/class-demo-seeder.php';
        $seeder = new BPAI_Demo_Seeder();
        $result = $seeder->run();

        wp_send_json_success( array(
            'message' => $result['success']
                ? __( 'Demo data seeded successfully!', 'bookpilot-ai' )
                : __( 'Seeder finished with errors.', 'bookpilot-ai' ),
            'log'     => $result['log'],
        ) );
    }

    // =========================================================================
    // ADMIN BOOKING CREATION
    // =========================================================================

    public function handle_ajax_bpai_admin_get_day_slots() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $date       = sanitize_text_field( wp_unslash( $_POST['date']       ?? '' ) );
        $staff_id   = absint( $_POST['staff_id']   ?? 0 );
        $service_id = absint( $_POST['service_id'] ?? 0 );

        if ( ! $date ) wp_send_json_error( array( 'message' => 'Missing date.' ) );

        $db           = new BPAI_Database();
        $availability = new BPAI_Availability();

        // Determine which staff to show
        if ( $staff_id ) {
            $staff_list = array_filter( array( $db->get_staff( $staff_id ) ) );
        } elseif ( $service_id ) {
            $staff_list = $db->get_staff_by_service( $service_id );
        } else {
            $staff_list = $db->get_staff_list( 'active' );
        }

        $groups = array();
        $total  = 0;

        foreach ( (array) $staff_list as $staff ) {
            if ( empty( $staff ) ) continue;

            // Determine which service to use for duration
            $svc_id = $service_id;
            if ( ! $svc_id ) {
                $svc_ids = $db->get_staff_service_ids( $staff->id );
                $svc_id  = ! empty( $svc_ids ) ? absint( $svc_ids[0] ) : 0;
            }
            if ( ! $svc_id ) continue;

            $service   = $db->get_service( $svc_id );
            $raw_slots = $availability->get_available_slots( $svc_id, $staff->id, $date );

            $avail = array();
            foreach ( $raw_slots as $slot ) {
                if ( ! empty( $slot['available'] ) ) {
                    $avail[] = array( 'start' => $slot['start_time'], 'end' => $slot['end_time'] );
                }
            }

            if ( empty( $avail ) ) continue;

            $total += count( $avail );
            $groups[] = array(
                'staff_id'    => $staff->id,
                'staff_name'  => $staff->name,
                'photo'       => $staff->photo ?? '',
                'service_id'  => $svc_id,
                'service_name'=> $service ? $service->name : '',
                'slots'       => $avail,
            );
        }

        wp_send_json_success( array( 'groups' => $groups, 'total' => $total ) );
    }

    public function handle_ajax_bpai_admin_get_staff_by_service() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $service_id = absint( $_POST['service_id'] ?? 0 );
        $db         = new BPAI_Database();
        $staff      = $db->get_staff_by_service( $service_id );
        wp_send_json_success( array( 'staff' => $staff ) );
    }

    public function handle_ajax_bpai_admin_get_slots() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $service_id = absint( $_POST['service_id'] ?? 0 );
        $staff_id   = absint( $_POST['staff_id'] ?? 0 );
        $date       = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) );

        if ( ! $service_id || ! $date ) {
            wp_send_json_error( array( 'message' => __( 'Missing service or date.', 'bookpilot-ai' ) ) );
        }

        $availability = new BPAI_Availability();
        $raw_slots    = $availability->get_available_slots( $service_id, $staff_id, $date );

        // Normalise keys and filter to available-only
        $slots = array();
        foreach ( $raw_slots as $slot ) {
            if ( empty( $slot['available'] ) ) continue;
            $slots[] = array(
                'start' => $slot['start_time'],
                'end'   => $slot['end_time'],
            );
        }

        wp_send_json_success( array( 'slots' => $slots ) );
    }

    public function handle_ajax_bpai_admin_create_booking() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $customer_ids = isset( $_POST['customer_ids'] ) ? array_map( 'absint', (array) $_POST['customer_ids'] ) : array();

        if ( empty( $customer_ids ) ) {
            wp_send_json_error( array( 'message' => __( 'Please select at least one customer.', 'bookpilot-ai' ) ) );
        }

        $db      = new BPAI_Database();
        $manager = new BPAI_Booking_Manager();
        $created = array();
        $errors  = array();

        foreach ( $customer_ids as $cid ) {
            $customer = $db->get_customer( $cid );
            if ( ! $customer ) continue;

            $data = array(
                'service_id'     => absint( $_POST['service_id'] ?? 0 ),
                'staff_id'       => absint( $_POST['staff_id'] ?? 0 ),
                'customer_name'  => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'booking_date'   => sanitize_text_field( wp_unslash( $_POST['booking_date'] ?? '' ) ),
                'start_time'     => sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) ),
                'payment_method' => sanitize_text_field( wp_unslash( $_POST['payment_method'] ?? 'cash' ) ),
                'notes'          => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
                'status'         => 'confirmed',
            );

            $result = $manager->create_booking( $data );
            if ( $result['success'] ) {
                $created[] = $result['booking_id'];

                // Send notification if requested
                if ( ! empty( $_POST['notify_customer'] ) ) {
                    $notifications = new BPAI_Notifications();
                    $notifications->send_booking_confirmation( $result['booking_id'] );
                }
            } else {
                $errors[] = $customer->name . ': ' . $result['error'];
            }
        }

        if ( ! empty( $created ) ) {
            wp_send_json_success( array(
                'message'    => sprintf(
                    /* translators: %d = number of bookings created */
                    _n( '%d booking created.', '%d bookings created.', count( $created ), 'bookpilot-ai' ),
                    count( $created )
                ),
                'booking_ids' => $created,
                'errors'      => $errors,
            ) );
        } else {
            wp_send_json_error( array( 'message' => implode( ' ', $errors ) ?: __( 'Could not create booking.', 'bookpilot-ai' ) ) );
        }
    }

    public function handle_ajax_bpai_get_customer_bookings() {
        check_ajax_referer( 'bpai_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => __( 'Access denied.', 'bookpilot-ai' ) ) );

        $db          = new BPAI_Database();
        $customer_id = absint( $_POST['customer_id'] ?? 0 );
        $bookings    = $db->get_customer_bookings( $customer_id );
        $customer    = $db->get_customer( $customer_id );

        if ( ! $customer ) {
            wp_send_json_error( array( 'message' => __( 'Customer not found.', 'bookpilot-ai' ) ) );
        }

        wp_send_json_success( array( 'customer' => $customer, 'bookings' => $bookings ) );
    }
}
