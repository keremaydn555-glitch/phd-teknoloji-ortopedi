<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_phd_crm_action', 'phd_crm_handle_ajax' );
add_action( 'wp_ajax_nopriv_phd_crm_action', 'phd_crm_handle_ajax' );

function phd_crm_calc_payment_status( $pkg, $paid ) {
    if ( $pkg > 0 && $paid >= $pkg ) {
        return 'paid';
    }
    if ( $paid > 0 ) {
        return 'deposit';
    }
    return 'pending';
}

function phd_crm_handle_ajax() {
    global $wpdb;
    $tp = $wpdb->prefix . 'phd_crm_patients';
    $tn = $wpdb->prefix . 'phd_crm_notes';
    $tt = $wpdb->prefix . 'phd_crm_tasks';

    $op = sanitize_text_field( wp_unslash( $_REQUEST['crm_op'] ?? '' ) );

    // CSV Export
    if ( $op === 'export_csv' ) {
        $rows = $wpdb->get_results( "SELECT * FROM $tp ORDER BY id DESC", ARRAY_A );
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="PHD-Teknoloji-Saglik-Turizmi-CRM-Raporu.csv"' );
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel Turkish character support
        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'Dosya Kodu', 'Hasta Adi', 'Ulke', 'Telefon', 'E-Posta', 'Ortopedik Tedavi', 'Doktor', 'Asama', 'Ameliyat Tarihi', 'Ucus Kodu', 'Otel', 'VIP Transfer', 'Paket (EUR)', 'Odenen (EUR)', 'Kalan (EUR)', 'Odeme Durumu', 'Referans Kaynagi' ), ';' );
        foreach ( $rows as $r ) {
            $rem = max( 0, (float) $r['package_eur'] - (float) $r['paid_eur'] );
            fputcsv( $out, array(
                $r['patient_code'],
                $r['full_name'],
                $r['country'],
                $r['phone'],
                $r['email'],
                $r['treatment'],
                $r['doctor'],
                $r['stage'],
                $r['surgery_date'],
                $r['flight_code'],
                $r['hotel_name'],
                $r['transfer_status'],
                $r['package_eur'],
                $r['paid_eur'],
                $rem,
                $r['payment_status'],
                $r['referral_source'],
            ), ';' );
        }
        fclose( $out );
        exit;
    }

    if ( $op === 'update_stage' ) {
        $id    = (int) ( $_POST['id'] ?? 0 );
        $stage = sanitize_text_field( wp_unslash( $_POST['stage'] ?? 'lead' ) );
        $allowed = array( 'lead', 'proposal', 'travel', 'surgery', 'completed' );
        if ( $id > 0 && in_array( $stage, $allowed, true ) ) {
            $wpdb->update( $tp, array( 'stage' => $stage ), array( 'id' => $id ) );
            wp_send_json_success( array( 'id' => $id, 'stage' => $stage ) );
        }
    }

    if ( $op === 'update_transfer' ) {
        $id = (int) ( $_POST['id'] ?? 0 );
        $tr = sanitize_text_field( wp_unslash( $_POST['transfer_status'] ?? '' ) );
        if ( $id > 0 && $tr !== '' ) {
            $wpdb->update( $tp, array( 'transfer_status' => $tr ), array( 'id' => $id ) );
            wp_send_json_success( array( 'id' => $id, 'transfer_status' => $tr ) );
        }
    }

    if ( $op === 'record_payment' ) {
        $id  = (int) ( $_POST['id'] ?? 0 );
        $add = (float) ( $_POST['amount_eur'] ?? 0 );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tp WHERE id = %d", $id ), ARRAY_A );
        if ( $row && $add > 0 ) {
            $new_paid = min( (float) $row['package_eur'], (float) $row['paid_eur'] + $add );
            $pstatus  = phd_crm_calc_payment_status( (float) $row['package_eur'], $new_paid );
            $wpdb->update( $tp, array( 'paid_eur' => $new_paid, 'payment_status' => $pstatus ), array( 'id' => $id ) );
            $wpdb->insert( $tn, array(
                'patient_id' => $id,
                'channel'    => 'Muhasebe',
                'author'     => 'Finans Masası',
                'note_text'  => '€' . number_format( $add, 0, ',', '.' ) . ' yeni tahsilat işlendi. Güncel toplam ödenen: €' . number_format( $new_paid, 0, ',', '.' ),
            ) );
            wp_send_json_success( array( 'id' => $id, 'paid_eur' => $new_paid, 'payment_status' => $pstatus ) );
        }
    }

    if ( $op === 'add_patient' || $op === 'edit_patient' ) {
        $edit_id = (int) ( $_POST['patient_id'] ?? 0 );
        $pkg     = (float) ( $_POST['package_eur'] ?? 6500 );
        $paid    = (float) ( $_POST['paid_eur'] ?? 0 );
        $pstatus = phd_crm_calc_payment_status( $pkg, $paid );

        $data = array(
            'full_name'           => sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) ),
            'country'             => sanitize_text_field( wp_unslash( $_POST['country'] ?? 'Almanya' ) ),
            'phone'               => sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ),
            'email'               => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
            'treatment'           => sanitize_text_field( wp_unslash( $_POST['treatment'] ?? 'Robotik Diz Protezi' ) ),
            'doctor'              => sanitize_text_field( wp_unslash( $_POST['doctor'] ?? 'Prof. Dr. Selim Karahan' ) ),
            'stage'               => sanitize_text_field( wp_unslash( $_POST['stage'] ?? 'lead' ) ),
            'surgery_date'        => sanitize_text_field( wp_unslash( $_POST['surgery_date'] ?? gmdate( 'Y-m-d', strtotime( '+7 days' ) ) ) ),
            'flight_code'         => sanitize_text_field( wp_unslash( $_POST['flight_code'] ?? 'Planlanıyor' ) ),
            'hotel_name'          => sanitize_text_field( wp_unslash( $_POST['hotel_name'] ?? 'Fairmont Quasar Şişli (5★)' ) ),
            'transfer_status'     => sanitize_text_field( wp_unslash( $_POST['transfer_status'] ?? 'VIP Transfer Planlandı' ) ),
            'package_eur'         => $pkg,
            'paid_eur'            => $paid,
            'payment_status'      => $pstatus,
            'referral_source'     => sanitize_text_field( wp_unslash( $_POST['referral_source'] ?? 'CRM Manuel Kayıt' ) ),
            'turquality_eligible' => 1,
            'clinical_notes'      => sanitize_textarea_field( wp_unslash( $_POST['clinical_notes'] ?? '' ) ),
        );

        if ( $op === 'edit_patient' && $edit_id > 0 ) {
            $wpdb->update( $tp, $data, array( 'id' => $edit_id ) );
            wp_send_json_success( array( 'id' => $edit_id, 'updated' => true ) );
        } else {
            $code = 'PHD-CRM-' . wp_rand( 2000, 9999 );
            $data['patient_code'] = $code;
            $wpdb->insert( $tp, $data );
            $new_id = $wpdb->insert_id;

            $wpdb->insert( $tn, array(
                'patient_id' => $new_id,
                'channel'    => 'CRM Kayıt',
                'author'     => 'PHD Koordinasyon Merkezi',
                'note_text'  => 'Yeni uluslararası ortopedi hasta dosyası oluşturuldu (' . $code . ').',
            ) );

            $data['id'] = $new_id;
            wp_send_json_success( $data );
        }
    }

    if ( $op === 'add_note' ) {
        $pid     = (int) ( $_POST['patient_id'] ?? 0 );
        $channel = sanitize_text_field( wp_unslash( $_POST['channel'] ?? 'WhatsApp' ) );
        $text    = sanitize_textarea_field( wp_unslash( $_POST['note_text'] ?? '' ) );
        if ( $pid > 0 && $text !== '' ) {
            $wpdb->insert( $tn, array(
                'patient_id' => $pid,
                'channel'    => $channel,
                'author'     => 'Hasta Danışmanı',
                'note_text'  => $text,
            ) );
            wp_send_json_success( array(
                'id'         => $wpdb->insert_id,
                'patient_id' => $pid,
                'channel'    => $channel,
                'author'     => 'Hasta Danışmanı',
                'note_text'  => $text,
                'created_at' => current_time( 'mysql' ),
            ) );
        }
    }

    if ( $op === 'delete_patient' ) {
        $id = (int) ( $_POST['id'] ?? 0 );
        if ( $id > 0 ) {
            $wpdb->delete( $tp, array( 'id' => $id ) );
            $wpdb->delete( $tn, array( 'patient_id' => $id ) );
            wp_send_json_success( array( 'deleted' => $id ) );
        }
    }

    if ( $op === 'add_task' ) {
        $title    = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $assignee = sanitize_text_field( wp_unslash( $_POST['assignee'] ?? 'Uluslararası Hasta Masası' ) );
        $due      = sanitize_text_field( wp_unslash( $_POST['due_date'] ?? gmdate( 'Y-m-d', strtotime( '+2 days' ) ) ) );
        $prio     = sanitize_text_field( wp_unslash( $_POST['priority'] ?? 'high' ) );
        if ( $title !== '' ) {
            $wpdb->insert( $tt, array(
                'title'    => $title,
                'assignee' => $assignee,
                'due_date' => $due,
                'priority' => $prio,
                'is_done'  => 0,
            ) );
            wp_send_json_success( array( 'id' => $wpdb->insert_id ) );
        }
    }

    if ( $op === 'toggle_task' ) {
        $id   = (int) ( $_POST['id'] ?? 0 );
        $done = (int) ( $_POST['is_done'] ?? 0 );
        if ( $id > 0 ) {
            $wpdb->update( $tt, array( 'is_done' => $done ? 1 : 0 ), array( 'id' => $id ) );
            wp_send_json_success( array( 'id' => $id, 'is_done' => $done ) );
        }
    }

    wp_send_json_error( array( 'message' => 'Invalid CRM operation' ) );
}

