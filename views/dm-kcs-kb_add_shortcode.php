<?php

if( ! is_user_logged_in() ){
    return;
}

if( isset( $_POST['dm_kcs_kb_nonce'] ) ){
    if( ! wp_verify_nonce( $_POST['dm_kcs_kb_nonce'], 'dm_kcs_kb_nonce' ) ){
        return;
    }
}

$errors = array();
$hasError = false;

if( isset( $_POST['submitted'])){
    $title          = $_POST['dm_kcs_kb_title'];
    $issue          = $_POST['dm_kcs_kb_issue'];
    $environment    = $_POST['dm_kcs_kb_environment'];
    $cause          = $_POST['dm_kcs_kb_cause'];
    $resolution     = $_POST['dm_kcs_kb_resolution'];

    if( trim( $title ) === '' ){
        $errors[] = esc_html__( 'Please enter the Title', 'dm-kcs-kb' );
        $hasError = true;
    }

    if( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_required'] ) and trim( $issue ) === '' ){
        $errors[] = esc_html__( 'Please, enter the ' . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_label'] ) : 'Issue', 'dm-kcs-kb' );
        $hasError = true;
    }

    if( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_required'] ) and trim( $environment ) === '' ){
        $errors[] = esc_html__( 'Please, enter the ' . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_label'] ) : 'Environment', 'dm-kcs-kb' );
        $hasError = true;
    }

    if( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_required'] ) and trim( $cause ) === '' ){
        $errors[] = esc_html__( 'Please, enter the ' . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_label'] ) : 'Cause', 'dm-kcs-kb' );
        $hasError = true;
    }

    if( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_required'] ) and trim( $resolution ) === '' ){
        $errors[] = esc_html__( 'Please, enter the ' . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_label'] ) : 'Resolution', 'dm-kcs-kb' );
        $hasError = true;
    }


    if( $hasError === false ){
        $post_info = array(
            'post_type' => 'dm-kcs-kb',
            'post_title'    => sanitize_text_field( $title ),
            // 'post_content'  => wp_kses_post( $content ),
            // 'tax_input' => array(
            //     'dm_kcs_kb_categories'   => sanitize_text_field( $singer )
            // ),
            'meta_input' => array(
                'dm_kcs_kb_issue' => wp_kses_post( $issue ),
                'dm_kcs_kb_environment' => wp_kses_post( $environment ),
                'dm_kcs_kb_cause' => wp_kses_post( $cause ),
                'dm_kcs_kb_resolution' => wp_kses_post( $resolution ),
            ),
            'post_status'   => 'pending'
        );

        $post_id = wp_insert_post( $post_info );

        global $post;
        DM_KCS_KB_Post_Type::save_post( $post_id, $post );
    }

}
?>

<div class="dm-kcs-kb">
    <form action="" method="POST" id="dm-kcs-kb-form">
        <?php
            if( $errors != '' ){
                foreach( $errors as $error ){
                    ?>
                        <span class="error">
                            <?php echo $error; ?>
                        </span>
                    <?php
                }
            }
        ?>

        <label for="dm_kcs_kb_title"><?php esc_html_e( 'Title', 'dm-kcs-kb' ); ?> *</label>
        <input type="text" name="dm_kcs_kb_title" id="dm_kcs_kb_title" value="<?php if( isset( $title ) ) echo $title; ?>" required />
        <br />
        <hr />
        <br />

        <label for="dm_kcs_kb_issue"><?php esc_html_e( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_label'] ) : 'Issue', 'dm-kcs-kb' );
            echo isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_issue_required'] ) ? ' *' : ''; ?></label>
        <?php
        if( isset( $issue )){
            wp_editor( $issue, 'dm_kcs_kb_issue', array( 'wpautop' => true ) );
        }else{
            wp_editor( '', 'dm_kcs_kb_issue', array( 'wpautop' => true ) );
        }
        ?>
        <br />

        <label for="dm_kcs_kb_environment"><?php esc_html_e( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_label'] ) : 'Environment', 'dm-kcs-kb' ) . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_environment_required'] ) ? ' *' : ''; ?></label>
        <?php
        if( isset( $environment )){
            wp_editor( $environment, 'dm_kcs_kb_environment', array( 'wpautop' => true ) );
        }else{
            wp_editor( '', 'dm_kcs_kb_environment', array( 'wpautop' => true ) );
        }
        ?>
        <br />

        <label for="dm_kcs_kb_cause"><?php esc_html_e( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_label'] ) : 'Cause', 'dm-kcs-kb' ) . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_cause_required'] ) ? ' *' : ''; ?></label>
        <?php
        if( isset( $cause )){
            wp_editor( $cause, 'dm_kcs_kb_cause', array( 'wpautop' => true ) );
        }else{
            wp_editor( '', 'dm_kcs_kb_cause', array( 'wpautop' => true ) );
        }
        ?>
        <br />

        <label for="dm_kcs_kb_resolution"><?php esc_html_e( isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_label'] ) ? esc_attr( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_label'] ) : 'Resolution', 'dm-kcs-kb' ) . isset( DM_KCS_KB_Settings::$options['dm_kcs_kb_resolution_required'] ) ? ' *' : ''; ?></label>
        <?php
        if( isset( $resolution )){
            wp_editor( $resolution, 'dm_kcs_kb_resolution', array( 'wpautop' => true ) );
        }else{
            wp_editor( '', 'dm_kcs_kb_resolution', array( 'wpautop' => true ) );
        }
        ?>
        <br />
<!--
        <fieldset id="additional-fields">
            <label for="dm_kcs_kb_transliteration"><?php esc_html_e( 'Has transliteration?', 'dm-kcs-kb' ); ?></label>
            <select name="dm_kcs_kb_transliteration" id="dm_kcs_kb_transliteration">
                <option value="Yes" <?php if( isset( $transliteration ) ) selected( $transliteration, "Yes" ); ?>><?php esc_html_e( 'Yes', 'dm-kcs-kb' ); ?></option>
                <option value="No" <?php if( isset( $transliteration ) ) selected( $transliteration, "No" ); ?>><?php esc_html_e( 'No', 'dm-kcs-kb' ); ?></option>
            </select>
            <label for="dm_kcs_kb_video_url"><?php esc_html_e( 'Video URL', 'dm-kcs-kb' ); ?></label>
            <input type="url" name="dm_kcs_kb_video_url" id="dm_kcs_kb_video_url" value="<?php if( isset( $video ) ) echo $video; ?>" />
        </fieldset>
        <br />
-->
        <input type="hidden" name="dm_kcs_kb_action" value="save">
        <input type="hidden" name="action" value="editpost">
        <input type="hidden" name="dm_kcs_kb_nonce" value="<?php echo wp_create_nonce( 'dm_kcs_kb_nonce' ); ?>">
        <input type="hidden" name="submitted" id="submitted" value="true" />
        <input type="submit" name="submit_form" value="<?php esc_attr_e( 'Submit', 'dm-kcs-kb' ); ?>" />
    </form>
</div>

<script>
if ( window.history.replaceState ) {
  window.history.replaceState( null, null, window.location.href );
}
</script>