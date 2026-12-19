<?php
get_header();
$lang = phd_ortho_lang();
?>
<section class="phd-page-banner">
    <div class="phd-container">
        <span class="phd-badge">Right Choice Turkiye • <?php echo $lang === 'en' ? 'Orthopedic Articles' : 'Ortopedi Makaleleri'; ?></span>
        <h1><?php single_post_title(); ?></h1>
    </div>
</section>
<section class="phd-section">
    <div class="phd-container">
        <?php echo do_shortcode( '[phd_articles_grid]' ); ?>
    </div>
</section>
<?php
get_footer();
