<?php
/**
 * Clean rendering view for KCS Related Articles Widget.
 * The $articles WP_Query and $image toggle are securely passed from the Widget Class.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( isset( $articles ) && $articles->have_posts() ) :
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
        ?>
    </ul>
    <?php
endif;
?>

<div class="dm-kcs-kb-widget-more" style="margin-top: 15px;">
    <a href="<?php echo esc_url( get_post_type_archive_link( 'dm-kcs-kb' ) ); ?>">
        <?php esc_html_e( 'Show More Articles', 'dm-kcs-kb' ); ?>
    </a>
</div>