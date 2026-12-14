<?php
/**
 * Plugin Name:       KCS Knowledgebase
 * Plugin URI:        https://www.dijonmarketing.com/plugins-and-themes/dm-kcs-kb/
 * Description:       Build a knowledgebase using all of the best practices of Knowledge-Centered Success (KCS v6) as described by the Consortium for Service Innovation.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Dijon Marketing
 * Author URI:        https://www.dijonmarketing.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dm-kcs-kb
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB' ) ) {

    class DM_KCS_KB {

        public function __construct() {
            $this->define_constants();

            register_activation_hook( __FILE__, array( 'DM_KCS_KB', 'activate' ) );
            register_deactivation_hook( __FILE__, array( 'DM_KCS_KB', 'deactivate' ) );
            register_uninstall_hook( __FILE__, array( 'DM_KCS_KB', 'uninstall' ) );

            require_once DM_KCS_KB_PATH . 'post-types/class.dm-kcs-kb-cpt.php';
            require_once DM_KCS_KB_PATH . 'class.dm-kcs-kb-settings.php';
            require_once DM_KCS_KB_PATH . 'shortcodes/class.dm-kcs-kb-add-shortcode.php';
            require_once DM_KCS_KB_PATH . 'shortcodes/class.dm-kcs-kb-edit-shortcode.php';
            require_once DM_KCS_KB_PATH . 'widgets/class.dm-kcs-kb-widget.php';
            require_once DM_KCS_KB_PATH . 'admin/class.dm-kcs-kb-import-export.php';

            new DM_KCS_KB_Post_Type();
            new DM_KCS_KB_Settings();
            new DM_KCS_KB_Add_Shortcode();
            new DM_KCS_KB_Edit_Shortcode();
            new DM_KCS_KB_Import_Export();

            add_action( 'init', array( $this, 'init_plugin' ), 5 );
            add_action( 'admin_menu', array( $this, 'add_menu' ) );
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 999 );
            add_filter( 'single_template', array( $this, 'load_custom_single_template' ) );
            add_filter( 'archive_template', array( $this, 'load_custom_archive_template' ) );
            add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_links' ) );
            add_action( 'wp_ajax_dm_kcs_kb_toggle_flag', array( $this, 'ajax_toggle_article_flag' ) );

            // Per-article Media Upload directory routing & KCS role upload capability bridge
            add_filter( 'user_has_cap', array( $this, 'grant_kcs_media_upload_cap' ), 10, 4 );
            add_filter( 'upload_dir', array( $this, 'filter_kcs_upload_dir' ) );
            add_filter( 'ajax_query_attachments_args', array( $this, 'filter_kcs_media_library_modal' ) );
            add_filter( 'wp_read_image_metadata', array( $this, 'strip_auto_image_caption_metadata' ), 10, 2 );
            add_filter( 'disable_captions', array( $this, 'disable_kcs_editor_captions' ) );
            add_filter( 'manage_media_columns', array( $this, 'add_media_kcs_folder_column' ) );
            add_action( 'manage_media_custom_column', array( $this, 'render_media_kcs_folder_column' ), 10, 2 );
            add_action( 'restrict_manage_posts', array( $this, 'render_admin_media_kcs_folder_filter' ) );
            add_action( 'pre_get_posts', array( $this, 'apply_admin_media_list_kcs_folder_filter' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_media_folder_filter_script' ) );
        }

        /**
         * Resolves the active KCS upload folder ('149' or 'pending-1') from POST/REQUEST/Referer,
         * or returns an empty string if this request is not a KCS frontend upload.
         */
        private function get_active_kcs_upload_folder() {
            $article_id = null;

            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only routing context for upload directory & modal scoping.
            if ( isset( $_REQUEST['kcs_article_id'] ) ) {
                $article_id = absint( $_REQUEST['kcs_article_id'] );
            } elseif ( isset( $_REQUEST['post_id'] ) && get_post_type( absint( $_REQUEST['post_id'] ) ) === 'dm-kcs-kb' ) {
                $article_id = absint( $_REQUEST['post_id'] );
            } elseif ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
                $referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
                if ( strpos( $referer, '/edit-article' ) !== false ) {
                    $query_str = wp_parse_url( $referer, PHP_URL_QUERY );
                    if ( $query_str ) {
                        parse_str( $query_str, $ref_params );
                        if ( ! empty( $ref_params['post'] ) ) {
                            $article_id = absint( $ref_params['post'] );
                        }
                    }
                } elseif ( strpos( $referer, '/submit-article' ) !== false ) {
                    $article_id = 0;
                }
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            if ( $article_id === null ) {
                return '';
            }

            if ( $article_id > 0 && get_post_type( $article_id ) === 'dm-kcs-kb' ) {
                return (string) $article_id;
            }

            if ( is_user_logged_in() ) {
                return 'pending-' . get_current_user_id();
            }

            return '';
        }

        /**
         * Routes KCS screenshot uploads into /wp-content/uploads/kcs-articles/{article-id}/
         * (or /wp-content/uploads/kcs-articles/pending-{user_id}/ before a new article is saved).
         */
        public function filter_kcs_upload_dir( $uploads ) {
            $folder = $this->get_active_kcs_upload_folder();
            if ( $folder === '' ) {
                return $uploads;
            }

            $subdir = '/kcs-articles/' . $folder;

            $uploads['subdir'] = $subdir;
            $uploads['path']   = $uploads['basedir'] . $subdir;
            $uploads['url']    = $uploads['baseurl'] . $subdir;

            return $uploads;
        }

        /**
         * Adds a "KCS Folder" column to Media -> Library (List View).
         */
        public function add_media_kcs_folder_column( $columns ) {
            $columns['kcs_article_folder'] = __( 'KCS Folder', 'dm-kcs-kb' );
            return $columns;
        }

        public function render_media_kcs_folder_column( $column_name, $attachment_id ) {
            if ( $column_name !== 'kcs_article_folder' ) {
                return;
            }
            $file = get_post_meta( $attachment_id, '_wp_attached_file', true );
            if ( $file && strpos( $file, 'kcs-articles/' ) === 0 ) {
                echo '<code>' . esc_html( dirname( $file ) ) . '/</code>';
            } else {
                echo '<span style="color:#8c8f94;">&mdash;</span>';
            }
        }

        /**
         * Scans /wp-content/uploads/kcs-articles/ for existing article subfolders.
         */
        private function get_existing_kcs_media_folders() {
            $uploads  = wp_upload_dir();
            $base_dir = trailingslashit( $uploads['basedir'] ) . 'kcs-articles';
            if ( ! is_dir( $base_dir ) ) {
                return array();
            }

            $entries = scandir( $base_dir );
            if ( ! is_array( $entries ) ) {
                return array();
            }

            $folders = array();
            foreach ( $entries as $entry ) {
                if ( $entry === '.' || $entry === '..' || ! is_dir( $base_dir . '/' . $entry ) ) {
                    continue;
                }
                $rel_path = 'kcs-articles/' . $entry;
                if ( ctype_digit( $entry ) ) {
                    $title = get_the_title( (int) $entry );
                    $label = $title
                        ? sprintf( 'kcs-articles/%s — %s', $entry, wp_html_excerpt( $title, 42, '…' ) )
                        : sprintf( 'kcs-articles/%s', $entry );
                } else {
                    $label = sprintf( 'kcs-articles/%s', $entry );
                }
                $folders[ $rel_path ] = $label;
            }

            uksort( $folders, 'strnatcmp' );
            return $folders;
        }

        /**
         * Renders the "All Media Folders" dropdown in Media -> Library (List View).
         */
        public function render_admin_media_kcs_folder_filter( $post_type ) {
            if ( $post_type !== 'attachment' ) {
                return;
            }
            $folders = $this->get_existing_kcs_media_folders();
            if ( empty( $folders ) ) {
                return;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP admin list table filter dropdown.
            $current = isset( $_GET['kcs_media_folder'] ) ? sanitize_text_field( wp_unslash( $_GET['kcs_media_folder'] ) ) : '';
            ?>
            <label for="filter-by-kcs-folder" class="screen-reader-text"><?php esc_html_e( 'Filter by KCS media folder', 'dm-kcs-kb' ); ?></label>
            <select name="kcs_media_folder" id="filter-by-kcs-folder">
                <option value=""><?php esc_html_e( 'All Media Folders', 'dm-kcs-kb' ); ?></option>
                <option value="kcs-articles" <?php selected( $current, 'kcs-articles' ); ?>><?php esc_html_e( 'All KCS Article Folders (kcs-articles/)', 'dm-kcs-kb' ); ?></option>
                <?php foreach ( $folders as $folder_path => $folder_label ) : ?>
                    <option value="<?php echo esc_attr( $folder_path ); ?>" <?php selected( $current, $folder_path ); ?>>
                        <?php echo esc_html( $folder_label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
        }

        /**
         * Applies the KCS Article Folder filter to Media -> Library (List View).
         */
        public function apply_admin_media_list_kcs_folder_filter( $query ) {
            if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'attachment' ) {
                return;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard WP admin list table filter query.
            if ( ! empty( $_GET['kcs_media_folder'] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $folder = sanitize_text_field( wp_unslash( $_GET['kcs_media_folder'] ) );
                if ( strpos( $folder, 'kcs-articles' ) === 0 ) {
                    $meta_query   = (array) $query->get( 'meta_query' );
                    $meta_query[] = array(
                        'key'     => '_wp_attached_file',
                        'value'   => trailingslashit( $folder ),
                        'compare' => 'LIKE',
                    );
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin Media Library folder filter.
                    $query->set( 'meta_query', $meta_query );
                }
            }
        }

        /**
         * Injects the "KCS Article Folder" filter dropdown into WordPress's Backbone Media Grid View.
         */
        public function enqueue_admin_media_folder_filter_script( $hook ) {
            if ( $hook !== 'upload.php' ) {
                return;
            }
            $folders = $this->get_existing_kcs_media_folders();
            if ( empty( $folders ) ) {
                return;
            }

            $options_data = array(
                array( 'value' => '', 'label' => __( 'All Media Folders', 'dm-kcs-kb' ) ),
                array( 'value' => 'kcs-articles', 'label' => __( 'All KCS Article Folders (kcs-articles/)', 'dm-kcs-kb' ) ),
            );
            foreach ( $folders as $folder_path => $folder_label ) {
                $options_data[] = array(
                    'value' => $folder_path,
                    'label' => $folder_label,
                );
            }

            $inline_js = sprintf(
                '(function($){
                    if (typeof wp === "undefined" || !wp.media || !wp.media.view || !wp.media.view.AttachmentFilters) return;
                    var kcsFolders = %s;
                    var KcsFolderFilter = wp.media.view.AttachmentFilters.extend({
                        id: "kcs-media-grid-folder-filter",
                        createFilters: function() {
                            var filters = {};
                            _.each(kcsFolders, function(item, idx) {
                                filters["kcs_" + idx] = {
                                    text: item.label,
                                    props: { kcs_media_folder: item.value },
                                    priority: 10 + idx
                                };
                            });
                            this.filters = filters;
                        }
                    });
                    var OrigAttachmentsBrowser = wp.media.view.AttachmentsBrowser;
                    wp.media.view.AttachmentsBrowser = OrigAttachmentsBrowser.extend({
                        createToolbar: function() {
                            OrigAttachmentsBrowser.prototype.createToolbar.apply(this, arguments);
                            this.toolbar.set("kcsFolderFilter", new KcsFolderFilter({
                                controller: this.controller,
                                model: this.collection.props,
                                priority: -75
                            }).render());
                        }
                    });
                })(jQuery);',
                wp_json_encode( $options_data )
            );

            wp_add_inline_script( 'media-views', $inline_js );
        }

        /**
         * Prevents embedded EXIF/IPTC metadata from auto-populating the attachment Caption field.
         */
        public function strip_auto_image_caption_metadata( $meta, $file ) {
            if ( strpos( wp_normalize_path( $file ), '/kcs-articles/' ) !== false ) {
                $meta['caption'] = '';
                $meta['title']   = '';
            }
            return $meta;
        }

        /**
         * Prevents WordPress from wrapping inserted KCS article images in [caption] / <figure> markup.
         */
        public function disable_kcs_editor_captions( $disabled ) {
            if ( $this->get_active_kcs_upload_folder() !== '' ) {
                return true;
            }
            global $post;
            if ( is_a( $post, 'WP_Post' ) && $post->post_type === 'dm-kcs-kb' ) {
                return true;
            }
            return $disabled;
        }

        /**
         * Dynamically grants 'upload_files' capability to users who hold 'edit_articles'.
         */
        public function grant_kcs_media_upload_cap( $allcaps, $caps, $args, $user ) {
            if ( ! empty( $allcaps['edit_articles'] ) && empty( $allcaps['upload_files'] ) ) {
                $allcaps['upload_files'] = true;
            }
            return $allcaps;
        }

        /**
         * Scopes the frontend Media Library modal to show only attachments belonging
         * to the current KCS article (or the current user's pending uploads).
         */
        public function filter_kcs_media_library_modal( $query ) {
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- WordPress core ajax_query_attachments_args handles nonce verification upstream.
            if ( ! empty( $_REQUEST['query']['kcs_media_folder'] ) ) {
                $selected_folder = sanitize_text_field( wp_unslash( $_REQUEST['query']['kcs_media_folder'] ) );
                if ( strpos( $selected_folder, 'kcs-articles' ) === 0 ) {
                    $meta_query   = isset( $query['meta_query'] ) && is_array( $query['meta_query'] ) ? $query['meta_query'] : array();
                    $meta_query[] = array(
                        'key'     => '_wp_attached_file',
                        'value'   => trailingslashit( $selected_folder ),
                        'compare' => 'LIKE',
                    );
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin Media Library modal folder filter.
                    $query['meta_query'] = $meta_query;
                }
                return $query;
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended

            $folder = $this->get_active_kcs_upload_folder();
            if ( $folder !== '' ) {
                if ( ctype_digit( $folder ) && (int) $folder > 0 ) {
                    $query['post_parent'] = (int) $folder;
                } else {
                    $query['author']      = get_current_user_id();
                    $query['post_parent'] = 0;
                }
            }
            return $query;
        }

        /**
         * Migrates any images uploaded to /kcs-articles/pending-{user_id}/ during new article
         * creation into /kcs-articles/{new_post_id}/ and rewrites <img> URLs cleanly.
         */
        public static function finalize_pending_article_uploads( $post_id, $user_id, $fields ) {
            $uploads     = wp_upload_dir();
            $pending_sub = '/kcs-articles/pending-' . absint( $user_id );
            $target_sub  = '/kcs-articles/' . absint( $post_id );
            $pending_dir = $uploads['basedir'] . $pending_sub;
            $target_dir  = $uploads['basedir'] . $target_sub;

            if ( is_dir( $pending_dir ) ) {
                wp_mkdir_p( $target_dir );
                if ( ! function_exists( 'WP_Filesystem' ) ) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                }
                WP_Filesystem();
                global $wp_filesystem;

                $files = scandir( $pending_dir );
                if ( is_array( $files ) ) {
                    foreach ( $files as $filename ) {
                        if ( $filename === '.' || $filename === '..' ) {
                            continue;
                        }
                        $src = $pending_dir . '/' . $filename;
                        $dst = $target_dir . '/' . $filename;
                        if ( is_file( $src ) && $wp_filesystem ) {
                            $wp_filesystem->move( $src, $dst, true );
                        }
                    }
                }
                if ( $wp_filesystem ) {
                    $wp_filesystem->rmdir( $pending_dir );
                }
            }

            $old_url_prefix = $uploads['baseurl'] . $pending_sub . '/';
            $new_url_prefix = $uploads['baseurl'] . $target_sub . '/';

            foreach ( $fields as $key => $val ) {
                if ( strpos( $val, $old_url_prefix ) !== false ) {
                    $fields[ $key ] = str_replace( $old_url_prefix, $new_url_prefix, $val );
                }
            }

            $pending_attachments = get_posts( array(
                'post_type'      => 'attachment',
                'post_status'    => 'inherit',
                'author'         => absint( $user_id ),
                'post_parent'    => 0,
                'posts_per_page' => 50,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Scoped to current author's unattached pending uploads.
                'meta_query'     => array(
                    array(
                        'key'     => '_wp_attached_file',
                        'value'   => 'kcs-articles/pending-' . absint( $user_id ) . '/',
                        'compare' => 'LIKE',
                    ),
                ),
            ) );

            foreach ( $pending_attachments as $att ) {
                wp_update_post( array(
                    'ID'          => $att->ID,
                    'post_parent' => absint( $post_id ),
                ) );
                $attached_file = get_post_meta( $att->ID, '_wp_attached_file', true );
                if ( $attached_file ) {
                    update_post_meta(
                        $att->ID,
                        '_wp_attached_file',
                        str_replace( 'kcs-articles/pending-' . absint( $user_id ) . '/', 'kcs-articles/' . absint( $post_id ) . '/', $attached_file )
                    );
                }
                $meta = wp_get_attachment_metadata( $att->ID );
                if ( is_array( $meta ) && ! empty( $meta['file'] ) ) {
                    $meta['file'] = str_replace( 'kcs-articles/pending-' . absint( $user_id ) . '/', 'kcs-articles/' . absint( $post_id ) . '/', $meta['file'] );
                    wp_update_attachment_metadata( $att->ID, $meta );
                }
            }

            return $fields;
        }

        /**
         * AJAX handler to toggle the binary KCS Flagged status on an article.
         */
        public function ajax_toggle_article_flag() {
            check_ajax_referer( 'dm_kcs_kb_flag_nonce', 'nonce' );

            $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
            if ( ! $post_id || get_post_type( $post_id ) !== 'dm-kcs-kb' ) {
                wp_send_json_error( array( 'message' => esc_html__( 'Invalid article.', 'dm-kcs-kb' ) ), 400 );
            }

            if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
                wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to flag this article.', 'dm-kcs-kb' ) ), 403 );
            }

            $currently_flagged = get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) === '1';
            $new_state         = $currently_flagged ? '0' : '1';

            update_post_meta( $post_id, '_dm_kcs_kb_flagged', $new_state );

            wp_send_json_success( array(
                'flagged' => ( $new_state === '1' ),
                'label'   => ( $new_state === '1' )
                    ? esc_html__( 'Flagged for Review', 'dm-kcs-kb' )
                    : esc_html__( 'Flag Article', 'dm-kcs-kb' ),
            ) );
        }

        public function add_plugin_action_links( $links ) {
            $settings_url  = admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin' );
            $settings_link = sprintf(
                '<a href="%s">%s</a>',
                esc_url( $settings_url ),
                esc_html__( 'Settings', 'dm-kcs-kb' )
            );
            array_unshift( $links, $settings_link );
            return $links;
        }

        public function init_plugin() {
            $this->register_kcs_meta();
            $this->register_plugin_scripts();
        }

        public function define_constants() {
            if ( ! defined( 'DM_KCS_KB_PATH' ) ) {
                define( 'DM_KCS_KB_PATH', plugin_dir_path( __FILE__ ) );
            }
            if ( ! defined( 'DM_KCS_KB_URL' ) ) {
                define( 'DM_KCS_KB_URL', plugin_dir_url( __FILE__ ) );
            }
            if ( ! defined( 'DM_KCS_KB_VERSION' ) ) {
                define( 'DM_KCS_KB_VERSION', '1.0.0' );
            }
        }

        public function register_plugin_scripts() {
            wp_register_script( 'dm-kcs-kb-custom', DM_KCS_KB_URL . 'assets/custom.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
            wp_register_script( 'dm-kcs-kb-validate', DM_KCS_KB_URL . 'assets/validate.js', array( 'jquery' ), DM_KCS_KB_VERSION, true );
        }

        public function register_kcs_meta() {
            $meta_keys = array( 'dm_kcs_kb_issue', 'dm_kcs_kb_environment', 'dm_kcs_kb_cause', 'dm_kcs_kb_resolution' );
            foreach ( $meta_keys as $key ) {
                register_post_meta( 'dm-kcs-kb', $key, array(
                    'show_in_rest'      => true,
                    'single'            => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'wp_kses_post',
                ) );
            }

            register_post_meta( 'dm-kcs-kb', '_dm_kcs_kb_flagged', array(
                'show_in_rest'      => true,
                'single'            => true,
                'type'              => 'string',
                'default'           => '0',
                'auth_callback'     => function() {
                    return current_user_can( 'edit_articles' );
                },
                'sanitize_callback' => function( $val ) {
                    return ( $val === '1' || $val === true || $val === 1 ) ? '1' : '0';
                },
            ) );

            if ( function_exists( 'wp_register_ability' ) ) {
                add_action( 'wp_abilities_api_init', array( $this, 'register_kcs_abilities' ) );
            }
        }

        /**
         * Registers WordPress 7.0+ Abilities API endpoints for AI agents and MCP tools.
         */
        public function register_kcs_abilities() {
            if ( ! function_exists( 'wp_register_ability' ) ) {
                return;
            }

            wp_register_ability(
                'dm-kcs-kb/search-articles',
                array(
                    'label'        => __( 'Search KCS Knowledgebase Articles', 'dm-kcs-kb' ),
                    'description'  => __( 'Searches published KCS articles by keywords, symptoms, or numeric Article ID and returns structured Issue, Environment, Cause, and Resolution sections.', 'dm-kcs-kb' ),
                    'category'     => 'knowledgebase',
                    'input_schema' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'query' => array(
                                'type'        => 'string',
                                'description' => __( 'Search keywords or numeric Article ID.', 'dm-kcs-kb' ),
                            ),
                            'limit' => array(
                                'type'        => 'integer',
                                'default'     => 5,
                                'description' => __( 'Maximum number of articles to return.', 'dm-kcs-kb' ),
                            ),
                        ),
                        'required'   => array( 'query' ),
                    ),
                    'execute_callback' => function( $input ) {
                        $search = isset( $input['query'] ) ? sanitize_text_field( $input['query'] ) : '';
                        $limit  = isset( $input['limit'] ) ? min( 20, max( 1, absint( $input['limit'] ) ) ) : 5;

                        $args = array(
                            'post_type'      => 'dm-kcs-kb',
                            'post_status'    => 'publish',
                            'posts_per_page' => $limit,
                        );

                        if ( $search !== '' && ctype_digit( $search ) ) {
                            $args['p'] = absint( $search );
                        } else {
                            $args['s'] = $search;
                        }

                        $posts   = get_posts( $args );
                        $results = array();

                        foreach ( $posts as $article ) {
                            $results[] = array(
                                'id'          => $article->ID,
                                'title'       => $article->post_title,
                                'url'         => get_permalink( $article->ID ),
                                'issue'       => wp_strip_all_tags( (string) get_post_meta( $article->ID, 'dm_kcs_kb_issue', true ) ),
                                'environment' => wp_strip_all_tags( (string) get_post_meta( $article->ID, 'dm_kcs_kb_environment', true ) ),
                                'cause'       => wp_strip_all_tags( (string) get_post_meta( $article->ID, 'dm_kcs_kb_cause', true ) ),
                                'resolution'  => wp_strip_all_tags( (string) get_post_meta( $article->ID, 'dm_kcs_kb_resolution', true ) ),
                            );
                        }

                        return $results;
                    },
                    'permission_callback' => '__return_true',
                )
            );
        }

        public function add_menu() {
            add_menu_page(
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                esc_html__( 'KCS Articles', 'dm-kcs-kb' ),
                'edit_articles',
                'edit.php?post_type=dm-kcs-kb',
                '',
                'dashicons-media-document',
                5
            );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'All Articles', 'dm-kcs-kb' ),
                esc_html__( 'All Articles', 'dm-kcs-kb' ),
                'edit_articles',
                'edit.php?post_type=dm-kcs-kb'
            );

            $submit_page = get_page_by_path( 'submit-article' );
            $submit_url  = $submit_page ? get_permalink( $submit_page->ID ) : home_url( '/submit-article/' );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Add New Article', 'dm-kcs-kb' ),
                esc_html__( 'Add New Article', 'dm-kcs-kb' ),
                'edit_articles',
                esc_url( $submit_url )
            );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Categories', 'dm-kcs-kb' ),
                esc_html__( 'Categories', 'dm-kcs-kb' ),
                'edit_articles',
                'edit-tags.php?taxonomy=dm-kcs-kb-categories&post_type=dm-kcs-kb'
            );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Keywords', 'dm-kcs-kb' ),
                esc_html__( 'Keywords', 'dm-kcs-kb' ),
                'edit_articles',
                'edit-tags.php?taxonomy=dm-kcs-kb-tags&post_type=dm-kcs-kb'
            );

            add_submenu_page(
                'edit.php?post_type=dm-kcs-kb',
                esc_html__( 'Settings', 'dm-kcs-kb' ),
                esc_html__( 'Settings', 'dm-kcs-kb' ),
                'manage_options',
                'dm_kcs_kb_admin',
                array( $this, 'dm_kcs_kb_settings_page' )
            );
        }

        public function dm_kcs_kb_settings_page() {
            if ( ! current_user_can( 'manage_options' ) ) {
                return;
            }
            require DM_KCS_KB_PATH . 'views/dm-kcs-kb_settings.php';
        }

        public function enqueue_styles() {
            global $post;
            if ( is_a( $post, 'WP_Post' ) ) {
                $has_shortcode = has_shortcode( $post->post_content, 'dm_kcs_kb_add' ) || has_shortcode( $post->post_content, 'dm_kcs_kb_edit' );
                if ( $has_shortcode ) {
                    wp_enqueue_style( 'dm-kcs-kb-frontend', DM_KCS_KB_URL . 'assets/frontend.css', array(), DM_KCS_KB_VERSION );
                    wp_add_inline_style(
                        'media-views',
                        '.media-modal .media-router .media-menu-item { background-color: transparent !important; color: #2271b1 !important; border: 1px solid transparent !important; border-bottom: none !important; box-shadow: none !important; border-radius: 4px 4px 0 0 !important; padding: 8px 14px !important; font-size: 14px !important; font-weight: 500 !important; line-height: 1.4 !important; text-transform: none !important; letter-spacing: normal !important; }
                        .media-modal .media-router .media-menu-item:hover, .media-modal .media-router .media-menu-item:focus { background-color: #f6f7f7 !important; color: #135e96 !important; }
                        .media-modal .media-router .media-menu-item.active, .media-modal .media-router .media-menu-item.active:hover { background-color: #ffffff !important; color: #1d2327 !important; border-color: #dcdcde !important; font-weight: 600 !important; }
                        .media-modal .media-modal-close { background-color: transparent !important; color: #50575e !important; box-shadow: none !important; }
                        .media-modal .media-modal-close:hover { color: #135e96 !important; }'
                    );
                }
            }
            if ( is_singular( 'dm-kcs-kb' ) ) {
                wp_enqueue_style( 'dm-kcs-kb-single', DM_KCS_KB_URL . 'assets/single-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION );
                wp_add_inline_style(
                    'dm-kcs-kb-single',
                    ':root {
                        --kcs-adaptive-bg: var(--md-sys-color-background, #f5f5f5);
                        --kcs-adaptive-surface: var(--md-sys-color-surface, #ffffff);
                        --kcs-adaptive-on-surface: var(--md-sys-color-on-surface, rgba(0, 0, 0, 0.87));
                        --kcs-adaptive-on-surface-variant: var(--md-sys-color-on-surface-variant, rgba(0, 0, 0, 0.6));
                        --kcs-adaptive-primary: var(--md-sys-color-primary, #1a73e8);
                        --kcs-adaptive-outline: var(--md-sys-color-outline-variant, #e0e0e0);
                    }
                    .kcs-main-wrapper { background-color: var(--kcs-adaptive-bg) !important; }
                    .kcs-article-card { background-color: var(--kcs-adaptive-surface) !important; border: 1px solid var(--kcs-adaptive-outline) !important; color: var(--kcs-adaptive-on-surface) !important; }
                    .kcs-card-header { border-bottom: 1px solid var(--kcs-adaptive-outline) !important; }
                    .kcs-title { color: var(--kcs-adaptive-on-surface) !important; }
                    .kcs-subtitle { color: var(--kcs-adaptive-primary) !important; }
                    .kcs-body-content, .kcs-body-content p, .kcs-body-content li { color: var(--kcs-adaptive-on-surface-variant) !important; }
                    .kcs-metadata { color: var(--kcs-adaptive-on-surface-variant) !important; }'
                );
            }
            if ( is_post_type_archive( 'dm-kcs-kb' ) || is_tax( array( 'dm-kcs-kb-categories', 'dm-kcs-kb-tags' ) ) ) {
                wp_enqueue_style( 'dm-kcs-kb-archive', DM_KCS_KB_URL . 'assets/archive-dm-kcs-kb.css', array(), DM_KCS_KB_VERSION );
            }

            wp_register_style( 'dm-kcs-kb-clipboard', false, array(), DM_KCS_KB_VERSION );
            wp_enqueue_style( 'dm-kcs-kb-clipboard' );
            wp_add_inline_style(
                'dm-kcs-kb-clipboard',
                '.kcs-copy-trigger { cursor: pointer; border-radius: 4px; padding: 2px 5px; transition: background-color 0.15s ease, color 0.15s ease; user-select: none; }
                .kcs-copy-trigger:hover { background-color: rgba(128, 128, 128, 0.14); }
                .kcs-copy-trigger.is-copied { background-color: #dcfce7 !important; color: #166534 !important; }'
            );

            wp_register_script( 'dm-kcs-kb-clipboard', '', array(), DM_KCS_KB_VERSION, true );
            wp_enqueue_script( 'dm-kcs-kb-clipboard' );
            wp_add_inline_script(
                'dm-kcs-kb-clipboard',
                'document.addEventListener("click", function (e) {
                    var trigger = e.target.closest(".kcs-copy-trigger");
                    if (!trigger) return;
                    e.preventDefault();
                    e.stopPropagation();
                    var textToCopy = trigger.getAttribute("data-kcs-copy");
                    if (!textToCopy) return;
                    var showFeedback = function () {
                        if (!trigger.dataset.origHtml) {
                            trigger.dataset.origHtml = trigger.innerHTML;
                        }
                        var label = trigger.getAttribute("data-kcs-copied-label") || "Copied!";
                        trigger.textContent = label;
                        trigger.classList.add("is-copied");
                        clearTimeout(trigger._kcsCopyTimer);
                        trigger._kcsCopyTimer = setTimeout(function () {
                            trigger.innerHTML = trigger.dataset.origHtml;
                            trigger.classList.remove("is-copied");
                        }, 1500);
                    };
                    var fallbackCopy = function (val, cb) {
                        var ta = document.createElement("textarea");
                        ta.value = val;
                        ta.style.position = "fixed";
                        ta.style.opacity = "0";
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        try { document.execCommand("copy"); cb(); } catch (err) {}
                        document.body.removeChild(ta);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(textToCopy).then(showFeedback).catch(function () {
                            fallbackCopy(textToCopy, showFeedback);
                        });
                    } else {
                        fallbackCopy(textToCopy, showFeedback);
                    }
                });'
            );
        }

        public function load_custom_single_template( $tpl ) {
            if ( is_singular( 'dm-kcs-kb' ) ) {
                $theme_template = locate_template( array( 'single-dm-kcs-kb.php' ) );
                if ( ! empty( $theme_template ) ) {
                    return $theme_template;
                }
                return DM_KCS_KB_PATH . 'views/templates/single-dm-kcs-kb.php';
            }
            return $tpl;
        }

        public function load_custom_archive_template( $tpl ) {
            if ( is_post_type_archive( 'dm-kcs-kb' ) || is_tax( array( 'dm-kcs-kb-categories', 'dm-kcs-kb-tags' ) ) ) {
                $theme_template = locate_template( array( 'archive-dm-kcs-kb.php' ) );
                if ( ! empty( $theme_template ) ) {
                    return $theme_template;
                }
                return DM_KCS_KB_PATH . 'views/templates/archive-dm-kcs-kb.php';
            }
            return $tpl;
        }

        public static function activate() {
            require_once plugin_dir_path( __FILE__ ) . 'post-types/class.dm-kcs-kb-cpt.php';
            $cpt = new DM_KCS_KB_Post_Type();
            $cpt->create_post_type();
            $cpt->create_taxonomy();

            DM_KCS_KB_Post_Type::register_kcs_roles();

            $required_pages = array(
                'submit-article' => array(
                    'title'   => __( 'Submit KCS Article', 'dm-kcs-kb' ),
                    'content' => '[dm_kcs_kb_add]',
                ),
                'edit-article'   => array(
                    'title'   => __( 'Edit KCS Article', 'dm-kcs-kb' ),
                    'content' => '[dm_kcs_kb_edit]',
                ),
            );

            foreach ( $required_pages as $slug => $page_data ) {
                if ( ! get_page_by_path( $slug ) ) {
                    wp_insert_post( array(
                        'post_type'    => 'page',
                        'post_name'    => $slug,
                        'post_title'   => $page_data['title'],
                        'post_content' => $page_data['content'],
                        'post_status'  => 'publish',
                    ) );
                }
            }

            flush_rewrite_rules();
        }

        public static function deactivate() {
            flush_rewrite_rules();
        }

        public static function uninstall() {
            $article_ids = get_posts( array(
                'post_type'      => 'dm-kcs-kb',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ) );
            foreach ( $article_ids as $article_id ) {
                wp_delete_post( $article_id, true );
            }

            foreach ( array( 'submit-article', 'edit-article' ) as $slug ) {
                $page = get_page_by_path( $slug );
                if ( $page ) {
                    wp_delete_post( $page->ID, true );
                }
            }

            require_once plugin_dir_path( __FILE__ ) . 'post-types/class.dm-kcs-kb-cpt.php';
            DM_KCS_KB_Post_Type::remove_kcs_roles();
        }
    }
}

new DM_KCS_KB();