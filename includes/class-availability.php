<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles availability calculations: available dates and time slots.
 */
class BPAI_Availability {

    /** @var BPAI_Database */
    private $db;

    public function __construct() {
        $this->db = new BPAI_Database();
    }

    /**
     * Get all available dates in a given month/year for a service/staff combo.
     *
     * @param int $service_id  0 = any service
     * @param int $staff_id    0 = any staff
     * @param int $month       1-12
     * @param int $year        4-digit year
     * @return array Array of Y-m-d strings that have at least one available slot.
     */
    public function get_available_dates( $service_id, $staff_id, $month, $year ) {
        $service_id = absint( $service_id );
        $staff_id   = absint( $staff_id );
        $month      = absint( $month );
        $year       = absint( $year );

        $lead_time_minutes = absint( get_option( 'bpai_booking_lead_time', 60 ) );
        $max_advance_days  = absint( get_option( 'bpai_max_advance_days', 60 ) );

        $first_day    = mktime( 0, 0, 0, $month, 1, $year );
        $days_in_month = (int) gmdate( 't', $first_day );

        $today      = time();
        $min_date   = $today + ( $lead_time_minutes * 60 );
        $max_date   = $today + ( $max_advance_days * 86400 );

        // Determine which staff members to check
        if ( $staff_id > 0 ) {
            $staff_list = array( $this->db->get_staff( $staff_id ) );
            $staff_list = array_filter( $staff_list );
        } else {
            $staff_list = $service_id > 0
                ? $this->db->get_staff_by_service( $service_id )
                : $this->db->get_staff_list( 'active' );
        }

        if ( empty( $staff_list ) ) {
            return array();
        }

        $available_dates = array();

        for ( $day = 1; $day <= $days_in_month; $day++ ) {
            $date_ts = mktime( 0, 0, 0, $month, $day, $year );
            $date    = gmdate( 'Y-m-d', $date_ts );

            // Skip dates outside our booking window
            if ( $date_ts < strtotime( gmdate( 'Y-m-d', $min_date ) ) ) {
                continue;
            }
            if ( $date_ts > strtotime( gmdate( 'Y-m-d', $max_date ) ) ) {
                continue;
            }

            $day_of_week = (int) gmdate( 'w', $date_ts ); // 0=Sunday, 6=Saturday

            // Check if any staff member has availability on this day
            $has_slots = false;
            foreach ( $staff_list as $staff ) {
                if ( empty( $staff ) ) continue;

                // Check holiday
                if ( $this->db->is_holiday( $staff->id, $date ) ) {
                    continue;
                }

                // Check working info (template or schedules table)
                $working_info = $this->get_staff_working_info( $staff->id, $day_of_week );
                if ( ! $working_info['is_working'] ) {
                    continue;
                }

                // Quick check: does the staff have any free slot at all?
                $slots = $this->get_available_slots(
                    $service_id > 0 ? $service_id : ( $this->get_first_service_for_staff( $staff->id ) ),
                    $staff->id,
                    $date
                );

                if ( ! empty( $slots ) ) {
                    $has_slots = true;
                    break;
                }
            }

            if ( $has_slots ) {
                $available_dates[] = $date;
            }
        }

        return $available_dates;
    }

    /**
     * Get available time slots for a service/staff on a specific date.
     *
     * @param int    $service_id
     * @param int    $staff_id
     * @param string $date Y-m-d
     * @return array Array of arrays: [ 'start_time', 'end_time', 'available' ]
     */
    public function get_available_slots( $service_id, $staff_id, $date ) {
        $service_id = absint( $service_id );
        $staff_id   = absint( $staff_id );
        $date       = sanitize_text_field( $date );

        if ( ! $service_id || ! $staff_id || ! $date ) {
            return array();
        }

        $service = $this->db->get_service( $service_id );
        if ( ! $service ) {
            return array();
        }

        $capacity = absint( $service->capacity );

        // Check holiday
        if ( $this->db->is_holiday( $staff_id, $date ) ) {
            return array();
        }

        // Resolve working hours & slot step from template or schedules table
        $day_of_week  = (int) gmdate( 'w', strtotime( $date ) );
        $working_info = $this->get_staff_working_info( $staff_id, $day_of_week );

        if ( ! $working_info['is_working'] ) {
            return array();
        }

        // Duration = slot template step (slot duration drives both spacing and booking length)
        $slot_step = $working_info['slot_step'];
        $duration  = $slot_step;
        $work_start = strtotime( $date . ' ' . $working_info['start_time'] );
        $work_end   = strtotime( $date . ' ' . $working_info['end_time'] );

        // Get existing bookings for this staff/date
        $existing_bookings = $this->db->get_bookings_for_date( $staff_id, $date );

        // Build array of booked intervals
        $booked_intervals = array();
        foreach ( $existing_bookings as $booking ) {
            $booked_intervals[] = array(
                'start' => strtotime( $date . ' ' . $booking->start_time ),
                'end'   => strtotime( $date . ' ' . $booking->end_time ),
            );
        }

        $slots     = array();
        $now       = time();
        $lead_time = absint( get_option( 'bpai_booking_lead_time', 60 ) ) * 60;

        // Generate slots from work_start to work_end
        $slot_start = $work_start;
        while ( ( $slot_start + ( $duration * 60 ) ) <= $work_end ) {
            $slot_end     = $slot_start + ( $duration * 60 );
            $start_str    = gmdate( 'H:i', $slot_start );
            $end_str      = gmdate( 'H:i', $slot_end );

            // Skip slots in the past or within lead time
            if ( $slot_start < ( $now + $lead_time ) ) {
                $slot_start += $slot_step * 60;
                continue;
            }

            // Count overlapping bookings (for capacity check)
            $overlap_count = 0;
            foreach ( $booked_intervals as $interval ) {
                if ( $slot_start < $interval['end'] && $slot_end > $interval['start'] ) {
                    $overlap_count++;
                }
            }

            $available = ( $overlap_count < $capacity );

            $slots[] = array(
                'start_time' => $start_str,
                'end_time'   => $end_str,
                'available'  => $available,
            );

            $slot_start += $slot_step * 60;
        }

        return $slots;
    }

