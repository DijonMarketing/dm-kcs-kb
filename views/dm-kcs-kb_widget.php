<?php
// Ensure this file is only loaded within the context of the widget class
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$post_id    = get_the_ID();
$categories = get_the_terms( $post_id, 'dm-kcs-kb-categories' );

// Prepare taxonomy query arguments safely
$tax_query = array();
if ( $categories && ! is_wp_error( $categories ) ) {
    // get_the_terms returns an array of objects. We need to extract just the IDs.
    $term_ids    = wp_list_pluck( $categories, 'term_id' );
    $tax_query[] = array(
        'taxonomy' => 'dm-kcs-kb-categories',
        'field'    => 'term_id',
        'terms'    => $term_ids
    );
}

// Build the WP_Query arguments
$query_args = array(
    'post_type'      => 'dm-kcs-kb',
    'posts_per_page' => isset( $number ) ? $number : 5, // $number is passed from the widget class
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
    'post__not_in'   => array( $post_id ),
);

// Only apply the taxonomy filter if the current post actually has categories
if ( ! empty( $tax_query ) ) {
    $query_args['tax_query'] = $tax_query;
}

$articles = new WP_Query( $query_args );

if ( $articles->have_posts() ) :
    ?>
    <ul class="dm-kcs-kb-widget-list">
        <?php
        while ( $articles->have_posts() ) :
            $articles->the_post();
            ?>
            <li>
                <a href="<?php the_permalink(); ?>">
                    <?php 
                    // Implement the $image toggle passed down from the widget settings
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
        // Always reset postdata after a custom WP_Query loop!
        wp_reset_postdata();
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