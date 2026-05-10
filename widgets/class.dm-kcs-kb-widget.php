<?php

if ( ! class_exists( 'DM_KCS_KB_Widget' ) ) {
    class DM_KCS_KB_Widget extends WP_Widget {

        public function __construct() {
            $widget_options = array(
                'classname'   => 'dm_kcs_kb_widget',
                'description' => esc_html__( 'Related articles', 'dm-kcs-kb' )
            );

            parent::__construct(
                'dm-kcs-kb-widget', // Base ID
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ), // Name
                $widget_options
            );

            // Properly hook our enqueue function
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_widget_styles' ) );
        }

        public function enqueue_widget_styles() {
            // Only enqueue if the widget is actually active on the page AND we are on a single KCS article
            if ( is_active_widget( false, false, $this->id_base, true ) && is_singular( 'dm-kcs-kb' ) ) {
                wp_enqueue_style(
                    'dm-kcs-kb-widget-style',
                    DM_KCS_KB_URL . 'assets/frontend.css',
                    array(),
                    DM_KCS_KB_VERSION,
                    'all'
                );
            }
        }

        public function form( $instance ) {
            $title  = isset( $instance['title'] ) ? $instance['title'] : '';
            $number = isset( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            ?>
                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'dm-kcs-kb' ); ?>:</label>
                    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
                </p>

                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"><?php esc_html_e( 'Number of articles to show', 'dm-kcs-kb' ); ?>:</label>
                    <input type="number" class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>" step="1" min="1" size="3" value="<?php echo esc_attr( $number ); ?>">
                </p>

                <p>
                    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'image' ) ); ?>" <?php checked( $image ); ?>>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>"><?php esc_html_e( 'Display featured image?', 'dm-kcs-kb' ); ?></label>
                </p>
            <?php
        }

        public function widget( $args, $instance ) {
            // Restrict this widget so it only appears on single KCS article pages
            if ( is_singular( 'dm-kcs-kb' ) ) {
                
                // apply_filters('widget_title') allows themes to properly hook into and style the widget title
                $title  = ! empty( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : '';
                $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
                $image  = isset( $instance['image'] ) ? $instance['image'] : false;

                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped (Args are provided by the theme securely)
                echo $args['before_widget']; 
                
                if ( ! empty( $title ) ) {
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $args['before_title'] . esc_html( $title ) . $args['after_title']; 
                }

                $widget_view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php';
                
                // Safely check if the view file exists before requiring it
                if ( file_exists( $widget_view_path ) ) {
                    require( $widget_view_path );
                }

                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $args['after_widget']; 
            }
        }

        public function update( $new_instance, $old_instance ) {
            $instance = $old_instance;

            $instance['title']  = sanitize_text_field( $new_instance['title'] );
            $instance['number'] = absint( $new_instance['number'] );
            $instance['image']  = ! empty( $new_instance['image'] ) ? 1 : 0;

            return $instance;
        }
    }
}

// Hook the widget registration properly outside the class definition
add_action( 'widgets_init', function() {
    register_widget( 'DM_KCS_KB_Widget' );
});