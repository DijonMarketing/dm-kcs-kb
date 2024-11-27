<?php

class DM_KCS_KB_Widget extends WP_Widget{
    public function __construct(){
        $widget_options = array(
            'description' => __( 'Related articles', 'dm-kcs-kb' )
        );

        parent::__construct(
            'dm-kcs-kb',
            'KCS Articles',
            $widget_options
        );

        add_action(
            'widgets_init', function(){
                register_widget(
                    'DM_KCS_KB_Widget'
                );
            }
        );

        if( is_active_widget( false, false, $this->id_base ) ){
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
        }
    }

    public function enqueue(){
        wp_enqueue_style(
            'dm-kcs-kb-style-css',
            DM_KCS_KB_URL . 'assets/frontend.css',
            array(),
            DM_KCS_KB_VERSION,
            'all'
        );
    }

    public function form( $instance ){
        $title = isset( $instance['title'] ) ? $instance['title'] : '';
        $number = isset( $instance['number'] ) ? (int) $instance['number'] : 5;
        $image = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

        ?>
            <p>
                <label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php esc_html_e( 'Title', 'dm-kcs-kb' ); ?>:</label>
                <input type="text" class="widefat" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name( 'title' ); ?>" value="<?php echo esc_attr( $title ); ?>">
            </p>

            <p>
                <label for="<?php echo $this->get_field_id( 'number' ); ?>"><?php esc_html_e( 'Number of articles to show', 'dm-kcs-kb' ); ?>:</label>
                <input type="number" class="tiny-text" id="<?php echo $this->get_field_id( 'number' ); ?>" name="<?php echo $this->get_field_name( 'number' ); ?>" step="1" min="1" size="3" value="<?php echo esc_attr( $number ); ?>">
            </p>

            <p>
                <input type="checkbox" class="checkbox" id="<?php echo $this->get_field_id( 'image' ); ?>" name="<?php echo $this->get_field_name( 'image' ); ?>" <?php checked( $image ) ?>>
                <label for="<?php echo $this->get_field_id( 'image' ); ?>"><?php esc_html_e( 'Display featured image?', 'dm-kcs-kb' ); ?></label>
            </p>
        <?php


    }

    public function widget( $args, $instance ){
        if ( is_single( 'dm-kcs-kb' ) ){
            $title = ! empty( $instance['title'] ) ? $instance['title'] : '';
            $number = ! empty( $instance['number'] ) ? $instance['number'] : 5;
            $image = isset( $instance['image'] ) ? $instance['image'] : false;

            echo $args['before_widget'];
            echo $args['before_title'] . $title . $args['after_title'];

            require( DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php' );

            echo $args['after_widget'];
        }
    }

    public function update( $new_instance, $old_instance ){
        $instance = $old_instance;

        $instance['title'] = sanitize_text_field( $new_instance['title'] );
        $instance['number'] = (int) $new_instance['number'];
        $instance['image'] = !empty( $new_instance['image'] ) ? 1 : 0;

        return $instance;
    }
}