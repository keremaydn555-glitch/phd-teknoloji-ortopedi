<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;
phd_crm_ensure_installed();

$tp = $wpdb->prefix . 'phd_crm_patients';
$tn = $wpdb->prefix . 'phd_crm_notes';
$tt = $wpdb->prefix . 'phd_crm_tasks';

$patients  = $wpdb->get_results( "SELECT * FROM $tp ORDER BY id DESC", ARRAY_A );
$notes_raw = $wpdb->get_results( "SELECT * FROM $tn ORDER BY id ASC", ARRAY_A );
$tasks     = $wpdb->get_results( "SELECT * FROM $tt ORDER BY is_done ASC, id DESC", ARRAY_A );

$notes_by_patient = array();
foreach ( $notes_raw as $n ) {
    $notes_by_patient[ $n['patient_id'] ][] = $n;
}

$pll_lang = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'tr';
$req_lang = isset( $_GET['crm_lang'] ) ? sanitize_text_field( wp_unslash( $_GET['crm_lang'] ) ) : '';
$lang     = ( $req_lang === 'en' || $pll_lang === 'en' ) ? 'en' : 'tr';
if ( $req_lang === 'tr' ) {
    $lang = 'tr';
}
$is_en    = ( $lang === 'en' );
$is_embed = isset( $_GET['embed'] ) && $_GET['embed'] === '1';

$ajax_url  = admin_url( 'admin-ajax.php' );
$csv_url   = add_query_arg( array( 'action' => 'phd_crm_action', 'crm_op' => 'export_csv' ), $ajax_url );
$site_home = $is_en ? home_url( '/en/home/' ) : home_url( '/' );
$logo_dark = home_url( '/wp-content/uploads/phd/phd-logo-dark.png' );
$logo_white = home_url( '/wp-content/uploads/phd/phd-logo-white.png' );

// Aggregations
$total_patients = count( $patients );
$total_rev      = 0;
$total_paid     = 0;
$upcoming_cnt   = 0;
$stages_count   = array( 'lead' => 0, 'proposal' => 0, 'travel' => 0, 'surgery' => 0, 'completed' => 0 );
$stages_rev     = array( 'lead' => 0, 'proposal' => 0, 'travel' => 0, 'surgery' => 0, 'completed' => 0 );
$by_doctor      = array();
$by_country     = array();
$by_date        = array();

foreach ( $patients as $p ) {
    $pkg  = (float) $p['package_eur'];
    $paid = (float) $p['paid_eur'];
    $total_rev  += $pkg;
    $total_paid += $paid;
    $st = $p['stage'];
    if ( isset( $stages_count[ $st ] ) ) {
        $stages_count[ $st ]++;
        $stages_rev[ $st ] += $pkg;
    }
    if ( in_array( $st, array( 'travel', 'surgery', 'proposal' ), true ) ) {
        $upcoming_cnt++;
    }
    $doc = $p['doctor'] ?: 'Diğer';
    if ( ! isset( $by_doctor[ $doc ] ) ) {
        $by_doctor[ $doc ] = array( 'count' => 0, 'rev' => 0 );
    }
    $by_doctor[ $doc ]['count']++;
    $by_doctor[ $doc ]['rev'] += $pkg;

    $c_short = trim( explode( '(', $p['country'] )[0] );
    if ( ! isset( $by_country[ $c_short ] ) ) {
        $by_country[ $c_short ] = 0;
    }
    $by_country[ $c_short ]++;

    if ( ! empty( $p['surgery_date'] ) ) {
        $by_date[ $p['surgery_date'] ][] = $p;
    }
}
arsort( $by_country );
$open_tasks_cnt = count( array_filter( $tasks, function( $t ) { return (int) $t['is_done'] === 0; } ) );

$stage_labels = $is_en
    ? array(
        'lead'      => 'New Lead / MRI Review',
        'proposal'  => 'Quote Sent',
        'travel'    => 'Flight & Hotel Booked',
        'surgery'   => 'In Surgery / Inpatient',
        'completed' => 'Discharged / Follow-up',
    )
    : array(
        'lead'      => 'Yeni Başvuru / MR İnceleme',
        'proposal'  => 'Teklif Gönderildi',
        'travel'    => 'Uçak & Otel Onaylı',
        'surgery'   => 'Ameliyat & Yatış',
        'completed' => 'Taburcu & 12 Ay Takip',
    );
