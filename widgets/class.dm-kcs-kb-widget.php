<?php

if ( ! class_exists( 'DM_KCS_KB_Widget' ) ) {
    class DM_KCS_KB_Widget extends WP_Widget {

        /**
         * Register widget with WordPress.
         */
        public function __construct() {
            $widget_options = array(
                'classname'   => 'dm_kcs_kb_widget',
                'description' => esc_html__( 'Displays related KCS articles based on shared categories and environment keyword matching.', 'dm-kcs-kb' )
            );

            // Using modern parent::__construct fully compliant with PHP 8.x dynamic calls
            parent::__construct(
                'dm-kcs-kb-widget', // Base ID
                esc_html__( 'KCS Related Articles', 'dm-kcs-kb' ), // Name
                $widget_options
            );
        }

        /**
         * Front-end display of widget.
         */
        public function widget( $args, $instance ) {
            // Restrict this widget so it only appears on single KCS article pages
            if ( ! is_singular( 'dm-kcs-kb' ) ) {
                return;
            }

            // Enqueue frontend styles dynamically only when the widget is actually rendered on the page
            wp_enqueue_style(
                'dm-kcs-kb-widget-style',
                DM_KCS_KB_URL . 'assets/frontend.css',
                array(),
                DM_KCS_KB_VERSION,
                'all'
            );

            $title  = ! empty( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : esc_html__( 'Related Articles', 'dm-kcs-kb' );
            $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            $current_post_id = get_the_ID();

            // 1. Get shared category taxonomy terms
            $terms = get_the_terms( $current_post_id, 'dm-kcs-kb-categories' );
            $term_ids = array();

            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                $term_ids = wp_list_pluck( $terms, 'term_id' );
            }

            // 2. Extract first 3 environment keywords
            $current_env = get_post_meta( $current_post_id, 'dm_kcs_kb_environment', true );
            $clean_env   = wp_strip_all_tags( $current_env );
            
            // Strip punctuation and normalize spacing
            $clean_env   = preg_replace( '/[^\p{L}\p{N}\s]/u', '', $clean_env );
            $all_words   = preg_split( '/\s+/', trim( $clean_env ) );
            $valid_words = array_filter( $all_words, function( $word ) {
                return mb_strlen( $word ) >= 3;
            } );
            $target_words = array_slice( $valid_words, 0, 3 );

            // 3. Build Strict Match query arguments (Shared Categories AND Shared Environment Words)
            $query_args = array(
                'post_type'      => 'dm-kcs-kb',
                'posts_per_page' => $number,
                'post_status'    => 'publish',
                'post__not_in'   => array( $current_post_id ), // Exclude current article
                'orderby'        => 'title',
                'order'          => 'ASC',
            );

            if ( ! empty( $term_ids ) ) {
                $query_args['tax_query'] = array(
                    array(
                        'taxonomy' => 'dm-kcs-kb-categories',
                        'field'    => 'term_id',
                        'terms'    => $term_ids,
                    ),
                );
            }

            if ( ! empty( $target_words ) ) {
                $meta_query = array( 'relation' => 'OR' );
                foreach ( $target_words as $word ) {
                    $meta_query[] = array(
                        'key'     => 'dm_kcs_kb_environment',
                        'value'   => $word,
                        'compare' => 'LIKE',
                    );
                }
                $query_args['meta_query'] = $meta_query;
            }

            // Execute the primary query (Strict matches)
            $articles = new WP_Query( $query_args );

            // 4. Fallback logic: If we didn't find enough strict matches, backfill from category matches
            if ( $articles->post_count < $number ) {
                $remaining_slots = $number - $articles->post_count;
                $exclude_ids     = array_merge( array( $current_post_id ), wp_list_pluck( $articles->posts, 'ID' ) );

                $fallback_args = array(
                    'post_type'      => 'dm-kcs-kb',
                    'posts_per_page' => $remaining_slots,
                    'post_status'    => 'publish',
                    'post__not_in'   => $exclude_ids,
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                );

                if ( ! empty( $term_ids ) ) {
                    $fallback_args['tax_query'] = array(
                        array(
                            'taxonomy' => 'dm-kcs-kb-categories',
                            'field'    => 'term_id',
                            'terms'    => $term_ids,
                        ),
                    );
                }

                $fallback_query = new WP_Query( $fallback_args );
                
                // Merge the strict matches and the fallback category matches cleanly
                if ( $fallback_query->have_posts() ) {
                    $articles->posts      = array_merge( $articles->posts, $fallback_query->posts );
                    $articles->post_count = count( $articles->posts );
                }
            }

            // Output widget wrapping HTML provided securely by the active theme
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['before_widget']; 
            
            if ( ! empty( $title ) ) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $args['before_title'] . esc_html( $title ) . $args['after_title']; 
            }

            $widget_view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php';
            
            // Safely check if the view file exists before rendering
            if ( file_exists( $widget_view_path ) ) {
                // Variables $articles, $image, and $number are securely passed to this scope
                require( $widget_view_path );
            }

            // Restore original Post Data context after custom query
            wp_reset_postdata();

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['after_widget']; 
        }

        /**
         * Back-end widget form.
         */
        public function form( $instance ) {
            $title  = isset( $instance['title'] ) ? $instance['title'] : '';
            $number = isset( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            ?>
                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'dm-kcs-kb' ); ?>:</label>
                    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
                </p>

                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"><?php esc_html_e( 'Number of articles to show', 'dm-kcs-kb' ); ?>:</label>
                    <input type="number" class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>" step="1" min="1" size="3" value="<?php echo esc_attr( $number ); ?>">
                </p>

                <p>
                    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'image' ) ); ?>" <?php checked( $image ); ?>>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>"><?php esc_html_e( 'Display featured image?', 'dm-kcs-kb' ); ?></label>
                </p>
            <?php
        }

        /**
         * Sanitize widget form values as they are saved.
         */
        public function update( $new_instance, $old_instance ) {
            $instance = $old_instance;

            $instance['title']  = sanitize_text_field( $new_instance['title'] );
            $instance['number'] = absint( $new_instance['number'] );
            $instance['image']  = ! empty( $new_instance['image'] ) ? 1 : 0;

            return $instance;
        }
    }
}

