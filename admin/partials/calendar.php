<?php
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$db         = new BPAI_Database();
$staff_list = $db->get_staff_list( 'active' );
$services   = $db->get_services( 'active' );
$currency   = get_option( 'bpai_currency_symbol', '$' );
?>
<div class="wrap bpai-wrap" style="padding:0;margin:0;max-width:100%;padding-right: 20px;">
<style>
/* ── Calendar — aligned to plugin theme ──────────────────── */
:root {
    --bpai-blue:   #3858e9;
    --bpai-dark:   #2c3e50;
    --bpai-text:   #555;
    --bpai-muted:  #7f8c8d;
    --bpai-border: #e0e0e0;
    --bpai-bg:     #f8f9fa;
    --bpai-white:  #fff;
}

#bpai-cal-page { background:#f0f0f1; min-height:calc(100vh - 32px); display:flex; flex-direction:column; }

/* ── Toolbar ─────────────────────────────────────────────── */
#bpai-cal-toolbar { display:flex; align-items:center; gap:8px; padding:12px 0 16px; flex-wrap:wrap; }
#bpai-cal-toolbar .bpai-cal-nav { display:flex; align-items:center; gap:4px; }
#bpai-cal-toolbar .bpai-cal-nav button { background:var(--bpai-white); border:1px solid #ccc; border-radius:4px; width:32px; height:32px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:15px; color:var(--bpai-dark); transition:background .15s; }
#bpai-cal-toolbar .bpai-cal-nav button:hover { background:var(--bpai-bg); }
#bpai-cal-today-btn { background:var(--bpai-white); border:1px solid #ccc; border-radius:4px; padding:5px 14px; font-size:13px; font-weight:600; color:var(--bpai-dark); cursor:pointer; height:32px; }
#bpai-cal-today-btn:hover { background:var(--bpai-bg); }
#bpai-cal-title { font-size:16px; font-weight:700; color:var(--bpai-dark); min-width:130px; }
#bpai-cal-view-select { background:var(--bpai-white); border:1px solid #ccc; border-radius:2px; padding:6px 16px; font-size:13px; color:var(--bpai-dark); line-height:2; }
#bpai-cal-add-btn { background:var(--bpai-blue); color:#fff; border:none; padding:6px 16px; cursor:pointer; gap:5px; line-height:2; }
#bpai-cal-add-btn:hover { background:#2980b9; }
#bpai-cal-filter-btn { background:var(--bpai-white); border:1px solid #ccc; border-radius:4px; width:32px; height:32px; cursor:pointer; display:flex; align-items:center; justify-content:center; color:var(--bpai-text); }
#bpai-cal-filter-btn:hover { background:var(--bpai-bg); }

/* ── FullCalendar overrides ───────────────────────────────── */
#bpai-calendar-wrap { flex:1; padding:0 0 20px; }
#bpai-calendar .fc { background:var(--bpai-white); border:1px solid var(--bpai-border); border-radius:6px; box-shadow:0 1px 3px rgba(0,0,0,.05); overflow:hidden; }
#bpai-calendar .fc-daygrid.fc-dayGridMonth-view.fc-view { background:var(--bpai-white); }
#bpai-calendar .fc-toolbar { display:none !important; }
#bpai-calendar .fc-col-header-cell { background:var(--bpai-bg); font-size:12px; font-weight:600; color:var(--bpai-text); text-transform:uppercase; letter-spacing:.4px; padding:8px 0; border-bottom:1px solid var(--bpai-border); }
#bpai-calendar .fc-daygrid-day { min-height:90px; }
#bpai-calendar .fc-daygrid-day-number { font-size:13px; color:var(--bpai-dark); font-weight:500; padding:6px 8px; }
#bpai-calendar .fc-day-today { background:#ebf5fb !important; }
#bpai-calendar .fc-day-today .fc-daygrid-day-number { background:var(--bpai-blue); color:#fff; border-radius:50%; width:26px; height:26px; display:flex; align-items:center; justify-content:center; padding:0; }
#bpai-calendar .fc-daygrid-event { background:transparent !important; border:none !important; box-shadow:none !important; margin:1px 4px; }
#bpai-calendar .fc-event-title { display:none; }
#bpai-calendar .fc-day-other .fc-daygrid-day-number { color:#bbb; }
#bpai-calendar .fc-daygrid-day-frame { padding:2px; }

/* Custom event pill */
.bpai-cal-event { display:flex; align-items:center; gap:4px; padding:2px 5px; border-radius:3px; font-size:12px; cursor:pointer; overflow:hidden; white-space:nowrap; }
.bpai-cal-event:hover { background:rgba(0,0,0,.04); }
.bpai-cal-event-dot { width:7px; height:7px; border-radius:50%; flex-shrink:0; }
.bpai-cal-event-text { overflow:hidden; text-overflow:ellipsis; color:var(--bpai-dark); font-size:12px; }
.bpai-cal-event-text strong { font-weight:600; color:var(--bpai-text); margin-right:2px; }

