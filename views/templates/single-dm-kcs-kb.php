<?php get_header(); ?>

<div class="wrap">
    <div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">

        <?php

        while( have_posts() ):
            the_post();

            $post_id = get_the_ID();

            $issue = get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
            $environment = get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
            $cause = get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
            $resolution = get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );
            $options = get_option( 'dm_kcs_kb_options' );
        ?>

        <article id="post-<?php the_ID(); ?>">
            <div class="kcs-article">
                <div class="content">
                    <h1 class="kcs-title"><?php the_title(); ?> </h1>
                    <div class="kcs-issue">
                        <h2 class="kcs-subtitle"><?php _e( isset( $options['dm_kcs_kb_issue_label'] ) ? esc_attr( $options['dm_kcs_kb_issue_label'] ) : 'Issue', 'dm-kcs-kb' ); ?></h2>
                        <span class="kcs-content"><?php echo $issue; ?></span>
                    </div>
                    <div class="kcs-environment">
                        <h2 class="kcs-subtitle"><?php _e( 'Environment', 'dm-kcs-kb' ); ?></h2>
                        <span class="kcs-content"><?php echo $environment; ?></span>
                    </div>
                    <div class="kcs-cause">
                        <h2 class="kcs-subtitle"><?php _e( 'Cause', 'dm-kcs-kb' ); ?></h2>
                        <span class="kcs-content"><?php echo $cause; ?></span>
                    </div>
                    <div class="kcs-resolution">
                        <h2 class="kcs-subtitle"><?php _e( 'Resolution', 'dm-kcs-kb' ); ?></h2>
                        <span class="kcs-content"><?php echo $resolution; ?></span>
                    </div>
                </div>
            </div>
        </article>

        <?php endwhile; ?>
    </main>
    </div>
</div>
<?php
get_footer();