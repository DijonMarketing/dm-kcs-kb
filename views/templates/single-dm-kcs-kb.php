<?php
/**
 * Custom template for displaying a single KCS Article.
 * Supports both Classic Themes (get_header/get_footer) and Modern Block Themes (Twenty Twenty-Five).
 */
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

$dm_kcs_kb_options = get_option( 'dm_kcs_kb_options', array() );

$dm_kcs_kb_labels = array(
    'issue'       => ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' ),
    'environment' => ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' ),
    'cause'       => ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' ),
    'resolution'  => ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' ),
);

while ( have_posts() ) :
    the_post();

    $dm_kcs_kb_article_id  = get_the_ID();
    $dm_kcs_kb_issue       = do_shortcode( trim( (string) get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_issue', true ) ) );
    $dm_kcs_kb_environment = do_shortcode( trim( (string) get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_environment', true ) ) );
    $dm_kcs_kb_cause       = do_shortcode( trim( (string) get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_cause', true ) ) );
    $dm_kcs_kb_resolution  = do_shortcode( trim( (string) get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_resolution', true ) ) );
    $dm_kcs_kb_categories  = get_the_terms( $dm_kcs_kb_article_id, 'dm-kcs-kb-categories' );
    ?>

    <main id="main" class="site-main kcs-main-wrapper" role="main">
        <div class="kcs-container">
            <div class="kcs-main-column">
                
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'kcs-article-card' ); ?>>
                    
                    <header class="kcs-card-header">
                        <div class="kcs-header-top-row" style="margin-bottom: 12px;">
                            <?php if ( current_user_can( 'edit_post', $dm_kcs_kb_article_id ) ) : ?>
                                <a href="<?php echo esc_url( add_query_arg( 'post', $dm_kcs_kb_article_id, home_url( '/edit-article/' ) ) ); ?>" class="kcs-edit-button" style="float: right; margin: 2px 0 8px 14px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 9999px; background-color: var(--md-sys-color-primary-container, #d5e3ff); color: var(--md-sys-color-on-primary-container, #001b3d); font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    <?php esc_html_e( 'Edit Article', 'dm-kcs-kb' ); ?>
                                </a>
                            <?php endif; ?>

                            <h1 class="kcs-title" style="margin: 0;"><?php the_title(); ?></h1>
                            <div style="clear: both;"></div>
                        </div>
                        
                        <?php
                        $dm_kcs_kb_show_creation_date = ! empty( $dm_kcs_kb_options['dm_kcs_kb_display_creation_date'] );
                        $dm_kcs_kb_show_author        = ! empty( $dm_kcs_kb_options['dm_kcs_kb_display_author'] );
                        $dm_kcs_kb_show_edit_date     = ! empty( $dm_kcs_kb_options['dm_kcs_kb_display_last_edit_date'] );
                        $dm_kcs_kb_show_editor        = ! empty( $dm_kcs_kb_options['dm_kcs_kb_display_last_editor'] );
                        ?>
                        <div class="kcs-metadata">
                            <?php
                            $dm_kcs_kb_meta_parts = array();
                            $dm_kcs_kb_perm_url   = add_query_arg( 'p', $dm_kcs_kb_article_id, home_url( '/' ) );

                            $dm_kcs_kb_meta_parts[] = sprintf(
                                '<span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="%1$s" data-kcs-copied-label="%2$s" title="%3$s"><strong>%4$s:</strong> %1$s</span>' .
                                '<span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="%5$s" data-kcs-copied-label="%6$s" title="%7$s" aria-label="%7$s">&#128279;</span>',
                                esc_attr( $dm_kcs_kb_article_id ),
                                esc_attr__( 'ID Copied!', 'dm-kcs-kb' ),
                                esc_attr__( 'Click to copy Article ID', 'dm-kcs-kb' ),
                                esc_html__( 'Article ID', 'dm-kcs-kb' ),
                                esc_url( $dm_kcs_kb_perm_url ),
                                esc_attr__( 'Link Copied!', 'dm-kcs-kb' ),
                                esc_attr__( 'Copy permanent slug-proof link', 'dm-kcs-kb' )
                            );

                            $dm_kcs_kb_creation_date   = $dm_kcs_kb_show_creation_date ? trim( (string) get_the_date() ) : '';
                            $dm_kcs_kb_creation_author = $dm_kcs_kb_show_author ? trim( (string) get_the_author() ) : '';
                            if ( $dm_kcs_kb_creation_date !== '' || $dm_kcs_kb_creation_author !== '' ) {
                                $dm_kcs_kb_creation = esc_html__( 'Created', 'dm-kcs-kb' );
                                if ( $dm_kcs_kb_creation_date !== '' ) {
                                    $dm_kcs_kb_creation .= ' ' . esc_html__( 'on', 'dm-kcs-kb' ) . ' ' . esc_html( $dm_kcs_kb_creation_date );
                                }
                                if ( $dm_kcs_kb_creation_author !== '' ) {
                                    $dm_kcs_kb_creation .= ' ' . esc_html__( 'by', 'dm-kcs-kb' ) . ' ' . esc_html( $dm_kcs_kb_creation_author );
                                }
                                $dm_kcs_kb_meta_parts[] = $dm_kcs_kb_creation;
                            }

                            $dm_kcs_kb_modified_date   = $dm_kcs_kb_show_edit_date ? trim( (string) get_the_modified_date() ) : '';
                            $dm_kcs_kb_modified_author = '';
                            if ( $dm_kcs_kb_show_editor ) {
                                $dm_kcs_kb_last_id = get_post_meta( $dm_kcs_kb_article_id, '_edit_last', true );
                                if ( $dm_kcs_kb_last_id ) {
                                    $dm_kcs_kb_last_user = get_userdata( $dm_kcs_kb_last_id );
                                    if ( $dm_kcs_kb_last_user && ! empty( $dm_kcs_kb_last_user->display_name ) ) {
                                        $dm_kcs_kb_modified_author = trim( (string) $dm_kcs_kb_last_user->display_name );
                                    }
                                }
                                if ( $dm_kcs_kb_modified_author === '' ) {
                                    $dm_kcs_kb_modified_author = trim( (string) get_the_modified_author() );
                                }
                            }

                            if ( $dm_kcs_kb_modified_date !== '' || $dm_kcs_kb_modified_author !== '' ) {
                                $dm_kcs_kb_edit = esc_html__( 'Last edited', 'dm-kcs-kb' );
                                if ( $dm_kcs_kb_modified_date !== '' ) {
                                    $dm_kcs_kb_edit .= ' ' . esc_html__( 'on', 'dm-kcs-kb' ) . ' ' . esc_html( $dm_kcs_kb_modified_date );
                                }
                                if ( $dm_kcs_kb_modified_author !== '' ) {
                                    $dm_kcs_kb_edit .= ' ' . esc_html__( 'by', 'dm-kcs-kb' ) . ' ' . esc_html( $dm_kcs_kb_modified_author );
                                }
                                $dm_kcs_kb_meta_parts[] = $dm_kcs_kb_edit;
                            }

                            echo wp_kses_post( implode( ' &bull; ', $dm_kcs_kb_meta_parts ) );
                            ?>
                        </div>
                    </header>

                    <div class="kcs-card-content">
                        
                        <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_required'] ) || $dm_kcs_kb_issue !== '' ) : ?>
                        <section class="kcs-section kcs-issue">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $dm_kcs_kb_labels['issue'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo wp_kses_post( $dm_kcs_kb_issue ); ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_required'] ) || $dm_kcs_kb_environment !== '' ) : ?>
                        <section class="kcs-section kcs-environment">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $dm_kcs_kb_labels['environment'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo wp_kses_post( $dm_kcs_kb_environment ); ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_required'] ) || $dm_kcs_kb_cause !== '' ) : ?>
                        <section class="kcs-section kcs-cause">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $dm_kcs_kb_labels['cause'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo wp_kses_post( $dm_kcs_kb_cause ); ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_required'] ) || $dm_kcs_kb_resolution !== '' ) : ?>
                        <section class="kcs-section kcs-resolution">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $dm_kcs_kb_labels['resolution'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo wp_kses_post( $dm_kcs_kb_resolution ); ?></div>
                        </section>
                        <?php endif; ?>
                        
                    </div>

                    <footer class="kcs-card-footer">
                        <?php
                        if ( ! empty( $dm_kcs_kb_categories ) && ! is_wp_error( $dm_kcs_kb_categories ) ) {
                            echo '<div class="kcs-chips-container">';
                            foreach ( $dm_kcs_kb_categories as $dm_kcs_kb_category ) {
                                $dm_kcs_kb_category_link = get_term_link( $dm_kcs_kb_category );
                                if ( ! is_wp_error( $dm_kcs_kb_category_link ) ) {
                                    printf(
                                        '<a href="%1$s" class="kcs-chip kcs-chip-link"><span class="kcs-chip-text">%2$s</span></a>',
                                        esc_url( $dm_kcs_kb_category_link ),
                                        esc_html( $dm_kcs_kb_category->name )
                                    );
                                }
                            }
                            echo '</div>';
                        }
                        ?>
                    </footer>

                </article>
            </div>
            
            <aside class="kcs-sidebar">
                <?php
                if ( is_active_sidebar( 'kcs-sidebar' ) ) {
                    dynamic_sidebar( 'kcs-sidebar' );
                }
                ?>
            </aside>
        </div>
    </main>

<?php
endwhile;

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