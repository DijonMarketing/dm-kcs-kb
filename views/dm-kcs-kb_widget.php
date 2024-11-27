<?php
    if ( is_single( 'dm-kcs-kb' ) ){
        $post_id = get_the_ID();
        $categories = get_the_terms( $post_id, 'dm-kcs-kb-categories' );

    $articles = new WP_Query(
        array(
            'post_type' => 'dm-kcs-kb',
            'posts_per_page' => $number,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'post__not_in' => array( $post_id ),
            'tax_query' => array(

                array(
                    'taxonomy' => 'dm-kcs-kb-categories',
                    'field' => 'slug',
                    'terms' => $categories
                )

            )
        )
    );

    if( $articles->have_posts() ):
        ?>
<ul>
        <?php
        while( $articles->have_posts() ):
            $articles->the_post();
?>

    <li>
        <a href="<?php the_permalink(); ?>">
            <h4>
                <?php the_title(); ?>
            </h4>
        </a>
    </li>

<?php
        endwhile;
        wp_reset_postdata();
        ?>
</ul>
        <?php
    endif;
?>
<a href="<?php echo get_post_type_archive_link( 'dm-kcs-kb' ); ?>"><?php echo esc_html_e( 'Show More Articles', 'dm-kcs-kb' ); ?></a>
<?php
}
?>