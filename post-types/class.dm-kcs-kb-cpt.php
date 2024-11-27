<?php

if( ! class_exists( 'DM_KCS_KB_Post_Type' )){
    class DM_KCS_KB_Post_Type{
        public function __construct(){
            add_action( 'init', array( $this, 'create_post_type' ) );
            add_action( 'init', array( $this, 'create_taxonomy' ) );
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

            add_action( 'wp_insert_post', array( $this, 'save_post' ), 10, 2 );
            add_action( 'delete_post', array( $this, 'delete_post' ) );

            add_action( 'pre_get_posts', array( $this, 'add_cpt_author' ) );

            add_action( 'admin_init', array( $this, 'add_article_caps' ) );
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
                        'thumbnail' ),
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
                        'name'  => __( 'KCS Article Categories', 'dm-kcs-kb' ),
                        'singular_name' => __( 'KCS Article Category', 'dm-kcs-kb' ),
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

        public function add_article_caps(){
            $admin_role = get_role( 'administrator' );

            $admin_role->add_cap( 'delete_articles' );
            $admin_role->add_cap( 'delete_others_articles' );
            $admin_role->add_cap( 'delete_private_articles' );
            $admin_role->add_cap( 'delete_published_articles' );
            $admin_role->add_cap( 'edit_articles' );
            $admin_role->add_cap( 'edit_others_articles' );
            $admin_role->add_cap( 'edit_private_articles' );
            $admin_role->add_cap( 'edit_published_articles' );
            $admin_role->add_cap( 'publish_articles' );
            $admin_role->add_cap( 'read_private_articles' );
        }

        public function add_inner_meta_boxes( $post ){
            require_once( DM_KCS_KB_PATH . 'views/dm-kcs-kb_metabox.php' );
        }

        public static function save_post( $post_id, $post ){
            if( isset( $_POST['dm_kcs_kb_nonce'] ) ){
                if( ! wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ){
                    return;
                }
            }

            if( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ){
                return;
            }

            if( isset( $_POST['post_type'] ) && $_POST['post_type'] === 'dm-kcs-kb' ){
                if( ! current_user_can( 'edit_page', $post_id ) ){
                    return;
                }elseif( ! current_user_can( 'edit_post', $post_id ) ){
                    return;
                }
            }

            if (isset($_POST['action']) && $_POST['action'] == 'editpost') {

                $old_issue = get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
                $new_issue = wp_kses_post( $_POST['dm_kcs_kb_issue'] );
                $old_environment = get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
                $new_environment = wp_kses_post( $_POST['dm_kcs_kb_environment'] );
                $old_cause = get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
                $new_cause = wp_kses_post( $_POST['dm_kcs_kb_cause'] );
                $old_resolution = get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );
                $new_resolution = wp_kses_post( $_POST['dm_kcs_kb_resolution'] );

                update_post_meta( $post_id, 'dm_kcs_kb_issue', $new_issue, $old_issue );
                update_post_meta( $post_id, 'dm_kcs_kb_environment', $new_environment, $old_environment );
                update_post_meta( $post_id, 'dm_kcs_kb_cause', $new_cause, $old_cause );
                update_post_meta( $post_id, 'dm_kcs_kb_resolution', $new_resolution, $old_resolution );
            }
        }

        public function delete_post( $post_id ){
            if( ! current_user_can( 'delete_posts' ) ){
                return;
            }
        }
    }
}
