<?php
/**
 * Metabox View for KCS Article CPT in wp-admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$dm_kcs_kb_options           = get_option( 'dm_kcs_kb_options', array() );
$dm_kcs_kb_issue_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_issue_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
$dm_kcs_kb_environment_label = ! empty( $dm_kcs_kb_options['dm_kcs_kb_environment_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
$dm_kcs_kb_cause_label       = ! empty( $dm_kcs_kb_options['dm_kcs_kb_cause_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
$dm_kcs_kb_resolution_label  = ! empty( $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
$dm_kcs_kb_keywords_label    = ! empty( $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] ) ? $dm_kcs_kb_options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );

$dm_kcs_kb_issue       = get_post_meta( $post->ID, 'dm_kcs_kb_issue', true );
$dm_kcs_kb_environment = get_post_meta( $post->ID, 'dm_kcs_kb_environment', true );
$dm_kcs_kb_cause       = get_post_meta( $post->ID, 'dm_kcs_kb_cause', true );
$dm_kcs_kb_resolution  = get_post_meta( $post->ID, 'dm_kcs_kb_resolution', true );
$dm_kcs_kb_is_flagged  = get_post_meta( $post->ID, '_dm_kcs_kb_flagged', true ) === '1';

$dm_kcs_kb_keyword_terms = get_the_terms( $post->ID, 'dm-kcs-kb-tags' );
$dm_kcs_kb_keywords_val  = ( $dm_kcs_kb_keyword_terms && ! is_wp_error( $dm_kcs_kb_keyword_terms ) ) ? implode( ', ', wp_list_pluck( $dm_kcs_kb_keyword_terms, 'name' ) ) : '';

$dm_kcs_kb_editor_settings = array(
    'media_buttons' => true,
    'tinymce'       => array(
        'toolbar1'      => 'bold,italic,bullist,numlist,link,unlink,image,undo,redo,removeformat',
        'toolbar2'      => '',
        'paste_as_text' => true,
    ),
    'quicktags'     => array( 'buttons' => 'strong,em,link,img,ul,ol,li,close' ),
);
?>
<input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo esc_attr( wp_create_nonce( 'dm_kcs_kb_nonce' ) ); ?>" />

<table class="form-table dm-kcs-kb-metabox">
    <tr>
        <th><label for="_dm_kcs_kb_flagged"><?php esc_html_e( 'Review Flag', 'dm-kcs-kb' ); ?></label></th>
        <td>
            <label>
                <input type="checkbox" name="_dm_kcs_kb_flagged" id="_dm_kcs_kb_flagged" value="1" <?php checked( $dm_kcs_kb_is_flagged ); ?> />
                <?php esc_html_e( 'Flag this article for KCS review', 'dm-kcs-kb' ); ?>
            </label>
        </td>
    </tr>
    <tr>
        <th><label for="dm_kcs_kb_issue"><?php echo esc_html( $dm_kcs_kb_issue_label ); ?></label></th>
        <td>
            <?php
            $dm_kcs_kb_issue_editor                  = $dm_kcs_kb_editor_settings;
            $dm_kcs_kb_issue_editor['textarea_rows'] = 6;
            wp_editor( (string) $dm_kcs_kb_issue, 'dm_kcs_kb_issue', $dm_kcs_kb_issue_editor );
            ?>
        </td>
    </tr>
    <tr>
        <th><label for="dm_kcs_kb_environment"><?php echo esc_html( $dm_kcs_kb_environment_label ); ?></label></th>
        <td>
            <?php
            $dm_kcs_kb_env_editor                  = $dm_kcs_kb_editor_settings;
            $dm_kcs_kb_env_editor['textarea_rows'] = 4;
            wp_editor( (string) $dm_kcs_kb_environment, 'dm_kcs_kb_environment', $dm_kcs_kb_env_editor );
            ?>
        </td>
    </tr>
    <tr>
        <th><label for="dm_kcs_kb_cause"><?php echo esc_html( $dm_kcs_kb_cause_label ); ?></label></th>
        <td>
            <?php
            $dm_kcs_kb_cause_editor                  = $dm_kcs_kb_editor_settings;
            $dm_kcs_kb_cause_editor['textarea_rows'] = 4;
            wp_editor( (string) $dm_kcs_kb_cause, 'dm_kcs_kb_cause', $dm_kcs_kb_cause_editor );
            ?>
        </td>
    </tr>
    <tr>
        <th><label for="dm_kcs_kb_resolution"><?php echo esc_html( $dm_kcs_kb_resolution_label ); ?></label></th>
        <td>
            <?php
            $dm_kcs_kb_res_editor                  = $dm_kcs_kb_editor_settings;
            $dm_kcs_kb_res_editor['textarea_rows'] = 6;
            wp_editor( (string) $dm_kcs_kb_resolution, 'dm_kcs_kb_resolution', $dm_kcs_kb_res_editor );
            ?>
        </td>
    </tr>
    <tr>
        <th><label for="dm_kcs_kb_keywords"><?php echo esc_html( $dm_kcs_kb_keywords_label ); ?></label></th>
        <td>
            <input type="text" name="dm_kcs_kb_keywords" id="dm_kcs_kb_keywords" class="regular-text" value="<?php echo esc_attr( $dm_kcs_kb_keywords_val ); ?>" />
            <p class="description"><?php esc_html_e( 'Comma-separated search keywords.', 'dm-kcs-kb' ); ?></p>
        </td>
    </tr>
</table>