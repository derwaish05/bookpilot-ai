<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Database abstraction layer — full CRUD for all plugin entities.
 *
 * All queries in this class use $this->wpdb->prepare() with %s/%d placeholders
 * for user-supplied values. Table names come from $wpdb->prefix (trusted).
 * phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
 * phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
 */
class BPAI_Database {

    /** @var wpdb */
    private $wpdb;

    /** Table name shortcuts */
    private $bookings_table;
    private $services_table;
    private $staff_table;
    private $staff_services_table;
    private $schedules_table;
    private $holidays_table;
    private $coupons_table;
    private $timeslots_table;

    public function __construct() {
        global $wpdb;
        $this->wpdb                 = $wpdb;
        $this->bookings_table       = $wpdb->prefix . 'bpai_bookings';
        $this->services_table       = $wpdb->prefix . 'bpai_services';
        $this->staff_table          = $wpdb->prefix . 'bpai_staff';
        $this->staff_services_table = $wpdb->prefix . 'bpai_staff_services';
        $this->schedules_table      = $wpdb->prefix . 'bpai_staff_schedules';
        $this->holidays_table       = $wpdb->prefix . 'bpai_holidays';
        $this->coupons_table        = $wpdb->prefix . 'bpai_coupons';
        $this->timeslots_table      = $wpdb->prefix . 'bpai_timeslot_templates';
    }

    // =========================================================================
    // BOOKINGS
    // =========================================================================

