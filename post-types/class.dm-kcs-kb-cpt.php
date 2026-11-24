<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Post_Type' ) ) {
    class DM_KCS_KB_Post_Type {

        private static $saving_compiled_content = false;

        public function __construct() {
            add_action( 'init', array( $this, 'create_post_type' ) );
            add_action( 'init', array( $this, 'create_taxonomy' ) );
            add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );

            add_action( 'save_post_dm-kcs-kb', array( $this, 'save_post' ), 10, 2 );
            add_action( 'wp_restore_post_revision', array( $this, 'sync_kcs_fields_on_revision_restore' ), 10, 2 );

            add_action( 'pre_get_posts', array( $this, 'add_cpt_author' ) );
            add_filter( 'the_title', array( $this, 'prepend_flag_to_title' ), 10, 2 );

            // Admin List Table Columns & Flagged Filter (edit.php?post_type=dm-kcs-kb)
            add_filter( 'manage_dm-kcs-kb_posts_columns', array( $this, 'add_admin_columns' ) );
            add_action( 'manage_dm-kcs-kb_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );
            add_filter( 'manage_edit-dm-kcs-kb_sortable_columns', array( $this, 'register_sortable_admin_columns' ) );
            add_action( 'pre_get_posts', array( $this, 'apply_admin_default_sort' ) );
            add_action( 'restrict_manage_posts', array( $this, 'render_admin_flagged_filter' ) );
            add_action( 'pre_get_posts', array( $this, 'apply_admin_flagged_filter' ) );
        }

        /**
         * Adds scannable Article ID, Flagged status, and Last Modified columns to KCS Articles -> All Articles.
         */
        public function add_admin_columns( $columns ) {
            $new_columns = array();
            foreach ( $columns as $key => $label ) {
                if ( $key === 'title' ) {
                    $new_columns['kcs_article_id'] = esc_html__( 'ID', 'dm-kcs-kb' );
                }
                $new_columns[ $key ] = $label;
                if ( $key === 'title' ) {
                    $new_columns['kcs_flagged'] = esc_html__( 'Flagged', 'dm-kcs-kb' );
                }
                if ( $key === 'date' ) {
                    $new_columns['kcs_last_modified'] = esc_html__( 'Last Modified', 'dm-kcs-kb' );
                }
            }
            if ( ! isset( $new_columns['kcs_last_modified'] ) ) {
                $new_columns['kcs_last_modified'] = esc_html__( 'Last Modified', 'dm-kcs-kb' );
            }
            return $new_columns;
        }

        /**
         * Renders the Article ID, Flagged badge, and Last Modified timestamp/editor inside the wp-admin list table.
         */
        public function render_admin_columns( $column, $post_id ) {
            if ( $column === 'kcs_article_id' ) {
                echo '<code>' . esc_html( $post_id ) . '</code>';
            } elseif ( $column === 'kcs_flagged' ) {
                $is_flagged = get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) === '1';
                if ( $is_flagged ) {
                    echo '<span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:9999px;background:#fff5f5;border:1px solid #fc8181;color:#c53030;font-size:11px;font-weight:600;">&#9873; ' . esc_html__( 'Flagged', 'dm-kcs-kb' ) . '</span>';
                } else {
                    echo '<span style="color:#8c8f94;">&mdash;</span>';
                }
            } elseif ( $column === 'kcs_last_modified' ) {
                $modified_date = get_the_modified_date( 'Y/m/d', $post_id );
                $modified_time = get_the_modified_time( 'g:i a', $post_id );
                $editor_name   = '';
                $last_id       = get_post_meta( $post_id, '_edit_last', true );

                if ( $last_id ) {
                    $last_user = get_userdata( $last_id );
                    if ( $last_user && ! empty( $last_user->display_name ) ) {
                        $editor_name = $last_user->display_name;
                    }
                }
                if ( $editor_name === '' ) {
                    $editor_name = get_the_modified_author();
                }

                printf(
                    '%1$s at %2$s',
                    esc_html( $modified_date ),
                    esc_html( $modified_time )
                );

                if ( ! empty( $editor_name ) ) {
                    printf(
                        '<br><span style="color:#646970;font-size:12px;">%1$s %2$s</span>',
                        esc_html__( 'by', 'dm-kcs-kb' ),
                        esc_html( $editor_name )
                    );
                }
            }
        }

        /**
         * Allows sorting the wp-admin KCS Articles table by Article ID and Last Modified date.
         */
        public function register_sortable_admin_columns( $columns ) {
            $columns['kcs_article_id']    = 'ID';
            $columns['kcs_last_modified'] = 'modified';
            return $columns;
        }

        /**
         * Defaults the wp-admin KCS Articles table to sort by Last Modified (most recent first)
         * unless another column sort order is explicitly chosen.
         */
        public function apply_admin_default_sort( $query ) {
            if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'dm-kcs-kb' ) {
                return;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP admin list table sort query.
            if ( empty( $_GET['orderby'] ) ) {
                $query->set( 'orderby', 'post_modified' );
                $query->set( 'order', 'DESC' );
            }
        }

        /**
         * Renders a Flagged Articles filter dropdown in wp-admin -> KCS Articles -> All Articles.
         */
        public function render_admin_flagged_filter( $post_type ) {
            if ( $post_type !== 'dm-kcs-kb' ) {
                return;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP admin list table filter dropdown.
            $selected = isset( $_GET['kcs_flagged_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['kcs_flagged_filter'] ) ) : '';
            ?>
            <label for="filter-by-kcs-flagged" class="screen-reader-text"><?php esc_html_e( 'Filter by KCS flag status', 'dm-kcs-kb' ); ?></label>
            <select name="kcs_flagged_filter" id="filter-by-kcs-flagged">
                <option value=""><?php esc_html_e( 'All Flag Statuses', 'dm-kcs-kb' ); ?></option>
                <option value="flagged" <?php selected( $selected, 'flagged' ); ?>><?php esc_html_e( 'Flagged Only', 'dm-kcs-kb' ); ?></option>
                <option value="unflagged" <?php selected( $selected, 'unflagged' ); ?>><?php esc_html_e( 'Unflagged Only', 'dm-kcs-kb' ); ?></option>
            </select>
            <?php
        }

        /**
         * Filters the wp-admin KCS Articles list table when the Flagged filter dropdown is used.
         */
        public function apply_admin_flagged_filter( $query ) {
            if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'dm-kcs-kb' ) {
                return;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP admin list table filter query.
            $filter = isset( $_GET['kcs_flagged_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['kcs_flagged_filter'] ) ) : '';
            if ( $filter === 'flagged' ) {
                $meta_query   = (array) $query->get( 'meta_query' );
                $meta_query[] = array(
                    'key'   => '_dm_kcs_kb_flagged',
                    'value' => '1',
                );
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin KCS list table flagged filter.
                $query->set( 'meta_query', $meta_query );
            } elseif ( $filter === 'unflagged' ) {
                $meta_query   = (array) $query->get( 'meta_query' );
                $meta_query[] = array(
                    'relation' => 'OR',
                    array(
                        'key'     => '_dm_kcs_kb_flagged',
                        'value'   => '1',
                        'compare' => '!=',
                    ),
                    array(
                        'key'     => '_dm_kcs_kb_flagged',
                        'compare' => 'NOT EXISTS',
                    ),
                );
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin KCS list table unflagged filter.
                $query->set( 'meta_query', $meta_query );
            }
        }

        public function create_post_type() {
            $options = get_option( 'dm_kcs_kb_options', array() );
            $slug    = ! empty( $options['dm_kcs_kb_archive_slug'] ) ? sanitize_title( $options['dm_kcs_kb_archive_slug'] ) : 'articles';

            register_post_type(
                'dm-kcs-kb',
                array(
                    'label'               => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    'description'         => esc_html__( 'KCS Articles compliant with WP 7.0 and Abilities API mapping', 'dm-kcs-kb' ),
                    'labels'              => array(
                        'name'          => esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article', 'dm-kcs-kb' ),
                    ),
                    'public'              => true,
                    'capability_type'     => 'article',
                    'map_meta_cap'        => true,
                    'capabilities'        => array(
                        'edit_post'              => 'edit_article',
                        'read_post'              => 'read_article',
                        'delete_post'            => 'delete_article',
                        'edit_posts'             => 'edit_articles',
                        'edit_others_posts'      => 'edit_others_articles',
                        'publish_posts'          => 'publish_articles',
                        'read_private_posts'     => 'read_private_articles',
                        'delete_posts'           => 'delete_articles',
                        'delete_private_posts'   => 'delete_private_articles',
                        'delete_published_posts' => 'delete_published_articles',
                        'delete_others_posts'    => 'delete_others_articles',
                        'edit_private_posts'     => 'edit_private_articles',
                        'edit_published_posts'   => 'edit_published_articles',
                        'create_posts'           => 'edit_articles',
                    ),
                    'supports'            => array(
                        'title',
                        'editor',
                        'author',
                        'thumbnail',
                        'revisions',
                    ),
                    'rewrite'             => array( 'slug' => $slug ),
                    'hierarchical'        => false,
                    'show_ui'             => true,
                    'show_in_menu'        => false,
                    'show_in_admin_bar'   => true,
                    'show_in_nav_menus'   => true,
                    'can_export'          => true,
                    'has_archive'         => true,
                    'exclude_from_search' => false,
                    'publicly_queryable'  => true,
                    'show_in_rest'        => true,
                    'rest_base'           => 'kcs-articles',
                    'menu_icon'           => 'dashicons-media-document',
                )
            );

            if ( get_option( 'dm_kcs_kb_flush_rewrite' ) ) {
                flush_rewrite_rules();
                delete_option( 'dm_kcs_kb_flush_rewrite' );
            }
        }

        public function create_taxonomy() {
            register_taxonomy(
                'dm-kcs-kb-categories',
                'dm-kcs-kb',
                array(
                    'labels'            => array(
                        'name'          => esc_html__( 'KCS Article Categories', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'KCS Article Category', 'dm-kcs-kb' ),
                    ),
                    'hierarchical'      => true,
                    'show_in_rest'      => true,
                    'rest_base'         => 'kcs-categories',
                    'public'            => true,
                    'show_admin_column' => true,
                )
            );

            register_taxonomy(
                'dm-kcs-kb-tags',
                'dm-kcs-kb',
                array(
                    'labels'            => array(
                        'name'          => esc_html__( 'Keywords', 'dm-kcs-kb' ),
                        'singular_name' => esc_html__( 'Keyword', 'dm-kcs-kb' ),
                    ),
                    'hierarchical'      => false,
                    'show_in_rest'      => true,
                    'rest_base'         => 'kcs-keywords',
                    'public'            => true,
                    'show_admin_column' => true,
                    'rewrite'           => array( 'slug' => 'keywords' ),
                )
            );
        }

        public function add_cpt_author( $query ) {
            if ( ! is_admin() && $query->is_author() && $query->is_main_query() ) {
                $query->set( 'post_type', array( 'dm-kcs-kb', 'post' ) );
            }
        }

        public function add_meta_boxes() {
            add_meta_box(
                'dm_kcs_kb_meta_box',
                esc_html__( 'KCS Article Fields', 'dm-kcs-kb' ),
                array( $this, 'add_inner_meta_boxes' ),
                'dm-kcs-kb',
                'normal',
                'high'
            );
        }

        public function add_inner_meta_boxes( $post ) {
            require DM_KCS_KB_PATH . 'views/dm-kcs-kb_metabox.php';
        }

        public function prepend_flag_to_title( $title, $post_id = 0 ) {
            if ( is_admin() || ! in_the_loop() || ! $post_id ) {
                return $title;
            }

            if ( strpos( $title, 'kcs-title-flag' ) !== false ) {
                return $title;
            }

            global $post;
            if ( is_a( $post, 'WP_Post' ) && ( has_shortcode( $post->post_content, 'dm_kcs_kb_edit' ) || has_shortcode( $post->post_content, 'dm_kcs_kb_add' ) ) ) {
                return $title;
            }

            if ( get_post_type( $post_id ) !== 'dm-kcs-kb' ) {
                return $title;
            }

            if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
                return $title;
            }

            if ( get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) !== '1' ) {
                return $title;
            }

            $tooltip = esc_attr__( 'Flagged for review — proceed with caution or update this article', 'dm-kcs-kb' );
            $flag    = sprintf(
                '<span class="kcs-title-flag" title="%s" style="color: #e53e3e; margin-right: 6px;">&#9873;</span>',
                $tooltip
            );

            return $flag . $title;
        }

        /**
         * Centralized Strict HTML Whitelist for KCS rich-text fields.
         */
        public static function get_strict_html_whitelist() {
            return array(
                'p'      => array(),
                'br'     => array(),
                'strong' => array(),
                'b'      => array(),
                'em'     => array(),
                'i'      => array(),
                'ul'     => array(),
                'ol'     => array(),
                'li'     => array(),
                'img'    => array(
                    'src'    => array(),
                    'alt'    => array(),
                    'title'  => array(),
                    'width'  => array(),
                    'height' => array(),
                ),
                'a'      => array(
                    'href'   => array(),
                    'title'  => array(),
                    'target' => array(),
                ),
            );
        }

        /**
         * Unwraps [caption] shortcodes and <figure>/<figcaption> wrappers so KCS article
         * images remain clean, standalone <img> tags without extra container markup.
         */
        public static function sanitize_kcs_field_html( $raw_val ) {
            $html = (string) $raw_val;

            if ( stripos( $html, '[caption' ) !== false ) {
                $html = preg_replace_callback(
                    '/\[caption\b[^\]]*\](.*?)\[\/caption\]/is',
                    function( $matches ) {
                        if ( preg_match( '/(?:<a\b[^>]*>\s*)?<img\b[^>]*>(?:\s*<\/a>)?/is', $matches[1], $img_match ) ) {
                            return $img_match[0];
                        }
                        return '';
                    },
                    $html
                );
            }

            if ( stripos( $html, '<figcaption' ) !== false ) {
                $html = preg_replace( '/<figcaption\b[^>]*>.*?<\/figcaption>/is', '', $html );
            }
            if ( stripos( $html, '<figure' ) !== false ) {
                $html = preg_replace( '/<\/?figure\b[^>]*>/i', '', $html );
            }

            $expanded_val = do_shortcode( $html );
            return wp_kses( $expanded_val, self::get_strict_html_whitelist() );
        }

        /**
         * Restores the four KCS postmeta fields and keywords whenever an admin restores
         * a previous article revision in WordPress's built-in Revisions UI.
         */
        public function sync_kcs_fields_on_revision_restore( $post_id, $revision_id ) {
            if ( get_post_type( $post_id ) !== 'dm-kcs-kb' ) {
                return;
            }

            $revision = get_post( $revision_id );
            if ( ! $revision || empty( $revision->post_content ) ) {
                return;
            }

            if ( preg_match_all( '/<h3>.*?<\/h3>\s*<div>(.*?)<\/div>/is', $revision->post_content, $matches ) && count( $matches[1] ) >= 4 ) {
                $field_keys = array(
                    'dm_kcs_kb_issue',
                    'dm_kcs_kb_environment',
                    'dm_kcs_kb_cause',
                    'dm_kcs_kb_resolution',
                );
                foreach ( $field_keys as $idx => $meta_key ) {
                    update_post_meta( $post_id, $meta_key, self::sanitize_kcs_field_html( $matches[1][ $idx ] ) );
                }
            }

            if ( preg_match( '/<!--\s*Keywords:\s*(.*?)\s*-->/is', $revision->post_content, $kw_match ) ) {
                $clean_kw = sanitize_text_field( wp_strip_all_tags( $kw_match[1] ) );
                $kw_array = array_filter( array_map( 'trim', explode( ',', $clean_kw ) ) );
                wp_set_object_terms( $post_id, $kw_array, 'dm-kcs-kb-tags' );
            }

            update_post_meta( $post_id, '_edit_last', get_current_user_id() );
        }

        /**
         * Registers the hierarchical KCS User Roles and assigns exact KCS Custom Capabilities.
         */
        public static function register_kcs_roles() {
            add_role( 'kcs_contributor', __( 'KCS Contributor', 'dm-kcs-kb' ), array(
                'read'                    => true,
                'upload_files'            => true,
                'edit_articles'           => true,
                'edit_published_articles' => true,
                'delete_articles'         => true,
            ) );

            add_role( 'kcs_editor', __( 'KCS Editor', 'dm-kcs-kb' ), array(
                'read'                      => true,
                'upload_files'              => true,
                'edit_articles'             => true,
                'edit_others_articles'      => true,
                'edit_published_articles'   => true,
                'delete_articles'           => true,
                'delete_published_articles' => true,
            ) );

            add_role( 'kcs_coach', __( 'KCS Coach', 'dm-kcs-kb' ), array(
                'read'                      => true,
                'upload_files'              => true,
                'edit_articles'             => true,
                'edit_others_articles'      => true,
                'edit_published_articles'   => true,
                'publish_articles'          => true,
                'delete_articles'           => true,
                'delete_published_articles' => true,
            ) );

            add_role( 'kcs_admin', __( 'KCS Admin', 'dm-kcs-kb' ), array(
                'read'                      => true,
                'upload_files'              => true,
                'edit_articles'             => true,
                'edit_others_articles'      => true,
                'edit_published_articles'   => true,
                'publish_articles'          => true,
                'delete_articles'           => true,
                'delete_published_articles' => true,
                'delete_others_articles'    => true,
                'manage_options'            => true,
                'edit_private_articles'     => true,
                'read_private_articles'     => true,
                'delete_private_articles'   => true,
            ) );

            $admin_role = get_role( 'administrator' );
            if ( $admin_role ) {
                $admin_role->add_cap( 'edit_articles' );
                $admin_role->add_cap( 'edit_others_articles' );
                $admin_role->add_cap( 'edit_published_articles' );
                $admin_role->add_cap( 'publish_articles' );
                $admin_role->add_cap( 'delete_articles' );
                $admin_role->add_cap( 'delete_published_articles' );
                $admin_role->add_cap( 'delete_others_articles' );
                $admin_role->add_cap( 'edit_private_articles' );
                $admin_role->add_cap( 'read_private_articles' );
                $admin_role->add_cap( 'delete_private_articles' );
            }
        }

        public static function remove_kcs_roles() {
            remove_role( 'kcs_contributor' );
            remove_role( 'kcs_editor' );
            remove_role( 'kcs_coach' );
            remove_role( 'kcs_admin' );
        }

        public static function compile_searchable_post_content( $issue, $environment, $cause, $resolution, $keywords ) {
            $options           = get_option( 'dm_kcs_kb_options', array() );
            $issue_label       = ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : 'Issue';
            $environment_label = ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : 'Environment';
            $cause_label       = ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : 'Cause';
            $resolution_label  = ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : 'Resolution';

            $content  = '<!-- KCS Article Structure Start -->';
            $content .= "\n<h3>" . esc_html( $issue_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $issue ) . '</div>';
            $content .= "\n<h3>" . esc_html( $environment_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $environment ) . '</div>';
            $content .= "\n<h3>" . esc_html( $cause_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $cause ) . '</div>';
            $content .= "\n<h3>" . esc_html( $resolution_label ) . '</h3>';
            $content .= "\n<div>" . wp_kses_post( $resolution ) . '</div>';

            if ( ! empty( $keywords ) ) {
                $content .= "\n<!-- Keywords: " . esc_html( $keywords ) . ' -->';
            }
            $content .= "\n<!-- KCS Article Structure End -->";

            return $content;
        }

        public static function save_post( $post_id, $post ) {
            $nonce = isset( $_POST['dm_kcs_kb_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'dm_kcs_kb_nonce' ) ) {
                return;
            }

            if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                return;
            }

            if ( self::$saving_compiled_content ) {
                return;
            }

            $post_type_object = get_post_type_object( $post->post_type );
            if ( ! $post_type_object || ! current_user_can( $post_type_object->cap->edit_post, $post_id ) ) {
                return;
            }

            $meta_fields = array(
                'dm_kcs_kb_issue',
                'dm_kcs_kb_environment',
                'dm_kcs_kb_cause',
                'dm_kcs_kb_resolution',
            );

            $saved_values = array();

            foreach ( $meta_fields as $field ) {
                if ( isset( $_POST[ $field ] ) ) {
                    $raw_val      = wp_kses_post( wp_unslash( $_POST[ $field ] ) );
                    $scrubbed_val = self::sanitize_kcs_field_html( $raw_val );
                    update_post_meta( $post_id, $field, $scrubbed_val );

                    $field_key                  = str_replace( 'dm_kcs_kb_', '', $field );
                    $saved_values[ $field_key ] = $scrubbed_val;
                }
            }

            $flagged_val = isset( $_POST['_dm_kcs_kb_flagged'] ) && sanitize_text_field( wp_unslash( $_POST['_dm_kcs_kb_flagged'] ) ) === '1' ? '1' : '0';
            update_post_meta( $post_id, '_dm_kcs_kb_flagged', $flagged_val );
            update_post_meta( $post_id, '_edit_last', get_current_user_id() );

            $keywords_string = '';
            if ( isset( $_POST['dm_kcs_kb_keywords'] ) ) {
                $raw_keywords              = sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_keywords'] ) );
                $stripped_tags             = wp_strip_all_tags( $raw_keywords );
                $only_words_and_separators = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $stripped_tags );
                $clean_keywords            = sanitize_text_field( $only_words_and_separators );

                $keywords_array = array_map( 'trim', explode( ',', $clean_keywords ) );
                $keywords_array = array_filter( $keywords_array );

                wp_set_object_terms( $post_id, $keywords_array, 'dm-kcs-kb-tags' );
                $keywords_string = implode( ', ', $keywords_array );
            } else {
                $terms = get_the_terms( $post_id, 'dm-kcs-kb-tags' );
                if ( $terms && ! is_wp_error( $terms ) ) {
                    $keywords_string = implode( ', ', wp_list_pluck( $terms, 'name' ) );
                }
            }

            $issue_val       = isset( $saved_values['issue'] ) ? $saved_values['issue'] : get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
            $environment_val = isset( $saved_values['environment'] ) ? $saved_values['environment'] : get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
            $cause_val       = isset( $saved_values['cause'] ) ? $saved_values['cause'] : get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
            $resolution_val  = isset( $saved_values['resolution'] ) ? $saved_values['resolution'] : get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );

            $compiled_content = self::compile_searchable_post_content( $issue_val, $environment_val, $cause_val, $resolution_val, $keywords_string );

            self::$saving_compiled_content = true;
            wp_update_post( array(
                'ID'           => $post_id,
                'post_content' => $compiled_content,
            ) );
            self::$saving_compiled_content = false;
        }
    }
}