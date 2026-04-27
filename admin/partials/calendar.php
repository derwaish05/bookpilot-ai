<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template/partial file, variables are local scope only.

$db          = new BPAI_Database();
$staff_list  = $db->get_staff_list( 'active' );
$services    = $db->get_services( 'active' );
?>
<div class="wrap bpai-wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e( 'Booking Calendar', 'bookpilot-ai' ); ?></h1>
    <hr class="wp-header-end">

    <div class="bpai-calendar-toolbar">
        <div class="bpai-calendar-filters">
            <select id="bpai-cal-staff-filter" class="bpai-filter-select">
                <option value=""><?php esc_html_e( 'All Staff', 'bookpilot-ai' ); ?></option>
                <?php foreach ( $staff_list as $staff ) : ?>
                    <option value="<?php echo esc_attr( $staff->id ); ?>"><?php echo esc_html( $staff->name ); ?></option>
                <?php endforeach; ?>
            </select>
            <select id="bpai-cal-service-filter" class="bpai-filter-select">
                <option value=""><?php esc_html_e( 'All Services', 'bookpilot-ai' ); ?></option>
                <?php foreach ( $services as $svc ) : ?>
                    <option value="<?php echo esc_attr( $svc->id ); ?>"><?php echo esc_html( $svc->name ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="bpai-calendar-legend">
            <span class="bpai-legend-item"><span style="background:#f39c12"></span><?php esc_html_e( 'Pending', 'bookpilot-ai' ); ?></span>
            <span class="bpai-legend-item"><span style="background:#27ae60"></span><?php esc_html_e( 'Confirmed', 'bookpilot-ai' ); ?></span>
            <span class="bpai-legend-item"><span style="background:#e74c3c"></span><?php esc_html_e( 'Cancelled', 'bookpilot-ai' ); ?></span>
            <span class="bpai-legend-item"><span style="background:#3498db"></span><?php esc_html_e( 'Completed', 'bookpilot-ai' ); ?></span>
        </div>
    </div>

    <div class="bpai-card">
        <div id="bpai-calendar" style="padding:15px;"></div>
    </div>

    <!-- Booking Detail Modal -->
    <div id="bpai-cal-modal" class="bpai-modal" style="display:none;">
        <div class="bpai-modal-overlay"></div>
        <div class="bpai-modal-content">
            <div class="bpai-modal-header">
                <h3 id="bpai-cal-modal-title"><?php esc_html_e( 'Booking Details', 'bookpilot-ai' ); ?></h3>
                <button type="button" class="bpai-modal-close">&times;</button>
            </div>
            <div class="bpai-modal-body" id="bpai-cal-modal-body">
                <!-- Populated via JS -->
            </div>
            <div class="bpai-modal-footer">
                <a id="bpai-cal-modal-view" href="#" class="button button-primary" target="_blank">
                    <?php esc_html_e( 'View Full Details', 'bookpilot-ai' ); ?>
                </a>
                <button type="button" class="button bpai-modal-close">
                    <?php esc_html_e( 'Close', 'bookpilot-ai' ); ?>
                </button>
            </div>
        </div>
    </div>
</div>
