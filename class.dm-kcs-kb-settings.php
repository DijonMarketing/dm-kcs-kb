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
                esc_html__( 'Article Sections Options', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_labels_callback' ),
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
                'dm_kcs_kb_issue_label',
                esc_html__( 'Issue Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_issue_label_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_issue_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_issue_required',
                esc_html__( 'Issue Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_issue_required_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_issue_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_environment_label',
                esc_html__( 'Environment Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_environment_label_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_environment_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_environment_required',
                esc_html__( 'Environment Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_environment_required_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_environment_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_cause_label',
                esc_html__( 'Cause Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_cause_label_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_cause_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_cause_required',
                esc_html__( 'Cause Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_cause_required_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_cause_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_resolution_label',
                esc_html__( 'Resolution Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_resolution_label_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_resolution_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_resolution_required',
                esc_html__( 'Resolution Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_resolution_required_callback' ),
                'dm_kcs_kb_page2',
                'dm_kcs_kb_second_section',
                array(
                    'label_for' => 'dm_kcs_kb_resolution_required'
                )
            );
        }

        public function dm_kcs_kb_shortcode_callback(){
            ?>
            <span><?php esc_html_e( 'Use the shortcode [dm_kcs_kb] to display the slider in any page/post/widget', 'dm-kcs-kb' ); ?></span>
            <?php
        }

        public function dm_kcs_kb_labels_callback(){
            ?>
            <span><?php esc_html_e( 'Section labels can be altered based on preference. For example, instead of "Issue" it could be "Symptoms."', 'dm-kcs-kb' ); ?></span>
            <br />
            <span><?php esc_html_e( 'Additionally, fields can be selectively required. Unrequired, blank fields will be omitted from the published view.', 'dm-kcs-kb' ); ?></span>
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

        public function dm_kcs_kb_issue_required_callback( $args ){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_issue_required]"
                    id="dm_kcs_kb_issue_required"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_issue_required'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_issue_required'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_issue_required"><?php esc_html_e( 'Require an Issue before allowing publication?', 'mv-slider' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_environment_label_callback( $args ){
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_environment_label]"
                id="dm_kcs_kb_environment_label"
                value="<?php echo isset( self::$options['dm_kcs_kb_environment_label'] ) ? esc_attr( self::$options['dm_kcs_kb_environment_label'] ) : 'Environment'; ?>"
                >
            <?php
        }

        public function dm_kcs_kb_environment_required_callback( $args ){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_environment_required]"
                    id="dm_kcs_kb_environment_required"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_environment_required'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_environment_required'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_environment_required"><?php esc_html_e( 'Require an Environment before allowing publication?', 'mv-slider' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_cause_label_callback( $args ){
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_cause_label]"
                id="dm_kcs_kb_cause_label"
                value="<?php echo isset( self::$options['dm_kcs_kb_cause_label'] ) ? esc_attr( self::$options['dm_kcs_kb_cause_label'] ) : 'Cause'; ?>"
                >
            <?php
        }

        public function dm_kcs_kb_cause_required_callback( $args ){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_cause_required]"
                    id="dm_kcs_kb_cause_required"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_cause_required'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_cause_required'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_cause_required"><?php esc_html_e( 'Require a Cause before allowing publication?', 'mv-slider' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_resolution_label_callback( $args ){
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_resolution_label]"
                id="dm_kcs_kb_resolution_label"
                value="<?php echo isset( self::$options['dm_kcs_kb_resolution_label'] ) ? esc_attr( self::$options['dm_kcs_kb_resolution_label'] ) : 'Resolution'; ?>"
                >
            <?php
        }

        public function dm_kcs_kb_resolution_required_callback( $args ){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_resolution_required]"
                    id="dm_kcs_kb_resolution_required"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_resolution_required'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_resolution_required'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_resolution_required"><?php esc_html_e( 'Require a Resolution before allowing publication?', 'mv-slider' ); ?></label>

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
                    case 'dm_kcs_kb_environment_label':
                        if( empty( $value )){
                            $value = esc_html__( 'Environment', 'dm-kcs-kb' );
                        }
                        $new_input[$key] = sanitize_text_field( $value );
                    break;
                    case 'dm_kcs_kb_cause_label':
                        if( empty( $value )){
                            $value = esc_html__( 'Cause', 'dm-kcs-kb' );
                        }
                        $new_input[$key] = sanitize_text_field( $value );
                    break;
                    case 'dm_kcs_kb_resolution_label':
                        if( empty( $value )){
                            $value = esc_html__( 'Resolution', 'dm-kcs-kb' );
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

