<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function phd_crm_ensure_installed() {
    global $wpdb;
    $installed      = get_option( 'phd_crm_db_version' );
    $table_patients = $wpdb->prefix . 'phd_crm_patients';
    $table_notes    = $wpdb->prefix . 'phd_crm_notes';
    $table_tasks    = $wpdb->prefix . 'phd_crm_tasks';

    if ( $installed !== '3.0.0' ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();

        $sql1 = "CREATE TABLE $table_patients (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_code VARCHAR(32) NOT NULL,
            full_name VARCHAR(140) NOT NULL,
            country VARCHAR(80) NOT NULL DEFAULT 'Almanya',
            phone VARCHAR(60) NOT NULL DEFAULT '',
            email VARCHAR(120) NOT NULL DEFAULT '',
            treatment VARCHAR(160) NOT NULL DEFAULT '',
            doctor VARCHAR(120) NOT NULL DEFAULT 'Prof. Dr. Selim Karahan',
            stage VARCHAR(40) NOT NULL DEFAULT 'lead',
            surgery_date DATE DEFAULT NULL,
            flight_code VARCHAR(60) NOT NULL DEFAULT '',
            hotel_name VARCHAR(120) NOT NULL DEFAULT '',
            transfer_status VARCHAR(60) NOT NULL DEFAULT 'VIP Bekliyor',
            package_eur DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            paid_eur DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            payment_status VARCHAR(40) NOT NULL DEFAULT 'pending',
            referral_source VARCHAR(100) NOT NULL DEFAULT 'Web Organik',
            turquality_eligible TINYINT(1) NOT NULL DEFAULT 1,
            clinical_notes TEXT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY stage (stage)
        ) $charset;";

        $sql2 = "CREATE TABLE $table_notes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_id BIGINT UNSIGNED NOT NULL,
            channel VARCHAR(40) NOT NULL DEFAULT 'WhatsApp',
            author VARCHAR(80) NOT NULL DEFAULT 'Hasta Koordinatörü',
            note_text TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY patient_id (patient_id)
        ) $charset;";

        $sql3 = "CREATE TABLE $table_tasks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(220) NOT NULL,
            assignee VARCHAR(100) NOT NULL DEFAULT 'Uluslararası Hasta Masası',
            due_date DATE DEFAULT NULL,
            priority VARCHAR(30) NOT NULL DEFAULT 'high',
            is_done TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";

        dbDelta( $sql1 );
        dbDelta( $sql2 );
        dbDelta( $sql3 );
        update_option( 'phd_crm_db_version', '3.0.0' );
    }

    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_patients" );
    if ( $count === 0 ) {
        phd_crm_seed_initial_data();
    }

    $tcount = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_tasks" );
    if ( $tcount === 0 ) {
        phd_crm_seed_initial_tasks();
    }
}

function phd_crm_seed_initial_tasks() {
    global $wpdb;
    $tt = $wpdb->prefix . 'phd_crm_tasks';
    $tasks = array(
        array(
            'title'    => 'Klaus Weber (TK1588 FRA→IST 14:20) VIP Mercedes Vito Havalimanı Karşılama & Tercüman Teyidi',
            'assignee' => 'VIP Transfer & Uçuş Ekibi',
            'due_date' => '2026-12-17',
            'priority' => 'high',
            'is_done'  => 0,
        ),
        array(
            'title'    => 'James Whitaker 3 Tesla Diz MR görüntülerinin Doç. Dr. Elif Soylu konsey onayı ve greft hazırlığı',
            'assignee' => 'Ortopedi Vaka Hemşiresi',
            'due_date' => '2026-12-19',
            'priority' => 'high',
            'is_done'  => 0,
        ),
        array(
            'title'    => 'Fatima Al-Mansoor (Dubai) Arapça tercüman ataması ve Ritz-Carlton refakatçi süiti konfirmasyonu',
            'assignee' => 'Arapça Hasta Koordinatörü',
            'due_date' => '2026-12-22',
            'priority' => 'medium',
            'is_done'  => 0,
        ),
        array(
            'title'    => 'Sophie Laurent (Paris) uçuş bileti faturasının 5448/10962 Hasta Yol Desteği teşvik sistemine girişi',
            'assignee' => 'Turquality & Teşvik Uzmanı',
            'due_date' => '2026-12-16',
            'priority' => 'medium',
            'is_done'  => 1,
        ),
        array(
            'title'    => 'Flead / Meta Avrupa Kampanyası (Almanya & İngiltere) aylık reklam harcama teşvik raporu',
            'assignee' => 'Dijital Pazarlama & CRM Ekibi',
            'due_date' => '2026-12-25',
            'priority' => 'low',
            'is_done'  => 0,
        ),
    );
    foreach ( $tasks as $t ) {
        $wpdb->insert( $tt, $t );
    }
}

