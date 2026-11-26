<?php

if ( ! defined( 'ABSPATH' ) || ! is_admin() || ! $this->is_administrator() ) {
    wp_die( esc_html__( 'Direct access not allowed.', 'cp-polls' ), 403 );
}

global $wpdb;

$message       = '';
$error_message = '';
$items_table   = $wpdb->prefix . $this->table_items;
$msg_table     = $wpdb->prefix . $this->table_messages;
$page_url      = admin_url( 'options-general.php?page=' . $this->menu_parameter );

// Process all administrative mutations strictly via POST with nonce verification.
if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['cppolls_list_action'] ) ) {
    $nonce = isset( $_POST['rsave'] ) ? sanitize_text_field( wp_unslash( $_POST['rsave'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'cfpoll_update_actions_plist' ) ) {
        $error_message = __( 'Security check failed (invalid nonce). Please reload the page and try again.', 'cp-polls' );
    } else {
        $action = sanitize_key( wp_unslash( $_POST['cppolls_list_action'] ) );
        $post   = wp_unslash( $_POST );

        if ( 'add' === $action ) {
            $new_name = sanitize_text_field( isset( $post['cp_itemname'] ) ? $post['cp_itemname'] : '' );
            if ( '' === $new_name ) {
                $new_name = __( 'New Poll', 'cp-polls' );
            }
            $default_email = sanitize_email( get_the_author_meta( 'user_email', get_current_user_id() ) );
            if ( '' === $default_email ) {
                $default_email = sanitize_email( get_option( 'admin_email', '' ) );
            }

            $wpdb->insert(
                $items_table,
                array(
                    'form_name'                   => $new_name,
                    'form_structure'              => CP_POLLS_DEFAULT_form_structure,
                    'poll_limit'                  => CP_POLLS_POLL_LIMIT,
                    'poll_private_reports'        => CP_POLLS_POLL_PRIVATE_REPORTS,
                    'poll_see_results'            => CP_POLLS_POLL_SEE_RESULTS,
                    'poll_text_seeres'            => CP_POLLS_POLL_TEXT_SEERES,
                    'poll_text_private'           => CP_POLLS_POLL_TEXT_PRIVATE,
                    'poll_text_votes'             => CP_POLLS_POLL_TEXT_VOTES,
                    'fp_from_email'               => $default_email,
                    'fp_destination_emails'       => $default_email,
                    'fp_subject'                  => CP_POLLS_DEFAULT_fp_subject,
                    'fp_inc_additional_info'      => CP_POLLS_DEFAULT_fp_inc_additional_info,
                    'fp_return_page'              => CP_POLLS_DEFAULT_fp_return_page,
                    'fp_message'                  => CP_POLLS_DEFAULT_fp_message,
                    'fp_emailformat'              => CP_POLLS_DEFAULT_email_format,
                    'fp_emailfrommethod'          => 'fixed',
                    'cu_enable_copy_to_user'      => CP_POLLS_DEFAULT_cu_enable_copy_to_user,
                    'cu_user_email_field'         => CP_POLLS_DEFAULT_cu_user_email_field,
                    'cu_subject'                  => CP_POLLS_DEFAULT_cu_subject,
                    'cu_message'                  => CP_POLLS_DEFAULT_cu_message,
                    'cu_emailformat'              => CP_POLLS_DEFAULT_email_format,
                    'vs_use_validation'           => CP_POLLS_DEFAULT_vs_use_validation,
                    'vs_text_is_required'         => CP_POLLS_DEFAULT_vs_text_is_required,
                    'vs_text_is_email'            => CP_POLLS_DEFAULT_vs_text_is_email,
                    'vs_text_datemmddyyyy'        => CP_POLLS_DEFAULT_vs_text_datemmddyyyy,
                    'vs_text_dateddmmyyyy'        => CP_POLLS_DEFAULT_vs_text_dateddmmyyyy,
                    'vs_text_number'              => CP_POLLS_DEFAULT_vs_text_number,
                    'vs_text_digits'              => CP_POLLS_DEFAULT_vs_text_digits,
                    'vs_text_max'                 => CP_POLLS_DEFAULT_vs_text_max,
                    'vs_text_min'                 => CP_POLLS_DEFAULT_vs_text_min,
                    'vs_text_submitbtn'           => 'Submit',
                    'vs_text_previousbtn'         => 'Previous',
                    'vs_text_nextbtn'             => 'Next',
                    'rep_enable'                  => 'no',
                    'rep_days'                    => '1',
                    'rep_hour'                    => '0',
                    'rep_emails'                  => '',
                    'rep_subject'                 => 'Submissions report...',
                    'rep_emailformat'             => 'text',
                    'rep_message'                 => 'Attached you will find the data from the form submissions.',
                    'cv_enable_captcha'           => CP_POLLS_DEFAULT_cv_enable_captcha,
                    'cv_width'                    => CP_POLLS_DEFAULT_cv_width,
                    'cv_height'                   => CP_POLLS_DEFAULT_cv_height,
                    'cv_chars'                    => CP_POLLS_DEFAULT_cv_chars,
                    'cv_font'                     => CP_POLLS_DEFAULT_cv_font,
                    'cv_min_font_size'            => CP_POLLS_DEFAULT_cv_min_font_size,
                    'cv_max_font_size'            => CP_POLLS_DEFAULT_cv_max_font_size,
                    'cv_noise'                    => CP_POLLS_DEFAULT_cv_noise,
                    'cv_noise_length'             => CP_POLLS_DEFAULT_cv_noise_length,
                    'cv_background'               => CP_POLLS_DEFAULT_cv_background,
                    'cv_border'                   => CP_POLLS_DEFAULT_cv_border,
                    'cv_text_enter_valid_captcha' => CP_POLLS_DEFAULT_cv_text_enter_valid_captcha,
                    'gdpr_ip_mode'                => 'inherit',
                    'gdpr_cookie_days'            => -1,
                    'gdpr_consent_enabled'        => 'inherit',
                    'gdpr_consent_text'           => '',
                )
            );
            $message = __( 'Poll created successfully.', 'cp-polls' );
        } elseif ( 'rename' === $action ) {
            $poll_id  = absint( isset( $post['poll_id'] ) ? $post['poll_id'] : 0 );
            $new_name = sanitize_text_field( isset( $post['poll_name'] ) ? $post['poll_name'] : '' );
            if ( $poll_id > 0 && '' !== $new_name ) {
                $wpdb->update( $items_table, array( 'form_name' => $new_name ), array( 'id' => $poll_id ), array( '%s' ), array( '%d' ) );
                $message = __( 'Poll renamed.', 'cp-polls' );
            }
        } elseif ( 'clone' === $action ) {
            $poll_id = absint( isset( $post['poll_id'] ) ? $post['poll_id'] : 0 );
            if ( $poll_id > 0 ) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$items_table}` WHERE id = %d", $poll_id ), ARRAY_A );
                if ( is_array( $row ) ) {
                    unset( $row['id'] );
                    $row['form_name'] = __( 'Cloned: ', 'cp-polls' ) . (string) $row['form_name'];
                    $wpdb->insert( $items_table, $row );
                    $message = __( 'Poll cloned.', 'cp-polls' );
                }
            }
        } elseif ( 'delete' === $action ) {
            $poll_id = absint( isset( $post['poll_id'] ) ? $post['poll_id'] : 0 );
            if ( $poll_id > 0 ) {
                $wpdb->delete( $msg_table, array( 'formid' => $poll_id ), array( '%d' ) );
                $wpdb->delete( $items_table, array( 'id' => $poll_id ), array( '%d' ) );
                delete_option( 'CP_POLLS_last_sent_id_' . $poll_id );
                delete_option( 'CP_POLLS_last_sent' . $poll_id );
                $message = __( 'Poll and all associated vote records were permanently deleted.', 'cp-polls' );
            }
        } elseif ( 'save_gdpr' === $action ) {
            $allowed_ip   = array( 'none', 'hash', 'anonymize', 'full' );
            $ip_mode      = isset( $post['gdpr_ip_mode'] ) ? sanitize_key( $post['gdpr_ip_mode'] ) : CP_POLLS_DEFAULT_GDPR_IP_MODE;
            $ip_mode      = in_array( $ip_mode, $allowed_ip, true ) ? $ip_mode : CP_POLLS_DEFAULT_GDPR_IP_MODE;
            $cookie_days  = max( 1, min( 3650, absint( isset( $post['gdpr_cookie_days'] ) ? $post['gdpr_cookie_days'] : CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) ) );
            $ret_days     = min( 3650, absint( isset( $post['gdpr_retention_days'] ) ? $post['gdpr_retention_days'] : 0 ) );
            $ret_action   = ( isset( $post['gdpr_retention_action'] ) && 'delete' === $post['gdpr_retention_action'] ) ? 'delete' : 'anonymize';
            $erasure_mode = ( isset( $post['gdpr_erasure_mode'] ) && 'delete' === $post['gdpr_erasure_mode'] ) ? 'delete' : 'anonymize';
            $include_pii  = ( isset( $post['gdpr_include_pii_csv'] ) && 'true' === $post['gdpr_include_pii_csv'] ) ? 'true' : 'false';
            $consent_en   = ( isset( $post['gdpr_consent_enabled'] ) && 'true' === $post['gdpr_consent_enabled'] ) ? 'true' : 'false';
            $consent_text = sanitize_textarea_field( isset( $post['gdpr_consent_text'] ) ? $post['gdpr_consent_text'] : CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT );

            update_option( 'CP_POLLS_gdpr_ip_mode', $ip_mode );
            update_option( 'CP_POLLS_gdpr_cookie_days', $cookie_days );
            update_option( 'CP_POLLS_gdpr_retention_days', $ret_days );
            update_option( 'CP_POLLS_gdpr_retention_action', $ret_action );
            update_option( 'CP_POLLS_gdpr_erasure_mode', $erasure_mode );
            update_option( 'CP_POLLS_gdpr_include_pii_csv', $include_pii );
            update_option( 'CP_POLLS_gdpr_consent_enabled', $consent_en );
            update_option( 'CP_POLLS_gdpr_consent_text', '' !== $consent_text ? $consent_text : CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT );

            $message = __( 'Privacy & GDPR settings saved.', 'cp-polls' );
        } elseif ( 'save_reports' === $action ) {
            $rep_format  = ( isset( $post['CP_POLLS_rep_emailformat'] ) && 'html' === $post['CP_POLLS_rep_emailformat'] ) ? 'html' : 'text';
            $rep_message = isset( $post['CP_POLLS_rep_message'] )
                ? ( 'html' === $rep_format ? wp_kses_post( $post['CP_POLLS_rep_message'] ) : sanitize_textarea_field( $post['CP_POLLS_rep_message'] ) )
                : '';

            update_option( 'CP_POLLS_rep_enable', ( isset( $post['CP_POLLS_rep_enable'] ) && 'yes' === $post['CP_POLLS_rep_enable'] ) ? 'yes' : 'no' );
            update_option( 'CP_POLLS_rep_days', (string) max( 1, absint( isset( $post['CP_POLLS_rep_days'] ) ? $post['CP_POLLS_rep_days'] : 1 ) ) );
            update_option( 'CP_POLLS_rep_hour', (string) min( 23, absint( isset( $post['CP_POLLS_rep_hour'] ) ? $post['CP_POLLS_rep_hour'] : 0 ) ) );
            update_option( 'CP_POLLS_rep_emails', $this->sanitize_email_list( isset( $post['CP_POLLS_rep_emails'] ) ? $post['CP_POLLS_rep_emails'] : '' ) );
            update_option( 'CP_POLLS_fp_from_email', sanitize_email( isset( $post['CP_POLLS_fp_from_email'] ) ? $post['CP_POLLS_fp_from_email'] : '' ) );
            update_option( 'CP_POLLS_rep_subject', sanitize_text_field( isset( $post['CP_POLLS_rep_subject'] ) ? $post['CP_POLLS_rep_subject'] : '' ) );
            update_option( 'CP_POLLS_rep_emailformat', $rep_format );
            update_option( 'CP_POLLS_rep_message', $rep_message );
            $message = __( 'Global report settings saved.', 'cp-polls' );
        } elseif ( 'save_troubleshoot' === $action ) {
            $load_scripts = ( isset( $post['ccscriptload'] ) && '0' === $post['ccscriptload'] ) ? '0' : '1';
            update_option( 'CP_POLLS_LOAD_SCRIPTS', $load_scripts );

            $allowed_collations = array(
                'utf8mb4_unicode_ci' => 'utf8mb4',
                'utf8mb4_general_ci' => 'utf8mb4',
                'utf8_general_ci'    => 'utf8',
            );
            $requested_collation = isset( $post['cccharsets'] ) ? sanitize_key( $post['cccharsets'] ) : '';
            if ( '' !== $requested_collation && isset( $allowed_collations[ $requested_collation ] ) ) {
                $target_charset = $allowed_collations[ $requested_collation ];
                foreach ( array( $msg_table, $items_table ) as $tab ) {
                    if ( preg_match( '/^[A-Za-z0-9_]+$/', $tab ) ) {
                        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                        $wpdb->query( "ALTER TABLE `{$tab}` CONVERT TO CHARACTER SET {$target_charset} COLLATE {$requested_collation}" );
                    }
                }
            }
            $message = __( 'Troubleshoot settings saved.', 'cp-polls' );
        }
    }
}

// Fetch polls and aggregate vote counts in two lightweight queries.
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$myrows = $wpdb->get_results( "SELECT * FROM `{$items_table}` ORDER BY id ASC" );
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$vote_counts_raw = $wpdb->get_results( "SELECT formid, COUNT(id) AS cnt FROM `{$msg_table}` GROUP BY formid" );
$vote_counts     = array();
$total_votes     = 0;
if ( is_array( $vote_counts_raw ) ) {
    foreach ( $vote_counts_raw as $vc ) {
        $vote_counts[ absint( $vc->formid ) ] = absint( $vc->cnt );
        $total_votes += absint( $vc->cnt );
    }
}

$total_polls    = is_array( $myrows ) ? count( $myrows ) : 0;
$ip_mode        = (string) $this->get_gdpr_option( 'ip_mode', CP_POLLS_DEFAULT_GDPR_IP_MODE );
$retention_days = absint( $this->get_gdpr_option( 'retention_days', CP_POLLS_DEFAULT_GDPR_RETENTION_DAYS ) );
$ip_labels      = array(
    'hash'      => __( 'Salted Hash', 'cp-polls' ),
    'none'      => __( 'No IP Stored', 'cp-polls' ),
    'anonymize' => __( 'Anonymized IP', 'cp-polls' ),
    'full'      => __( 'Full IP', 'cp-polls' ),
);
$ip_badge_text  = isset( $ip_labels[ $ip_mode ] ) ? $ip_labels[ $ip_mode ] : $ip_labels['hash'];
?>
<div class="wrap cppolls-admin">

    <div class="cpp-topbar">
        <div class="cpp-topbar-left">
            <span class="cpp-brand-icon"><span class="dashicons dashicons-chart-bar"></span></span>
            <div>
                <h1 class="cpp-topbar-title">
                    <?php echo esc_html( $this->plugin_name ); ?>
                    <span class="cpp-version-pill">v<?php echo esc_html( CP_POLLS_VERSION ); ?></span>
                </h1>
                <p class="cpp-topbar-subtitle"><?php esc_html_e( 'Create interactive polls, analyze votes, and manage GDPR privacy settings.', 'cp-polls' ); ?></p>
            </div>
        </div>
        <div class="cpp-topbar-right">
            <a class="button cpp-icon-label" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '&edit=1&cal=1&item=css' ) ); ?>">
                <span class="dashicons dashicons-art"></span>
                <?php esc_html_e( 'Custom CSS', 'cp-polls' ); ?>
            </a>
            <a class="button cpp-icon-label" href="https://wordpress.org/support/plugin/cp-polls#new-post" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e( 'Support', 'cp-polls' ); ?>
            </a>
        </div>
    </div>

    <?php if ( '' !== $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><strong><?php echo esc_html( $message ); ?></strong></p></div>
    <?php endif; ?>
    <?php if ( '' !== $error_message ) : ?>
        <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $error_message ); ?></strong></p></div>
    <?php endif; ?>

    <div class="cpp-stats-grid">
        <div class="cpp-stat-card">
            <span class="cpp-stat-icon"><span class="dashicons dashicons-forms"></span></span>
            <div>
                <span class="cpp-stat-label"><?php esc_html_e( 'Total Polls', 'cp-polls' ); ?></span>
                <span class="cpp-stat-value"><?php echo absint( $total_polls ); ?></span>
            </div>
        </div>
        <div class="cpp-stat-card">
            <span class="cpp-stat-icon"><span class="dashicons dashicons-yes-alt"></span></span>
            <div>
                <span class="cpp-stat-label"><?php esc_html_e( 'Recorded Votes', 'cp-polls' ); ?></span>
                <span class="cpp-stat-value"><?php echo esc_html( number_format_i18n( $total_votes ) ); ?></span>
            </div>
        </div>
        <div class="cpp-stat-card">
            <span class="cpp-stat-icon is-green"><span class="dashicons dashicons-shield"></span></span>
            <div>
                <span class="cpp-stat-label"><?php esc_html_e( 'GDPR IP Mode', 'cp-polls' ); ?></span>
                <span class="cpp-stat-value" style="font-size:16px;"><?php echo esc_html( $ip_badge_text ); ?></span>
            </div>
        </div>
        <div class="cpp-stat-card">
            <span class="cpp-stat-icon is-green"><span class="dashicons dashicons-clock"></span></span>
            <div>
                <span class="cpp-stat-label"><?php esc_html_e( 'Auto Retention', 'cp-polls' ); ?></span>
                <span class="cpp-stat-value" style="font-size:16px;">
                    <?php
                    echo $retention_days > 0
                        ? esc_html( sprintf( __( '%d days', 'cp-polls' ), $retention_days ) )
                        : esc_html__( 'Manual', 'cp-polls' );
                    ?>
                </span>
            </div>
        </div>
    </div>

    <div class="cpp-nav-tabs" role="tablist" data-tab-group="dashboard">
        <button type="button" class="cpp-nav-tab is-active" role="tab" aria-selected="true" data-cpp-tab="polls">
            <span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Polls', 'cp-polls' ); ?>
        </button>
        <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="gdpr">
            <span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Privacy & GDPR', 'cp-polls' ); ?>
        </button>
        <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="reports">
            <span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Scheduled Reports', 'cp-polls' ); ?>
        </button>
        <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="tools">
            <span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Tools & Custom CSS', 'cp-polls' ); ?>
        </button>
    </div>

    <!-- TAB 1: POLLS LIST -->
    <div class="cpp-tab-panel is-active" data-cpp-panel="polls">
        <div class="cpp-card">
            <div class="cpp-card-header">
                <h2><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Create New Poll', 'cp-polls' ); ?></h2>
            </div>
            <div class="cpp-card-body">
                <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-polls" class="cpp-add-poll-bar">
                    <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
                    <input type="hidden" name="cppolls_list_action" value="add" />
                    <input type="text" name="cp_itemname" id="cp_itemname" value="" placeholder="<?php esc_attr_e( 'Enter poll title (e.g. Customer Satisfaction Survey)...', 'cp-polls' ); ?>" required="required" />
                    <button type="submit" class="button button-primary">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <?php esc_html_e( 'Create Poll', 'cp-polls' ); ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="cpp-card">
            <div class="cpp-card-header">
                <h2><span class="dashicons dashicons-forms"></span> <?php esc_html_e( 'Your Polls', 'cp-polls' ); ?></h2>
                <span class="cpp-badge"><?php echo absint( $total_polls ); ?> <?php esc_html_e( 'polls', 'cp-polls' ); ?></span>
            </div>
            <div class="cpp-card-body is-flush">
                <table class="cpp-table">
                    <thead>
                        <tr>
                            <th style="width:60px;"><?php esc_html_e( 'ID', 'cp-polls' ); ?></th>
                            <th style="width:270px;"><?php esc_html_e( 'Poll Name', 'cp-polls' ); ?></th>
                            <th style="width:95px;"><?php esc_html_e( 'Votes', 'cp-polls' ); ?></th>
                            <th style="width:210px;"><?php esc_html_e( 'Shortcode', 'cp-polls' ); ?></th>
                            <th><?php esc_html_e( 'Actions', 'cp-polls' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( ! empty( $myrows ) ) : ?>
                            <?php foreach ( $myrows as $item ) : ?>
                                <?php
                                $pid          = absint( $item->id );
                                $pvotes       = isset( $vote_counts[ $pid ] ) ? $vote_counts[ $pid ] : 0;
                                $shortcode    = '[' . $this->shorttag . ' id="' . $pid . '"]';
                                $settings_url = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . $pid );
                                $votes_url    = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . $pid . '&list=1' );
                                $report_url   = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . $pid . '&report=1' );
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $pid; ?></strong></td>
                                    <td>
                                        <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-polls" class="cpp-inline-rename">
                                            <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
                                            <input type="hidden" name="cppolls_list_action" value="rename" />
                                            <input type="hidden" name="poll_id" value="<?php echo $pid; ?>" />
                                            <input type="text" name="poll_name" value="<?php echo esc_attr( $item->form_name ); ?>" aria-label="<?php esc_attr_e( 'Poll Name', 'cp-polls' ); ?>" />
                                            <button type="submit" class="button button-small cpp-icon-label"><?php esc_html_e( 'Rename', 'cp-polls' ); ?></button>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url( $votes_url ); ?>" class="cpp-badge" style="text-decoration:none;">
                                            <?php echo esc_html( number_format_i18n( $pvotes ) ); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <button type="button" class="cpp-copy-shortcode" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Click to copy shortcode', 'cp-polls' ); ?>">
                                            <span class="dashicons dashicons-clipboard"></span>
                                            <span class="cpp-copy-label"><?php echo esc_html( $shortcode ); ?></span>
                                        </button>
                                    </td>
                                    <td>
                                        <div class="cpp-row-actions">
                                            <a class="button button-primary button-small" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Edit & Builder', 'cp-polls' ); ?></a>
                                            <a class="button button-small" href="<?php echo esc_url( $votes_url ); ?>"><?php esc_html_e( 'Votes', 'cp-polls' ); ?></a>
                                            <a class="button button-small" href="<?php echo esc_url( $report_url ); ?>"><?php esc_html_e( 'Reports', 'cp-polls' ); ?></a>

                                            <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-polls" style="display:inline;">
                                                <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
                                                <input type="hidden" name="cppolls_list_action" value="clone" />
                                                <input type="hidden" name="poll_id" value="<?php echo $pid; ?>" />
                                                <button type="submit" class="button button-small"><?php esc_html_e( 'Clone', 'cp-polls' ); ?></button>
                                            </form>

                                            <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-polls" style="display:inline;" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Delete this poll and ALL of its recorded votes permanently?', 'cp-polls' ) ) ); ?>);">
                                                <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
                                                <input type="hidden" name="cppolls_list_action" value="delete" />
                                                <input type="hidden" name="poll_id" value="<?php echo $pid; ?>" />
                                                <button type="submit" class="button button-small cpp-btn-danger"><?php esc_html_e( 'Delete', 'cp-polls' ); ?></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="5" style="text-align:center;padding:30px;color:#646970;"><?php esc_html_e( 'No polls yet. Create your first poll above.', 'cp-polls' ); ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="cpp-upgrade-card">
            <div class="cpp-upgrade-header">
                <div>
                    <span class="cpp-upgrade-eyebrow"><?php esc_html_e( 'CP Polls Pro', 'cp-polls' ); ?></span>
                    <h2><?php esc_html_e( 'Need more flexibility for your polls?', 'cp-polls' ); ?></h2>
                    <p class="cpp-help"><?php esc_html_e( 'Upgrade to the commercial edition to unlock advanced form building, user tracking, and layout controls.', 'cp-polls' ); ?></p>
                </div>
                <a class="button button-primary cpp-icon-label" href="https://wordpress.dwbooster.com/forms/cp-polls#download" target="_blank" rel="noopener noreferrer">
                    <span class="dashicons dashicons-star-filled"></span>
                    <?php esc_html_e( 'Explore Pro Features', 'cp-polls' ); ?>
                </a>
            </div>
            <ul class="cpp-upgrade-features">
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Full functional form builder included', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Supports multi-page polls', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Displays which WordPress user added the vote', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Can limit votes to WordPress logged-in users', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Additional options to open/close polls, use vertical/horizontal poll layouts, optionally sort results, and hide items with zero votes', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Can also be used as a Widget', 'cp-polls' ); ?></span></li>
                <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Multi-site compatible', 'cp-polls' ); ?></span></li>
            </ul>
        </div>
    </div>

    <!-- TAB 2: PRIVACY & GDPR -->
    <div class="cpp-tab-panel" data-cpp-panel="gdpr" hidden>
        <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-gdpr">
            <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
            <input type="hidden" name="cppolls_list_action" value="save_gdpr" />

            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Global Privacy & GDPR Defaults', 'cp-polls' ); ?></h2>
                    <span class="cpp-badge is-success"><?php esc_html_e( 'WP Privacy Tools Integrated', 'cp-polls' ); ?></span>
                </div>
                <div class="cpp-card-body">
                    <p class="cpp-help" style="margin-bottom:16px;">
                        <?php esc_html_e( 'These defaults apply to all polls unless overridden on a specific poll. WordPress Core Personal Data Export, Personal Data Erasure, and Privacy Policy Guide hooks are enabled automatically.', 'cp-polls' ); ?>
                    </p>

                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="gdpr_ip_mode"><?php esc_html_e( 'Default IP Address Handling', 'cp-polls' ); ?></label>
                            <select id="gdpr_ip_mode" name="gdpr_ip_mode">
                                <option value="hash"<?php selected( $ip_mode, 'hash' ); ?>><?php esc_html_e( 'Salted hash — GDPR-friendly vote limiting (Recommended)', 'cp-polls' ); ?></option>
                                <option value="none"<?php selected( $ip_mode, 'none' ); ?>><?php esc_html_e( 'Do not store IP addresses (disables IP-based limits)', 'cp-polls' ); ?></option>
                                <option value="anonymize"<?php selected( $ip_mode, 'anonymize' ); ?>><?php esc_html_e( 'Anonymize / truncate IP address', 'cp-polls' ); ?></option>
                                <option value="full"<?php selected( $ip_mode, 'full' ); ?>><?php esc_html_e( 'Store full IP address', 'cp-polls' ); ?></option>
                            </select>
                            <p class="cpp-help"><?php esc_html_e( 'Salted HMAC-SHA256 hashing prevents duplicate votes without storing reversible personal IP addresses.', 'cp-polls' ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_cookie_days"><?php esc_html_e( 'Vote-Limit Cookie Lifetime (days)', 'cp-polls' ); ?></label>
                            <input type="number" id="gdpr_cookie_days" name="gdpr_cookie_days" min="1" max="3650" value="<?php echo esc_attr( max( 1, absint( $this->get_gdpr_option( 'cookie_days', CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) ) ) ); ?>" />
                            <p class="cpp-help"><?php esc_html_e( 'Functional cookies use HttpOnly, SameSite=Lax, and Secure (HTTPS), and are ONLY set when cookie limiting is active.', 'cp-polls' ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_retention_days"><?php esc_html_e( 'Automatic Data Retention (days, 0 = disabled)', 'cp-polls' ); ?></label>
                            <input type="number" id="gdpr_retention_days" name="gdpr_retention_days" min="0" max="3650" value="<?php echo esc_attr( $retention_days ); ?>" />
                            <p class="cpp-help"><?php esc_html_e( 'Executed daily via WP-Cron.', 'cp-polls' ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_retention_action"><?php esc_html_e( 'When Retention Period Expires', 'cp-polls' ); ?></label>
                            <?php $ret_act = (string) $this->get_gdpr_option( 'retention_action', CP_POLLS_DEFAULT_GDPR_RETENTION_ACTION ); ?>
                            <select id="gdpr_retention_action" name="gdpr_retention_action">
                                <option value="anonymize"<?php selected( $ret_act, 'anonymize' ); ?>><?php esc_html_e( 'Anonymize PII (preserve aggregate vote counts)', 'cp-polls' ); ?></option>
                                <option value="delete"<?php selected( $ret_act, 'delete' ); ?>><?php esc_html_e( 'Delete expired vote rows completely', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_erasure_mode"><?php esc_html_e( 'WordPress Personal Data Eraser Behavior', 'cp-polls' ); ?></label>
                            <?php $erasure_mode = (string) $this->get_gdpr_option( 'erasure_mode', CP_POLLS_DEFAULT_GDPR_ERASURE_MODE ); ?>
                            <select id="gdpr_erasure_mode" name="gdpr_erasure_mode">
                                <option value="anonymize"<?php selected( $erasure_mode, 'anonymize' ); ?>><?php esc_html_e( 'Anonymize PII & preserve poll totals (Recommended)', 'cp-polls' ); ?></option>
                                <option value="delete"<?php selected( $erasure_mode, 'delete' ); ?>><?php esc_html_e( 'Permanently delete matching vote rows', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_include_pii_csv"><?php esc_html_e( 'Include PII (IP & Email) in CSV Exports', 'cp-polls' ); ?></label>
                            <?php $inc_pii = (string) $this->get_gdpr_option( 'include_pii_csv', CP_POLLS_DEFAULT_GDPR_INCLUDE_PII_CSV ); ?>
                            <select id="gdpr_include_pii_csv" name="gdpr_include_pii_csv">
                                <option value="false"<?php selected( $inc_pii !== 'true' ); ?>><?php esc_html_e( 'No — exclude IP & Email columns (Recommended)', 'cp-polls' ); ?></option>
                                <option value="true"<?php selected( $inc_pii, 'true' ); ?>><?php esc_html_e( 'Yes — include IP & Email columns', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_consent_enabled"><?php esc_html_e( 'Require Consent Checkbox by Default', 'cp-polls' ); ?></label>
                            <?php $cons_en = (string) $this->get_gdpr_option( 'consent_enabled', CP_POLLS_DEFAULT_GDPR_CONSENT_ENABLED ); ?>
                            <select id="gdpr_consent_enabled" name="gdpr_consent_enabled">
                                <option value="false"<?php selected( $cons_en !== 'true' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                                <option value="true"<?php selected( $cons_en, 'true' ); ?>><?php esc_html_e( 'Yes — require consent before voting', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field is-full">
                            <label for="gdpr_consent_text"><?php esc_html_e( 'Default Consent Checkbox Text', 'cp-polls' ); ?></label>
                            <textarea id="gdpr_consent_text" name="gdpr_consent_text" rows="2"><?php echo esc_textarea( (string) $this->get_gdpr_option( 'consent_text', CP_POLLS_DEFAULT_GDPR_CONSENT_TEXT ) ); ?></textarea>
                            <p class="cpp-help"><?php esc_html_e( 'Use {privacy_policy} to insert a link to your WordPress Privacy Policy page automatically.', 'cp-polls' ); ?></p>
                        </div>
                    </div>
                </div>
                <div class="cpp-card-footer">
                    <div class="cpp-row-actions">
                        <a class="button" href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><?php esc_html_e( 'WP Export Personal Data', 'cp-polls' ); ?></a>
                        <a class="button" href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><?php esc_html_e( 'WP Erase Personal Data', 'cp-polls' ); ?></a>
                    </div>
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Privacy & GDPR Settings', 'cp-polls' ); ?></button>
                </div>
            </div>
        </form>
    </div>

    <!-- TAB 3: SCHEDULED REPORTS -->
    <div class="cpp-tab-panel" data-cpp-panel="reports" hidden>
        <form name="updatereportsettings" action="<?php echo esc_url( $page_url ); ?>#tab-reports" method="post">
            <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
            <input type="hidden" name="cppolls_list_action" value="save_reports" />

            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Global Automatic Email Reports (All Polls)', 'cp-polls' ); ?></h2>
                    <span class="cpp-badge"><?php esc_html_e( 'WP-Cron Temp CSV', 'cp-polls' ); ?></span>
                </div>
                <div class="cpp-card-body">
                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="CP_POLLS_rep_enable"><?php esc_html_e( 'Enable Global Reports', 'cp-polls' ); ?></label>
                            <?php $rep_en = (string) get_option( 'CP_POLLS_rep_enable', 'no' ); ?>
                            <select id="CP_POLLS_rep_enable" name="CP_POLLS_rep_enable">
                                <option value="no"<?php selected( $rep_en !== 'yes' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                                <option value="yes"<?php selected( $rep_en, 'yes' ); ?>><?php esc_html_e( 'Yes', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="CP_POLLS_rep_days"><?php esc_html_e( 'Send Report Every (days)', 'cp-polls' ); ?></label>
                            <input type="number" id="CP_POLLS_rep_days" name="CP_POLLS_rep_days" min="1" max="365" value="<?php echo esc_attr( get_option( 'CP_POLLS_rep_days', '1' ) ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="CP_POLLS_rep_hour"><?php esc_html_e( 'Send After Hour (UTC)', 'cp-polls' ); ?></label>
                            <select id="CP_POLLS_rep_hour" name="CP_POLLS_rep_hour">
                                <?php
                                $hour = absint( get_option( 'CP_POLLS_rep_hour', '0' ) );
                                for ( $k = 0; $k < 24; $k++ ) {
                                    printf( '<option value="%1$d"%2$s>%3$02d:00 UTC</option>', $k, selected( $hour, $k, false ), $k );
                                }
                                ?>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="CP_POLLS_rep_emailformat"><?php esc_html_e( 'Email Format', 'cp-polls' ); ?></label>
                            <?php $rep_fmt = (string) get_option( 'CP_POLLS_rep_emailformat', 'text' ); ?>
                            <select id="CP_POLLS_rep_emailformat" name="CP_POLLS_rep_emailformat">
                                <option value="text"<?php selected( $rep_fmt !== 'html' ); ?>><?php esc_html_e( 'Plain Text (default)', 'cp-polls' ); ?></option>
                                <option value="html"<?php selected( $rep_fmt, 'html' ); ?>><?php esc_html_e( 'HTML', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="CP_POLLS_fp_from_email"><?php esc_html_e( 'From Email Address', 'cp-polls' ); ?></label>
                            <input type="email" id="CP_POLLS_fp_from_email" name="CP_POLLS_fp_from_email" value="<?php echo esc_attr( get_option( 'CP_POLLS_fp_from_email', get_the_author_meta( 'user_email', get_current_user_id() ) ) ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="CP_POLLS_rep_emails"><?php esc_html_e( 'Recipient Emails (comma separated)', 'cp-polls' ); ?></label>
                            <input type="text" id="CP_POLLS_rep_emails" name="CP_POLLS_rep_emails" value="<?php echo esc_attr( get_option( 'CP_POLLS_rep_emails', '' ) ); ?>" />
                        </div>

                        <div class="cpp-form-field is-full">
                            <label for="CP_POLLS_rep_subject"><?php esc_html_e( 'Email Subject', 'cp-polls' ); ?></label>
                            <input type="text" id="CP_POLLS_rep_subject" name="CP_POLLS_rep_subject" value="<?php echo esc_attr( get_option( 'CP_POLLS_rep_subject', 'Submissions report...' ) ); ?>" />
                        </div>

                        <div class="cpp-form-field is-full">
                            <label for="CP_POLLS_rep_message"><?php esc_html_e( 'Email Message (CSV attached securely from temp storage and auto-deleted)', 'cp-polls' ); ?></label>
                            <textarea id="CP_POLLS_rep_message" name="CP_POLLS_rep_message" rows="3"><?php echo esc_textarea( (string) get_option( 'CP_POLLS_rep_message', 'Attached you will find the data from the form submissions.' ) ); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="cpp-card-footer">
                    <span class="cpp-help"><?php esc_html_e( 'Per-poll scheduled reports can also be configured inside each poll\'s Settings.', 'cp-polls' ); ?></span>
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Report Settings', 'cp-polls' ); ?></button>
                </div>
            </div>
        </form>
    </div>

    <!-- TAB 4: TOOLS & CUSTOM CSS -->
    <div class="cpp-tab-panel" data-cpp-panel="tools" hidden>
        <div class="cpp-grid-2">
            <form method="post" action="<?php echo esc_url( $page_url ); ?>#tab-tools">
                <?php wp_nonce_field( 'cfpoll_update_actions_plist', 'rsave' ); ?>
                <input type="hidden" name="cppolls_list_action" value="save_troubleshoot" />

                <div class="cpp-card">
                    <div class="cpp-card-header">
                        <h2><span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Troubleshoot & Database', 'cp-polls' ); ?></h2>
                    </div>
                    <div class="cpp-card-body">
                        <div class="cpp-form-field" style="margin-bottom:14px;">
                            <label for="ccscriptload"><?php esc_html_e( 'Frontend Script Placement', 'cp-polls' ); ?></label>
                            <?php $load_opt = (string) get_option( 'CP_POLLS_LOAD_SCRIPTS', '1' ); ?>
                            <select id="ccscriptload" name="ccscriptload">
                                <option value="1"<?php selected( $load_opt, '1' ); ?>><?php esc_html_e( 'Footer / Deferred (Recommended)', 'cp-polls' ); ?></option>
                                <option value="0"<?php selected( $load_opt, '0' ); ?>><?php esc_html_e( 'Header (Compatibility mode)', 'cp-polls' ); ?></option>
                            </select>
                            <p class="cpp-help"><?php esc_html_e( 'Uses a single bundled static script (fbuilder-public.js) to minimize HTTP requests.', 'cp-polls' ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="cccharsets"><?php esc_html_e( 'Convert Table Collation', 'cp-polls' ); ?></label>
                            <select id="cccharsets" name="cccharsets">
                                <option value=""><?php esc_html_e( 'Keep current collation (Recommended)', 'cp-polls' ); ?></option>
                                <option value="utf8mb4_unicode_ci">utf8mb4_unicode_ci (Full UTF-8 / Emoji)</option>
                                <option value="utf8mb4_general_ci">utf8mb4_general_ci</option>
                                <option value="utf8_general_ci">utf8_general_ci</option>
                            </select>
                        </div>
                    </div>
                    <div class="cpp-card-footer">
                        <span></span>
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Troubleshoot Settings', 'cp-polls' ); ?></button>
                    </div>
                </div>
            </form>

            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'Custom Poll Styles (CSS)', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <p class="cpp-help" style="font-size:13px;margin-bottom:16px;">
                        <?php esc_html_e( 'Customize the appearance of your polls, result bars, and buttons using our syntax-highlighted WordPress CSS editor. Styles are preserved across plugin updates and loaded safely via wp_add_inline_style().', 'cp-polls' ); ?>
                    </p>
                    <a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->menu_parameter . '&edit=1&cal=1&item=css' ) ); ?>">
                        <span class="dashicons dashicons-edit"></span>
                        <?php esc_html_e( 'Open Custom CSS Editor', 'cp-polls' ); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="cpp-footer-links">
        <a href="https://wordpress.org/support/plugin/cp-polls#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support Forum', 'cp-polls' ); ?></a>
        <span>&middot;</span>
        <a href="<?php echo esc_url( $this->plugin_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'cp-polls' ); ?></a>
    </div>
</div>
