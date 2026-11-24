<?php
/**
 * View for the [dm_kcs_kb_edit] shortcode.
 * Handles editing a KCS article with per-article screenshot uploads (/kcs-articles/{post_id}/),
 * Category & Keyword Autocomplete, dynamic required field validation, and strict HTML scrubbing.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! is_user_logged_in() ) {
    echo '<p>' . esc_html__( 'You must be logged in to edit an article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID query param for loading the edit view.
if ( ! isset( $_GET['post'] ) || empty( $_GET['post'] ) ) {
    echo '<p>' . esc_html__( 'No article specified for editing.', 'dm-kcs-kb' ) . '</p>';
    return;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$dm_kcs_kb_article_id = absint( $_GET['post'] );

if ( ! current_user_can( 'edit_post', $dm_kcs_kb_article_id ) ) {
    echo '<p>' . esc_html__( 'You do not have permission to edit this article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$dm_kcs_kb_post_to_edit = get_post( $dm_kcs_kb_article_id );
if ( ! $dm_kcs_kb_post_to_edit || $dm_kcs_kb_post_to_edit->post_type !== 'dm-kcs-kb' ) {
    echo '<p>' . esc_html__( 'Invalid article.', 'dm-kcs-kb' ) . '</p>';
    return;
}

$dm_kcs_kb_errors    = array();
$dm_kcs_kb_has_error = false;
$dm_kcs_kb_success   = false;
$dm_kcs_kb_options   = get_option( 'dm_kcs_kb_options', array() );

$dm_kcs_kb_issue_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
$dm_kcs_kb_environment_label = ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
$dm_kcs_kb_cause_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
$dm_kcs_kb_resolution_label  = ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
$dm_kcs_kb_keywords_label    = ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );
$dm_kcs_kb_min_length        = isset( $dm_kcs_kb_options['dm_kcs_kb_min_length'] ) ? absint( $dm_kcs_kb_options['dm_kcs_kb_min_length'] ) : 10;

$dm_kcs_kb_posted_title       = '';
$dm_kcs_kb_posted_issue       = '';
$dm_kcs_kb_posted_environment = '';
$dm_kcs_kb_posted_cause       = '';
$dm_kcs_kb_posted_resolution  = '';
$dm_kcs_kb_posted_categories  = '';
$dm_kcs_kb_posted_keywords    = '';
$dm_kcs_kb_has_valid_post     = false;

if ( isset( $_POST['submitted'] ) && isset( $_POST['dm_kcs_kb_nonce'] ) ) {
    if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_nonce'] ) ), 'dm_kcs_kb_nonce' ) ) {
        $dm_kcs_kb_has_valid_post     = true;
        $dm_kcs_kb_posted_title       = isset( $_POST['dm_kcs_kb_title'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_title'] ) ) : '';
        $dm_kcs_kb_posted_issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_issue'] ) ) : '';
        $dm_kcs_kb_posted_environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_environment'] ) ) : '';
        $dm_kcs_kb_posted_cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_cause'] ) ) : '';
        $dm_kcs_kb_posted_resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_resolution'] ) ) : '';
        $dm_kcs_kb_posted_categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_categories'] ) ) : '';
        $dm_kcs_kb_posted_keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_keywords'] ) ) : '';

        if ( trim( $dm_kcs_kb_posted_title ) === '' ) {
            $dm_kcs_kb_errors[]  = esc_html__( 'Please enter the Title', 'dm-kcs-kb' );
            $dm_kcs_kb_has_error = true;
        }

        $dm_kcs_kb_check_length = function( $content, $label ) use ( $dm_kcs_kb_min_length, &$dm_kcs_kb_errors, &$dm_kcs_kb_has_error ) {
            $has_image     = ( stripos( $content, '<img' ) !== false );
            $clean_content = trim( wp_strip_all_tags( $content ) );
            if ( ! $has_image && mb_strlen( $clean_content ) < $dm_kcs_kb_min_length ) {
                $dm_kcs_kb_errors[] = sprintf(
                    /* translators: 1: Field label, 2: Minimum character length */
                    esc_html__( '%1$s must be at least %2$d characters long.', 'dm-kcs-kb' ),
                    $label,
                    $dm_kcs_kb_min_length
                );
                $dm_kcs_kb_has_error = true;
            }
        };

        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_posted_issue, $dm_kcs_kb_issue_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_posted_environment, $dm_kcs_kb_environment_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_posted_cause, $dm_kcs_kb_cause_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_posted_resolution, $dm_kcs_kb_resolution_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_posted_keywords, $dm_kcs_kb_keywords_label );
        }

        if ( $dm_kcs_kb_has_error === false ) {
            $dm_kcs_kb_clean_keywords = wp_strip_all_tags( $dm_kcs_kb_posted_keywords );
            $dm_kcs_kb_clean_keywords = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $dm_kcs_kb_clean_keywords );
            $dm_kcs_kb_clean_keywords = sanitize_text_field( $dm_kcs_kb_clean_keywords );

            $dm_kcs_kb_scrubbed_issue       = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_posted_issue );
            $dm_kcs_kb_scrubbed_environment = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_posted_environment );
            $dm_kcs_kb_scrubbed_cause       = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_posted_cause );
            $dm_kcs_kb_scrubbed_resolution  = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_posted_resolution );

            $dm_kcs_kb_compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                $dm_kcs_kb_scrubbed_issue,
                $dm_kcs_kb_scrubbed_environment,
                $dm_kcs_kb_scrubbed_cause,
                $dm_kcs_kb_scrubbed_resolution,
                $dm_kcs_kb_clean_keywords
            );

            $dm_kcs_kb_updated_post = array(
                'ID'           => $dm_kcs_kb_article_id,
                'post_title'   => $dm_kcs_kb_posted_title,
                'post_content' => $dm_kcs_kb_compiled_content,
                'meta_input'   => array(
                    'dm_kcs_kb_issue'       => $dm_kcs_kb_scrubbed_issue,
                    'dm_kcs_kb_environment' => $dm_kcs_kb_scrubbed_environment,
                    'dm_kcs_kb_cause'       => $dm_kcs_kb_scrubbed_cause,
                    'dm_kcs_kb_resolution'  => $dm_kcs_kb_scrubbed_resolution,
                    '_edit_last'            => get_current_user_id(),
                ),
            );

            $dm_kcs_kb_result = wp_update_post( $dm_kcs_kb_updated_post );
            if ( ! is_wp_error( $dm_kcs_kb_result ) ) {
                $dm_kcs_kb_success = true;

                $dm_kcs_kb_parsed_categories = array_map( 'trim', explode( ',', $dm_kcs_kb_posted_categories ) );
                wp_set_object_terms( $dm_kcs_kb_article_id, $dm_kcs_kb_parsed_categories, 'dm-kcs-kb-categories' );

                $dm_kcs_kb_parsed_keywords = array_map( 'trim', explode( ',', $dm_kcs_kb_clean_keywords ) );
                wp_set_object_terms( $dm_kcs_kb_article_id, $dm_kcs_kb_parsed_keywords, 'dm-kcs-kb-tags' );
            } else {
                $dm_kcs_kb_errors[] = $dm_kcs_kb_result->get_error_message();
            }
        }
    }
}

