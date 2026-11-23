<?php
/**
 * View for the [dm_kcs_kb_add] shortcode.
 * Handles submitting a new KCS article with screenshot uploads organized into
 * /wp-content/uploads/kcs-articles/{article-id}/, Category & Keyword Autocomplete,
 * dynamic required field validation, and strict HTML scrubbing.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! current_user_can( 'edit_articles' ) ) {
    echo '<p>' . esc_html__( 'You do not have permission to submit an article.', 'dm-kcs-kb' ) . '</p>';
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
$keywords_label    = ! empty( $options['dm_kcs_kb_keywords_label'] ) ? $options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );
$min_length        = isset( $options['dm_kcs_kb_min_length'] ) ? absint( $options['dm_kcs_kb_min_length'] ) : 10;

$kcs_strict_html = DM_KCS_KB_Post_Type::get_strict_html_whitelist();

$title = $issue = $environment = $cause = $resolution = $categories = $keywords = '';

if ( isset( $_POST['submitted'] ) && isset( $_POST['dm_kcs_kb_nonce'] ) ) {
    if ( wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ) {
        
        $title       = isset( $_POST['dm_kcs_kb_title'] ) ? wp_unslash( $_POST['dm_kcs_kb_title'] ) : '';
        $issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_unslash( $_POST['dm_kcs_kb_issue'] ) : '';
        $environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_unslash( $_POST['dm_kcs_kb_environment'] ) : '';
        $cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_unslash( $_POST['dm_kcs_kb_cause'] ) : '';
        $resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_unslash( $_POST['dm_kcs_kb_resolution'] ) : '';
        $categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? wp_unslash( $_POST['dm_kcs_kb_categories'] ) : '';
        $keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? wp_unslash( $_POST['dm_kcs_kb_keywords'] ) : '';

        if ( trim( $title ) === '' ) {
            $errors[] = esc_html__( 'Please enter the Title', 'dm-kcs-kb' );
            $hasError = true;
        }

        // Helper to check content length without HTML tags (counts an uploaded <img> as valid content too)
        $check_length = function( $content, $label ) use ( $min_length, &$errors, &$hasError ) {
            $has_image     = ( stripos( $content, '<img' ) !== false );
            $clean_content = trim( wp_strip_all_tags( $content ) );
            if ( ! $has_image && mb_strlen( $clean_content ) < $min_length ) {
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
            $clean_keywords = wp_strip_all_tags( $keywords );
            $clean_keywords = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $clean_keywords );
            $clean_keywords = sanitize_text_field( $clean_keywords );

            $scrubbed_issue       = wp_kses( do_shortcode( $issue ), $kcs_strict_html );
            $scrubbed_environment = wp_kses( do_shortcode( $environment ), $kcs_strict_html );
            $scrubbed_cause       = wp_kses( do_shortcode( $cause ), $kcs_strict_html );
            $scrubbed_resolution  = wp_kses( do_shortcode( $resolution ), $kcs_strict_html );

            $compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                $scrubbed_issue,
                $scrubbed_environment,
                $scrubbed_cause,
                $scrubbed_resolution,
                $clean_keywords
            );

            $post_info = array(
                'post_type'    => 'dm-kcs-kb',
                'post_title'   => sanitize_text_field( $title ),
                'post_content' => $compiled_content,
                'meta_input'   => array(
                    'dm_kcs_kb_issue'       => $scrubbed_issue,
                    'dm_kcs_kb_environment' => $scrubbed_environment,
                    'dm_kcs_kb_cause'       => $scrubbed_cause,
                    'dm_kcs_kb_resolution'  => $scrubbed_resolution,
                ),
                'post_status'  => 'pending'
            );

            $post_id = wp_insert_post( $post_info );

            if ( ! is_wp_error( $post_id ) ) {
                $success = true;
                $new_id  = $post_id;

                // Migrate any screenshots uploaded during creation into /kcs-articles/{new_post_id}/
                $migrated = DM_KCS_KB::finalize_pending_article_uploads(
                    $post_id,
                    get_current_user_id(),
                    array(
                        'issue'       => $scrubbed_issue,
                        'environment' => $scrubbed_environment,
                        'cause'       => $scrubbed_cause,
                        'resolution'  => $scrubbed_resolution,
                    )
                );

                update_post_meta( $post_id, 'dm_kcs_kb_issue', $migrated['issue'] );
                update_post_meta( $post_id, 'dm_kcs_kb_environment', $migrated['environment'] );
                update_post_meta( $post_id, 'dm_kcs_kb_cause', $migrated['cause'] );
                update_post_meta( $post_id, 'dm_kcs_kb_resolution', $migrated['resolution'] );

                $final_compiled = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                    $migrated['issue'],
                    $migrated['environment'],
                    $migrated['cause'],
                    $migrated['resolution'],
                    $clean_keywords
                );
                wp_update_post( array(
                    'ID'           => $post_id,
                    'post_content' => $final_compiled,
                ) );

                if ( ! empty( $categories ) ) {
                    $parsed_categories = array_map( 'trim', explode( ',', $categories ) );
                    wp_set_object_terms( $post_id, $parsed_categories, 'dm-kcs-kb-categories' );
                }

                if ( ! empty( $clean_keywords ) ) {
                    $parsed_keywords = array_map( 'trim', explode( ',', $clean_keywords ) );
                    wp_set_object_terms( $post_id, $parsed_keywords, 'dm-kcs-kb-tags' );
                }

                $title = $issue = $environment = $cause = $resolution = $categories = $keywords = '';
            } else {
                $errors[] = esc_html__( 'An error occurred while saving the article.', 'dm-kcs-kb' );
            }
        }
    }
}

$all_categories = get_terms( array( 'taxonomy' => 'dm-kcs-kb-categories', 'hide_empty' => false ) );
$category_names = ! is_wp_error( $all_categories ) ? wp_list_pluck( $all_categories, 'name' ) : array();

$all_keywords = get_terms( array( 'taxonomy' => 'dm-kcs-kb-tags', 'hide_empty' => false ) );
$keyword_names = ! is_wp_error( $all_keywords ) ? wp_list_pluck( $all_keywords, 'name' ) : array();

/**
 * Configure restricted editor settings with Add Media & Image insert support
 */
