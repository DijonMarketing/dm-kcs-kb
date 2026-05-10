<?php 
// Load the theme's header
get_header(); 
?>

<div class="kcs-archive">
    <header class="page-header">
        <?php 
        // Display the archive title dynamically
        the_archive_title( '<h1 class="page-title">', '</h1>' ); 
        ?>
    </header>

    <?php
    // Fetch options once outside the loop for better performance
    $options        = get_option( 'dm_kcs_kb_options', array() );
    $excerpt_length = isset( $options['dm_kcs_kb_excerpt_length'] ) ? absint( $options['dm_kcs_kb_excerpt_length'] ) : 100;
    $archive_field  = isset( $options['dm_kcs_kb_display_archive_field'] ) ? $options['dm_kcs_kb_display_archive_field'] : 'issue';

    // Use the native, pre-fetched WordPress loop instead of a custom WP_Query
    if ( have_posts() ) :
        ?>
        <div class="kcs-archive-grid">
            <?php
            while ( have_posts() ) :
                the_post();
                
                $post_id = get_the_ID();

                // Dynamically fetch the correct field to use for the excerpt based on settings
                $raw_content   = get_post_meta( $post_id, 'dm_kcs_kb_' . $archive_field, true );
                $clean_content = wp_strip_all_tags( $raw_content );
                
                // Safely truncate the text (mb_ functions are multibyte safe for international characters)
                if ( mb_strlen( $clean_content ) > $excerpt_length ) {
                    $excerpt = mb_substr( $clean_content, 0, $excerpt_length ) . '&hellip;';
                } else {
                    $excerpt = $clean_content;
                }

                // Fetch terms safely
                $categories = get_the_terms( $post_id, 'dm-kcs-kb-categories' );
                ?>

                <section id="post-<?php the_ID(); ?>" <?php post_class( 'kcs-archive-item' ); ?>>
                    <a href="<?php the_permalink(); ?>" style="text-decoration: none; color: inherit;">
                        <div class="kcs-archive-card">
                            <div class="kcs-archive-text">
                                <h3><?php the_title(); ?></h3>

                                <?php if ( ! empty( $excerpt ) ) : ?>
                                    <p class="kcs-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                                <?php endif; ?>

                                <?php
                                // Safely check if categories exist before looping
                                if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                                    echo '<div class="kcs-categories-wrapper">';
                                    foreach ( $categories as $category ) {
                                        ?>
                                        <span class="kcs-chip">
                                            <span class="kcs-chip-text"><?php echo esc_html( $category->name ); ?></span>
                                        </span>
                                        <?php
                                    }
                                    echo '</div>';
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                </section>

                <?php
            endwhile;
            ?>
        </div>
        
        <?php 
        // Add native WordPress pagination (Previous/Next pages)
        the_posts_pagination( array(
            'mid_size'  => 2,
            'prev_text' => __( 'Previous', 'dm-kcs-kb' ),
            'next_text' => __( 'Next', 'dm-kcs-kb' ),
        ) );

    else :
        // Fallback if no articles are found
        ?>
        <p><?php esc_html_e( 'No KCS articles found.', 'dm-kcs-kb' ); ?></p>
        <?php
    endif;
    ?>

</div>

<?php 
// Load the theme's footer
get_footer(); 
?>