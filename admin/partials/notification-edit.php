<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db       = new BPAI_Database();
$services = $db->get_services( 'active' );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only edit link.
$notif_id = isset( $_GET['notification_id'] ) ? absint( $_GET['notification_id'] ) : 0;
$n        = $notif_id ? $db->get_notification( $notif_id ) : null;

// Current values (with sensible defaults for "add new").
$v_name    = $n ? $n->name : '';
$v_trigger = $n ? $n->trigger_event : 'approved';
$v_subject = $n ? $n->subject : '';
$v_body    = $n ? $n->body : '';
$v_enabled = $n ? (int) $n->enabled : 1;
$v_timing  = $n ? $n->timing_type : 'immediate';
$v_offset  = $n ? (int) $n->timing_offset : 1440;
$v_status  = $n ? ( $n->appointment_status ?? 'any' ) : 'any';
$v_custom  = $n ? $n->custom_email : '';
$v_sendonly = $n ? (int) ( $n->send_only ?? 0 ) : 0;

$v_recipients = array( 'customer' );
if ( $n ) {
    $raw          = ! empty( $n->recipients ) ? $n->recipients : $n->recipient;
    $v_recipients = array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) );
}
$v_services = array();
if ( $n && ! empty( $n->services ) ) {
    $v_services = array_filter( array_map( 'absint', explode( ',', (string) $n->services ) ) );
}

$is_scheduled = in_array( $v_timing, array( 'before', 'after' ), true );
$active_event = $is_scheduled ? 'approved' : $v_trigger;

$action_events = array(
    'approved'        => __( 'Approved', 'bookpilot-ai' ),
    'pending'         => __( 'Pending', 'bookpilot-ai' ),
    'rejected'        => __( 'Rejected', 'bookpilot-ai' ),
    'cancelled'       => __( 'Canceled', 'bookpilot-ai' ),
    'details_changed' => __( 'Details changed', 'bookpilot-ai' ),
    'rescheduled'     => __( 'Rescheduled', 'bookpilot-ai' ),
);
$recipient_labels = array(
    'customer' => __( 'Client', 'bookpilot-ai' ),
    'employee' => __( 'Staff', 'bookpilot-ai' ),
    'admin'    => __( 'Administrators', 'bookpilot-ai' ),
    'custom'   => __( 'Custom', 'bookpilot-ai' ),
);
$status_options = array(
    'any'       => __( 'Any', 'bookpilot-ai' ),
    'pending'   => __( 'Pending', 'bookpilot-ai' ),
    'confirmed' => __( 'Confirmed', 'bookpilot-ai' ),
    'cancelled' => __( 'Cancelled', 'bookpilot-ai' ),
    'completed' => __( 'Completed', 'bookpilot-ai' ),
);
$placeholders = array(
    '{customer_name}', '{customer_email}', '{customer_phone}',
    '{service_name}', '{staff_name}', '{staff_email}',
    '{date}', '{time}', '{start_time}', '{end_time}',
    '{price}', '{booking_id}', '{status}', '{payment_method}',
    '{notes}', '{reason}', '{company_name}', '{site_url}',
);

