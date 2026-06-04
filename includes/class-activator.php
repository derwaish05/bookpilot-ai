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
            color VARCHAR(20) NOT NULL DEFAULT '#3858e9',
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
            display_order INT(11) NOT NULL DEFAULT 0,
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

        // Customers table
        $sql_customers = "CREATE TABLE {$wpdb->prefix}bpai_customers (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            wp_user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            name VARCHAR(255) NOT NULL DEFAULT '',
            email VARCHAR(255) NOT NULL DEFAULT '',
            phone VARCHAR(50) NOT NULL DEFAULT '',
            date_of_birth DATE DEFAULT NULL,
            country VARCHAR(100) NOT NULL DEFAULT '',
            state VARCHAR(100) NOT NULL DEFAULT '',
            postal_code VARCHAR(20) NOT NULL DEFAULT '',
            city VARCHAR(100) NOT NULL DEFAULT '',
            street_address VARCHAR(255) NOT NULL DEFAULT '',
            street_address_2 VARCHAR(255) NOT NULL DEFAULT '',
            street_number VARCHAR(50) NOT NULL DEFAULT '',
            tags VARCHAR(500) NOT NULL DEFAULT '',
            profile_image VARCHAR(500) NOT NULL DEFAULT '',
            notes TEXT NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY email (email),
            KEY wp_user_id (wp_user_id)
        ) $charset_collate;";

        // Categories table
        $sql_categories = "CREATE TABLE {$wpdb->prefix}bpai_categories (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL DEFAULT '',
            type VARCHAR(20) NOT NULL DEFAULT 'both',
            color VARCHAR(20) NOT NULL DEFAULT '#6c757d',
            description TEXT NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY type (type)
        ) $charset_collate;";

        // Notifications table
        $sql_notifications = "CREATE TABLE {$wpdb->prefix}bpai_notifications (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL DEFAULT '',
            trigger_event VARCHAR(50) NOT NULL DEFAULT 'custom',
            recipient VARCHAR(20) NOT NULL DEFAULT 'customer',
            recipients VARCHAR(100) NOT NULL DEFAULT 'customer',
            custom_email VARCHAR(255) NOT NULL DEFAULT '',
            channel VARCHAR(20) NOT NULL DEFAULT 'email',
            subject VARCHAR(255) NOT NULL DEFAULT '',
            body LONGTEXT NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            timing_type VARCHAR(20) NOT NULL DEFAULT 'immediate',
            timing_offset INT(11) NOT NULL DEFAULT 0,
            appointment_status VARCHAR(20) NOT NULL DEFAULT 'any',
            services VARCHAR(255) NOT NULL DEFAULT '',
            send_only TINYINT(1) NOT NULL DEFAULT 0,
            is_custom TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY trigger_event (trigger_event),
            KEY enabled (enabled)
        ) $charset_collate;";

        // Notification send-log (dedupe for scheduled notifications)
        $sql_notification_log = "CREATE TABLE {$wpdb->prefix}bpai_notification_log (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            notification_id BIGINT(20) UNSIGNED NOT NULL,
            booking_id BIGINT(20) UNSIGNED NOT NULL,
            sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY notif_booking (notification_id, booking_id)
        ) $charset_collate;";

        dbDelta( $sql_bookings );
        dbDelta( $sql_services );
        dbDelta( $sql_staff );
        dbDelta( $sql_staff_services );
        dbDelta( $sql_schedules );
        dbDelta( $sql_holidays );
        dbDelta( $sql_coupons );
        dbDelta( $sql_timeslots );
        dbDelta( $sql_categories );
        dbDelta( $sql_customers );
        dbDelta( $sql_notifications );
        dbDelta( $sql_notification_log );

        self::seed_default_notifications();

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

        // Create customers table if it doesn't exist
        $cust_table = $wpdb->prefix . 'bpai_customers';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cust_table ) ) !== $cust_table ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $charset_collate = $wpdb->get_charset_collate();
            $sql = "CREATE TABLE {$cust_table} (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                wp_user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                name VARCHAR(255) NOT NULL DEFAULT '',
                email VARCHAR(255) NOT NULL DEFAULT '',
                phone VARCHAR(50) NOT NULL DEFAULT '',
                date_of_birth DATE DEFAULT NULL,
                country VARCHAR(100) NOT NULL DEFAULT '',
                state VARCHAR(100) NOT NULL DEFAULT '',
                postal_code VARCHAR(20) NOT NULL DEFAULT '',
                city VARCHAR(100) NOT NULL DEFAULT '',
                street_address VARCHAR(255) NOT NULL DEFAULT '',
                street_address_2 VARCHAR(255) NOT NULL DEFAULT '',
                street_number VARCHAR(50) NOT NULL DEFAULT '',
                tags VARCHAR(500) NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY email (email),
                KEY wp_user_id (wp_user_id)
            ) $charset_collate;";
            dbDelta( $sql );
        }

        // Add customer_id to bookings table if missing
        $booking_columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_bookings", 0 );
        if ( ! in_array( 'customer_id', $booking_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_bookings ADD COLUMN customer_id BIGINT(20) UNSIGNED NULL DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Add new customer columns if missing (for existing installs)
        $new_customer_cols = array(
            'date_of_birth'   => 'DATE DEFAULT NULL',
            'country'         => "VARCHAR(100) NOT NULL DEFAULT ''",
            'state'           => "VARCHAR(100) NOT NULL DEFAULT ''",
            'postal_code'     => "VARCHAR(20) NOT NULL DEFAULT ''",
            'city'            => "VARCHAR(100) NOT NULL DEFAULT ''",
            'street_address'  => "VARCHAR(255) NOT NULL DEFAULT ''",
            'street_address_2'=> "VARCHAR(255) NOT NULL DEFAULT ''",
            'street_number'   => "VARCHAR(50) NOT NULL DEFAULT ''",
            'tags'            => "VARCHAR(500) NOT NULL DEFAULT ''",
            'profile_image'   => "VARCHAR(500) NOT NULL DEFAULT ''",
        );
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'bpai_customers' ) ) === $wpdb->prefix . 'bpai_customers' ) {
            $cust_cols = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_customers", 0 );
            foreach ( $new_customer_cols as $col => $definition ) {
                if ( ! in_array( $col, $cust_cols, true ) ) {
                    $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_customers ADD COLUMN {$col} {$definition}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- identifiers are hardcoded, not user input.
                }
            }
        }

        // Fix timeslot template days stored as comma-separated (migrate to JSON)
        $bad_templates = $wpdb->get_results( "SELECT id, days FROM {$wpdb->prefix}bpai_timeslot_templates WHERE days NOT LIKE '[%'" );
        foreach ( (array) $bad_templates as $tpl ) {
            $days_arr = array_values( array_filter( array_map( 'intval', array_map( 'trim', explode( ',', $tpl->days ) ) ) ) );
            $wpdb->update( $wpdb->prefix . 'bpai_timeslot_templates', array( 'days' => wp_json_encode( $days_arr ) ), array( 'id' => (int) $tpl->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        // Create categories table if it doesn't exist
        $cat_table = $wpdb->prefix . 'bpai_categories';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cat_table ) ) !== $cat_table ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $charset_collate = $wpdb->get_charset_collate();
            $sql = "CREATE TABLE {$cat_table} (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL DEFAULT '',
                type VARCHAR(20) NOT NULL DEFAULT 'both',
                color VARCHAR(20) NOT NULL DEFAULT '#6c757d',
                description TEXT NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY type (type)
            ) $charset_collate;";
            dbDelta( $sql );
        }

        // Add category_id to services table if missing
        $svc_columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_services", 0 );
        if ( ! in_array( 'category_id', $svc_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_services ADD COLUMN category_id BIGINT(20) UNSIGNED NULL DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Add category_id to staff table if missing
        $staff_columns = $wpdb->get_col( "DESCRIBE {$wpdb->prefix}bpai_staff", 0 );
        if ( ! in_array( 'category_id', $staff_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_staff ADD COLUMN category_id BIGINT(20) UNSIGNED NULL DEFAULT NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Add display_order to staff table if missing (manual ordering for the Staff widget)
        if ( ! in_array( 'display_order', $staff_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}bpai_staff ADD COLUMN display_order INT(11) NOT NULL DEFAULT 0" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }

        // Create notifications tables if missing (custom notification manager).
        $charset_collate = $wpdb->get_charset_collate();
        $notif_table     = $wpdb->prefix . 'bpai_notifications';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $notif_table ) ) !== $notif_table ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $sql = "CREATE TABLE {$notif_table} (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL DEFAULT '',
                trigger_event VARCHAR(50) NOT NULL DEFAULT 'custom',
                recipient VARCHAR(20) NOT NULL DEFAULT 'customer',
                recipients VARCHAR(100) NOT NULL DEFAULT 'customer',
                custom_email VARCHAR(255) NOT NULL DEFAULT '',
                channel VARCHAR(20) NOT NULL DEFAULT 'email',
                subject VARCHAR(255) NOT NULL DEFAULT '',
                body LONGTEXT NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                timing_type VARCHAR(20) NOT NULL DEFAULT 'immediate',
                timing_offset INT(11) NOT NULL DEFAULT 0,
                appointment_status VARCHAR(20) NOT NULL DEFAULT 'any',
                services VARCHAR(255) NOT NULL DEFAULT '',
                send_only TINYINT(1) NOT NULL DEFAULT 0,
                is_custom TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY trigger_event (trigger_event),
                KEY enabled (enabled)
            ) $charset_collate;";
            dbDelta( $sql );
            self::seed_default_notifications();
        } else {
            // Existing notifications table — add new columns if missing.
            $cols = $wpdb->get_col( "DESCRIBE {$notif_table}", 0 ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix, not user input.
            $add  = array(
                'recipients'         => "VARCHAR(100) NOT NULL DEFAULT 'customer'",
                'appointment_status' => "VARCHAR(20) NOT NULL DEFAULT 'any'",
                'services'           => "VARCHAR(255) NOT NULL DEFAULT ''",
                'send_only'          => "TINYINT(1) NOT NULL DEFAULT 0",
            );
            foreach ( $add as $col => $def ) {
                if ( ! in_array( $col, $cols, true ) ) {
                    $wpdb->query( "ALTER TABLE {$notif_table} ADD COLUMN {$col} {$def}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- identifiers are hardcoded, not user input.
                }
            }
            // Backfill recipients from the legacy single recipient column.
            if ( ! in_array( 'recipients', $cols, true ) ) {
                $wpdb->query( "UPDATE {$notif_table} SET recipients = recipient WHERE recipients = '' OR recipients IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix, not user input.
            }
        }

        $log_table = $wpdb->prefix . 'bpai_notification_log';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) !== $log_table ) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            $sql = "CREATE TABLE {$log_table} (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                notification_id BIGINT(20) UNSIGNED NOT NULL,
                booking_id BIGINT(20) UNSIGNED NOT NULL,
                sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY notif_booking (notification_id, booking_id)
            ) $charset_collate;";
            dbDelta( $sql );
        }
    }

    /**
     * Seed the default set of notifications (only when the table is empty).
     * Mirrors the booking lifecycle: approved, pending, cancelled, rescheduled,
     * a 24h reminder and a follow-up, plus an admin "new booking" alert.
     */
    public static function seed_default_notifications() {
        global $wpdb;
        $table = $wpdb->prefix . 'bpai_notifications';

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return;
        }
        if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix, not user input.
            return; // Already seeded.
        }

        $company = get_option( 'bpai_company_name', get_bloginfo( 'name' ) );

        $confirmed_body = "Hi {customer_name},\n\nYour booking is confirmed!\n\nBooking Details:\n• Service: {service_name}\n• Staff: {staff_name}\n• Date: {date}\n• Time: {time}\n• Total: {price}\n• Reference: {booking_id}\n\nThank you,\n{company_name}";
        $pending_body   = "Hi {customer_name},\n\nWe have received your booking request and it is pending confirmation.\n\n• Service: {service_name}\n• Date: {date}\n• Time: {time}\n• Reference: {booking_id}\n\nWe will be in touch shortly.\n\n{company_name}";
        $cancelled_body = "Hi {customer_name},\n\nYour booking has been cancelled.\n\n• Service: {service_name}\n• Date: {date}\n• Time: {time}\n• Reference: {booking_id}\n\nIf you have any questions, please contact us.\n\n{company_name}";
        $resched_body   = "Hi {customer_name},\n\nYour appointment has been rescheduled.\n\n• Service: {service_name}\n• New Date: {date}\n• New Time: {time}\n• Reference: {booking_id}\n\nSee you then!\n\n{company_name}";
        $reminder_body  = "Hi {customer_name},\n\nThis is a friendly reminder about your upcoming appointment.\n\n• Service: {service_name}\n• Staff: {staff_name}\n• Date: {date}\n• Time: {time}\n• Reference: {booking_id}\n\nWe look forward to seeing you!\n\n{company_name}";
        $followup_body  = "Hi {customer_name},\n\nThank you for visiting {company_name}! We hope you enjoyed your {service_name}.\n\nWe would love to see you again soon.\n\n{company_name}";
        $admin_body     = "A new booking has been made.\n\nCustomer: {customer_name} ({customer_email})\nPhone: {customer_phone}\nService: {service_name}\nStaff: {staff_name}\nDate: {date}\nTime: {time}\nTotal: {price}\nPayment: {payment_method}\nReference: {booking_id}";

        $defaults = array(
            array( 'name' => 'Booking approved — customer',  'trigger_event' => 'approved',    'recipient' => 'customer', 'subject' => 'Booking Confirmation – {service_name}',       'body' => $confirmed_body, 'timing_type' => 'immediate', 'timing_offset' => 0 ),
            array( 'name' => 'New booking — admin',           'trigger_event' => 'approved',    'recipient' => 'admin',    'subject' => 'New Booking: {service_name} by {customer_name}', 'body' => $admin_body,     'timing_type' => 'immediate', 'timing_offset' => 0 ),
            array( 'name' => 'Booking pending — customer',    'trigger_event' => 'pending',     'recipient' => 'customer', 'subject' => 'We received your booking – {service_name}',     'body' => $pending_body,   'timing_type' => 'immediate', 'timing_offset' => 0, 'enabled' => 0 ),
            array( 'name' => 'Booking cancelled — customer',  'trigger_event' => 'cancelled',   'recipient' => 'customer', 'subject' => 'Booking Cancelled – {service_name}',            'body' => $cancelled_body, 'timing_type' => 'immediate', 'timing_offset' => 0 ),
            array( 'name' => 'Booking rescheduled — customer','trigger_event' => 'rescheduled', 'recipient' => 'customer', 'subject' => 'Your appointment was rescheduled',               'body' => $resched_body,   'timing_type' => 'immediate', 'timing_offset' => 0 ),
            array( 'name' => 'Reminder (24h before)',         'trigger_event' => 'reminder',    'recipient' => 'customer', 'subject' => 'Reminder: your appointment tomorrow',            'body' => $reminder_body,  'timing_type' => 'before',    'timing_offset' => 1440 ),
            array( 'name' => 'Follow-up (24h after)',         'trigger_event' => 'follow_up',   'recipient' => 'customer', 'subject' => 'Thanks for visiting {company_name}',             'body' => $followup_body,  'timing_type' => 'after',     'timing_offset' => 1440, 'enabled' => 0 ),
        );

        foreach ( $defaults as $n ) {
            $wpdb->insert( $table, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                'name'          => $n['name'],
                'trigger_event' => $n['trigger_event'],
                'recipient'     => $n['recipient'],
                'recipients'    => $n['recipient'],
                'custom_email'  => '',
                'channel'       => 'email',
                'subject'       => $n['subject'],
                'body'          => $n['body'],
                'enabled'       => isset( $n['enabled'] ) ? (int) $n['enabled'] : 1,
                'timing_type'   => $n['timing_type'],
                'timing_offset' => (int) $n['timing_offset'],
                'is_custom'     => 0,
            ) );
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