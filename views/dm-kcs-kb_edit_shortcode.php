<?php
/**
 * View for the [dm_kcs_kb_edit] shortcode.
 * Handles the logic for editing an article with Category & Keyword Autocomplete
 * and dynamic required field validation with minimum length checks.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! is_user_logged_in() ) {
    echo '<p>' . esc_html__( 'You must be logged in to edit an article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

if ( ! isset( $_GET['post'] ) || empty( $_GET['post'] ) ) {
    echo '<p>' . esc_html__( 'No article specified for editing.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$post_id = absint( $_GET['post'] );

if ( ! current_user_can( 'edit_post', $post_id ) ) {
    echo '<p>' . esc_html__( 'You do not have permission to edit this article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$post_to_edit = get_post( $post_id );
if ( ! $post_to_edit || $post_to_edit->post_type !== 'dm-kcs-kb' ) {
    echo '<p>' . esc_html__( 'Invalid article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$errors   = array();
$hasError = false;
$success  = false;
$options  = get_option( 'dm_kcs_kb_options', array() );

$issue_label       = ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
$environment_label = ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
$cause_label       = ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
$resolution_label  = ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
$keywords_label    = ! empty( $options['dm_kcs_kb_keywords_label'] ) ? $options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );
$min_length        = isset( $options['dm_kcs_kb_min_length'] ) ? absint( $options['dm_kcs_kb_min_length'] ) : 10;

/**
 * Strict Allowed HTML Whitelist
 * This explicitly forbids 'style', 'class', 'id', 'font', and 'color' attributes.
 */
$kcs_strict_html = array(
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

if ( isset( $_POST['submitted'] ) && isset( $_POST['dm_kcs_kb_nonce'] ) ) {
    if ( wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ) {
        
        $title       = isset( $_POST['dm_kcs_kb_title'] ) ? wp_unslash( $_POST['dm_kcs_kb_title'] ) : '';
        $issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_unslash( $_POST['dm_kcs_kb_issue'] ) : '';
        $environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_unslash( $_POST['dm_kcs_kb_environment'] ) : '';
        $cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_unslash( $_POST['dm_kcs_kb_cause'] ) : '';
        $resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_unslash( $_POST['dm_kcs_kb_resolution'] ) : '';
        $categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? wp_unslash( $_POST['dm_kcs_kb_categories'] ) : '';
        $keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? wp_unslash( $_POST['dm_kcs_kb_keywords'] ) : '';

        // Validation logic based on settings
        if ( trim( $title ) === '' ) {
            $errors[] = esc_html__( 'Please enter the Title', 'dm-kcs-kb' );
            $hasError = true;
        }

        // Helper to check content length without HTML tags
        $check_length = function( $content, $label ) use ( $min_length, &$errors, &$hasError ) {
            $clean_content = trim( wp_strip_all_tags( $content ) );
            if ( mb_strlen( $clean_content ) < $min_length ) {
                $errors[] = sprintf( 
                    esc_html__( '%1$s must be at least %2$d characters long.', 'dm-kcs-kb' ), 
                    $label, 
                    $min_length 
                );
                $hasError = true;
            }
        };

        if ( ! empty( $options['dm_kcs_kb_issue_required'] ) ) $check_length( $issue, $issue_label );
        if ( ! empty( $options['dm_kcs_kb_environment_required'] ) ) $check_length( $environment, $environment_label );
        if ( ! empty( $options['dm_kcs_kb_cause_required'] ) ) $check_length( $cause, $cause_label );
        if ( ! empty( $options['dm_kcs_kb_resolution_required'] ) ) $check_length( $resolution, $resolution_label );
        if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) $check_length( $keywords, $keywords_label );

        if ( $hasError === false ) {
            // Filter keywords cleanly
            $clean_keywords = wp_strip_all_tags( $keywords );
            $clean_keywords = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $clean_keywords );
            $clean_keywords = sanitize_text_field( $clean_keywords );

            $scrubbed_issue       = wp_kses( $issue, $kcs_strict_html );
            $scrubbed_environment = wp_kses( $environment, $kcs_strict_html );
            $scrubbed_cause       = wp_kses( $cause, $kcs_strict_html );
            $scrubbed_resolution  = wp_kses( $resolution, $kcs_strict_html );

            // Re-compile index strings dynamically
            $compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                $scrubbed_issue,
                $scrubbed_environment,
                $scrubbed_cause,
                $scrubbed_resolution,
                $clean_keywords
            );

            $updated_post = array(
                'ID'           => $post_id,
                'post_title'   => sanitize_text_field( $title ),
                'post_content' => $compiled_content, // Map content natively for standard queries
                'meta_input'   => array(
                    'dm_kcs_kb_issue'       => $scrubbed_issue,
                    'dm_kcs_kb_environment' => $scrubbed_environment,
                    'dm_kcs_kb_cause'       => $scrubbed_cause,
                    'dm_kcs_kb_resolution'  => $scrubbed_resolution,
                    '_edit_last'            => get_current_user_id(), // Track the editor ID natively for the frontend forms
                )
            );

            $result = wp_update_post( $updated_post );
            if ( ! is_wp_error( $result ) ) {
                $success = true;

                // Sync taxonomies
                $parsed_categories = array_map( 'trim', explode( ',', $categories ) );
                wp_set_object_terms( $post_id, $parsed_categories, 'dm-kcs-kb-categories' );

                $parsed_keywords = array_map( 'trim', explode( ',', $clean_keywords ) );
                wp_set_object_terms( $post_id, $parsed_keywords, 'dm-kcs-kb-tags' );
            } else {
                $errors[] = $result->get_error_message();
            }
        }
    }
}