/* ── Hover tooltip ────────────────────────────────────────── */
#bpai-cal-tooltip { position:fixed; z-index:99998; background:var(--bpai-white); border:1px solid var(--bpai-border); border-radius:6px; box-shadow:0 4px 16px rgba(0,0,0,.12); padding:12px 14px; width:250px; font-size:13px; pointer-events:none; transition:opacity .1s; }
#bpai-cal-tooltip .bpai-tt-title { font-weight:700; color:var(--bpai-dark); margin-bottom:8px; font-size:13px; }
#bpai-cal-tooltip .bpai-tt-row { display:flex; align-items:center; gap:7px; color:var(--bpai-text); margin-bottom:5px; font-size:12px; }
#bpai-cal-tooltip .bpai-tt-icon { color:var(--bpai-muted); width:15px; text-align:center; flex-shrink:0; }

/* ── Detail panel (right slide-in) ───────────────────────── */
#bpai-cal-panel { position:fixed; top:32px; right:-500px; width:480px; height:calc(100vh - 32px); background:var(--bpai-white); z-index:100000; box-shadow:-2px 0 12px rgba(0,0,0,.12); transition:right .25s ease; overflow-y:auto; display:flex; flex-direction:column; border-left:1px solid var(--bpai-border); }
#bpai-cal-panel.is-open { right:0; }
#bpai-cal-panel-overlay { position:fixed; top:32px; left:0; right:0; bottom:0; z-index:99999; background:rgba(0,0,0,.25); display:none; }
#bpai-cal-panel-overlay.is-open { display:block; }