if ( ! class_exists( 'DM_KCS_KB_Incoming_Links_Widget' ) ) {
    class DM_KCS_KB_Incoming_Links_Widget extends WP_Widget {

        /**
         * Register widget with WordPress.
         */
        public function __construct() {
            $widget_options = array(
                'classname'   => 'dm_kcs_kb_incoming_links_widget',
                'description' => esc_html__( 'Displays other KCS articles linking to the current article.', 'dm-kcs-kb' )
            );

            parent::__construct(
                'dm-kcs-kb-incoming-links-widget', // Base ID
                esc_html__( 'KCS Incoming Links', 'dm-kcs-kb' ), // Name
                $widget_options
            );
        }

        /**
         * Front-end display of widget.
         */
        public function widget( $args, $instance ) {
            if ( ! is_singular( 'dm-kcs-kb' ) ) {
                return;
            }

            wp_enqueue_style(
                'dm-kcs-kb-widget-style',
                DM_KCS_KB_URL . 'assets/frontend.css',
                array(),
                DM_KCS_KB_VERSION,
                'all'
            );

            $title  = ! empty( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : esc_html__( 'Linked Articles', 'dm-kcs-kb' );
            $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            $current_id = get_the_ID();
            $current_permalink = get_permalink( $current_id );
            $current_slug      = get_post_field( 'post_name', $current_id );

            $options      = get_option( 'dm_kcs_kb_options', array() );
            $archive_slug = ! empty( $options['dm_kcs_kb_archive_slug'] ) ? sanitize_title( $options['dm_kcs_kb_archive_slug'] ) : 'articles';

            global $wpdb;

            // Define clean keyword variants to match different link styles
            $search_patterns = array(
                '%' . $wpdb->esc_like( $current_permalink ) . '%',                      // Absolute link
                '%' . $wpdb->esc_like( '/' . $archive_slug . '/' . $current_slug ) . '%', // Relative CPT link
                '%' . $wpdb->esc_like( '?p=' . $current_id ) . '%',                     // Shortlink query parameter
                '%' . $wpdb->esc_like( 'p=' . $current_id ) . '%',                      // Unescaped param (inside custom query structures)
            );

            // Dynamically build the OR query matching against custom KCS meta values in postmeta
            $sql = "SELECT DISTINCT pm.post_id 
                    FROM {$wpdb->postmeta} pm 
                    INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID 
                    WHERE p.post_type = 'dm-kcs-kb' 
                      AND p.post_status = 'publish' 
                      AND pm.post_id != %d 
                      AND pm.meta_key IN ('dm_kcs_kb_issue', 'dm_kcs_kb_environment', 'dm_kcs_kb_cause', 'dm_kcs_kb_resolution') 
                      AND (";
            
            $conditions = array();
            foreach ( $search_patterns as $pattern ) {
                $conditions[] = "pm.meta_value LIKE %s";
            }
            $sql .= implode( ' OR ', $conditions ) . ")";

            // Safe, prepared SQL execution
            $prep_args = array_merge( array( $sql, $current_id ), $search_patterns );
            $matching_ids = $wpdb->get_col( call_user_func_array( array( $wpdb, 'prepare' ), $prep_args ) );

            // If no articles have links, abort rendering so empty space doesn't appear
            if ( empty( $matching_ids ) ) {
                return;
            }

            // Convert raw SQL ID results into a formal WP_Query loop context
            $query_args = array(
                'post_type'      => 'dm-kcs-kb',
                'posts_per_page' => $number,
                'post_status'    => 'publish',
                'post__in'       => $matching_ids,
                'orderby'        => 'post__in', // Maintain matching relevance
            );

            $articles = new WP_Query( $query_args );

            // Output widget wrapper
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['before_widget']; 
            
            if ( ! empty( $title ) ) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $args['before_title'] . esc_html( $title ) . $args['after_title']; 
            }

            $widget_view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php';
            
            // Reuse the existing widget render view! Very modular and clean.
            if ( file_exists( $widget_view_path ) ) {
                require( $widget_view_path );
            }

            wp_reset_postdata();

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['after_widget']; 
        }

        /**
         * Back-end widget form.
         */
        public function form( $instance ) {
            $title  = isset( $instance['title'] ) ? $instance['title'] : '';
            $number = isset( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            ?>
                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'dm-kcs-kb' ); ?>:</label>
                    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
                </p>

                <p>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"><?php esc_html_e( 'Number of articles to show', 'dm-kcs-kb' ); ?>:</label>
                    <input type="number" class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>" step="1" min="1" size="3" value="<?php echo esc_attr( $number ); ?>">
                </p>

                <p>
                    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'image' ) ); ?>" <?php checked( $image ); ?>>
                    <label for="<?php echo esc_attr( $this->get_field_id( 'image' ) ); ?>"><?php esc_html_e( 'Display featured image?', 'dm-kcs-kb' ); ?></label>
                </p>
            <?php
        }

        /**
         * Sanitize widget form values as they are saved.
         */
        public function update( $new_instance, $old_instance ) {
            $instance = $old_instance;

            $instance['title']  = sanitize_text_field( $new_instance['title'] );
            $instance['number'] = absint( $new_instance['number'] );
            $instance['image']  = ! empty( $new_instance['image'] ) ? 1 : 0;

            return $instance;
        }
    }
}

// Hook both widgets' registrations properly outside class definitions
add_action( 'widgets_init', function() {
    register_widget( 'DM_KCS_KB_Widget' );
    register_widget( 'DM_KCS_KB_Incoming_Links_Widget' );
});