function phd_crm_push_website_lead( $args ) {
    global $wpdb;
    phd_crm_ensure_installed();
    $tp = $wpdb->prefix . 'phd_crm_patients';
    $tn = $wpdb->prefix . 'phd_crm_notes';

    $code = $args['code'] ?? ( 'PHD-WEB-' . wp_rand( 1000, 9999 ) );
    $wpdb->insert( $tp, array(
        'patient_code'        => $code,
        'full_name'           => $args['name'] ?? 'Web Ziyaretçisi',
        'country'             => ! empty( $args['country'] ) ? $args['country'] : 'Türkiye / Uluslararası',
        'phone'               => $args['phone'] ?? '',
        'email'               => $args['email'] ?? '',
        'treatment'           => $args['treatment'] ?? 'Ortopedik Ön Değerlendirme',
        'doctor'              => $args['doctor'] ?? 'Prof. Dr. Selim Karahan',
        'stage'               => 'lead',
        'surgery_date'        => ! empty( $args['date'] ) ? $args['date'] : gmdate( 'Y-m-d', strtotime( '+5 days' ) ),
        'flight_code'         => 'Web Başvurusu (Bekleniyor)',
        'hotel_name'          => 'Planlanacak',
        'transfer_status'     => 'Yeni Web Talebi',
        'package_eur'         => 6500.00,
        'paid_eur'            => 0.00,
        'payment_status'      => 'pending',
        'referral_source'     => $args['source'] ?? 'Web Sitesi Online Randevu',
        'turquality_eligible' => 1,
        'clinical_notes'      => $args['notes'] ?? '',
    ) );
    $pid = $wpdb->insert_id;
    if ( $pid ) {
        $wpdb->insert( $tn, array(
            'patient_id' => $pid,
            'channel'    => 'Web Formu',
            'author'     => 'rightchoiceturkiye.com Otomasyon',
            'note_text'  => 'Web sitesi üzerinden canlı başvuru düştü: ' . ( $args['notes'] ?? 'Ön görüşme talebi.' ),
        ) );
    }
    return $pid;
}
