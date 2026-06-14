<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Import_Export' ) ) {
    class DM_KCS_KB_Import_Export {

        public function __construct() {
            // Handle CSV export and import triggers early in the admin lifecycle
            add_action( 'admin_init', array( $this, 'handle_export' ) );
            add_action( 'admin_init', array( $this, 'handle_import' ) );
        }

        /**
         * Centralized Strict HTML Whitelist
         * Prevents inline style injection and scrubs formatting during CSV import.
         */
        private function get_strict_html_whitelist() {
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
                'a'      => array(
                    'href'   => array(),
                    'title'  => array(),
                    'target' => array(),
                ),
            );
        }

        /**
         * Exports all KCS Articles to a formatted CSV file, including the Post ID.
         */
        public function handle_export() {
            if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'dm_kcs_kb_export' ) {
                return;
            }

            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'dm_kcs_kb_export_nonce' ) ) {
                wp_die( esc_html__( 'Security check failed.', 'dm-kcs-kb' ) );
            }

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to export articles.', 'dm-kcs-kb' ) );
            }

            // Set up clean output headers
            header( 'Content-Type: text/csv; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename=kcs-knowledgebase-export-' . date( 'Y-m-d' ) . '.csv' );
            header( 'Pragma: no-cache' );
            header( 'Expires: 0' );

            // Open the output stream
            $output = fopen( 'php://output', 'w' );

            // Print CSV UTF-8 BOM for Microsoft Excel compatibility
            fprintf( $output, chr(0xEF).chr(0xBB).chr(0xBF) );

            // Define headers matching our KCS model structure
            fputcsv( $output, array(
                'Article ID',
                'Title',
                'Author (Username)',
                'Date Created',
                'Categories',
                'Issue',
                'Environment',
                'Cause',
                'Resolution',
                'Keywords',
                'Status'
            ) );

            // Retrieve all KCS articles (published, draft, pending)
            $articles = get_posts( array(
                'post_type'      => 'dm-kcs-kb',
                'post_status'    => array( 'publish', 'pending', 'draft' ),
                'posts_per_page' => -1,
                'orderby'        => 'ID',
                'order'          => 'ASC'
            ) );

            foreach ( $articles as $article ) {
                // Get taxonomy terms (Categories)
                $categories_list = '';
                $cat_terms = get_the_terms( $article->ID, 'dm-kcs-kb-categories' );
                if ( $cat_terms && ! is_wp_error( $cat_terms ) ) {
                    $categories_list = implode( ', ', wp_list_pluck( $cat_terms, 'name' ) );
                }

                // Get taxonomy terms (Keywords)
                $keywords_list = '';
                $kw_terms = get_the_terms( $article->ID, 'dm-kcs-kb-tags' );
                if ( $kw_terms && ! is_wp_error( $kw_terms ) ) {
                    $keywords_list = implode( ', ', wp_list_pluck( $kw_terms, 'name' ) );
                }

                // Retrieve raw meta content
                $issue       = get_post_meta( $article->ID, 'dm_kcs_kb_issue', true );
                $environment = get_post_meta( $article->ID, 'dm_kcs_kb_environment', true );
                $cause       = get_post_meta( $article->ID, 'dm_kcs_kb_cause', true );
                $resolution  = get_post_meta( $article->ID, 'dm_kcs_kb_resolution', true );

                // Get author username
                $author_name = get_the_author_meta( 'user_login', $article->post_author );

                fputcsv( $output, array(
                    $article->ID,
                    $article->post_title,
                    $author_name,
                    $article->post_date,
                    $categories_list,
                    $issue,
                    $environment,
                    $cause,
                    $resolution,
                    $keywords_list,
                    $article->post_status
                ) );
            }

            fclose( $output );
            exit;
        }

        /**
         * Processes an uploaded CSV file to import/update KCS Articles.
         */
        public function handle_import() {
            if ( ! isset( $_POST['dm_kcs_kb_import_submit'] ) ) {
                return;
            }

            if ( ! isset( $_POST['dm_kcs_kb_import_nonce'] ) || ! wp_verify_nonce( $_POST['dm_kcs_kb_import_nonce'], 'dm_kcs_kb_import_action' ) ) {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_nonce_error', esc_html__( 'Security check failed. Please try again.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            if ( ! current_user_can( 'manage_options' ) ) {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_cap_error', esc_html__( 'You do not have permission to import files.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            if ( empty( $_FILES['dm_kcs_kb_csv_file']['tmp_name'] ) ) {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_file_error', esc_html__( 'Please upload a valid CSV file.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            $file_path = $_FILES['dm_kcs_kb_csv_file']['tmp_name'];
            $file_type = wp_check_filetype( $_FILES['dm_kcs_kb_csv_file']['name'] );

            if ( $file_type['ext'] !== 'csv' && $file_type['type'] !== 'text/csv' ) {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_type_error', esc_html__( 'Invalid file format. Please upload a .csv file.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            $overwrite = isset( $_POST['dm_kcs_kb_import_overwrite'] ) && $_POST['dm_kcs_kb_import_overwrite'] === '1';

            if ( ( $handle = fopen( $file_path, 'r' ) ) !== false ) {
                // Strip UTF-8 BOM if present
                $bom = fread( $handle, 3 );
                if ( $bom !== "\xEF\xBB\xBF" ) {
                    rewind( $handle );
                }

                // Read header row
                $headers = fgetcsv( $handle, 0, ',' );
                if ( ! $headers ) {
                    fclose( $handle );
                    add_settings_error( 'dm_kcs_kb_import_messages', 'import_header_error', esc_html__( 'The uploaded CSV file is empty.', 'dm-kcs-kb' ), 'error' );
                    return;
                }

                // Map header slugs uniformly
                $headers = array_map( function( $header ) {
                    return strtolower( trim( preg_replace( '/[^A-Za-z0-9]/', '', $header ) ) );
                }, $headers );

                $updated_count = 0;
                $created_count = 0;
                $row_index     = 1;
                $strict_html   = $this->get_strict_html_whitelist();
                $current_user  = wp_get_current_user();

                while ( ( $data = fgetcsv( $handle, 0, ',' ) ) !== false ) {
                    $row_index++;
                    $row = array_combine( $headers, $data );

                    if ( ! $row || empty( $row['title'] ) ) {
                        continue;
                    }

                    // 1. Check for existing article ID if overwrite mode is active
                    $existing_post_id = 0;
                    if ( $overwrite ) {
                        $target_id_key = '';
                        if ( isset( $row['articleid'] ) ) {
                            $target_id_key = 'articleid';
                        } elseif ( isset( $row['id'] ) ) {
                            $target_id_key = 'id';
                        }

                        if ( ! empty( $target_id_key ) && ! empty( $row[ $target_id_key ] ) ) {
                            $parsed_id = absint( $row[ $target_id_key ] );
                            $checked_post = get_post( $parsed_id );
                            
                            // Confirm the post ID is valid and matches our custom post type
                            if ( $checked_post && $checked_post->post_type === 'dm-kcs-kb' ) {
                                $existing_post_id = $checked_post->ID;
                            }
                        }
                    }

                    // 2. Resolve author record
                    $author_id = $current_user->ID;
                    if ( ! empty( $row['authorusername'] ) ) {
                        $user = get_user_by( 'login', trim( $row['authorusername'] ) );
                        if ( $user ) {
                            $author_id = $user->ID;
                        }
                    }

                    // 3. Format publication date
                    $post_date = current_time( 'mysql' );
                    if ( ! empty( $row['datecreated'] ) ) {
                        $parsed_date = strtotime( $row['datecreated'] );
                        if ( $parsed_date ) {
                            $post_date = date( 'Y-m-d H:i:s', $parsed_date );
                        }
                    }

                    // 4. Set post status (defaults to pending)
                    $post_status = 'pending';
                    if ( ! empty( $row['status'] ) ) {
                        $status_candidate = strtolower( trim( $row['status'] ) );
                        if ( in_array( $status_candidate, array( 'publish', 'pending', 'draft' ) ) ) {
                            $post_status = $status_candidate;
                        }
                    }

                    // Assemble Post Object
                    $post_data = array(
                        'post_type'    => 'dm-kcs-kb',
                        'post_title'   => sanitize_text_field( $row['title'] ),
                        'post_status'  => $post_status,
                    );

                    // Re-construct meta variables to run compiling pipeline cleanly
                    $imported_issue       = isset( $row['issue'] ) ? wp_kses( wp_unslash( $row['issue'] ), $strict_html ) : '';
                    $imported_environment = isset( $row['environment'] ) ? wp_kses( wp_unslash( $row['environment'] ), $strict_html ) : '';
                    $imported_cause       = isset( $row['cause'] ) ? wp_kses( wp_unslash( $row['cause'] ), $strict_html ) : '';
                    $imported_resolution  = isset( $row['resolution'] ) ? wp_kses( wp_unslash( $row['resolution'] ), $strict_html ) : '';
                    
                    // Filter keywords tags strings
                    $imported_keywords = '';
                    if ( isset( $row['keywords'] ) ) {
                        $raw_val = wp_unslash( $row['keywords'] );
                        $stripped = wp_strip_all_tags( $raw_val );
                        $filtered = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $stripped );
                        $imported_keywords = sanitize_text_field( $filtered );
                    }

                    // Dynamically map index string 
                    $compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                        $imported_issue,
                        $imported_environment,
                        $imported_cause,
                        $imported_resolution,
                        $imported_keywords
                    );

                    $post_data['post_content'] = $compiled_content;

                    // If existing article, apply the ID to trigger wp_update_post instead
                    if ( $existing_post_id ) {
                        $post_data['ID'] = $existing_post_id;
                        $post_id = wp_update_post( $post_data );
                        if ( ! is_wp_error( $post_id ) ) {
                            $updated_count++;
                            
                            // Set the modifying user's ID during overwrite updates
                            update_post_meta( $post_id, '_edit_last', $author_id );
                        }
                    } else {
                        // Apply author and creation date to new posts
                        $post_data['post_author'] = $author_id;
                        $post_data['post_date']   = $post_date;
                        $post_id = wp_insert_post( $post_data );
                        if ( ! is_wp_error( $post_id ) ) {
                            $created_count++;
                        }
                    }

                    if ( ! is_wp_error( $post_id ) ) {
                        // 5. Populate Categories (Taxonomy)
                        if ( ! empty( $row['categories'] ) ) {
                            $categories = array_map( 'trim', explode( ',', $row['categories'] ) );
                            wp_set_object_terms( $post_id, $categories, 'dm-kcs-kb-categories' );
                        }

                        // 6. Populate Keywords (Tag Taxonomy)
                        if ( ! empty( $imported_keywords ) ) {
                            $keywords_arr = array_map( 'trim', explode( ',', $imported_keywords ) );
                            wp_set_object_terms( $post_id, $keywords_arr, 'dm-kcs-kb-tags' );
                        }

                        // 6. Populate Metadata with Strict HTML Scrubbing
                        update_post_meta( $post_id, 'dm_kcs_kb_issue', $imported_issue );
                        update_post_meta( $post_id, 'dm_kcs_kb_environment', $imported_environment );
                        update_post_meta( $post_id, 'dm_kcs_kb_cause', $imported_cause );
                        update_post_meta( $post_id, 'dm_kcs_kb_resolution', $imported_resolution );
                    }
                }

                fclose( $handle );
                
                $message = '';
                if ( $created_count > 0 ) {
                    $message .= sprintf( esc_html__( 'Successfully imported %d new articles. ', 'dm-kcs-kb' ), $created_count );
                }
                if ( $updated_count > 0 ) {
                    $message .= sprintf( esc_html__( 'Successfully updated %d existing articles.', 'dm-kcs-kb' ), $updated_count );
                }
                if ( $created_count === 0 && $updated_count === 0 ) {
                    $message = esc_html__( 'No changes made. Please verify your CSV content.', 'dm-kcs-kb' );
                }

                add_settings_error(
                    'dm_kcs_kb_import_messages',
                    'import_success',
                    $message,
                    'updated'
                );
            } else {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_open_error', esc_html__( 'Could not open the uploaded file.', 'dm-kcs-kb' ), 'error' );
            }
        }
    }
}