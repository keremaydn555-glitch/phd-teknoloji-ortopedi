<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function phd_ortho_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );

    register_nav_menus( array(
        'primary' => 'Primary Navigation Menu',
    ) );
}
add_action( 'after_setup_theme', 'phd_ortho_setup' );

function phd_ortho_scripts() {
    wp_enqueue_style( 'phd-ortho-style', get_stylesheet_uri(), array(), '1.0.2' );
}
add_action( 'wp_enqueue_scripts', 'phd_ortho_scripts' );

function phd_ortho_lang() {
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language( 'slug' );
        if ( $lang ) {
            return $lang;
        }
    }
    return 'tr';
}

function phd_ortho_favicon() {
    echo '<link rel="icon" type="image/png" href="' . esc_url( home_url( '/wp-content/uploads/phd/phd-favicon.png' ) ) . '">' . "\n";
}
add_action( 'wp_head', 'phd_ortho_favicon' );

// Shortcode to dynamically render latest orthopedic blog posts with their real WP Categories & Tags
function phd_articles_grid_shortcode( $atts ) {
    $lang = phd_ortho_lang();
    $args = array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 6,
    );
    if ( function_exists( 'pll_current_language' ) ) {
        $args['lang'] = $lang;
    }

    $q = new WP_Query( $args );
    if ( ! $q->have_posts() ) {
        return '<p>' . ( $lang === 'en' ? 'No articles published yet.' : 'Henüz makale eklenmemiştir.' ) . '</p>';
    }

    ob_start();
    echo '<div class="phd-grid-2">';
    while ( $q->have_posts() ) {
        $q->the_post();
        $thumb = get_the_post_thumbnail_url( get_the_ID(), 'large' );
        if ( ! $thumb ) {
            $thumb = home_url( '/wp-content/uploads/phd/robotic-ortho-surgery.jpg' );
        }
        $cats = get_the_category();
        $tags = get_the_tags();
        ?>
        <article class="phd-card">
            <a href="<?php the_permalink(); ?>">
                <img class="phd-card-img" src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" style="height:250px;">
            </a>
            <div class="phd-card-body">
                <div class="phd-tax-row">
                    <strong><?php echo $lang === 'en' ? 'Category:' : 'Kategorisi:'; ?></strong>
                    <?php if ( $cats ) : foreach ( $cats as $c ) : ?>
                        <span class="phd-cat-badge"><?php echo esc_html( $c->name ); ?></span>
                    <?php endforeach; endif; ?>
                </div>
                <h3><a href="<?php the_permalink(); ?>" style="color:var(--phd-navy-dark);"><?php the_title(); ?></a></h3>
                <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26 ) ); ?></p>
                <?php if ( $tags ) : ?>
                    <div class="phd-tax-row" style="margin-top:auto;padding-top:10px;border-top:1px solid var(--phd-border);">
                        <strong><?php echo $lang === 'en' ? 'Tags:' : 'Etiketler:'; ?></strong>
                        <?php foreach ( $tags as $t ) : ?>
                            <span class="phd-tag-badge">#<?php echo esc_html( $t->name ); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div style="margin-top:16px;">
                    <a class="phd-btn phd-btn-light" href="<?php the_permalink(); ?>">
                        <?php echo $lang === 'en' ? 'Read Full Article →' : 'Makalenin Tamamını Oku →'; ?>
                    </a>
                </div>
            </div>
        </article>
        <?php
    }
    echo '</div>';
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode( 'phd_articles_grid', 'phd_articles_grid_shortcode' );

// Google Map Shortcode (prevents wp_kses from ever stripping the iframe on page edits)
function phd_google_map_shortcode() {
    return '<div class="phd-map-box"><iframe title="PHD Teknoloji Google Map - Sisli Istanbul" src="https://maps.google.com/maps?q=Halaskargazi%20Cd.%20No%3A142%2C%20%C5%9Ei%C5%9Fli%20%C4%B0stanbul&amp;t=&amp;z=15&amp;ie=UTF8&amp;iwloc=&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
}
add_shortcode( 'phd_google_map', 'phd_google_map_shortcode' );

// Promo Video Shortcode (prevents wp_kses from stripping <source> or src attribute)
function phd_promo_video_shortcode( $atts ) {
    $a = shortcode_atts( array(
        'poster' => '/wp-content/uploads/phd/robotic-ortho-surgery.jpg',
    ), $atts );
    $vurl = '/wp-content/uploads/phd/phd-orthopedics-promo.mp4?v=3';
    return '<div class="phd-video-frame">'
        . '<video controls playsinline preload="metadata" poster="' . esc_attr( $a['poster'] ) . '" src="' . esc_attr( $vurl ) . '" style="width:100%;aspect-ratio:16/9;background:#071e3d;display:block;">'
        . '<source src="' . esc_attr( $vurl ) . '" type="video/mp4">'
        . '</video>'
        . '</div>';
}
add_shortcode( 'phd_promo_video', 'phd_promo_video_shortcode' );

// Disable autop mangling inside structured page HTML while keeping shortcodes working
remove_filter( 'the_content', 'wpautop' );
add_filter( 'the_content', function( $content ) {
    if ( is_singular( 'post' ) && strpos( $content, 'phd-raw-html' ) === false ) {
        return wpautop( $content );
    }
    return do_shortcode( $content );
}, 9 );
