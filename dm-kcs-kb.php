<?php

/**
* Plugin Name: KCS Knowledgebase
* Plugin URI: https://www.dijonmarketing.com/plugins/dm-kcs-kb/
* Description: Build a knowledgebase using all of the best practices of Knowledge Centered Support v6 as decribed by the Consortium for Service Innovation.
* Version: 0.0.0
* Requires at least: 5.6
* Requires PHP: 7.0
* Author: Dijon Marketing
* Author URI: https://www.dijonmarketing.com
* License: GPL v2 or later
* License URI: https://www.gnu.org/licenses/gpl-2.0.html
* Text Domain: dm-kcs-kb
* Domain Path: /languages
*/
/*
KCS Knowledgebase is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.

KCS Knowledgebase is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with KCS Knowledgebase. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if( !class_exists( 'DM_KCS_KB' )){

	class DM_KCS_KB{

		public function __construct(){

            $this->define_constants();

            add_action( 'init', array( $this , 'load_textdomain' ) );

            // require_once( DM_KCS_KB_PATH . "functions/functions.php" );

            add_action( 'admin_menu', array( $this, 'add_menu' ) );

            require_once( DM_KCS_KB_PATH . 'post-types/class.dm-kcs-kb-cpt.php' );
            $DMKCSKBPostType = new DM_KCS_KB_Post_Type();

            require_once( DM_KCS_KB_PATH . 'class.dm-kcs-kb-settings.php' );
            $DMKCSKBSettings = new DM_KCS_KB_Settings();

            require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-add-shortcode.php" );
            $DMKCSKBAddShortcode = new DM_KCS_KB_Add_Shortcode();

            require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-edit-shortcode.php" );
            $DMKCSKBEditShortcode = new DM_KCS_KB_Edit_Shortcode();

            require_once( DM_KCS_KB_PATH . 'widgets/class.dm-kcs-kb-widget.php' );
            $DMKCSKBWidget = new DM_KCS_KB_Widget();

            add_action( 'wp_enqueue_scripts', array( $this, 'register_scripts' ), 999 );

            add_filter( 'single_template', array( $this, 'load_custom_single_template' ) );
            add_filter( 'archive_template', array( $this, 'load_custom_archive_template' ) );


		}

		public function define_constants(){
            // Path/URL to root of this plugin, with trailing slash.
			define ( 'DM_KCS_KB_PATH', plugin_dir_path( __FILE__ ) );
            define ( 'DM_KCS_KB_URL', plugin_dir_url( __FILE__ ) );
            define ( 'DM_KCS_KB_VERSION', '0.0.0' );
		}

        public function load_textdomain(){
            load_plugin_textdomain(
                'dm-kcs-kb',
                false,
                dirname( plugin_basename( __FILE__ ) ) . '/languages/'
            );
        }

        public function add_menu(){
            add_menu_page(
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                'manage_options',
                'dm_kcs_kb_admin',
                array( $this, 'dm_kcs_kb_settings_page' ),
                'dashicons-media-document',
                5
            );

            add_submenu_page(
                'dm_kcs_kb_admin',
                esc_html__( 'Manage KCS Articles', 'dm-kcs-kb' ),
                esc_html__( 'Manage KCS Articles', 'dm-kcs-kb' ),
                'manage_options',
                'edit.php?post_type=dm-kcs-kb',
                null,
                null
            );

            add_submenu_page(
                'dm_kcs_kb_admin',
                esc_html__( 'KCS Article Categories', 'dm-kcs-kb' ),
                esc_html__( 'KCS Article Categories', 'dm-kcs-kb' ),
                'manage_options',
                'edit-tags.php?taxonomy=dm-kcs-kb-categories&post_type=dm-kcs-kb',
                null,
                null
            );

            add_submenu_page(
                'dm_kcs_kb_admin',
                esc_html__( 'Add New KCS Article', 'dm-kcs-kb' ),
                esc_html__( 'Add New KCS Article', 'dm-kcs-kb' ),
                'manage_options',
                'post-new.php?post_type=dm-kcs-kb',
                null,
                null
            );


        }

        public function dm_kcs_kb_settings_page(){
            if( ! current_user_can( 'manage_options' ) ){
                return;
            }

            if( isset( $_GET['settings-updated'] ) ){
                add_settings_error( 'dm_kcs_kb_options', 'dm_kcs_kb_message', esc_html__( 'Settings Saved', 'dm-kcs-kb' ), 'success' );
            }

            settings_errors( 'dm_kcs_kb_options' );

            require( DM_KCS_KB_PATH . 'views/dm-kcs-kb_settings.php' );
        }

        /**
         * Activate the plugin
         */
        public static function activate(){
            update_option('rewrite_rules', '' );

            global $wpdb;

            if( $wpdb->get_row( "SELECT post_name FROM {$wpdb->prefix}posts WHERE post_name = 'submit-article'" ) === null ){

                $current_user = wp_get_current_user();

                $page = array(
                    'post_title'    => __('KCS Knowledgebase Submit Article', 'dm-kcs-kb' ),
                    'post_name' => 'submit-article',
                    'post_status'   => 'publish',
                    'post_author'   => $current_user->ID,
                    'post_type' => 'page',
                    'post_content'  => '<!-- wp:shortcode -->[dm_kcs_kb_add]<!-- /wp:shortcode -->'
                );
                wp_insert_post( $page );
            }

            if( $wpdb->get_row( "SELECT post_name FROM {$wpdb->prefix}posts WHERE post_name = 'edit-article'" ) === null ){

                $current_user = wp_get_current_user();

                $page = array(
                    'post_title'    => __('KCS Knowledgebase Edit Article', 'dm-kcs-kb' ),
                    'post_name' => 'edit-article',
                    'post_status'   => 'publish',
                    'post_author'   => $current_user->ID,
                    'post_type' => 'page',
                    'post_content'  => '<!-- wp:shortcode -->[dm_kcs_kb_edit]<!-- /wp:shortcode -->'
                );
                wp_insert_post( $page );
            }

            remove_role( 'dm-kcs-kb-admin' );
            add_role( 'dm-kcs-kb-admin', 'KCS Admin', array(
                'read' => true,
                'create_articles' => true,
                'edit_articles' => true,
                'edit_others_articles' => true,
                'publish_articles' => true,
                'manage_categories' => true,
                'export' => true,
                'import' => true,
                'create_users' => true,
                'promote_users' => true,
                'delete_users' => true,
                'remove_users' => true,
                'edit_users' => true,
                )
            );

            remove_role( 'dm-kcs-kb-coach' );
            add_role( 'dm-kcs-kb-coach', 'KCS Coach', array(
                'read' => true,
                'create_articles' => true,
                'edit_articles' => true,
                'edit_others_articles' => true,
                'publish_articles' => true,
                'manage_categories' => true,
                'export' => true,
                'import' => true,
                )
            );

            remove_role( 'dm-kcs-kp-publisher' );
            add_role( 'dm-kcs-kb-publisher', 'KCS Publisher', array(
                'read' => true,
                'create_articles' => true,
                'edit_articles' => true,
                'edit_others_articles' => true,
                'publish_articles' => true,
                )
            );

            remove_role( 'dm-kcs-kb-contributor' );
            add_role( 'dm-kcs-kb-contributor', 'KCS Contributor', array(
                'read' => true,
                'create_articles' => true,
                'edit_articles' => true,
                )
            );
        }

        /**
         * Deactivate the plugin
         */
        public static function deactivate(){
            flush_rewrite_rules();
            unregister_post_type( 'dm-kcs-kb' );
        }

        /**
         * Uninstall the plugin
         */
        public static function uninstall(){
            global $wpdb;

            $wpdb->query(
                "DELETE FROM $wpdb->posts
                WHERE post_type = 'dm-kcs-kb'"
            );

            $wpdb->query(
                "DELETE FROM $wpdb->posts
                WHERE post_type = 'page'
                AND post_name IN( 'submit-article', 'edit-article' )"
            );

            remove_role('dm-kcs-kb-admin');
            remove_role('dm-kcs-kb-coach');
            remove_role('dm-kcs-kb-publisher');
            remove_role('dm-kcs-kb-contributor');
        }

        public function register_scripts(){
            wp_register_script( 'custom_js', DM_KCS_KB_URL . 'assets/jquery/jquery.slim.min.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
            wp_register_script( 'validate_js', DM_KCS_KB_URL . 'assets/jquery/jquery.slim.min.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );

            if( is_singular( 'dm-kcs-kb' )){
                wp_enqueue_style( 'dm-kcs-kb', DM_KCS_KB_URL . 'assets/single-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION, 'all' );
            }
            if( is_post_type_archive( 'dm-kcs-kb' )){
                wp_enqueue_style( 'dm-kcs-kb', DM_KCS_KB_URL . 'assets/archive-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION, 'all' );
            }
        }

        public function load_custom_single_template( $tpl ){
            if( is_singular( 'dm-kcs-kb' ) ){
                $tpl = DM_KCS_KB_PATH . 'views/templates/single-dm-kcs-kb.php';
            }
            return $tpl;
        }

        public function load_custom_archive_template( $tpl ){
            if( is_post_type_archive( 'dm-kcs-kb' ) ){
                $tpl = DM_KCS_KB_PATH . 'views/templates/archive-dm-kcs-kb.php';
            }
            return $tpl;
        }

	}
}

// Plugin Instantiation
if (class_exists( 'DM_KCS_KB' )){

    // Installation and uninstallation hooks
    register_activation_hook( __FILE__, array( 'DM_KCS_KB', 'activate'));
    register_deactivation_hook( __FILE__, array( 'DM_KCS_KB', 'deactivate'));
    register_uninstall_hook( __FILE__, array( 'DM_KCS_KB', 'uninstall' ) );

    // Instatiate the plugin class
    $dm_kcs_kb = new DM_KCS_KB();
}