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

            // $this->load_textdomain();

			$this->define_constants(); 

            // require_once( DM_KCS_KB_PATH . "functions/functions.php" );

            // require_once( DM_KCS_KB_PATH . "post-types/class.dm-kcs-kb-cpt.php" );
            // $DMKCSKBPostType = new DM_KCS_KB_Post_Type();

            // require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-shortcode.php" );
            // $DMKCSKBShortcode = new DM_KCS_KB_Shortcode();

            // require_once( DM_KCS_KB_PATH . "shortcodes/class.dm-kcs-kb-edit-shortcode.php" );
            // $DMKCSKBEditShortcode = new DM_KCS_KB_Edit_Shortcode();

            // add_action( 'wp_enqueue_scripts', array( $this, 'register_scripts' ), 999 );

            // add_filter( 'single_template', array( $this, 'load_custom_single_template' ) );
            			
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

        /**
         * Activate the plugin
         */
        public static function activate(){
            // update_option('rewrite_rules', '' );

            // global $wpdb;

            // $table_name = $wpdb->prefix . "dmkcskbmeta";

            // $dmkcskb_db_version = get_option( 'dm_kcs_kb_db_version' ) ;

            // if( empty( $dmkcskb_db_version ) ){
            //     $query = "
            //         CREATE TABLE $table_name (
            //             meta_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            //             article_id bigint(20) NOT NULL DEFAULT '0',
            //             meta_key varchar(255) DEFAULT NULL,
            //             meta_value longtext,
            //             PRIMARY KEY  (meta_id),
            //             KEY article_id (article_id),
            //             KEY meta_key (meta_key))
            //             ENGINE=InnoDB DEFAULT CHARSET=utf8;";
                
            //     require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
            //     dbDelta( $query );

            //     $dmkcskb_db_version = DM_KCS_KB_VERSION;
            //     add_option( 'dm_kcs_kb_db_version', $dmkcskb_db_version );
            // }

            // if( $wpdb->get_row( "SELECT post_name FROM {$wpdb->prefix}posts WHERE post_name = 'submit-article'" ) === null ){
                
            //     $current_user = wp_get_current_user();

            //     $page = array(
            //         'post_title'    => __('Submit Article', 'dm-kcs-kb' ),
            //         'post_name' => 'submit-article',
            //         'post_status'   => 'publish',
            //         'post_author'   => $current_user->ID,
            //         'post_type' => 'page',
            //         'post_content'  => '<!-- wp:shortcode -->[dm_kcs_kb]<!-- /wp:shortcode -->'
            //     );
            //     wp_insert_post( $page );
            // }

            // if( $wpdb->get_row( "SELECT post_name FROM {$wpdb->prefix}posts WHERE post_name = 'edit-article'" ) === null ){
                
            //     $current_user = wp_get_current_user();

            //     $page = array(
            //         'post_title'    => __('Edit Article', 'dm-kcs-kb' ),
            //         'post_name' => 'edit-article',
            //         'post_status'   => 'publish',
            //         'post_author'   => $current_user->ID,
            //         'post_type' => 'page',
            //         'post_content'  => '<!-- wp:shortcode -->[dm_kcs_kb_edit]<!-- /wp:shortcode -->'
            //     );
            //     wp_insert_post( $page );
            // }
        }

        /**
         * Deactivate the plugin
         */
        public static function deactivate(){
            // flush_rewrite_rules();
            // unregister_post_type( 'dm-kcs-kb' );
        }        

        /**
         * Uninstall the plugin
         */
        public static function uninstall(){
            // delete_option( 'dm_kcs_kb_db_version' );

            // global $wpdb;

            // $wpdb->query(
            //     "DELETE FROM $wpdb->posts
            //     WHERE post_type = 'dm-kcs-kb'"
            // );

            // $wpdb->query(
            //     "DELETE FROM $wpdb->posts
            //     WHERE post_type = 'page'
            //     AND post_name IN( 'submit-article', 'edit-article' )"
            // );

            // $wpdb->query( $wpdb->prepare(
            //     "DROP TABLE IF EXISTS %s",
            //     $wpdb->prefix . 'dmkcskbnmeta'
            // ));            

        }  
        
        // public function register_scripts(){
        //     wp_register_script( 'custom_js', DM_KCS_KB_URL . 'assets/jquery.custom.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
        //     wp_register_script( 'validate_js', DM_KCS_KB_URL . 'assets/jquery.validate.min.js', array( 'jquery' ), MDM_KCS_KB_VERSION, true );
        //     if( is_singular( 'dm-kcs-kb' )){
        //         wp_enqueue_style( 'dm-kcs-kb', DM_KCS_KB_URL . 'assets/style.css', array(), DM_KCS_KB_VERSION, 'all' );
        //     }
        // }

        // public function load_custom_single_template( $tpl ){
        //     if( is_singular( 'dm-kcs-kb' ) ){
        //         $tpl = DM_KCS_KB_PATH . 'views/templates/single-dm-kcs-kb.php';
        //     }
        //     return $tpl;
        // }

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