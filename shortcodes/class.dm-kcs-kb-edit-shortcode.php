<?php

if ( ! class_exists( 'DM_KCS_KB_Edit_Shortcode' ) ) {
    class DM_KCS_KB_Edit_Shortcode {

        public function __construct() {
            // Register the shortcode properly
            add_shortcode( 'dm_kcs_kb_edit', array( $this, 'render_shortcode' ) );
        }

        public function render_shortcode( $atts, $content = null ) {
            // Start output buffering
            ob_start();
            
            $view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_edit_shortcode.php';
            
            // Gracefully handle the view inclusion
            if ( file_exists( $view_path ) ) {
                require( $view_path );
                
                // Enqueue scripts dynamically only when the shortcode is used on the page
                wp_enqueue_script( 'custom_js' );
                wp_enqueue_script( 'validate_js' );
            } else {
                echo '<p>' . esc_html__( 'Error: Edit Article form is currently unavailable.', 'dm-kcs-kb' ) . '</p>';
            }

            // Return the buffered content to WordPress
            return ob_get_clean();
        }
    }
}