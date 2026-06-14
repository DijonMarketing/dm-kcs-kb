<?php
    // Retrieve existing meta values
    $issue       = get_post_meta( $post->ID, 'dm_kcs_kb_issue', true );
    $environment = get_post_meta( $post->ID, 'dm_kcs_kb_environment', true );
    $cause       = get_post_meta( $post->ID, 'dm_kcs_kb_cause', true );
    $resolution  = get_post_meta( $post->ID, 'dm_kcs_kb_resolution', true );

    // Retrieve terms from keywords tags taxonomy
    $keywords_terms = get_the_terms( $post->ID, 'dm-kcs-kb-tags' );
    $keywords       = ( $keywords_terms && ! is_wp_error( $keywords_terms ) ) ? implode( ', ', wp_list_pluck( $keywords_terms, 'name' ) ) : '';


    // Fetch plugin settings to use custom labels
    $options = get_option( 'dm_kcs_kb_options', array() );
    if ( ! is_array( $options ) ) {
        $options = array();
    }

    // Determine Labels (fallback to defaults if setting is empty)
    $issue_label       = ! empty( $options['dm_kcs_kb_issue_label'] ) ? $options['dm_kcs_kb_issue_label'] : __( 'Issue', 'dm-kcs-kb' );
    $environment_label = ! empty( $options['dm_kcs_kb_environment_label'] ) ? $options['dm_kcs_kb_environment_label'] : __( 'Environment', 'dm-kcs-kb' );
    $cause_label       = ! empty( $options['dm_kcs_kb_cause_label'] ) ? $options['dm_kcs_kb_cause_label'] : __( 'Cause', 'dm-kcs-kb' );
    $resolution_label  = ! empty( $options['dm_kcs_kb_resolution_label'] ) ? $options['dm_kcs_kb_resolution_label'] : __( 'Resolution', 'dm-kcs-kb' );
    $keywords_label    = ! empty( $options['dm_kcs_kb_keywords_label'] ) ? $options['dm_kcs_kb_keywords_label'] : __( 'Keywords', 'dm-kcs-kb' );

    // Determine Required flags (for a visual indicator in the admin UI)
    $req_html          = ' <span style="color: #d63638;" title="' . esc_attr__( 'Required for publication', 'dm-kcs-kb' ) . '">*</span>';
    $issue_req         = ! empty( $options['dm_kcs_kb_issue_required'] ) ? $req_html : '';
    $environment_req   = ! empty( $options['dm_kcs_kb_environment_required'] ) ? $req_html : '';
    $cause_req         = ! empty( $options['dm_kcs_kb_cause_required'] ) ? $req_html : '';
    $resolution_req    = ! empty( $options['dm_kcs_kb_resolution_required'] ) ? $req_html : '';

    // Create a robust link to the frontend editing page
    $edit_link = esc_url( home_url( '/edit-article/?post=' . $post->ID ) );
?>

<p class="description">
    <?php 
    // Properly localize the notice and inject the dynamic link securely
    printf(
        /* translators: %s is the URL to the frontend edit page. */
        wp_kses_post( __( '<strong>Note:</strong> It is not recommended to edit KCS articles directly from these metadata boxes. Instead use the <a href="%s">edit page</a> which presents this in a WYSIWYG editor.', 'dm-kcs-kb' ) ),
        $edit_link
    ); 
    ?>
</p>

<!-- Use standard WP function for nonces, placed outside the table structure for valid HTML -->
<?php wp_nonce_field( 'dm_kcs_kb_nonce', 'dm_kcs_kb_nonce' ); ?>

<table class="form-table dm-kcs-kb-metabox">
    <tr>
        <th>
            <label for="dm_kcs_kb_issue">
                <?php echo esc_html( $issue_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $issue_req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_issue"
                id="dm_kcs_kb_issue"
                class="kcs-issue large-text"
            ><?php echo esc_textarea( $issue ); ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_environment">
                <?php echo esc_html( $environment_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $environment_req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_environment"
                id="dm_kcs_kb_environment"
                class="kcs-environment large-text"
            ><?php echo esc_textarea( $environment ); ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_cause">
                <?php echo esc_html( $cause_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $cause_req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_cause"
                id="dm_kcs_kb_cause"
                class="kcs-cause large-text"
            ><?php echo esc_textarea( $cause ); ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_resolution">
                <?php echo esc_html( $resolution_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php echo $resolution_req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </label>
        </th>
        <td>
            <textarea
                rows="5"
                cols="100"
                name="dm_kcs_kb_resolution"
                id="dm_kcs_kb_resolution"
                class="kcs-resolution large-text"
            ><?php echo esc_textarea( $resolution ); ?></textarea>
        </td>
    </tr>
    <tr>
        <th>
            <label for="dm_kcs_kb_keywords">
                <?php echo esc_html( $keywords_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </label>
        </th>
        <td>
            <textarea
                rows="3"
                cols="100"
                name="dm_kcs_kb_keywords"
                id="dm_kcs_kb_keywords"
                class="kcs-keywords large-text"
            ><?php echo esc_textarea( $keywords ); ?></textarea>
            <p class="description"><?php esc_html_e( 'These terms are managed natively as a tag taxonomy to organize search indices cleanly.', 'dm-kcs-kb' ); ?></p>
        </td>
    </tr>
</table>