$dm_kcs_kb_category_list = get_the_term_list( $dm_kcs_kb_article_id, 'dm-kcs-kb-categories', '', ', ' );
$dm_kcs_kb_keyword_list  = get_the_term_list( $dm_kcs_kb_article_id, 'dm-kcs-kb-tags', '', ', ' );

$dm_kcs_kb_curr_title       = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_title : $dm_kcs_kb_post_to_edit->post_title;
$dm_kcs_kb_curr_issue       = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_issue : get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_issue', true );
$dm_kcs_kb_curr_environment = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_environment : get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_environment', true );
$dm_kcs_kb_curr_cause       = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_cause : get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_cause', true );
$dm_kcs_kb_curr_resolution  = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_resolution : get_post_meta( $dm_kcs_kb_article_id, 'dm_kcs_kb_resolution', true );

$dm_kcs_kb_curr_categories = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_categories : ( ( $dm_kcs_kb_category_list && ! is_wp_error( $dm_kcs_kb_category_list ) ) ? wp_strip_all_tags( $dm_kcs_kb_category_list ) : '' );
$dm_kcs_kb_curr_keywords   = $dm_kcs_kb_has_valid_post ? $dm_kcs_kb_posted_keywords : ( ( $dm_kcs_kb_keyword_list && ! is_wp_error( $dm_kcs_kb_keyword_list ) ) ? wp_strip_all_tags( $dm_kcs_kb_keyword_list ) : '' );
$dm_kcs_kb_is_flagged      = get_post_meta( $dm_kcs_kb_article_id, '_dm_kcs_kb_flagged', true ) === '1';

$dm_kcs_kb_all_categories = get_terms( array( 'taxonomy' => 'dm-kcs-kb-categories', 'hide_empty' => false ) );
$dm_kcs_kb_category_names = ! is_wp_error( $dm_kcs_kb_all_categories ) ? wp_list_pluck( $dm_kcs_kb_all_categories, 'name' ) : array();

$dm_kcs_kb_all_keywords  = get_terms( array( 'taxonomy' => 'dm-kcs-kb-tags', 'hide_empty' => false ) );
$dm_kcs_kb_keyword_names = ! is_wp_error( $dm_kcs_kb_all_keywords ) ? wp_list_pluck( $dm_kcs_kb_all_keywords, 'name' ) : array();

$dm_kcs_kb_restricted_editor_settings = array(
    'media_buttons' => true,
    'tinymce'       => array(
        'toolbar1'      => 'bold,italic,bullist,numlist,link,unlink,image,undo,redo,removeformat',
        'toolbar2'      => '',
        'paste_as_text' => true,
    ),
    'quicktags'     => array( 'buttons' => 'strong,em,link,img,ul,ol,li,close' ),
);
?>

