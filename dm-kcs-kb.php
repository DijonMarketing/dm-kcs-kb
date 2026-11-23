<?php

/**
* Plugin Name: KCS Knowledgebase
* Plugin URI: https://www.dijonmarketing.com/plugins/dm-kcs-kb/
* Description: Build a knowledgebase using all of the best practices of Knowledge Centered Support v6 as described by the Consortium for Service Innovation.
* Version: 0.0.0
* Author: Dijon Marketing
* Text Domain: dm-kcs-kb
* Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if( !class_exists( 'DM_KCS_KB' )){

    class DM_KCS_KB{

        public function __construct(){
            $this->define_constants();

            register_activation_hook( __FILE__, array( 'DM_KCS_KB', 'activate' ) );
            register_deactivation_hook( __FILE__, array( 'DM_KCS_KB', 'deactivate' ) );
            register_uninstall_hook( __FILE__, array( 'DM_KCS_KB', 'uninstall' ) );

            require_once( DM_KCS_KB_PATH . 'post-types/class.dm-kcs-kb-cpt.php' );
            require_once( DM_KCS_KB_PATH . 'class.dm-kcs-kb-settings.php' );
            require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-add-shortcode.php" );
            require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-edit-shortcode.php" );
            require_once( DM_KCS_KB_PATH . 'widgets/class.dm-kcs-kb-widget.php' );
            require_once( DM_KCS_KB_PATH . 'admin/class.dm-kcs-kb-import-export.php' );

            new DM_KCS_KB_Post_Type();
            new DM_KCS_KB_Settings();
            new DM_KCS_KB_Add_Shortcode();
            new DM_KCS_KB_Edit_Shortcode();
            new DM_KCS_KB_Import_Export();

            add_action( 'init', array( $this, 'init_plugin' ), 5 );
            add_action( 'admin_menu', array( $this, 'add_menu' ) );
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 999 );
            add_filter( 'single_template', array( $this, 'load_custom_single_template' ) );
            add_filter( 'archive_template', array( $this, 'load_custom_archive_template' ) );
            add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_links' ) );
            add_action( 'wp_ajax_dm_kcs_kb_toggle_flag', array( $this, 'ajax_toggle_article_flag' ) );
        }

        /**
         * AJAX handler to toggle the binary KCS Flagged status on an article.
         */
        public function ajax_toggle_article_flag() {
            check_ajax_referer( 'dm_kcs_kb_flag_nonce', 'nonce' );

            $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
            if ( ! $post_id || get_post_type( $post_id ) !== 'dm-kcs-kb' ) {
                wp_send_json_error( array( 'message' => esc_html__( 'Invalid article.', 'dm-kcs-kb' ) ), 400 );
            }

            if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
                wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to flag this article.', 'dm-kcs-kb' ) ), 403 );
            }

            $currently_flagged = get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) === '1';
            $new_state         = $currently_flagged ? '0' : '1';

            update_post_meta( $post_id, '_dm_kcs_kb_flagged', $new_state );

            wp_send_json_success( array(
                'flagged' => ( $new_state === '1' ),
                'label'   => ( $new_state === '1' )
                    ? esc_html__( 'Flagged for Review', 'dm-kcs-kb' )
                    : esc_html__( 'Flag Article', 'dm-kcs-kb' ),
            ) );
        }

        public function add_plugin_action_links( $links ) {
            $settings_url  = admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin' );
            $settings_link = sprintf(
                '<a href="%s">%s</a>',
                esc_url( $settings_url ),
                esc_html__( 'Settings', 'dm-kcs-kb' )
            );
            array_unshift( $links, $settings_link );
            return $links;
        }

        public function init_plugin() {
            $this->load_textdomain();
            $this->register_kcs_meta();
            $this->register_plugin_scripts();
        }

        public function define_constants(){
            if ( ! defined( 'DM_KCS_KB_PATH' ) ) {
                define( 'DM_KCS_KB_PATH', plugin_dir_path( __FILE__ ) );
            }
            if ( ! defined( 'DM_KCS_KB_URL' ) ) {
                define( 'DM_KCS_KB_URL', plugin_dir_url( __FILE__ ) );
            }
            if ( ! defined( 'DM_KCS_KB_VERSION' ) ) {
                define( 'DM_KCS_KB_VERSION', '0.0.0' );
            }
        }

        public function load_textdomain(){
            load_plugin_textdomain( 'dm-kcs-kb', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
        }

        public function register_plugin_scripts(){
            wp_register_script( 'custom_js', DM_KCS_KB_URL . 'assets/custom.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
            wp_register_script( 'validate_js', DM_KCS_KB_URL . 'assets/validate.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
        }

        public function register_kcs_meta() {
            $meta_keys = array('dm_kcs_kb_issue', 'dm_kcs_kb_environment', 'dm_kcs_kb_cause', 'dm_kcs_kb_resolution');
            foreach ( $meta_keys as $key ) {
                register_post_meta( 'dm-kcs-kb', $key, array(
                    'show_in_rest' => true,
                    'single'       => true,
                    'type'         => 'string',
                    'sanitize_callback' => 'wp_kses_post',
                ));
            }
        }

        public function add_menu(){
            // The Main Parent Menu points natively to the Article list, accessible by any user role with 'edit_articles'
            add_menu_page( 
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ), 
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ), 
                'edit_articles',
                'edit.php?post_type=dm-kcs-kb',
                '', 
                'dashicons-media-document', 
                5 
            );

            // Submenu: View All Articles (Duplicates parent slug for standard interface styling)
            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'All Articles', 'dm-kcs-kb' ),
                esc_html__( 'All Articles', 'dm-kcs-kb' ),
                'edit_articles',
                'edit.php?post_type=dm-kcs-kb'
            );

            // Submenu: Add New (Dynamically resolved to point to the high-fidelity frontend form!)
            $submit_page = get_page_by_path( 'submit-article' );
            $submit_url  = $submit_page ? get_permalink( $submit_page->ID ) : home_url( '/submit-article/' );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Add New Article', 'dm-kcs-kb' ),
                esc_html__( 'Add New Article', 'dm-kcs-kb' ),
                'edit_articles',
                esc_url( $submit_url )
            );

            // Submenu: Categories
            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Categories', 'dm-kcs-kb' ),
                esc_html__( 'Categories', 'dm-kcs-kb' ),
                'edit_articles',
                'edit-tags.php?taxonomy=dm-kcs-kb-categories&post_type=dm-kcs-kb'
            );

            // Submenu: Keywords (Tag taxonomy)
            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Keywords', 'dm-kcs-kb' ),
                esc_html__( 'Keywords', 'dm-kcs-kb' ),
                'edit_articles',
                'edit-tags.php?taxonomy=dm-kcs-kb-tags&post_type=dm-kcs-kb'
            );

            // Submenu: Settings (Restricted exclusively to administrators via manage_options)
            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Settings', 'dm-kcs-kb' ),
                esc_html__( 'Settings', 'dm-kcs-kb' ),
                'manage_options',
                'dm_kcs_kb_admin',
                array( $this, 'dm_kcs_kb_settings_page' )
            );
        }

        public function dm_kcs_kb_settings_page(){
            if( ! current_user_can( 'manage_options' ) ) return;
            require( DM_KCS_KB_PATH . 'views/dm-kcs-kb_settings.php' );
        }

        public function enqueue_styles(){
            global $post;
            if ( is_a( $post, 'WP_Post' ) ) {
                $has_shortcode = has_shortcode( $post->post_content, 'dm_kcs_kb_add' ) || has_shortcode( $post->post_content, 'dm_kcs_kb_edit' );
                if ( $has_shortcode ) {
                    wp_enqueue_style( 'dm-kcs-kb-frontend', DM_KCS_KB_URL . 'assets/frontend.css', array(), DM_KCS_KB_VERSION );
                }
            }
            if( is_singular( 'dm-kcs-kb' )){
                wp_enqueue_style( 'dm-kcs-kb-single', DM_KCS_KB_URL . 'assets/single-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION );
            }
            if( is_post_type_archive( 'dm-kcs-kb' ) || is_tax( 'dm-kcs-kb-categories' )){
                wp_enqueue_style( 'dm-kcs-kb-archive', DM_KCS_KB_URL . 'assets/archive-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION );
            }
        }

        /**
         * Safe, standard WordPress Template Loader.
         * Checks if the active theme provides single-dm-kcs-kb.php before forcing the fallback.
         */
        public function load_custom_single_template( $tpl ){
            if ( is_singular( 'dm-kcs-kb' ) ) {
                $theme_template = locate_template( array( 'single-dm-kcs-kb.php' ) );
                if ( ! empty( $theme_template ) ) {
                    return $theme_template;
                }
                return DM_KCS_KB_PATH . 'views/templates/single-dm-kcs-kb.php';
            }
            return $tpl;
        }

        /**
         * Safe, standard WordPress Archive Template Loader.
         * Checks if the active theme provides archive-dm-kcs-kb.php before forcing the fallback.
         */
        public function load_custom_archive_template( $tpl ){
            if ( is_post_type_archive( 'dm-kcs-kb' ) || is_tax( 'dm-kcs-kb-categories' ) ) {
                $theme_template = locate_template( array( 'archive-dm-kcs-kb.php' ) );
                if ( ! empty( $theme_template ) ) {
                    return $theme_template;
                }
                return DM_KCS_KB_PATH . 'views/templates/archive-dm-kcs-kb.php';
            }
            return $tpl;
        }

        public static function activate(){
            load_plugin_textdomain( 'dm-kcs-kb', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
            require_once( plugin_dir_path( __FILE__ ) . 'post-types/class.dm-kcs-kb-cpt.php' );
            $cpt = new DM_KCS_KB_Post_Type();
            $cpt->create_post_type();
            $cpt->create_taxonomy();
            
            DM_KCS_KB_Post_Type::register_kcs_roles();
            
            flush_rewrite_rules();
        }

        public static function deactivate(){
            flush_rewrite_rules();
        }

        public static function uninstall(){
            global $wpdb;
            $wpdb->query( "DELETE FROM $wpdb->posts WHERE post_type = 'dm-kcs-kb'" );
            $wpdb->query( "DELETE FROM $wpdb->posts WHERE post_type = 'page' AND post_name IN ('submit-article', 'edit-article')" );
            
            require_once( plugin_dir_path( __FILE__ ) . 'post-types/class.dm-kcs-kb-cpt.php' );
            DM_KCS_KB_Post_Type::remove_kcs_roles();
        }
    }
}

new DM_KCS_KB();