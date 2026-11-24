<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'DM_KCS_KB_Edit_Shortcode' ) ) {
    class DM_KCS_KB_Edit_Shortcode {

        public function __construct() {
            add_shortcode( 'dm_kcs_kb_edit', array( $this, 'render_shortcode' ) );
        }

        public function render_shortcode( $atts, $content = null ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID query param for loading the edit view.
            $article_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

            if ( $article_id && current_user_can( 'edit_post', $article_id ) ) {
                wp_enqueue_media( array( 'post' => $article_id ) );
            }

            ob_start();

            $view_path = DM_KCS_KB_PATH . 'views/dm-kcs-kb_edit_shortcode.php';

            if ( file_exists( $view_path ) ) {
                require $view_path;

                wp_enqueue_script( 'jquery-ui-autocomplete' );
                wp_enqueue_script( 'dm-kcs-kb-custom' );
                wp_enqueue_script( 'dm-kcs-kb-validate' );

                $inline_js = sprintf(
                    'if ( window.history.replaceState ) {
                        window.history.replaceState( null, null, window.location.href );
                    }
                    jQuery(document).ready(function($) {
                        var kcsArticleId = %d;
                        if (typeof wp !== "undefined" && wp.Uploader && wp.Uploader.defaults) {
                            wp.Uploader.defaults.multipart_params = wp.Uploader.defaults.multipart_params || {};
                            wp.Uploader.defaults.multipart_params.kcs_article_id = kcsArticleId;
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

                        $("#dm-kcs-kb-flag-toggle").on("click", function() {
                            var $btn = $(this);
                            if ($btn.prop("disabled")) {
                                return;
                            }
                            $btn.prop("disabled", true).addClass("is-loading");
                            $.post($btn.data("ajax-url"), {
                                action: "dm_kcs_kb_toggle_flag",
                                post_id: $btn.data("post-id"),
                                nonce: $btn.data("nonce")
                            })
                            .done(function(response) {
                                if (response && response.success) {
                                    var flagged = !!response.data.flagged;
                                    $btn.toggleClass("is-flagged", flagged);
                                    $btn.attr("aria-pressed", flagged ? "true" : "false");
                                    $btn.find(".kcs-flag-label").text(response.data.label);
                                }
                            })
                            .always(function() {
                                $btn.prop("disabled", false).removeClass("is-loading");
                            });
                        });
                    });',
                    absint( $article_id )
                );

                wp_add_inline_script( 'dm-kcs-kb-custom', $inline_js );
            } else {
                echo '<p>' . esc_html__( 'Error: Edit Article form is currently unavailable.', 'dm-kcs-kb' ) . '</p>';
            }

            return ob_get_clean();
        }
    }
}