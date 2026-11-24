<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Settings' ) ) {
    class DM_KCS_KB_Settings {

        public static $options;

        public function __construct() {
            self::$options = get_option( 'dm_kcs_kb_options', array() );
            add_action( 'admin_init', array( $this, 'admin_init' ) );
        }

        public function admin_init() {
            register_setting(
                'dm_kcs_kb_group',
                'dm_kcs_kb_options',
                array( $this, 'dm_kcs_kb_validate' )
            );

            add_settings_section(
                'dm_kcs_kb_main_section',
                esc_html__( 'KCS Structure & URL Settings', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page1'
            );

            add_settings_section(
                'dm_kcs_kb_validation_section',
                esc_html__( 'Required Fields & Validation', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page1'
            );

            add_settings_section(
                'dm_kcs_kb_display_section',
                esc_html__( 'Article & Archive Display Options', 'dm-kcs-kb' ),
                null,
                'dm_kcs_kb_page1'
            );

            add_settings_field(
                'dm_kcs_kb_archive_slug',
                esc_html__( 'Articles Archive Slug', 'dm-kcs-kb' ),
                array( $this, 'render_text_field' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_main_section',
                array(
                    'label_for'   => 'dm_kcs_kb_archive_slug',
                    'default'     => 'articles',
                    'description' => esc_html__( 'Base URL slug for KCS Articles (default: articles).', 'dm-kcs-kb' ),
                )
            );

            $label_fields = array(
                'dm_kcs_kb_issue_label'       => array( esc_html__( 'Issue Field Label', 'dm-kcs-kb' ), 'Issue' ),
                'dm_kcs_kb_environment_label' => array( esc_html__( 'Environment Field Label', 'dm-kcs-kb' ), 'Environment' ),
                'dm_kcs_kb_cause_label'       => array( esc_html__( 'Cause Field Label', 'dm-kcs-kb' ), 'Cause' ),
                'dm_kcs_kb_resolution_label'  => array( esc_html__( 'Resolution Field Label', 'dm-kcs-kb' ), 'Resolution' ),
                'dm_kcs_kb_keywords_label'    => array( esc_html__( 'Keywords Field Label', 'dm-kcs-kb' ), 'Keywords' ),
            );

            foreach ( $label_fields as $key => $info ) {
                add_settings_field(
                    $key,
                    $info[0],
                    array( $this, 'render_text_field' ),
                    'dm_kcs_kb_page1',
                    'dm_kcs_kb_main_section',
                    array(
                        'label_for' => $key,
                        'default'   => $info[1],
                    )
                );
            }

            $required_fields = array(
                'dm_kcs_kb_issue_required'       => esc_html__( 'Require Issue Field', 'dm-kcs-kb' ),
                'dm_kcs_kb_environment_required' => esc_html__( 'Require Environment Field', 'dm-kcs-kb' ),
                'dm_kcs_kb_cause_required'       => esc_html__( 'Require Cause Field', 'dm-kcs-kb' ),
                'dm_kcs_kb_resolution_required'  => esc_html__( 'Require Resolution Field', 'dm-kcs-kb' ),
                'dm_kcs_kb_keywords_required'    => esc_html__( 'Require Keywords Field', 'dm-kcs-kb' ),
            );

            foreach ( $required_fields as $key => $label ) {
                add_settings_field(
                    $key,
                    $label,
                    array( $this, 'render_checkbox_field' ),
                    'dm_kcs_kb_page1',
                    'dm_kcs_kb_validation_section',
                    array(
                        'label_for' => $key,
                    )
                );
            }

            add_settings_field(
                'dm_kcs_kb_min_length',
                esc_html__( 'Minimum Field Character Length', 'dm-kcs-kb' ),
                array( $this, 'render_number_field' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_validation_section',
                array(
                    'label_for' => 'dm_kcs_kb_min_length',
                    'default'   => 10,
                )
            );

            $display_checkboxes = array(
                'dm_kcs_kb_display_creation_date'  => esc_html__( 'Display Creation Date', 'dm-kcs-kb' ),
                'dm_kcs_kb_display_author'         => esc_html__( 'Display Author', 'dm-kcs-kb' ),
                'dm_kcs_kb_display_last_edit_date' => esc_html__( 'Display Last Edited Date', 'dm-kcs-kb' ),
                'dm_kcs_kb_display_last_editor'    => esc_html__( 'Display Last Editor', 'dm-kcs-kb' ),
            );

            foreach ( $display_checkboxes as $key => $label ) {
                add_settings_field(
                    $key,
                    $label,
                    array( $this, 'render_checkbox_field' ),
                    'dm_kcs_kb_page1',
                    'dm_kcs_kb_display_section',
                    array(
                        'label_for' => $key,
                    )
                );
            }

            add_settings_field(
                'dm_kcs_kb_display_archive_field',
                esc_html__( 'Archive Excerpt Source Field', 'dm-kcs-kb' ),
                array( $this, 'render_archive_field_select' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section',
                array(
                    'label_for' => 'dm_kcs_kb_display_archive_field',
                )
            );

            add_settings_field(
                'dm_kcs_kb_excerpt_length',
                esc_html__( 'Archive Excerpt Character Length', 'dm-kcs-kb' ),
                array( $this, 'render_number_field' ),
                'dm_kcs_kb_page1',
                'dm_kcs_kb_display_section',
                array(
                    'label_for' => 'dm_kcs_kb_excerpt_length',
                    'default'   => 100,
                )
            );
        }

        public function render_text_field( $args ) {
            $id      = $args['label_for'];
            $default = isset( $args['default'] ) ? $args['default'] : '';
            $value   = isset( self::$options[ $id ] ) && self::$options[ $id ] !== '' ? self::$options[ $id ] : $default;
            ?>
            <input
                type="text"
                id="<?php echo esc_attr( $id ); ?>"
                name="dm_kcs_kb_options[<?php echo esc_attr( $id ); ?>]"
                value="<?php echo esc_attr( $value ); ?>"
                class="regular-text"
            />
            <?php if ( ! empty( $args['description'] ) ) : ?>
                <p class="description"><?php echo esc_html( $args['description'] ); ?></p>
            <?php endif; ?>
            <?php
        }

        public function render_checkbox_field( $args ) {
            $id      = $args['label_for'];
            $checked = ! empty( self::$options[ $id ] );
            ?>
            <input
                type="checkbox"
                id="<?php echo esc_attr( $id ); ?>"
                name="dm_kcs_kb_options[<?php echo esc_attr( $id ); ?>]"
                value="1"
                <?php checked( $checked ); ?>
            />
            <?php
        }

        public function render_number_field( $args ) {
            $id      = $args['label_for'];
            $default = isset( $args['default'] ) ? absint( $args['default'] ) : 10;
            $value   = isset( self::$options[ $id ] ) ? absint( self::$options[ $id ] ) : $default;
            ?>
            <input
                type="number"
                id="<?php echo esc_attr( $id ); ?>"
                name="dm_kcs_kb_options[<?php echo esc_attr( $id ); ?>]"
                value="<?php echo esc_attr( $value ); ?>"
                min="0"
                step="1"
                class="small-text"
            />
            <?php
        }

        public function render_archive_field_select( $args ) {
            $id      = $args['label_for'];
            $current = isset( self::$options[ $id ] ) ? self::$options[ $id ] : 'issue';
            $choices = array(
                'issue'       => esc_html__( 'Issue', 'dm-kcs-kb' ),
                'environment' => esc_html__( 'Environment', 'dm-kcs-kb' ),
                'cause'       => esc_html__( 'Cause', 'dm-kcs-kb' ),
                'resolution'  => esc_html__( 'Resolution', 'dm-kcs-kb' ),
            );
            ?>
            <select id="<?php echo esc_attr( $id ); ?>" name="dm_kcs_kb_options[<?php echo esc_attr( $id ); ?>]">
                <?php foreach ( $choices as $val => $label ) : ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $current, $val ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
        }

        public function dm_kcs_kb_validate( $input ) {
            $new_input = array();
            $input     = is_array( $input ) ? $input : array();

            $old_slug = isset( self::$options['dm_kcs_kb_archive_slug'] ) ? sanitize_title( self::$options['dm_kcs_kb_archive_slug'] ) : 'articles';
            $new_slug = ! empty( $input['dm_kcs_kb_archive_slug'] ) ? sanitize_title( wp_unslash( $input['dm_kcs_kb_archive_slug'] ) ) : 'articles';
            $new_input['dm_kcs_kb_archive_slug'] = $new_slug;

            if ( $new_slug !== $old_slug ) {
                update_option( 'dm_kcs_kb_flush_rewrite', 1 );
            }

            $text_keys = array(
                'dm_kcs_kb_issue_label'       => 'Issue',
                'dm_kcs_kb_environment_label' => 'Environment',
                'dm_kcs_kb_cause_label'       => 'Cause',
                'dm_kcs_kb_resolution_label'  => 'Resolution',
                'dm_kcs_kb_keywords_label'    => 'Keywords',
            );

            foreach ( $text_keys as $key => $default ) {
                $val               = isset( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : '';
                $new_input[ $key ] = $val !== '' ? $val : $default;
            }

            $checkbox_keys = array(
                'dm_kcs_kb_issue_required',
                'dm_kcs_kb_environment_required',
                'dm_kcs_kb_cause_required',
                'dm_kcs_kb_resolution_required',
                'dm_kcs_kb_keywords_required',
                'dm_kcs_kb_display_creation_date',
                'dm_kcs_kb_display_author',
                'dm_kcs_kb_display_last_edit_date',
                'dm_kcs_kb_display_last_editor',
            );

            foreach ( $checkbox_keys as $key ) {
                $new_input[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
            }

            $new_input['dm_kcs_kb_min_length']     = isset( $input['dm_kcs_kb_min_length'] ) ? absint( $input['dm_kcs_kb_min_length'] ) : 10;
            $new_input['dm_kcs_kb_excerpt_length'] = isset( $input['dm_kcs_kb_excerpt_length'] ) ? absint( $input['dm_kcs_kb_excerpt_length'] ) : 100;

            $allowed_fields = array( 'issue', 'environment', 'cause', 'resolution' );
            $selected_field = isset( $input['dm_kcs_kb_display_archive_field'] ) ? sanitize_text_field( wp_unslash( $input['dm_kcs_kb_display_archive_field'] ) ) : 'issue';
            $new_input['dm_kcs_kb_display_archive_field'] = in_array( $selected_field, $allowed_fields, true ) ? $selected_field : 'issue';

            return $new_input;
        }
    }
}