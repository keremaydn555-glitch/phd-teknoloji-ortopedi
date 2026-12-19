<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();
$lang = phd_ortho_lang();
$home_url = function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
$appt_url = ( $lang === 'en' ) ? '/en/appointment/' : '/randevu/';
?>

<div class="phd-topbar">
    <div class="phd-container phd-topbar-inner">
        <div>
            <span class="phd-slogan-pill">★ Right Choice Turkiye</span>
            <span style="margin-left:10px;">
                <?php echo $lang === 'en'
                    ? 'Ministry of Health Authorized International Orthopedic Surgery Center'
                    : 'T.C. Sağlık Bakanlığı Yetki Belgeli Uluslararası Ortopedik Cerrahi Merkezi'; ?>
            </span>
        </div>
        <div class="phd-topbar-contacts">
            <a href="<?php echo esc_url( home_url( '/crm/' ) ); ?>" style="background:rgba(16,185,129,0.2);border:1px solid rgba(16,185,129,0.45);color:#6ee7b7;padding:3px 11px;border-radius:999px;font-weight:700;">📊 <?php echo $lang === 'en' ? 'CRM Portal' : 'Sağlık CRM Paneli'; ?></a>
            <a href="tel:+908507770022">📞 +90 (850) 777 00 22</a>
            <a href="mailto:info@rightchoiceturkiye.com">✉️ info@rightchoiceturkiye.com</a>
            <a href="https://www.rightchoiceturkiye.com" target="_blank" rel="noopener">🌐 www.rightchoiceturkiye.com</a>
            <ul class="phd-lang-switcher" aria-label="Language Switcher">
                <?php
                if ( function_exists( 'pll_the_languages' ) ) {
                    pll_the_languages( array(
                        'show_flags' => 1,
                        'show_names' => 1,
                        'hide_if_empty' => 0,
                    ) );
                } else {
                    echo '<li class="current-lang"><a href="' . esc_url( home_url( '/' ) ) . '">TR Türkçe</a></li>';
                    echo '<li><a href="' . esc_url( home_url( '/en/home/' ) ) . '">EN English</a></li>';
                }
                ?>
            </ul>
        </div>
    </div>
</div>

<header class="phd-header">
    <div class="phd-container phd-header-inner">
        <a class="phd-brand" href="<?php echo esc_url( $home_url ); ?>">
            <img src="<?php echo esc_url( home_url( '/wp-content/uploads/phd/phd-logo-dark.png' ) ); ?>" alt="PHD Teknoloji - Right Choice Turkiye">
            <span class="phd-brand-sub">Right Choice Turkiye • <?php echo $lang === 'en' ? 'Orthopedic Surgery' : 'Ortopedik Cerrahi'; ?></span>
        </a>

        <button class="phd-menu-toggle" type="button" aria-label="Menu" onclick="document.getElementById('phdNavWrap').classList.toggle('open')">
            ☰
        </button>

        <div class="phd-nav-wrap" id="phdNavWrap">
            <nav aria-label="Primary Menu">
                <?php
                wp_nav_menu( array(
                    'theme_location' => 'primary',
                    'container'      => false,
                    'menu_class'     => 'phd-menu',
                    'fallback_cb'    => false,
                ) );
                ?>
            </nav>
            <a class="phd-btn phd-btn-primary" href="<?php echo esc_url( $appt_url ); ?>">
                📅 <?php echo $lang === 'en' ? 'Free Appointment' : 'Ücretsiz Randevu'; ?>
            </a>
        </div>
    </div>
</header>
<main id="main-content">