function phd_crm_seed_initial_data() {
    global $wpdb;
    $tp = $wpdb->prefix . 'phd_crm_patients';
    $tn = $wpdb->prefix . 'phd_crm_notes';

    $patients = array(
        array(
            'patient_code'        => 'PHD-CRM-1041',
            'full_name'           => 'Klaus Weber',
            'country'             => 'Almanya (Frankfurt)',
            'phone'               => '+49 151 4820 9912',
            'email'               => 'k.weber@example.de',
            'treatment'           => 'Robotik Total Diz Protezi (MAKOplasty)',
            'doctor'              => 'Prof. Dr. Selim Karahan',
            'stage'               => 'surgery',
            'surgery_date'        => '2026-12-18',
            'flight_code'         => 'TK1588 FRA → IST (14:20)',
            'hotel_name'          => 'Fairmont Quasar Şişli (5★ VIP)',
            'transfer_status'     => 'VIP Mercedes Vito Planlandı',
            'package_eur'         => 8400.00,
            'paid_eur'            => 8400.00,
            'payment_status'      => 'paid',
            'referral_source'     => 'Munich Health Partner (Referans)',
            'turquality_eligible' => 1,
            'clinical_notes'      => 'Sağ diz Evre 4 gonartroz. 3B BT taraması tamamlandı, implant ölçüsü doğrulandı.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1042',
            'full_name'           => 'James Whitaker',
            'country'             => 'İngiltere (Londra)',
            'phone'               => '+44 7700 900412',
            'email'               => 'j.whitaker@example.co.uk',
            'treatment'           => '4K Artroskopik Ön Çapraz Bağ (ACL) + Menisküs',
            'doctor'              => 'Doç. Dr. Elif Soylu',
            'stage'               => 'travel',
            'surgery_date'        => '2026-12-21',
            'flight_code'         => 'BA676 LHR → IST (16:05)',
            'hotel_name'          => 'Hilton İstanbul Bomonti (5★)',
            'transfer_status'     => 'IST Havalimanı Karşılama Onaylı',
            'package_eur'         => 5200.00,
            'paid_eur'            => 2000.00,
            'payment_status'      => 'deposit',
            'referral_source'     => 'Google Ads UK (Reklam Teşvikli)',
            'turquality_eligible' => 1,
            'clinical_notes'      => '3 Tesla diz MR incelendi. ACL tam kat rüptür + medial menisküs arka boynuz dikişi planlandı.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1043',
            'full_name'           => 'Fatima Al-Mansoor',
            'country'             => 'BAE (Dubai)',
            'phone'               => '+971 50 612 8840',
            'email'               => 'f.mansoor@example.ae',
            'treatment'           => '3B Navigasyonlu Skolyoz ve Omurga Cerrahisi',
            'doctor'              => 'Op. Dr. Murat Demirtaş',
            'stage'               => 'proposal',
            'surgery_date'        => '2026-12-27',
            'flight_code'         => 'EK123 DXB → IST (Bekleniyor)',
            'hotel_name'          => 'Ritz-Carlton İstanbul (VIP Süit)',
            'transfer_status'     => 'Uçuş Bileti Bekleniyor',
            'package_eur'         => 14500.00,
            'paid_eur'            => 3500.00,
            'payment_status'      => 'deposit',
            'referral_source'     => 'Dubai MedTour Referans Acentesi',
            'turquality_eligible' => 1,
            'clinical_notes'      => '46 derece torakolomber skolyoz. O-Arm 3B nöronavigasyon + nöromonitörizasyon paketi sunuldu.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1044',
            'full_name'           => 'Sophie Laurent',
            'country'             => 'Fransa (Paris)',
            'phone'               => '+33 6 42 88 19 05',
            'email'               => 's.laurent@example.fr',
            'treatment'           => 'Robotik Total Kalça Protezi + AlterG Rehabilitasyon',
            'doctor'              => 'Prof. Dr. Selim Karahan',
            'stage'               => 'completed',
            'surgery_date'        => '2026-12-06',
            'flight_code'         => 'TK1827 IST → CDG (Dönüş Yapıldı)',
            'hotel_name'          => 'PHD VIP Süit + Marriott Şişli',
            'transfer_status'     => 'Taburcu VIP Transfer Tamamlandı',
            'package_eur'         => 9100.00,
            'paid_eur'            => 9100.00,
            'payment_status'      => 'paid',
            'referral_source'     => 'Eski Hasta Referansı (Jean Moreau)',
            'turquality_eligible' => 1,
            'clinical_notes'      => 'Operasyon sonrası 24. saatte yürütüldü. Fit-to-Fly uçuş onayı ve uluslararası implant pasaportu teslim edildi.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1045',
            'full_name'           => 'Hendrik Van Dijk',
            'country'             => 'Hollanda (Amsterdam)',
            'phone'               => '+31 6 2910 4481',
            'email'               => 'h.vandijk@example.nl',
            'treatment'           => 'El Bileği Mikrocerrahi & Sinir Rekonstrüksiyonu',
            'doctor'              => 'Op. Dr. Zeynep Aksoy',
            'stage'               => 'lead',
            'surgery_date'        => '2027-01-05',
            'flight_code'         => 'KL1613 AMS → IST (Planlanıyor)',
            'hotel_name'          => 'Dedeman Bostancı / Şişli',
            'transfer_status'     => 'Ön Değerlendirme Aşamasında',
            'package_eur'         => 4300.00,
            'paid_eur'            => 0.00,
            'payment_status'      => 'pending',
            'referral_source'     => 'rightchoiceturkiye.com Online Form',
            'turquality_eligible' => 1,
            'clinical_notes'      => 'EMG raporu ve el bileği MR görüntüleri yüklendi. Op. Dr. Zeynep Aksoy online video görüşme yapacak.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1046',
            'full_name'           => 'Elena Petrova',
            'country'             => 'Bulgaristan (Sofya)',
            'phone'               => '+359 88 741 2903',
            'email'               => 'e.petrova@example.bg',
            'treatment'           => 'Unikondiler (Yarım) Robotik Diz Protezi',
            'doctor'              => 'Prof. Dr. Selim Karahan',
            'stage'               => 'travel',
            'surgery_date'        => '2026-12-23',
            'flight_code'         => 'TK1028 SOF → IST (11:10)',
            'hotel_name'          => 'Radisson Blu Şişli (5★)',
            'transfer_status'     => 'VIP Transfer Onaylandı',
            'package_eur'         => 6800.00,
            'paid_eur'            => 6800.00,
            'payment_status'      => 'paid',
            'referral_source'     => 'Balkan Medikal Acente Referansı',
            'turquality_eligible' => 1,
            'clinical_notes'      => 'Medial kompartman artrozu. Bağ koruyucu yarım diz protezi ile 5 günde taburculuk planı.',
        ),
        array(
            'patient_code'        => 'PHD-CRM-1047',
            'full_name'           => 'Marco Rossi',
            'country'             => 'İtalya (Milano)',
            'phone'               => '+39 347 812 6604',
            'email'               => 'm.rossi@example.it',
            'treatment'           => 'Omuz Rotator Manşet 4K Artroskopi + PRP',
            'doctor'              => 'Doç. Dr. Elif Soylu',
            'stage'               => 'lead',
            'surgery_date'        => '2027-01-09',
            'flight_code'         => 'TK1874 MXP → IST (Planlanıyor)',
            'hotel_name'          => 'Teklif Aşamasında',
            'transfer_status'     => 'Teklif Bekleniyor',
            'package_eur'         => 4600.00,
            'paid_eur'            => 0.00,
            'payment_status'      => 'pending',
            'referral_source'     => 'Flead / Meta Sağlık Turizmi Kampanyası',
            'turquality_eligible' => 1,
            'clinical_notes'      => 'Supraspinatus tam kat yırtık. İngilizce tedavi teklifi WhatsApp üzerinden iletildi.',
        ),
    );

    foreach ( $patients as $idx => $p ) {
        $wpdb->insert( $tp, $p );
        $pid = $wpdb->insert_id;

        $wpdb->insert( $tn, array(
            'patient_id' => $pid,
            'channel'    => 'Hasta Mesajı',
            'author'     => $p['full_name'],
            'note_text'  => 'Hello PHD Teknoloji team, I have sent my latest MRI / X-Ray scans for orthopedic review. Could you share the treatment plan?',
        ) );
        $wpdb->insert( $tn, array(
            'patient_id' => $pid,
            'channel'    => 'WhatsApp',
            'author'     => 'Uluslararası Hasta Koordinatörü',
            'note_text'  => $p['full_name'] . ' MR/Röntgen dosyaları teslim alındı, ' . $p['doctor'] . ' konsey değerlendirmesi ve VIP paket teklifi iletildi.',
        ) );
    }
}