<div class="dm-kcs-kb dm-kcs-kb-form-container">
    <div class="kcs-flag-floating-wrapper">
        <button type="button" id="dm-kcs-kb-flag-toggle" class="kcs-flag-toggle <?php echo $dm_kcs_kb_is_flagged ? 'is-flagged' : ''; ?>" data-post-id="<?php echo esc_attr( $dm_kcs_kb_article_id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'dm_kcs_kb_flag_nonce' ) ); ?>" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" aria-pressed="<?php echo $dm_kcs_kb_is_flagged ? 'true' : 'false'; ?>" title="<?php esc_attr_e( 'Toggle KCS review flag for this article', 'dm-kcs-kb' ); ?>">
            <svg class="kcs-flag-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>
            <span class="kcs-flag-label"><?php echo $dm_kcs_kb_is_flagged ? esc_html__( 'Flagged for Review', 'dm-kcs-kb' ) : esc_html__( 'Flag Article', 'dm-kcs-kb' ); ?></span>
        </button>
    </div>
    <h2><?php esc_html_e( 'Edit KCS Article', 'dm-kcs-kb' ); ?></h2>
    
    <?php if ( $dm_kcs_kb_success ) : ?>
        <div class="success"><p><?php esc_html_e( 'Article updated successfully!', 'dm-kcs-kb' ); ?> <a href="<?php echo esc_url( get_permalink( $dm_kcs_kb_article_id ) ); ?>"><?php esc_html_e( 'View Article', 'dm-kcs-kb' ); ?></a></p></div>
    <?php endif; ?>

    <?php if ( ! empty( $dm_kcs_kb_errors ) ) : foreach ( $dm_kcs_kb_errors as $dm_kcs_kb_error ) : ?>
        <div class="error"><?php echo esc_html( $dm_kcs_kb_error ); ?></div>
    <?php endforeach; endif; ?>

    <form action="" method="POST" id="dm-kcs-kb-form">
        <div class="kcs-form-field">
            <label for="dm_kcs_kb_title"><?php esc_html_e( 'Article Title', 'dm-kcs-kb' ); ?> <span class="required">*</span></label>
            <input type="text" name="dm_kcs_kb_title" id="dm_kcs_kb_title" value="<?php echo esc_attr( $dm_kcs_kb_curr_title ); ?>" required />
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_issue_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_issue_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_issue_settings['textarea_rows'] = 8;
            wp_editor( $dm_kcs_kb_curr_issue, 'dm_kcs_kb_issue', $dm_kcs_kb_issue_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_environment_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_env_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_env_settings['textarea_rows'] = 4;
            wp_editor( $dm_kcs_kb_curr_environment, 'dm_kcs_kb_environment', $dm_kcs_kb_env_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_cause_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_cause_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_cause_settings['textarea_rows'] = 4;
            wp_editor( $dm_kcs_kb_curr_cause, 'dm_kcs_kb_cause', $dm_kcs_kb_cause_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_resolution_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_res_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_res_settings['textarea_rows'] = 8;
            wp_editor( $dm_kcs_kb_curr_resolution, 'dm_kcs_kb_resolution', $dm_kcs_kb_res_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_categories"><?php esc_html_e( 'Categories (Comma Separated)', 'dm-kcs-kb' ); ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_categories" 
                id="dm_kcs_kb_categories" 
                value="<?php echo esc_attr( $dm_kcs_kb_curr_categories ); ?>" 
                data-available-tags="<?php echo esc_attr( wp_json_encode( $dm_kcs_kb_category_names ) ); ?>"
            />
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_keywords"><?php echo esc_html( $dm_kcs_kb_keywords_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_keywords" 
                id="dm_kcs_kb_keywords" 
                value="<?php echo esc_attr( $dm_kcs_kb_curr_keywords ); ?>" 
                placeholder="<?php esc_attr_e( 'Enter search keywords separated by commas...', 'dm-kcs-kb' ); ?>"
                data-available-tags="<?php echo esc_attr( wp_json_encode( $dm_kcs_kb_keyword_names ) ); ?>"
                <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) echo 'required'; ?>
            />
            <p class="description" style="font-size: 12px; color: #718096; margin-top: 4px;"><?php esc_html_e( 'Keywords are normalized through search-as-you-type to maintain clean and reliable search indices.', 'dm-kcs-kb' ); ?></p>
        </div>

        <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo esc_attr( wp_create_nonce( 'dm_kcs_kb_nonce' ) ); ?>">
        <input type="hidden" name="submitted" value="true" />
        
        <div class="kcs-form-submit">
            <input type="submit" value="<?php esc_attr_e( 'Save Changes', 'dm-kcs-kb' ); ?>" />
        </div>
    </form>
</div>