$category_list    = get_the_term_list( $post_id, 'dm-kcs-kb-categories', '', ', ' );
$keyword_list     = get_the_term_list( $post_id, 'dm-kcs-kb-tags', '', ', ' );

$curr_title       = isset( $_POST['dm_kcs_kb_title'] ) ? wp_unslash( $_POST['dm_kcs_kb_title'] ) : get_the_title( $post_id );
$curr_issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_unslash( $_POST['dm_kcs_kb_issue'] ) : get_post_meta( $post_id, 'dm_kcs_kb_issue', true );
$curr_environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_unslash( $_POST['dm_kcs_kb_environment'] ) : get_post_meta( $post_id, 'dm_kcs_kb_environment', true );
$curr_cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_unslash( $_POST['dm_kcs_kb_cause'] ) : get_post_meta( $post_id, 'dm_kcs_kb_cause', true );
$curr_resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_unslash( $_POST['dm_kcs_kb_resolution'] ) : get_post_meta( $post_id, 'dm_kcs_kb_resolution', true );

$curr_categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? wp_unslash( $_POST['dm_kcs_kb_categories'] ) : ( ( $category_list && ! is_wp_error( $category_list ) ) ? strip_tags( $category_list ) : '' );
$curr_keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? wp_unslash( $_POST['dm_kcs_kb_keywords'] ) : ( ( $keyword_list && ! is_wp_error( $keyword_list ) ) ? strip_tags( $keyword_list ) : '' );
$is_flagged       = get_post_meta( $post_id, '_dm_kcs_kb_flagged', true ) === '1';

// Fetch all existing categories & keywords for autocomplete lists
$all_categories = get_terms( array( 'taxonomy' => 'dm-kcs-kb-categories', 'hide_empty' => false ) );
$category_names = ! is_wp_error( $all_categories ) ? wp_list_pluck( $all_categories, 'name' ) : array();

$all_keywords   = get_terms( array( 'taxonomy' => 'dm-kcs-kb-tags', 'hide_empty' => false ) );
$keyword_names  = ! is_wp_error( $all_keywords ) ? wp_list_pluck( $all_keywords, 'name' ) : array();

/**
 * Configure restricted editor settings to scrub external formatting
 */
$restricted_editor_settings = array(
    'media_buttons' => false,
    'tinymce'       => array(
        'toolbar1'      => 'bold,italic,bullist,numlist,link,unlink,undo,redo,removeformat',
        'toolbar2'      => '',
        'paste_as_text' => true,
    ),
    'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,close' )
);
?>

