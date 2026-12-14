<?php
/**
 * Tabbed Settings Page View for KCS Articles.
 * Provides a clean dashboard separating general options, CSV/ZIP Import & Export tools, and KCS educational content.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab navigation query parameter on admin settings page.
$dm_kcs_kb_active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general_settings';
?>
<div class="wrap" style="max-width: 1100px;">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <?php settings_errors( 'dm_kcs_kb_import_messages' ); ?>

    <h2 class="nav-tab-wrapper" style="margin-bottom: 24px;">
        <a href="?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=general_settings" class="nav-tab <?php echo $dm_kcs_kb_active_tab === 'general_settings' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e( 'General Settings', 'dm-kcs-kb' ); ?>
        </a>
        <a href="?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=import_export" class="nav-tab <?php echo $dm_kcs_kb_active_tab === 'import_export' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e( 'CSV & Media Import / Export', 'dm-kcs-kb' ); ?>
        </a>
        <a href="?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=about_kcs" class="nav-tab <?php echo $dm_kcs_kb_active_tab === 'about_kcs' ? 'nav-tab-active' : ''; ?>">
            <?php esc_html_e( 'About KCS & Dedication', 'dm-kcs-kb' ); ?>
        </a>
    </h2>

    <div class="kcs-tab-content-container" style="margin-top: 10px;">
        <?php if ( $dm_kcs_kb_active_tab === 'general_settings' ) : ?>
            
            <form action="options.php" method="post" class="kcs-admin-settings-form">
                <?php
                settings_fields( 'dm_kcs_kb_group' );
                do_settings_sections( 'dm_kcs_kb_page1' );
                submit_button( esc_html__( 'Save Settings', 'dm-kcs-kb' ) );
                ?>
            </form>

        <?php elseif ( $dm_kcs_kb_active_tab === 'import_export' ) : ?>

            <div class="kcs-dashboard-section" style="background: #ffffff; border: 1px solid #ccd0d4; padding: 25px 30px; margin-bottom: 24px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <h3><?php esc_html_e( 'Export Articles & Media', 'dm-kcs-kb' ); ?></h3>
                <p class="description" style="font-size: 13px; line-height: 1.5; color: #50575e;">
                    <?php esc_html_e( 'Download a standalone CSV spreadsheet or a portable ZIP Package containing both the CSV and every article’s organized screenshot folder (/images/{article-id}/) for zero-broken-link migrations.', 'dm-kcs-kb' ); ?>
                </p>
                
                <p style="margin-top: 20px; display: flex; gap: 12px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&action=dm_kcs_kb_export_zip' ), 'dm_kcs_kb_export_zip_nonce' ) ); ?>" class="button button-primary button-large">
                        <?php esc_html_e( 'Export Full Package (CSV + Images ZIP)', 'dm-kcs-kb' ); ?>
                    </a>
                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&action=dm_kcs_kb_export' ), 'dm_kcs_kb_export_nonce' ) ); ?>" class="button button-secondary button-large">
                        <?php esc_html_e( 'Export CSV Only', 'dm-kcs-kb' ); ?>
                    </a>
                </p>
            </div>

            <div class="kcs-dashboard-section" style="background: #ffffff; border: 1px solid #ccd0d4; padding: 25px 30px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                <h3><?php esc_html_e( 'Import Articles & Media', 'dm-kcs-kb' ); ?></h3>
                <p class="description" style="font-size: 13px; line-height: 1.5; color: #50575e;">
                    <?php esc_html_e( 'Upload either a .csv spreadsheet or an exported .zip package. Bundled ZIP images (and remote image URLs) are automatically imported into each article’s dedicated /wp-content/uploads/kcs-articles/{article-id}/ folder.', 'dm-kcs-kb' ); ?>
                </p>
                
                <div style="background: #f0f6fc; padding: 16px 20px; margin: 20px 0; border-radius: 6px; border-left: 4px solid #0a4b78; font-size: 13px; line-height: 1.6;">
                    <strong><?php esc_html_e( 'Required Header Order / Format:', 'dm-kcs-kb' ); ?></strong><br>
                    <code style="background: rgba(0,0,0,0.04); padding: 3px 6px; border-radius: 3px; display: inline-block; margin-top: 5px; font-family: Consolas, Monaco, monospace; word-break: break-all;">Article ID, Title, Author (Username), Date Created, Categories, Issue, Environment, Cause, Resolution, Keywords, Status, Flagged</code><br>
                    <span style="display: block; margin-top: 8px; color: #50575e; font-size: 12px;">
                        <?php esc_html_e( 'Note: "Article ID" can be left blank for new entries, but must match an existing post ID to update active articles. "Flagged" accepts 1 (flagged for review) or 0 (unflagged).', 'dm-kcs-kb' ); ?>
                    </span>
                </div>

                <form action="<?php echo esc_url( admin_url( 'edit.php?post_type=dm-kcs-kb&page=dm_kcs_kb_admin&tab=import_export' ) ); ?>" method="post" enctype="multipart/form-data" style="margin-top: 20px;">
                    <?php wp_nonce_field( 'dm_kcs_kb_import_action', 'dm_kcs_kb_import_nonce' ); ?>
                    
                    <table class="form-table" role="presentation" style="margin-top: 0;">
                        <tr>
                            <th scope="row" style="padding-left: 0; width: 250px;">
                                <label for="dm_kcs_kb_csv_file"><?php esc_html_e( 'Select CSV or ZIP Package', 'dm-kcs-kb' ); ?></label>
                            </th>
                            <td style="padding-left: 0;">
                                <input type="file" name="dm_kcs_kb_csv_file" id="dm_kcs_kb_csv_file" accept=".csv,.zip" required />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row" style="padding-left: 0; width: 250px;">
                                <label for="dm_kcs_kb_import_overwrite"><?php esc_html_e( 'Update Existing Articles?', 'dm-kcs-kb' ); ?></label>
                            </th>
                            <td style="padding-left: 0;">
                                <input type="checkbox" name="dm_kcs_kb_import_overwrite" id="dm_kcs_kb_import_overwrite" value="1" checked />
                                <span class="description" style="display: block; margin-top: 4px;">
                                    <?php esc_html_e( 'Overwrite existing articles if a matching Article ID is found. If unchecked, rows with matching IDs will be imported as new articles.', 'dm-kcs-kb' ); ?>
                                </span>
                            </td>
                        </tr>
                    </table>

                    <p class="submit" style="margin-bottom: 0; padding-bottom: 0; margin-top: 25px;">
                        <input type="submit" name="dm_kcs_kb_import_submit" id="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Import Articles', 'dm-kcs-kb' ); ?>" />
                    </p>
                </form>
            </div>

        <?php elseif ( $dm_kcs_kb_active_tab === 'about_kcs' ) : ?>

            <div class="kcs-dashboard-section" style="background: #ffffff; border: 1px solid #ccd0d4; padding: 30px 40px; margin-bottom: 24px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); line-height: 1.6;">
                <h3 style="font-size: 20px; margin-top: 0; margin-bottom: 15px; color: #1d2327; font-weight: 600;">
                    <?php esc_html_e( 'What is Knowledge-Centered Success (KCS®)?', 'dm-kcs-kb' ); ?>
                </h3>
                <p style="font-size: 14px; color: #3c434a;">
                    <?php esc_html_e( 'Knowledge-Centered Success (KCS®, formerly Knowledge-Centered Support / Service) is a methodology designed to capture, structure, and reuse knowledge in the moment of support delivery. Rather than treating knowledge creation as a separate technical writing task, KCS® integrates document authoring directly into the agent’s workflow as a natural by-product of solving problems.', 'dm-kcs-kb' ); ?>
                </p>
                
                <h4 style="font-size: 15px; margin-top: 20px; margin-bottom: 10px; font-weight: 600; color: #1d2327;">
                    <?php esc_html_e( 'The 4 Core KCS® Principles:', 'dm-kcs-kb' ); ?>
                </h4>
                <ul style="list-style-type: disc; margin-left: 20px; font-size: 13.5px; color: #3c434a; margin-bottom: 20px;">
                    <li style="margin-bottom: 6px;"><strong><?php esc_html_e( 'Abundance:', 'dm-kcs-kb' ); ?></strong> <?php esc_html_e( 'Share knowledge; the more we share, the more we learn.', 'dm-kcs-kb' ); ?></li>
                    <li style="margin-bottom: 6px;"><strong><?php esc_html_e( 'Create Value:', 'dm-kcs-kb' ); ?></strong> <?php esc_html_e( 'Work in the moment of need to capture dynamic, demand-driven collective experience.', 'dm-kcs-kb' ); ?></li>
                    <li style="margin-bottom: 6px;"><strong><?php esc_html_e( 'Demand Driven:', 'dm-kcs-kb' ); ?></strong> <?php esc_html_e( 'Let actual usage dictate the life-cycle and validation of knowledge assets.', 'dm-kcs-kb' ); ?></li>
                    <li style="margin-bottom: 0;"><strong><?php esc_html_e( 'Trust:', 'dm-kcs-kb' ); ?></strong> <?php esc_html_e( 'Empower and trust operators to fix, flag, or create structured articles in real-time.', 'dm-kcs-kb' ); ?></li>
                </ul>

                <p style="font-size: 14px; color: #3c434a;">
                    <?php esc_html_e( 'By following KCS® practices, support departments can experience faster onboarding, reduced escalation rates, and a structured knowledge repository that supports modern search and self-service workflows.', 'dm-kcs-kb' ); ?>
                </p>

                <p style="font-size: 12.5px; color: #50575e; margin-top: 16px; margin-bottom: 0;">
                    <?php esc_html_e( 'KCS® is a service mark of the Consortium for Service Innovation™. This plugin is an independent open-source tool and is not endorsed by or affiliated with the Consortium for Service Innovation.', 'dm-kcs-kb' ); ?>
                </p>

                <p style="margin-top: 20px; border-top: 1px solid #f0f0f1; padding-top: 20px;">
                    <a href="https://www.serviceinnovation.org/kcs/" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 500;">
                        <?php esc_html_e( 'Visit the KCS® Consortium Website', 'dm-kcs-kb' ); ?> 
                        <span class="dashicons dashicons-external" style="font-size: 16px; width: 16px; height: 16px; line-height: 18px;"></span>
                    </a>
                </p>
            </div>

            <div class="kcs-dashboard-section kcs-dedication-block" style="background: #faf9f6; border: 1px solid #e1dbcf; padding: 35px 40px; border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.02); position: relative; overflow: hidden; line-height: 1.6;">
                <div style="position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: #c5a059;"></div>
                
                <h3 style="font-size: 18px; margin-top: 0; margin-bottom: 12px; color: #856404; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                    <span class="dashicons dashicons-heart" style="color: #c13a3a; font-size: 20px; width: 20px; height: 20px; line-height: 20px;"></span>
                    <?php esc_html_e( 'A Special Dedication', 'dm-kcs-kb' ); ?>
                </h3>
                
                <p style="font-size: 14px; color: #4e402b; font-style: italic; font-weight: 500; margin-bottom: 15px;">
                    <?php esc_html_e( 'This plugin is built and dedicated in loving memory of Kristin Robertson.', 'dm-kcs-kb' ); ?>
                </p>
                
                <p style="font-size: 13.5px; color: #60513e; margin-bottom: 0;">
                    <?php esc_html_e( 'Kristin was an extraordinary, certified KCS® Coach who was deeply passionate about empowerment, organizational learning, and human collaboration. She taught me everything I know about KCS®, instilling a profound understanding of what it means to build trusted, self-sustaining environments of knowledge. Her legacy of coaching and support lives on within the architecture of this software.', 'dm-kcs-kb' ); ?>
                </p>
            </div>

        <?php endif; ?>
    </div>
</div>