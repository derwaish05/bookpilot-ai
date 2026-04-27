<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles plugin activation: database table creation and default options.
 *
 * Direct queries and schema changes here are intentional (activation/upgrade context).
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
 * phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
 */
class BPAI_Activator {

    /**
     * Run on plugin activation.
     */
    public static function activate() {
        self::create_tables();
        self::add_default_options();
        self::set_activation_flag();
    }

    /**
     * Create all required database tables using dbDelta.
     */
    private static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Bookings table
        $sql_bookings = "CREATE TABLE {$wpdb->prefix}bpai_bookings (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            service_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            staff_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            customer_name VARCHAR(255) NOT NULL DEFAULT '',
            customer_email VARCHAR(255) NOT NULL DEFAULT '',
            customer_phone VARCHAR(50) NOT NULL DEFAULT '',
            booking_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
            payment_method VARCHAR(50) NOT NULL DEFAULT '',
            total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            notes TEXT NOT NULL DEFAULT '',
            coupon_code VARCHAR(100) NOT NULL DEFAULT '',
            discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY service_id (service_id),
            KEY staff_id (staff_id),
            KEY booking_date (booking_date),
            KEY status (status)
        ) $charset_collate;";

        // Services table
        $sql_services = "CREATE TABLE {$wpdb->prefix}bpai_services (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            duration INT(11) NOT NULL DEFAULT 60,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            capacity INT(11) NOT NULL DEFAULT 1,
            color VARCHAR(20) NOT NULL DEFAULT '#3498db',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY status (status)
        ) $charset_collate;";

        // Staff table
        $sql_staff = "CREATE TABLE {$wpdb->prefix}bpai_staff (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            name VARCHAR(255) NOT NULL DEFAULT '',
            email VARCHAR(255) NOT NULL DEFAULT '',
            phone VARCHAR(50) NOT NULL DEFAULT '',
            bio TEXT NOT NULL DEFAULT '',
            photo VARCHAR(500) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $charset_collate;";

        // Staff-services pivot table
        $sql_staff_services = "CREATE TABLE {$wpdb->prefix}bpai_staff_services (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id BIGINT(20) UNSIGNED NOT NULL,
            service_id BIGINT(20) UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY staff_service (staff_id, service_id),
            KEY staff_id (staff_id),
            KEY service_id (service_id)
        ) $charset_collate;";

        // Staff schedules table
        $sql_schedules = "CREATE TABLE {$wpdb->prefix}bpai_staff_schedules (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id BIGINT(20) UNSIGNED NOT NULL,
            day_of_week TINYINT(1) NOT NULL DEFAULT 0,
            start_time TIME NOT NULL DEFAULT '09:00:00',
            end_time TIME NOT NULL DEFAULT '17:00:00',
            is_day_off TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY staff_id (staff_id),
            UNIQUE KEY staff_day (staff_id, day_of_week)
        ) $charset_collate;";

        // Holidays table
        $sql_holidays = "CREATE TABLE {$wpdb->prefix}bpai_holidays (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id BIGINT(20) UNSIGNED DEFAULT NULL,
            date DATE NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY staff_id (staff_id),
            KEY date (date)
        ) $charset_collate;";

        // Coupons table
        $sql_coupons = "CREATE TABLE {$wpdb->prefix}bpai_coupons (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(100) NOT NULL DEFAULT '',
            discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
            discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            min_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            max_uses INT(11) NOT NULL DEFAULT 0,
            used_count INT(11) NOT NULL DEFAULT 0,
            expiry_date DATE DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            PRIMARY KEY (id),
            UNIQUE KEY code (code),
            KEY status (status)
        ) $charset_collate;";

        // Timeslot templates table
        $sql_timeslots = "CREATE TABLE {$wpdb->prefix}bpai_timeslot_templates (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL DEFAULT '',
            days VARCHAR(255) NOT NULL DEFAULT '',
            start_time TIME NOT NULL DEFAULT '09:00:00',
            end_time TIME NOT NULL DEFAULT '17:00:00',
            slot_duration INT(11) NOT NULL DEFAULT 30,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        dbDelta( $sql_bookings );
        dbDelta( $sql_services );
        dbDelta( $sql_staff );
        dbDelta( $sql_staff_services );
        dbDelta( $sql_schedules );
        dbDelta( $sql_holidays );
        dbDelta( $sql_coupons );
        dbDelta( $sql_timeslots );

        // Add timeslot_template_id to staff table if it doesn't exist
        $columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_staff", 0 );
        if ( ! in_array( 'timeslot_template_id', $columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_staff ADD COLUMN timeslot_template_id BIGINT(20) UNSIGNED NULL DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        update_option( 'bpai_db_version', BPAI_VERSION );
    }

    /**
     * Add default plugin options.
     */
    private static function add_default_options() {
        $defaults = array(
            'company_name'             => get_bloginfo( 'name' ),
            'timezone'                 => get_option( 'timezone_string', 'UTC' ),
            'date_format'              => 'Y-m-d',
            'time_format'              => 'H:i',
            'slot_step'                => 30,
            'booking_lead_time'        => 60,
            'max_advance_days'         => 60,
            'currency'                 => 'USD',
            'currency_symbol'          => '$',
            'enable_paypal'            => 0,
            'paypal_email'             => '',
            'paypal_sandbox'           => 1,
            'enable_stripe'            => 0,
            'stripe_publishable_key'   => '',
            'stripe_secret_key'        => '',
            'enable_cash'              => 1,
            'enable_email_notifications' => 1,
            'admin_email'              => get_option( 'admin_email' ),
            'confirmation_subject'     => __( 'Booking Confirmation - {service_name}', 'bookpilot-ai' ),
            'confirmation_template'    => __( "Dear {customer_name},\n\nYour booking has been confirmed.\n\nService: {service_name}\nStaff: {staff_name}\nDate: {date}\nTime: {time}\nTotal: {price}\n\nThank you!", 'bookpilot-ai' ),
            'reminder_subject'         => __( 'Reminder: Your appointment tomorrow - {service_name}', 'bookpilot-ai' ),
            'reminder_template'        => __( "Dear {customer_name},\n\nThis is a reminder for your appointment tomorrow.\n\nService: {service_name}\nStaff: {staff_name}\nDate: {date}\nTime: {time}\n\nSee you soon!", 'bookpilot-ai' ),
            'cancellation_subject'     => __( 'Booking Cancelled - {service_name}', 'bookpilot-ai' ),
            'cancellation_template'    => __( "Dear {customer_name},\n\nYour booking has been cancelled.\n\nService: {service_name}\nDate: {date}\nTime: {time}\n\nWe apologize for any inconvenience.", 'bookpilot-ai' ),
            'enable_coupons'           => 1,
            'enable_user_accounts'     => 0,
            'google_calendar_api_key'  => '',
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( 'bpai_' . $key ) ) {
                add_option( 'bpai_' . $key, $value );
            }
        }
    }

    /**
     * Set activation transient flag for admin notice.
     */
    private static function set_activation_flag() {
        set_transient( 'bpai_activated', true, 5 );
    }

    /**
     * Run lightweight DB upgrades on every plugin load (idempotent).
     * Creates missing tables and columns for existing installations.
     */
    public static function maybe_upgrade() {
        global $wpdb;

        // Check if timeslot_templates table exists
        $table = $wpdb->prefix . 'bpai_timeslot_templates';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $charset_collate = $wpdb->get_charset_collate();
            $sql = "CREATE TABLE {$table} (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL DEFAULT '',
                days VARCHAR(255) NOT NULL DEFAULT '',
                start_time TIME NOT NULL DEFAULT '09:00:00',
                end_time TIME NOT NULL DEFAULT '17:00:00',
                slot_duration INT(11) NOT NULL DEFAULT 30,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) $charset_collate;";
            dbDelta( $sql );
        }

        // Check if timeslot_template_id column exists on staff table
        $columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_staff", 0 );
        if ( ! in_array( 'timeslot_template_id', $columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_staff ADD COLUMN timeslot_template_id BIGINT(20) UNSIGNED NULL DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Check if feature_image column exists on services table
        $svc_columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_services", 0 );
        if ( ! in_array( 'feature_image', $svc_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_services ADD COLUMN feature_image VARCHAR(500) NOT NULL DEFAULT '' AFTER color" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
    }

    /**
     * Insert default working hours for a newly created staff member.
     *
     * @param int $staff_id
     */
    public static function add_default_staff_schedules( $staff_id ) {
        global $wpdb;

        // Monday (1) through Friday (5): 09:00 - 17:00 | Saturday (6) and Sunday (0): day off
        $schedules = array();
        for ( $day = 0; $day <= 6; $day++ ) {
            $is_day_off = ( $day === 0 || $day === 6 ) ? 1 : 0;
            $schedules[] = array(
                'staff_id'    => absint( $staff_id ),
                'day_of_week' => $day,
                'start_time'  => '09:00:00',
                'end_time'    => '17:00:00',
                'is_day_off'  => $is_day_off,
            );
        }

        foreach ( $schedules as $schedule ) {
            $wpdb->replace(
                $wpdb->prefix . 'bpai_staff_schedules',
                $schedule,
                array( '%d', '%d', '%s', '%s', '%d' )
            );
        }
    }
}