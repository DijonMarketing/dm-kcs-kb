<?php 
$is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
$block_header   = '';
$block_footer   = '';

if ( $is_block_theme ) {
    // Pre-render block template parts BEFORE wp_head() so WordPress registers
    // all Interactivity API import maps (@wordpress/interactivity) and block styles in <head>.
    ob_start();
    block_template_part( 'header' );
    $block_header = ob_get_clean();

    ob_start();
    block_template_part( 'footer' );
    $block_footer = ob_get_clean();
    ?>
    <!doctype html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php wp_head(); ?>
    </head>
    <body <?php body_class(); ?>>
    <?php wp_body_open(); ?>
    <div class="wp-site-blocks">
        <header class="wp-block-template-part">
            <?php echo $block_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </header>
    <?php
} else {
    get_header();
}
?>

<div class="kcs-archive">
    <header class="page-header">
        <?php 
        the_archive_title( '<h1 class="page-title">', '</h1>' ); 
        ?>
    </header>

    <?php
    $options        = get_option( 'dm_kcs_kb_options', array() );
    $excerpt_length = isset( $options['dm_kcs_kb_excerpt_length'] ) ? absint( $options['dm_kcs_kb_excerpt_length'] ) : 100;
    $archive_field  = isset( $options['dm_kcs_kb_display_archive_field'] ) ? $options['dm_kcs_kb_display_archive_field'] : 'issue';

    if ( have_posts() ) :
        ?>
        <div class="kcs-archive-grid">
            <?php
            while ( have_posts() ) :
                the_post();
                
                $post_id = get_the_ID();

                $raw_content   = get_post_meta( $post_id, 'dm_kcs_kb_' . $archive_field, true );
                $clean_content = wp_strip_all_tags( $raw_content );
                
                if ( mb_strlen( $clean_content ) > $excerpt_length ) {
                    $excerpt = mb_substr( $clean_content, 0, $excerpt_length ) . '&hellip;';
                } else {
                    $excerpt = $clean_content;
                }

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
        the_posts_pagination( array(
            'mid_size'  => 2,
            'prev_text' => __( 'Previous', 'dm-kcs-kb' ),
            'next_text' => __( 'Next', 'dm-kcs-kb' ),
        ) );

    else :
        ?>
        <p><?php esc_html_e( 'No KCS articles found.', 'dm-kcs-kb' ); ?></p>
        <?php
    endif;
    ?>

</div>

<?php 
if ( $is_block_theme ) {
    ?>
        <footer class="wp-block-template-part">
            <?php echo $block_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </footer>
    </div><!-- .wp-site-blocks -->
    <?php wp_footer(); ?>
    </body>
    </html>
    <?php
} else {
    get_footer();
}
?>