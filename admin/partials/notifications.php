<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db            = new BPAI_Database();
$notifications = $db->get_notifications();

$trigger_labels = array(
    'approved'        => __( 'Approved', 'bookpilot-ai' ),
    'pending'         => __( 'Pending', 'bookpilot-ai' ),
    'rejected'        => __( 'Rejected', 'bookpilot-ai' ),
    'cancelled'       => __( 'Canceled', 'bookpilot-ai' ),
    'details_changed' => __( 'Details changed', 'bookpilot-ai' ),
    'rescheduled'     => __( 'Rescheduled', 'bookpilot-ai' ),
    'reminder'        => __( 'Reminder (scheduled)', 'bookpilot-ai' ),
    'follow_up'       => __( 'Follow-up (scheduled)', 'bookpilot-ai' ),
    'scheduled'       => __( 'Scheduled', 'bookpilot-ai' ),
    'custom'          => __( 'Custom', 'bookpilot-ai' ),
);
$recipient_labels = array(
    'customer' => __( 'Client', 'bookpilot-ai' ),
    'employee' => __( 'Staff', 'bookpilot-ai' ),
    'admin'    => __( 'Administrators', 'bookpilot-ai' ),
    'custom'   => __( 'Custom', 'bookpilot-ai' ),
);

$add_url        = admin_url( 'admin.php?page=bpai-notification-edit' );
$emails_enabled = (bool) get_option( 'bpai_enable_email_notifications', 1 );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Notifications', 'bookpilot-ai' ); ?></h1>
    <a href="<?php echo esc_url( $add_url ); ?>" class="page-title-action"><?php esc_html_e( 'Add Notification', 'bookpilot-ai' ); ?></a>
    <hr class="wp-header-end">

    <?php if ( ! $emails_enabled ) : ?>
    <div class="notice notice-warning" style="margin:14px 0;">
        <p>
            <?php
            printf(
                /* translators: %s = URL of the Settings page */
                wp_kses( __( 'Email notifications are currently disabled in <a href="%s">Settings</a>. Notifications below will not be sent until you enable them.', 'bookpilot-ai' ), array( 'a' => array( 'href' => array() ) ) ),
                esc_url( admin_url( 'admin.php?page=bpai-settings' ) )
            );
            ?>
        </p>
    </div>
    <?php endif; ?>

    <div class="bpai-card">
        <div class="bpai-card-header">
            <h2><?php esc_html_e( 'All Notifications', 'bookpilot-ai' ); ?></h2>
        </div>
        <table class="widefat bpai-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Trigger', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Recipients', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Timing', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Enabled', 'bookpilot-ai' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                </tr>
            </thead>
            <tbody id="bpai-notif-tbody">
                <?php if ( empty( $notifications ) ) : ?>
                    <tr><td colspan="6" style="text-align:center;color:#999;padding:20px;">
                        <?php esc_html_e( 'No notifications yet. Add one using the “Add Notification” button.', 'bookpilot-ai' ); ?>
                    </td></tr>
                <?php else : ?>
                    <?php foreach ( $notifications as $n ) :
                        if ( $n->timing_type === 'before' ) {
                            /* translators: %d = number of minutes before the appointment */
                            $timing = sprintf( __( '%d min before', 'bookpilot-ai' ), (int) $n->timing_offset );
                        } elseif ( $n->timing_type === 'after' ) {
                            /* translators: %d = number of minutes after the appointment */
                            $timing = sprintf( __( '%d min after', 'bookpilot-ai' ), (int) $n->timing_offset );
                        } else {
                            $timing = __( 'Immediate', 'bookpilot-ai' );
                        }
                        $recip_raw  = ! empty( $n->recipients ) ? $n->recipients : $n->recipient;
                        $recip_list = array();
                        foreach ( explode( ',', (string) $recip_raw ) as $r ) {
                            $r = trim( $r );
                            if ( $r !== '' ) {
                                $recip_list[] = $recipient_labels[ $r ] ?? $r;
                            }
                        }
                        $edit_url = add_query_arg( 'notification_id', $n->id, $add_url );
                    ?>
                    <tr id="notif-row-<?php echo esc_attr( $n->id ); ?>">
                        <td><strong><?php echo esc_html( $n->name ); ?></strong></td>
                        <td><?php echo esc_html( $trigger_labels[ $n->trigger_event ] ?? $n->trigger_event ); ?></td>
                        <td><small><?php echo esc_html( implode( ', ', $recip_list ) ); ?></small></td>
                        <td><small><?php echo esc_html( $timing ); ?></small></td>
                        <td>
                            <label class="bpai-switch">
                                <input type="checkbox" class="bpai-notif-toggle" data-id="<?php echo esc_attr( $n->id ); ?>" <?php checked( (int) $n->enabled, 1 ); ?>>
                                <span class="bpai-switch-slider"></span>
                            </label>
                        </td>
                        <td>
                            <a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?></a>
                            <button type="button" class="button button-small bpai-test-notification" data-id="<?php echo esc_attr( $n->id ); ?>">
                                <?php esc_html_e( 'Test', 'bookpilot-ai' ); ?>
                            </button>
                            <button type="button" class="button button-small bpai-delete-notification" data-id="<?php echo esc_attr( $n->id ); ?>">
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