#bpai-cal-panel-header { display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border-bottom:1px solid var(--bpai-border); background:var(--bpai-bg); }
#bpai-cal-panel-header h3 { margin:0; font-size:14px; font-weight:700; color:var(--bpai-dark); }
.bpai-panel-close { background:none; border:1px solid #ccc; font-size:18px; cursor:pointer; color:var(--bpai-muted); width:28px; height:28px; display:flex; align-items:center; justify-content:center; border-radius:4px; }
.bpai-panel-close:hover { background:var(--bpai-bg); color:var(--bpai-dark); }

#bpai-cal-panel-body { padding:0; flex:1; }
#bpai-cal-panel-body.loading { display:flex; align-items:center; justify-content:center; min-height:200px; }

/* Service hero */
.bpai-panel-hero { padding:18px; border-bottom:1px solid var(--bpai-border); position:relative; background:var(--bpai-bg); }
.bpai-panel-hero-id { position:absolute; top:14px; right:14px; font-size:11px; color:var(--bpai-muted); font-weight:600; }
.bpai-panel-svc-icon { width:56px; height:56px; border-radius:50%; background:#ebf5fb; display:flex; align-items:center; justify-content:center; margin:0 auto 8px; position:relative; border:2px solid var(--bpai-border); }
.bpai-panel-svc-dot { position:absolute; bottom:0; right:0; width:14px; height:14px; border-radius:50%; border:2px solid #fff; }
.bpai-panel-svc-name { font-size:16px; font-weight:700; color:var(--bpai-dark); text-align:center; margin-bottom:12px; }
.bpai-panel-meta { display:flex; flex-wrap:wrap; justify-content:center; gap:6px 16px; font-size:12px; color:var(--bpai-text); }
.bpai-panel-meta-item { display:flex; align-items:center; gap:4px; }

/* Section blocks */
.bpai-panel-section { padding:14px 18px; border-bottom:1px solid var(--bpai-border); }
.bpai-panel-note-row { display:flex; align-items:center; justify-content:space-between; padding:8px 12px; border:1px solid var(--bpai-border); border-radius:4px; cursor:pointer; color:var(--bpai-muted); font-size:13px; background:var(--bpai-white); }
.bpai-panel-note-row:hover { background:var(--bpai-bg); }

/* Action buttons — use plugin button styles */
.bpai-panel-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.bpai-panel-edit-btn { border:1px solid #ccc; color:var(--bpai-dark); background:var(--bpai-white); border-radius:4px; padding:6px 14px; font-size:13px; cursor:pointer; }
.bpai-panel-edit-btn:hover { background:var(--bpai-bg); border-color:var(--bpai-blue); color:var(--bpai-blue); }
.bpai-panel-status-btn { display:flex; align-items:center; gap:5px; border:none; border-radius:12px; padding:5px 12px; font-size:12px; font-weight:600; cursor:pointer; margin-left:auto; }
.bpai-panel-status-btn.status-confirmed  { background:#d1e7dd; color:#0a3622; }
.bpai-panel-status-btn.status-pending    { background:#fef3cd; color:#856404; }
.bpai-panel-status-btn.status-cancelled  { background:#f8d7da; color:#58151c; }
.bpai-panel-status-btn.status-completed  { background:#cfe2ff; color:#084298; }

/* Customer block */
.bpai-panel-customer { padding:14px 18px; border-bottom:1px solid var(--bpai-border); }
.bpai-panel-cust-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.bpai-panel-cust-name { font-size:14px; font-weight:700; color:var(--bpai-dark); }
.bpai-panel-cust-id   { font-size:11px; color:var(--bpai-muted); font-weight:600; }
.bpai-panel-badge     { display:inline-flex; align-items:center; gap:4px; background:#f0f0f1; border-radius:12px; padding:3px 10px; font-size:12px; color:var(--bpai-dark); }
.bpai-panel-cust-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px 14px; margin:10px 0; }
.bpai-panel-cust-field label { font-size:11px; color:var(--bpai-muted); display:block; margin-bottom:2px; text-transform:uppercase; letter-spacing:.3px; }
.bpai-panel-cust-field span  { font-size:13px; color:var(--bpai-dark); font-weight:500; }

/* Payments */
.bpai-panel-summary-row { display:flex; align-items:center; justify-content:space-between; padding:10px 18px; border-bottom:1px solid var(--bpai-border); font-size:13px; }
.bpai-panel-summary-row strong { color:var(--bpai-dark); font-weight:600; }
.bpai-panel-pay-amount { font-size:14px; font-weight:700; color:var(--bpai-dark); }
.bpai-panel-pay-row { display:flex; justify-content:space-between; padding:7px 18px; font-size:12px; color:var(--bpai-text); }
.bpai-panel-spinner { width:28px; height:28px; border:3px solid var(--bpai-border); border-top-color:var(--bpai-blue); border-radius:50%; animation:bpai-spin .7s linear infinite; }
@keyframes bpai-spin { to { transform:rotate(360deg); } }
</style>

<div id="bpai-cal-page">

    <!-- Toolbar -->
    <div id="bpai-cal-toolbar">
        <button id="bpai-cal-filter-btn" title="<?php esc_attr_e( 'Filter', 'bookpilot-ai' ); ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 4h12M4 8h8M6 12h4"/></svg>
        </button>

        <div id="bpai-cal-filter-panel" style="display:none;position:absolute;top:60px;left:20px;background:#fff;border:1px solid #e8ecf0;border-radius:10px;box-shadow:0 6px 20px rgba(0,0,0,.1);padding:14px 16px;z-index:9999;min-width:240px;">
            <div style="margin-bottom:10px;">
                <label style="font-size:12px;font-weight:600;display:block;margin-bottom:4px;"><?php esc_html_e( 'Staff', 'bookpilot-ai' ); ?></label>
                <select id="bpai-cal-staff-filter" class="widefat" style="font-size:12px;">
                    <option value=""><?php esc_html_e( 'All Staff', 'bookpilot-ai' ); ?></option>
                    <?php foreach ( $staff_list as $s ) : ?>
                        <option value="<?php echo esc_attr( $s->id ); ?>"><?php echo esc_html( $s->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:12px;font-weight:600;display:block;margin-bottom:4px;"><?php esc_html_e( 'Service', 'bookpilot-ai' ); ?></label>
                <select id="bpai-cal-service-filter" class="widefat" style="font-size:12px;">
                    <option value=""><?php esc_html_e( 'All Services', 'bookpilot-ai' ); ?></option>
                    <?php foreach ( $services as $sv ) : ?>
                        <option value="<?php echo esc_attr( $sv->id ); ?>"><?php echo esc_html( $sv->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button id="bpai-cal-today-btn"><?php esc_html_e( 'Today', 'bookpilot-ai' ); ?></button>

        <div class="bpai-cal-nav">
            <button id="bpai-cal-prev">&#8249;</button>
            <button id="bpai-cal-next">&#8250;</button>
        </div>

        <span id="bpai-cal-title"></span>

        <select id="bpai-cal-view-select" style="margin-left:auto;">
            <option value="dayGridMonth"><?php esc_html_e( 'Month', 'bookpilot-ai' ); ?></option>
            <option value="timeGridWeek"><?php esc_html_e( 'Week', 'bookpilot-ai' ); ?></option>
            <option value="timeGridDay"><?php esc_html_e( 'Day', 'bookpilot-ai' ); ?></option>
        </select>

        <button id="bpai-cal-add-btn" onclick="window.location.href='<?php echo esc_url( admin_url( 'admin.php?page=bpai-create-booking' ) ); ?>'">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="currentColor"><path d="M6 1v10M1 6h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <?php esc_html_e( 'Add', 'bookpilot-ai' ); ?>
        </button>
    </div>

    <!-- Calendar -->
    <div id="bpai-calendar-wrap">
        <div id="bpai-calendar"></div>
    </div>

</div><!-- #bpai-cal-page -->

<!-- Hover tooltip -->
<div id="bpai-cal-tooltip" style="display:none;opacity:0;"></div>

<!-- Panel overlay -->
<div id="bpai-cal-panel-overlay"></div>

<!-- Detail panel -->
<div id="bpai-cal-panel">
    <div id="bpai-cal-panel-header">
        <h3><?php esc_html_e( 'Appointment details', 'bookpilot-ai' ); ?></h3>
        <div style="display:flex;gap:6px;">
            <button class="bpai-panel-close" id="bpai-cal-panel-close">&times;</button>
        </div>
    </div>
    <div id="bpai-cal-panel-body" class="loading">
        <div class="bpai-panel-spinner"></div>
    </div>
</div>
</div><!-- .wrap -->
