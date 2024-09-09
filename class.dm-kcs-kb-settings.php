<?php

if( ! class_exists( 'DM_KCS_KB_Settings' )){
    class DM_KCS_KB_Settings{

        public static $options;

        public function __construct(){
            self::$options = get_option( 'dm_kcs_kb_options' );
            add_action( 'admin_init', array( $this, 'admin_init') );
        }

        public function admin_init(){

            register_setting( 'dm_kcs_kb_group', 'dm_kcs_kb_options', array( $this, 'dm_kcs_kb_validate' ) );

            add_settings_section(
                'dm_kcs_kb_main_section',
                esc_html__( 'How does it work?', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page1'
            );

            add_settings_section(
                'dm_kcs_kb_second_section',
                esc_html__( 'Other Plugin Options', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page2'
            );

            add_settings_field(
                'dm_kcs_kb_shortcode',
                esc_html__( 'Shortcode', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_shortcode_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_main_section'
            );

            add_settings_field(
                'dm_kcs_kb_title',
                esc_html__( 'Issue Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_issue_label_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_issue_label'
                )
            );
        }

        public function dm_kcs_kb_shortcode_callback(){
            ?>
            <span><?php esc_html_e( 'Use the shortcode [dm_kcs_kb] to display the slider in any page/post/widget', 'dm-kcs-kb' ); ?></span>
            <?php
        }

        public function dm_kcs_kb_issue_label_callback( $args ){
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_issue_label]"
                id="dm_kcs_kb_issue_label"
                value="<?php echo isset( self::$options['dm_kcs_kb_issue_label'] ) ? esc_attr( self::$options['dm_kcs_kb_issue_label'] ) : 'Issue'; ?>"
                >
            <?php
        }

        public function dm_kcs_kb_validate( $input ){
            $new_input = array();
            foreach( $input as $key => $value ){
                switch ($key){
                    case 'dm_kcs_kb_issue_label':
                        if( empty( $value )){
                            $value = esc_html__( 'Issue', 'dm-kcs-kb' );
                        }
                        $new_input[$key] = sanitize_text_field( $value );
                    break;
                    default:
                        $new_input[$key] = sanitize_text_field( $value );
                    break;
                }
            }
            return $new_input;
        }

    }
}

