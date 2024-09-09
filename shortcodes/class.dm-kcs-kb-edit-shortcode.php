<?php

if( ! class_exists('DM_KCS_KB_Edit_Shortcode')){
    class DM_KCS_KB_Edit_Shortcode{
        public function __construct(){
            add_shortcode( 'dm_kcs_kb_edit', array( $this, 'add_shortcode' ) );
        }

        public function add_shortcode(){
            ob_start();
            require( DM_KCS_KB_PATH . 'views/dm-kcs-kb_edit_shortcode.php' );
            // wp_enqueue_script( 'custom_js' );
            // wp_enqueue_script( 'validate_js' );
            return ob_get_clean();
        }
    }
}
