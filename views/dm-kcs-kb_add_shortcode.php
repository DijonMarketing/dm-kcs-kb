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

$dm_kcs_kb_errors    = array();
$dm_kcs_kb_has_error = false;
$dm_kcs_kb_success   = false;
$dm_kcs_kb_new_id    = '';

$dm_kcs_kb_options           = get_option( 'dm_kcs_kb_options', array() );
$dm_kcs_kb_issue_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
$dm_kcs_kb_environment_label = ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
$dm_kcs_kb_cause_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
$dm_kcs_kb_resolution_label  = ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
$dm_kcs_kb_keywords_label    = ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );
$dm_kcs_kb_min_length        = isset( $dm_kcs_kb_options['dm_kcs_kb_min_length'] ) ? absint( $dm_kcs_kb_options['dm_kcs_kb_min_length'] ) : 10;

$dm_kcs_kb_title       = '';
$dm_kcs_kb_issue       = '';
$dm_kcs_kb_environment = '';
$dm_kcs_kb_cause       = '';
$dm_kcs_kb_resolution  = '';
$dm_kcs_kb_categories  = '';
$dm_kcs_kb_keywords    = '';

if ( isset( $_POST['submitted'] ) && isset( $_POST['dm_kcs_kb_nonce'] ) ) {
    if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_nonce'] ) ), 'dm_kcs_kb_nonce' ) ) {

        $dm_kcs_kb_title       = isset( $_POST['dm_kcs_kb_title'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_title'] ) ) : '';
        $dm_kcs_kb_issue       = isset( $_POST['dm_kcs_kb_issue'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_issue'] ) ) : '';
        $dm_kcs_kb_environment = isset( $_POST['dm_kcs_kb_environment'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_environment'] ) ) : '';
        $dm_kcs_kb_cause       = isset( $_POST['dm_kcs_kb_cause'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_cause'] ) ) : '';
        $dm_kcs_kb_resolution  = isset( $_POST['dm_kcs_kb_resolution'] ) ? wp_kses_post( wp_unslash( $_POST['dm_kcs_kb_resolution'] ) ) : '';
        $dm_kcs_kb_categories  = isset( $_POST['dm_kcs_kb_categories'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_categories'] ) ) : '';
        $dm_kcs_kb_keywords    = isset( $_POST['dm_kcs_kb_keywords'] ) ? sanitize_text_field( wp_unslash( $_POST['dm_kcs_kb_keywords'] ) ) : '';

        if ( trim( $dm_kcs_kb_title ) === '' ) {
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
            $dm_kcs_kb_check_length( $dm_kcs_kb_issue, $dm_kcs_kb_issue_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_environment, $dm_kcs_kb_environment_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_cause, $dm_kcs_kb_cause_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_resolution, $dm_kcs_kb_resolution_label );
        }
        if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) {
            $dm_kcs_kb_check_length( $dm_kcs_kb_keywords, $dm_kcs_kb_keywords_label );
        }

        if ( $dm_kcs_kb_has_error === false ) {
            $dm_kcs_kb_clean_keywords = wp_strip_all_tags( $dm_kcs_kb_keywords );
            $dm_kcs_kb_clean_keywords = preg_replace( '/[^a-zA-Z0-9\s,\-_]/u', '', $dm_kcs_kb_clean_keywords );
            $dm_kcs_kb_clean_keywords = sanitize_text_field( $dm_kcs_kb_clean_keywords );

            $dm_kcs_kb_scrubbed_issue       = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_issue );
            $dm_kcs_kb_scrubbed_environment = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_environment );
            $dm_kcs_kb_scrubbed_cause       = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_cause );
            $dm_kcs_kb_scrubbed_resolution  = DM_KCS_KB_Post_Type::sanitize_kcs_field_html( $dm_kcs_kb_resolution );

            $dm_kcs_kb_compiled_content = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                $dm_kcs_kb_scrubbed_issue,
                $dm_kcs_kb_scrubbed_environment,
                $dm_kcs_kb_scrubbed_cause,
                $dm_kcs_kb_scrubbed_resolution,
                $dm_kcs_kb_clean_keywords
            );

            $dm_kcs_kb_post_info = array(
                'post_type'    => 'dm-kcs-kb',
                'post_title'   => $dm_kcs_kb_title,
                'post_content' => $dm_kcs_kb_compiled_content,
                'meta_input'   => array(
                    'dm_kcs_kb_issue'       => $dm_kcs_kb_scrubbed_issue,
                    'dm_kcs_kb_environment' => $dm_kcs_kb_scrubbed_environment,
                    'dm_kcs_kb_cause'       => $dm_kcs_kb_scrubbed_cause,
                    'dm_kcs_kb_resolution'  => $dm_kcs_kb_scrubbed_resolution,
                ),
                'post_status'  => 'pending',
            );

            $dm_kcs_kb_created_post_id = wp_insert_post( $dm_kcs_kb_post_info );

            if ( ! is_wp_error( $dm_kcs_kb_created_post_id ) ) {
                $dm_kcs_kb_success = true;
                $dm_kcs_kb_new_id  = $dm_kcs_kb_created_post_id;

                $dm_kcs_kb_migrated = DM_KCS_KB::finalize_pending_article_uploads(
                    $dm_kcs_kb_created_post_id,
                    get_current_user_id(),
                    array(
                        'issue'       => $dm_kcs_kb_scrubbed_issue,
                        'environment' => $dm_kcs_kb_scrubbed_environment,
                        'cause'       => $dm_kcs_kb_scrubbed_cause,
                        'resolution'  => $dm_kcs_kb_scrubbed_resolution,
                    )
                );

                update_post_meta( $dm_kcs_kb_created_post_id, 'dm_kcs_kb_issue', $dm_kcs_kb_migrated['issue'] );
                update_post_meta( $dm_kcs_kb_created_post_id, 'dm_kcs_kb_environment', $dm_kcs_kb_migrated['environment'] );
                update_post_meta( $dm_kcs_kb_created_post_id, 'dm_kcs_kb_cause', $dm_kcs_kb_migrated['cause'] );
                update_post_meta( $dm_kcs_kb_created_post_id, 'dm_kcs_kb_resolution', $dm_kcs_kb_migrated['resolution'] );

                $dm_kcs_kb_final_compiled = DM_KCS_KB_Post_Type::compile_searchable_post_content(
                    $dm_kcs_kb_migrated['issue'],
                    $dm_kcs_kb_migrated['environment'],
                    $dm_kcs_kb_migrated['cause'],
                    $dm_kcs_kb_migrated['resolution'],
                    $dm_kcs_kb_clean_keywords
                );
                wp_update_post( array(
                    'ID'           => $dm_kcs_kb_created_post_id,
                    'post_content' => $dm_kcs_kb_final_compiled,
                ) );

                if ( ! empty( $dm_kcs_kb_categories ) ) {
                    $dm_kcs_kb_parsed_categories = array_map( 'trim', explode( ',', $dm_kcs_kb_categories ) );
                    wp_set_object_terms( $dm_kcs_kb_created_post_id, $dm_kcs_kb_parsed_categories, 'dm-kcs-kb-categories' );
                }

                if ( ! empty( $dm_kcs_kb_clean_keywords ) ) {
                    $dm_kcs_kb_parsed_keywords = array_map( 'trim', explode( ',', $dm_kcs_kb_clean_keywords ) );
                    wp_set_object_terms( $dm_kcs_kb_created_post_id, $dm_kcs_kb_parsed_keywords, 'dm-kcs-kb-tags' );
                }

                $dm_kcs_kb_title       = '';
                $dm_kcs_kb_issue       = '';
                $dm_kcs_kb_environment = '';
                $dm_kcs_kb_cause       = '';
                $dm_kcs_kb_resolution  = '';
                $dm_kcs_kb_categories  = '';
                $dm_kcs_kb_keywords    = '';
            } else {
                $dm_kcs_kb_errors[] = esc_html__( 'An error occurred while saving the article.', 'dm-kcs-kb' );
            }
        }
    }
}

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
    <h2><?php esc_html_e( 'Submit KCS Article', 'dm-kcs-kb' ); ?></h2>
    
    <?php if ( $dm_kcs_kb_success ) : ?>
        <div class="success">
            <p><?php esc_html_e( 'Article submitted successfully!', 'dm-kcs-kb' ); ?></p>
            <p>
                <strong><?php esc_html_e( 'Article ID:', 'dm-kcs-kb' ); ?></strong> 
                <code><?php echo esc_html( $dm_kcs_kb_new_id ); ?></code>
            </p>
        </div>
    <?php endif; ?>

    <?php if ( ! empty( $dm_kcs_kb_errors ) ) : foreach ( $dm_kcs_kb_errors as $dm_kcs_kb_error ) : ?>
        <div class="error"><?php echo esc_html( $dm_kcs_kb_error ); ?></div>
    <?php endforeach; endif; ?>

    <form action="" method="POST" id="dm-kcs-kb-form">
        <div class="kcs-form-field">
            <label for="dm_kcs_kb_title"><?php esc_html_e( 'Article Title', 'dm-kcs-kb' ); ?> <span class="required">*</span></label>
            <input type="text" name="dm_kcs_kb_title" id="dm_kcs_kb_title" value="<?php echo esc_attr( $dm_kcs_kb_title ); ?>" required />
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_issue_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_issue_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_issue_settings['textarea_rows'] = 5;
            wp_editor( $dm_kcs_kb_issue, 'dm_kcs_kb_issue', $dm_kcs_kb_issue_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_environment_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_env_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_env_settings['textarea_rows'] = 5;
            wp_editor( $dm_kcs_kb_environment, 'dm_kcs_kb_environment', $dm_kcs_kb_env_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_cause_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_cause_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_cause_settings['textarea_rows'] = 5;
            wp_editor( $dm_kcs_kb_cause, 'dm_kcs_kb_cause', $dm_kcs_kb_cause_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label><?php echo esc_html( $dm_kcs_kb_resolution_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <?php
            $dm_kcs_kb_res_settings                  = $dm_kcs_kb_restricted_editor_settings;
            $dm_kcs_kb_res_settings['textarea_rows'] = 5;
            wp_editor( $dm_kcs_kb_resolution, 'dm_kcs_kb_resolution', $dm_kcs_kb_res_settings );
            ?>
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_categories"><?php esc_html_e( 'Categories (Comma Separated)', 'dm-kcs-kb' ); ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_categories" 
                id="dm_kcs_kb_categories" 
                value="<?php echo esc_attr( $dm_kcs_kb_categories ); ?>" 
                data-available-tags="<?php echo esc_attr( wp_json_encode( $dm_kcs_kb_category_names ) ); ?>"
            />
        </div>

        <div class="kcs-form-field">
            <label for="dm_kcs_kb_keywords"><?php echo esc_html( $dm_kcs_kb_keywords_label ); ?><?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) echo ' <span class="required">*</span>'; ?></label>
            <input 
                type="text" 
                name="dm_kcs_kb_keywords" 
                id="dm_kcs_kb_keywords" 
                value="<?php echo esc_attr( $dm_kcs_kb_keywords ); ?>" 
                placeholder="<?php esc_attr_e( 'Enter search keywords separated by commas...', 'dm-kcs-kb' ); ?>"
                data-available-tags="<?php echo esc_attr( wp_json_encode( $dm_kcs_kb_keyword_names ) ); ?>"
                <?php if ( ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_required'] ) ) echo 'required'; ?>
            />
            <p class="description" style="font-size: 12px; color: #718096; margin-top: 4px;"><?php esc_html_e( 'Keywords are normalized through search-as-you-type to maintain clean and reliable search indices.', 'dm-kcs-kb' ); ?></p>
        </div>

        <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo esc_attr( wp_create_nonce( 'dm_kcs_kb_nonce' ) ); ?>">
        <input type="hidden" name="submitted" value="true" />
        
        <div class="kcs-form-submit">
            <input type="submit" value="<?php esc_attr_e( 'Submit for Review', 'dm-kcs-kb' ); ?>" />
        </div>
    </form>
</div>