<?php
/**
 * Plugin Name: PHD Teknoloji Health Tourism CRM
 * Plugin URI: https://www.rightchoiceturkiye.com
 * Description: Comprehensive Bilingual (TR/EN) Orthopedic Health Tourism CRM System for PHD Teknoloji ("Right Choice Turkiye"): Dashboard Analytics, Patient Management, Kanban Pipeline, Surgery/Flight/Hotel/VIP Transfer Scheduling, Payments, Referrals & Turquality Incentives.
 * Version: 3.0.0
 * Author: Kerem Aydin - PHD Teknoloji
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PHD_CRM_DIR', plugin_dir_path( __FILE__ ) );
define( 'PHD_CRM_URL', plugin_dir_url( __FILE__ ) );

require_once PHD_CRM_DIR . 'includes/crm-db.php';
require_once PHD_CRM_DIR . 'includes/crm-api.php';

// Ensure DB tables & rich orthopedic health tourism sample data exist
add_action( 'init', 'phd_crm_ensure_installed', 5 );

// Register WP-Admin menu item ("PHD Sağlık CRM") so professor sees it right inside wp-admin!
add_action( 'admin_menu', function() {
    add_menu_page(
        'PHD Teknoloji Sağlık Turizmi CRM',
        'PHD Sağlık CRM',
        'read',
        'phd-crm',
        'phd_crm_render_admin_page',
        'dashicons-chart-area',
        3
    );
} );

function phd_crm_render_admin_page() {
    $crm_front_url = home_url( '/crm/' );
    echo '<div style="margin:16px 20px 0 0;">';
    echo '<div style="display:flex;justify-content:space-between;align-items:center;background:#071e3d;color:#fff;padding:14px 22px;border-radius:12px 12px 0 0;">';
    echo '<div><strong>PHD Teknoloji — Right Choice Turkiye</strong> • Uluslararası Ortopedik Sağlık Turizmi CRM Yönetim Sistemi</div>';
    echo '<a href="' . esc_url( $crm_front_url ) . '" target="_blank" style="background:#0284c7;color:#fff;padding:8px 16px;border-radius:8px;text-decoration:none;font-weight:600;">Tam Ekran CRM Uygulamasını Aç ↗</a>';
    echo '</div>';
    echo '<iframe src="' . esc_url( add_query_arg( 'embed', '1', $crm_front_url ) ) . '" style="width:100%;height:84vh;border:1px solid #cbd5e1;border-top:none;border-radius:0 0 12px 12px;background:#f1f5f9;"></iframe>';
    echo '</div>';
}

// Shortcode [phd_crm_portal] to render the full SaaS CRM UI on /crm/ and /en/crm/
add_shortcode( 'phd_crm_portal', function() {
    ob_start();
    include PHD_CRM_DIR . 'templates/crm-app.php';
    return ob_get_clean();
} );

// Intercept /crm/ with ?embed=1 or standalone full-bleed mode for crisp SaaS dashboard layout
add_filter( 'template_include', function( $template ) {
    if ( is_page( array( 'crm', 'crm-portal' ) ) ) {
        return PHD_CRM_DIR . 'templates/crm-standalone.php';
    }
    return $template;
}, 99 );
