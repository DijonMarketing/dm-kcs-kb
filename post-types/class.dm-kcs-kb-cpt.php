<?php

if( ! class_exists( 'DM_KCS_KB_Post_Type' )){
    class DM_KCS_KB_Post_Type{
        public function __construct(){
            add_action( 'init', array( $this, 'create_post_type' ) );
            add_action( 'init', array( $this, 'create_taxonomy' ) );
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

            // Use the post-type specific hook for better performance
            add_action( 'save_post_dm-kcs-kb', array( $this, 'save_post' ), 10, 2 );
            
            add_action( 'pre_get_posts', array( $this, 'add_cpt_author' ) );

            // NOTE: add_article_caps on 'admin_init' was removed because it writes to the database 
            // on every admin page load, causing massive performance issues. 
            // These capabilities should be added on activation instead.
        }

        public function create_post_type(){
            register_post_type(
                'dm-kcs-kb',
                array(
                    'label' => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    'description'   => esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                    'labels' => array(
                        'name'  => esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    ),
                    'capability_type' => 'article',
                    'map_meta_cap' => true,
                    'public'    => true,
                    'supports'  => array(
                        'title',
                        'editor',
                        'author',
                        'thumbnail' 
                    ),
                    'rewrite'   => array( 'slug' => 'articles' ),
                    'hierarchical'  => false,
                    'show_ui'   => true,
                    'show_in_menu'  => false,
                    'show_in_admin_bar' => true,
                    'show_in_nav_menus' => true,
                    'can_export'    => true,
                    'has_archive'   => true,
                    'exclude_from_search'   => false,
                    'publicly_queryable'    => true,
                    'show_in_rest'  => true,
                    'menu_icon' => 'dashicons-media-document',
                )
            );
        }

        public function create_taxonomy(){
            register_taxonomy(
                'dm-kcs-kb-categories',
                'dm-kcs-kb',
                array(
                    'labels' => array(
                        'name'  => esc_html__( 'KCS Article Categories', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article Category', 'dm-kcs-kb' ),
                    ),
                    'hierarchical' => false,
                    'show_in_rest' => true,
                    'public'    => true,
                    'show_admin_column' => true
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

        public static function save_post( $post_id, $post ){
            // 1. Verify Nonce. If it's missing or invalid, stop. This prevents 
            // overwriting data during unrelated REST/Autosave requests.
            if( ! isset( $_POST['dm_kcs_kb_nonce'] ) || ! wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ){
                return;
            }

            // 2. Ignore regular autosaves
            if( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ){
                return;
            }

            // 3. Dynamically check capabilities based on post type registration
            $post_type_object = get_post_type_object( $post->post_type );
            if( ! current_user_can( $post_type_object->cap->edit_post, $post_id ) ){
                return;
            }

            // 4. Securely save all fields using a loop to keep the code DRY (Don't Repeat Yourself)
            $meta_fields = array(
                'dm_kcs_kb_issue',
                'dm_kcs_kb_environment',
                'dm_kcs_kb_cause',
                'dm_kcs_kb_resolution'
            );

            foreach ( $meta_fields as $field ) {
                if ( isset( $_POST[ $field ] ) ) {
                    // Update handles checking if the new value is different than the old value for us automatically
                    update_post_meta( $post_id, $field, wp_kses_post( wp_unslash( $_POST[ $field ] ) ) );
                }
            }
        }
    }
}