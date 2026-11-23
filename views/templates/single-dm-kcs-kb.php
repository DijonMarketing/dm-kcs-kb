<?php 
/**
 * Custom template for displaying a single KCS Article.
 * Supports both Classic Themes (get_header/get_footer) and Modern Block Themes (Twenty Twenty-Five).
 */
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

// Fetch options once outside the loop
$options = get_option( 'dm_kcs_kb_options', array() );

// Define labels for easier access
$labels = array(
    'issue'       => ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' ),
    'environment' => ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' ),
    'cause'       => ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' ),
    'resolution'  => ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' ),
);

while ( have_posts() ) :
    the_post();

    $post_id = get_the_ID();

    // Retrieve metadata and expand any [caption] shortcodes into semantic <figure>/<figcaption> markup
    $issue       = wp_kses_post( do_shortcode( trim( (string) get_post_meta( $post_id, 'dm_kcs_kb_issue', true ) ) ) );
    $environment = wp_kses_post( do_shortcode( trim( (string) get_post_meta( $post_id, 'dm_kcs_kb_environment', true ) ) ) );
    $cause       = wp_kses_post( do_shortcode( trim( (string) get_post_meta( $post_id, 'dm_kcs_kb_cause', true ) ) ) );
    $resolution  = wp_kses_post( do_shortcode( trim( (string) get_post_meta( $post_id, 'dm_kcs_kb_resolution', true ) ) ) );
    $categories  = get_the_terms( $post_id, 'dm-kcs-kb-categories' );
    ?>

    <!-- Safe CSS Variable Adapter Shield -->
    <style>
        :root {
            --kcs-adaptive-bg: var(--md-sys-color-background, #f5f5f5);
            --kcs-adaptive-surface: var(--md-sys-color-surface, #ffffff);
            --kcs-adaptive-on-surface: var(--md-sys-color-on-surface, rgba(0, 0, 0, 0.87));
            --kcs-adaptive-on-surface-variant: var(--md-sys-color-on-surface-variant, rgba(0, 0, 0, 0.6));
            --kcs-adaptive-primary: var(--md-sys-color-primary, #1a73e8);
            --kcs-adaptive-outline: var(--md-sys-color-outline-variant, #e0e0e0);
        }
        .kcs-main-wrapper {
            background-color: var(--kcs-adaptive-bg) !important;
        }
        .kcs-article-card {
            background-color: var(--kcs-adaptive-surface) !important;
            border: 1px solid var(--kcs-adaptive-outline) !important;
            color: var(--kcs-adaptive-on-surface) !important;
        }
        .kcs-card-header {
            border-bottom: 1px solid var(--kcs-adaptive-outline) !important;
        }
        .kcs-title {
            color: var(--kcs-adaptive-on-surface) !important;
        }
        .kcs-subtitle {
            color: var(--kcs-adaptive-primary) !important;
        }
        .kcs-body-content, .kcs-body-content p, .kcs-body-content li {
            color: var(--kcs-adaptive-on-surface-variant) !important;
        }
        .kcs-metadata {
            color: var(--kcs-adaptive-on-surface-variant) !important;
        }
    </style>

    <main id="main" class="site-main kcs-main-wrapper" role="main">
        <div class="kcs-container">
            <div class="kcs-main-column">
                
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'kcs-article-card' ); ?>>
                    
                    <header class="kcs-card-header">
                        <div class="kcs-header-top-row" style="margin-bottom: 12px;">
                            <?php if ( current_user_can( 'edit_post', $post_id ) ) : ?>
                                <a href="<?php echo esc_url( add_query_arg( 'post', $post_id, home_url( '/edit-article/' ) ) ); ?>" class="kcs-edit-button" style="float: right; margin: 2px 0 8px 14px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 9999px; background-color: var(--md-sys-color-primary-container, #d5e3ff); color: var(--md-sys-color-on-primary-container, #001b3d); font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    <?php esc_html_e( 'Edit Article', 'dm-kcs-kb' ); ?>
                                </a>
                            <?php endif; ?>

                            <h1 class="kcs-title" style="margin: 0;"><?php the_title(); ?></h1>
                            <div style="clear: both;"></div>
                        </div>
                        
                        <?php
                        // Metadata integration
                        $show_creation_date = ! empty( $options['dm_kcs_kb_display_creation_date'] );
                        $show_author        = ! empty( $options['dm_kcs_kb_display_author'] );
                        $show_edit_date     = ! empty( $options['dm_kcs_kb_display_last_edit_date'] );
                        $show_editor        = ! empty( $options['dm_kcs_kb_display_last_editor'] );

                        if ( $show_creation_date || $show_author || $show_edit_date || $show_editor || is_user_logged_in() ) :
                            ?>
                            <div class="kcs-metadata">
                                <?php
                                $meta_parts = array();

                                // Article ID for CRM linking - Visible to logged in users (click ID for integer, link icon for permanent ?p= URL)
                                if ( is_user_logged_in() ) {
                                    $perm_url = add_query_arg( 'p', $post_id, home_url( '/' ) );
                                    $meta_parts[] = sprintf(
                                        '<span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="%1$s" data-kcs-copied-label="%2$s" title="%3$s"><strong>%4$s:</strong> %1$s</span>' .
                                        '<span class="kcs-copy-trigger" role="button" tabindex="0" data-kcs-copy="%5$s" data-kcs-copied-label="%6$s" title="%7$s" aria-label="%7$s">&#128279;</span>',
                                        esc_attr( $post_id ),
                                        esc_attr__( 'ID Copied!', 'dm-kcs-kb' ),
                                        esc_attr__( 'Click to copy Article ID', 'dm-kcs-kb' ),
                                        esc_html__( 'Article ID', 'dm-kcs-kb' ),
                                        esc_url( $perm_url ),
                                        esc_attr__( 'Link Copied!', 'dm-kcs-kb' ),
                                        esc_attr__( 'Copy permanent slug-proof link', 'dm-kcs-kb' )
                                    );
                                }
                                
                                $creation_date   = $show_creation_date ? trim( (string) get_the_date() ) : '';
                                $creation_author = $show_author ? trim( (string) get_the_author() ) : '';
                                if ( $creation_date !== '' || $creation_author !== '' ) {
                                    $creation = esc_html__( 'Created', 'dm-kcs-kb' );
                                    if ( $creation_date !== '' ) {
                                        $creation .= ' ' . esc_html__( 'on', 'dm-kcs-kb' ) . ' ' . esc_html( $creation_date );
                                    }
                                    if ( $creation_author !== '' ) {
                                        $creation .= ' ' . esc_html__( 'by', 'dm-kcs-kb' ) . ' ' . esc_html( $creation_author );
                                    }
                                    $meta_parts[] = $creation;
                                }
                                
                                $modified_date   = $show_edit_date ? trim( (string) get_the_modified_date() ) : '';
                                $modified_author = '';
                                if ( $show_editor ) {
                                    $last_id = get_post_meta( $post_id, '_edit_last', true );
                                    if ( $last_id ) {
                                        $last_user = get_userdata( $last_id );
                                        if ( $last_user && ! empty( $last_user->display_name ) ) {
                                            $modified_author = trim( (string) $last_user->display_name );
                                        }
                                    }
                                    if ( $modified_author === '' ) {
                                        $modified_author = trim( (string) get_the_modified_author() );
                                    }
                                }

                                if ( $modified_date !== '' || $modified_author !== '' ) {
                                    $edit = esc_html__( 'Last edited', 'dm-kcs-kb' );
                                    if ( $modified_date !== '' ) {
                                        $edit .= ' ' . esc_html__( 'on', 'dm-kcs-kb' ) . ' ' . esc_html( $modified_date );
                                    }
                                    if ( $modified_author !== '' ) {
                                        $edit .= ' ' . esc_html__( 'by', 'dm-kcs-kb' ) . ' ' . esc_html( $modified_author );
                                    }
                                    $meta_parts[] = $edit;
                                }

                                echo wp_kses_post( implode( ' &bull; ', $meta_parts ) );
                                ?>
                            </div>
                            <?php
                        endif;
                        ?>
                    </header>

                    <div class="kcs-card-content">
                        
                        <?php if ( ! empty( $options['dm_kcs_kb_issue_required'] ) || $issue !== '' ) : ?>
                        <section class="kcs-section kcs-issue">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $labels['issue'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo $issue; ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $options['dm_kcs_kb_environment_required'] ) || $environment !== '' ) : ?>
                        <section class="kcs-section kcs-environment">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $labels['environment'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo $environment; ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $options['dm_kcs_kb_cause_required'] ) || $cause !== '' ) : ?>
                        <section class="kcs-section kcs-cause">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $labels['cause'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo $cause; ?></div>
                        </section>
                        <?php endif; ?>

                        <?php if ( ! empty( $options['dm_kcs_kb_resolution_required'] ) || $resolution !== '' ) : ?>
                        <section class="kcs-section kcs-resolution">
                            <h2 class="kcs-subtitle"><?php echo esc_html( $labels['resolution'] ); ?></h2>
                            <div class="kcs-body-content"><?php echo $resolution; ?></div>
                        </section>
                        <?php endif; ?>
                        
                    </div>

                    <footer class="kcs-card-footer">
                        <?php
                        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                            echo '<div class="kcs-chips-container">';
                            foreach ( $categories as $category ) {
                                $category_link = get_term_link( $category );
                                if ( ! is_wp_error( $category_link ) ) {
                                    printf(
                                        '<a href="%1$s" class="kcs-chip kcs-chip-link"><span class="kcs-chip-text">%2$s</span></a>',
                                        esc_url( $category_link ),
                                        esc_html( $category->name )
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