<?php
    $issue = get_post_meta( $post->ID, 'dm_kcs_kb_issue', true );
    $environment = get_post_meta( $post->ID, 'dm_kcs_kb_environment', true );
    $cause = get_post_meta( $post->ID, 'dm_kcs_kb_cause', true );
    $resolution = get_post_meta( $post->ID, 'dm_kcs_kb_resolution', true );

    echo    '<span>Note: It is not recommended to edit KCS articles directly from these metadata boxes.' .
            ' Instead use the edit page (<a href="../edit-article/?post=' . $post->ID .
            '">edit-article/?post=' . $post->ID . '</a>) which presents this in a WYSIWYG editor.' .
            '</span>';
?>

<table class="form-table dm-kcs-kb-metabox">
    <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo wp_create_nonce( "dm_kcs_kb_nonce" ); ?>">
    <tr>
        <th>
            <label for="dm_kcs_kb_issue"><?php esc_html_e( 'Issue', 'dm-kcs-kb' ); ?></label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_issue"
                id="dm_kcs_kb_issue"
                class="kcs-issue"
            ><?php echo( isset ( $issue ) ) ? esc_html( $issue ) : ''; ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_environment"><?php esc_html_e( 'Environment', 'dm-kcs-kb' ); ?></label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_environment"
                id="dm_kcs_kb_environment"
                class="kcs-environment"
            ><?php echo( isset ( $environment ) ) ? esc_html( $environment ) : ''; ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_cause"><?php esc_html_e( 'Cause', 'dm-kcs-kb' ); ?></label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_cause"
                id="dm_kcs_kb_cause"
                class="kcs-cause"
            ><?php echo( isset ( $cause ) ) ? esc_html( $cause ) : ''; ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_resolution"><?php esc_html_e( 'Resolution', 'dm-kcs-kb' ); ?></label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_resolution"
                id="dm_kcs_kb_resolution"
                class="kcs-resolution"
            ><?php echo( isset ( $resolution ) ) ? esc_html( $resolution ) : ''; ?></textarea>
        </td>
    </tr>
</table>