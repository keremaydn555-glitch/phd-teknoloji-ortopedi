<?php
/**
 * Plugin Name: PHD Teknoloji Contact & Appointment Form
 * Plugin URI: https://www.rightchoiceturkiye.com
 * Description: Bilingual (TR/EN Polylang compatible) patient consultation, online doctor appointment, and contact forms for PHD Teknoloji Health Tourism Website.
 * Version: 1.1.0
 * Author: Kerem Aydin - PHD Teknoloji
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function phd_cf_render_shortcode() {
    $lang = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'tr';
    $is_en = ( $lang === 'en' );
    $submitted = false;

    if ( isset( $_POST['phd_cf_submit'] ) && isset( $_POST['phd_cf_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['phd_cf_nonce'] ) ), 'phd_cf_action' ) ) {
        $name    = sanitize_text_field( wp_unslash( $_POST['phd_name'] ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['phd_email'] ?? '' ) );
        $phone   = sanitize_text_field( wp_unslash( $_POST['phd_phone'] ?? '' ) );
        $unit    = sanitize_text_field( wp_unslash( $_POST['phd_unit'] ?? '' ) );
        $message = sanitize_textarea_field( wp_unslash( $_POST['phd_message'] ?? '' ) );

        $entries = get_option( 'phd_contact_entries', array() );
        $entries[] = array(
            'date'    => current_time( 'mysql' ),
            'name'    => $name,
            'email'   => $email,
            'phone'   => $phone,
            'unit'    => $unit,
            'message' => $message,
        );
        update_option( 'phd_contact_entries', $entries );
        if ( function_exists( 'phd_crm_push_website_lead' ) ) {
            phd_crm_push_website_lead( array(
                'name'      => $name,
                'email'     => $email,
                'phone'     => $phone,
                'treatment' => $unit,
                'notes'     => $message,
                'source'    => 'Web İletişim Formu',
            ) );
        }
        $submitted = true;
    }

    ob_start();
    if ( $submitted ) {
        echo '<div style="background:#ecfdf5;border:1.5px solid #10b981;color:#065f46;padding:16px 20px;border-radius:12px;margin-bottom:20px;font-weight:600;">';
        echo $is_en
            ? '✓ Thank you! Your orthopedic consultation request has been received. Our International Patient Desk (+90 850 777 00 22) will contact you shortly.'
            : '✓ Teşekkür ederiz! İletişim ve ücretsiz ortopedik ön değerlendirme talebiniz alınmıştır. Uluslararası Hasta Danışmanlarımız en kısa sürede sizinle iletişime geçecektir.';
        echo '</div>';
    }
    ?>
    <form method="post" action="">
        <?php wp_nonce_field( 'phd_cf_action', 'phd_cf_nonce' ); ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Full Name *' : 'Adınız Soyadınız *'; ?></label>
                <input type="text" name="phd_name" required placeholder="<?php echo $is_en ? 'John Smith' : 'Örn: Ahmet Yılmaz'; ?>">
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Phone / WhatsApp *' : 'Telefon Numaranız *'; ?></label>
                <input type="tel" name="phd_phone" required placeholder="+90 (5XX) XXX XX XX">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'E-Mail Address *' : 'E-Posta Adresiniz *'; ?></label>
                <input type="email" name="phd_email" required placeholder="info@rightchoiceturkiye.com">
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Orthopedic Treatment Unit' : 'İlgilendiğiniz Ortopedik Birim'; ?></label>
                <select name="phd_unit">
                    <?php if ( $is_en ) : ?>
                        <option>Robotic Knee &amp; Hip Replacement</option>
                        <option>Arthroscopy &amp; Sports Injuries</option>
                        <option>Spine &amp; Scoliosis Surgery</option>
                        <option>Hand Surgery &amp; Microsurgery</option>
                        <option>Orthopedic Rehabilitation</option>
                    <?php else : ?>
                        <option>Robotik Diz ve Kalça Protezi</option>
                        <option>Artroskopi ve Spor Cerrahisi</option>
                        <option>Omurga ve Skolyoz Cerrahisi</option>
                        <option>El Cerrahisi ve Mikrocerrahi</option>
                        <option>Fizik Tedavi ve Rehabilitasyon</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>
        <div style="margin-bottom:18px;">
            <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Your Message / Medical Complaint *' : 'Mesajınız ve Şikayet Özeti *'; ?></label>
            <textarea name="phd_message" rows="4" required placeholder="<?php echo $is_en ? 'Describe your orthopedic condition or MRI findings...' : 'Ortopedik şikayetinizi veya MR/Röntgen bulgularınızı kısaca yazabilirsiniz...'; ?>"></textarea>
        </div>
        <button type="submit" name="phd_cf_submit" value="1">
            <?php echo $is_en ? 'Send Consultation Request →' : 'Formu Gönder →'; ?>
        </button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode( 'phd_contact_form', 'phd_cf_render_shortcode' );

function phd_appt_render_shortcode() {
    $lang = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'tr';
    $is_en = ( $lang === 'en' );
    $booking = null;

    if ( isset( $_POST['phd_appt_submit'] ) && isset( $_POST['phd_appt_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['phd_appt_nonce'] ) ), 'phd_appt_action' ) ) {
        $code   = 'PHD-' . gmdate( 'Y' ) . '-' . wp_rand( 1000, 9999 );
        $booking = array(
            'code'       => $code,
            'created_at' => current_time( 'mysql' ),
            'name'       => sanitize_text_field( wp_unslash( $_POST['appt_name'] ?? '' ) ),
            'phone'      => sanitize_text_field( wp_unslash( $_POST['appt_phone'] ?? '' ) ),
            'email'      => sanitize_email( wp_unslash( $_POST['appt_email'] ?? '' ) ),
            'country'    => sanitize_text_field( wp_unslash( $_POST['appt_country'] ?? '' ) ),
            'unit'       => sanitize_text_field( wp_unslash( $_POST['appt_unit'] ?? '' ) ),
            'doctor'     => sanitize_text_field( wp_unslash( $_POST['appt_doctor'] ?? '' ) ),
            'date'       => sanitize_text_field( wp_unslash( $_POST['appt_date'] ?? '' ) ),
            'time'       => sanitize_text_field( wp_unslash( $_POST['appt_time'] ?? '' ) ),
            'type'       => sanitize_text_field( wp_unslash( $_POST['appt_type'] ?? '' ) ),
            'notes'      => sanitize_textarea_field( wp_unslash( $_POST['appt_notes'] ?? '' ) ),
        );
        $list = get_option( 'phd_appointments', array() );
        $list[] = $booking;
        update_option( 'phd_appointments', $list );
        if ( function_exists( 'phd_crm_push_website_lead' ) ) {
            phd_crm_push_website_lead( array(
                'code'      => $code,
                'name'      => $booking['name'],
                'email'     => $booking['email'],
                'phone'     => $booking['phone'],
                'country'   => $booking['country'],
                'treatment' => $booking['unit'],
                'doctor'    => $booking['doctor'],
                'date'      => $booking['date'],
                'notes'     => $booking['type'] . ' (' . $booking['time'] . ') — ' . $booking['notes'],
                'source'    => 'Online Randevu Sistemi',
            ) );
        }
    }

    $min_date = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
    ob_start();

    if ( $booking ) : ?>
        <div style="background:#ecfdf5;border:2px solid #059669;color:#064e3b;padding:26px;border-radius:16px;margin-bottom:26px;">
            <div style="display:inline-block;background:#059669;color:#fff;padding:4px 12px;border-radius:999px;font-size:0.8rem;font-weight:700;margin-bottom:10px;">
                <?php echo $is_en ? '✓ APPOINTMENT CONFIRMED' : '✓ RANDEVUNUZ ONAYLANDI'; ?>
            </div>
            <h3 style="margin:0 0 8px;color:#064e3b;font-size:1.4rem;">
                <?php echo $is_en ? 'Tracking Code: ' : 'Randevu Takip Kodu: '; ?>
                <span style="color:#0284c7;"><?php echo esc_html( $booking['code'] ); ?></span>
            </h3>
            <p style="margin:0 0 14px;">
                <?php echo $is_en
                    ? 'Dear ' . esc_html( $booking['name'] ) . ', your free orthopedic consultation appointment has been registered.'
                    : 'Sayın ' . esc_html( $booking['name'] ) . ', ücretsiz ortopedik ön değerlendirme randevunuz başarıyla oluşturulmuştur.'; ?>
            </p>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;background:#ffffff;padding:16px;border-radius:12px;border:1px solid #a7f3d0;font-size:0.92rem;">
                <div><strong><?php echo $is_en ? 'Department:' : 'Tıbbi Birim:'; ?></strong> <?php echo esc_html( $booking['unit'] ); ?></div>
                <div><strong><?php echo $is_en ? 'Surgeon:' : 'Seçilen Hekim:'; ?></strong> <?php echo esc_html( $booking['doctor'] ); ?></div>
                <div><strong><?php echo $is_en ? 'Date & Time:' : 'Tarih & Saat:'; ?></strong> <?php echo esc_html( $booking['date'] . ' / ' . $booking['time'] ); ?></div>
                <div><strong><?php echo $is_en ? 'Consultation Type:' : 'Görüşme Tipi:'; ?></strong> <?php echo esc_html( $booking['type'] ); ?></div>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <?php wp_nonce_field( 'phd_appt_action', 'phd_appt_nonce' ); ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Full Name *' : 'Adınız Soyadınız *'; ?></label>
                <input type="text" name="appt_name" required placeholder="<?php echo $is_en ? 'John Smith' : 'Adınız Soyadınız'; ?>">
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Phone / WhatsApp *' : 'Telefon / WhatsApp *'; ?></label>
                <input type="tel" name="appt_phone" required placeholder="+90 (5XX) XXX XX XX">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'E-Mail Address *' : 'E-Posta Adresiniz *'; ?></label>
                <input type="email" name="appt_email" required placeholder="ornek@eposta.com">
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Country / City' : 'Ülke / Şehir'; ?></label>
                <input type="text" name="appt_country" placeholder="<?php echo $is_en ? 'United Kingdom / London' : 'Türkiye / İstanbul'; ?>">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Orthopedic Unit *' : 'Ortopedik Birim Seçiniz *'; ?></label>
                <select name="appt_unit" required>
                    <?php if ( $is_en ) : ?>
                        <option>Robotic Knee &amp; Hip Replacement Unit</option>
                        <option>4K Arthroscopy &amp; Sports Surgery Unit</option>
                        <option>Spine &amp; Scoliosis Surgery Unit</option>
                        <option>Hand Microsurgery &amp; Pediatric Ortho</option>
                        <option>Robotic Physical Therapy &amp; Rehab</option>
                    <?php else : ?>
                        <option>Robotik Diz ve Kalça Protezi Birimi</option>
                        <option>4K Artroskopi ve Spor Cerrahisi Birimi</option>
                        <option>Omurga ve Skolyoz Cerrahisi Birimi</option>
                        <option>El Mikrocerrahisi ve Pediatrik Ortopedi</option>
                        <option>Robotik Fizik Tedavi ve Rehabilitasyon</option>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Select Doctor *' : 'Doktor Seçiniz *'; ?></label>
                <select name="appt_doctor" required>
                    <option>Prof. Dr. Selim Karahan</option>
                    <option>Doç. Dr. Elif Soylu</option>
                    <option>Op. Dr. Murat Demirtaş</option>
                    <option>Op. Dr. Zeynep Aksoy</option>
                </select>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:14px;">
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Preferred Date *' : 'Randevu Tarihi *'; ?></label>
                <input type="date" name="appt_date" required min="<?php echo esc_attr( $min_date ); ?>" value="<?php echo esc_attr( $min_date ); ?>" style="width:100%;padding:12px 15px;border:1.5px solid #cbd5e1;border-radius:10px;margin-top:6px;background:#f8fafc;font-family:inherit;">
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Time Slot *' : 'Saat Aralığı *'; ?></label>
                <select name="appt_time" required>
                    <option>09:30 - 10:30</option>
                    <option>11:00 - 12:00</option>
                    <option>14:00 - 15:00</option>
                    <option>16:00 - 17:00</option>
                </select>
            </div>
            <div>
                <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Appointment Mode' : 'Görüşme Şekli'; ?></label>
                <select name="appt_type">
                    <?php if ( $is_en ) : ?>
                        <option>Online Video Consultation (Free)</option>
                        <option>In-Person Hospital Exam (Istanbul)</option>
                    <?php else : ?>
                        <option>Ücretsiz Online Görüntülü Ön Görüşme</option>
                        <option>Hastanede Yüz Yüze Muayene (İstanbul)</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="font-weight:600;font-size:0.9rem;"><?php echo $is_en ? 'Complaint / MRI & X-Ray Notes' : 'Şikayetiniz veya MR / Röntgen Notunuz'; ?></label>
            <textarea name="appt_notes" rows="3" placeholder="<?php echo $is_en ? 'Briefly describe joint pain, sport injury, or surgical history...' : 'Diz, kalça, omuz veya omurga şikayetinizi kısaca belirtebilirsiniz...'; ?>"></textarea>
        </div>

        <button type="submit" name="phd_appt_submit" value="1" style="width:100%;font-size:1.05rem;padding:15px;">
            <?php echo $is_en ? '✓ Confirm Free Appointment →' : '✓ Ücretsiz Randevuyu Oluştur →'; ?>
        </button>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode( 'phd_appointment_form', 'phd_appt_render_shortcode' );
