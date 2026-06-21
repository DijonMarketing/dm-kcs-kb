<?php
/**
 * Tabbed Settings Page View for KCS Articles.
 * Provides a clean dashboard separating general options and Import/Export tools.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Determine active tab
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general_settings';
?>
<div class="wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <!-- Display Import/Export Feedback Messages -->
    <?php settings_errors( 'dm_kcs_kb_import_messages' ); ?>

    <h2 class="nav-tab-wrapper">
        <a href="?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=general_settings" class="nav-tab <?php echo $active_tab === 'general_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e( 'General Settings', 'dm-kcs-kb' ); ?>
        </a>
        <a href="?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=import_export" class="nav-tab <?php echo $active_tab === 'import_export' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e( 'CSV Import & Export', 'dm-kcs-kb' ); ?>
        </a>
    </h2>

    <div class="kcs-tab-content-container" style="margin-top: 20px; max-width: 1000px;">
        <?php if ( $active_tab === 'general_settings' ) : ?>
            
            <form action="options.php" method="post" class="kcs-admin-settings-form">
                <?php
                settings_fields( 'dm_kcs_kb_group' );
                do_settings_sections( 'dm_kcs_kb_page1' );
                submit_button( esc_html__( 'Save Settings', 'dm-kcs-kb' ) );
                ?>
            </form>

        <?php elseif ( $active_tab === 'import_export' ) : ?>

            <div class="kcs-dashboard-section" style="background: #ffffff; border: 1px solid #ccd0d4; padding: 20px 30px; margin-bottom: 20px; border-radius: 4px;">
                <h3><?php esc_html_e( 'Export Articles', 'dm-kcs-kb' ); ?></h3>
                <p class="description">
                    <?php esc_html_e( 'Download a complete CSV spreadsheet containing all custom taxonomy categories, author records, and KCS structural meta sections. This is perfect for backups or offline editing.', 'dm-kcs-kb' ); ?>
                </p>
                
                <p style="margin-top: 15px;">
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&action=dm_kcs_kb_export' ), 'dm_kcs_kb_export_nonce' ) ); ?>" class="button button-primary button-large">
                        <?php esc_html_e( 'Export to CSV', 'dm-kcs-kb' ); ?>
                    </a>
                </p>
            </div>

            <div class="kcs-dashboard-section" style="background: #ffffff; border: 1px solid #ccd0d4; padding: 20px 30px; border-radius: 4px;">
                <h3><?php esc_html_e( 'Import Articles', 'dm-kcs-kb' ); ?></h3>
                <p class="description">
                    <?php esc_html_e( 'Upload a CSV spreadsheet matching our columns to bulk-import historical support records. All incoming rich-text values are strictly scrubbed on saving to guarantee standard styling consistency.', 'dm-kcs-kb' ); ?>
                </p>
                
                <div style="background: #f0f0f1; padding: 12px 16px; margin: 15px 0; border-radius: 4px; border-left: 4px solid #135e96; font-size: 13px;">
                    <strong><?php esc_html_e( 'Required Header Order / Format:', 'dm-kcs-kb' ); ?></strong><br>
                        <code>Article ID, Title, Author (Username), Date Created, Categories, Issue, Environment, Cause, Resolution, Keywords, Status</code><br>
                        <span style="display: block; margin-top: 5px; color: #666; font-size: 11px;">
                        <?php esc_html_e( 'Note: "Article ID" can be left blank for new entries, but must match an existing post ID to update active articles.', 'dm-kcs-kb' ); ?>
                    </span>
                </div>

                <form action="<?php echo esc_url( admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=import_export' ) ); ?>" method="post" enctype="multipart/form-data" style="margin-top: 20px;">
                    <?php wp_nonce_field( 'dm_kcs_kb_import_action', 'dm_kcs_kb_import_nonce' ); ?>
                    
                    <table class="form-table" role="presentation" style="margin-top: 0;">
                        <tr>
                            <th scope="row" style="padding-left: 0; width: 250px;">
                                <label for="dm_kcs_kb_csv_file"><?php esc_html_e( 'Select CSV File', 'dm-kcs-kb' ); ?></label>
                            </th>
                            <td style="padding-left: 0;">
                                <input type="file" name="dm_kcs_kb_csv_file" id="dm_kcs_kb_csv_file" accept=".csv" required />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding-left: 0; width: 250px;">
                                <label for="dm_kcs_kb_import_overwrite"><?php esc_html_e( 'Update Existing Articles?', 'dm-kcs-kb' ); ?></label>
                            </th>
                            <td style="padding-left: 0;">
                                <input type="checkbox" name="dm_kcs_kb_import_overwrite" id="dm_kcs_kb_import_overwrite" value="1" checked />
                                <span class="description">
                                    <?php esc_html_e( 'Overwrite existing articles if a matching Article ID is found. If unchecked, rows with matching IDs will be ignored or safely imported as duplicates.', 'dm-kcs-kb' ); ?>
                                </span>
                            </td>
                        </tr>
                    </table>

                    <p class="submit" style="margin-bottom: 0; padding-bottom: 0;">
                        <input type="submit" name="dm_kcs_kb_import_submit" id="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Import CSV Data', 'dm-kcs-kb' ); ?>" />
                    </p>
                </form>
            </div>

        <?php endif; ?>
    </div>
</div>