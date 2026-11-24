<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( isset( $dm_kcs_kb_articles ) && $dm_kcs_kb_articles instanceof WP_Query && $dm_kcs_kb_articles->have_posts() ) :
    ?>
    <ul class="dm-kcs-kb-widget-list">
        <?php
        while ( $dm_kcs_kb_articles->have_posts() ) :
            $dm_kcs_kb_articles->the_post();
            ?>
            <li>
                <a href="<?php the_permalink(); ?>">
                    <?php
                    if ( ! empty( $dm_kcs_kb_image ) && has_post_thumbnail() ) {
                        echo '<div class="dm-kcs-kb-widget-thumbnail" style="margin-bottom: 5px;">';
                        the_post_thumbnail( 'thumbnail', array( 'style' => 'max-width: 100%; height: auto;' ) );
                        echo '</div>';
                    }
                    ?>
                    <h4><?php the_title(); ?></h4>
                </a>
            </li>
            <?php
        endwhile;
        wp_reset_postdata();
        ?>
    </ul>
    <?php
endif;