<div class="dm-kcs-kb dm-kcs-kb-form-container">
    <div class="kcs-flag-floating-wrapper">
        <button type="button" id="dm-kcs-kb-flag-toggle" class="kcs-flag-toggle <?php echo $is_flagged ? 'is-flagged' : ''; ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'dm_kcs_kb_flag_nonce' ) ); ?>" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" aria-pressed="<?php echo $is_flagged ? 'true' : 'false'; ?>" title="<?php esc_attr_e( 'Toggle KCS review flag for this article', 'dm-kcs-kb' ); ?>">
            <svg class="kcs-flag-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>
            <span class="kcs-flag-label"><?php echo $is_flagged ? esc_html__( 'Flagged for Review', 'dm-kcs-kb' ) : esc_html__( 'Flag Article', 'dm-kcs-kb' ); ?></span>
        </button>
    </div>
    <h2><?php esc_html_e( 'Edit KCS Article', 'dm-kcs-kb' ); ?></h2>
    
    <?php if ( $success ) : ?>
        <div class="success"><p><?php esc_html_e( 'Article updated successfully!', 'dm-kcs-kb' ); ?> <a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php _e( 'View Article', 'dm-kcs-kb' ); ?></a></p></div>
    <?php endif; ?>

    <?php if ( ! empty( $errors ) ) : foreach ( $errors as $error ) : ?>
        <div class="error"><?php echo esc_html( $error ); ?></div>
    <?php endforeach; endif; ?>

    <form action="" method="POST" id="dm-kcs-kb-form">
        <div class="kcs-form-field">
            <label for="dm_kcs_kb_title"><?php esc_html_e( 'Article Title', 'dm-kcs-kb' ); ?> <span class="required">*</span></label>
            <input type="text" name="dm_kcs_kb_title" id="dm_kcs_kb_title" value="<?php echo esc_attr( $curr_title ); ?>" required />
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $issue_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_issue_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $issue_settings = $restricted_editor_settings;
            $issue_settings['textarea_rows'] = 8;
            wp_editor( $curr_issue, 'dm_kcs_kb_issue', $issue_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $environment_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_environment_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $env_settings = $restricted_editor_settings;
            $env_settings['textarea_rows'] = 4;
            wp_editor( $curr_environment, 'dm_kcs_kb_environment', $env_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $cause_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_cause_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $cause_settings = $restricted_editor_settings;
            $cause_settings['textarea_rows'] = 4;
            wp_editor( $curr_cause, 'dm_kcs_kb_cause', $cause_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $resolution_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_resolution_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $res_settings = $restricted_editor_settings;
            $res_settings['textarea_rows'] = 8;
            wp_editor( $curr_resolution, 'dm_kcs_kb_resolution', $res_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_categories"><?php esc_html_e( 'Categories (Comma Separated)', 'dm-kcs-kb' ); ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_categories" 
                id="dm_kcs_kb_categories" 
                value="<?php echo esc_attr( $curr_categories ); ?>" 
                data-available-tags="<?php echo esc_attr( wp_json_encode( $category_names ) ); ?>"
            />
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_keywords"><?php echo esc_html( $keywords_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_keywords" 
                id="dm_kcs_kb_keywords" 
                value="<?php echo esc_attr( $curr_keywords ); ?>" 
                placeholder="<?php esc_attr_e( 'Enter search keywords separated by commas...', 'dm-kcs-kb' ); ?>"
                data-available-tags="<?php echo esc_attr( wp_json_encode( $keyword_names ) ); ?>"
                <?php if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) echo 'required'; ?>
            />
            <p class="description" style="font-size: 12px; color: #718096; margin-top: 4px;"><?php esc_html_e( 'Keywords are normalized through search-as-you-type to maintain clean and reliable search indices.', 'dm-kcs-kb' ); ?></p>
        </div>

        <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo wp_create_nonce( 'dm_kcs_kb_nonce' ); ?>">
        <input type="hidden" name="submitted" value="true" />
        
        <div class="kcs-form-submit">
            <input type="submit" value="<?php esc_attr_e( 'Save Changes', 'dm-kcs-kb' ); ?>" />
        </div>
    </form>
</div>

<script>
if ( window.history.replaceState ) {
    window.history.replaceState( null, null, window.location.href );
}

jQuery(document).ready(function($) {
    function split(val) { return val.split(/,\s*/); }
    function extractLast(term) { return split(term).pop(); }

    function setupAutocomplete($input) {
        const availableTags = $input.data('available-tags') || [];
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

    setupAutocomplete($('#dm_kcs_kb_categories'));
    setupAutocomplete($('#dm_kcs_kb_keywords'));

    $('#dm-kcs-kb-flag-toggle').on('click', function() {
        var $btn = $(this);
        if ($btn.prop('disabled')) {
            return;
        }

        $btn.prop('disabled', true).addClass('is-loading');

        $.post($btn.data('ajax-url'), {
            action: 'dm_kcs_kb_toggle_flag',
            post_id: $btn.data('post-id'),
            nonce: $btn.data('nonce')
        })
        .done(function(response) {
            if (response && response.success) {
                var flagged = !!response.data.flagged;
                $btn.toggleClass('is-flagged', flagged);
                $btn.attr('aria-pressed', flagged ? 'true' : 'false');
                $btn.find('.kcs-flag-label').text(response.data.label);
            }
        })
        .always(function() {
            $btn.prop('disabled', false).removeClass('is-loading');
        });
    });
});
</script>