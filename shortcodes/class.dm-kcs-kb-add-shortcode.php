<?php

if ( ! class_exists( 'DM_KCS_KB_Add_Shortcode' ) ) {
    class DM_KCS_KB_Add_Shortcode {

        public function __construct() {
            add_shortcode( 'dm_kcs_kb_add', array( $this, 'render_shortcode' ) );
        }

        public function render_shortcode( $atts, $content = null ) {
            // Enqueue the native WordPress Media Uploader modal for frontend screenshot uploads
            if ( current_user_can( 'edit_articles' ) ) {
                wp_enqueue_media();
            }

            ob_start();
            
            $view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_add_shortcode.php';
            
            if ( file_exists( $view_path ) ) {
                require( $view_path );
                
                wp_enqueue_script( 'jquery-ui-autocomplete' );
                wp_enqueue_script( 'custom_js' );
                wp_enqueue_script( 'validate_js' );
            } else {
                echo '<p>' . esc_html__( 'Error: Add Article form is currently unavailable.', 'dm-kcs-kb' ) . '</p>';
            }

            return ob_get_clean();
        }
    }
}