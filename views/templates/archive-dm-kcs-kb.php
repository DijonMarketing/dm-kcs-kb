<?php get_header();

function truncate($string,$length=100,$append="&hellip;") {
    $string = strip_tags($string);
    $string = str_replace( array( "\n","\r" ), "", $string );
    $string = trim($string);


    if(strlen($string) > $length) {
        $string = wordwrap($string, $length);
        $string = explode("\n", $string, 2);
        $string = $string[0] . $append;
    }

    return $string;
  }

?>
<meta name="viewport" content="width=device-width, initial-scale=1">

<div class="kcs-archive">
    <header class="page-header">
        <?php the_archive_title( '<h1 class="page-title">', '</h1>' ); ?>
    </header>

    <?php
    $articles = new WP_Query(
        array(
            'post_type' => 'dm-kcs-kb',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        )
    );

    global $options;
    $options = get_option( 'dm_kcs_kb_options' );
    $excerpt_length = isset( $options['dm_kcs_kb_excerpt_length'] ) ? $options['dm_kcs_kb_excerpt_length'] : 100;

    if( $articles->have_posts() ):
        while( $articles->have_posts() ):
            $articles->the_post();

            $post_id = get_the_ID();

            $issue = get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
            $environment = get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
            $cause = get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
            $resolution = get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );
            $categories = get_the_terms( $post_id, 'dm-kcs-kb-categories' );


            $excerpt = $issue;
            if ( isset( $options['dm_kcs_kb_display_archive_field'] ) ){
                if( $options['dm_kcs_kb_display_archive_field'] == 'issue' ){
                    $excerpt = $issue;
                }
                if( $options['dm_kcs_kb_display_archive_field'] == 'environment' ){
                    $excerpt = $environment;
                }
                if( $options['dm_kcs_kb_display_archive_field'] == 'cause' ){
                    $excerpt = $cause;
                }
                if( $options['dm_kcs_kb_display_archive_field'] == 'resolution' ){
                    $excerpt = $resolution;
                }
            }
            $excerpt = truncate($excerpt, $excerpt_length);
    ?>

<section id="post-<?php the_ID(); ?>" <?php post_class('kcs-archive-item'); ?>>
<a href="<?php the_permalink(); ?>">
    <div <?php post_class('kcs-archive-card'); ?>>
        <div <?php post_class('kcs-archive-text'); ?>>
                <h3><?php the_title(); ?></h3>

                <p class="kcs-excerpt"><?php echo $excerpt; ?></p>

                <!-- <div class="thumb">
                    <?php
                    if( has_post_thumbnail() ){
                        the_post_thumbnail( array( 200, 200), array( 'class' => 'img-fluid' ) );
                    }
                    ?>
                </div> -->

                <?php
                foreach ($categories as $category) {
                ?>

                <span class="kcs-chip">
                    <span class="kcs-chip-text"><?php echo $category->name; ?></span>
                </span>

                <?php
                }
                ?>


        </div>
    </div>
</a>
</section>

<?php
        endwhile;
        wp_reset_postdata();
    endif;
?>
</div>

<?php get_footer(); ?>