<?php

if ( ! class_exists( 'DM_KCS_KB_Widget' ) ) {
    class DM_KCS_KB_Widget extends WP_Widget {

        /**
         * Register widget with WordPress.
         */
        public function __construct() {
            $widget_options = [
                'classname'   => 'dm_kcs_kb_widget',
                'description' => esc_html__( 'Displays related KCS articles based on shared categories, environment keywords, and KCS tags.', 'dm-kcs-kb' ),
            ];

            parent::__construct(
                'dm-kcs-kb-widget',
                esc_html__( 'KCS Related Articles', 'dm-kcs-kb' ),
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
                [],
                DM_KCS_KB_VERSION,
                'all'
            );

            $title  = ! empty( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : esc_html__( 'Related Articles', 'dm-kcs-kb' );
            $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            $current_post_id = get_the_ID();

            // Helper to tokenize any string into unique, lowercase 3+ character words (language-agnostic)
            $tokenize = function( $text ) {
                $clean = wp_strip_all_tags( (string) $text );
                $clean = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $clean );
                $clean = mb_strtolower( trim( $clean ) );
                if ( $clean === '' ) {
                    return [];
                }
                $words = preg_split( '/\s+/', $clean );
                $valid = array_filter( $words, function( $word ) {
                    return mb_strlen( $word ) >= 3;
                } );
                return array_values( array_unique( $valid ) );
            };

            // 1. Gather current article signals: Categories, Keywords, and ALL Environment words
            $cat_terms    = get_the_terms( $current_post_id, 'dm-kcs-kb-categories' );
            $term_ids     = ( ! empty( $cat_terms ) && ! is_wp_error( $cat_terms ) ) ? array_map( 'intval', wp_list_pluck( $cat_terms, 'term_id' ) ) : [];

            $kw_terms     = get_the_terms( $current_post_id, 'dm-kcs-kb-tags' );
            $keyword_ids  = ( ! empty( $kw_terms ) && ! is_wp_error( $kw_terms ) ) ? array_map( 'intval', wp_list_pluck( $kw_terms, 'term_id' ) ) : [];

            $current_env  = get_post_meta( $current_post_id, 'dm_kcs_kb_environment', true );
            $target_words = $tokenize( $current_env );

            // If the article has no Categories, Keywords, or Environment words, nothing can match
            if ( empty( $term_ids ) && empty( $keyword_ids ) && empty( $target_words ) ) {
                return;
            }

            // 2. Single fast, indexed candidate query:
            // Pulls published articles sharing at least 1 Category OR at least 1 Keyword (or all if neither exists)
            // WordPress automatically primes postmeta and taxonomy term caches in bulk for these candidates.
            $candidate_args = [
                'post_type'      => 'dm-kcs-kb',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'post__not_in'   => [ $current_post_id ],
                'orderby'        => 'title',
                'order'          => 'ASC',
            ];

            $tax_clauses = [];
            if ( ! empty( $term_ids ) ) {
                $tax_clauses[] = [
                    'taxonomy' => 'dm-kcs-kb-categories',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ];
            }
            if ( ! empty( $keyword_ids ) ) {
                $tax_clauses[] = [
                    'taxonomy' => 'dm-kcs-kb-tags',
                    'field'    => 'term_id',
                    'terms'    => $keyword_ids,
                ];
            }

            if ( count( $tax_clauses ) > 1 ) {
                $tax_clauses['relation']     = 'OR';
                $candidate_args['tax_query'] = $tax_clauses;
            } elseif ( count( $tax_clauses ) === 1 ) {
                $candidate_args['tax_query'] = $tax_clauses;
            }

            $candidates_query = new WP_Query( $candidate_args );

            if ( ! $candidates_query->have_posts() ) {
                return;
            }

            // 3. Score every candidate in PHP across the ENTIRE Environment field + Categories + Keywords
            $scored_candidates = [];
            $min_score         = 5; // Requires meaningful overlap (e.g., Category + Env word, or 2+ Env words, or Keyword + Env word)

            foreach ( $candidates_query->posts as $candidate ) {
                $score = 0;

                // +3 points per matching whole word anywhere in the Environment field
                if ( ! empty( $target_words ) ) {
                    $cand_env   = get_post_meta( $candidate->ID, 'dm_kcs_kb_environment', true );
                    $cand_words = $tokenize( $cand_env );
                    if ( ! empty( $cand_words ) ) {
                        $shared_words = array_intersect( $target_words, $cand_words );
                        $score       += count( $shared_words ) * 3;
                    }
                }

                // +4 points per shared KCS Keyword
                if ( ! empty( $keyword_ids ) ) {
                    $cand_kws = get_the_terms( $candidate->ID, 'dm-kcs-kb-tags' );
                    if ( ! empty( $cand_kws ) && ! is_wp_error( $cand_kws ) ) {
                        $cand_kw_ids = array_map( 'intval', wp_list_pluck( $cand_kws, 'term_id' ) );
                        $shared_kws  = array_intersect( $keyword_ids, $cand_kw_ids );
                        $score      += count( $shared_kws ) * 4;
                    }
                }

                // +2 points per shared KCS Category
                if ( ! empty( $term_ids ) ) {
                    $cand_cats = get_the_terms( $candidate->ID, 'dm-kcs-kb-categories' );
                    if ( ! empty( $cand_cats ) && ! is_wp_error( $cand_cats ) ) {
                        $cand_cat_ids = array_map( 'intval', wp_list_pluck( $cand_cats, 'term_id' ) );
                        $shared_cats  = array_intersect( $term_ids, $cand_cat_ids );
                        $score       += count( $shared_cats ) * 2;
                    }
                }

                if ( $score >= $min_score ) {
                    $scored_candidates[] = [
                        'post'  => $candidate,
                        'score' => $score,
                        'title' => $candidate->post_title,
                    ];
                }
            }

            if ( empty( $scored_candidates ) ) {
                return;
            }

            // 4. Sort by highest relevance score first, breaking ties alphabetically by title
            usort( $scored_candidates, function( $a, $b ) {
                if ( $a['score'] === $b['score'] ) {
                    return strcasecmp( $a['title'], $b['title'] );
                }
                return ( $b['score'] <=> $a['score'] );
            } );

            $top_matches = array_slice( array_column( $scored_candidates, 'post' ), 0, $number );
            $matched_ids = wp_list_pluck( $top_matches, 'ID' );

            // Run a standard WP_Query preserving our exact relevance score order ('post__in')
            $articles = new WP_Query( [
                'post_type'      => 'dm-kcs-kb',
                'post_status'    => 'publish',
                'posts_per_page' => count( $matched_ids ),
                'post__in'       => $matched_ids,
                'orderby'        => 'post__in',
            ] );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['before_widget'];

            if ( ! empty( $title ) ) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
            }

            $widget_view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php';

            if ( file_exists( $widget_view_path ) ) {
                require $widget_view_path;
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
            $instance           = $old_instance;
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
            $widget_options = [
                'classname'   => 'dm_kcs_kb_incoming_links_widget',
                'description' => esc_html__( 'Displays other KCS articles linking to the current article.', 'dm-kcs-kb' ),
            ];

            parent::__construct(
                'dm-kcs-kb-incoming-links-widget',
                esc_html__( 'KCS Incoming Links', 'dm-kcs-kb' ),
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
                [],
                DM_KCS_KB_VERSION,
                'all'
            );

            $title  = ! empty( $instance['title'] ) ? apply_filters( 'widget_title', $instance['title'] ) : esc_html__( 'Linked Articles', 'dm-kcs-kb' );
            $number = ! empty( $instance['number'] ) ? absint( $instance['number'] ) : 5;
            $image  = isset( $instance['image'] ) ? (bool) $instance['image'] : false;

            $current_id        = get_the_ID();
            $current_permalink = get_permalink( $current_id );
            $current_slug      = get_post_field( 'post_name', $current_id );

            $options      = get_option( 'dm_kcs_kb_options', [] );
            $archive_slug = ! empty( $options['dm_kcs_kb_archive_slug'] ) ? sanitize_title( $options['dm_kcs_kb_archive_slug'] ) : 'articles';

            global $wpdb;

            $search_patterns = [
                '%' . $wpdb->esc_like( $current_permalink ) . '%',
                '%' . $wpdb->esc_like( '/' . $archive_slug . '/' . $current_slug ) . '%',
                '%' . $wpdb->esc_like( '?p=' . $current_id ) . '%',
                '%' . $wpdb->esc_like( 'p=' . $current_id ) . '%',
            ];

            $sql = "SELECT DISTINCT pm.post_id 
                    FROM {$wpdb->postmeta} pm 
                    INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID 
                    WHERE p.post_type = 'dm-kcs-kb' 
                      AND p.post_status = 'publish' 
                      AND pm.post_id != %d 
                      AND pm.meta_key IN ('dm_kcs_kb_issue', 'dm_kcs_kb_environment', 'dm_kcs_kb_cause', 'dm_kcs_kb_resolution') 
                      AND (";

            $conditions = [];
            foreach ( $search_patterns as $pattern ) {
                $conditions[] = 'pm.meta_value LIKE %s';
            }
            $sql .= implode( ' OR ', $conditions ) . ')';

            $prep_args    = array_merge( [ $sql, $current_id ], $search_patterns );
            $matching_ids = $wpdb->get_col( call_user_func_array( [ $wpdb, 'prepare' ], $prep_args ) );

            if ( empty( $matching_ids ) ) {
                return;
            }

            $query_args = [
                'post_type'      => 'dm-kcs-kb',
                'posts_per_page' => $number,
                'post_status'    => 'publish',
                'post__in'       => $matching_ids,
                'orderby'        => 'post__in',
            ];

            $articles = new WP_Query( $query_args );

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $args['before_widget'];

            if ( ! empty( $title ) ) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
            }

            $widget_view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_widget.php';

            if ( file_exists( $widget_view_path ) ) {
                require $widget_view_path;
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
            $instance           = $old_instance;
            $instance['title']  = sanitize_text_field( $new_instance['title'] );
            $instance['number'] = absint( $new_instance['number'] );
            $instance['image']  = ! empty( $new_instance['image'] ) ? 1 : 0;

            return $instance;
        }
    }
}

add_action( 'widgets_init', function() {
    register_widget( 'DM_KCS_KB_Widget' );
    register_widget( 'DM_KCS_KB_Incoming_Links_Widget' );
} );