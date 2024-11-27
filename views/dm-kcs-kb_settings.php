<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <form action="options.php" method="post">
    <?php
        settings_fields( 'dm_kcs_kb_group' );
        do_settings_sections( 'dm_kcs_kb_page1' );

        submit_button( esc_html__( 'Save Settings', 'dm-kcs-kb' ) );
    ?>
    </form>
</div>