?>
<style>
.crm-shell { display:grid; grid-template-columns: 266px 1fr; min-height: 100vh; background:#f1f5f9; }
.crm-shell.is-embed { min-height: 100%; }
.crm-sidebar { background:linear-gradient(180deg,#071e3d 0%,#0f3868 100%); color:#e2e8f0; padding:22px 16px; display:flex; flex-direction:column; gap:7px; }
.crm-logo-box { padding:4px 8px 16px; border-bottom:1px solid rgba(255,255,255,0.1); margin-bottom:8px; }
.crm-logo-box img { height:31px; width:auto; margin-bottom:9px; display:block; }
.crm-slogan { display:inline-block; background:rgba(56,189,248,0.18); color:#7dd3fc; border:1px solid rgba(56,189,248,0.35); font-size:0.69rem; font-weight:800; padding:3px 10px; border-radius:999px; letter-spacing:0.06em; text-transform:uppercase; }
.crm-nav-btn { display:flex; align-items:center; justify-content:space-between; width:100%; text-align:left; background:transparent; color:#cbd5e1; border:none; padding:11px 13px; border-radius:11px; font-family:inherit; font-size:0.87rem; font-weight:600; cursor:pointer; }
.crm-nav-btn:hover { background:rgba(255,255,255,0.08); color:#fff; }
.crm-nav-btn.active { background:#0284c7; color:#ffffff; box-shadow:0 6px 18px rgba(2,132,199,0.38); }
.crm-nav-pill { background:rgba(255,255,255,0.16); color:#fff; font-size:0.7rem; padding:2px 7px; border-radius:999px; font-weight:800; }
.crm-sidebar-foot { margin-top:auto; padding-top:14px; border-top:1px solid rgba(255,255,255,0.1); font-size:0.77rem; color:#94a3b8; line-height:1.6; }
.crm-sidebar-foot a { display:inline-flex; align-items:center; gap:6px; color:#7dd3fc; text-decoration:none; font-weight:700; margin-bottom:8px; }

.crm-main { display:flex; flex-direction:column; min-width:0; }
.crm-topbar { background:#ffffff; border-bottom:1px solid #e2e8f0; padding:14px 26px; display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; position:sticky; top:0; z-index:40; }
.crm-topbar-title h1 { margin:0; font-size:1.18rem; color:#071e3d; font-weight:800; display:flex; align-items:center; gap:8px; }
.crm-live-dot { width:9px; height:9px; border-radius:50%; background:#10b981; display:inline-block; box-shadow:0 0 0 4px rgba(16,185,129,0.2); }
.crm-topbar-title span { font-size:0.79rem; color:#64748b; }
.crm-topbar-actions { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

.crm-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:9px; font-family:inherit; font-weight:700; font-size:0.83rem; cursor:pointer; border:1px solid transparent; text-decoration:none; }
.crm-btn-primary { background:linear-gradient(135deg,#0f3868 0%,#0284c7 100%); color:#fff; box-shadow:0 6px 14px -4px rgba(2,132,199,0.45); }
.crm-btn-emerald { background:#059669; color:#fff; }
.crm-btn-ghost { background:#f8fafc; color:#0f172a; border-color:#cbd5e1; }
.crm-btn-ghost:hover { background:#eff6ff; border-color:#93c5fd; }
.crm-btn-ghost.active { background:#0f3868; color:#fff; border-color:#0f3868; }
.crm-btn-danger { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
.crm-btn-sm { padding:5px 9px; font-size:0.76rem; border-radius:7px; }

.crm-content { padding:22px 26px 40px; }
.crm-tab-pane { display:none; }
.crm-tab-pane.active { display:block; }

.crm-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:20px; }
.crm-kpi { background:#ffffff; border:1px solid #e2e8f0; border-radius:15px; padding:18px 20px; box-shadow:0 4px 14px rgba(15,23,42,0.04); }
.crm-kpi-label { font-size:0.76rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:#64748b; margin-bottom:6px; display:flex; justify-content:space-between; }
.crm-kpi-val { font-size:1.7rem; font-weight:800; color:#071e3d; line-height:1.18; }
.crm-kpi-sub { font-size:0.79rem; color:#059669; font-weight:600; margin-top:6px; }

.crm-grid-2 { display:grid; grid-template-columns:1.3fr 1fr; gap:18px; margin-bottom:20px; }
.crm-grid-equal { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px; }
.crm-panel { background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:20px; box-shadow:0 4px 14px rgba(15,23,42,0.04); margin-bottom:20px; }
.crm-panel-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:15px; flex-wrap:wrap; }
.crm-panel-head h2 { margin:0; font-size:1.03rem; color:#071e3d; font-weight:800; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%; border-collapse:collapse; min-width:720px; font-size:0.85rem; }
.crm-table th { text-align:left; padding:11px 13px; background:#f8fafc; color:#475569; font-weight:700; border-bottom:1px solid #e2e8f0; font-size:0.76rem; text-transform:uppercase; letter-spacing:0.04em; }
.crm-table td { padding:12px 13px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.crm-table tr:hover td { background:#f8fafc; }

.crm-badge { display:inline-block; padding:4px 9px; border-radius:999px; font-size:0.73rem; font-weight:700; }
.st-lead { background:#e0f2fe; color:#0369a1; }
.st-proposal { background:#fef3c7; color:#b45309; }
.st-travel { background:#ede9fe; color:#6d28d9; }
.st-surgery { background:#fce7f3; color:#be185d; }
.st-completed { background:#d1fae5; color:#047857; }
.pay-paid { background:#dcfce7; color:#15803d; }
.pay-deposit { background:#fef9c3; color:#a16207; }
.pay-pending { background:#fee2e2; color:#b91c1c; }

/* Drag & Drop Kanban */
.crm-kanban { display:grid; grid-template-columns:repeat(5, minmax(175px, 1fr)); gap:10px; overflow-x:auto; padding-bottom:8px; }
.crm-k-col { background:rgba(226,232,240,0.65); border:2px dashed transparent; border-radius:14px; padding:12px; display:flex; flex-direction:column; gap:10px; min-height:470px; transition:border-color .15s, background .15s; }
.crm-k-col.drag-over { border-color:#0284c7; background:#e0f2fe; }
.crm-k-head { padding:2px 4px 8px; border-bottom:2px solid rgba(15,56,104,0.12); }
.crm-k-head-top { display:flex; justify-content:space-between; align-items:center; font-weight:800; font-size:0.82rem; color:#071e3d; }
.crm-k-sub { font-size:0.74rem; color:#0284c7; font-weight:700; margin-top:3px; }
.crm-k-count { background:#0f3868; color:#fff; border-radius:999px; padding:2px 8px; font-size:0.72rem; }
.crm-k-card { background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; padding:12px; box-shadow:0 3px 8px rgba(15,23,42,0.05); cursor:grab; }
.crm-k-card:active { cursor:grabbing; opacity:0.85; }
.crm-k-card h4 { margin:0 0 4px; font-size:0.9rem; color:#071e3d; }
.crm-k-meta { font-size:0.76rem; color:#475569; margin-bottom:8px; line-height:1.45; }
.crm-k-foot { display:flex; justify-content:space-between; align-items:center; gap:5px; padding-top:8px; border-top:1px solid #f1f5f9; }
.crm-k-foot select { font-size:0.73rem; padding:3px 5px; border-radius:6px; border:1px solid #cbd5e1; background:#f8fafc; font-family:inherit; max-width:120px; }

/* Calendar Grid (December 2026) */
.crm-cal-grid { display:grid; grid-template-columns:repeat(7, 1fr); gap:6px; }
.crm-cal-dow { text-align:center; font-size:0.75rem; font-weight:800; color:#475569; padding:6px 0; background:#f8fafc; border-radius:8px; }
.crm-cal-day { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; min-height:76px; padding:6px; font-size:0.76rem; }
.crm-cal-day.has-event { background:#ffffff; border-color:#93c5fd; box-shadow:0 2px 8px rgba(2,132,199,0.08); }
.crm-cal-num { font-weight:800; color:#334155; margin-bottom:4px; display:block; }
.crm-cal-chip { display:block; background:#e0f2fe; color:#075985; border-left:3px solid #0284c7; padding:3px 5px; border-radius:5px; font-size:0.69rem; font-weight:700; margin-bottom:3px; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.crm-cal-chip:hover { background:#bae6fd; }

/* Tasks List */
.crm-task-item { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; padding:11px 13px; border:1px solid #e2e8f0; border-radius:11px; margin-bottom:9px; background:#fff; }
.crm-task-item.done { opacity:0.6; background:#f8fafc; }
.crm-task-item.done .crm-task-title { text-decoration:line-through; }

/* WhatsApp Chat Bubbles */
.wa-chat-box { background:#efeae2; border-radius:12px; padding:14px; max-height:250px; overflow-y:auto; display:flex; flex-direction:column; gap:9px; margin-bottom:10px; border:1px solid #cbd5e1; }
.wa-bubble { max-width:84%; padding:9px 13px; border-radius:12px; font-size:0.84rem; line-height:1.45; box-shadow:0 1px 3px rgba(0,0,0,0.08); }
.wa-in { align-self:flex-start; background:#ffffff; color:#0f172a; border-top-left-radius:2px; }
.wa-out { align-self:flex-end; background:#d9fdd3; color:#064e3b; border-top-right-radius:2px; }
.wa-Quick-row { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px; }

/* Modals */
.crm-modal-bg { position:fixed; inset:0; background:rgba(7,30,61,0.68); display:none; align-items:center; justify-content:center; z-index:999; padding:18px; }
.crm-modal-bg.open { display:flex; }
.crm-modal { background:#fff; border-radius:18px; max-width:720px; width:100%; padding:24px; max-height:92vh; overflow-y:auto; box-shadow:0 25px 50px -12px rgba(0,0,0,0.35); }
.crm-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.crm-field label { display:block; font-size:0.79rem; font-weight:700; color:#334155; margin-bottom:4px; }
.crm-field input, .crm-field select, .crm-field textarea { width:100%; padding:8px 11px; border:1.5px solid #cbd5e1; border-radius:9px; font-family:inherit; font-size:0.86rem; box-sizing:border-box; }

/* Bar Chart */
.crm-bars { display:flex; align-items:flex-end; gap:14px; height:180px; padding:16px 8px 0; border-bottom:1px solid #e2e8f0; }
.crm-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:5px; }
.crm-bar { width:100%; max-width:44px; background:linear-gradient(180deg,#38bdf8 0%,#0f3868 100%); border-radius:8px 8px 0 0; }
.crm-bar-lbl { font-size:0.74rem; font-weight:700; color:#475569; margin-top:5px; }
.crm-bar-val { font-size:0.71rem; font-weight:700; color:#0284c7; }

@media print {
  body * { visibility:hidden; }
  #crmQuotePrintArea, #crmQuotePrintArea * { visibility:visible; }
  #crmQuotePrintArea { position:fixed; inset:0; background:#fff; padding:24px; }
}
@media (max-width: 1024px) {
  .crm-shell { grid-template-columns: 1fr; }
  .crm-kpis { grid-template-columns: repeat(2, 1fr); }
  .crm-grid-2, .crm-grid-equal { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .crm-kpis, .crm-form-grid { grid-template-columns: 1fr; }
}
</style>

<div class="crm-shell <?php echo $is_embed ? 'is-embed' : ''; ?>">
    <!-- SIDEBAR -->
    <aside class="crm-sidebar">
        <div class="crm-logo-box">
            <img src="<?php echo esc_url( $logo_white ); ?>" alt="PHD Teknoloji">
            <span class="crm-slogan">★ Right Choice Turkiye</span>
            <div style="font-size:0.75rem;color:#94a3b8;margin-top:6px;">
                <?php echo $is_en ? 'Enterprise Health Tourism CRM v3.0' : 'Kurumsal Sağlık Turizmi CRM v3.0'; ?>
            </div>
        </div>

        <button type="button" class="crm-nav-btn active" data-tab="dashboard">
            <span>📊 <?php echo $is_en ? '1. Executive Dashboard' : '1. Ana Yönetim Paneli'; ?></span>
        </button>
        <button type="button" class="crm-nav-btn" data-tab="patients">
            <span>👥 <?php echo $is_en ? '2. Patient & WhatsApp CRM' : '2. Hasta & WhatsApp CRM'; ?></span>
            <span class="crm-nav-pill"><?php echo (int) $total_patients; ?></span>
        </button>
        <button type="button" class="crm-nav-btn" data-tab="pipeline">
            <span>🗂️ <?php echo $is_en ? '3. Drag-Drop Pipeline' : '3. Sürükle-Bırak Süreç'; ?></span>
        </button>
        <button type="button" class="crm-nav-btn" data-tab="logistics">
            <span>✈️ <?php echo $is_en ? '4. Calendar, Flight & Tasks' : '4. Takvim, Uçuş & Görevler'; ?></span>
            <span class="crm-nav-pill"><?php echo (int) $open_tasks_cnt; ?></span>
        </button>
        <button type="button" class="crm-nav-btn" data-tab="analytics">
            <span>📈 <?php echo $is_en ? '5. Finance & Turquality' : '5. Ödeme, Referans & Teşvik'; ?></span>
        </button>

        <div class="crm-sidebar-foot">
            <?php if ( ! $is_embed ) : ?>
                <a href="<?php echo esc_url( $site_home ); ?>">← <?php echo $is_en ? 'Back to Website' : 'Web Sitesine Dön'; ?></a><br>
            <?php endif; ?>
            <div>🌐 www.rightchoiceturkiye.com</div>
            <div>✉️ info@rightchoiceturkiye.com</div>
            <div>📞 +90 (850) 777 00 22</div>
        </div>
    </aside>

    <!-- MAIN WORKSPACE -->
    <div class="crm-main">
        <header class="crm-topbar">
            <div class="crm-topbar-title">
                <h1><span class="crm-live-dot"></span> <?php echo $is_en ? 'PHD Teknoloji — Health Tourism CRM Suite' : 'PHD Teknoloji — Uluslararası Sağlık Turizmi CRM Sistemi'; ?></h1>
                <span><?php echo $is_en ? 'Orthopedic Surgery • Live Website Form Sync • Proforma Quote • Turquality 5448/10962' : 'Ortopedik Cerrahi • Sürükle-Bırak Kanban • Görsel Takvim • WhatsApp • Teklif PDF & CSV'; ?></span>
            </div>
            <div class="crm-topbar-actions">
                <a class="crm-btn crm-btn-ghost" href="<?php echo esc_url( $csv_url ); ?>">
                    📥 <?php echo $is_en ? 'Export Excel (CSV)' : 'Excel / CSV İndir'; ?>
                </a>
                <a class="crm-btn crm-btn-ghost <?php echo ! $is_en ? 'active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'crm_lang', 'tr' ) ); ?>">🇹🇷 TR</a>
                <a class="crm-btn crm-btn-ghost <?php echo $is_en ? 'active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'crm_lang', 'en' ) ); ?>">🇬🇧 EN</a>
                <button type="button" class="crm-btn crm-btn-primary" onclick="openPatientFormModal(null)">
                    + <?php echo $is_en ? 'New Patient' : 'Yeni Hasta Ekle'; ?>
                </button>
            </div>
        </header>

        <div class="crm-content">
            <!-- =========================================================
                 MODULE 1: EXECUTIVE DASHBOARD
                 ========================================================= -->
            <section class="crm-tab-pane active" id="tab-dashboard">
                <div class="crm-kpis">
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Active Patient Files' : 'Toplam Hasta Dosyası'; ?></span><span>👥</span></div>
                        <div class="crm-kpi-val"><?php echo esc_html( $total_patients ); ?></div>
                        <div class="crm-kpi-sub">↑ <?php echo count( $by_country ); ?> <?php echo $is_en ? 'active countries' : 'farklı ülkeden hasta'; ?></div>
                    </div>
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Total Package Revenue' : 'Toplam Paket Cirosu (€)'; ?></span><span>💶</span></div>
                        <div class="crm-kpi-val">€<?php echo esc_html( number_format( $total_rev, 0, ',', '.' ) ); ?></div>
                        <div class="crm-kpi-sub"><?php echo $is_en ? 'Collected:' : 'Tahsil Edilen:'; ?> €<?php echo esc_html( number_format( $total_paid, 0, ',', '.' ) ); ?> (<?php echo $total_rev > 0 ? round( ( $total_paid / $total_rev ) * 100 ) : 0; ?>%)</div>
                    </div>
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Scheduled Surgeries' : 'Planlı Ameliyat & Uçuş'; ?></span><span>🏥</span></div>
                        <div class="crm-kpi-val"><?php echo esc_html( $upcoming_cnt ); ?></div>
                        <div class="crm-kpi-sub"><?php echo $is_en ? 'MAKO Robotic, 4K ACL & Spine' : 'MAKO Robotik, 4K ACL & Omurga'; ?></div>
                    </div>
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Open Coordinator Tasks' : 'Açık Operasyon Görevi'; ?></span><span>✅</span></div>
                        <div class="crm-kpi-val"><?php echo esc_html( $open_tasks_cnt ); ?> / <?php echo count( $tasks ); ?></div>
                        <div class="crm-kpi-sub" style="cursor:pointer;color:#0284c7;" onclick="switchCrmTab('logistics')"><?php echo $is_en ? 'Manage Team Tasks →' : 'Personel Görevlerini Yönet →'; ?></div>
                    </div>
                </div>

                <div class="crm-grid-2">
                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2><?php echo $is_en ? 'Monthly Health Tourism Revenue (€) — 2026' : 'Aylık Sağlık Turizmi Gelir Grafiği (€) — 2026'; ?></h2>
                            <span class="crm-badge st-completed">Right Choice Turkiye</span>
                        </div>
                        <?php
                        $months = $is_en
                            ? array( array('Jul', 34000, 50), array('Aug', 41500, 62), array('Sep', 38900, 58), array('Oct', 47200, 73), array('Nov', 51800, 82), array('Dec', (int)$total_rev, 92) )
                            : array( array('Tem', 34000, 50), array('Ağu', 41500, 62), array('Eyl', 38900, 58), array('Eki', 47200, 73), array('Kas', 51800, 82), array('Ara', (int)$total_rev, 92) );
                        ?>
                        <div class="crm-bars">
                            <?php foreach ( $months as $m ) : ?>
                                <div class="crm-bar-col">
                                    <span class="crm-bar-val">€<?php echo esc_html( round( $m[1] / 1000, 1 ) ); ?>k</span>
                                    <div class="crm-bar" style="height:<?php echo esc_attr( $m[2] * 1.45 ); ?>px;"></div>
                                    <span class="crm-bar-lbl"><?php echo esc_html( $m[0] ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2><?php echo $is_en ? 'Sales & Treatment Funnel' : 'Satış ve Tedavi Aşaması Hunisi'; ?></h2>
                        </div>
                        <?php foreach ( $stage_labels as $skey => $slabel ) :
                            $cnt = $stages_count[ $skey ] ?? 0;
                            $pct = $total_patients > 0 ? round( ( $cnt / $total_patients ) * 100 ) : 0;
                        ?>
                            <div style="margin-bottom:12px;">
                                <div style="display:flex;justify-content:space-between;font-size:0.81rem;font-weight:700;margin-bottom:3px;">
                                    <span><?php echo esc_html( $slabel ); ?></span>
                                    <span><?php echo esc_html( $cnt ); ?> • €<?php echo esc_html( number_format( $stages_rev[ $skey ], 0, ',', '.' ) ); ?></span>
                                </div>
                                <div style="height:8px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                                    <div style="height:100%;width:<?php echo esc_attr( max( 8, $pct ) ); ?>%;background:linear-gradient(90deg,#0f3868,#0284c7);border-radius:999px;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="crm-grid-equal">
                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2>👨‍⚕️ <?php echo $is_en ? 'Orthopedic Surgeon Performance' : 'Doktor Bazlı Cerrahi Vaka & Gelir Analizi'; ?></h2>
                        </div>
                        <?php foreach ( $by_doctor as $dname => $dstat ) : ?>
                            <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid #f1f5f9;font-size:0.86rem;">
                                <div>
                                    <strong><?php echo esc_html( $dname ); ?></strong><br>
                                    <span style="font-size:0.75rem;color:#64748b;"><?php echo esc_html( $dstat['count'] ); ?> <?php echo $is_en ? 'active patients' : 'aktif hasta dosyası'; ?></span>
                                </div>
                                <span class="crm-badge st-lead" style="font-size:0.82rem;">€<?php echo esc_html( number_format( $dstat['rev'], 0, ',', '.' ) ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2>🌍 <?php echo $is_en ? 'International Patient Distribution by Country' : 'Ülkelere Göre Sağlık Turizmi Hasta Dağılımı'; ?></h2>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:9px;">
                            <?php foreach ( $by_country as $cname => $ccnt ) : ?>
                                <div style="flex:1 1 45%;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;">
                                    <span style="font-weight:700;font-size:0.85rem;">🌐 <?php echo esc_html( $cname ); ?></span>
                                    <span class="crm-badge st-completed"><?php echo (int) $ccnt; ?> <?php echo $is_en ? 'Patient' : 'Hasta'; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="crm-panel">
                    <div class="crm-panel-head">
                        <h2><?php echo $is_en ? 'Quick Patient Actions & Recent Leads' : 'Hızlı Hasta İşlemleri ve Son Başvurular'; ?></h2>
                        <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="switchCrmTab('patients')">
                            <?php echo $is_en ? 'Open Full Directory →' : 'Tüm Hasta Yönetimine Git →'; ?>
                        </button>
                    </div>
                    <div class="crm-table-wrap">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th><?php echo $is_en ? 'File No' : 'Dosya No'; ?></th>
                                    <th><?php echo $is_en ? 'Patient & Country' : 'Hasta & Ülke'; ?></th>
                                    <th><?php echo $is_en ? 'Procedure & Doctor' : 'Tedavi & Sorumlu Doktor'; ?></th>
                                    <th><?php echo $is_en ? 'Stage' : 'Aşama'; ?></th>
                                    <th><?php echo $is_en ? 'Quick Actions' : 'Hızlı İşlem'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( array_slice( $patients, 0, 5 ) as $p ) : ?>
                                    <tr>
                                        <td><strong><?php echo esc_html( $p['patient_code'] ); ?></strong></td>
                                        <td><strong><?php echo esc_html( $p['full_name'] ); ?></strong><br><span style="font-size:0.76rem;color:#64748b;">🌍 <?php echo esc_html( $p['country'] ); ?></span></td>
                                        <td><?php echo esc_html( $p['treatment'] ); ?><br><span style="font-size:0.76rem;color:#0284c7;font-weight:700;"><?php echo esc_html( $p['doctor'] ); ?></span></td>
                                        <td><span class="crm-badge st-<?php echo esc_attr( $p['stage'] ); ?>"><?php echo esc_html( $stage_labels[ $p['stage'] ] ?? $p['stage'] ); ?></span></td>
                                        <td style="display:flex;gap:6px;flex-wrap:wrap;">
                                            <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" onclick="openPatientNotes(<?php echo (int) $p['id']; ?>)">💬 WhatsApp</button>
                                            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(<?php echo (int) $p['id']; ?>)">📄 <?php echo $is_en ? 'Quote PDF' : 'Teklif PDF'; ?></button>
                                            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPatientFormModal(<?php echo (int) $p['id']; ?>)">✏️</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 MODULE 2: FULL PATIENT CRUD + WHATSAPP + PROFORMA PDF
                 ========================================================= -->
            <section class="crm-tab-pane" id="tab-patients">
                <div class="crm-panel">
                    <div class="crm-panel-head">
                        <h2><?php echo $is_en ? '2. Patient Management, WhatsApp Live Log & Proforma Quote Generator' : '2. Hasta Yönetimi, Canlı WhatsApp Sohbet Geçmişi & Resmi Teklif Oluşturucu'; ?></h2>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <input type="text" id="crmSearchInput" oninput="filterPatientsTable()" placeholder="<?php echo $is_en ? 'Search name, country, code...' : 'İsim, ülke, uçuş veya kod ara...'; ?>" style="padding:8px 12px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:0.84rem;min-width:210px;">
                            <select id="crmStageFilter" onchange="filterPatientsTable()" style="padding:8px 10px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:0.84rem;">
                                <option value=""><?php echo $is_en ? 'All Stages' : 'Tüm Aşamalar'; ?></option>
                                <?php foreach ( $stage_labels as $sk => $sv ) : ?>
                                    <option value="<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( $sv ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="crmDoctorFilter" onchange="filterPatientsTable()" style="padding:8px 10px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:0.84rem;">
                                <option value=""><?php echo $is_en ? 'All Surgeons' : 'Tüm Doktorlar'; ?></option>
                                <option>Prof. Dr. Selim Karahan</option>
                                <option>Doç. Dr. Elif Soylu</option>
                                <option>Op. Dr. Murat Demirtaş</option>
                                <option>Op. Dr. Zeynep Aksoy</option>
                            </select>
                        </div>
                    </div>
                    <div class="crm-table-wrap">
                        <table class="crm-table" id="crmPatientsTable">
                            <thead>
                                <tr>
                                    <th><?php echo $is_en ? 'Code' : 'Kod'; ?></th>
                                    <th><?php echo $is_en ? 'Patient & Contact' : 'Hasta & İletişim'; ?></th>
                                    <th><?php echo $is_en ? 'Treatment & Surgeon' : 'Tedavi & Doktor'; ?></th>
                                    <th><?php echo $is_en ? 'Stage' : 'Aşama'; ?></th>
                                    <th><?php echo $is_en ? 'Financial (€)' : 'Paket / Ödenen'; ?></th>
                                    <th><?php echo $is_en ? 'CRM Operations' : 'CRM İşlemleri (WhatsApp / Teklif / Düzenle / Sil)'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $patients as $p ) : ?>
                                    <tr data-stage="<?php echo esc_attr( $p['stage'] ); ?>" data-doctor="<?php echo esc_attr( $p['doctor'] ); ?>">
                                        <td><strong><?php echo esc_html( $p['patient_code'] ); ?></strong><br><span style="font-size:0.74rem;color:#64748b;"><?php echo esc_html( $p['country'] ); ?></span></td>
                                        <td>
                                            <strong><?php echo esc_html( $p['full_name'] ); ?></strong><br>
                                            <span style="font-size:0.76rem;color:#64748b;">📞 <?php echo esc_html( $p['phone'] ); ?><br>✉️ <?php echo esc_html( $p['email'] ); ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo esc_html( $p['treatment'] ); ?></strong><br>
                                            <span style="font-size:0.77rem;color:#0284c7;font-weight:700;">👨‍⚕️ <?php echo esc_html( $p['doctor'] ); ?></span>
                                        </td>
                                        <td><span class="crm-badge st-<?php echo esc_attr( $p['stage'] ); ?>"><?php echo esc_html( $stage_labels[ $p['stage'] ] ?? $p['stage'] ); ?></span></td>
                                        <td>
                                            <strong>€<?php echo esc_html( number_format( (float) $p['package_eur'], 0, ',', '.' ) ); ?></strong><br>
                                            <span style="font-size:0.75rem;color:#059669;font-weight:700;">✓ €<?php echo esc_html( number_format( (float) $p['paid_eur'], 0, ',', '.' ) ); ?></span>
                                        </td>
                                        <td>
                                            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                                <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" onclick="openPatientNotes(<?php echo (int) $p['id']; ?>)">💬 WhatsApp</button>
                                                <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(<?php echo (int) $p['id']; ?>)">📄 <?php echo $is_en ? 'Quote' : 'Teklif'; ?></button>
                                                <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPaymentPrompt(<?php echo (int) $p['id']; ?>)">💶</button>
                                                <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPatientFormModal(<?php echo (int) $p['id']; ?>)">✏️</button>
                                                <button type="button" class="crm-btn crm-btn-danger crm-btn-sm" onclick="deleteCrmPatient(<?php echo (int) $p['id']; ?>)">🗑️</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 MODULE 3: DRAG & DROP KANBAN PIPELINE
                 ========================================================= -->
            <section class="crm-tab-pane" id="tab-pipeline">
                <div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <div>
                        <h2 style="margin:0;font-size:1.15rem;color:#071e3d;"><?php echo $is_en ? '3. Drag & Drop Health Tourism Kanban Pipeline' : '3. Sürükle-Bırak (Drag & Drop) Satış ve Tedavi Süreç Panosu'; ?></h2>
                        <span style="font-size:0.82rem;color:#64748b;"><?php echo $is_en ? 'Drag any patient card with your mouse and drop it into another stage column (or use the stage dropdown).' : 'Hasta kartlarını fareyle tutup istediğiniz sütuna sürükleyip bırakabilir veya kart üzerindeki menüden aşama değiştirebilirsiniz.'; ?></span>
                    </div>
                </div>

                <div class="crm-kanban">
                    <?php foreach ( $stage_labels as $skey => $slabel ) :
                        $col_items = array_filter( $patients, function( $item ) use ( $skey ) { return $item['stage'] === $skey; } );
                    ?>
                        <div class="crm-k-col" data-stage="<?php echo esc_attr( $skey ); ?>" ondragover="onKanbanDragOver(event)" ondragleave="onKanbanDragLeave(event)" ondrop="onKanbanDrop(event, '<?php echo esc_attr( $skey ); ?>')">
                            <div class="crm-k-head">
                                <div class="crm-k-head-top">
                                    <span><?php echo esc_html( $slabel ); ?></span>
                                    <span class="crm-k-count"><?php echo count( $col_items ); ?></span>
                                </div>
                                <div class="crm-k-sub">💶 Toplam: €<?php echo esc_html( number_format( $stages_rev[ $skey ], 0, ',', '.' ) ); ?></div>
                            </div>
                            <?php foreach ( $col_items as $item ) : ?>
                                <div class="crm-k-card" draggable="true" ondragstart="onKanbanDragStart(event, <?php echo (int) $item['id']; ?>)" id="kcard-<?php echo (int) $item['id']; ?>">
                                    <div style="display:flex;justify-content:space-between;font-size:0.71rem;font-weight:800;color:#0284c7;margin-bottom:3px;">
                                        <span><?php echo esc_html( $item['patient_code'] ); ?></span>
                                        <span>🌍 <?php echo esc_html( explode( '(', $item['country'] )[0] ); ?></span>
                                    </div>
                                    <h4><?php echo esc_html( $item['full_name'] ); ?></h4>
                                    <div class="crm-k-meta">
                                        🦴 <?php echo esc_html( $item['treatment'] ); ?><br>
                                        👨‍⚕️ <?php echo esc_html( $item['doctor'] ); ?><br>
                                        📅 <?php echo esc_html( $item['surgery_date'] ?: '-' ); ?>
                                    </div>
                                    <div style="display:flex;gap:5px;margin-bottom:7px;">
                                        <button type="button" class="crm-btn crm-btn-emerald crm-btn-sm" style="padding:3px 7px;font-size:0.71rem;" onclick="openPatientNotes(<?php echo (int) $item['id']; ?>)">💬 WhatsApp</button>
                                        <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" style="padding:3px 7px;font-size:0.71rem;" onclick="openProformaQuote(<?php echo (int) $item['id']; ?>)">📄 Teklif</button>
                                    </div>
                                    <div class="crm-k-foot">
                                        <strong style="font-size:0.83rem;color:#071e3d;">€<?php echo esc_html( number_format( (float) $item['package_eur'], 0, ',', '.' ) ); ?></strong>
                                        <select onchange="updatePatientStage(<?php echo (int) $item['id']; ?>, this.value)" aria-label="Stage">
                                            <?php foreach ( $stage_labels as $opt_k => $opt_v ) : ?>
                                                <option value="<?php echo esc_attr( $opt_k ); ?>" <?php selected( $item['stage'], $opt_k ); ?>><?php echo esc_html( $opt_v ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- =========================================================
                 MODULE 4: VISUAL CALENDAR GRID + STAFF TASKS + FLIGHT/HOTEL/VIP
                 ========================================================= -->
            <section class="crm-tab-pane" id="tab-logistics">
                <div class="crm-grid-2">
                    <!-- Visual Monthly Surgery & Flight Calendar (December 2026) -->
                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2>📅 <?php echo $is_en ? 'December 2026 — Surgery & Flight Arrival Calendar' : 'Aralık 2026 — Görsel Ameliyat & Uçuş Takvimi'; ?></h2>
                            <span class="crm-badge st-lead"><?php echo $is_en ? 'Click patient chip for dossier' : 'Hasta etiketine tıklayıp dosyayı açın'; ?></span>
                        </div>
                        <div class="crm-cal-grid">
                            <?php
                            $dows = $is_en ? array('Mon','Tue','Wed','Thu','Fri','Sat','Sun') : array('Pzt','Sal','Çar','Per','Cum','Cmt','Paz');
                            foreach ( $dows as $dw ) {
                                echo '<div class="crm-cal-dow">' . esc_html( $dw ) . '</div>';
                            }
                            // Dec 1, 2026 is Tuesday -> 1 blank cell on Monday
                            echo '<div class="crm-cal-day" style="opacity:0.35;"></div>';
                            for ( $day = 1; $day <= 31; $day++ ) {
                                $d_iso = sprintf( '2026-12-%02d', $day );
                                $evs   = $by_date[ $d_iso ] ?? array();
                                echo '<div class="crm-cal-day ' . ( ! empty( $evs ) ? 'has-event' : '' ) . '">';
                                echo '<span class="crm-cal-num">' . $day . '</span>';
                                foreach ( $evs as $ev ) {
                                    echo '<span class="crm-cal-chip" onclick="openPatientNotes(' . (int) $ev['id'] . ')" title="' . esc_attr( $ev['treatment'] . ' - ' . $ev['flight_code'] ) . '">🦴 ' . esc_html( $ev['full_name'] ) . '</span>';
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Staff & Coordinator Tasks Manager -->
                    <div class="crm-panel" style="margin-bottom:0;">
                        <div class="crm-panel-head">
                            <h2>✅ <?php echo $is_en ? 'Staff & Coordinator Task Checklist' : 'Personel Görevleri & Operasyon Atamaları'; ?></h2>
                        </div>
                        <form onsubmit="submitNewCrmTask(event)" style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap;">
                            <input type="text" id="newTaskTitle" required placeholder="<?php echo $is_en ? 'New transfer / translator / OR task...' : 'Yeni tercüman, VIP transfer veya ameliyathane görevi...'; ?>" style="flex:1;min-width:170px;padding:8px 11px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:0.83rem;">
                            <select id="newTaskAssignee" style="padding:8px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;font-size:0.82rem;">
                                <option>VIP Transfer &amp; Uçuş Ekibi</option>
                                <option>Ortopedi Vaka Hemşiresi</option>
                                <option>Tercüman &amp; Karşılama</option>
                                <option>Turquality Teşvik Uzmanı</option>
                            </select>
                            <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm">+ <?php echo $is_en ? 'Assign' : 'Görev Ata'; ?></button>
                        </form>

                        <div style="max-height:380px;overflow-y:auto;overflow-x:hidden;">
                            <?php foreach ( $tasks as $tk ) :
                                $done = (int) $tk['is_done'] === 1;
                                $p_badge = $tk['priority'] === 'high' ? 'pay-pending' : ( $tk['priority'] === 'medium' ? 'st-proposal' : 'st-lead' );
                            ?>
                                <div class="crm-task-item <?php echo $done ? 'done' : ''; ?>">
                                    <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;flex:1;">
                                        <input type="checkbox" <?php checked( $done ); ?> onchange="toggleCrmTask(<?php echo (int) $tk['id']; ?>, this.checked)" style="margin-top:3px;transform:scale(1.2);">
                                        <div>
                                            <div class="crm-task-title" style="font-weight:700;font-size:0.84rem;color:#0f172a;"><?php echo esc_html( $tk['title'] ); ?></div>
                                            <div style="font-size:0.74rem;color:#64748b;margin-top:3px;">👤 <?php echo esc_html( $tk['assignee'] ); ?> • 📅 <?php echo esc_html( $tk['due_date'] ); ?></div>
                                        </div>
                                    </label>
                                    <span class="crm-badge <?php echo esc_attr( $p_badge ); ?>"><?php echo esc_html( strtoupper( $tk['priority'] ) ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Flight Ticketing, 5★ Hotel & Live VIP Transfer Status Table -->
                <div class="crm-panel" style="margin-top:20px;">
                    <div class="crm-panel-head">
                        <h2>✈️ <?php echo $is_en ? 'Flight Ticketing, 5★ Hotel & Live VIP Transfer Dispatch' : 'Uçak Biletleme, 5★ Otel Konaklama & Canlı VIP Transfer Operasyon Masası'; ?></h2>
                        <span class="crm-badge st-travel">IST / SAW VIP Mercedes Vito Filosu</span>
                    </div>
                    <div class="crm-table-wrap">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th><?php echo $is_en ? 'Date' : 'Tarih'; ?></th>
                                    <th><?php echo $is_en ? 'Patient' : 'Hasta'; ?></th>
                                    <th><?php echo $is_en ? 'Surgeon' : 'Cerrah'; ?></th>
                                    <th><?php echo $is_en ? 'Flight Ticketing' : 'Uçak Biletleme Kodu'; ?></th>
                                    <th><?php echo $is_en ? '5★ Hotel' : '5★ Otel & Oda'; ?></th>
                                    <th><?php echo $is_en ? 'Live VIP Transfer Status' : 'Canlı VIP Transfer Durumu (Değiştirilebilir)'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $tr_options = array(
                                    'Teklif Bekleniyor',
                                    'Uçuş Bileti Bekleniyor',
                                    'IST Havalimanı Karşılama Onaylı',
                                    'VIP Mercedes Vito Planlandı',
                                    'VIP Transfer Onaylandı',
                                    '5★ Otele Yerleşti',
                                    'Taburcu VIP Transfer Tamamlandı',
                                );
                                foreach ( $patients as $p ) : ?>
                                    <tr>
                                        <td><strong>📅 <?php echo esc_html( $p['surgery_date'] ?: '-' ); ?></strong></td>
                                        <td><strong><?php echo esc_html( $p['full_name'] ); ?></strong><br><span style="font-size:0.75rem;color:#64748b;"><?php echo esc_html( $p['country'] ); ?></span></td>
                                        <td><?php echo esc_html( $p['doctor'] ); ?></td>
                                        <td><strong>✈️ <?php echo esc_html( $p['flight_code'] ); ?></strong></td>
                                        <td>🏨 <?php echo esc_html( $p['hotel_name'] ); ?></td>
                                        <td>
                                            <select onchange="updateTransferStatus(<?php echo (int) $p['id']; ?>, this.value)" style="padding:6px 10px;border-radius:8px;border:1.5px solid #c4b5fd;background:#f5f3ff;color:#5b21b6;font-weight:700;font-family:inherit;font-size:0.79rem;">
                                                <option value="<?php echo esc_attr( $p['transfer_status'] ); ?>" selected><?php echo esc_html( $p['transfer_status'] ); ?></option>
                                                <?php foreach ( $tr_options as $tro ) : if ( $tro !== $p['transfer_status'] ) : ?>
                                                    <option value="<?php echo esc_attr( $tro ); ?>"><?php echo esc_html( $tro ); ?></option>
                                                <?php endif; endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 MODULE 5: PAYMENTS, REFERRAL COMMISSIONS & LIVE TURQUALITY CALCULATOR
                 ========================================================= -->
            <section class="crm-tab-pane" id="tab-analytics">
                <div class="crm-kpis" style="grid-template-columns:repeat(3,1fr);">
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Patient Road Support (5448/10962)' : 'Hasta Yol Desteği (5448 → 10962)'; ?></span><span>✈️</span></div>
                        <div class="crm-kpi-val">25.000.000 ₺</div>
                        <div class="crm-kpi-sub"><?php echo $is_en ? '50%-60% Flight Ticket Grant' : 'Uçak Biletleme Devlet Teşvik Üst Limiti'; ?></div>
                    </div>
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Global Advertising Grant' : 'Yurt Dışı Reklam Desteği'; ?></span><span>📣</span></div>
                        <div class="crm-kpi-val">25.000.000 ₺</div>
                        <div class="crm-kpi-sub"><?php echo $is_en ? 'Flead / Meta / Google Ads Grant' : 'Flead / Meta & Google Ads Teşvik Limiti'; ?></div>
                    </div>
                    <div class="crm-kpi">
                        <div class="crm-kpi-label"><span><?php echo $is_en ? 'Turquality & Sustainability' : 'Sürdürülebilirlik & Turquality'; ?></span><span>🌍</span></div>
                        <div class="crm-kpi-val">20.000.000 ₺ (%50)</div>
                        <div class="crm-kpi-sub"><?php echo $is_en ? '5-Year Annual $200,000 Program' : '5 Yıl • Yıllık $200.000 Akreditasyon Desteği'; ?></div>
                    </div>
                </div>

                <!-- Interactive Turquality & State Grant Simulator -->
                <div class="crm-panel">
                    <div class="crm-panel-head">
                        <h2>🧮 <?php echo $is_en ? 'Interactive Turquality & Ministry Health Tourism Grant Calculator (5448 → 10962)' : 'Canlı Turquality & Sağlık Turizmi Devlet Teşviki Hesaplayıcı (5448 → 10962 Kararı)'; ?></h2>
                        <span class="crm-badge st-completed">PHD Teknoloji Sürdürülebilirlik Ekibi</span>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;align-items:end;">
                        <div class="crm-field">
                            <label><?php echo $is_en ? 'Patient Flight Tickets (€)' : 'Hasta Uçak Bilet Toplamı (€)'; ?></label>
                            <input type="number" id="calcFlightEur" value="8400" oninput="recalcTurquality()">
                        </div>
                        <div class="crm-field">
                            <label><?php echo $is_en ? 'Foreign Digital Ads Spend (€)' : 'Yurt Dışı Reklam Harcaması (€)'; ?></label>
                            <input type="number" id="calcAdsEur" value="18000" oninput="recalcTurquality()">
                        </div>
                        <div class="crm-field">
                            <label><?php echo $is_en ? 'JCI / Sustainability Cost (€)' : 'Sürdürülebilirlik & Kalite (€)'; ?></label>
                            <input type="number" id="calcSustEur" value="12000" oninput="recalcTurquality()">
                        </div>
                        <div style="background:#ecfdf5;border:1.5px solid #10b981;border-radius:12px;padding:12px 16px;">
                            <div style="font-size:0.74rem;font-weight:800;color:#047857;text-transform:uppercase;"><?php echo $is_en ? 'Estimated Ministry Grant Refund' : 'Tahmini Devlet Teşvik İadesi (%50-%60)'; ?></div>
                            <div id="calcGrantResult" style="font-size:1.45rem;font-weight:800;color:#065f46;">€20.040</div>
                        </div>
                    </div>
                </div>

                <!-- Payment Ledger & Referral Commission System -->
                <div class="crm-panel">
                    <div class="crm-panel-head">
                        <h2>💶 <?php echo $is_en ? '5. Patient Payment Ledger & Referral Commission System' : '5. Hasta Ödeme Tablosu, Referans Sistemi & Acente Hakediş Takibi'; ?></h2>
                        <a class="crm-btn crm-btn-ghost crm-btn-sm" href="<?php echo esc_url( $csv_url ); ?>">📥 <?php echo $is_en ? 'Download Financial CSV' : 'Finans Tablosunu İndir (CSV)'; ?></a>
                    </div>
                    <div class="crm-table-wrap">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    <th><?php echo $is_en ? 'Patient' : 'Hasta'; ?></th>
                                    <th><?php echo $is_en ? 'Referral Partner & Commission (10%)' : 'Referans Kaynağı & Acente Hakedişi'; ?></th>
                                    <th><?php echo $is_en ? 'Package (€)' : 'Paket (€)'; ?></th>
                                    <th><?php echo $is_en ? 'Collected (€)' : 'Tahsilat (€)'; ?></th>
                                    <th><?php echo $is_en ? 'Remaining (€)' : 'Kalan (€)'; ?></th>
                                    <th><?php echo $is_en ? 'Status & Action' : 'Durum & Tahsilat Ekle'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $patients as $p ) :
                                    $pkg  = (float) $p['package_eur'];
                                    $paid = (float) $p['paid_eur'];
                                    $rem  = max( 0, $pkg - $paid );
                                    $is_agency = ( stripos( $p['referral_source'], 'Referans' ) !== false || stripos( $p['referral_source'], 'Acente' ) !== false || stripos( $p['referral_source'], 'Partner' ) !== false );
                                    $comm = $is_agency ? round( $pkg * 0.10 ) : 0;
                                    $pcls = $p['payment_status'] === 'paid' ? 'pay-paid' : ( $p['payment_status'] === 'deposit' ? 'pay-deposit' : 'pay-pending' );
                                    $plbl = $p['payment_status'] === 'paid'
                                        ? ( $is_en ? 'Paid in Full' : 'Tamamı Ödendi' )
                                        : ( $p['payment_status'] === 'deposit' ? ( $is_en ? 'Deposit Paid' : 'Kapora Alındı' ) : ( $is_en ? 'Pending' : 'Bekliyor' ) );
                                ?>
                                    <tr>
                                        <td><strong><?php echo esc_html( $p['full_name'] ); ?></strong><br><span style="font-size:0.74rem;color:#64748b;"><?php echo esc_html( $p['patient_code'] ); ?></span></td>
                                        <td>
                                            🔗 <?php echo esc_html( $p['referral_source'] ); ?>
                                            <?php if ( $comm > 0 ) : ?>
                                                <br><span style="font-size:0.74rem;color:#6d28d9;font-weight:700;">★ Referans Primi (%10): €<?php echo esc_html( number_format( $comm, 0, ',', '.' ) ); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong>€<?php echo esc_html( number_format( $pkg, 0, ',', '.' ) ); ?></strong></td>
                                        <td style="color:#059669;font-weight:700;">€<?php echo esc_html( number_format( $paid, 0, ',', '.' ) ); ?></td>
                                        <td style="color:#b91c1c;font-weight:700;">€<?php echo esc_html( number_format( $rem, 0, ',', '.' ) ); ?></td>
                                        <td style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                            <span class="crm-badge <?php echo esc_attr( $pcls ); ?>"><?php echo esc_html( $plbl ); ?></span>
                                            <?php if ( $rem > 0 ) : ?>
                                                <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openPaymentPrompt(<?php echo (int) $p['id']; ?>)">+ € Tahsilat</button>
                                            <?php endif; ?>
                                            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="openProformaQuote(<?php echo (int) $p['id']; ?>)">📄 Fatura/Teklif</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- ADD / EDIT PATIENT MODAL -->
<div class="crm-modal-bg" id="crmAddModal" onclick="this.classList.remove('open')">
    <div class="crm-modal" onclick="event.stopPropagation()">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 id="patientFormModalTitle" style="margin:0;color:#071e3d;font-size:1.2rem;">+ Yeni Uluslararası Hasta Kaydı</h3>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="document.getElementById('crmAddModal').classList.remove('open')">✕</button>
        </div>
        <form id="crmPatientForm" onsubmit="submitCrmPatientForm(event)">
            <input type="hidden" name="patient_id" id="pf_id" value="">
            <div class="crm-form-grid">
                <div class="crm-field"><label>Hasta Adı Soyadı *</label><input type="text" name="full_name" id="pf_name" required placeholder="Örn: Lukas Schneider"></div>
                <div class="crm-field"><label>Ülke &amp; Şehir *</label><input type="text" name="country" id="pf_country" required placeholder="Almanya (Münih)"></div>
                <div class="crm-field"><label>WhatsApp / Telefon *</label><input type="text" name="phone" id="pf_phone" required placeholder="+49 170 000 0000"></div>
                <div class="crm-field"><label>E-Posta</label><input type="email" name="email" id="pf_email" placeholder="patient@example.com"></div>
                <div class="crm-field">
                    <label>Ortopedik Tedavi *</label>
                    <input type="text" name="treatment" id="pf_treatment" required value="Robotik Total Diz Protezi (MAKOplasty)">
                </div>
                <div class="crm-field">
                    <label>Sorumlu Doktor *</label>
                    <select name="doctor" id="pf_doctor">
                        <option>Prof. Dr. Selim Karahan</option>
                        <option>Doç. Dr. Elif Soylu</option>
                        <option>Op. Dr. Murat Demirtaş</option>
                        <option>Op. Dr. Zeynep Aksoy</option>
                    </select>
                </div>
                <div class="crm-field">
                    <label>Süreç Aşaması</label>
                    <select name="stage" id="pf_stage">
                        <?php foreach ( $stage_labels as $sk => $sv ) : ?>
                            <option value="<?php echo esc_attr( $sk ); ?>"><?php echo esc_html( $sv ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="crm-field"><label>Planlanan Ameliyat Tarihi</label><input type="date" name="surgery_date" id="pf_date" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '+6 days' ) ) ); ?>"></div>
                <div class="crm-field"><label>Uçak Biletleme / Uçuş Kodu</label><input type="text" name="flight_code" id="pf_flight" placeholder="TK1630 MUC → IST"></div>
                <div class="crm-field"><label>5★ Konaklama Oteli</label><input type="text" name="hotel_name" id="pf_hotel" value="Fairmont Quasar Şişli (5★)"></div>
                <div class="crm-field"><label>Paket Tutarı (€)</label><input type="number" name="package_eur" id="pf_pkg" value="7800"></div>
                <div class="crm-field"><label>Ödenen / Kapora (€)</label><input type="number" name="paid_eur" id="pf_paid" value="2000"></div>
                <div class="crm-field"><label>VIP Transfer Durumu</label><input type="text" name="transfer_status" id="pf_transfer" value="VIP Mercedes Vito Planlandı"></div>
                <div class="crm-field"><label>Referans / Kanal Kaynağı</label><input type="text" name="referral_source" id="pf_ref" value="Munich Health Partner (Referans)"></div>
            </div>
            <div class="crm-field" style="margin-top:10px;">
                <label>Klinik &amp; MR Değerlendirme Notu</label>
                <textarea name="clinical_notes" id="pf_notes" rows="2" placeholder="3 Tesla MR bulguları, protez ölçüsü ve refakatçi bilgileri..."></textarea>
            </div>
            <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="crm-btn crm-btn-ghost" onclick="document.getElementById('crmAddModal').classList.remove('open')">İptal</button>
                <button type="submit" class="crm-btn crm-btn-primary">✓ Kaydet</button>
            </div>
        </form>
    </div>
</div>

<!-- WHATSAPP CHAT & DOSSIER MODAL -->
<div class="crm-modal-bg" id="crmNotesModal" onclick="this.classList.remove('open')">
    <div class="crm-modal" onclick="event.stopPropagation()">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 id="notesModalTitle" style="margin:0;color:#071e3d;">Hasta Dosyası</h3>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="document.getElementById('crmNotesModal').classList.remove('open')">✕</button>
        </div>
        <div id="notesClinicalBox" style="background:#eff6ff;border:1px solid #bfdbfe;padding:11px 14px;border-radius:10px;font-size:0.84rem;margin-bottom:12px;"></div>

        <div style="font-size:0.78rem;font-weight:800;color:#047857;margin-bottom:6px;">💬 Tek Tıkla Hazır WhatsApp Şablonu Gönder:</div>
        <div class="wa-Quick-row">
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="sendQuickWaTemplate('quote')">🇬🇧 İngilizce VIP Teklif Gönder</button>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="sendQuickWaTemplate('transfer')">✈️ Havalimanı VIP Karşılama Bilgisi</button>
            <button type="button" class="crm-btn crm-btn-ghost crm-btn-sm" onclick="sendQuickWaTemplate('preop')">🏥 Ameliyat Öncesi Hazırlık Listesi</button>
        </div>

        <div class="wa-chat-box" id="notesListBox"></div>

        <form onsubmit="submitPatientNote(event)" style="display:flex;gap:8px;">
            <input type="hidden" id="activeNotePatientId" value="">
            <select id="activeNoteChannel" style="padding:9px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;">
                <option value="WhatsApp">WhatsApp</option>
                <option value="Telefon">Telefon</option>
                <option value="E-Posta">E-Posta</option>
            </select>
            <input type="text" id="activeNoteText" required placeholder="WhatsApp mesajı veya klinik görüşme notu yazın..." style="flex:1;padding:9px 12px;border:1.5px solid #cbd5e1;border-radius:9px;font-family:inherit;">
            <button type="submit" class="crm-btn crm-btn-emerald">Gönder →</button>
        </form>
    </div>
</div>

<!-- PRINTABLE PROFORMA QUOTE & TREATMENT PLAN MODAL -->
<div class="crm-modal-bg" id="crmQuoteModal" onclick="this.classList.remove('open')">
    <div class="crm-modal" style="max-width:760px;" onclick="event.stopPropagation()">
        <div id="crmQuotePrintArea" style="border:2px solid #0f3868;border-radius:14px;padding:24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #e2e8f0;padding-bottom:14px;margin-bottom:16px;">
                <div>
                    <img src="<?php echo esc_url( $logo_dark ); ?>" alt="PHD Teknoloji" style="height:34px;width:auto;">
                    <div style="font-size:0.75rem;font-weight:800;color:#0284c7;letter-spacing:0.08em;margin-top:4px;">RIGHT CHOICE TURKIYE • INTERNATIONAL ORTHOPEDIC HOSPITAL</div>
                </div>
                <div style="text-align:right;font-size:0.78rem;color:#475569;">
                    <strong>PROFORMA TREATMENT PLAN &amp; QUOTE</strong><br>
                    www.rightchoiceturkiye.com<br>
                    info@rightchoiceturkiye.com • +90 (850) 777 00 22
                </div>
            </div>
            <div id="crmQuoteDynamicBody"></div>
        </div>
        <div style="margin-top:14px;display:flex;justify-content:flex-end;gap:10px;">
            <button type="button" class="crm-btn crm-btn-ghost" onclick="document.getElementById('crmQuoteModal').classList.remove('open')">Kapat</button>
            <button type="button" class="crm-btn crm-btn-primary" onclick="window.print()">🖨️ Yazdır / PDF Olarak Kaydet</button>
        </div>
    </div>
</div>

<script>
const CRM_AJAX = <?php echo wp_json_encode( $ajax_url ); ?>;
const CRM_PATIENTS = <?php echo wp_json_encode( $patients ); ?>;
const CRM_NOTES = <?php echo wp_json_encode( $notes_by_patient ); ?>;
let draggedPatientId = null;

function switchCrmTab(tabId) {
    document.querySelectorAll('.crm-tab-pane').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.crm-nav-btn').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-tab') === tabId);
    });
    const target = document.getElementById('tab-' + tabId);
    if (target) target.classList.add('active');
    try { window.location.hash = tabId; } catch(e) {}
}

document.querySelectorAll('.crm-nav-btn').forEach(btn => {
    btn.addEventListener('click', () => switchCrmTab(btn.getAttribute('data-tab')));
});

if (window.location.hash) {
    const h = window.location.hash.replace('#', '');
    if (document.getElementById('tab-' + h)) switchCrmTab(h);
}

function filterPatientsTable() {
    const q = (document.getElementById('crmSearchInput').value || '').toLowerCase();
    const st = document.getElementById('crmStageFilter').value;
    const doc = document.getElementById('crmDoctorFilter').value;
    document.querySelectorAll('#crmPatientsTable tbody tr').forEach(tr => {
        const matchQ = tr.textContent.toLowerCase().includes(q);
        const matchSt = !st || tr.getAttribute('data-stage') === st;
        const matchDoc = !doc || tr.getAttribute('data-doctor') === doc;
        tr.style.display = (matchQ && matchSt && matchDoc) ? '' : 'none';
    });
}

// Drag & Drop Kanban
function onKanbanDragStart(e, id) {
    draggedPatientId = id;
    e.dataTransfer.setData('text/plain', String(id));
}
function onKanbanDragOver(e) {
    e.preventDefault();
    e.currentTarget.classList.add('drag-over');
}
function onKanbanDragLeave(e) {
    e.currentTarget.classList.remove('drag-over');
}
function onKanbanDrop(e, targetStage) {
    e.preventDefault();
    e.currentTarget.classList.remove('drag-over');
    const id = draggedPatientId || parseInt(e.dataTransfer.getData('text/plain'), 10);
    if (id) updatePatientStage(id, targetStage);
}

function updatePatientStage(id, newStage) {
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'update_stage');
    fd.append('id', id);
    fd.append('stage', newStage);
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => window.location.reload());
}

function updateTransferStatus(id, statusVal) {
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'update_transfer');
    fd.append('id', id);
    fd.append('transfer_status', statusVal);
    fetch(CRM_AJAX, { method: 'POST', body: fd });
}

function openPatientFormModal(pid) {
    const form = document.getElementById('crmPatientForm');
    form.reset();
    if (!pid) {
        document.getElementById('pf_id').value = '';
        document.getElementById('patientFormModalTitle').textContent = '+ Yeni Uluslararası Hasta & CRM Kaydı';
    } else {
        const p = CRM_PATIENTS.find(x => parseInt(x.id, 10) === pid);
        if (!p) return;
        document.getElementById('patientFormModalTitle').textContent = '✏️ Hasta Dosyasını Düzenle — ' + p.patient_code;
        document.getElementById('pf_id').value = p.id;
        document.getElementById('pf_name').value = p.full_name;
        document.getElementById('pf_country').value = p.country;
        document.getElementById('pf_phone').value = p.phone;
        document.getElementById('pf_email').value = p.email;
        document.getElementById('pf_treatment').value = p.treatment;
        document.getElementById('pf_doctor').value = p.doctor;
        document.getElementById('pf_stage').value = p.stage;
        document.getElementById('pf_date').value = p.surgery_date || '';
        document.getElementById('pf_flight').value = p.flight_code;
        document.getElementById('pf_hotel').value = p.hotel_name;
        document.getElementById('pf_pkg').value = parseFloat(p.package_eur);
        document.getElementById('pf_paid').value = parseFloat(p.paid_eur);
        document.getElementById('pf_transfer').value = p.transfer_status;
        document.getElementById('pf_ref').value = p.referral_source;
        document.getElementById('pf_notes').value = p.clinical_notes || '';
    }
    document.getElementById('crmAddModal').classList.add('open');
}

function submitCrmPatientForm(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const editId = document.getElementById('pf_id').value;
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', editId ? 'edit_patient' : 'add_patient');
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => window.location.reload());
}

function openPaymentPrompt(pid) {
    const p = CRM_PATIENTS.find(x => parseInt(x.id, 10) === pid);
    if (!p) return;
    const rem = Math.max(0, parseFloat(p.package_eur) - parseFloat(p.paid_eur));
    const val = prompt(p.full_name + ' için yeni tahsilat tutarı girin (€) — Kalan Bakiye: €' + rem, rem > 0 ? rem : 1000);
    if (!val || isNaN(parseFloat(val))) return;
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'record_payment');
    fd.append('id', pid);
    fd.append('amount_eur', parseFloat(val));
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => window.location.reload());
}

function deleteCrmPatient(pid) {
    if (!confirm('Bu hasta kaydını silmek istediğinize emin misiniz?')) return;
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'delete_patient');
    fd.append('id', pid);
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => window.location.reload());
}

function openPatientNotes(pid) {
    const p = CRM_PATIENTS.find(x => parseInt(x.id, 10) === pid);
    if (!p) return;
    document.getElementById('activeNotePatientId').value = pid;
    document.getElementById('notesModalTitle').textContent = '💬 ' + p.patient_code + ' — ' + p.full_name + ' (' + p.country + ')';
    document.getElementById('notesClinicalBox').innerHTML =
        '<strong>🦴 Tedavi:</strong> ' + p.treatment + ' • <strong>👨‍⚕️ Cerrah:</strong> ' + p.doctor +
        '<br><strong>✈️ Uçuş & Otel:</strong> ' + p.flight_code + ' | ' + p.hotel_name +
        '<br><strong>📋 Klinik MR Notu:</strong> ' + (p.clinical_notes || '-');
    renderNotesList(pid);
    document.getElementById('crmNotesModal').classList.add('open');
}

function renderNotesList(pid) {
    const box = document.getElementById('notesListBox');
    const arr = CRM_NOTES[pid] || [];
    if (!arr.length) {
        box.innerHTML = '<div style="color:#64748b;font-size:0.83rem;text-align:center;">Henüz mesaj kaydı yok.</div>';
        return;
    }
    box.innerHTML = arr.map(n => {
        const isIncoming = (n.channel === 'Hasta Mesajı' || n.channel === 'Web Formu');
        return '<div class="wa-bubble ' + (isIncoming ? 'wa-in' : 'wa-out') + '">' +
            '<div style="font-size:0.72rem;font-weight:800;opacity:0.8;margin-bottom:2px;">' + n.channel + ' • ' + n.author + '</div>' +
            '<div>' + n.note_text + '</div>' +
            '<div style="font-size:0.68rem;opacity:0.65;text-align:right;margin-top:3px;">' + n.created_at + ' ✓✓</div></div>';
    }).join('');
    box.scrollTop = box.scrollHeight;
}

function sendQuickWaTemplate(tplKey) {
    const pid = parseInt(document.getElementById('activeNotePatientId').value, 10);
    const p = CRM_PATIENTS.find(x => parseInt(x.id, 10) === pid);
    if (!p) return;
    const templates = {
        quote: 'Dear ' + p.full_name + ', our Orthopedic Board (' + p.doctor + ') approved your ' + p.treatment + ' package (€' + parseFloat(p.package_eur).toLocaleString() + ' all-inclusive with 5★ Hotel & VIP Airport Transfer). — PHD Teknoloji Right Choice Turkiye',
        transfer: 'Dear ' + p.full_name + ', our VIP Mercedes Vito chauffeur and English interpreter will greet you at Istanbul Airport Exit Gate 14 for flight ' + p.flight_code + '.',
        preop: 'Pre-Op Reminder: Please stop blood thinners 5 days prior as advised, bring your MRI CD, and fast after midnight before ' + (p.surgery_date || 'surgery day') + '.'
    };
    document.getElementById('activeNoteChannel').value = 'WhatsApp';
    document.getElementById('activeNoteText').value = templates[tplKey] || '';
}

function submitPatientNote(e) {
    e.preventDefault();
    const pid = parseInt(document.getElementById('activeNotePatientId').value, 10);
    const ch = document.getElementById('activeNoteChannel').value;
    const txt = document.getElementById('activeNoteText').value;
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'add_note');
    fd.append('patient_id', pid);
    fd.append('channel', ch);
    fd.append('note_text', txt);
    fetch(CRM_AJAX, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                if (!CRM_NOTES[pid]) CRM_NOTES[pid] = [];
                CRM_NOTES[pid].push(res.data);
                document.getElementById('activeNoteText').value = '';
                renderNotesList(pid);
            }
        });
}

function openProformaQuote(pid) {
    const p = CRM_PATIENTS.find(x => parseInt(x.id, 10) === pid);
    if (!p) return;
    const pkg = parseFloat(p.package_eur);
    const paid = parseFloat(p.paid_eur);
    const rem = Math.max(0, pkg - paid);
    document.getElementById('crmQuoteDynamicBody').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;background:#f8fafc;padding:14px;border-radius:10px;font-size:0.85rem;margin-bottom:16px;">' +
            '<div><strong>Hasta / Patient:</strong> ' + p.full_name + '<br><strong>Dosya Kodu:</strong> ' + p.patient_code + '<br><strong>Ülke:</strong> ' + p.country + '<br><strong>Telefon:</strong> ' + p.phone + '</div>' +
            '<div><strong>Sorumlu Cerrah:</strong> ' + p.doctor + '<br><strong>Ameliyat Tarihi:</strong> ' + (p.surgery_date || 'Planlanıyor') + '<br><strong>Uçuş:</strong> ' + p.flight_code + '<br><strong>5★ Otel:</strong> ' + p.hotel_name + '</div>' +
        '</div>' +
        '<table style="width:100%;border-collapse:collapse;font-size:0.85rem;margin-bottom:16px;">' +
            '<thead><tr style="background:#0f3868;color:#fff;"><th style="padding:9px;text-align:left;">Sağlık Turizmi Paket Kalemi</th><th style="padding:9px;text-align:right;">Tutar (€)</th></tr></thead>' +
            '<tbody>' +
                '<tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:9px;"><strong>' + p.treatment + '</strong> (Ameliyathane, FDA/CE İmplant & Pre-Op 3T MR/BT Check-Up)</td><td style="padding:9px;text-align:right;">€' + Math.round(pkg * 0.78).toLocaleString() + '</td></tr>' +
                '<tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:9px;">5★ Otel Konaklama (' + p.hotel_name + ') + AlterG Robotik Fizik Tedavi Seansları</td><td style="padding:9px;text-align:right;">€' + Math.round(pkg * 0.15).toLocaleString() + '</td></tr>' +
                '<tr style="border-bottom:1px solid #e2e8f0;"><td style="padding:9px;">VIP Mercedes Vito Havalimanı-Otel-Hastane Transferleri & 7/24 Tercümanlık</td><td style="padding:9px;text-align:right;">€' + (pkg - Math.round(pkg * 0.78) - Math.round(pkg * 0.15)).toLocaleString() + '</td></tr>' +
            '</tbody>' +
        '</table>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;background:#eff6ff;padding:13px 16px;border-radius:10px;font-size:0.92rem;">' +
            '<div><strong>Ödenen Kapora:</strong> €' + paid.toLocaleString() + '  |  <strong style="color:#b91c1c;">Kalan Bakiye: €' + rem.toLocaleString() + '</strong></div>' +
            '<div style="font-size:1.15rem;font-weight:800;color:#0f3868;">GENEL TOPLAM: €' + pkg.toLocaleString() + '</div>' +
        '</div>';
    document.getElementById('crmQuoteModal').classList.add('open');
}

function submitNewCrmTask(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'add_task');
    fd.append('title', document.getElementById('newTaskTitle').value);
    fd.append('assignee', document.getElementById('newTaskAssignee').value);
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => { window.location.hash = 'logistics'; window.location.reload(); });
}

function toggleCrmTask(id, checked) {
    const fd = new FormData();
    fd.append('action', 'phd_crm_action');
    fd.append('crm_op', 'toggle_task');
    fd.append('id', id);
    fd.append('is_done', checked ? 1 : 0);
    fetch(CRM_AJAX, { method: 'POST', body: fd }).then(() => { window.location.hash = 'logistics'; window.location.reload(); });
}

function recalcTurquality() {
    const fl = parseFloat(document.getElementById('calcFlightEur').value || 0);
    const ad = parseFloat(document.getElementById('calcAdsEur').value || 0);
    const su = parseFloat(document.getElementById('calcSustEur').value || 0);
    const grant = Math.round(fl * 0.60 + ad * 0.50 + su * 0.50);
    document.getElementById('calcGrantResult').textContent = '€' + grant.toLocaleString('tr-TR');
}
</script>
