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
                'dm_kcs_kb_archive_slug',
                esc_html__( 'Knowledgebase URL Slug', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_archive_slug_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section',
                array(
                    'label_for' => 'dm_kcs_kb_archive_slug'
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

            add_settings_field(
                'dm_kcs_kb_keywords_label',
                esc_html__( 'Keywords Label', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_keywords_label_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_keywords_label'
                )
            );

            add_settings_field(
                'dm_kcs_kb_keywords_required',
                esc_html__( 'Keywords Required', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_keywords_required_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_keywords_required'
                )
            );

            add_settings_field(
                'dm_kcs_kb_min_length',
                esc_html__( 'Minimum Required Field Length', 'dm-kcs-kb' ),
                array( $this, 'dm_kcs_kb_min_length_callback' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_article_section',
                array(
                    'label_for' => 'dm_kcs_kb_min_length'
                )
            );
        }

        public function dm_kcs_kb_display_author_callback(){
            $checked = isset( self::$options['dm_kcs_kb_display_author'] ) ? self::$options['dm_kcs_kb_display_author'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_author]"
                    id="dm_kcs_kb_display_author"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_display_author"><?php esc_html_e( 'Display author name in article metadata?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_display_last_editor_callback(){
            $checked = isset( self::$options['dm_kcs_kb_display_last_editor'] ) ? self::$options['dm_kcs_kb_display_last_editor'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_last_editor]"
                    id="dm_kcs_kb_display_last_editor"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_display_last_editor"><?php esc_html_e( 'Display last editor name in article metadata?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_display_creation_date_callback(){
            $checked = isset( self::$options['dm_kcs_kb_display_creation_date'] ) ? self::$options['dm_kcs_kb_display_creation_date'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_creation_date]"
                    id="dm_kcs_kb_display_creation_date"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_display_creation_date"><?php esc_html_e( 'Display original creation date in article metadata?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_display_last_edit_date_callback(){
            $checked = isset( self::$options['dm_kcs_kb_display_last_edit_date'] ) ? self::$options['dm_kcs_kb_display_last_edit_date'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_display_last_edit_date]"
                    id="dm_kcs_kb_display_last_edit_date"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_display_last_edit_date"><?php esc_html_e( 'Display last edit date in article metadata?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_display_archive_field_callback( $args ){
            $selected = isset( self::$options['dm_kcs_kb_display_archive_field'] ) ? self::$options['dm_kcs_kb_display_archive_field'] : '';
            ?>
            <select
                id="dm_kcs_kb_display_archive_field"
                name="dm_kcs_kb_options[dm_kcs_kb_display_archive_field]">
                <?php foreach( $args['items'] as $item ): ?>
                <option value="<?php echo esc_attr( $item ); ?>" <?php selected( $item, $selected, true ); ?>>
                    <?php echo esc_html( ucfirst( $item ) ); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php
        }

        public function dm_kcs_kb_excerpt_length_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_excerpt_length'] ) ? self::$options['dm_kcs_kb_excerpt_length'] : '100';
            ?>
                <input
                type="number"
                name="dm_kcs_kb_options[dm_kcs_kb_excerpt_length]"
                id="dm_kcs_kb_excerpt_length"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_archive_slug_callback( $args ){
            $value = ! empty( self::$options['dm_kcs_kb_archive_slug'] ) ? self::$options['dm_kcs_kb_archive_slug'] : 'articles';
            ?>
                <code><?php echo esc_url( home_url( '/' ) ); ?></code>
                <input
                    type="text"
                    name="dm_kcs_kb_options[dm_kcs_kb_archive_slug]"
                    id="dm_kcs_kb_archive_slug"
                    value="<?php echo esc_attr( $value ); ?>"
                    placeholder="articles"
                />
                <code>/</code>
                <p class="description"><?php esc_html_e( 'Customize the URL directory where your Knowledgebase archive and articles appear (default: articles).', 'dm-kcs-kb' ); ?></p>
            <?php
        }

        public function dm_kcs_kb_labels_callback(){
            ?>
            <p class="description"><?php esc_html_e( 'Section labels can be altered based on preference. For example, instead of "Issue" you may wish to label the section as "Symptoms."', 'dm-kcs-kb' ); ?></p>
            <p class="description"><?php esc_html_e( 'Additionally, fields can be selectively required. Unrequired, blank fields will be omitted from the published view.', 'dm-kcs-kb' ); ?></p>
            <?php
        }

        public function dm_kcs_kb_issue_label_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_issue_label'] ) ? self::$options['dm_kcs_kb_issue_label'] : 'Issue';
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_issue_label]"
                id="dm_kcs_kb_issue_label"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_issue_required_callback( $args ){
            $checked = isset( self::$options['dm_kcs_kb_issue_required'] ) ? self::$options['dm_kcs_kb_issue_required'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_issue_required]"
                    id="dm_kcs_kb_issue_required"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_issue_required"><?php esc_html_e( 'Require an Issue before allowing publication?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_environment_label_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_environment_label'] ) ? self::$options['dm_kcs_kb_environment_label'] : 'Environment';
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_environment_label]"
                id="dm_kcs_kb_environment_label"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_environment_required_callback( $args ){
            $checked = isset( self::$options['dm_kcs_kb_environment_required'] ) ? self::$options['dm_kcs_kb_environment_required'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_environment_required]"
                    id="dm_kcs_kb_environment_required"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_environment_required"><?php esc_html_e( 'Require an Environment before allowing publication?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_cause_label_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_cause_label'] ) ? self::$options['dm_kcs_kb_cause_label'] : 'Cause';
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_cause_label]"
                id="dm_kcs_kb_cause_label"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_cause_required_callback( $args ){
            $checked = isset( self::$options['dm_kcs_kb_cause_required'] ) ? self::$options['dm_kcs_kb_cause_required'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_cause_required]"
                    id="dm_kcs_kb_cause_required"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_cause_required"><?php esc_html_e( 'Require a Cause before allowing publication?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_resolution_label_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_resolution_label'] ) ? self::$options['dm_kcs_kb_resolution_label'] : 'Resolution';
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_resolution_label]"
                id="dm_kcs_kb_resolution_label"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_resolution_required_callback( $args ){
            $checked = isset( self::$options['dm_kcs_kb_resolution_required'] ) ? self::$options['dm_kcs_kb_resolution_required'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_resolution_required]"
                    id="dm_kcs_kb_resolution_required"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_resolution_required"><?php esc_html_e( 'Require a Resolution before allowing publication?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_keywords_label_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_keywords_label'] ) ? self::$options['dm_kcs_kb_keywords_label'] : 'Keywords';
            ?>
                <input
                type="text"
                name="dm_kcs_kb_options[dm_kcs_kb_keywords_label]"
                id="dm_kcs_kb_keywords_label"
                value="<?php echo esc_attr( $value ); ?>"
                >
            <?php
        }

        public function dm_kcs_kb_keywords_required_callback( $args ){
            $checked = isset( self::$options['dm_kcs_kb_keywords_required'] ) ? self::$options['dm_kcs_kb_keywords_required'] : 0;
            ?>
                <input
                    type="checkbox"
                    name="dm_kcs_kb_options[dm_kcs_kb_keywords_required]"
                    id="dm_kcs_kb_keywords_required"
                    value="1"
                    <?php checked( 1, $checked, true ); ?>
                />
                <label for="dm_kcs_kb_keywords_required"><?php esc_html_e( 'Require Keywords before allowing publication?', 'dm-kcs-kb' ); ?></label>
            <?php
        }

        public function dm_kcs_kb_min_length_callback( $args ){
            $value = isset( self::$options['dm_kcs_kb_min_length'] ) ? self::$options['dm_kcs_kb_min_length'] : '10';
            ?>
                <input
                type="number"
                name="dm_kcs_kb_options[dm_kcs_kb_min_length]"
                id="dm_kcs_kb_min_length"
                value="<?php echo esc_attr( $value ); ?>"
                min="0"
                step="1"
                >
                <p class="description"><?php esc_html_e( 'Minimum character count required for mandatory sections (to prevent "N/A" entries).', 'dm-kcs-kb' ); ?></p>
            <?php
        }

        public function dm_kcs_kb_validate( $input ){
            $new_input = array();
            
            $text_fields = array(
                'dm_kcs_kb_issue_label'       => esc_html__( 'Issue', 'dm-kcs-kb' ),
                'dm_kcs_kb_environment_label' => esc_html__( 'Environment', 'dm-kcs-kb' ),
                'dm_kcs_kb_cause_label'       => esc_html__( 'Cause', 'dm-kcs-kb' ),
                'dm_kcs_kb_resolution_label'  => esc_html__( 'Resolution', 'dm-kcs-kb' ),
                'dm_kcs_kb_keywords_label'    => esc_html__( 'Keywords', 'dm-kcs-kb' )
            );

            foreach ( $text_fields as $field_key => $default_label ) {
                if ( isset( $input[ $field_key ] ) && ! empty( trim( $input[ $field_key ] ) ) ) {
                    $new_input[ $field_key ] = sanitize_text_field( $input[ $field_key ] );
                } else {
                    $new_input[ $field_key ] = $default_label;
                }
            }

            $checkboxes = array(
                'dm_kcs_kb_display_author',
                'dm_kcs_kb_display_last_editor',
                'dm_kcs_kb_display_creation_date',
                'dm_kcs_kb_display_last_edit_date',
                'dm_kcs_kb_issue_required',
                'dm_kcs_kb_environment_required',
                'dm_kcs_kb_cause_required',
                'dm_kcs_kb_resolution_required',
                'dm_kcs_kb_keywords_required'
            );

            foreach ( $checkboxes as $checkbox_key ) {
                $new_input[ $checkbox_key ] = ! empty( $input[ $checkbox_key ] ) ? 1 : 0;
            }

            $new_input['dm_kcs_kb_excerpt_length'] = isset( $input['dm_kcs_kb_excerpt_length'] ) ? absint( $input['dm_kcs_kb_excerpt_length'] ) : 100;
            $new_input['dm_kcs_kb_min_length']     = isset( $input['dm_kcs_kb_min_length'] ) ? absint( $input['dm_kcs_kb_min_length'] ) : 10;

            if ( isset( $input['dm_kcs_kb_display_archive_field'] ) ) {
                $new_input['dm_kcs_kb_display_archive_field'] = sanitize_text_field( $input['dm_kcs_kb_display_archive_field'] );
            }

            // Sanitize and track changes to the Knowledgebase URL slug
            $old_slug = ! empty( self::$options['dm_kcs_kb_archive_slug'] ) ? self::$options['dm_kcs_kb_archive_slug'] : 'articles';
            $new_slug = ! empty( $input['dm_kcs_kb_archive_slug'] ) ? sanitize_title( $input['dm_kcs_kb_archive_slug'] ) : 'articles';
            if ( empty( $new_slug ) ) {
                $new_slug = 'articles';
            }
            $new_input['dm_kcs_kb_archive_slug'] = $new_slug;

            if ( $old_slug !== $new_slug ) {
                update_option( 'dm_kcs_kb_flush_rewrite', 1 );
            }

            return $new_input;
        }
    }
}