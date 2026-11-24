<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$dm_kcs_kb_is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
$dm_kcs_kb_block_header   = '';
$dm_kcs_kb_block_footer   = '';

if ( $dm_kcs_kb_is_block_theme ) {
    ob_start();
    block_template_part( 'header' );
    $dm_kcs_kb_block_header = ob_get_clean();

    ob_start();
    block_template_part( 'footer' );
    $dm_kcs_kb_block_footer = ob_get_clean();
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
            <?php echo $dm_kcs_kb_block_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </header>
    <?php
} else {
    get_header();
}
?>

<div class="kcs-archive">
    <?php
    $dm_kcs_kb_submit_page = get_page_by_path( 'submit-article' );
    $dm_kcs_kb_submit_url  = $dm_kcs_kb_submit_page ? get_permalink( $dm_kcs_kb_submit_page->ID ) : home_url( '/submit-article/' );
    ?>
    <header class="page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <h1 class="page-title" style="margin: 0;"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
        <?php if ( current_user_can( 'edit_articles' ) ) : ?>
            <a href="<?php echo esc_url( $dm_kcs_kb_submit_url ); ?>" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 9999px; background-color: #1a73e8; color: #ffffff; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap;">
                <span aria-hidden="true">+</span> <?php esc_html_e( 'New Article', 'dm-kcs-kb' ); ?>
            </a>
        <?php endif; ?>
    </header>

    <?php
    $dm_kcs_kb_options        = get_option( 'dm_kcs_kb_options', array() );
    $dm_kcs_kb_excerpt_length = isset( $dm_kcs_kb_options['dm_kcs_kb_excerpt_length'] ) ? absint( $dm_kcs_kb_options['dm_kcs_kb_excerpt_length'] ) : 100;
    $dm_kcs_kb_archive_field  = isset( $dm_kcs_kb_options['dm_kcs_kb_display_archive_field'] ) ? $dm_kcs_kb_options['dm_kcs_kb_display_archive_field'] : 'issue';

    if ( have_posts() ) :
        ?>
        <div class="kcs-archive-grid">
            <?php
            while ( have_posts() ) :
                the_post();

                $dm_kcs_kb_article_id    = get_the_ID();
                $dm_kcs_kb_raw_content   = get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_' . $dm_kcs_kb_archive_field, true );
                $dm_kcs_kb_clean_content = wp_strip_all_tags( $dm_kcs_kb_raw_content );

                if ( mb_strlen( $dm_kcs_kb_clean_content ) > $dm_kcs_kb_excerpt_length ) {
                    $dm_kcs_kb_excerpt = mb_substr( $dm_kcs_kb_clean_content, 0, $dm_kcs_kb_excerpt_length ) . '&hellip;';
                } else {
                    $dm_kcs_kb_excerpt = $dm_kcs_kb_clean_content;
                }

                $dm_kcs_kb_categories = get_the_terms( $dm_kcs_kb_article_id, 'dm-kcs-kb-categories' );
                ?>

                <section id="post-<?php the_ID(); ?>" <?php post_class( 'kcs-archive-item' ); ?>>
                    <div class="kcs-archive-card">
                        <div class="kcs-archive-text">
                            <h3>
                                <a href="<?php the_permalink(); ?>" style="text-decoration: none; color: inherit;"><?php the_title(); ?></a>
                            </h3>

                            <?php $dm_kcs_kb_perm_url = add_query_arg( 'p', $dm_kcs_kb_article_id, home_url( '/' ) ); ?>
                            <div class="entry-meta" style="font-size: 11px; opacity: 0.75; font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 8px;">
                                <span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="<?php echo esc_attr( $dm_kcs_kb_article_id ); ?>" data-kcs-copied-label="<?php esc_attr_e( 'ID Copied!', 'dm-kcs-kb' ); ?>" title="<?php esc_attr_e( 'Click to copy Article ID', 'dm-kcs-kb' ); ?>">
                                    <?php
                                    printf(
                                        /* translators: %s is the post ID */
                                        esc_html__( 'Article ID: %s', 'dm-kcs-kb' ),
                                        esc_html( $dm_kcs_kb_article_id )
                                    );
                                    ?>
                                </span>
                                <span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="<?php echo esc_url( $dm_kcs_kb_perm_url ); ?>" data-kcs-copied-label="<?php esc_attr_e( 'Link Copied!', 'dm-kcs-kb' ); ?>" title="<?php esc_attr_e( 'Copy permanent slug-proof link', 'dm-kcs-kb' ); ?>" aria-label="<?php esc_attr_e( 'Copy permanent slug-proof link', 'dm-kcs-kb' ); ?>">&#128279;</span>
                            </div>

                            <?php if ( ! empty( $dm_kcs_kb_excerpt ) ) : ?>
                                <p class="kcs-excerpt"><?php echo esc_html( $dm_kcs_kb_excerpt ); ?></p>
                            <?php endif; ?>

                            <?php
                            if ( ! empty( $dm_kcs_kb_categories ) && ! is_wp_error( $dm_kcs_kb_categories ) ) {
                                echo '<div class="kcs-categories-wrapper">';
                                foreach ( $dm_kcs_kb_categories as $dm_kcs_kb_category ) {
                                    ?>
                                    <span class="kcs-chip">
                                        <span class="kcs-chip-text"><?php echo esc_html( $dm_kcs_kb_category->name ); ?></span>
                                    </span>
                                    <?php
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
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
if ( $dm_kcs_kb_is_block_theme ) {
    ?>
        <footer class="wp-block-template-part">
            <?php echo $dm_kcs_kb_block_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </footer>
    </div><!-- .wp-site-blocks -->
    <?php wp_footer(); ?>
    </body>
    </html>
    <?php
} else {
    get_footer();
}