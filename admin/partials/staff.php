<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db                 = new BPAI_Database();
$staff_list         = $db->get_staff_list();
$services           = $db->get_services( 'active' );
$timeslot_templates = $db->get_timeslot_templates();

// Build a quick lookup map: template id => template object
$tpl_map = array();
foreach ( $timeslot_templates as $tpl ) {
    $tpl_map[ (int) $tpl->id ] = $tpl;
}
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-two-col">
        <!-- Staff List -->
        <div class="bpai-col-main">
            <div class="bpai-card">
                <div class="bpai-card-header">
                    <h2><?php esc_html_e( 'All Staff Members', 'bookpilot-ai' ); ?></h2>
                </div>
                <table class="widefat bpai-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Photo', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Name', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Contact', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Services', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Time Slots', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'bookpilot-ai' ); ?></th>
                        </tr>
                    </thead>
                    <tbody id="bpai-staff-list">
                        <?php if ( empty( $staff_list ) ) : ?>
                            <tr id="bpai-no-staff"><td colspan="7" style="text-align:center; padding:30px;">
                                <?php esc_html_e( 'No staff members yet. Add your first staff member.', 'bookpilot-ai' ); ?>
                            </td></tr>
                        <?php else : ?>
                            <?php foreach ( $staff_list as $staff ) :
                                $staff_service_ids   = $db->get_staff_service_ids( $staff->id );
                                $staff_service_names = array();
                                foreach ( $services as $svc ) {
                                    if ( in_array( $svc->id, $staff_service_ids ) ) {
                                        $staff_service_names[] = $svc->name;
                                    }
                                }
                            ?>
                                <tr id="staff-row-<?php echo esc_attr( $staff->id ); ?>">
                                    <td>
                                        <?php if ( $staff->photo ) : ?>
                                            <img src="<?php echo esc_url( $staff->photo ); ?>" alt="" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">
                                        <?php else : ?>
                                            <div style="width:40px; height:40px; border-radius:50%; background:#ddd; display:flex; align-items:center; justify-content:center;">
                                                <span class="dashicons dashicons-admin-users" style="color:#999;"></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html( $staff->name ); ?></strong>
                                        <?php if ( $staff->bio ) : ?>
                                            <br><small><?php echo esc_html( wp_trim_words( $staff->bio, 8 ) ); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo esc_attr( $staff->email ); ?>"><?php echo esc_html( $staff->email ); ?></a><br>
                                        <?php if ( $staff->phone ) : ?>
                                            <small><?php echo esc_html( $staff->phone ); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( ! empty( $staff_service_names ) ) : ?>
                                            <small><?php echo esc_html( implode( ', ', $staff_service_names ) ); ?></small>
                                        <?php else : ?>
                                            <small style="color:#999;"><?php esc_html_e( 'None assigned', 'bookpilot-ai' ); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $assigned_tpl_id = (int) ( $staff->timeslot_template_id ?? 0 );
                                        if ( $assigned_tpl_id && isset( $tpl_map[ $assigned_tpl_id ] ) ) :
                                            $t = $tpl_map[ $assigned_tpl_id ];
                                        ?>
                                            <small><?php echo esc_html( $t->name ); ?></small><br>
                                            <small style="color:#777;"><?php echo esc_html( $t->slot_duration ); ?> <?php esc_html_e( 'min slots', 'bookpilot-ai' ); ?></small>
                                        <?php else : ?>
                                            <small style="color:#999;"><?php esc_html_e( 'None', 'bookpilot-ai' ); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="bpai-badge bpai-badge-<?php echo esc_attr( $staff->status ); ?>">
                                            <?php echo esc_html( ucfirst( $staff->status ) ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $staff_service_ids_for_btn = $db->get_staff_service_ids( $staff->id );
                                        $staff_data_attr = wp_json_encode( array(
                                            'id'                   => $staff->id,
                                            'name'                 => $staff->name,
                                            'email'                => $staff->email,
                                            'phone'                => $staff->phone,
                                            'bio'                  => $staff->bio,
                                            'photo'                => $staff->photo,
                                            'status'               => $staff->status,
                                            'timeslot_template_id' => $staff->timeslot_template_id ?? '',
                                            'services'             => $staff_service_ids_for_btn,
                                        ) );
                                        ?>
                                        <button type="button" class="button button-small bpai-edit-staff"
                                                data-staff='<?php echo esc_attr( $staff_data_attr ); ?>'>
                                            <?php esc_html_e( 'Edit', 'bookpilot-ai' ); ?>
                                        </button>
                                        <button type="button" class="button button-small bpai-delete-staff"
                                                data-staff-id="<?php echo esc_attr( $staff->id ); ?>">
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
            <div class="bpai-card" id="bpai-staff-form-card">
                <div class="bpai-card-header">
                    <h2 id="bpai-staff-form-title"><?php esc_html_e( 'Add New Staff Member', 'bookpilot-ai' ); ?></h2>
                </div>
                <div style="padding:15px;">
                    <input type="hidden" id="bpai-staff-id" value="0">

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Full Name *', 'bookpilot-ai' ); ?></label>
                        <input type="text" id="bpai-staff-name" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Jane Smith', 'bookpilot-ai' ); ?>">
                    </div>

                    <div class="bpai-form-row bpai-form-row-half">
                        <div>
                            <label><?php esc_html_e( 'Email *', 'bookpilot-ai' ); ?></label>
                            <input type="email" id="bpai-staff-email" class="widefat">
                        </div>
                        <div>
                            <label><?php esc_html_e( 'Phone', 'bookpilot-ai' ); ?></label>
                            <input type="text" id="bpai-staff-phone" class="widefat">
                        </div>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Bio', 'bookpilot-ai' ); ?></label>
                        <textarea id="bpai-staff-bio" class="widefat" rows="2" placeholder="<?php esc_attr_e( 'Short bio...', 'bookpilot-ai' ); ?>"></textarea>
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Photo URL', 'bookpilot-ai' ); ?></label>
                        <input type="url" id="bpai-staff-photo" class="widefat" placeholder="https://">
                    </div>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Status', 'bookpilot-ai' ); ?></label>
                        <select id="bpai-staff-status" class="widefat">
                            <option value="active"><?php esc_html_e( 'Active', 'bookpilot-ai' ); ?></option>
                            <option value="inactive"><?php esc_html_e( 'Inactive', 'bookpilot-ai' ); ?></option>
                        </select>
                    </div>

                    <?php if ( ! empty( $services ) ) : ?>
                        <div class="bpai-form-row">
                            <label><?php esc_html_e( 'Assigned Services', 'bookpilot-ai' ); ?></label>
                            <div class="bpai-checkbox-list">
                                <?php foreach ( $services as $svc ) : ?>
                                    <label class="bpai-checkbox-item">
                                        <input type="checkbox" class="bpai-staff-service" value="<?php echo esc_attr( $svc->id ); ?>">
                                        <?php echo esc_html( $svc->name ); ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="bpai-form-row">
                        <label><?php esc_html_e( 'Time Slot Template', 'bookpilot-ai' ); ?></label>
                        <?php if ( ! empty( $timeslot_templates ) ) : ?>
                            <select id="bpai-staff-timeslot-template" class="widefat">
                                <option value=""><?php esc_html_e( '— No template —', 'bookpilot-ai' ); ?></option>
                                <?php foreach ( $timeslot_templates as $tpl ) : ?>
                                    <option value="<?php echo esc_attr( $tpl->id ); ?>">
                                        <?php echo esc_html( $tpl->name ); ?>
                                        (<?php echo esc_html( $tpl->slot_duration ); ?> <?php esc_html_e( 'min slots', 'bookpilot-ai' ); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else : ?>
                            <p class="description">
                                <?php
                                printf(
                                    wp_kses(
                                        /* translators: %s = Time Slots page URL */
                                        __( 'No templates found. <a href="%s">Create a time slot template</a> first.', 'bookpilot-ai' ),
                                        array( 'a' => array( 'href' => array() ) )
                                    ),
                                    esc_url( admin_url( 'admin.php?page=bpai-timeslots' ) )
                                );
                                ?>
                            </p>
                            <select id="bpai-staff-timeslot-template" class="widefat" disabled>
                                <option value=""><?php esc_html_e( '— No templates available —', 'bookpilot-ai' ); ?></option>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div class="bpai-form-actions">
                        <button type="button" id="bpai-save-staff-btn" class="button button-primary">
                            <?php esc_html_e( 'Save Staff Member', 'bookpilot-ai' ); ?>
                        </button>
                        <button type="button" id="bpai-reset-staff-btn" class="button">
                            <?php esc_html_e( 'Reset', 'bookpilot-ai' ); ?>
                        </button>
                    </div>
                    <div id="bpai-staff-feedback" class="bpai-feedback" style="display:none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
