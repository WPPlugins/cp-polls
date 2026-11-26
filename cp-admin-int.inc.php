<?php

if ( ! defined( 'ABSPATH' ) || ! is_admin() || ! $this->is_administrator() ) {
    wp_die( esc_html__( 'Direct access not allowed.', 'cp-polls' ), 403 );
}

$nonce         = wp_create_nonce( 'cfpoll_update_actions_post' );
$preview_nonce = wp_create_nonce( 'cppolls_captcha_preview' );
$this->setId( isset( $_GET['cal'] ) ? absint( $_GET['cal'] ) : 0 );

$default_user_email = sanitize_email( get_the_author_meta( 'user_email', get_current_user_id() ) );
if ( ! defined( 'CP_POLLS_DEFAULT_fp_from_email' ) ) {
    define( 'CP_POLLS_DEFAULT_fp_from_email', '' !== $default_user_email ? $default_user_email : sanitize_email( get_option( 'admin_email', '' ) ) );
}
if ( ! defined( 'CP_POLLS_DEFAULT_fp_destination_emails' ) ) {
    define( 'CP_POLLS_DEFAULT_fp_destination_emails', CP_POLLS_DEFAULT_fp_from_email );
}

$back_url        = admin_url( 'options-general.php?page=' . $this->menu_parameter );
$votes_url       = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) . '&list=1' );
$report_url      = admin_url( 'options-general.php?page=' . $this->menu_parameter . '&cal=' . absint( $this->item ) . '&report=1' );
$shortcode       = '[' . $this->shorttag . ' id="' . absint( $this->item ) . '"]';
$captcha_preview = add_query_arg(
    array(
        $this->prefix . '_captcha' => 'captcha',
        'inAdmin'                  => '1',
        '_wpnonce'                 => $preview_nonce,
    ),
    trailingslashit( home_url( '/' ) )
);