    /**
     * Get a list of bookings with optional filters.
     *
     * @param array $args {
     *     @type int    $per_page     Rows per page. Default 20.
     *     @type int    $page         Current page. Default 1.
     *     @type string $status       Filter by status.
     *     @type string $booking_date Filter by exact date (Y-m-d).
     *     @type string $date_from    Filter from date.
     *     @type string $date_to      Filter to date.
     *     @type int    $service_id   Filter by service.
     *     @type int    $staff_id     Filter by staff.
     *     @type string $search       Search customer name or email.
     *     @type string $orderby      Column to order by. Default 'booking_date'.
     *     @type string $order        ASC or DESC. Default 'DESC'.
     * }
     * @return array
     */
    public function get_bookings( $args = array() ) {
        $defaults = array(
            'per_page'     => 20,
            'page'         => 1,
            'status'       => '',
            'booking_date' => '',
            'date_from'    => '',
            'date_to'      => '',
            'service_id'   => 0,
            'staff_id'     => 0,
            'search'       => '',
            'orderby'      => 'id',
            'order'        => 'DESC',
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'b.status = %s';
            $params[] = sanitize_text_field( $args['status'] );
        }

        if ( ! empty( $args['booking_date'] ) ) {
            $where[]  = 'b.booking_date = %s';
            $params[] = sanitize_text_field( $args['booking_date'] );
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[]  = 'b.booking_date >= %s';
            $params[] = sanitize_text_field( $args['date_from'] );
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[]  = 'b.booking_date <= %s';
            $params[] = sanitize_text_field( $args['date_to'] );
        }

        if ( ! empty( $args['service_id'] ) ) {
            $where[]  = 'b.service_id = %d';
            $params[] = absint( $args['service_id'] );
        }

        if ( ! empty( $args['staff_id'] ) ) {
            $where[]  = 'b.staff_id = %d';
            $params[] = absint( $args['staff_id'] );
        }

        if ( ! empty( $args['search'] ) ) {
            $term = sanitize_text_field( $args['search'] );
            // Strip leading # so "#000042" and "42" both match booking id 42
            $numeric_term = ltrim( $term, '#0' );
            if ( $numeric_term !== '' && ctype_digit( $numeric_term ) ) {
                $where[]  = '(b.id = %d OR b.customer_name LIKE %s OR b.customer_email LIKE %s)';
                $params[] = (int) $numeric_term;
                $params[] = '%' . $this->wpdb->esc_like( $term ) . '%';
                $params[] = '%' . $this->wpdb->esc_like( $term ) . '%';
            } else {
                $like     = '%' . $this->wpdb->esc_like( $term ) . '%';
                $where[]  = '(b.customer_name LIKE %s OR b.customer_email LIKE %s)';
                $params[] = $like;
                $params[] = $like;
            }
        }

        $allowed_orderby = array( 'id', 'booking_date', 'created_at', 'status', 'total_price', 'customer_name' );
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'booking_date';
        $order   = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        $per_page = absint( $args['per_page'] );
        $offset   = ( absint( $args['page'] ) - 1 ) * $per_page;

        $where_sql = implode( ' AND ', $where );

        $sql = "SELECT b.*, s.name AS service_name, st.name AS staff_name
                FROM {$this->bookings_table} b
                LEFT JOIN {$this->services_table} s ON b.service_id = s.id
                LEFT JOIN {$this->staff_table} st ON b.staff_id = st.id
                WHERE $where_sql
                ORDER BY b.$orderby $order
                LIMIT %d OFFSET %d";

        $params[] = $per_page;
        $params[] = $offset;

        return $this->wpdb->get_results(
            $this->wpdb->prepare( $sql, $params ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        );
    }

    /**
     * Get total count of bookings matching filters.
     *
     * @param array $args Same filters as get_bookings().
     * @return int
     */
    public function count_bookings( $args = array() ) {
        $defaults = array(
            'status'       => '',
            'booking_date' => '',
            'date_from'    => '',
            'date_to'      => '',
            'service_id'   => 0,
            'staff_id'     => 0,
            'search'       => '',
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $params[] = sanitize_text_field( $args['status'] );
        }

        if ( ! empty( $args['booking_date'] ) ) {
            $where[]  = 'booking_date = %s';
            $params[] = sanitize_text_field( $args['booking_date'] );
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[]  = 'booking_date >= %s';
            $params[] = sanitize_text_field( $args['date_from'] );
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[]  = 'booking_date <= %s';
            $params[] = sanitize_text_field( $args['date_to'] );
        }

        if ( ! empty( $args['service_id'] ) ) {
            $where[]  = 'service_id = %d';
            $params[] = absint( $args['service_id'] );
        }

        if ( ! empty( $args['staff_id'] ) ) {
            $where[]  = 'staff_id = %d';
            $params[] = absint( $args['staff_id'] );
        }

        if ( ! empty( $args['search'] ) ) {
            $term = sanitize_text_field( $args['search'] );
            $numeric_term = ltrim( $term, '#0' );
            if ( $numeric_term !== '' && ctype_digit( $numeric_term ) ) {
                $where[]  = '(id = %d OR customer_name LIKE %s OR customer_email LIKE %s)';
                $params[] = (int) $numeric_term;
                $params[] = '%' . $this->wpdb->esc_like( $term ) . '%';
                $params[] = '%' . $this->wpdb->esc_like( $term ) . '%';
            } else {
                $like     = '%' . $this->wpdb->esc_like( $term ) . '%';
                $where[]  = '(customer_name LIKE %s OR customer_email LIKE %s)';
                $params[] = $like;
                $params[] = $like;
            }
        }

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT COUNT(*) FROM {$this->bookings_table} WHERE $where_sql";

        if ( ! empty( $params ) ) {
            return (int) $this->wpdb->get_var( $this->wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        }

        return (int) $this->wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    /**
     * Get a single booking with joined service and staff names.
     *
     * @param int $id
     * @return object|null
     */
    public function get_booking( $id ) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT b.*, s.name AS service_name, s.duration AS service_duration,
                        st.name AS staff_name, st.email AS staff_email
                 FROM {$this->bookings_table} b
                 LEFT JOIN {$this->services_table} s ON b.service_id = s.id
                 LEFT JOIN {$this->staff_table} st ON b.staff_id = st.id
                 WHERE b.id = %d",
                absint( $id )
            )
        );
    }

