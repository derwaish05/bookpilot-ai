<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db        = new BPAI_Database();
$templates = $db->get_timeslot_templates();

$day_names = array(
    0 => __( 'Sunday', 'bookpilot-ai' ),
    1 => __( 'Monday', 'bookpilot-ai' ),
    2 => __( 'Tuesday', 'bookpilot-ai' ),
    3 => __( 'Wednesday', 'bookpilot-ai' ),
    4 => __( 'Thursday', 'bookpilot-ai' ),
    5 => __( 'Friday', 'bookpilot-ai' ),
    6 => __( 'Saturday', 'bookpilot-ai' ),
);

$slot_options = array( 15, 30, 45, 60, 90, 120 );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Time Slot Templates', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-two-col">
        <!-- Templates List -->
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'All Templates', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Days', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Working Hours', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Slot Duration', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody id="bpai-timeslots-list">
                        <?php if ( empty( $templates ) ) : ?>
                            <tr id="bpai-no-timeslots"><td colspan="5" style="text-align:center; padding:30px;">
                                <?php esc_html_e( 'No templates yet. Create your first time slot template.', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $templates as $tpl ) :
                                $days_arr   = json_decode( $tpl->days, true ) ?: array();
                                $day_labels = array_map( function( $d ) use ( $day_names ) {
                                    return $day_names[ $d ] ?? '';
                                }, $days_arr );
                                $days_str   = implode( ', ', array_filter( $day_labels ) );
                                $hours_str  = substr( $tpl->start_time, 0, 5 ) . ' &ndash; ' . substr( $tpl->end_time, 0, 5 );
                            ?>
                                <tr id="timeslot-row-<?php echo esc_attr( $tpl->id ); ?>">
                                    <td><strong><?php echo esc_html( $tpl->name ); ?></strong></td>
                                    <td><small><?php echo esc_html( $days_str ); ?></small></td>
                                    <td><?php echo esc_html( substr( $tpl->start_time, 0, 5 ) . ' – ' . substr( $tpl->end_time, 0, 5 ) ); ?></td>
                                    <td><?php
                                        $mins = (int) $tpl->slot_duration;
                                        if ( $mins >= 10080 && $mins % 10080 === 0 ) {
                                            $n = $mins / 10080;
                                            echo esc_html( $n . ' ' . ( $n === 1 ? __( 'week', 'bookpilot-ai' ) : __( 'weeks', 'bookpilot-ai' ) ) );
                                        } elseif ( $mins >= 1440 && $mins % 1440 === 0 ) {
                                            $n = $mins / 1440;
                                            echo esc_html( $n . ' ' . ( $n === 1 ? __( 'day', 'bookpilot-ai' ) : __( 'days', 'bookpilot-ai' ) ) );
                                        } elseif ( $mins >= 60 && $mins % 60 === 0 ) {
                                            $n = $mins / 60;
                                            echo esc_html( $n . ' ' . ( $n === 1 ? __( 'hour', 'bookpilot-ai' ) : __( 'hours', 'bookpilot-ai' ) ) );
                                        } else {
                                            echo esc_html( $mins . ' ' . __( 'min', 'bookpilot-ai' ) );
                                        }
                                    ?></td>
                                    <td>
                                        <button type="button" class="button button-small bpai-edit-timeslot"
                                                data-template='<?php echo esc_attr( wp_json_encode( array(
                                                    'id'            => $tpl->id,
                                                    'name'          => $tpl->name,
                                                    'days'          => $days_arr,
                                                    'start_time'    => substr( $tpl->start_time, 0, 5 ),
                                                    'end_time'      => substr( $tpl->end_time, 0, 5 ),
                                                    'slot_duration' => (int) $tpl->slot_duration,
                                                ) ) ); ?>'>
                                            <?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?>
                                        </button>
                                        <button type="button" class="button button-small bpai-delete-timeslot"
                                                data-template-id="<?php echo esc_attr( $tpl->id ); ?>">
                                            <?php esc_html_e( 'Delete', 'bookpilot-ai' ); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add/Edit Form -->
        <div class="bpai-col-sidebar">
            <div class="bpai-card" id="bpai-timeslot-form-card">
                <div class="bpai-card-header">
                    <h2 id="bpai-timeslot-form-title"><?php esc_html_e( 'Add New Template', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <input type="hidden" id="bpai-timeslot-id" value="0">

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Template Name *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-timeslot-name" class="widefat"
                               placeholder="<?php esc_attr_e( 'e.g. Weekday 9–5', 'bookpilot-ai' ); ?>">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Working Days *', 'bookpilot-ai' ); ?></label>
                        <div class="bpai-checkbox-list">
                            <?php foreach ( $day_names as $day_num => $day_name ) : ?>
                                <label class="bpai-checkbox-item">
                                    <input type="checkbox" class="bpai-timeslot-day" value="<?php echo esc_attr( $day_num ); ?>">
                                    <?php echo esc_html( $day_name ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'Start Time *', 'bookpilot-ai' ); ?></label>
                            <input type="time" id="bpai-timeslot-start" class="widefat">
                        </div>
                        <div>
                            <label><?php esc_html_e( 'End Time *', 'bookpilot-ai' ); ?></label>
                            <input type="time" id="bpai-timeslot-end" class="widefat">
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Slot Duration *', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-timeslot-duration" class="widefat">
                            <?php foreach ( $slot_options as $mins ) : ?>
                                <option value="<?php echo esc_attr( $mins ); ?>" <?php selected( $mins, 30 ); ?>>
                                    <?php echo esc_html( $mins ) . ' ' . esc_html__( 'minutes', 'bookpilot-ai' ); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="custom"><?php esc_html_e( 'Custom…', 'bookpilot-ai' ); ?></option>
                        </select>

                        <div id="bpai-timeslot-custom-wrap" style="display:none;margin-top:8px;display:none;">
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="number" id="bpai-timeslot-custom-value" class="widefat"
                                       min="1" placeholder="<?php esc_attr_e( 'e.g. 2', 'bookpilot-ai' ); ?>"
                                       style="max-width:100px;">
                                <select id="bpai-timeslot-custom-unit" class="widefat" style="max-width:120px;">
                                    <option value="minute"><?php esc_html_e( 'Minute(s)', 'bookpilot-ai' ); ?></option>
                                    <option value="hour"><?php esc_html_e( 'Hour(s)', 'bookpilot-ai' ); ?></option>
                                    <option value="day"><?php esc_html_e( 'Day(s)', 'bookpilot-ai' ); ?></option>
                                    <option value="week"><?php esc_html_e( 'Week(s)', 'bookpilot-ai' ); ?></option>
                                </select>
                            </div>
                            <p class="description" style="margin-top:4px;">
                                <?php esc_html_e( 'Duration will be stored in minutes.', 'bookpilot-ai' ); ?>
                            </p>
                        </div>
                    </div>

                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-timeslot-btn" class="button button-primary">
                            <?php esc_html_e( 'Save Template', 'bookpilot-ai' ); ?>
                        </button>
                        <button type="button" id="bpai-reset-timeslot-btn" class="button">
                            <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-timeslot-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
