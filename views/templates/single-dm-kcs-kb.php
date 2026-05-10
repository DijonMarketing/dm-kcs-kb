<?php 
/**
 * Custom template for displaying a single KCS Article.
 * We use get_header() and get_footer() to maintain theme shell, 
 * but control the internal rendering completely.
 */
get_header(); 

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

    // Retrieve metadata
    $issue       = wp_kses_post( trim( get_post_meta( $post_id, 'dm_kcs_kb_issue', true ) ) );
    $environment = wp_kses_post( trim( get_post_meta( $post_id, 'dm_kcs_kb_environment', true ) ) );
    $cause       = wp_kses_post( trim( get_post_meta( $post_id, 'dm_kcs_kb_cause', true ) ) );
    $resolution  = wp_kses_post( trim( get_post_meta( $post_id, 'dm_kcs_kb_resolution', true ) ) );
    $categories  = get_the_terms( $post_id, 'dm-kcs-kb-categories' );
    ?>

    <main id="main" class="site-main kcs-main-wrapper" role="main">
        <div class="kcs-container">
            <div class="kcs-main-column">
                
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'kcs-article-card' ); ?>>
                    
                    <header class="kcs-card-header">
                        <h1 class="kcs-title"><?php the_title(); ?></h1>
                        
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

                                // Article ID for CRM linking - Visible to logged in users
                                if ( is_user_logged_in() ) {
                                    $meta_parts[] = sprintf(
                                        '<strong>%s:</strong> %s',
                                        __( 'Article ID', 'dm-kcs-kb' ),
                                        esc_html( $post_id )
                                    );
                                }
                                
                                if ( $show_creation_date || $show_author ) {
                                    $creation = __( 'Created', 'dm-kcs-kb' );
                                    if ( $show_creation_date ) $creation .= ' ' . __( 'on', 'dm-kcs-kb' ) . ' ' . get_the_date();
                                    if ( $show_author ) $creation .= ' ' . __( 'by', 'dm-kcs-kb' ) . ' ' . get_the_author();
                                    $meta_parts[] = $creation;
                                }
                                
                                if ( $show_edit_date || $show_editor ) {
                                    $edit = __( 'Last edited', 'dm-kcs-kb' );
                                    if ( $show_edit_date ) $edit .= ' ' . __( 'on', 'dm-kcs-kb' ) . ' ' . get_the_modified_date();
                                    if ( $show_editor ) $edit .= ' ' . __( 'by', 'dm-kcs-kb' ) . ' ' . get_the_modified_author();
                                    $meta_parts[] = $edit;
                                }

                                if ( current_user_can( 'edit_post', $post_id ) ) {
                                    $meta_parts[] = sprintf(
                                        '<a href="%s" class="kcs-edit-link">%s</a>',
                                        esc_url( add_query_arg( 'post', $post_id, home_url( '/edit-article/' ) ) ),
                                        __( 'Edit Article', 'dm-kcs-kb' )
                                    );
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
                // Widget area
                ?>
            </aside>
        </div>
    </main>

<?php 
endwhile;

get_footer(); 
?>