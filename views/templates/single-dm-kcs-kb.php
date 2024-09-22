<?php get_header(); ?>

<div class="wrap">
    <div id="primary" class="content-area">
    <main id="main" class="site-main kcs-main wp-block-group alignfull" role="main">

        <?php

        while( have_posts() ):
            the_post();

            $post_id = get_the_ID();

            $issue = get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
            $environment = get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
            $cause = get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
            $resolution = get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );

            global $options;
            $options = get_option( 'dm_kcs_kb_options' );
        ?>

        <article id="post-<?php the_ID(); ?>" class="kcs-article">
            <div class="content wp-block-group">
                <h1 class="entry-title kcs-title"><?php the_title(); ?> </h1>
                <?php
                    if ( isset( $options['dm_kcs_kb_issue_required'] ) or trim( $issue ) !== '' ){
                    // if section is not required and has been left blank, omit entirely
                ?>
                <section class="kcs-issue wp-block-group">
                    <h2 class="wp-block-heading kcs-subtitle"><?php _e( isset( $options['dm_kcs_kb_issue_label'] ) ? esc_attr( $options['dm_kcs_kb_issue_label'] ) : 'Issue', 'dm-kcs-kb' ); ?></h2>
                    <span class="kcs-content"><?php echo $issue; ?></span>
                </section>
                <?php
                    }
                    if ( isset( $options['dm_kcs_kb_environment_required'] ) or trim( $environment ) !== '' ){
                    // if section is not required and has been left blank, omit entirely
                ?>
                <section class="kcs-environment wp-block-group">
                    <h2 class="wp-block-heading kcs-subtitle"><?php _e( isset( $options['dm_kcs_kb_environment_label'] ) ? esc_attr( $options['dm_kcs_kb_environment_label'] ) : 'Environment', 'dm-kcs-kb' ); ?></h2>
                    <span class="kcs-content"><?php echo $environment; ?></span>
                </section>
                <?php
                    }
                    if ( isset( $options['dm_kcs_kb_cause_required'] ) or trim( $cause ) !== '' ){
                    // if section is not required and has been left blank, omit entirely
                ?>
                <section class="kcs-cause wp-block-group">
                    <h2 class="wp-block-heading kcs-subtitle"><?php _e( isset( $options['dm_kcs_kb_cause_label'] ) ? esc_attr( $options['dm_kcs_kb_cause_label'] ) : 'Cause', 'dm-kcs-kb' ); ?></h2>
                    <span class="kcs-content"><?php echo $cause; ?></span>
                </section>
                <?php
                    }
                    if ( isset( $options['dm_kcs_kb_resolution_required'] ) or trim( $resolution ) !== '' ){
                    // if section is not required and has been left blank, omit entirely
                ?>
                <section class="kcs-resolution wp-block-group">
                    <h2 class="wp-block-heading kcs-subtitle"><?php _e( isset( $options['dm_kcs_kb_resolution_label'] ) ? esc_attr( $options['dm_kcs_kb_resolution_label'] ) : 'Resolution', 'dm-kcs-kb' ); ?></h2>
                    <span class="kcs-content"><?php echo $resolution; ?></span>
                </section
                >
                <?php
                    }
                ?>
            </div>
        </article>

        <?php endwhile; ?>
    </main>
    </div>
</div>
<?php
get_footer();