    /**
     * Insert a new booking.
     *
     * @param array $data
     * @return int|false Inserted ID or false on failure.
     */
    public function create_booking( $data ) {
        $insert = array(
            'service_id'      => absint( $data['service_id'] ?? 0 ),
            'staff_id'        => absint( $data['staff_id'] ?? 0 ),
            'customer_name'   => sanitize_text_field( $data['customer_name'] ?? '' ),
            'customer_email'  => sanitize_email( $data['customer_email'] ?? '' ),
            'customer_phone'  => sanitize_text_field( $data['customer_phone'] ?? '' ),
            'booking_date'    => sanitize_text_field( $data['booking_date'] ?? '' ),
            'start_time'      => sanitize_text_field( $data['start_time'] ?? '' ),
            'end_time'        => sanitize_text_field( $data['end_time'] ?? '' ),
            'status'          => sanitize_text_field( $data['status'] ?? 'pending' ),
            'payment_status'  => sanitize_text_field( $data['payment_status'] ?? 'unpaid' ),
            'payment_method'  => sanitize_text_field( $data['payment_method'] ?? '' ),
            'total_price'     => floatval( $data['total_price'] ?? 0 ),
            'notes'           => sanitize_textarea_field( $data['notes'] ?? '' ),
            'coupon_code'     => sanitize_text_field( $data['coupon_code'] ?? '' ),
            'discount_amount' => floatval( $data['discount_amount'] ?? 0 ),
            'created_at'      => current_time( 'mysql' ),
            'updated_at'      => current_time( 'mysql' ),
        );

        $result = $this->wpdb->insert( $this->bookings_table, $insert );

        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Update an existing booking.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update_booking( $id, $data ) {
        $allowed = array(
            'service_id', 'staff_id', 'customer_name', 'customer_email',
            'customer_phone', 'booking_date', 'start_time', 'end_time',
            'status', 'payment_status', 'payment_method', 'total_price',
            'notes', 'coupon_code', 'discount_amount',
        );

        $update = array();
        foreach ( $allowed as $field ) {
            if ( isset( $data[ $field ] ) ) {
                $update[ $field ] = $data[ $field ];
            }
        }

        if ( empty( $update ) ) {
            return false;
        }

        $update['updated_at'] = current_time( 'mysql' );

        $result = $this->wpdb->update(
            $this->bookings_table,
            $update,
            array( 'id' => absint( $id ) )
        );

        return $result !== false;
    }

    /**
     * Delete a booking.
     *
     * @param int $id
     * @return bool
     */
    public function delete_booking( $id ) {
        return (bool) $this->wpdb->delete(
            $this->bookings_table,
            array( 'id' => absint( $id ) ),
            array( '%d' )
        );
    }

    /**
     * Get bookings for a specific staff/date combination (for availability checks).
     *
     * @param int    $staff_id
     * @param string $date     Y-m-d
     * @return array
     */
    public function get_bookings_for_date( $staff_id, $date ) {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT start_time, end_time, service_id
                 FROM {$this->bookings_table}
                 WHERE staff_id = %d
                   AND booking_date = %s
                   AND status NOT IN ('cancelled')",
                absint( $staff_id ),
                sanitize_text_field( $date )
            )
        );
    }

    // =========================================================================
    // SERVICES
    // =========================================================================

    /**
     * Get all services.
     *
     * @param string $status Filter by status. Default 'active'.
     * @return array
     */
    public function get_services( $status = '' ) {
        if ( ! empty( $status ) ) {
            return $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$this->services_table} WHERE status = %s ORDER BY name ASC",
                    sanitize_text_field( $status )
                )
            );
        }

        return $this->wpdb->get_results(
            "SELECT * FROM {$this->services_table} ORDER BY name ASC"
        );
    }

    /**
     * Get a single service.
     *
     * @param int $id
     * @return object|null
     */
    public function get_service( $id ) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->services_table} WHERE id = %d",
                absint( $id )
            )
        );
    }

    /**
     * Create a service.
     *
     * @param array $data
     * @return int|false
     */
    public function create_service( $data ) {
        $insert = array(
            'name'          => sanitize_text_field( $data['name'] ?? '' ),
            'description'   => sanitize_textarea_field( $data['description'] ?? '' ),
            'duration'      => absint( $data['duration'] ?? 60 ),
            'price'         => floatval( $data['price'] ?? 0 ),
            'capacity'      => absint( $data['capacity'] ?? 1 ),
            'color'         => sanitize_hex_color( $data['color'] ?? '#3498db' ),
            'feature_image' => esc_url_raw( $data['feature_image'] ?? '' ),
            'status'        => sanitize_text_field( $data['status'] ?? 'active' ),
            'created_at'    => current_time( 'mysql' ),
        );

        $result = $this->wpdb->insert( $this->services_table, $insert );
        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Update a service.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update_service( $id, $data ) {
        $update = array();

        if ( isset( $data['name'] ) )          $update['name']          = sanitize_text_field( $data['name'] );
        if ( isset( $data['description'] ) )  $update['description']   = sanitize_textarea_field( $data['description'] );
        if ( isset( $data['duration'] ) )     $update['duration']      = absint( $data['duration'] );
        if ( isset( $data['price'] ) )        $update['price']         = floatval( $data['price'] );
        if ( isset( $data['capacity'] ) )     $update['capacity']      = absint( $data['capacity'] );
        if ( isset( $data['color'] ) )        $update['color']         = sanitize_hex_color( $data['color'] );
        if ( isset( $data['feature_image'] ) ) $update['feature_image'] = esc_url_raw( $data['feature_image'] );
        if ( isset( $data['status'] ) )       $update['status']        = sanitize_text_field( $data['status'] );

        if ( empty( $update ) ) return false;

        return $this->wpdb->update( $this->services_table, $update, array( 'id' => absint( $id ) ) ) !== false;
    }

    /**
     * Delete a service and its staff associations.
     *
     * @param int $id
     * @return bool
     */
    public function delete_service( $id ) {
        $this->wpdb->delete( $this->staff_services_table, array( 'service_id' => absint( $id ) ), array( '%d' ) );
        return (bool) $this->wpdb->delete( $this->services_table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    // =========================================================================
    // STAFF
    // =========================================================================

    /**
     * Get all staff members.
     *
     * @param string $status Filter by status.
     * @return array
     */
    public function get_staff_list( $status = '' ) {
        if ( ! empty( $status ) ) {
            return $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$this->staff_table} WHERE status = %s ORDER BY name ASC",
                    sanitize_text_field( $status )
                )
            );
        }

        return $this->wpdb->get_results(
            "SELECT * FROM {$this->staff_table} ORDER BY name ASC"
        );
    }

    /**
     * Get a single staff member.
     *
     * @param int $id
     * @return object|null
     */
    public function get_staff( $id ) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->staff_table} WHERE id = %d",
                absint( $id )
            )
        );
    }

    /**
     * Create a staff member and initialise default schedules.
     *
     * @param array $data
     * @return int|false
     */
    public function create_staff( $data ) {
        $insert = array(
            'user_id' => absint( $data['user_id'] ?? 0 ),
            'name'    => sanitize_text_field( $data['name'] ?? '' ),
            'email'   => sanitize_email( $data['email'] ?? '' ),
            'phone'   => sanitize_text_field( $data['phone'] ?? '' ),
            'bio'     => sanitize_textarea_field( $data['bio'] ?? '' ),
            'photo'   => esc_url_raw( $data['photo'] ?? '' ),
            'status'  => sanitize_text_field( $data['status'] ?? 'active' ),
            'timeslot_template_id' => ! empty( $data['timeslot_template_id'] ) ? absint( $data['timeslot_template_id'] ) : null,
        );

        $result = $this->wpdb->insert( $this->staff_table, $insert );
        if ( ! $result ) {
            return false;
        }

        $staff_id = $this->wpdb->insert_id;
        BPAI_Activator::add_default_staff_schedules( $staff_id );

        // Assign services
        if ( ! empty( $data['services'] ) && is_array( $data['services'] ) ) {
            $this->save_staff_services( $staff_id, $data['services'] );
        }

        return $staff_id;
    }

    /**
     * Update a staff member.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update_staff( $id, $data ) {
        $update = array();

        if ( isset( $data['user_id'] ) ) $update['user_id'] = absint( $data['user_id'] );
        if ( isset( $data['name'] ) )    $update['name']    = sanitize_text_field( $data['name'] );
        if ( isset( $data['email'] ) )   $update['email']   = sanitize_email( $data['email'] );
        if ( isset( $data['phone'] ) )   $update['phone']   = sanitize_text_field( $data['phone'] );
        if ( isset( $data['bio'] ) )     $update['bio']     = sanitize_textarea_field( $data['bio'] );
        if ( isset( $data['photo'] ) )   $update['photo']   = esc_url_raw( $data['photo'] );
        if ( isset( $data['status'] ) )  $update['status']  = sanitize_text_field( $data['status'] );
        if ( array_key_exists( 'timeslot_template_id', $data ) ) {
            $update['timeslot_template_id'] = ! empty( $data['timeslot_template_id'] ) ? absint( $data['timeslot_template_id'] ) : null;
        }

        if ( ! empty( $data['services'] ) && is_array( $data['services'] ) ) {
            $this->save_staff_services( $id, $data['services'] );
        }

        if ( empty( $update ) ) return true;

        return $this->wpdb->update( $this->staff_table, $update, array( 'id' => absint( $id ) ) ) !== false;
    }

    /**
     * Delete a staff member and all related records.
     *
     * @param int $id
     * @return bool
     */
    public function delete_staff( $id ) {
        $this->wpdb->delete( $this->staff_services_table, array( 'staff_id' => absint( $id ) ), array( '%d' ) );
        $this->wpdb->delete( $this->schedules_table, array( 'staff_id' => absint( $id ) ), array( '%d' ) );
        return (bool) $this->wpdb->delete( $this->staff_table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    /**
     * Save the services assigned to a staff member (replace existing).
     *
     * @param int   $staff_id
     * @param array $service_ids
     */
    public function save_staff_services( $staff_id, $service_ids ) {
        $this->wpdb->delete( $this->staff_services_table, array( 'staff_id' => absint( $staff_id ) ), array( '%d' ) );

        foreach ( $service_ids as $service_id ) {
            $this->wpdb->replace(
                $this->staff_services_table,
                array(
                    'staff_id'   => absint( $staff_id ),
                    'service_id' => absint( $service_id ),
                ),
                array( '%d', '%d' )
            );
        }
    }

    /**
     * Get service IDs assigned to a staff member.
     *
     * @param int $staff_id
     * @return array
     */
    public function get_staff_service_ids( $staff_id ) {
        return $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT service_id FROM {$this->staff_services_table} WHERE staff_id = %d",
                absint( $staff_id )
            )
        );
    }

    /**
     * Get staff members that offer a given service.
     *
     * @param int $service_id
     * @return array
     */
    public function get_staff_by_service( $service_id ) {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT st.* FROM {$this->staff_table} st
                 INNER JOIN {$this->staff_services_table} ss ON st.id = ss.staff_id
                 WHERE ss.service_id = %d AND st.status = 'active'
                 ORDER BY st.name ASC",
                absint( $service_id )
            )
        );
    }

    // =========================================================================
    // STAFF SCHEDULES
    // =========================================================================

    /**
     * Get all schedule rows for a staff member (indexed by day_of_week).
     *
     * @param int $staff_id
     * @return array
     */
    public function get_staff_schedules( $staff_id ) {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->schedules_table} WHERE staff_id = %d ORDER BY day_of_week ASC",
                absint( $staff_id )
            )
        );

        $indexed = array();
        foreach ( $rows as $row ) {
            $indexed[ $row->day_of_week ] = $row;
        }

        return $indexed;
    }

    /**
     * Save (replace) schedule rows for a staff member.
     *
     * @param int   $staff_id
     * @param array $schedules Array of arrays with keys: day_of_week, start_time, end_time, is_day_off.
     */
    public function save_staff_schedules( $staff_id, $schedules ) {
        foreach ( $schedules as $schedule ) {
            $this->wpdb->replace(
                $this->schedules_table,
                array(
                    'staff_id'    => absint( $staff_id ),
                    'day_of_week' => absint( $schedule['day_of_week'] ),
                    'start_time'  => sanitize_text_field( $schedule['start_time'] ),
                    'end_time'    => sanitize_text_field( $schedule['end_time'] ),
                    'is_day_off'  => absint( $schedule['is_day_off'] ?? 0 ),
                ),
                array( '%d', '%d', '%s', '%s', '%d' )
            );
        }
    }

    // =========================================================================
    // HOLIDAYS
    // =========================================================================

    /**
     * Get holidays. Pass staff_id to include both global and staff-specific.
     *
     * @param int|null $staff_id
     * @return array
     */
    public function get_holidays( $staff_id = null ) {
        if ( $staff_id !== null ) {
            return $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$this->holidays_table}
                     WHERE staff_id IS NULL OR staff_id = %d
                     ORDER BY date ASC",
                    absint( $staff_id )
                )
            );
        }

        return $this->wpdb->get_results(
            "SELECT * FROM {$this->holidays_table} ORDER BY date ASC"
        );
    }

    /**
     * Check whether a given date is a holiday for a staff member (or globally).
     *
     * @param int    $staff_id
     * @param string $date Y-m-d
     * @return bool
     */
    public function is_holiday( $staff_id, $date ) {
        $count = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->holidays_table}
                 WHERE date = %s AND (staff_id IS NULL OR staff_id = %d)",
                sanitize_text_field( $date ),
                absint( $staff_id )
            )
        );

        return $count > 0;
    }

    /**
     * Create a holiday entry.
     *
     * @param array $data Keys: staff_id (optional), date, reason.
     * @return int|false
     */
    public function create_holiday( $data ) {
        $insert = array(
            'date'   => sanitize_text_field( $data['date'] ?? '' ),
            'reason' => sanitize_text_field( $data['reason'] ?? '' ),
        );

        if ( ! empty( $data['staff_id'] ) ) {
            $insert['staff_id'] = absint( $data['staff_id'] );
        }

        $result = $this->wpdb->insert( $this->holidays_table, $insert );
        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Delete a holiday entry.
     *
     * @param int $id
     * @return bool
     */
    public function delete_holiday( $id ) {
        return (bool) $this->wpdb->delete( $this->holidays_table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    // =========================================================================
    // COUPONS
    // =========================================================================

    /**
     * Get a coupon by its code.
     *
     * @param string $code
     * @return object|null
     */
    public function get_coupon_by_code( $code ) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->coupons_table} WHERE code = %s",
                sanitize_text_field( $code )
            )
        );
    }

    /**
     * Validate a coupon against a booking amount.
     *
     * @param string $code
     * @param float  $amount
     * @return array Array with keys: valid (bool), message (string), discount (float), coupon (object|null).
     */
    public function validate_coupon( $code, $amount ) {
        $coupon = $this->get_coupon_by_code( $code );

        if ( ! $coupon ) {
            return array( 'valid' => false, 'message' => __( 'Invalid coupon code.', 'bookpilot-ai' ), 'discount' => 0, 'coupon' => null );
        }

        if ( $coupon->status !== 'active' ) {
            return array( 'valid' => false, 'message' => __( 'This coupon is no longer active.', 'bookpilot-ai' ), 'discount' => 0, 'coupon' => null );
        }

        if ( ! empty( $coupon->expiry_date ) && strtotime( $coupon->expiry_date ) < time() ) {
            return array( 'valid' => false, 'message' => __( 'This coupon has expired.', 'bookpilot-ai' ), 'discount' => 0, 'coupon' => null );
        }

        if ( $coupon->max_uses > 0 && $coupon->used_count >= $coupon->max_uses ) {
            return array( 'valid' => false, 'message' => __( 'This coupon has reached its usage limit.', 'bookpilot-ai' ), 'discount' => 0, 'coupon' => null );
        }

        if ( $coupon->min_amount > 0 && floatval( $amount ) < floatval( $coupon->min_amount ) ) {
            return array(
                'valid'   => false,
                'message' => sprintf(
                    /* translators: %s is the minimum order amount formatted as a number */
                    __( 'Minimum order amount of %s required for this coupon.', 'bookpilot-ai' ),
                    number_format( $coupon->min_amount, 2 )
                ),
                'discount' => 0,
                'coupon'   => null,
            );
        }

        // Calculate discount
        if ( $coupon->discount_type === 'percent' ) {
            $discount = floatval( $amount ) * ( floatval( $coupon->discount_value ) / 100 );
        } else {
            $discount = floatval( $coupon->discount_value );
            $discount = min( $discount, floatval( $amount ) );
        }

        return array(
            'valid'    => true,
            'message'  => __( 'Coupon applied successfully!', 'bookpilot-ai' ),
            'discount' => round( $discount, 2 ),
            'coupon'   => $coupon,
        );
    }

    /**
     * Increment the used_count of a coupon.
     *
     * @param int $id
     */
    public function increment_coupon_usage( $id ) {
        $this->wpdb->query(
            $this->wpdb->prepare(
                "UPDATE {$this->coupons_table} SET used_count = used_count + 1 WHERE id = %d",
                absint( $id )
            )
        );
    }

    /**
     * Get all coupons.
     *
     * @return array
     */
    public function get_coupons() {
        return $this->wpdb->get_results( "SELECT * FROM {$this->coupons_table} ORDER BY id DESC" );
    }

    /**
     * Create a coupon.
     *
     * @param array $data
     * @return int|false
     */
    public function create_coupon( $data ) {
        $insert = array(
            'code'           => strtoupper( sanitize_text_field( $data['code'] ?? '' ) ),
            'discount_type'  => sanitize_text_field( $data['discount_type'] ?? 'percent' ),
            'discount_value' => floatval( $data['discount_value'] ?? 0 ),
            'min_amount'     => floatval( $data['min_amount'] ?? 0 ),
            'max_uses'       => absint( $data['max_uses'] ?? 0 ),
            'used_count'     => 0,
            'expiry_date'    => ! empty( $data['expiry_date'] ) ? sanitize_text_field( $data['expiry_date'] ) : null,
            'status'         => sanitize_text_field( $data['status'] ?? 'active' ),
        );

        $result = $this->wpdb->insert( $this->coupons_table, $insert );
        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Delete a coupon.
     *
     * @param int $id
     * @return bool
     */
    public function delete_coupon( $id ) {
        return (bool) $this->wpdb->delete( $this->coupons_table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    // =========================================================================
    // REPORTS
    // =========================================================================

    /**
     * Get report data for a date range.
     *
     * @param string $date_from Y-m-d
     * @param string $date_to   Y-m-d
     * @return array
     */
    public function get_report_data( $date_from, $date_to ) {
        $date_from = sanitize_text_field( $date_from );
        $date_to   = sanitize_text_field( $date_to );

        // Summary totals
        $summary = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT COUNT(*) AS total_bookings,
                        SUM(total_price) AS total_revenue,
                        AVG(total_price) AS avg_booking_value
                 FROM {$this->bookings_table}
                 WHERE booking_date BETWEEN %s AND %s
                   AND status NOT IN ('cancelled')",
                $date_from,
                $date_to
            )
        );

        // By service
        $by_service = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT s.name AS service_name,
                        COUNT(b.id) AS bookings_count,
                        SUM(b.total_price) AS revenue
                 FROM {$this->bookings_table} b
                 LEFT JOIN {$this->services_table} s ON b.service_id = s.id
                 WHERE b.booking_date BETWEEN %s AND %s
                   AND b.status NOT IN ('cancelled')
                 GROUP BY b.service_id, s.name
                 ORDER BY bookings_count DESC",
                $date_from,
                $date_to
            )
        );

        // By staff
        $by_staff = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT st.name AS staff_name,
                        COUNT(b.id) AS bookings_count,
                        SUM(b.total_price) AS revenue
                 FROM {$this->bookings_table} b
                 LEFT JOIN {$this->staff_table} st ON b.staff_id = st.id
                 WHERE b.booking_date BETWEEN %s AND %s
                   AND b.status NOT IN ('cancelled')
                 GROUP BY b.staff_id, st.name
                 ORDER BY bookings_count DESC",
                $date_from,
                $date_to
            )
        );

        return array(
            'summary'    => $summary,
            'by_service' => $by_service,
            'by_staff'   => $by_staff,
        );
    }

    // =========================================================================
    // TIMESLOT TEMPLATES
    // =========================================================================

    /**
     * Get all timeslot templates.
     *
     * @return array
     */
    public function get_timeslot_templates() {
        return $this->wpdb->get_results(
            "SELECT * FROM {$this->timeslots_table} ORDER BY name ASC"
        );
    }

    /**
     * Get a single timeslot template.
     *
     * @param int $id
     * @return object|null
     */
    public function get_timeslot_template( $id ) {
        return $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->timeslots_table} WHERE id = %d",
                absint( $id )
            )
        );
    }

    /**
     * Create a timeslot template.
     *
     * @param array $data Keys: name, days (array), start_time, end_time, slot_duration.
     * @return int|false
     */
    public function create_timeslot_template( $data ) {
        $insert = array(
            'name'          => sanitize_text_field( $data['name'] ?? '' ),
            'days'          => wp_json_encode( array_map( 'absint', (array) ( $data['days'] ?? array() ) ) ),
            'start_time'    => sanitize_text_field( $data['start_time'] ?? '09:00:00' ),
            'end_time'      => sanitize_text_field( $data['end_time'] ?? '17:00:00' ),
            'slot_duration' => absint( $data['slot_duration'] ?? 30 ),
            'created_at'    => current_time( 'mysql' ),
        );

        $result = $this->wpdb->insert( $this->timeslots_table, $insert );
        return $result ? $this->wpdb->insert_id : false;
    }

    /**
     * Update a timeslot template.
     *
     * @param int   $id
     * @param array $data
     * @return bool
     */
    public function update_timeslot_template( $id, $data ) {
        $update = array();

        if ( isset( $data['name'] ) )          $update['name']          = sanitize_text_field( $data['name'] );
        if ( isset( $data['days'] ) )          $update['days']          = wp_json_encode( array_map( 'absint', (array) $data['days'] ) );
        if ( isset( $data['start_time'] ) )    $update['start_time']    = sanitize_text_field( $data['start_time'] );
        if ( isset( $data['end_time'] ) )      $update['end_time']      = sanitize_text_field( $data['end_time'] );
        if ( isset( $data['slot_duration'] ) ) $update['slot_duration'] = absint( $data['slot_duration'] );

        if ( empty( $update ) ) return false;

        return $this->wpdb->update( $this->timeslots_table, $update, array( 'id' => absint( $id ) ) ) !== false;
    }

    /**
     * Delete a timeslot template.
     *
     * @param int $id
     * @return bool
     */
    public function delete_timeslot_template( $id ) {
        // Unlink from staff
        $this->wpdb->update(
            $this->staff_table,
            array( 'timeslot_template_id' => null ),
            array( 'timeslot_template_id' => absint( $id ) )
        );

        return (bool) $this->wpdb->delete( $this->timeslots_table, array( 'id' => absint( $id ) ), array( '%d' ) );
    }

    // =========================================================================
    // REPORTS
    // =========================================================================

    /**
     * Get revenue for the current month.
     *
     * @return float
     */
    public function get_monthly_revenue() {
        $first_day = gmdate( 'Y-m-01' );
        $last_day  = gmdate( 'Y-m-t' );

        $result = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT SUM(total_price) FROM {$this->bookings_table}
                 WHERE booking_date BETWEEN %s AND %s
                   AND status NOT IN ('cancelled')
                   AND payment_status = 'paid'",
                $first_day,
                $last_day
            )
        );

        return floatval( $result );
    }
}