$restricted_editor_settings = array(
    'media_buttons' => true,
    'tinymce'       => array(
        'toolbar1'      => 'bold,italic,bullist,numlist,link,unlink,image,undo,redo,removeformat',
        'toolbar2'      => '',
        'paste_as_text' => true, 
    ),
    'quicktags'     => array( 'buttons' => 'strong,em,link,img,ul,ol,li,close' )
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
            <label for="dm_kcs_kb_categories"><?php esc_html_e( 'Categories (Comma Separated)', 'dm-kcs-kb' ); ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_categories" 
                id="dm_kcs_kb_categories" 
                value="<?php echo esc_attr( $categories ); ?>" 
                data-available-tags="<?php echo esc_attr( wp_json_encode( $category_names ) ); ?>"
            />
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_keywords"><?php echo esc_html( $keywords_label ); ?><?php if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_keywords" 
                id="dm_kcs_kb_keywords" 
                value="<?php echo esc_attr( $keywords ); ?>" 
                placeholder="<?php esc_attr_e( 'Enter search keywords separated by commas...', 'dm-kcs-kb' ); ?>"
                data-available-tags="<?php echo esc_attr( wp_json_encode( $keyword_names ) ); ?>"
                <?php if ( ! empty( $options['dm_kcs_kb_keywords_required'] ) ) echo 'required'; ?>
            />
            <p class="description" style="font-size: 12px; color: #718096; margin-top: 4px;"><?php esc_html_e( 'Keywords are normalized through search-as-you-type to maintain clean and reliable search indices.', 'dm-kcs-kb' ); ?></p>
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
    // Route frontend Media Uploader attachments into /kcs-articles/pending-{user_id}/
    if (typeof wp !== 'undefined' && wp.Uploader && wp.Uploader.defaults) {
        wp.Uploader.defaults.multipart_params = wp.Uploader.defaults.multipart_params || {};
        wp.Uploader.defaults.multipart_params.kcs_article_id = 0;
    }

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
});
</script>