    /**
     * Check if a specific time slot is available for booking.
     *
     * @param int    $staff_id
     * @param string $date       Y-m-d
     * @param string $start_time H:i or H:i:s
     * @param string $end_time   H:i or H:i:s
     * @param int    $capacity   Service capacity (default 1)
     * @param int    $exclude_booking_id  Booking ID to exclude (for reschedule)
     * @return bool
     */
    public function is_slot_available( $staff_id, $date, $start_time, $end_time, $capacity = 1, $exclude_booking_id = 0 ) {
        global $wpdb;

        $staff_id   = absint( $staff_id );
        $date       = sanitize_text_field( $date );
        $start_time = sanitize_text_field( $start_time );
        $end_time   = sanitize_text_field( $end_time );
        $capacity   = max( 1, absint( $capacity ) );

        // Check holiday
        if ( $this->db->is_holiday( $staff_id, $date ) ) {
            return false;
        }

        // Resolve working info from template or schedules table
        $day_of_week  = (int) gmdate( 'w', strtotime( $date ) );
        $working_info = $this->get_staff_working_info( $staff_id, $day_of_week );

        if ( ! $working_info['is_working'] ) {
            return false;
        }

        $work_start = substr( $working_info['start_time'], 0, 5 ); // "HH:MM"
        $work_end   = substr( $working_info['end_time'],   0, 5 );

        // Ensure slot falls within working hours
        if ( substr( $start_time, 0, 5 ) < $work_start || substr( $end_time, 0, 5 ) > $work_end ) {
            return false;
        }

        // Count overlapping bookings
        $bookings_table = $wpdb->prefix . 'bpai_bookings';
        $sql = "SELECT COUNT(*) FROM {$bookings_table}
                WHERE staff_id = %d
                  AND booking_date = %s
                  AND status NOT IN ('cancelled')
                  AND start_time < %s
                  AND end_time > %s";

        $params = array( $staff_id, $date, $end_time, $start_time );

        if ( $exclude_booking_id > 0 ) {
            $sql     .= ' AND id != %d';
            $params[] = absint( $exclude_booking_id );
        }

        $overlap_count = (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $sql is built with %s/%d placeholders above; all values are in $params.

        return ( $overlap_count < $capacity );
    }

    /**
     * Helper: get the first service ID assigned to a staff member.
     *
     * @param int $staff_id
     * @return int
     */
    private function get_first_service_for_staff( $staff_id ) {
        $ids = $this->db->get_staff_service_ids( $staff_id );
        return ! empty( $ids ) ? absint( $ids[0] ) : 0;
    }

    /**
     * Resolve a staff member's working info for a given day of the week.
     *
     * Returns an array with keys:
     *   is_working    bool   Whether the staff works this day.
     *   start_time    string Working hours start, e.g. "09:00:00".
     *   end_time      string Working hours end,   e.g. "17:00:00".
     *   slot_step     int    Minutes between slot start times.
     *
     * Priority: timeslot template > staff schedules table.
     *
     * @param int $staff_id
     * @param int $day_of_week  0 = Sunday … 6 = Saturday.
     * @return array
     */
    public function get_staff_working_info_public( $staff_id, $day_of_week ) {
        return $this->get_staff_working_info( $staff_id, $day_of_week );
    }

    private function get_staff_working_info( $staff_id, $day_of_week ) {
        $staff = $this->db->get_staff( absint( $staff_id ) );

        // --- Timeslot template path ---
        if ( $staff && ! empty( $staff->timeslot_template_id ) ) {
            $template = $this->db->get_timeslot_template( absint( $staff->timeslot_template_id ) );

            if ( $template ) {
                $raw_days = $template->days ?? '';
                if ( strpos( $raw_days, '[' ) !== false ) {
                    $working_days = json_decode( $raw_days, true );
                } else {
                    // comma-separated fallback e.g. "1,2,3,4,5"
                    $working_days = array_filter( array_map( 'trim', explode( ',', $raw_days ) ), 'strlen' );
                }
                $is_working = is_array( $working_days ) && in_array( $day_of_week, array_map( 'intval', $working_days ), true );

                return array(
                    'is_working' => $is_working,
                    'start_time' => $template->start_time ?: '09:00:00',
                    'end_time'   => $template->end_time   ?: '17:00:00',
                    'slot_step'  => absint( $template->slot_duration ) ?: 30,
                );
            }
        }

        // --- Fallback: staff schedules table ---
        $schedules = $this->db->get_staff_schedules( absint( $staff_id ) );

        if ( ! isset( $schedules[ $day_of_week ] ) || $schedules[ $day_of_week ]->is_day_off ) {
            return array(
                'is_working' => false,
                'start_time' => '09:00:00',
                'end_time'   => '17:00:00',
                'slot_step'  => absint( get_option( 'bpai_slot_step', 30 ) ),
            );
        }

        $schedule = $schedules[ $day_of_week ];

        return array(
            'is_working' => true,
            'start_time' => $schedule->start_time,
            'end_time'   => $schedule->end_time,
            'slot_step'  => absint( get_option( 'bpai_slot_step', 30 ) ),
        );
    }
}