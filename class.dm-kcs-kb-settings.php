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
                'dm_kcs_kb_display_section',
                esc_html__( 'Display Options', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page1'
            );

            add_settings_section(
                'dm_kcs_kb_article_section',
                esc_html__( 'Article Sections Options', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_labels_callback' ),
                'dm_kcs_kb_page1'
            );

            add_settings_field(
                'dm_kcs_kb_display_author',
                esc_html__( 'Display Author', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_display_author_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section'
            );

            add_settings_field(
                'dm_kcs_kb_display_last_editor',
                esc_html__( 'Display Last Editor', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_display_last_editor_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section'
            );

            add_settings_field(
                'dm_kcs_kb_display_creation_date',
                esc_html__( 'Display Creation Date', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_display_creation_date_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section'
            );

            add_settings_field(
                'dm_kcs_kb_display_last_edit_date',
                esc_html__( 'Display Last Edit Date', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_display_last_edit_date_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section'
            );

            add_settings_field(
                'dm_kcs_kb_display_archive_field',
                esc_html__( 'Display Excerpt', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_display_archive_field_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section',
                array(
                    'items' => array(
                        'issue',
                        'environment',
                        'cause',
                        'resolution',
                    ),
                    'label_for' => 'dm_kcs_kb_display_archive_field'
                )
            );

            add_settings_field(
                'dm_kcs_kb_excerpt_length',
                esc_html__( 'Excerpt Length', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_excerpt_length_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section',
                array(
                    'label_for' => 'dm_kcs_kb_excerpt_length'
                )
            );

            add_settings_field(
                'dm_kcs_kb_issue_label',
                esc_html__( 'Issue Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_issue_label_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_issue_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_issue_required',
                esc_html__( 'Issue Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_issue_required_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_issue_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_environment_label',
                esc_html__( 'Environment Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_environment_label_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_environment_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_environment_required',
                esc_html__( 'Environment Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_environment_required_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_environment_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_cause_label',
                esc_html__( 'Cause Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_cause_label_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_cause_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_cause_required',
                esc_html__( 'Cause Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_cause_required_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_cause_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_resolution_label',
                esc_html__( 'Resolution Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_resolution_label_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_resolution_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_resolution_required',
                esc_html__( 'Resolution Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_resolution_required_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_resolution_required'
                )
            );
        }

        public function dm_kcs_kb_display_author_callback(){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_author]"
                    id="dm_kcs_kb_display_author"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_display_author'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_display_author'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_display_author"><?php esc_html_e( 'Display author name in article metadata?', 'dm-kcs-kb' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_display_last_editor_callback(){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_last_editor]"
                    id="dm_kcs_kb_display_last_editor"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_display_last_editor'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_display_last_editor'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_display_last_editor"><?php esc_html_e( 'Display last editor name in article metadata?', 'dm-kcs-kb' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_display_creation_date_callback(){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_creation_date]"
                    id="dm_kcs_kb_display_creation_date"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_display_creation_date'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_display_creation_date'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_display_creation_date"><?php esc_html_e( 'Display original creation date in article metadata?', 'dm-kcs-kb' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_display_last_edit_date_callback(){
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_last_edit_date]"
                    id="dm_kcs_kb_display_last_edit_date"
                    value="1"
                    <?php
                        if( isset( self::$options['dm_kcs_kb_display_last_edit_date'] ) ){
                            checked( "1", self::$options['dm_kcs_kb_display_last_edit_date'], true );
                        }
                    ?>
                />
                <label for="dm_kcs_kb_display_last_edit_date"><?php esc_html_e( 'Display last edit date in article metadata?', 'dm-kcs-kb' ); ?></label>

            <?php
        }

        public function dm_kcs_kb_display_archive_field_callback( $args ){
            ?>
            <select
                id="dm_kcs_kb_display_archive_field"
                name="dm_kcs_kb_options[dm_kcs_kb_display_archive_field]">
                <?php
                    foreach( $args['items'] as $item ):
                ?>
                <option value="<?php echo esc_attr( $item ); ?>"
                    <?php
                    isset ( self::$options['dm_kcs_kb_display_archive_field'] ) ? selected( $item, self::$options['dm_kcs_kb_display_archive_field'], true ) : '';
                    ?>
                >
                    <?php echo esc_html( ucfirst( $item ) ); ?>
                <?php
                    endforeach;
                ?>
            </select>
            <?php
        }

        public function dm_kcs_kb_excerpt_length_callback( $args ){
            ?>
                <input
                type="number"
                name="dm_kcs_kb_options[dm_kcs_kb_excerpt_length]"
                id="dm_kcs_kb_excerpt_length"
                value="<?php echo isset( self::$options['dm_kcs_kb_excerpt_length'] ) ? esc_attr( self::$options['dm_kcs_kb_excerpt_length'] ) : '100'; ?>"
                >
            <?php
        }

        public function dm_kcs_kb_labels_callback(){
            ?>
            <span><?php esc_html_e( 'Section labels can be altered based on preference. For example, instead of "Issue" you may wish to label the section as "Symptoms."', 'dm-kcs-kb' ); ?></span>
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
                <label for="dm_kcs_kb_issue_required"><?php esc_html_e( 'Require an Issue before allowing publication?', 'dm-kcs-kb' ); ?></label>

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
                <label for="dm_kcs_kb_environment_required"><?php esc_html_e( 'Require an Environment before allowing publication?', 'dm-kcs-kb' ); ?></label>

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
                <label for="dm_kcs_kb_cause_required"><?php esc_html_e( 'Require a Cause before allowing publication?', 'dm-kcs-kb' ); ?></label>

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
                <label for="dm_kcs_kb_resolution_required"><?php esc_html_e( 'Require a Resolution before allowing publication?', 'dm-kcs-kb' ); ?></label>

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