$list_url = admin_url( 'admin.php?page=bpai-notifications' );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline">
        <?php echo $n ? esc_html__( 'Edit Notification', 'bookpilot-ai' ) : esc_html__( 'Add Notification', 'bookpilot-ai' ); ?>
    </h1>
    <a href="<?php echo esc_url( $list_url ); ?>" class="page-title-action"><?php esc_html_e( '← Back to notifications', 'bookpilot-ai' ); ?></a>
    <hr class="wp-header-end">

    <div class="bpai-card" id="bpai-notif-form-card" data-list-url="<?php echo esc_url( $list_url ); ?>">
        <div style="padding:18px;max-width:760px;">
            <input type="hidden" id="bpai-notif-id" value="<?php echo esc_attr( $notif_id ); ?>">
            <input type="hidden" id="bpai-notif-is-custom" value="<?php echo esc_attr( $n ? (int) $n->is_custom : 1 ); ?>">
            <input type="hidden" id="bpai-notif-trigger" value="<?php echo esc_attr( $v_trigger ); ?>">

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Notification name *', 'bookpilot-ai' ); ?></label>
                <input type="text" id="bpai-notif-name" class="widefat" placeholder="<?php esc_attr_e( 'Notification name', 'bookpilot-ai' ); ?>" value="<?php echo esc_attr( $v_name ); ?>">
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'State', 'bookpilot-ai' ); ?></label>
                <label class="bpai-inline-radio"><input type="radio" name="bpai-notif-state" value="0" <?php checked( $v_enabled, 0 ); ?>> <?php esc_html_e( 'Disabled', 'bookpilot-ai' ); ?></label>
                <label class="bpai-inline-radio"><input type="radio" name="bpai-notif-state" value="1" <?php checked( $v_enabled, 1 ); ?>> <?php esc_html_e( 'Enabled', 'bookpilot-ai' ); ?></label>
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Notification type', 'bookpilot-ai' ); ?></label>
                <label class="bpai-inline-radio"><input type="radio" name="bpai-notif-type" value="action" <?php checked( $is_scheduled, false ); ?>> <?php esc_html_e( 'Action-based notification', 'bookpilot-ai' ); ?></label>
                <label class="bpai-inline-radio"><input type="radio" name="bpai-notif-type" value="scheduled" <?php checked( $is_scheduled, true ); ?>> <?php esc_html_e( 'Scheduled notification', 'bookpilot-ai' ); ?></label>
            </div>

            <div class="bpai-form-row" id="bpai-notif-action-row"<?php echo $is_scheduled ? ' style="display:none;"' : ''; ?>>
                <label><?php esc_html_e( 'Event', 'bookpilot-ai' ); ?></label>
                <div class="bpai-action-events">
                    <?php foreach ( $action_events as $key => $label ) : ?>
                    <button type="button" class="button bpai-action-event<?php echo $active_event === $key ? ' bpai-action-active' : ''; ?>" data-event="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bpai-form-row" id="bpai-notif-scheduled-row"<?php echo $is_scheduled ? '' : ' style="display:none;"'; ?>>
                <label><?php esc_html_e( 'Send', 'bookpilot-ai' ); ?></label>
                <div class="bpai-form-row-half">
                    <div>
                        <select id="bpai-notif-timing-type" class="widefat">
                            <option value="before" <?php selected( $v_timing, 'before' ); ?>><?php esc_html_e( 'Before appointment', 'bookpilot-ai' ); ?></option>
                            <option value="after" <?php selected( $v_timing, 'after' ); ?>><?php esc_html_e( 'After appointment', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>
                    <div>
                        <input type="number" id="bpai-notif-offset" class="widefat" min="0" step="5" value="<?php echo esc_attr( $v_offset ); ?>" placeholder="<?php esc_attr_e( 'Minutes', 'bookpilot-ai' ); ?>">
                    </div>
                </div>
                <p class="description"><?php esc_html_e( 'Offset in minutes (e.g. 1440 = 24 hours). Requires the hourly cron to run.', 'bookpilot-ai' ); ?></p>
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Appointment status', 'bookpilot-ai' ); ?></label>
                <select id="bpai-notif-status" class="widefat">
                    <?php foreach ( $status_options as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v_status, $key ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e( 'Only send when the appointment has this status.', 'bookpilot-ai' ); ?></p>
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Services', 'bookpilot-ai' ); ?></label>
                <div class="bpai-checkbox-list" id="bpai-notif-services" style="max-height:160px;overflow:auto;">
                    <?php if ( empty( $services ) ) : ?>
                        <p class="description" style="margin:0;"><?php esc_html_e( 'No active services found.', 'bookpilot-ai' ); ?></p>
                    <?php else : ?>
                        <?php foreach ( $services as $svc ) : ?>
                        <label class="bpai-checkbox-item">
                            <input type="checkbox" class="bpai-notif-service" value="<?php echo esc_attr( $svc->id ); ?>" <?php checked( in_array( (int) $svc->id, $v_services, true ) ); ?>>
                            <?php echo esc_html( $svc->name ); ?>
                        </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <p class="description"><?php esc_html_e( 'Leave all unchecked to apply to all services.', 'bookpilot-ai' ); ?></p>
            </div>

            <div class="bpai-form-row">
                <label class="bpai-checkbox-item">
                    <input type="checkbox" id="bpai-notif-send-only" <?php checked( $v_sendonly, 1 ); ?>>
                    <?php esc_html_e( 'Send only this notification', 'bookpilot-ai' ); ?>
                </label>
                <p class="description"><?php esc_html_e( 'If enabled, the default notification will not be sent for the selected services.', 'bookpilot-ai' ); ?></p>
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Recipients', 'bookpilot-ai' ); ?></label>
                <div class="bpai-checkbox-list">
                    <?php foreach ( $recipient_labels as $key => $label ) : ?>
                    <label class="bpai-checkbox-item">
                        <input type="checkbox" class="bpai-notif-recipient" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $v_recipients, true ) ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bpai-form-row" id="bpai-notif-custom-email-row"<?php echo in_array( 'custom', $v_recipients, true ) ? '' : ' style="display:none;"'; ?>>
                <label><?php esc_html_e( 'Custom email address', 'bookpilot-ai' ); ?></label>
                <input type="email" id="bpai-notif-custom-email" class="widefat" placeholder="name@example.com" value="<?php echo esc_attr( $v_custom ); ?>">
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Subject *', 'bookpilot-ai' ); ?></label>
                <input type="text" id="bpai-notif-subject" class="widefat bpai-notif-insertable" placeholder="<?php esc_attr_e( 'Booking Confirmation – {service_name}', 'bookpilot-ai' ); ?>" value="<?php echo esc_attr( $v_subject ); ?>">
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Body *', 'bookpilot-ai' ); ?></label>
                <?php
                wp_editor( $v_body, 'bpai-notif-body', array(
                    'textarea_name' => 'bpai_notif_body',
                    'textarea_rows' => 10,
                    'media_buttons' => false,
                    'teeny'         => true,
                    'tinymce'       => true,
                    'quicktags'     => true,
                ) );
                ?>
            </div>

            <div class="bpai-form-row">
                <label><?php esc_html_e( 'Insert placeholder', 'bookpilot-ai' ); ?></label>
                <div class="bpai-notif-placeholders">
                    <?php foreach ( $placeholders as $ph ) : ?>
                    <button type="button" class="button button-small bpai-ph-chip" data-token="<?php echo esc_attr( $ph ); ?>"><?php echo esc_html( $ph ); ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="description"><?php esc_html_e( 'Click to insert into the subject (when focused) or the message body.', 'bookpilot-ai' ); ?></p>
            </div>

            <div class="bpai-form-actions">
                <button type="button" id="bpai-save-notification-btn" class="button button-primary">
                    <?php esc_html_e( 'Save Notification', 'bookpilot-ai' ); ?>
                </button>
                <a href="<?php echo esc_url( $list_url ); ?>" class="button"><?php esc_html_e( 'Cancel', 'bookpilot-ai' ); ?></a>
            </div>
            <div id="bpai-notif-feedback" class="bpai-feedback" style="display:none;"></div>
        </div>
    </div>
</div>
