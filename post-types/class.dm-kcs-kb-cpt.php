<?php

if( ! class_exists( 'DM_KCS_KB_Post_Type' )){
    class DM_KCS_KB_Post_Type{
        
        // Explicitly declare properties to comply with PHP 8.2/8.3/8.4 strict dynamic property rules
        private static $saving_compiled_content = false;

        public function __construct(){
            add_action( 'init', array( $this, 'create_post_type' ) );
            add_action( 'init', array( $this, 'create_taxonomy' ) );
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

            add_action( 'save_post_dm-kcs-kb', array( $this, 'save_post' ), 10, 2 );
            
            add_action( 'pre_get_posts', array( $this, 'add_cpt_author' ) );
            add_filter( 'the_title', array( $this, 'prepend_flag_to_title' ), 10, 2 );
        }

        public function create_post_type(){
            $options = get_option( 'dm_kcs_kb_options', array() );
            $slug    = ! empty( $options['dm_kcs_kb_archive_slug'] ) ? sanitize_title( $options['dm_kcs_kb_archive_slug'] ) : 'articles';

            register_post_type(
                'dm-kcs-kb',
                array(
                    'label' => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    'description'   => esc_html__( 'KCS Articles compliant with WP 7.0 and Abilities API mapping', 'dm-kcs-kb' ),
                    'labels' => array(
                        'name'  => esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    ),
                    'public'          => true,
                    'capability_type' => 'article',
                    'map_meta_cap'    => true,
                    'capabilities' => array(
                        'edit_post'              => 'edit_article',
                        'read_post'              => 'read_article',
                        'delete_post'            => 'delete_article',
                        'edit_posts'             => 'edit_articles',
                        'edit_others_posts'      => 'edit_others_articles',
                        'publish_posts'          => 'publish_articles',
                        'read_private_posts'     => 'read_private_articles',
                        'delete_posts'           => 'delete_articles',
                        'delete_private_posts'   => 'delete_private_articles',
                        'delete_published_posts' => 'delete_published_articles',
                        'delete_others_posts'    => 'delete_others_articles',
                        'edit_private_posts'     => 'edit_private_articles',
                        'edit_published_posts'   => 'edit_published_articles',
                        'create_posts'           => 'edit_articles',
                    ),
                    'supports'  => array(
                        'title',
                        'editor',
                        'author',
                        'thumbnail' 
                    ),
                    'rewrite'   => array( 'slug' => $slug ),
                    'hierarchical'  => false,
                    'show_ui'   => true,
                    'show_in_menu'  => false,
                    'show_in_admin_bar' => true,
                    'show_in_nav_menus' => true,
                    'can_export'    => true,
                    'has_archive'   => true,
                    'exclude_from_search'   => false,
                    'publicly_queryable'    => true,
                    'show_in_rest'  => true, // Essential for WP 7.0 DataViews and core REST routes
                    'rest_base'     => 'kcs-articles',
                    'menu_icon' => 'dashicons-media-document',
                )
            );

            // Flush rewrite rules automatically if the custom archive slug was recently updated
            if ( get_option( 'dm_kcs_kb_flush_rewrite' ) ) {
                flush_rewrite_rules();
                delete_option( 'dm_kcs_kb_flush_rewrite' );
            }
        }

        public function create_taxonomy(){
            // Hierarchical Categories
            register_taxonomy(
                'dm-kcs-kb-categories',
                'dm-kcs-kb',
                array(
                    'labels' => array(
                        'name'  => esc_html__( 'KCS Article Categories', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article Category', 'dm-kcs-kb' ),
                    ),
                    'hierarchical' => true,
                    'show_in_rest' => true,
                    'rest_base'    => 'kcs-categories',
                    'public'    => true,
                    'show_admin_column' => true
                )
            );

            // Non-hierarchical Keywords (Tag behavior)
            register_taxonomy(
                'dm-kcs-kb-tags',
                'dm-kcs-kb',
                array(
                    'labels' => array(
                        'name'  => esc_html__( 'Keywords', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'Keyword', 'dm-kcs-kb' ),
                    ),
                    'hierarchical' => false,
                    'show_in_rest' => true,
                    'rest_base'    => 'kcs-keywords',
                    'public'    => true,
                    'show_admin_column' => true,
                    'rewrite'   => array( 'slug' => 'keywords' ),
                )
            );
        }

        public function add_cpt_author( $query ) {
            if ( !is_admin() && $query->is_author() && $query->is_main_query() ) {
                $query->set( 'post_type', array( 'dm-kcs-kb', 'post' ) );
            }
        }

        public function add_meta_boxes(){
            add_meta_box(
                'dm_kcs_kb_meta_box',
                esc_html__( 'KCS Article Fields', 'dm-kcs-kb' ),
                array( $this, 'add_inner_meta_boxes' ),
                'dm-kcs-kb',
                'normal',
                'high'
            );
        }

        public function add_inner_meta_boxes( $post ){
            require_once( DM_KCS_KB_PATH . 'views/dm-kcs-kb_metabox.php' );
        }

        /**
         * Prepends a Unicode flag indicator to flagged KCS article titles on the frontend
         * for logged-in users with edit permissions. Completely theme-agnostic.
         */
        public function prepend_flag_to_title( $title, $post_id = 0 ) {
            if ( is_admin() || ! in_the_loop() || ! $post_id ) {
                return $title;
            }

            if ( strpos( $title, 'kcs-title-flag' ) !== false ) {
                return $title;
            }

            global $post;
            if ( is_a( $post, 'WP_Post' ) && ( has_shortcode( $post->post_content, 'dm_kcs_kb_edit' ) || has_shortcode( $post->post_content, 'dm_kcs_kb_add' ) ) ) {
                return $title;
            }

            if ( get_post_type( $post_id ) !== 'dm-kcs-kb' ) {
                return $title;
            }

            if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
                return $title;
            }

            if ( get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) !== '1' ) {
                return $title;
            }

            $tooltip = esc_attr__( 'Flagged for review — proceed with caution or update this article', 'dm-kcs-kb' );
            $flag    = sprintf(
                '<span class="kcs-title-flag" title="%s" style="color: #e53e3e; margin-right: 6px;">&#9873;</span>',
                $tooltip
            );

            return $flag . $title;
        }

        /**
         * Registers the hierarchical KCS User Roles and assigns exact KCS Custom Capabilities.
         */
        public static function register_kcs_roles() {
            // 1. KCS Contributor: Add/Create and edit draft articles only. Cannot edit others' work, cannot publish.
            add_role( 'kcs_contributor', __( 'KCS Contributor', 'dm-kcs-kb' ), array(
                'read'                   => true,
                'edit_articles'          => true,
                'edit_published_articles'=> true,
                'delete_articles'        => true,
            ) );

            // 2. KCS Editor: Contributor + edit other authors' existing articles. Cannot publish.
            add_role( 'kcs_editor', __( 'KCS Editor', 'dm-kcs-kb' ), array(
                'read'                   => true,
                'edit_articles'          => true,
                'edit_others_articles'   => true,
                'edit_published_articles'=> true,
                'delete_articles'        => true,
                'delete_published_articles' => true,
            ) );

            // 3. KCS Coach: Editor + publish pending/submitted articles.
            add_role( 'kcs_coach', __( 'KCS Coach', 'dm-kcs-kb' ), array(
                'read'                   => true,
                'edit_articles'          => true,
                'edit_others_articles'   => true,
                'edit_published_articles'=> true,
                'publish_articles'       => true,
                'delete_articles'        => true,
                'delete_published_articles' => true,
            ) );

            // 4. KCS Admin: Full administrative privileges over articles and system settings.
            add_role( 'kcs_admin', __( 'KCS Admin', 'dm-kcs-kb' ), array(
                'read'                      => true,
                'edit_articles'             => true,
                'edit_others_articles'      => true,
                'edit_published_articles'   => true,
                'publish_articles'          => true,
                'delete_articles'           => true,
                'delete_published_articles' => true,
                'delete_others_articles'    => true,
                'manage_options'            => true,
                'edit_private_articles'     => true,
                'read_private_articles'     => true,
                'delete_private_articles'   => true,
            ) );

            // Dynamically inject the KCS capabilities into the native WordPress Administrator role
            $admin_role = get_role( 'administrator' );
            if ( $admin_role ) {
                $admin_role->add_cap( 'edit_articles' );
                $admin_role->add_cap( 'edit_others_articles' );
                $admin_role->add_cap( 'edit_published_articles' );
                $admin_role->add_cap( 'publish_articles' );
                $admin_role->add_cap( 'delete_articles' );
                $admin_role->add_cap( 'delete_published_articles' );
                $admin_role->add_cap( 'delete_others_articles' );
                $admin_role->add_cap( 'edit_private_articles' );
                $admin_role->add_cap( 'read_private_articles' );
                $admin_role->add_cap( 'delete_private_articles' );
            }
        }

        /**
         * Cleans up custom KCS roles from the database upon plugin uninstallation.
         */
        public static function remove_kcs_roles() {
            remove_role( 'kcs_contributor' );
            remove_role( 'kcs_editor' );
            remove_role( 'kcs_coach' );
            remove_role( 'kcs_admin' );
        }

        /**
         * Reusable Static Helper to Compile KCS Field Data into structured searchable Post Content.
         * Keywords are safely preserved inside HTML comments so they are indexed natively, but remain invisible.
         */
        public static function compile_searchable_post_content( $issue, $environment, $cause, $resolution, $keywords ) {
            $options = get_option( 'dm_kcs_kb_options', array() );
            $issue_label       = ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : 'Issue';
            $environment_label = ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : 'Environment';
            $cause_label       = ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : 'Cause';
            $resolution_label  = ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : 'Resolution';

            $content  = '<!-- KCS Article Structure Start -->';
            $content .= "\n<h3>" . esc_html( $issue_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $issue ) . '</div>';
            $content .= "\n<h3>" . esc_html( $environment_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $environment ) . '</div>';
            $content .= "\n<h3>" . esc_html( $cause_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $cause ) . '</div>';
            $content .= "\n<h3>" . esc_html( $resolution_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $resolution ) . '</div>';
            
            if ( ! empty( $keywords ) ) {
                $content .= "\n<!-- Keywords: " . esc_html( $keywords ) . " -->";
            }
            $content .= "\n<!-- KCS Article Structure End -->";

            return $content;
        }

        public static function save_post( $post_id, $post ){
            if( ! isset( $_POST['dm_kcs_kb_nonce'] ) || ! wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ){
                return;
            }

            if( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ){
                return;
            }

            if ( self::$saving_compiled_content ) {
                return;
            }

            $post_type_object = get_post_type_object( $post->post_type );
            if( ! current_user_can( $post_type_object->cap->edit_post, $post_id ) ){
                return;
            }

            $meta_fields = array(
                'dm_kcs_kb_issue',
                'dm_kcs_kb_environment',
                'dm_kcs_kb_cause',
                'dm_kcs_kb_resolution'
            );

            /**
             * Centralized Strict HTML Whitelist
             * Explicitly omits 'style', 'class', 'face', and 'id'.
             */
            $kcs_strict_html = array(
                'p'      => array(),
                'br'     => array(),
                'strong' => array(),
                'b'      => array(),
                'em'     => array(),
                'i'      => array(),
                'ul'     => array(),
                'ol'     => array(),
                'li'     => array(),
                'a'      => array(
                    'href'   => array(),
                    'title'  => array(),
                    'target' => array(),
                ),
            );

            $saved_values = array();

            foreach ( $meta_fields as $field ) {
                if ( isset( $_POST[ $field ] ) ) {
                    $scrubbed_val = wp_kses( wp_unslash( $_POST[ $field ] ), $kcs_strict_html );
                    update_post_meta( $post_id, $field, $scrubbed_val );
                    
                    $field_key = str_replace( 'dm_kcs_kb_', '', $field );
                    $saved_values[ $field_key ] = $scrubbed_val;
                }
            }

            // Log the last modifying user's ID to keep standard edit trackers synchronized
            update_post_meta( $post_id, '_edit_last', get_current_user_id() );

            // Handle keywords tag taxonomy parsing and terms syncing
            $keywords_string = '';
            if ( isset( $_POST['dm_kcs_kb_keywords'] ) ) {
                $raw_keywords = wp_unslash( $_POST['dm_kcs_kb_keywords'] );
                $stripped_tags = wp_strip_all_tags( $raw_keywords );
                // Strip everything except letters, numbers, spaces, commas, hyphens, underscores
                $only_words_and_separators = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $stripped_tags );
                $clean_keywords = sanitize_text_field( $only_words_and_separators );
                
                $keywords_array = array_map( 'trim', explode( ',', $clean_keywords ) );
                $keywords_array = array_filter( $keywords_array ); // remove empty tags
                
                wp_set_object_terms( $post_id, $keywords_array, 'dm-kcs-kb-tags' );
                $keywords_string = implode( ', ', $keywords_array );
            } else {
                $terms = get_the_terms( $post_id, 'dm-kcs-kb-tags' );
                if ( $terms && ! is_wp_error( $terms ) ) {
                    $keywords_string = implode( ', ', wp_list_pluck( $terms, 'name' ) );
                }
            }

            // Fallback definitions in case specific inputs are absent during simple partial save operations
            $issue_val       = isset( $saved_values['issue'] ) ? $saved_values['issue'] : get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
            $environment_val = isset( $saved_values['environment'] ) ? $saved_values['environment'] : get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
            $cause_val       = isset( $saved_values['cause'] ) ? $saved_values['cause'] : get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
            $resolution_val  = isset( $saved_values['resolution'] ) ? $saved_values['resolution'] : get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );

            // Automatically compile content mapping blocks to allow native WordPress database indexing
            $compiled_content = self::compile_searchable_post_content( $issue_val, $environment_val, $cause_val, $resolution_val, $keywords_string );

            self::$saving_compiled_content = true;
            wp_update_post( array(
                'ID'           => $post_id,
                'post_content' => $compiled_content,
            ) );
            self::$saving_compiled_content = false;
        }
    }
}