$structure_val   = str_replace( array( "\r", "\n" ), '', $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
$global_ip_mode  = (string) $this->get_gdpr_option( 'ip_mode', CP_POLLS_DEFAULT_GDPR_IP_MODE );
$global_cookie_d = max( 1, absint( $this->get_gdpr_option( 'cookie_days', CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) ) );
$global_consent  = ( 'true' === (string) $this->get_gdpr_option( 'consent_enabled', CP_POLLS_DEFAULT_GDPR_CONSENT_ENABLED ) );
$poll_title      = (string) $this->get_option( 'form_name', __( 'Poll Settings', 'cp-polls' ) );
?>
<div class="wrap cppolls-admin">
    <form method="post" action="" name="cpformconf" id="cppolls-settings-form">
        <input name="<?php echo esc_attr( $this->prefix ); ?>_post_options" type="hidden" value="1" />
        <input name="rsave" type="hidden" value="<?php echo esc_attr( $nonce ); ?>" />
        <input name="<?php echo esc_attr( $this->prefix ); ?>_id" type="hidden" value="<?php echo absint( $this->item ); ?>" />
        <input type="hidden" name="form_structure" id="form_structure" value="<?php echo esc_attr( $structure_val ); ?>" />

        <div class="cpp-topbar">
            <div class="cpp-topbar-left">
                <a class="cpp-back-link" href="<?php echo esc_url( $back_url ); ?>">
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    <?php esc_html_e( 'Polls', 'cp-polls' ); ?>
                </a>
                <div>
                    <h1 class="cpp-topbar-title">
                        <?php echo esc_html( $poll_title ); ?>
                        <span class="cpp-version-pill">#<?php echo absint( $this->item ); ?></span>
                    </h1>
                </div>
            </div>
            <div class="cpp-topbar-right">
                <button type="button" class="cpp-copy-shortcode" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Copy poll shortcode', 'cp-polls' ); ?>">
                    <span class="dashicons dashicons-clipboard"></span>
                    <span class="cpp-copy-label"><?php echo esc_html( $shortcode ); ?></span>
                </button>
                <a class="button cpp-icon-label" href="<?php echo esc_url( $votes_url ); ?>"><?php esc_html_e( 'Votes', 'cp-polls' ); ?></a>
                <a class="button" href="<?php echo esc_url( $report_url ); ?>"><?php esc_html_e( 'Reports', 'cp-polls' ); ?></a>
                <button type="submit" name="submit" class="button button-primary">
                    <span class="dashicons dashicons-saved"></span>
                    <?php esc_html_e( 'Save Changes', 'cp-polls' ); ?>
                </button>
            </div>
        </div>

        <?php if ( 'saved' === $this->last_save_status ) : ?>
            <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Poll settings and form structure saved.', 'cp-polls' ); ?></strong></p></div>
        <?php elseif ( 'error' === $this->last_save_status ) : ?>
            <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $this->last_save_error ); ?></strong></p></div>
        <?php endif; ?>

        <div class="cpp-nav-tabs" role="tablist" data-tab-group="poll_edit_<?php echo absint( $this->item ); ?>">
            <button type="button" class="cpp-nav-tab is-active" role="tab" aria-selected="true" data-cpp-tab="builder">
                <span class="dashicons dashicons-layout"></span> <?php esc_html_e( 'Form Builder', 'cp-polls' ); ?>
            </button>
            <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="behavior">
                <span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Behavior & Labels', 'cp-polls' ); ?>
            </button>
            <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="gdpr">
                <span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Privacy & GDPR', 'cp-polls' ); ?>
            </button>
            <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="emails">
                <span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Emails & Reports', 'cp-polls' ); ?>
            </button>
            <button type="button" class="cpp-nav-tab" role="tab" aria-selected="false" data-cpp-tab="captcha">
                <span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Anti-Spam Captcha', 'cp-polls' ); ?>
            </button>
        </div>

        <!-- TAB 1: MODERN VISUAL FORM BUILDER -->
        <div class="cpp-tab-panel is-active" data-cpp-panel="builder">
            <div id="cpp-builder-studio" class="cpp-builder-studio">
                <!-- Left Inspector Sidebar -->
                <div class="cpp-builder-sidebar">
                    <div class="cpp-inspector-tabs" role="tablist">
                        <button type="button" class="cpp-inspector-tab is-active" data-itab="add" aria-selected="true">
                            <span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add', 'cp-polls' ); ?>
                        </button>
                        <button type="button" class="cpp-inspector-tab" data-itab="field" aria-selected="false">
                            <span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Question', 'cp-polls' ); ?>
                        </button>
                        <button type="button" class="cpp-inspector-tab" data-itab="header" aria-selected="false">
                            <span class="dashicons dashicons-heading"></span> <?php esc_html_e( 'Header', 'cp-polls' ); ?>
                        </button>
                    </div>

                    <div class="cpp-inspector-pane is-active" data-ipane="add">
                        <p class="cpp-palette-section-title"><?php esc_html_e( 'Drag onto canvas or click to add', 'cp-polls' ); ?></p>
                        <div id="cpp-palette-active"></div>

                        <div class="cpp-palette-divider">
                            <span class="cpp-palette-section-title" style="margin:0;"><?php esc_html_e( 'Pro Field Types', 'cp-polls' ); ?></span>
                            <a href="https://wordpress.dwbooster.com/forms/cp-polls#download" target="_blank" rel="noopener noreferrer" style="font-size:11px;"><?php esc_html_e( 'Upgrade', 'cp-polls' ); ?> &rarr;</a>
                        </div>
                        <div id="cpp-palette-pro" class="cpp-palette-pro-grid"></div>
                    </div>

                    <div class="cpp-inspector-pane" data-ipane="field" id="cpp-inspector-field"></div>
                    <div class="cpp-inspector-pane" data-ipane="header" id="cpp-inspector-header"></div>
                </div>

                <!-- Right Live Poll Canvas -->
                <div class="cpp-builder-canvas-wrap">
                    <div class="cpp-canvas-topbar">
                        <div class="cpp-canvas-topbar-left">
                            <strong><?php esc_html_e( 'Interactive Poll Preview', 'cp-polls' ); ?></strong>
                            <span id="cpp-builder-field-count" class="cpp-badge is-muted">0 questions</span>
                        </div>
                        <button type="button" id="cpp-quick-add-radio" class="button button-small cpp-icon-label">
                            <span class="dashicons dashicons-plus-alt2"></span>
                            <?php esc_html_e( 'Add Question', 'cp-polls' ); ?>
                        </button>
                    </div>

                    <div class="cpp-canvas-stage">
                        <div id="cpp-canvas-header" class="cpp-canvas-header" title="<?php esc_attr_e( 'Click to edit poll title and description', 'cp-polls' ); ?>"></div>
                        <div id="cpp-canvas-list" class="cpp-canvas-list"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: POLL BEHAVIOR, LABELS & VALIDATION -->
        <div class="cpp-tab-panel" data-cpp-panel="behavior" hidden>
            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Voting & Display Options', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="poll_limit"><?php esc_html_e( 'Limit Votes To', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'poll_limit', CP_POLLS_POLL_LIMIT ); ?>
                            <select id="poll_limit" name="poll_limit">
                                <option value="0"<?php selected( '' === $option || '0' === $option ); ?>><?php esc_html_e( 'One per visitor (using functional cookie)', 'cp-polls' ); ?></option>
                                <option value="1"<?php selected( $option, '1' ); ?>><?php esc_html_e( 'One per IP address (works with GDPR Salted Hash)', 'cp-polls' ); ?></option>
                                <option value="3"<?php selected( $option, '3' ); ?>><?php esc_html_e( 'Both: IP address and Cookie', 'cp-polls' ); ?></option>
                                <option value="2"<?php selected( $option, '2' ); ?>><?php esc_html_e( "Don't limit votes", 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="poll_private_reports"><?php esc_html_e( 'Keep Results Private', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'poll_private_reports', CP_POLLS_POLL_PRIVATE_REPORTS ); ?>
                            <select id="poll_private_reports" name="poll_private_reports">
                                <option value="false"<?php selected( $option !== 'true' ); ?>><?php esc_html_e( 'No — show public results after voting', 'cp-polls' ); ?></option>
                                <option value="true"<?php selected( $option, 'true' ); ?>><?php esc_html_e( 'Yes — show thank you text only', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="poll_see_results"><?php esc_html_e( 'Show "See Results" Link Before Voting', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'poll_see_results', CP_POLLS_POLL_SEE_RESULTS ); ?>
                            <select id="poll_see_results" name="poll_see_results">
                                <option value="true"<?php selected( $option !== 'false' ); ?>><?php esc_html_e( 'Yes', 'cp-polls' ); ?></option>
                                <option value="false"<?php selected( $option, 'false' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_return_page"><?php esc_html_e( 'Redirect URL After Voting (optional)', 'cp-polls' ); ?></label>
                            <input type="url" id="fp_return_page" name="fp_return_page" value="<?php echo esc_attr( $this->get_option( 'fp_return_page', CP_POLLS_DEFAULT_fp_return_page ) ); ?>" placeholder="https://example.com/thank-you" />
                            <p class="cpp-help"><?php esc_html_e( 'Leave empty to display results or thank-you text inline.', 'cp-polls' ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="vs_text_submitbtn"><?php esc_html_e( 'Vote Button Label', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'vs_text_submitbtn', 'Vote' ); ?>
                            <input type="text" id="vs_text_submitbtn" name="vs_text_submitbtn" value="<?php echo esc_attr( '' === $lbl ? 'Submit' : $lbl ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="poll_text_seeres"><?php esc_html_e( '"See Results" Link Text', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'poll_text_seeres', CP_POLLS_POLL_TEXT_SEERES ); ?>
                            <input type="text" id="poll_text_seeres" name="poll_text_seeres" value="<?php echo esc_attr( '' === $lbl ? CP_POLLS_POLL_TEXT_SEERES : $lbl ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="poll_text_private"><?php esc_html_e( 'Private Report Thank-You Text', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'poll_text_private', CP_POLLS_POLL_TEXT_PRIVATE ); ?>
                            <input type="text" id="poll_text_private" name="poll_text_private" value="<?php echo esc_attr( '' === $lbl ? CP_POLLS_POLL_TEXT_PRIVATE : $lbl ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="poll_text_votes"><?php esc_html_e( '"Votes" Counter Label', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'poll_text_votes', CP_POLLS_POLL_TEXT_VOTES ); ?>
                            <input type="text" id="poll_text_votes" name="poll_text_votes" value="<?php echo esc_attr( '' === $lbl ? CP_POLLS_POLL_TEXT_VOTES : $lbl ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="vs_text_previousbtn"><?php esc_html_e( 'Previous Button Label', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'vs_text_previousbtn', 'Previous' ); ?>
                            <input type="text" id="vs_text_previousbtn" name="vs_text_previousbtn" value="<?php echo esc_attr( '' === $lbl ? 'Previous' : $lbl ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="vs_text_nextbtn"><?php esc_html_e( 'Next Button Label', 'cp-polls' ); ?></label>
                            <?php $lbl = (string) $this->get_option( 'vs_text_nextbtn', 'Next' ); ?>
                            <input type="text" id="vs_text_nextbtn" name="vs_text_nextbtn" value="<?php echo esc_attr( '' === $lbl ? 'Next' : $lbl ); ?>" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-yes"></span> <?php esc_html_e( 'Validation Messages', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <input type="hidden" name="vs_use_validation" value="true" />
                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="vs_text_is_required"><?php esc_html_e( 'Required field message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_is_required" name="vs_text_is_required" value="<?php echo esc_attr( $this->get_option( 'vs_text_is_required', CP_POLLS_DEFAULT_vs_text_is_required ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="cv_text_enter_valid_captcha"><?php esc_html_e( 'Invalid captcha message', 'cp-polls' ); ?></label>
                            <input type="text" id="cv_text_enter_valid_captcha" name="cv_text_enter_valid_captcha" value="<?php echo esc_attr( $this->get_option( 'cv_text_enter_valid_captcha', CP_POLLS_DEFAULT_cv_text_enter_valid_captcha ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_is_email"><?php esc_html_e( 'Invalid email message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_is_email" name="vs_text_is_email" value="<?php echo esc_attr( $this->get_option( 'vs_text_is_email', CP_POLLS_DEFAULT_vs_text_is_email ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_number"><?php esc_html_e( 'Invalid number message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_number" name="vs_text_number" value="<?php echo esc_attr( $this->get_option( 'vs_text_number', CP_POLLS_DEFAULT_vs_text_number ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_digits"><?php esc_html_e( 'Only digits message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_digits" name="vs_text_digits" value="<?php echo esc_attr( $this->get_option( 'vs_text_digits', CP_POLLS_DEFAULT_vs_text_digits ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_datemmddyyyy"><?php esc_html_e( 'Date (mm/dd/yyyy) message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_datemmddyyyy" name="vs_text_datemmddyyyy" value="<?php echo esc_attr( $this->get_option( 'vs_text_datemmddyyyy', CP_POLLS_DEFAULT_vs_text_datemmddyyyy ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_dateddmmyyyy"><?php esc_html_e( 'Date (dd/mm/yyyy) message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_dateddmmyyyy" name="vs_text_dateddmmyyyy" value="<?php echo esc_attr( $this->get_option( 'vs_text_dateddmmyyyy', CP_POLLS_DEFAULT_vs_text_dateddmmyyyy ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_max"><?php esc_html_e( 'Maximum value message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_max" name="vs_text_max" value="<?php echo esc_attr( $this->get_option( 'vs_text_max', CP_POLLS_DEFAULT_vs_text_max ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="vs_text_min"><?php esc_html_e( 'Minimum value message', 'cp-polls' ); ?></label>
                            <input type="text" id="vs_text_min" name="vs_text_min" value="<?php echo esc_attr( $this->get_option( 'vs_text_min', CP_POLLS_DEFAULT_vs_text_min ) ); ?>" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: PER-POLL PRIVACY & GDPR -->
        <div class="cpp-tab-panel" data-cpp-panel="gdpr" hidden>
            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Per-Poll Privacy & GDPR Overrides', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <p class="cpp-help" style="margin-bottom:16px;">
                        <?php esc_html_e( 'Keep settings on "Inherit global setting" to manage privacy centrally from the Polls dashboard, or customize this specific poll below.', 'cp-polls' ); ?>
                    </p>
                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="gdpr_ip_mode"><?php esc_html_e( 'IP Address Handling', 'cp-polls' ); ?></label>
                            <?php $ip_opt = (string) $this->get_option( 'gdpr_ip_mode', 'inherit' ); ?>
                            <select id="gdpr_ip_mode" name="gdpr_ip_mode">
                                <option value="inherit"<?php selected( '' === $ip_opt || 'inherit' === $ip_opt ); ?>>
                                    <?php echo esc_html( sprintf( __( 'Inherit global setting (%s)', 'cp-polls' ), $global_ip_mode ) ); ?>
                                </option>
                                <option value="hash"<?php selected( $ip_opt, 'hash' ); ?>><?php esc_html_e( 'Salted hash — GDPR-friendly vote limiting', 'cp-polls' ); ?></option>
                                <option value="none"<?php selected( $ip_opt, 'none' ); ?>><?php esc_html_e( 'Do not store IP addresses', 'cp-polls' ); ?></option>
                                <option value="anonymize"<?php selected( $ip_opt, 'anonymize' ); ?>><?php esc_html_e( 'Anonymize / truncate IP address', 'cp-polls' ); ?></option>
                                <option value="full"<?php selected( $ip_opt, 'full' ); ?>><?php esc_html_e( 'Store full IP address', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_cookie_days"><?php esc_html_e( 'Vote-Limit Cookie Lifetime (days)', 'cp-polls' ); ?></label>
                            <?php $cdays = intval( $this->get_option( 'gdpr_cookie_days', -1 ) ); ?>
                            <input type="number" id="gdpr_cookie_days" name="gdpr_cookie_days" min="-1" max="3650" value="<?php echo esc_attr( $cdays ); ?>" />
                            <p class="cpp-help"><?php echo esc_html( sprintf( __( 'Enter -1 to inherit global setting (%d days).', 'cp-polls' ), $global_cookie_d ) ); ?></p>
                        </div>

                        <div class="cpp-form-field">
                            <label for="gdpr_consent_enabled"><?php esc_html_e( 'Require GDPR Consent Checkbox', 'cp-polls' ); ?></label>
                            <?php $cons_opt = (string) $this->get_option( 'gdpr_consent_enabled', 'inherit' ); ?>
                            <select id="gdpr_consent_enabled" name="gdpr_consent_enabled">
                                <option value="inherit"<?php selected( '' === $cons_opt || 'inherit' === $cons_opt ); ?>>
                                    <?php echo esc_html( sprintf( __( 'Inherit global setting (%s)', 'cp-polls' ), $global_consent ? __( 'Enabled', 'cp-polls' ) : __( 'Disabled', 'cp-polls' ) ) ); ?>
                                </option>
                                <option value="true"<?php selected( $cons_opt, 'true' ); ?>><?php esc_html_e( 'Yes — show required consent checkbox', 'cp-polls' ); ?></option>
                                <option value="false"<?php selected( $cons_opt, 'false' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field is-full">
                            <label for="gdpr_consent_text"><?php esc_html_e( 'Custom Consent Checkbox Text (optional)', 'cp-polls' ); ?></label>
                            <textarea id="gdpr_consent_text" name="gdpr_consent_text" rows="2" placeholder="<?php esc_attr_e( 'Leave empty to use the global consent text', 'cp-polls' ); ?>"><?php echo esc_textarea( (string) $this->get_option( 'gdpr_consent_text', '' ) ); ?></textarea>
                            <p class="cpp-help"><?php esc_html_e( 'Use {privacy_policy} to automatically insert a link to your WordPress Privacy Policy page.', 'cp-polls' ); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: EMAIL NOTIFICATIONS & SCHEDULED REPORTS -->
        <div class="cpp-tab-panel" data-cpp-panel="emails" hidden>
            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Admin Vote Notification Email', 'cp-polls' ); ?></h2>
                </div>
                <div class="cpp-card-body">
                    <div class="cpp-form-grid">
                        <div class="cpp-form-field">
                            <label for="fp_emailfrommethod"><?php esc_html_e( 'Send Email "From"', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'fp_emailfrommethod', 'fixed' ); ?>
                            <select id="fp_emailfrommethod" name="fp_emailfrommethod">
                                <option value="fixed"<?php selected( $option !== 'customer' ); ?>><?php esc_html_e( 'Fixed address below (Recommended)', 'cp-polls' ); ?></option>
                                <option value="customer"<?php selected( $option, 'customer' ); ?>><?php esc_html_e( 'Voter email address (if available)', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_from_email"><?php esc_html_e( 'From Email Address', 'cp-polls' ); ?></label>
                            <input type="email" id="fp_from_email" name="fp_from_email" value="<?php echo esc_attr( $this->get_option( 'fp_from_email', CP_POLLS_DEFAULT_fp_from_email ) ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_destination_emails"><?php esc_html_e( 'Destination Emails (comma separated; blank disables)', 'cp-polls' ); ?></label>
                            <input type="text" id="fp_destination_emails" name="fp_destination_emails" value="<?php echo esc_attr( $this->get_option( 'fp_destination_emails', CP_POLLS_DEFAULT_fp_destination_emails ) ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_inc_additional_info"><?php esc_html_e( 'Include Additional Metadata?', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'fp_inc_additional_info', CP_POLLS_DEFAULT_fp_inc_additional_info ); ?>
                            <select id="fp_inc_additional_info" name="fp_inc_additional_info">
                                <option value="false"<?php selected( $option !== 'true' ); ?>><?php esc_html_e( 'No (Recommended for GDPR)', 'cp-polls' ); ?></option>
                                <option value="true"<?php selected( $option, 'true' ); ?>><?php esc_html_e( 'Yes (server time + IP if allowed)', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_subject"><?php esc_html_e( 'Email Subject', 'cp-polls' ); ?></label>
                            <input type="text" id="fp_subject" name="fp_subject" value="<?php echo esc_attr( $this->get_option( 'fp_subject', CP_POLLS_DEFAULT_fp_subject ) ); ?>" />
                        </div>

                        <div class="cpp-form-field">
                            <label for="fp_emailformat"><?php esc_html_e( 'Email Format', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'fp_emailformat', CP_POLLS_DEFAULT_email_format ); ?>
                            <select id="fp_emailformat" name="fp_emailformat">
                                <option value="text"<?php selected( $option !== 'html' ); ?>><?php esc_html_e( 'Plain Text (default)', 'cp-polls' ); ?></option>
                                <option value="html"<?php selected( $option, 'html' ); ?>><?php esc_html_e( 'HTML', 'cp-polls' ); ?></option>
                            </select>
                        </div>

                        <div class="cpp-form-field is-full">
                            <label for="fp_message"><?php esc_html_e( 'Message Body (supports <%INFO%> and field tags)', 'cp-polls' ); ?></label>
                            <textarea id="fp_message" name="fp_message" rows="5"><?php echo esc_textarea( (string) $this->get_option( 'fp_message', CP_POLLS_DEFAULT_fp_message ) ); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cpp-grid-2">
                <div class="cpp-card">
                    <div class="cpp-card-header">
                        <h2><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'Confirmation Copy to Voter', 'cp-polls' ); ?></h2>
                    </div>
                    <div class="cpp-card-body">
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="cu_enable_copy_to_user"><?php esc_html_e( 'Send Confirmation Email?', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'cu_enable_copy_to_user', CP_POLLS_DEFAULT_cu_enable_copy_to_user ); ?>
                            <select id="cu_enable_copy_to_user" name="cu_enable_copy_to_user">
                                <option value="false"<?php selected( $option !== 'true' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                                <option value="true"<?php selected( $option, 'true' ); ?>><?php esc_html_e( 'Yes', 'cp-polls' ); ?></option>
                            </select>
                        </div>
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="cu_user_email_field"><?php esc_html_e( 'Email Field on Poll', 'cp-polls' ); ?></label>
                            <select id="cu_user_email_field" name="cu_user_email_field" def="<?php echo esc_attr( $this->get_option( 'cu_user_email_field', CP_POLLS_DEFAULT_cu_user_email_field ) ); ?>"></select>
                        </div>
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="cu_subject"><?php esc_html_e( 'Subject', 'cp-polls' ); ?></label>
                            <input type="text" id="cu_subject" name="cu_subject" value="<?php echo esc_attr( $this->get_option( 'cu_subject', CP_POLLS_DEFAULT_cu_subject ) ); ?>" />
                        </div>
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="cu_emailformat"><?php esc_html_e( 'Format', 'cp-polls' ); ?></label>
                            <?php $option = (string) $this->get_option( 'cu_emailformat', CP_POLLS_DEFAULT_email_format ); ?>
                            <select id="cu_emailformat" name="cu_emailformat">
                                <option value="text"<?php selected( $option !== 'html' ); ?>><?php esc_html_e( 'Plain Text', 'cp-polls' ); ?></option>
                                <option value="html"<?php selected( $option, 'html' ); ?>><?php esc_html_e( 'HTML', 'cp-polls' ); ?></option>
                            </select>
                        </div>
                        <div class="cpp-form-field">
                            <label for="cu_message"><?php esc_html_e( 'Message', 'cp-polls' ); ?></label>
                            <textarea id="cu_message" name="cu_message" rows="4"><?php echo esc_textarea( (string) $this->get_option( 'cu_message', CP_POLLS_DEFAULT_cu_message ) ); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="cpp-card">
                    <div class="cpp-card-header">
                        <h2><span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Per-Poll Scheduled CSV Reports', 'cp-polls' ); ?></h2>
                    </div>
                    <div class="cpp-card-body">
                        <div class="cpp-form-grid" style="margin-bottom:12px;">
                            <div class="cpp-form-field">
                                <label for="rep_enable"><?php esc_html_e( 'Enable Reports?', 'cp-polls' ); ?></label>
                                <?php $option = (string) $this->get_option( 'rep_enable', 'no' ); ?>
                                <select id="rep_enable" name="rep_enable">
                                    <option value="no"<?php selected( $option !== 'yes' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                                    <option value="yes"<?php selected( $option, 'yes' ); ?>><?php esc_html_e( 'Yes', 'cp-polls' ); ?></option>
                                </select>
                            </div>
                            <div class="cpp-form-field">
                                <label for="rep_days"><?php esc_html_e( 'Every (days)', 'cp-polls' ); ?></label>
                                <input type="number" id="rep_days" name="rep_days" min="1" max="365" value="<?php echo esc_attr( $this->get_option( 'rep_days', '1' ) ); ?>" />
                            </div>
                        </div>
                        <div class="cpp-form-grid" style="margin-bottom:12px;">
                            <div class="cpp-form-field">
                                <label for="rep_hour"><?php esc_html_e( 'After Hour (UTC)', 'cp-polls' ); ?></label>
                                <select id="rep_hour" name="rep_hour">
                                    <?php
                                    $hour = absint( $this->get_option( 'rep_hour', '0' ) );
                                    for ( $k = 0; $k < 24; $k++ ) {
                                        printf( '<option value="%1$d"%2$s>%3$02d:00 UTC</option>', $k, selected( $hour, $k, false ), $k );
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="cpp-form-field">
                                <label for="rep_emailformat"><?php esc_html_e( 'Format', 'cp-polls' ); ?></label>
                                <?php $option = (string) $this->get_option( 'rep_emailformat', 'text' ); ?>
                                <select id="rep_emailformat" name="rep_emailformat">
                                    <option value="text"<?php selected( $option !== 'html' ); ?>><?php esc_html_e( 'Plain Text', 'cp-polls' ); ?></option>
                                    <option value="html"<?php selected( $option, 'html' ); ?>><?php esc_html_e( 'HTML', 'cp-polls' ); ?></option>
                                </select>
                            </div>
                        </div>
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="rep_emails"><?php esc_html_e( 'Recipient Emails (comma separated)', 'cp-polls' ); ?></label>
                            <input type="text" id="rep_emails" name="rep_emails" value="<?php echo esc_attr( $this->get_option( 'rep_emails', '' ) ); ?>" />
                        </div>
                        <div class="cpp-form-field" style="margin-bottom:12px;">
                            <label for="rep_subject"><?php esc_html_e( 'Subject', 'cp-polls' ); ?></label>
                            <input type="text" id="rep_subject" name="rep_subject" value="<?php echo esc_attr( $this->get_option( 'rep_subject', 'Submissions report...' ) ); ?>" />
                        </div>
                        <div class="cpp-form-field">
                            <label for="rep_message"><?php esc_html_e( 'Message', 'cp-polls' ); ?></label>
                            <textarea id="rep_message" name="rep_message" rows="3"><?php echo esc_textarea( (string) $this->get_option( 'rep_message', 'Attached you will find the data from the form submissions.' ) ); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: ANTI-SPAM CAPTCHA -->
        <div class="cpp-tab-panel" data-cpp-panel="captcha" hidden>
            <div class="cpp-card">
                <div class="cpp-card-header">
                    <h2><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Stateless Anti-Spam Captcha', 'cp-polls' ); ?></h2>
                    <span class="cpp-badge is-success"><?php esc_html_e( 'Zero Cookies / Zero PHP Sessions', 'cp-polls' ); ?></span>
                </div>
                <div class="cpp-card-body">
                    <div class="cpp-grid-2">
                        <div class="cpp-form-grid">
                            <div class="cpp-form-field is-full">
                                <label for="cv_enable_captcha"><?php esc_html_e( 'Enable Captcha Verification', 'cp-polls' ); ?></label>
                                <?php $option = (string) $this->get_option( 'cv_enable_captcha', CP_POLLS_DEFAULT_cv_enable_captcha ); ?>
                                <select id="cv_enable_captcha" name="cv_enable_captcha">
                                    <option value="false"<?php selected( $option !== 'true' ); ?>><?php esc_html_e( 'No', 'cp-polls' ); ?></option>
                                    <option value="true"<?php selected( $option, 'true' ); ?>><?php esc_html_e( 'Yes', 'cp-polls' ); ?></option>
                                </select>
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_width"><?php esc_html_e( 'Width (px)', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_width" name="cv_width" min="60" max="500" value="<?php echo esc_attr( $this->get_option( 'cv_width', CP_POLLS_DEFAULT_cv_width ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_height"><?php esc_html_e( 'Height (px)', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_height" name="cv_height" min="30" max="200" value="<?php echo esc_attr( $this->get_option( 'cv_height', CP_POLLS_DEFAULT_cv_height ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_chars"><?php esc_html_e( 'Characters', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_chars" name="cv_chars" min="3" max="10" value="<?php echo esc_attr( $this->get_option( 'cv_chars', CP_POLLS_DEFAULT_cv_chars ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_font"><?php esc_html_e( 'Font', 'cp-polls' ); ?></label>
                                <?php $cur_font = (string) $this->get_option( 'cv_font', CP_POLLS_DEFAULT_cv_font ); ?>
                                <select id="cv_font" name="cv_font">
                                    <option value="font-1.ttf"<?php selected( $cur_font, 'font-1.ttf' ); ?>>Font 1</option>
                                    <option value="font-2.ttf"<?php selected( $cur_font, 'font-2.ttf' ); ?>>Font 2</option>
                                    <option value="font-3.ttf"<?php selected( $cur_font, 'font-3.ttf' ); ?>>Font 3</option>
                                    <option value="font-4.ttf"<?php selected( $cur_font, 'font-4.ttf' ); ?>>Font 4</option>
                                </select>
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_min_font_size"><?php esc_html_e( 'Min Font Size', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_min_font_size" name="cv_min_font_size" min="10" max="80" value="<?php echo esc_attr( $this->get_option( 'cv_min_font_size', CP_POLLS_DEFAULT_cv_min_font_size ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_max_font_size"><?php esc_html_e( 'Max Font Size', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_max_font_size" name="cv_max_font_size" min="10" max="80" value="<?php echo esc_attr( $this->get_option( 'cv_max_font_size', CP_POLLS_DEFAULT_cv_max_font_size ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_noise"><?php esc_html_e( 'Noise Lines', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_noise" name="cv_noise" min="0" max="1000" value="<?php echo esc_attr( $this->get_option( 'cv_noise', CP_POLLS_DEFAULT_cv_noise ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_noise_length"><?php esc_html_e( 'Noise Length', 'cp-polls' ); ?></label>
                                <input type="number" id="cv_noise_length" name="cv_noise_length" min="1" max="30" value="<?php echo esc_attr( $this->get_option( 'cv_noise_length', CP_POLLS_DEFAULT_cv_noise_length ) ); ?>" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_background"><?php esc_html_e( 'Background Color', 'cp-polls' ); ?></label>
                                <input type="color" id="cv_background" name="cv_background" value="#<?php echo esc_attr( ltrim( (string) $this->get_option( 'cv_background', CP_POLLS_DEFAULT_cv_background ), '#' ) ); ?>" style="height:36px;padding:2px;" />
                            </div>
                            <div class="cpp-form-field">
                                <label for="cv_border"><?php esc_html_e( 'Border Color', 'cp-polls' ); ?></label>
                                <input type="color" id="cv_border" name="cv_border" value="#<?php echo esc_attr( ltrim( (string) $this->get_option( 'cv_border', CP_POLLS_DEFAULT_cv_border ), '#' ) ); ?>" style="height:36px;padding:2px;" />
                            </div>
                        </div>

                        <div class="cpp-captcha-preview-box">
                            <span class="cpp-palette-section-title" style="margin:0;"><?php esc_html_e( 'Live Preview', 'cp-polls' ); ?></span>
                            <img src="<?php echo esc_url( $captcha_preview ); ?>" id="captchaimg" alt="<?php esc_attr_e( 'Security code preview', 'cp-polls' ); ?>" />
                            <button type="button" id="cpp-refresh-captcha" class="button button-small cpp-icon-label">
                                <span class="dashicons dashicons-update"></span>
                                <?php esc_html_e( 'Regenerate Preview', 'cp-polls' ); ?>
                            </button>
                            <p class="cpp-help" style="text-align:center;">
                                <?php esc_html_e( 'Backed by short-lived WordPress transients and cryptographically secure random_int(). Compatible with full-page caching and GDPR.', 'cp-polls' ); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="cpp-card" style="margin-top:16px;">
            <div class="cpp-card-footer">
                <span class="cpp-help">
                    <?php esc_html_e( 'Embed via Gutenberg block "CP Polls" or shortcode:', 'cp-polls' ); ?>
                    <code><?php echo esc_html( $shortcode ); ?></code>
                </span>
                <button type="submit" name="submit" id="submit" class="button button-primary button-large">
                    <?php esc_html_e( 'Save All Changes', 'cp-polls' ); ?>
                </button>
            </div>
        </div>
    </form>
</div>
