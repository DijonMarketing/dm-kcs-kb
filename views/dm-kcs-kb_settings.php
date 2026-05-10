<?php
// Ensure this file is only loaded within WordPress
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <form action="options.php" method="post">
        <?php
        // Outputs the required hidden fields (nonce, action, and option_page) for security
        settings_fields( 'dm_kcs_kb_group' );
        
        // Prints out all the settings sections and fields added to 'dm_kcs_kb_page1'
        do_settings_sections( 'dm_kcs_kb_page1' );

        // Renders the standard WordPress save button
        submit_button( esc_html__( 'Save Settings', 'dm-kcs-kb' ) );
        ?>
    </form>
</div>