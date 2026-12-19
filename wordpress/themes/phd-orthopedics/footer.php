</main>
<?php
$lang = phd_ortho_lang();
?>
<footer class="phd-footer">
    <div class="phd-container">
        <div class="phd-footer-grid">
            <div>
                <img class="phd-footer-logo" src="<?php echo esc_url( home_url( '/wp-content/uploads/phd/phd-logo-white.png' ) ); ?>" alt="PHD Teknoloji Logo">
                <div style="margin-bottom:12px;">
                    <span class="phd-slogan-pill">Right Choice Turkiye</span>
                </div>
                <p style="font-size:0.92rem;color:#cbd5e1;margin:0;">
                    <?php echo $lang === 'en'
                        ? 'PHD Teknoloji International Orthopedic Surgery & Medical Tourism Hospital delivers robotic knee & hip arthroplasty, sports arthroscopy, and spine surgery in Istanbul with JCI standards.'
                        : 'PHD Teknoloji Uluslararası Ortopedik Cerrahi ve Sağlık Turizmi Merkezi; İstanbul’da JCI standartlarında robotik diz-kalça protezi, artroskopik spor cerrahisi ve omurga cerrahisi hizmeti sunmaktadır.'; ?>
                </p>
            </div>

            <div>
                <h4><?php echo $lang === 'en' ? 'Quick Navigation' : 'Hızlı Erişim'; ?></h4>
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'container'      => false,
                    'fallback_cb'    => false,
                ) );
                ?>
            </div>

            <div>
                <h4><?php echo $lang === 'en' ? 'Orthopedic Units' : 'Ortopedik Birimlerimiz'; ?></h4>
                <ul>
                    <?php if ( $lang === 'en' ) : ?>
                        <li>Robotic Knee &amp; Hip Replacement</li>
                        <li>Sports Medicine &amp; Arthroscopy</li>
                        <li>Spine &amp; Scoliosis Surgery</li>
                        <li>Hand &amp; Microsurgery</li>
                        <li>Robotic Orthopedic Rehabilitation</li>
                    <?php else : ?>
                        <li>Robotik Diz ve Kalça Protezi</li>
                        <li>Artroskopi ve Spor Cerrahisi</li>
                        <li>Omurga ve Skolyoz Cerrahisi</li>
                        <li>El Cerrahisi ve Mikrocerrahi</li>
                        <li>Robotik Fizik Tedavi &amp; Rehabilitasyon</li>
                    <?php endif; ?>
                </ul>
            </div>

            <div>
                <h4><?php echo $lang === 'en' ? 'Contact & Health Tourism Desk' : 'İletişim & Sağlık Turizmi Masası'; ?></h4>
                <ul>
                    <li>📍 Halaskargazi Cad. No: 142, Şişli / İstanbul</li>
                    <li>📞 <a href="tel:+908507770022">+90 (850) 777 00 22</a></li>
                    <li>✉️ <a href="mailto:info@rightchoiceturkiye.com">info@rightchoiceturkiye.com</a></li>
                    <li>🌐 <a href="https://www.rightchoiceturkiye.com">www.rightchoiceturkiye.com</a></li>
                </ul>
            </div>
        </div>

        <div class="phd-footer-bottom">
            <div>© <?php echo esc_html( date( 'Y' ) ); ?> <strong>PHD Teknoloji</strong> — <em>"Right Choice Turkiye"</em>. <?php echo $lang === 'en' ? 'All Rights Reserved.' : 'Tüm Hakları Saklıdır.'; ?></div>
            <div>www.rightchoiceturkiye.com | info@rightchoiceturkiye.com | +90 (850) 777 00 22</div>
        </div>
    </div>
</footer>

<div class="phd-lightbox" id="phdLightbox" onclick="this.classList.remove('open')">
    <div class="phd-lightbox-inner" onclick="event.stopPropagation()">
        <img id="phdLightboxImg" src="" alt="">
        <h3 id="phdLightboxTitle" style="margin:0 0 6px;"></h3>
        <p id="phdLightboxDesc" style="margin:0 0 14px;color:#cbd5e1;font-size:0.95rem;"></p>
        <button type="button" class="phd-btn phd-btn-primary" onclick="document.getElementById('phdLightbox').classList.remove('open')">
            <?php echo $lang === 'en' ? 'Close Preview' : 'Kapat'; ?>
        </button>
    </div>
</div>

<script>
document.addEventListener('click', function(e) {
    var trigger = e.target.closest('.phd-gallery-trigger');
    if (!trigger) return;
    e.preventDefault();
    document.getElementById('phdLightboxImg').src = trigger.getAttribute('data-full');
    document.getElementById('phdLightboxTitle').textContent = trigger.getAttribute('data-title') || '';
    document.getElementById('phdLightboxDesc').textContent = trigger.getAttribute('data-desc') || '';
    document.getElementById('phdLightbox').classList.add('open');
});
</script>
<?php wp_footer(); ?>
</body>
</html>
