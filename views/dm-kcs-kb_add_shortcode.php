<?php
/**
 * View for the [dm_kcs_kb_add] shortcode.
 * Handles the logic for submitting a new KCS article with Category Autocomplete,
 * dynamic required field validation, and strict HTML scrubbing.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Prevent non-logged in users from seeing the form
if ( ! is_user_logged_in() ) {
    echo '<p>' . esc_html__( 'You must be logged in to submit an article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$errors   = array();
$hasError = false;
$success  = false;
$new_id   = '';

$options           = get_option( 'dm_kcs_kb_options', array() );
$issue_label       = ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
$environment_label = ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
$cause_label       = ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
$resolution_label  = ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
$keywords_label    = ! empty( $options['dm_kcs_kb_keywords_label'] ) ? $options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb');
$min_length        = isset( $options['dm_kcs_kb_min_length'] ) ? absint( $options['dm_kcs_kb_min_length'] ) : 10;

/**
 * Strict Allowed HTML Whitelist
 * This explicitly forbids 'style', 'class', 'font', and 'color' attributes.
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

$title = $issue = $environment = $cause = $resolution = $keywords = $categories = '';

if ( isset( $_POST['submitted'] ) && isset( $_POST['dm_kcs_kb_nonce'] ) ) {
    if ( wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ) {
        
        $title       = isset( $_POST['dm_kcs_kb_title'] ) ? wp_unslash( $_POST['dm_kcs_kb_title'] ) : '';
        $issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_unslash( $_POST['dm_kcs_kb_issue'] ) : '';
        $environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_unslash( $_POST['dm_kcs_kb_environment'] ) : '';
        $cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_unslash( $_POST['dm_kcs_kb_cause'] ) : '';
        $resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_unslash( $_POST['dm_kcs_kb_resolution'] ) : '';
        $keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? wp_unslash( $_POST['dm_kcs_kb_keywords'] ) : '';
        $categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? wp_unslash( $_POST['dm_kcs_kb_categories'] ) : '';

        // Validation logic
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

        if ( $hasError === false ) {
            $post_info = array(
                'post_type'    => 'dm-kcs-kb',
                'post_title'   => sanitize_text_field( $title ),
                'tax_input'    => array(
                    'dm-kcs-kb-categories' => sanitize_text_field( $categories )
                ),
                'meta_input'   => array(
                    // Scrub HTML strictly on save using the custom whitelist
                    'dm_kcs_kb_issue'       => wp_kses( $issue, $kcs_strict_html ),
                    'dm_kcs_kb_environment' => wp_kses( $environment, $kcs_strict_html ),
                    'dm_kcs_kb_cause'       => wp_kses( $cause, $kcs_strict_html ),
                    'dm_kcs_kb_resolution'  => wp_kses( $resolution, $kcs_strict_html ),
                    'dm_kcs_kb_keywords'    => wp_kses( $keywords, $kcs_strict_html)
                ),
                'post_status'  => 'pending'
            );

            $post_id = wp_insert_post( $post_info );

            if ( ! is_wp_error( $post_id ) ) {
                $success = true;
                // Use the raw post ID for CRM linking consistency
                $new_id = $post_id;
                $title = $issue = $environment = $cause = $resolution = $keywords = $categories = '';
            } else {
                $errors[] = esc_html__( 'An error occurred while saving the article.', 'dm-kcs-kb' );
            }
        }
    }
}

// Autocomplete Category Logic
$all_categories = get_terms( array( 'taxonomy' => 'dm-kcs-kb-categories', 'hide_empty' => false ) );
$category_names = ! is_wp_error( $all_categories ) ? wp_list_pluck( $all_categories, 'name' ) : array();

/**
 * Configure restricted editor settings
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
    <h2><?php esc_html_e( 'Submit KCS Article', 'dm-kcs-kb' ); ?></h2>
    
    <?php if ( $success ) : ?>
        <div class="success">
            <p><?php esc_html_e( 'Article submitted successfully!', 'dm-kcs-kb' ); ?></p>
            <p>
                <strong><?php esc_html_e( 'Article ID:', 'dm-kcs-kb' ); ?></strong> 
                <code><?php echo esc_html( $new_id ); ?></code>
            </p>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $errors ) ) : foreach ( $errors as $error ) : ?>
        <div class="error"><?php echo esc_html( $error ); ?></div>
    <?php endforeach; endif; ?>

    <form action="" method="POST" id="dm-kcs-kb-form">
        <div class="kcs-form-field">
            <label for="dm_kcs_kb_title"><?php esc_html_e( 'Article Title', 'dm-kcs-kb' ); ?> <span class="required">*</span></label>
            <input type="text" name="dm_kcs_kb_title" id="dm_kcs_kb_title" value="<?php echo esc_attr( $title ); ?>" required />
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $issue_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_issue_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $issue_settings = $restricted_editor_settings;
            $issue_settings['textarea_rows'] = 8;
            wp_editor( $issue, 'dm_kcs_kb_issue', $issue_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $environment_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_environment_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $env_settings = $restricted_editor_settings;
            $env_settings['textarea_rows'] = 4;
            wp_editor( $environment, 'dm_kcs_kb_environment', $env_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $cause_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_cause_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $cause_settings = $restricted_editor_settings;
            $cause_settings['textarea_rows'] = 4;
            wp_editor( $cause, 'dm_kcs_kb_cause', $cause_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $resolution_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_resolution_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php 
            $res_settings = $restricted_editor_settings;
            $res_settings['textarea_rows'] = 8;
            wp_editor( $resolution, 'dm_kcs_kb_resolution', $res_settings ); 
            ?>
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_keywords"><?php echo esc_html( $keywords_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <input
                type="text"
                name="dm_kcs_kb_keywords" 
                id="dm_kcs_kb_keywords" 
                value="<?php echo esc_attr( $keywords ); ?>"                
            />            
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_categories"><?php esc_html_e( 'Categories (Comma Separated)', 'dm-kcs-kb' ); ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_categories" 
                id="dm_kcs_kb_categories" 
                value="<?php echo esc_attr( $categories ); ?>" 
                data-available-tags="<?php echo esc_attr( wp_json_encode( $category_names ) ); ?>"
            />
        </div>

        <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo wp_create_nonce( 'dm_kcs_kb_nonce' ); ?>">
        <input type="hidden" name="submitted" value="true" />
        
        <div class="kcs-form-submit">
            <input type="submit" value="<?php esc_attr_e( 'Submit for Review', 'dm-kcs-kb' ); ?>" />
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

    const $catInput = $('#dm_kcs_kb_categories');
    const availableTags = $catInput.data('available-tags') || [];

    if (availableTags.length && $.ui && $.ui.autocomplete) {
        $catInput.on("keydown", function(event) {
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
});
</script>