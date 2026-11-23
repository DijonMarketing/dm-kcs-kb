<?php

if ( ! class_exists( 'DM_KCS_KB_Edit_Shortcode' ) ) {
    class DM_KCS_KB_Edit_Shortcode {

        public function __construct() {
            add_shortcode( 'dm_kcs_kb_edit', array( $this, 'render_shortcode' ) );
        }

        public function render_shortcode( $atts, $content = null ) {
            $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

            // Enqueue the native WordPress Media Uploader bound to this KCS Article ID
            if ( $post_id && current_user_can( 'edit_post', $post_id ) ) {
                wp_enqueue_media( array( 'post' => $post_id ) );
            }

            ob_start();
            
            $view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_edit_shortcode.php';
            
            if ( file_exists( $view_path ) ) {
                require( $view_path );
                
                wp_enqueue_script( 'jquery-ui-autocomplete' );
                wp_enqueue_script( 'custom_js' );
                wp_enqueue_script( 'validate_js' );
            } else {
                echo '<p>' . esc_html__( 'Error: Edit Article form is currently unavailable.', 'dm-kcs-kb' ) . '</p>';
            }

            return ob_get_clean();
        }
    }
}