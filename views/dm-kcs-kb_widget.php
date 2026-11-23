<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( isset( $articles ) && $articles instanceof WP_Query && $articles->have_posts() ) :
    ?>
    <ul class="dm-kcs-kb-widget-list">
        <?php
        while ( $articles->have_posts() ) :
            $articles->the_post();
            ?>
            <li>
                <a href="<?php the_permalink(); ?>">
                    <?php 
                    if ( ! empty( $image ) && has_post_thumbnail() ) {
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