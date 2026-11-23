<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Import_Export' ) ) {
    class DM_KCS_KB_Import_Export {

        public function __construct() {
            add_action( 'admin_init', array( $this, 'handle_export' ) );
            add_action( 'admin_init', array( $this, 'handle_zip_export' ) );
            add_action( 'admin_init', array( $this, 'handle_import' ) );
        }

        /**
         * Uses the centralized strict HTML whitelist (which permits <img>, <figure>, <figcaption>).
         */
        private function get_strict_html_whitelist() {
            return DM_KCS_KB_Post_Type::get_strict_html_whitelist();
        }

        /**
         * Exports all KCS Articles to a formatted CSV file.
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

            header( 'Content-Type: text/csv; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename=kcs-knowledgebase-export-' . date( 'Y-m-d' ) . '.csv' );
            header( 'Pragma: no-cache' );
            header( 'Expires: 0' );

            $output = fopen( 'php://output', 'w' );
            $this->write_articles_to_csv_stream( $output );
            fclose( $output );
            exit;
        }

        /**
         * Exports a portable ZIP archive containing kcs-articles.csv + images/{article-id}/ folders
         * with relative image paths so articles and screenshots migrate cleanly between environments.
         */
        public function handle_zip_export() {
            if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'dm_kcs_kb_export_zip' ) {
                return;
            }

            if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'dm_kcs_kb_export_zip_nonce' ) ) {
                wp_die( esc_html__( 'Security check failed.', 'dm-kcs-kb' ) );
            }

            if ( ! current_user_can( 'manage_options' ) ) {
                wp_die( esc_html__( 'You do not have permission to export articles.', 'dm-kcs-kb' ) );
            }

            if ( ! class_exists( 'ZipArchive' ) ) {
                wp_die( esc_html__( 'PHP ZipArchive extension is not enabled on this server.', 'dm-kcs-kb' ) );
            }

            $uploads     = wp_upload_dir();
            $base_dir    = $uploads['basedir'];
            $base_url    = $uploads['baseurl'];
            $tmp_zip     = wp_tempnam( 'kcs-kb-package' );
            $zip         = new ZipArchive();

            if ( $zip->open( $tmp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
                wp_die( esc_html__( 'Could not create temporary ZIP package.', 'dm-kcs-kb' ) );
            }

            $csv_stream = fopen( 'php://temp', 'r+' );
            $bundled_images = array();

            $this->write_articles_to_csv_stream( $csv_stream, function( $html, $article_id ) use ( $base_dir, $base_url, &$bundled_images ) {
                if ( stripos( $html, '<img' ) === false ) {
                    return $html;
                }
                return preg_replace_callback( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', function( $matches ) use ( $article_id, $base_dir, $base_url, &$bundled_images ) {
                    $full_tag = $matches[0];
                    $src      = $matches[1];

                    if ( strpos( $src, $base_url ) === 0 ) {
                        $rel_upload_path = ltrim( substr( $src, strlen( $base_url ) ), '/' );
                        $abs_file_path   = $base_dir . '/' . $rel_upload_path;
                        if ( file_exists( $abs_file_path ) && is_file( $abs_file_path ) ) {
                            $filename  = basename( $abs_file_path );
                            $zip_entry = 'images/' . $article_id . '/' . $filename;
                            $bundled_images[ $zip_entry ] = $abs_file_path;
                            return str_replace( $src, $zip_entry, $full_tag );
                        }
                    }
                    return $full_tag;
                }, $html );
            } );

            rewind( $csv_stream );
            $csv_contents = stream_get_contents( $csv_stream );
            fclose( $csv_stream );

            $zip->addFromString( 'kcs-articles.csv', $csv_contents );

            foreach ( $bundled_images as $zip_path => $local_path ) {
                $zip->addFile( $local_path, $zip_path );
            }

            $zip->close();

            header( 'Content-Type: application/zip' );
            header( 'Content-Disposition: attachment; filename=kcs-knowledgebase-package-' . date( 'Y-m-d' ) . '.zip' );
            header( 'Content-Length: ' . filesize( $tmp_zip ) );
            header( 'Pragma: no-cache' );
            header( 'Expires: 0' );

            readfile( $tmp_zip );
            @unlink( $tmp_zip );
            exit;
        }

        /**
         * Shared helper to write KCS articles into any open CSV stream.
         */
        private function write_articles_to_csv_stream( $output, $field_transformer = null ) {
            fprintf( $output, chr(0xEF).chr(0xBB).chr(0xBF) );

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

            $articles = get_posts( array(
                'post_type'      => 'dm-kcs-kb',
                'post_status'    => array( 'publish', 'pending', 'draft' ),
                'posts_per_page' => -1,
                'orderby'        => 'ID',
                'order'          => 'ASC'
            ) );

            foreach ( $articles as $article ) {
                $categories_list = '';
                $cat_terms = get_the_terms( $article->ID, 'dm-kcs-kb-categories' );
                if ( $cat_terms && ! is_wp_error( $cat_terms ) ) {
                    $categories_list = implode( ', ', wp_list_pluck( $cat_terms, 'name' ) );
                }

                $keywords_list = '';
                $kw_terms = get_the_terms( $article->ID, 'dm-kcs-kb-tags' );
                if ( $kw_terms && ! is_wp_error( $kw_terms ) ) {
                    $keywords_list = implode( ', ', wp_list_pluck( $kw_terms, 'name' ) );
                }

                $issue       = (string) get_post_meta( $article->ID, 'dm_kcs_kb_issue', true );
                $environment = (string) get_post_meta( $article->ID, 'dm_kcs_kb_environment', true );
                $cause       = (string) get_post_meta( $article->ID, 'dm_kcs_kb_cause', true );
                $resolution  = (string) get_post_meta( $article->ID, 'dm_kcs_kb_resolution', true );

                if ( is_callable( $field_transformer ) ) {
                    $issue       = call_user_func( $field_transformer, $issue, $article->ID );
                    $environment = call_user_func( $field_transformer, $environment, $article->ID );
                    $cause       = call_user_func( $field_transformer, $cause, $article->ID );
                    $resolution  = call_user_func( $field_transformer, $resolution, $article->ID );
                }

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
        }

        /**
         * Processes an uploaded CSV file or ZIP Package (kcs-articles.csv + images/ folder)
         * and stores imported images inside /wp-content/uploads/kcs-articles/{post_id}/.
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
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_file_error', esc_html__( 'Please upload a valid CSV or ZIP package file.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            $uploaded_tmp  = $_FILES['dm_kcs_kb_csv_file']['tmp_name'];
            $uploaded_name = sanitize_file_name( $_FILES['dm_kcs_kb_csv_file']['name'] );
            $ext           = strtolower( pathinfo( $uploaded_name, PATHINFO_EXTENSION ) );

            $extract_dir = '';
            $csv_path    = $uploaded_tmp;

            if ( $ext === 'zip' ) {
                if ( ! class_exists( 'ZipArchive' ) ) {
                    add_settings_error( 'dm_kcs_kb_import_messages', 'import_zip_unsupported', esc_html__( 'PHP ZipArchive extension is not available on this server.', 'dm-kcs-kb' ), 'error' );
                    return;
                }

                $extract_dir = trailingslashit( get_temp_dir() ) . 'kcs-import-' . wp_generate_password( 10, false );
                wp_mkdir_p( $extract_dir );

                $zip = new ZipArchive();
                if ( $zip->open( $uploaded_tmp ) !== true ) {
                    add_settings_error( 'dm_kcs_kb_import_messages', 'import_zip_error', esc_html__( 'Could not open the uploaded ZIP archive.', 'dm-kcs-kb' ), 'error' );
                    return;
                }

                $zip->extractTo( $extract_dir );
                $zip->close();

                // Locate the CSV file inside the extracted archive
                $found_csv = glob( $extract_dir . '/*.csv' );
                if ( empty( $found_csv ) ) {
                    $this->recursive_rmdir( $extract_dir );
                    add_settings_error( 'dm_kcs_kb_import_messages', 'import_zip_nocsv', esc_html__( 'No CSV file was found inside the uploaded ZIP package.', 'dm-kcs-kb' ), 'error' );
                    return;
                }
                $csv_path = $found_csv[0];
            } elseif ( $ext !== 'csv' ) {
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_type_error', esc_html__( 'Invalid file format. Please upload a .csv or .zip package file.', 'dm-kcs-kb' ), 'error' );
                return;
            }

            $overwrite = isset( $_POST['dm_kcs_kb_import_overwrite'] ) && $_POST['dm_kcs_kb_import_overwrite'] === '1';

            if ( ( $handle = fopen( $csv_path, 'r' ) ) !== false ) {
                $bom = fread( $handle, 3 );
                if ( $bom !== "\xEF\xBB\xBF" ) {
                    rewind( $handle );
                }

                $headers = fgetcsv( $handle, 0, ',' );
                if ( ! $headers ) {
                    fclose( $handle );
                    if ( $extract_dir ) $this->recursive_rmdir( $extract_dir );
                    add_settings_error( 'dm_kcs_kb_import_messages', 'import_header_error', esc_html__( 'The uploaded CSV file is empty.', 'dm-kcs-kb' ), 'error' );
                    return;
                }

                $headers = array_map( function( $header ) {
                    return strtolower( trim( preg_replace( '/[^A-Za-z0-9]/', '', $header ) ) );
                }, $headers );

                $updated_count = 0;
                $created_count = 0;
                $images_count  = 0;
                $strict_html   = $this->get_strict_html_whitelist();
                $current_user  = wp_get_current_user();

                while ( ( $data = fgetcsv( $handle, 0, ',' ) ) !== false ) {
                    if ( count( $data ) !== count( $headers ) ) {
                        continue;
                    }
                    $row = array_combine( $headers, $data );

                    if ( ! $row || empty( $row['title'] ) ) {
                        continue;
                    }

                    $existing_post_id = 0;
                    if ( $overwrite ) {
                        $target_id_key = isset( $row['articleid'] ) ? 'articleid' : ( isset( $row['id'] ) ? 'id' : '' );
                        if ( ! empty( $target_id_key ) && ! empty( $row[ $target_id_key ] ) ) {
                            $parsed_id    = absint( $row[ $target_id_key ] );
                            $checked_post = get_post( $parsed_id );
                            if ( $checked_post && $checked_post->post_type === 'dm-kcs-kb' ) {
                                $existing_post_id = $checked_post->ID;
                            }
                        }
                    }

                    $author_id = $current_user->ID;
                    if ( ! empty( $row['authorusername'] ) ) {
                        $user = get_user_by( 'login', trim( $row['authorusername'] ) );
                        if ( $user ) {
                            $author_id = $user->ID;
                        }
                    }

                    $post_date = current_time( 'mysql' );
                    if ( ! empty( $row['datecreated'] ) ) {
                        $parsed_date = strtotime( $row['datecreated'] );
                        if ( $parsed_date ) {
                            $post_date = date( 'Y-m-d H:i:s', $parsed_date );
                        }
                    }

                    $post_status = 'pending';
                    if ( ! empty( $row['status'] ) ) {
                        $status_candidate = strtolower( trim( $row['status'] ) );
                        if ( in_array( $status_candidate, array( 'publish', 'pending', 'draft' ), true ) ) {
                            $post_status = $status_candidate;
                        }
                    }

                    $post_data = array(
                        'post_type'   => 'dm-kcs-kb',
                        'post_title'  => sanitize_text_field( $row['title'] ),
                        'post_status' => $post_status,
                    );

                    if ( $existing_post_id ) {
                        $post_data['ID'] = $existing_post_id;
                        $post_id = wp_update_post( $post_data );
                        if ( ! is_wp_error( $post_id ) ) {
                            $updated_count++;
                            update_post_meta( $post_id, '_edit_last', $author_id );
                        }
                    } else {
                        $post_data['post_author'] = $author_id;
                        $post_data['post_date']   = $post_date;
                        $post_id = wp_insert_post( $post_data );
                        if ( ! is_wp_error( $post_id ) ) {
                            $created_count++;
                        }
                    }

                    if ( ! is_wp_error( $post_id ) ) {
                        if ( ! empty( $row['categories'] ) ) {
                            $categories = array_map( 'trim', explode( ',', $row['categories'] ) );
                            wp_set_object_terms( $post_id, $categories, 'dm-kcs-kb-categories' );
                        }

                        $imported_keywords = '';
                        if ( ! empty( $row['keywords'] ) ) {
                            $stripped = wp_strip_all_tags( wp_unslash( $row['keywords'] ) );
                            $filtered = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $stripped );
                            $imported_keywords = sanitize_text_field( $filtered );
                            if ( ! empty( $imported_keywords ) ) {
                                $keywords_arr = array_map( 'trim', explode( ',', $imported_keywords ) );
                                wp_set_object_terms( $post_id, $keywords_arr, 'dm-kcs-kb-tags' );
                            }
                        }

                        $raw_fields = array(
                            'issue'       => isset( $row['issue'] ) ? wp_unslash( $row['issue'] ) : '',
                            'environment' => isset( $row['environment'] ) ? wp_unslash( $row['environment'] ) : '',
                            'cause'       => isset( $row['cause'] ) ? wp_unslash( $row['cause'] ) : '',
                            'resolution'  => isset( $row['resolution'] ) ? wp_unslash( $row['resolution'] ) : '',
                        );

                        $clean_fields = array();
                        foreach ( $raw_fields as $field_key => $field_html ) {
                            $localized_html = $this->localize_imported_images( $field_html, $post_id, $extract_dir, $images_count );
                            $clean_fields[ $field_key ] = wp_kses( $localized_html, $strict_html );
                            update_post_meta( $post_id, 'dm_kcs_kb_' . $field_key, $clean_fields[ $field_key ] );
                        }

                        $compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                            $clean_fields['issue'],
                            $clean_fields['environment'],
                            $clean_fields['cause'],
                            $clean_fields['resolution'],
                            $imported_keywords
                        );

                        wp_update_post( array(
                            'ID'           => $post_id,
                            'post_content' => $compiled_content,
                        ) );
                    }
                }

                fclose( $handle );
                if ( $extract_dir ) {
                    $this->recursive_rmdir( $extract_dir );
                }
                
                $message = '';
                if ( $created_count > 0 ) {
                    $message .= sprintf( esc_html__( 'Successfully imported %d new articles. ', 'dm-kcs-kb' ), $created_count );
                }
                if ( $updated_count > 0 ) {
                    $message .= sprintf( esc_html__( 'Successfully updated %d existing articles. ', 'dm-kcs-kb' ), $updated_count );
                }
                if ( $images_count > 0 ) {
                    $message .= sprintf( esc_html__( 'Organized %d screenshots into per-article media folders.', 'dm-kcs-kb' ), $images_count );
                }
                if ( $created_count === 0 && $updated_count === 0 ) {
                    $message = esc_html__( 'No changes made. Please verify your import file content.', 'dm-kcs-kb' );
                }

                add_settings_error(
                    'dm_kcs_kb_import_messages',
                    'import_success',
                    $message,
                    'updated'
                );
            } else {
                if ( $extract_dir ) $this->recursive_rmdir( $extract_dir );
                add_settings_error( 'dm_kcs_kb_import_messages', 'import_open_error', esc_html__( 'Could not open the uploaded file.', 'dm-kcs-kb' ), 'error' );
            }
        }

        /**
         * Imports bundled ZIP images (images/{old_id}/file.png) or sideloads remote/legacy image URLs
         * directly into /wp-content/uploads/kcs-articles/{post_id}/ and registers them in the Media Library.
         */
        private function localize_imported_images( $html, $post_id, $extract_dir, &$images_count ) {
            if ( stripos( $html, '<img' ) === false ) {
                return $html;
            }

            $uploads    = wp_upload_dir();
            $target_sub = '/kcs-articles/' . absint( $post_id );
            $target_dir = $uploads['basedir'] . $target_sub;
            $target_url = $uploads['baseurl'] . $target_sub;

            return preg_replace_callback( '/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', function( $matches ) use ( $post_id, $extract_dir, $uploads, $target_dir, $target_url, &$images_count ) {
                $full_tag = $matches[0];
                $src      = $matches[1];

                // Already pointing to this article's local folder
                if ( strpos( $src, $target_url . '/' ) === 0 ) {
                    return $full_tag;
                }

                wp_mkdir_p( $target_dir );
                $filename = wp_unique_filename( $target_dir, sanitize_file_name( basename( wp_parse_url( $src, PHP_URL_PATH ) ) ) );
                $dest     = $target_dir . '/' . $filename;
                $copied   = false;

                // Case 1: Relative image path inside an extracted ZIP package (e.g., images/42/screenshot.png)
                if ( $extract_dir && strpos( $src, 'images/' ) === 0 ) {
                    $clean_rel = ltrim( str_replace( '..', '', $src ), '/' );
                    $zip_file  = trailingslashit( $extract_dir ) . $clean_rel;
                    if ( file_exists( $zip_file ) && is_file( $zip_file ) ) {
                        $copied = @copy( $zip_file, $dest );
                    }
                }
                // Case 2: Remote HTTP/HTTPS URL from another site -> sideload into this article's folder
                elseif ( preg_match( '#^https?://#i', $src ) && strpos( $src, $uploads['baseurl'] ) !== 0 ) {
                    $response = wp_remote_get( $src, array( 'timeout' => 15 ) );
                    if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
                        $body = wp_remote_retrieve_body( $response );
                        if ( ! empty( $body ) ) {
                            $copied = ( file_put_contents( $dest, $body ) !== false );
                        }
                    }
                }

                if ( $copied && file_exists( $dest ) ) {
                    $filetype   = wp_check_filetype( $filename, null );
                    $attachment = array(
                        'guid'           => $target_url . '/' . $filename,
                        'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'image/png',
                        'post_title'     => preg_replace( '/\.[^.]+$/', '', $filename ),
                        'post_content'   => '',
                        'post_status'    => 'inherit',
                        'post_parent'    => absint( $post_id ),
                    );
                    $attach_id = wp_insert_attachment( $attachment, $dest, absint( $post_id ) );
                    if ( ! is_wp_error( $attach_id ) ) {
                        require_once ABSPATH . 'wp-admin/includes/image.php';
                        $attach_data = wp_generate_attachment_metadata( $attach_id, $dest );
                        wp_update_attachment_metadata( $attach_id, $attach_data );
                    }

                    $images_count++;
                    return str_replace( $src, $target_url . '/' . $filename, $full_tag );
                }

                return $full_tag;
            }, $html );
        }

        private function recursive_rmdir( $dir ) {
            if ( ! is_dir( $dir ) ) {
                return;
            }
            $items = scandir( $dir );
            if ( is_array( $items ) ) {
                foreach ( $items as $item ) {
                    if ( $item === '.' || $item === '..' ) {
                        continue;
                    }
                    $path = $dir . '/' . $item;
                    if ( is_dir( $path ) ) {
                        $this->recursive_rmdir( $path );
                    } else {
                        @unlink( $path );
                    }
                }
            }
            @rmdir( $dir );
        }
    }
}