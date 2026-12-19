<?php
get_header();
$lang = phd_ortho_lang();
$articles_url = ( $lang === 'en' ) ? home_url( '/en/articles/' ) : home_url( '/makaleler/' );

if ( have_posts() ) :
    while ( have_posts() ) :
        the_post();
        $cats  = get_the_category();
        $tags  = get_the_tags();
        $thumb = get_the_post_thumbnail_url( get_the_ID(), 'full' );
        ?>
        <section class="phd-page-banner">
            <div class="phd-container">
                <span class="phd-badge">PHD Teknoloji • Right Choice Turkiye</span>
                <h1><?php the_title(); ?></h1>
                <p>
                    <?php echo esc_html( get_the_date() ); ?> •
                    <?php echo $lang === 'en' ? 'PHD Teknoloji Orthopedic Surgery Board' : 'PHD Teknoloji Ortopedi ve Travmatoloji Bilim Kurulu'; ?>
                </p>
            </div>
        </section>

        <section class="phd-section">
            <div class="phd-container">
                <article class="phd-article-shell">
                    <div class="phd-tax-row" style="margin-bottom:18px;">
                        <strong><?php echo $lang === 'en' ? 'Category:' : 'Kategorisi:'; ?></strong>
                        <?php if ( $cats ) : foreach ( $cats as $c ) : ?>
                            <span class="phd-cat-badge"><?php echo esc_html( $c->name ); ?></span>
                        <?php endforeach; endif; ?>
                    </div>

                    <?php if ( $thumb ) : ?>
                        <img src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" style="width:100%;height:390px;object-fit:cover;border-radius:16px;margin-bottom:26px;">
                    <?php endif; ?>

                    <div class="phd-article-content">
                        <?php the_content(); ?>
                    </div>

                    <?php if ( $tags ) : ?>
                        <div class="phd-tax-row" style="margin-top:28px;padding-top:18px;border-top:1px solid var(--phd-border);">
                            <strong><?php echo $lang === 'en' ? 'Tags:' : 'Etiketler:'; ?></strong>
                            <?php foreach ( $tags as $t ) : ?>
                                <span class="phd-tag-badge">#<?php echo esc_html( $t->name ); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top:28px;">
                        <a class="phd-btn phd-btn-light" href="<?php echo esc_url( $articles_url ); ?>">
                            ← <?php echo $lang === 'en' ? 'Back to All Articles' : 'Tüm Makalelere Dön'; ?>
                        </a>
                    </div>
                </article>
            </div>
        </section>
        <?php
    endwhile;
endif;
get_footer();
