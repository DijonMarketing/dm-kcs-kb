<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Add_Shortcode' ) ) {
    class DM_KCS_KB_Add_Shortcode {

        public function __construct() {
            add_shortcode( 'dm_kcs_kb_add', array( $this, 'render_shortcode' ) );
        }

        public function render_shortcode( $atts, $content = null ) {
            if ( current_user_can( 'edit_articles' ) ) {
                wp_enqueue_media();
            }

            ob_start();

            $view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_add_shortcode.php';

            if ( file_exists( $view_path ) ) {
                require $view_path;

                wp_enqueue_script( 'jquery-ui-autocomplete' );
                wp_enqueue_script( 'dm-kcs-kb-custom' );
                wp_enqueue_script( 'dm-kcs-kb-validate' );

                wp_add_inline_script(
                    'dm-kcs-kb-custom',
                    'if ( window.history.replaceState ) {
                        window.history.replaceState( null, null, window.location.href );
                    }
                    jQuery(document).ready(function($) {
                        if (typeof wp !== "undefined" && wp.Uploader && wp.Uploader.defaults) {
                            wp.Uploader.defaults.multipart_params = wp.Uploader.defaults.multipart_params || {};
                            wp.Uploader.defaults.multipart_params.kcs_article_id = 0;
                        }
                        function split(val) { return val.split(/,\\s*/); }
                        function extractLast(term) { return split(term).pop(); }
                        function setupAutocomplete($input) {
                            var availableTags = $input.data("available-tags") || [];
                            if (availableTags.length && $.ui && $.ui.autocomplete) {
                                $input.on("keydown", function(event) {
                                    if (event.keyCode === $.ui.keyCode.TAB && $(this).autocomplete("instance").menu.active) {
                                        event.preventDefault();
                                    }
                                }).autocomplete({
                                    minLength: 0,
                                    source: function(request, response) {
                                        response($.ui.autocomplete.filter(availableTags, extractLast(request.term)));
                                    },
                                    focus: function() { return false; },
                                    select: function(event, ui) {
                                        var terms = split(this.value);
                                        terms.pop();
                                        terms.push(ui.item.value);
                                        terms.push("");
                                        this.value = terms.join(", ");
                                        return false;
                                    }
                                });
                            }
                        }
                        setupAutocomplete($("#dm_kcs_kb_categories"));
                        setupAutocomplete($("#dm_kcs_kb_keywords"));
                    });'
                );
            } else {
                echo '<p>' . esc_html__( 'Error: Add Article form is currently unavailable.', 'dm-kcs-kb' ) . '</p>';
            }

            return ob_get_clean();
        }
    }
}