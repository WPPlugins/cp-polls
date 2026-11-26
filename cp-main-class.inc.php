<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CP_Polls extends CP_POLLS_BaseClass {

    private $menu_parameter = 'CP_Polls';
    private $prefix         = 'CP_Polls';
    private $plugin_name    = 'CP Polls';
    private $plugin_URL     = 'https://wordpress.dwbooster.com/forms/cp-polls';
    protected $table_items  = 'cppolls_forms';
    public $table_messages  = 'cppolls_messages';
    private $print_counter  = 1;
    private $custom_css_enqueued = false;
    public $last_save_status = '';
    public $last_save_error  = '';

    public $shorttag = 'CP_POLLS';

    /**
     * Install or upgrade plugin database tables using dbDelta().
     */
    public function _install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $messages_table  = $wpdb->prefix . $this->table_messages;
        $items_table     = $wpdb->prefix . $this->table_items;

        $sql_messages = "CREATE TABLE {$messages_table} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            formid int(11) NOT NULL,
            time datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ipaddr varchar(250) NOT NULL DEFAULT '',
            notifyto varchar(250) NOT NULL DEFAULT '',
            data mediumtext,
            posted_data mediumtext,
            PRIMARY KEY  (id),
            KEY formid_time (formid, time),
            KEY notifyto (notifyto(191)),
            KEY formid_ipaddr (formid, ipaddr(191))
        ) {$charset_collate};";
        dbDelta( $sql_messages );

        $sql_items = "CREATE TABLE {$items_table} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            form_name varchar(250) NOT NULL DEFAULT '',
            form_structure mediumtext,
            poll_limit varchar(10) NOT NULL DEFAULT '',
            poll_private_reports varchar(10) NOT NULL DEFAULT '',
            poll_see_results varchar(10) NOT NULL DEFAULT '',
            poll_text_seeres varchar(250) NOT NULL DEFAULT '',
            poll_text_private varchar(250) NOT NULL DEFAULT '',
            poll_text_votes varchar(250) NOT NULL DEFAULT '',
            fp_from_email varchar(250) NOT NULL DEFAULT '',
            fp_destination_emails text,
            fp_subject varchar(250) NOT NULL DEFAULT '',
            fp_inc_additional_info varchar(10) NOT NULL DEFAULT '',
            fp_return_page varchar(250) NOT NULL DEFAULT '',
            fp_message text,
            fp_emailformat varchar(10) NOT NULL DEFAULT '',
            cu_enable_copy_to_user varchar(10) NOT NULL DEFAULT '',
            cu_user_email_field varchar(250) NOT NULL DEFAULT '',
            cu_subject varchar(250) NOT NULL DEFAULT '',
            cu_message text,
            cu_emailformat varchar(10) NOT NULL DEFAULT '',
            fp_emailfrommethod varchar(10) NOT NULL DEFAULT '',
            vs_use_validation varchar(10) NOT NULL DEFAULT '',
            vs_text_is_required varchar(250) NOT NULL DEFAULT '',
            vs_text_is_email varchar(250) NOT NULL DEFAULT '',
            vs_text_datemmddyyyy varchar(250) NOT NULL DEFAULT '',
            vs_text_dateddmmyyyy varchar(250) NOT NULL DEFAULT '',
            vs_text_number varchar(250) NOT NULL DEFAULT '',
            vs_text_digits varchar(250) NOT NULL DEFAULT '',
            vs_text_max varchar(250) NOT NULL DEFAULT '',
            vs_text_min varchar(250) NOT NULL DEFAULT '',
            vs_text_submitbtn varchar(250) NOT NULL DEFAULT '',
            vs_text_previousbtn varchar(250) NOT NULL DEFAULT '',
            vs_text_nextbtn varchar(250) NOT NULL DEFAULT '',
            rep_enable varchar(10) NOT NULL DEFAULT '',
            rep_days varchar(10) NOT NULL DEFAULT '',
            rep_hour varchar(10) NOT NULL DEFAULT '',
            rep_emails text,
            rep_subject text,
            rep_emailformat varchar(10) NOT NULL DEFAULT '',
            rep_message text,
            cv_enable_captcha varchar(10) NOT NULL DEFAULT '',
            cv_width varchar(20) NOT NULL DEFAULT '',
            cv_height varchar(20) NOT NULL DEFAULT '',
            cv_chars varchar(20) NOT NULL DEFAULT '',
            cv_font varchar(20) NOT NULL DEFAULT '',
            cv_min_font_size varchar(20) NOT NULL DEFAULT '',
            cv_max_font_size varchar(20) NOT NULL DEFAULT '',
            cv_noise varchar(20) NOT NULL DEFAULT '',
            cv_noise_length varchar(20) NOT NULL DEFAULT '',
            cv_background varchar(20) NOT NULL DEFAULT '',
            cv_border varchar(20) NOT NULL DEFAULT '',
            cv_text_enter_valid_captcha varchar(250) NOT NULL DEFAULT '',
            gdpr_ip_mode varchar(20) NOT NULL DEFAULT 'inherit',
            gdpr_cookie_days int(11) NOT NULL DEFAULT -1,
            gdpr_consent_enabled varchar(10) NOT NULL DEFAULT 'inherit',
            gdpr_consent_text text,
            PRIMARY KEY  (id)
        ) {$charset_collate};";
        dbDelta( $sql_items );

        // Insert initial sample polls only when the table is empty.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM `{$items_table}`" );
        if ( 0 === $count ) {
            $admin_email = sanitize_email( get_option( 'admin_email', '' ) );
            $user_email  = sanitize_email( get_the_author_meta( 'user_email', get_current_user_id() ) );
            $default_mail = '' !== $user_email ? $user_email : $admin_email;

            if ( ! defined( 'CP_POLLS_DEFAULT_fp_from_email' ) ) {
                define( 'CP_POLLS_DEFAULT_fp_from_email', $default_mail );
            }
            if ( ! defined( 'CP_POLLS_DEFAULT_fp_destination_emails' ) ) {
                define( 'CP_POLLS_DEFAULT_fp_destination_emails', $default_mail );
            }

            $base_row = array(
                'poll_limit'                  => CP_POLLS_POLL_LIMIT,
                'poll_private_reports'        => CP_POLLS_POLL_PRIVATE_REPORTS,
                'poll_see_results'            => CP_POLLS_POLL_SEE_RESULTS,
                'poll_text_seeres'            => CP_POLLS_POLL_TEXT_SEERES,
                'poll_text_private'           => CP_POLLS_POLL_TEXT_PRIVATE,
                'poll_text_votes'             => CP_POLLS_POLL_TEXT_VOTES,
                'fp_from_email'               => CP_POLLS_DEFAULT_fp_from_email,
                'fp_destination_emails'       => CP_POLLS_DEFAULT_fp_destination_emails,
                'fp_subject'                  => CP_POLLS_DEFAULT_fp_subject,
                'fp_inc_additional_info'      => CP_POLLS_DEFAULT_fp_inc_additional_info,
                'fp_return_page'              => CP_POLLS_DEFAULT_fp_return_page,
                'fp_message'                  => CP_POLLS_DEFAULT_fp_message,
                'fp_emailformat'              => CP_POLLS_DEFAULT_email_format,
                'cu_enable_copy_to_user'      => CP_POLLS_DEFAULT_cu_enable_copy_to_user,
                'cu_user_email_field'         => CP_POLLS_DEFAULT_cu_user_email_field,
                'cu_subject'                  => CP_POLLS_DEFAULT_cu_subject,
                'cu_message'                  => CP_POLLS_DEFAULT_cu_message,
                'cu_emailformat'              => CP_POLLS_DEFAULT_email_format,
                'fp_emailfrommethod'          => 'fixed',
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
            );

            $wpdb->insert(
                $items_table,
                array_merge(
                    $base_row,
                    array(
                        'id'             => 1,
                        'form_name'      => 'Simple Poll',
                        'form_structure' => CP_POLLS_DEFAULT_form_structure,
                    )
                )
            );

            $wpdb->insert(
                $items_table,
                array_merge(
                    $base_row,
                    array(
                        'id'             => 2,
                        'form_name'      => 'Multi-Field Poll',
                        'form_structure' => CP_POLLS_DEFAULT_form_structure2,
                    )
                )
            );
        }

        update_option( 'CP_POLLS_DB_VERSION', CP_POLLS_DB_VERSION );
        $this->ensure_cron_scheduled();
    }

    /**
     * Run version-gated schema upgrades automatically when plugin files are updated.
     */
    public function maybe_upgrade_db() {
        $installed_ver = get_option( 'CP_POLLS_DB_VERSION', '0' );
        if ( version_compare( (string) $installed_ver, CP_POLLS_DB_VERSION, '<' ) ) {
            $this->_install();
        }
    }

    /**
     * Ensure WP-Cron schedules exist for reports and GDPR data retention.
     */
    public function ensure_cron_scheduled() {
        if ( ! wp_next_scheduled( 'cppolls_scheduled_reports' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'cppolls_scheduled_reports' );
        }
        if ( ! wp_next_scheduled( 'cppolls_gdpr_retention_cleanup' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cppolls_gdpr_retention_cleanup' );
        }
    }

    /**
     * Shortcode handler for placing polls into content.
     *
     * @param array|string $atts Shortcode attributes.
     * @return string
     */
    public function filter_content( $atts ) {
        $atts = shortcode_atts(
            array(
                'id'      => '',
                'results' => '',
            ),
            is_array( $atts ) ? $atts : array(),
            $this->shorttag
        );

        if ( '' !== $atts['id'] ) {
            $this->setId( $atts['id'] );
        }

        ob_start();
        $this->insert_public_item( $atts['results'] );
        return (string) ob_get_clean();
    }

    /**
     * Render public poll form and enqueue required assets safely.
     *
     * @param string $results Whether to show results immediately ('1').
     */
    /**
     * Render public poll form and enqueue the single bundled static frontend script.
     *
     * @param string $results Whether to show results immediately ('1').
     */
    public function insert_public_item( $results ) {
        $previous_label = (string) $this->get_option( 'vs_text_previousbtn', 'Previous' );
        $previous_label = '' === $previous_label ? 'Previous' : $previous_label;
        $next_label     = (string) $this->get_option( 'vs_text_nextbtn', 'Next' );
        $next_label     = '' === $next_label ? 'Next' : $next_label;
        $in_footer      = (bool) CP_POLLS_DEFER_SCRIPTS_LOADING;

        $validate_handle = $this->prefix . '_validate_script';
        $public_bundle   = $this->prefix . '_public_bundle';

        wp_enqueue_script(
            $validate_handle,
            plugins_url( '/js/jquery.validate.js', __FILE__ ),
            array( 'jquery' ),
            CP_POLLS_VERSION,
            $in_footer
        );

        wp_enqueue_script(
            $public_bundle,
            plugins_url( '/js/fbuilder-public.js', __FILE__ ),
            array( 'jquery', 'jquery-ui-tooltip', $validate_handle ),
            CP_POLLS_VERSION,
            $in_footer
        );

        wp_enqueue_style( 'cppolls-stylepublic', plugins_url( 'css/stylepublic.css', __FILE__ ), array(), CP_POLLS_VERSION );

        if ( ! $this->custom_css_enqueued ) {
            $custom_styles = $this->get_custom_css();
            if ( '' !== $custom_styles ) {
                wp_add_inline_style( 'cppolls-stylepublic', $custom_styles );
            }
            $this->custom_css_enqueued = true;
        }

        $counter_suffix  = '_' . $this->print_counter;
        $captcha_enabled = ( 'false' !== $this->get_option( 'cv_enable_captcha', CP_POLLS_DEFAULT_cv_enable_captcha ) );
        $captcha_token   = $captcha_enabled ? wp_generate_password( 32, false, false ) : '';
        $return_page     = esc_url_raw( trim( (string) $this->get_option( 'fp_return_page', CP_POLLS_DEFAULT_fp_return_page ) ) );
        $endpoint_url    = trailingslashit( home_url( '/' ) );
        $consent_enabled = $this->get_effective_consent_enabled();
        $alreadyvoted    = $this->has_already_voted() || ( isset( $results ) && '1' === (string) $results );

        $instance_config = array(
            'identifier'      => $counter_suffix,
            'prefix'          => $this->prefix,
            'pollId'          => absint( $this->item ),
            'endpointUrl'     => $endpoint_url,
            'returnPage'      => $return_page,
            'captchaEnabled'  => $captcha_enabled,
            'consentEnabled'  => $consent_enabled,
            'consentError'    => __( 'Please accept the privacy consent before voting.', 'cp-polls' ),
            'networkError'    => __( 'Error submitting vote. Please try again.', 'cp-polls' ),
            'autoloadResults' => $alreadyvoted,
            'messages'        => array(
                'required'     => (string) $this->get_option( 'vs_text_is_required', CP_POLLS_DEFAULT_vs_text_is_required ),
                'email'        => (string) $this->get_option( 'vs_text_is_email', CP_POLLS_DEFAULT_vs_text_is_email ),
                'datemmddyyyy' => (string) $this->get_option( 'vs_text_datemmddyyyy', CP_POLLS_DEFAULT_vs_text_datemmddyyyy ),
                'dateddmmyyyy' => (string) $this->get_option( 'vs_text_dateddmmyyyy', CP_POLLS_DEFAULT_vs_text_dateddmmyyyy ),
                'number'       => (string) $this->get_option( 'vs_text_number', CP_POLLS_DEFAULT_vs_text_number ),
                'digits'       => (string) $this->get_option( 'vs_text_digits', CP_POLLS_DEFAULT_vs_text_digits ),
                'max'          => (string) $this->get_option( 'vs_text_max', CP_POLLS_DEFAULT_vs_text_max ),
                'min'          => (string) $this->get_option( 'vs_text_min', CP_POLLS_DEFAULT_vs_text_min ),
                'previous'     => $previous_label,
                'next'         => $next_label,
            ),
        );

        wp_add_inline_script(
            $public_bundle,
            'window.CP_Polls_Instances = window.CP_Polls_Instances || []; window.CP_Polls_Instances.push(' . wp_json_encode( $instance_config ) . ');',
            'before'
        );

        $button_label = (string) $this->get_option( 'vs_text_submitbtn', 'Submit' );
        $button_label = '' === $button_label ? 'Submit' : $button_label;

        if ( ! defined( 'CP_AUTH_INCLUDE' ) ) {
            define( 'CP_AUTH_INCLUDE', true );
        }
        include dirname( __FILE__ ) . '/cp-public-int.inc.php';

        $this->print_counter++;
    }

    /* Code for the admin area */

    public function plugin_page_links( $links ) {
        $support_link  = '<a href="https://wordpress.org/support/plugin/cp-polls#new-post">' . esc_html__( 'Support', 'cp-polls' ) . '</a>';
        $settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . $this->menu_parameter ) ) . '">' . esc_html__( 'Settings', 'cp-polls' ) . '</a>';
        $help_link     = '<a href="' . esc_url( $this->plugin_URL ) . '">' . esc_html__( 'Help', 'cp-polls' ) . '</a>';
        array_unshift( $links, $help_link, $settings_link, $support_link );
        return $links;
    }

    public function admin_menu() {
        $cap = $this->get_admin_capability();
        add_options_page( $this->plugin_name . ' Options', $this->plugin_name, $cap, $this->menu_parameter, array( $this, 'settings_page' ) );
        add_menu_page( $this->plugin_name . ' Options', $this->plugin_name, $cap, $this->menu_parameter, array( $this, 'settings_page' ) );
        add_submenu_page( $this->menu_parameter, __( 'Upgrade', 'cp-polls' ), __( 'Upgrade', 'cp-polls' ), $cap, $this->menu_parameter . '_upgrade', array( $this, 'settings_page' ) );
    }

    public function insert_button() {
        $title = sprintf( '%s %s', __( 'Insert', 'cp-polls' ), $this->plugin_name );
        printf(
            '<a href="javascript:send_to_editor(\'[CP_POLLS]\');" title="%1$s"><img hspace="5" src="%2$s" alt="%1$s" /></a>',
            esc_attr( $title ),
            esc_url( plugins_url( '/images/cp_form.gif', __FILE__ ) )
        );
    }

    public function settings_page() {
        if ( ! $this->is_administrator() ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'cp-polls' ), 403 );
        }

        if ( $this->get_param( 'cal', 'get' ) !== '' ) {
            $this->setId( $this->get_param( 'cal', 'get' ) );
            if ( '1' === $this->get_param( 'edit', 'get' ) ) {
                include_once dirname( __FILE__ ) . '/cp_admin_int_edition.inc.php';
            } elseif ( '1' === $this->get_param( 'list', 'get' ) ) {
                include_once dirname( __FILE__ ) . '/cp-admin-int-message-list.inc.php';
            } elseif ( '1' === $this->get_param( 'report', 'get' ) ) {
                include_once dirname( __FILE__ ) . '/cp-admin-int-report.inc.php';
            } else {
                include_once dirname( __FILE__ ) . '/cp-admin-int.inc.php';
            }
        } elseif ( $this->get_param( 'page', 'get' ) === $this->menu_parameter . '_upgrade' ) {
            $upgrade_url = 'https://wordpress.dwbooster.com/forms/cp-polls#download';
            echo '<p>' . esc_html__( 'Redirecting to upgrade page...', 'cp-polls' ) . '</p>';
            echo '<script type="text/javascript">window.location.href=' . wp_json_encode( $upgrade_url ) . ';</script>';
            return;
        } else {
            include_once dirname( __FILE__ ) . '/cp-admin-int-list.inc.php';
        }
    }

    public function gutenberg_block() {
        global $wpdb;

        wp_enqueue_script(
            'cppolls_gutenberg_editor',
            plugins_url( '/js/block.js', __FILE__ ),
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
            CP_POLLS_VERSION,
            true
        );

        if ( function_exists( 'wp_set_script_translations' ) ) {
            wp_set_script_translations( 'cppolls_gutenberg_editor', 'cp-polls' );
        }

        $forms = array();
        $table = $wpdb->prefix . $this->table_items;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( "SELECT id, form_name FROM `{$table}` ORDER BY form_name" );
        if ( is_array( $rows ) ) {
            foreach ( $rows as $item ) {
                $forms[] = array(
                    'value' => (string) absint( $item->id ),
                    'label' => (string) $item->form_name,
                );
            }
        }

        wp_localize_script(
            'cppolls_gutenberg_editor',
            'cppolls_forms',
            array(
                'forms'   => $forms,
                'siteUrl' => get_site_url(),
            )
        );
    }

    public function render_form_admin( $atts ) {
        global $wpdb;

        if ( empty( $atts['formId'] ) ) {
            return esc_html__( 'Please select a poll.', 'cp-polls' );
        }

        $form_id    = absint( $atts['formId'] );
        $table_name = $wpdb->prefix . $this->table_items;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $myrows = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM `{$table_name}` WHERE id = %d", $form_id ) );

        if ( empty( $myrows ) ) {
            return esc_html__( 'Please select a poll.', 'cp-polls' );
        }

        $is_gutenberg_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && ! empty( $_REQUEST['context'] ) && 'edit' === $_REQUEST['context'];

        if ( ! $is_gutenberg_editor ) {
            return $this->filter_content( array( 'id' => $form_id ) );
        }

        return sprintf(
            '<div style="padding: 30px 20px; border: 2px dashed #c3c4c7; background-color: #f6f7f7; border-radius: 8px; text-align: center; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Oxygen-Sans, Ubuntu, Cantarell, \'Helvetica Neue\', sans-serif;">
                <span style="font-size: 32px; display: block; margin-bottom: 12px;">&#9989;</span>
                <strong style="font-size: 16px; color: #1d2327; display: block; margin-bottom: 8px;">%1$s</strong>
                <span style="font-size: 14px; color: #50575e;">%2$s</span>
            </div>',
            esc_html__( 'OK, poll selected. Great!', 'cp-polls' ),
            esc_html__( 'The poll will appear here when viewed in the public website.', 'cp-polls' )
        );
    }

    public function insert_adminScripts( $hook ) {
        if ( $this->get_param( 'page', 'get' ) !== $this->menu_parameter ) {
            return;
        }

        // Modern scoped admin CSS + native WordPress Dashicons (zero legacy jQuery UI / external CDNs).
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'cppolls-stylecss', plugins_url( 'css/style.css', __FILE__ ), array( 'dashicons' ), CP_POLLS_VERSION );

        $is_edit_css = ( '1' === $this->get_param( 'edit', 'get' ) && 'css' === $this->get_param( 'item', 'get' ) );
        $admin_deps  = array( 'jquery' );

        if ( $is_edit_css ) {
            wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
            $admin_deps[] = 'code-editor';
        }

        $admin_bundle = $this->prefix . '_admin_bundle';
        wp_enqueue_script(
            $admin_bundle,
            plugins_url( '/js/fbuilder-admin.js', __FILE__ ),
            $admin_deps,
            CP_POLLS_VERSION,
            true
        );

        $captcha_preview_url = add_query_arg(
            array(
                $this->prefix . '_captcha' => 'captcha',
                'inAdmin'                  => '1',
                '_wpnonce'                 => wp_create_nonce( 'cppolls_captcha_preview' ),
            ),
            trailingslashit( home_url( '/' ) )
        );

        wp_localize_script(
            $admin_bundle,
            'CP_Polls_Admin_Config',
            array(
                'captchaPreviewUrl' => $captcha_preview_url,
            )
        );
    }

    /**
     * Stateless transient-based captcha verification (replaces PHP sessions and MD5 cookies).
     *
     * @param string $token      Per-form random token.
     * @param string $user_input Submitted captcha text.
     * @param bool   $consume    Whether to delete the transient on success (true for final POST).
     * @return bool
     */
    protected function verify_captcha_token( $token, $user_input, $consume = false ) {
        $clean_token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
        if ( strlen( $clean_token ) < 16 || strlen( $clean_token ) > 64 ) {
            return false;
        }
        $transient_key = 'cppolls_cap_' . md5( $clean_token );
        $expected_hash = get_transient( $transient_key );
        if ( ! is_string( $expected_hash ) || '' === $expected_hash ) {
            return false;
        }
        $submitted = strtolower( trim( (string) $user_input ) );
        if ( '' === $submitted ) {
            delete_transient( $transient_key );
            return false;
        }
        $matched = hash_equals( $expected_hash, wp_hash( $submitted ) );
        if ( ! $matched || $consume ) {
            delete_transient( $transient_key );
        }
        return $matched;
    }

    /**
     * Strict MIME allowlist for poll file uploads (only applied to explicit ffile fields).
     *
     * @return array
     */
    protected function get_allowed_upload_mimes() {
        $defaults = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'gif'          => 'image/gif',
            'webp'         => 'image/webp',
            'pdf'          => 'application/pdf',
            'txt'          => 'text/plain',
            'csv'          => 'text/csv',
        );
        return apply_filters( 'cppolls_allowed_upload_mimes', $defaults );
    }

    /**
     * Validate an uploaded file using WordPress core's MIME and extension verification.
     *
     * @param array $uploadfile Single $_FILES entry.
     * @return bool
     */
    public function check_upload( $uploadfile ) {
        if ( ! is_array( $uploadfile ) || empty( $uploadfile['name'] ) || empty( $uploadfile['tmp_name'] ) ) {
            return false;
        }
        if ( ! isset( $uploadfile['error'] ) || UPLOAD_ERR_OK !== (int) $uploadfile['error'] ) {
            return false;
        }
        if ( ! is_uploaded_file( $uploadfile['tmp_name'] ) ) {
            return false;
        }
        $allowed_mimes = $this->get_allowed_upload_mimes();
        $checked       = wp_check_filetype_and_ext( $uploadfile['tmp_name'], $uploadfile['name'], $allowed_mimes );
        return ( ! empty( $checked['ext'] ) && ! empty( $checked['type'] ) );
    }

    /**
     * Main request dispatcher hooked on init.
     */
    public function data_management() {
        global $wpdb;

        if ( 'captcha' === $this->get_param( $this->prefix . '_captcha', 'get' ) ) {
            include_once dirname( __FILE__ ) . '/captcha/captcha.php';
            exit;
        }

        if ( '1' === $this->get_param( $this->prefix . '_loadresults' ) ) {
            $this->setId( $this->get_param( $this->prefix . '_id' ) );
            $private = $this->get_option( 'poll_private_reports', CP_POLLS_POLL_PRIVATE_REPORTS );
            if ( 'false' === $private || '' === $private ) {
                $this->print_poll_results();
            } else {
                echo esc_html( $this->get_option( 'poll_text_private', CP_POLLS_POLL_TEXT_PRIVATE ) );
            }
            exit;
        }

        if ( '' !== $this->get_param( $this->prefix . '_csv', 'get' ) && is_admin() && $this->is_administrator() ) {
            $this->export_csv();
            return;
        }

        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && '' !== $this->get_param( $this->prefix . '_post_options', 'post' ) && is_admin() && $this->is_administrator() ) {
            $this->save_options();
            return;
        }

        if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['CP_POLLS_post_edition'] ) && is_admin() && $this->is_administrator() ) {
            $this->save_edition();
            return;
        }

        $is_vote_post     = ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST[ $this->prefix . '_pform_process' ] ) );
        $is_captcha_check = ( 'GET' === $_SERVER['REQUEST_METHOD'] && isset( $_GET[ 'hdcaptcha_' . $this->prefix . '_post' ] ) );

        if ( ! $is_vote_post && ! $is_captcha_check ) {
            return;
        }

        $poll_id = $this->get_param( $this->prefix . '_id' );
        if ( '' !== $poll_id ) {
            $this->setId( $poll_id );
        }

        // Verify stateless captcha when enabled on this poll.
        if ( 'false' !== $this->get_option( 'cv_enable_captcha', CP_POLLS_DEFAULT_cv_enable_captcha ) ) {
            $token      = (string) $this->get_param( 'cp_captcha_token' );
            $user_code  = (string) $this->get_param( 'hdcaptcha_' . $this->prefix . '_post' );
            $valid_code = $this->verify_captcha_token( $token, $user_code, $is_vote_post );
            if ( ! $valid_code ) {
                echo 'captchafailed';
                exit;
            }
        }

        // If this was only the pre-submit captcha check, return ok.
        if ( ! $is_vote_post ) {
            echo 'ok';
            exit;
        }

        // Enforce GDPR consent server-side when enabled.
        if ( $this->get_effective_consent_enabled() && empty( $_POST['cppolls_gdpr_consent'] ) ) {
            echo '<div class="cppolls-error-notice">' . esc_html__( 'Please accept the privacy consent before voting.', 'cp-polls' ) . '</div>';
            exit;
        }

        if ( $this->has_already_voted() ) {
            $private = $this->get_option( 'poll_private_reports', CP_POLLS_POLL_PRIVATE_REPORTS );
            if ( 'false' === $private || '' === $private ) {
                $this->print_poll_results();
            } else {
                echo esc_html( $this->get_option( 'poll_text_private', CP_POLLS_POLL_TEXT_PRIVATE ) );
            }
            exit;
        }

        $sequence = isset( $_POST['cp_pform_psequence'] ) ? sanitize_key( wp_unslash( $_POST['cp_pform_psequence'] ) ) : '';
        $post_data = wp_unslash( $_POST );

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $form_data = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
        $fields       = array();
        $field_types  = array();

        if ( is_array( $form_data ) && isset( $form_data[0] ) && is_array( $form_data[0] ) ) {
            foreach ( $form_data[0] as $item ) {
                if ( ! is_object( $item ) || empty( $item->name ) ) {
                    continue;
                }
                $fname                = (string) $item->name;
                $ftype                = isset( $item->ftype ) ? (string) $item->ftype : '';
                $fields[ $fname ]     = isset( $item->title ) ? (string) $item->title : $fname;
                $field_types[ $fname ] = $ftype;

                $key = $fname . $sequence;

                if ( 'fPhone' === $ftype ) {
                    $parts_count = isset( $item->dformat ) ? substr_count( (string) $item->dformat, ' ' ) : 0;
                    $joined      = '';
                    for ( $i = 0; $i <= $parts_count; $i++ ) {
                        $part_key = $key . '_' . $i;
                        if ( isset( $post_data[ $part_key ] ) && '' !== $post_data[ $part_key ] ) {
                            $joined .= ( '' === $joined ? '' : '-' ) . sanitize_text_field( (string) $post_data[ $part_key ] );
                        }
                        unset( $post_data[ $part_key ] );
                    }
                    $post_data[ $key ] = $joined;
                } elseif ( isset( $post_data[ $key ] ) && in_array( $ftype, array( 'fradio', 'fcheck', 'fdropdown' ), true ) ) {
                    $allowed_choices = array();
                    if ( ! empty( $item->choices ) && is_array( $item->choices ) ) {
                        foreach ( $item->choices as $choice ) {
                            $allowed_choices[] = (string) $choice;
                            $allowed_choices[] = (string) __( (string) $choice, 'cp-polls' );
                        }
                    }
                    if ( ! empty( $item->choicesVal ) && is_array( $item->choicesVal ) ) {
                        foreach ( $item->choicesVal as $choice_val ) {
                            $allowed_choices[] = (string) $choice_val;
                        }
                    }

                    if ( is_array( $post_data[ $key ] ) ) {
                        $valid_vals = array();
                        foreach ( $post_data[ $key ] as $v ) {
                            $v_str = (string) $v;
                            if ( in_array( $v_str, $allowed_choices, true ) ) {
                                $valid_vals[] = $v_str;
                            }
                        }
                        if ( empty( $valid_vals ) ) {
                            unset( $post_data[ $key ] );
                        } else {
                            $post_data[ $key ] = $valid_vals;
                        }
                    } else {
                        if ( ! in_array( (string) $post_data[ $key ], $allowed_choices, true ) ) {
                            unset( $post_data[ $key ] );
                        }
                    }
                }
            }
        }

        // Collect validated text/choice fields.
        $buffer = '';
        $params = array();
        foreach ( $fields as $fname => $ftitle ) {
            $key = $fname . $sequence;
            if ( ! array_key_exists( $key, $post_data ) ) {
                continue;
            }
            $value = $post_data[ $key ];
            if ( is_array( $value ) ) {
                $sanitized_arr = array_map( 'sanitize_text_field', $value );
                $buffer .= $ftitle . ': ' . implode( ', ', $sanitized_arr ) . "\n\n";
                $params[ $fname ] = $sanitized_arr;
            } else {
                $sanitized_val = ( isset( $field_types[ $fname ] ) && 'ftextarea' === $field_types[ $fname ] )
                    ? sanitize_textarea_field( (string) $value )
                    : sanitize_text_field( (string) $value );
                $buffer .= $ftitle . ': ' . $sanitized_val . "\n\n";
                $params[ $fname ] = $sanitized_val;
            }
        }

        // Process uploads strictly for fields explicitly defined as file upload fields (ffile).
        if ( ! empty( $_FILES ) && is_array( $_FILES ) ) {
            $allowed_mimes = $this->get_allowed_upload_mimes();
            foreach ( $_FILES as $file_key => $file_value ) {
                $base_field = '' !== $sequence ? str_replace( $sequence, '', (string) $file_key ) : (string) $file_key;
                if ( ! isset( $fields[ $base_field ] ) || ! isset( $field_types[ $base_field ] ) || 'ffile' !== $field_types[ $base_field ] ) {
                    continue;
                }
                if ( ! $this->check_upload( $file_value ) ) {
                    continue;
                }
                $movefile = wp_handle_upload(
                    $file_value,
                    array(
                        'test_form' => false,
                        'mimes'     => $allowed_mimes,
                    )
                );
                if ( is_array( $movefile ) && empty( $movefile['error'] ) && ! empty( $movefile['file'] ) && ! empty( $movefile['url'] ) ) {
                    $safe_name = sanitize_file_name( (string) $file_value['name'] );
                    $buffer   .= $fields[ $base_field ] . ': ' . $safe_name . "\n\n";
                    $params[ $base_field ]           = $safe_name;
                    $params[ $base_field . '_link' ] = $movefile['file'];
                    $params[ $base_field . '_url' ]  = esc_url_raw( $movefile['url'] );
                }
            }
        }

        if ( $this->get_effective_consent_enabled() ) {
            $params['_gdpr_consent'] = current_time( 'mysql' );
        }

        $buffer_A = $buffer;

        /**
         * Action called before inserting the data into the database.
         */
        do_action_ref_array( 'cppolls_process_data_before_insert', array( &$params ) );

        $to_field   = (string) $this->get_option( 'cu_user_email_field', CP_POLLS_DEFAULT_cu_user_email_field );
        $notify_raw = ( '' !== $to_field && isset( $post_data[ $to_field . $sequence ] ) ) ? (string) $post_data[ $to_field . $sequence ] : '';
        $stored_ip  = $this->process_ip_for_storage( $this->get_client_ip(), $this->item );

        $rows_affected = $wpdb->insert(
            $wpdb->prefix . $this->table_messages,
            array(
                'formid'      => absint( $this->item ),
                'time'        => current_time( 'mysql' ),
                'ipaddr'      => $stored_ip,
                'notifyto'    => sanitize_email( $notify_raw ),
                'posted_data' => $this->encode_posted_data( $params ),
                'data'        => $buffer_A,
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( false === $rows_affected ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'CP Polls DB insert error: ' . $wpdb->last_error );
            }
            echo '<div class="cppolls-error-notice">' . esc_html__( 'Error saving data. Please try again later.', 'cp-polls' ) . '</div>';
            exit;
        }

        $item_number            = absint( $wpdb->insert_id );
        $params['itemnumber']   = $item_number;

        /**
         * Action called after inserting the data into the database.
         */
        do_action_ref_array( 'cppolls_process_data', array( &$params ) );

        $this->ready_to_go_reservation( $item_number, '', $params );

        // GDPR: Only set a vote-limit cookie when cookie limiting is actually enabled, with configurable TTL and secure flags.
        $poll_limit = (string) $this->get_option( 'poll_limit', CP_POLLS_POLL_LIMIT );
        if ( '0' === $poll_limit || '3' === $poll_limit ) {
            $cookie_days = $this->get_effective_cookie_days();
            $expires     = time() + ( $cookie_days * DAY_IN_SECONDS );
            $cookie_name = $this->prefix . '_voted_' . absint( $this->item );
            setcookie(
                $cookie_name,
                '1',
                array(
                    'expires'  => $expires,
                    'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
                    'domain'   => defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '',
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                )
            );
        }

        $private = $this->get_option( 'poll_private_reports', CP_POLLS_POLL_PRIVATE_REPORTS );
        if ( 'false' === $private || '' === $private ) {
            $this->print_poll_results();
        } else {
            echo esc_html( $this->get_option( 'poll_text_private', CP_POLLS_POLL_TEXT_PRIVATE ) );
        }
        exit;
    }

    /**
     * Check whether the current visitor has already voted according to poll_limit and GDPR settings.
     *
     * @return bool
     */
    public function has_already_voted() {
        global $wpdb;

        $limit = (string) $this->get_option( 'poll_limit', CP_POLLS_POLL_LIMIT );
        if ( '2' === $limit || '' === $limit ) {
            return false;
        }

        if ( '1' === $limit || '3' === $limit ) {
            $raw_ip    = $this->get_client_ip();
            $stored_ip = $this->process_ip_for_storage( $raw_ip, $this->item );
            if ( '' !== $stored_ip ) {
                $table = $wpdb->prefix . $this->table_messages;
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $found = (int) $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT COUNT(id) FROM `{$table}` WHERE formid = %d AND ipaddr = %s",
                        absint( $this->item ),
                        $stored_ip
                    )
                );
                if ( $found > 0 ) {
                    return true;
                }
            }
            if ( '1' === $limit ) {
                return false;
            }
        }

        $cookie_name = $this->prefix . '_voted_' . absint( $this->item );
        return ( isset( $_COOKIE[ $cookie_name ] ) && '1' === $_COOKIE[ $cookie_name ] );
    }

    /**
     * Render public poll results bar chart safely (PHP 8+ array-safe).
     */
    public function print_poll_results() {
        global $wpdb;

        $color_array = array( '2271b1', '3582c4', '16a34a', 'd97706', '7c3aed', '0891b2', 'e11d48', '4f46e5', '0d9488', '64748b' );
        $form_setup  = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
        $form        = ( is_array( $form_setup ) && isset( $form_setup[0] ) && is_array( $form_setup[0] ) ) ? $form_setup[0] : array();

        $fobjects = array();
        foreach ( $form as $item ) {
            if ( is_object( $item ) && isset( $item->name ) ) {
                $fobjects[ $item->name ] = isset( $item->title ) ? (string) $item->title : (string) $item->name;
            }
        }

        $table = $wpdb->prefix . $this->table_messages;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $events = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT posted_data FROM `{$table}` WHERE formid = %d ORDER BY `time` DESC",
                absint( $this->item )
            )
        );

        $fields = array();
        if ( is_array( $events ) ) {
            foreach ( $events as $event ) {
                $params = $this->decode_posted_data( $event->posted_data );
                foreach ( $params as $param => $value ) {
                    if ( $this->is_internal_param_key( $param ) ) {
                        continue;
                    }
                    $str_val = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
                    if ( '' === $str_val || strlen( $str_val ) >= 100 ) {
                        continue;
                    }
                    $k = 'k' . $str_val;
                    if ( ! isset( $fields[ $param ][ $k ] ) ) {
                        $fields[ $param ][ $k ] = 0;
                    }
                    $fields[ $param ][ $k ]++;
                }
            }
        }

        echo '<div class="cppolls-results-card">';

        if ( is_array( $form_setup ) && isset( $form_setup[1][0]->title ) && '' !== $form_setup[1][0]->title ) {
            echo '<h3 class="cppolls-results-title">' . esc_html( $form_setup[1][0]->title ) . '</h3>';
        }

        $votes_label = (string) $this->get_option( 'poll_text_votes', CP_POLLS_POLL_TEXT_VOTES );
        $counter     = 0;

        if ( empty( $fields ) ) {
            echo '<p class="cppolls-results-empty">' . esc_html__( 'No votes recorded yet.', 'cp-polls' ) . '</p>';
        } else {
            foreach ( $fields as $fieldname => $arr ) {
                if ( ! is_array( $arr ) || empty( $arr ) ) {
                    continue;
                }
                $question_label = isset( $fobjects[ $fieldname ] ) ? $fobjects[ $fieldname ] : $fieldname;
                arsort( $arr, SORT_NUMERIC );
                $total = array_sum( $arr );
                if ( $total <= 0 ) {
                    continue;
                }

                echo '<div class="cpbox" id="cpres' . absint( $counter ) . '">';
                echo '<div class="cpquestion-row">';
                echo '<div class="cpquestion">' . esc_html( $question_label ) . '</div>';
                echo '<span class="cppolls-total-pill">' . absint( $total ) . ' ' . esc_html( $votes_label ) . '</span>';
                echo '</div>';

                $count = 0;
                foreach ( $arr as $item_key => $value ) {
                    $label_text = substr( (string) $item_key, 1 );
                    if ( strlen( $label_text ) > 80 ) {
                        $label_text = substr( $label_text, 0, 80 ) . '...';
                    }
                    $pct       = round( ( $value / $total ) * 100, 1 );
                    $bar_width = min( 100, max( 0, (int) round( ( $value / $total ) * 100 ) ) );
                    $color_hex = $color_array[ $count % count( $color_array ) ];

                    echo '<div class="cpitem">';
                    echo '<div class="cpitem-meta">';
                    echo '<span class="cpitem-label">' . esc_html( $label_text ) . '</span>';
                    echo '<span class="cpitem-stats"><strong>' . esc_html( $pct . '%' ) . '</strong> <span class="cpitem-count">(' . absint( $value ) . ' ' . esc_html( $votes_label ) . ')</span></span>';
                    echo '</div>';
                    echo '<div class="cpbar-track">';
                    echo '<div class="cpbar" style="width:' . absint( $bar_width ) . '%;background-color:#' . esc_attr( $color_hex ) . ';"></div>';
                    echo '</div>';
                    echo '</div>';

                    $count++;
                }
                echo '</div>';
                $counter++;
            }
        }

        echo '</div>';
    }

    /**
     * Check whether a posted_data key is internal metadata rather than a poll answer.
     *
     * @param string $key Param key.
     * @return bool
     */
    public function is_internal_param_key( $key ) {
        if ( in_array( $key, array( 'itemnumber', '_gdpr_consent' ), true ) ) {
            return true;
        }
        if ( 0 === strpos( $key, '_' ) ) {
            return true;
        }
        if ( '_link' === substr( $key, -5 ) || '_url' === substr( $key, -4 ) ) {
            return true;
        }
        return false;
    }

    /**
     * Send admin notification and optional user confirmation email cleanly.
     *
     * @param int    $itemnumber  Inserted message ID.
     * @param string $payer_email Optional secondary recipient email.
     * @param array  $params      Submitted parameters.
     */
    public function ready_to_go_reservation( $itemnumber, $payer_email = '', $params = array() ) {
        global $wpdb;

        $msg_table = $wpdb->prefix . $this->table_messages;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $myrows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$msg_table}` WHERE id = %d LIMIT 1", absint( $itemnumber ) ) );
        if ( empty( $myrows ) ) {
            return;
        }

        $row = $myrows[0];
        $this->setId( $row->formid );

        $buffer_A = (string) $row->data;
        $buffer   = $buffer_A;

        if ( 'true' === $this->get_option( 'fp_inc_additional_info', CP_POLLS_DEFAULT_fp_inc_additional_info ) ) {
            $ip_mode = $this->get_effective_ip_mode();
            $buffer .= "ADDITIONAL INFORMATION\n*********************************\n";
            if ( in_array( $ip_mode, array( 'full', 'anonymize' ), true ) && '' !== $row->ipaddr && ! $this->is_hashed_ip( $row->ipaddr ) ) {
                $buffer .= 'IP: ' . $row->ipaddr . "\n";
            }
            $buffer .= 'Server Time: ' . current_time( 'mysql' ) . "\n";
        }

        // 1. Admin notification email.
        $attachments = array();
        $fp_format   = $this->get_option( 'fp_emailformat', CP_POLLS_DEFAULT_email_format );
        $fp_template = (string) $this->get_option( 'fp_message', CP_POLLS_DEFAULT_fp_message );

        if ( 'html' === $fp_format ) {
            $message = str_replace( '<%INFO%>', nl2br( esc_html( $buffer ) ), $fp_template );
        } else {
            $message = str_replace( '<%INFO%>', $buffer, $fp_template );
        }

        $subject = (string) $this->get_option( 'fp_subject', CP_POLLS_DEFAULT_fp_subject );
        foreach ( $params as $k => $value ) {
            $val_str = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
            $safe_v  = ( 'html' === $fp_format ) ? esc_html( $val_str ) : $val_str;
            $message = str_replace( '<%' . $k . '%>', $safe_v, $message );
            $subject = str_replace( '<%' . $k . '%>', sanitize_text_field( $val_str ), $subject );
            if ( '_link' === substr( (string) $k, -5 ) && is_string( $value ) && file_exists( $value ) ) {
                $attachments[] = $value;
            }
        }

        $message = str_replace( '<%itemnumber%>', (string) absint( $itemnumber ), $message );
        $subject = str_replace( '<%itemnumber%>', (string) absint( $itemnumber ), $subject );
        $subject = sanitize_text_field( $subject );

        $default_from = defined( 'CP_POLLS_DEFAULT_fp_from_email' ) ? CP_POLLS_DEFAULT_fp_from_email : get_option( 'admin_email', '' );
        $from_email   = sanitize_email( (string) $this->get_option( 'fp_from_email', $default_from ) );
        $replyto      = sanitize_email( (string) $row->notifyto );
        $from_method  = (string) $this->get_option( 'fp_emailfrommethod', 'fixed' );
        $from_active  = ( 'customer' === $from_method && '' !== $replyto ) ? $replyto : $from_email;

        $headers = array();
        if ( '' !== $from_active ) {
            $headers[] = 'From: ' . $from_active;
        }
        if ( '' !== $replyto ) {
            $headers[] = 'Reply-To: ' . $replyto;
        }
        $headers[] = ( 'html' === $fp_format )
            ? 'Content-Type: text/html; charset=UTF-8'
            : 'Content-Type: text/plain; charset=UTF-8';

        $dest_raw = (string) $this->get_option( 'fp_destination_emails', '' );
        $to_list  = explode( ',', $dest_raw );
        foreach ( $to_list as $recipient_item ) {
            $clean_to = sanitize_email( trim( $recipient_item ) );
            if ( '' !== $clean_to ) {
                wp_mail( $clean_to, $subject, $message, $headers, $attachments );
            }
        }

        // 2. Optional confirmation copy to user.
        $recipient  = sanitize_email( (string) $row->notifyto );
        $payer_safe = sanitize_email( (string) $payer_email );
        if ( ( '' !== $recipient || '' !== $payer_safe ) && 'true' === $this->get_option( 'cu_enable_copy_to_user', CP_POLLS_DEFAULT_cu_enable_copy_to_user ) ) {
            $cu_format   = $this->get_option( 'cu_emailformat', CP_POLLS_DEFAULT_email_format );
            $cu_template = (string) $this->get_option( 'cu_message', CP_POLLS_DEFAULT_cu_message );

            if ( 'html' === $cu_format ) {
                $cu_message = str_replace( '<%INFO%>', nl2br( esc_html( $buffer_A ) ), $cu_template );
            } else {
                $cu_message = str_replace( '<%INFO%>', $buffer_A, $cu_template );
            }
            $cu_subject = (string) $this->get_option( 'cu_subject', CP_POLLS_DEFAULT_cu_subject );
            foreach ( $params as $k => $value ) {
                $val_str    = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
                $safe_v     = ( 'html' === $cu_format ) ? esc_html( $val_str ) : $val_str;
                $cu_message = str_replace( '<%' . $k . '%>', $safe_v, $cu_message );
                $cu_subject = str_replace( '<%' . $k . '%>', sanitize_text_field( $val_str ), $cu_subject );
            }
            $cu_message = str_replace( '<%itemnumber%>', (string) absint( $itemnumber ), $cu_message );
            $cu_subject = sanitize_text_field( str_replace( '<%itemnumber%>', (string) absint( $itemnumber ), $cu_subject ) );

            $cu_headers = array();
            if ( '' !== $from_email ) {
                $cu_headers[] = 'From: ' . $from_email;
            }
            $cu_headers[] = ( 'html' === $cu_format )
                ? 'Content-Type: text/html; charset=UTF-8'
                : 'Content-Type: text/plain; charset=UTF-8';

            if ( '' !== $recipient ) {
                wp_mail( $recipient, $cu_subject, $cu_message, $cu_headers );
            }
            if ( '' !== $payer_safe && $payer_safe !== $recipient ) {
                wp_mail( $payer_safe, $cu_subject, $cu_message, $cu_headers );
            }
        }
    }

    /**
     * Save custom CSS from the Customization page (sanitized plain CSS, no Base64).
     */
    public function save_edition() {
        if ( ! $this->is_administrator() ) {
            $this->last_save_status = 'error';
            $this->last_save_error  = __( 'Unauthorized request.', 'cp-polls' );
            return;
        }
        $nonce = isset( $_POST['rsave'] ) ? sanitize_text_field( wp_unslash( $_POST['rsave'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'cfpoll_update_actions_post' ) ) {
            $this->last_save_status = 'error';
            $this->last_save_error  = __( 'Security check failed (invalid nonce). Please reload the page and try again.', 'cp-polls' );
            return;
        }

        $edit_type = isset( $_POST['cfwpp_edit'] ) ? sanitize_key( wp_unslash( $_POST['cfwpp_edit'] ) ) : '';
        if ( 'css' === $edit_type ) {
            $raw_css   = isset( $_POST['editionarea'] ) ? (string) wp_unslash( $_POST['editionarea'] ) : '';
            $clean_css = $this->sanitize_custom_css( $raw_css );
            update_option( 'CP_POLLS_CSS', $clean_css );
            $this->last_save_status = 'saved';
        }
    }

    /**
     * Save per-poll settings including GDPR overrides.
     */
    public function save_options() {
        global $wpdb;

        if ( ! $this->is_administrator() ) {
            $this->last_save_status = 'error';
            $this->last_save_error  = __( 'Unauthorized request.', 'cp-polls' );
            return;
        }

        $nonce = isset( $_POST['rsave'] ) ? sanitize_text_field( wp_unslash( $_POST['rsave'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'cfpoll_update_actions_post' ) ) {
            $this->last_save_status = 'error';
            $this->last_save_error  = __( 'Security check failed (invalid nonce). Please reload the page and try again.', 'cp-polls' );
            return;
        }

        $post = wp_unslash( $_POST );
        $this->setId( isset( $post[ $this->prefix . '_id' ] ) ? $post[ $this->prefix . '_id' ] : 0 );
        if ( $this->item <= 0 ) {
            $this->last_save_status = 'error';
            $this->last_save_error  = __( 'Invalid poll ID.', 'cp-polls' );
            return;
        }

        // Validate form_structure JSON; keep previous valid structure if corrupted.
        $raw_structure = isset( $post['form_structure'] ) ? (string) $post['form_structure'] : '';
        $decoded_check = json_decode( $this->cleanJSON( $raw_structure ) );
        $safe_structure = ( null !== $decoded_check && JSON_ERROR_NONE === json_last_error() )
            ? $raw_structure
            : (string) $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure );

        $fp_format  = ( isset( $post['fp_emailformat'] ) && 'html' === $post['fp_emailformat'] ) ? 'html' : 'text';
        $cu_format  = ( isset( $post['cu_emailformat'] ) && 'html' === $post['cu_emailformat'] ) ? 'html' : 'text';
        $rep_format = ( isset( $post['rep_emailformat'] ) && 'html' === $post['rep_emailformat'] ) ? 'html' : 'text';

        $fp_message  = isset( $post['fp_message'] ) ? ( 'html' === $fp_format ? wp_kses_post( $post['fp_message'] ) : sanitize_textarea_field( $post['fp_message'] ) ) : '';
        $cu_message  = isset( $post['cu_message'] ) ? ( 'html' === $cu_format ? wp_kses_post( $post['cu_message'] ) : sanitize_textarea_field( $post['cu_message'] ) ) : '';
        $rep_message = isset( $post['rep_message'] ) ? ( 'html' === $rep_format ? wp_kses_post( $post['rep_message'] ) : sanitize_textarea_field( $post['rep_message'] ) ) : '';

        $allowed_ip_modes = array( 'inherit', 'none', 'hash', 'anonymize', 'full' );
        $gdpr_ip_mode     = isset( $post['gdpr_ip_mode'] ) ? sanitize_key( $post['gdpr_ip_mode'] ) : 'inherit';
        if ( ! in_array( $gdpr_ip_mode, $allowed_ip_modes, true ) ) {
            $gdpr_ip_mode = 'inherit';
        }

        $gdpr_cookie_days = isset( $post['gdpr_cookie_days'] ) && '' !== trim( (string) $post['gdpr_cookie_days'] )
            ? intval( $post['gdpr_cookie_days'] )
            : -1;
        if ( $gdpr_cookie_days < -1 ) {
            $gdpr_cookie_days = -1;
        } elseif ( $gdpr_cookie_days > 3650 ) {
            $gdpr_cookie_days = 3650;
        }

        $allowed_consent  = array( 'inherit', 'true', 'false' );
        $gdpr_consent_en  = isset( $post['gdpr_consent_enabled'] ) ? sanitize_key( $post['gdpr_consent_enabled'] ) : 'inherit';
        if ( ! in_array( $gdpr_consent_en, $allowed_consent, true ) ) {
            $gdpr_consent_en = 'inherit';
        }
        $gdpr_consent_txt = isset( $post['gdpr_consent_text'] ) ? sanitize_textarea_field( $post['gdpr_consent_text'] ) : '';

        $allowed_fonts = array( 'font-1.ttf', 'font-2.ttf', 'font-3.ttf', 'font-4.ttf' );
        $cv_font       = isset( $post['cv_font'] ) ? sanitize_file_name( $post['cv_font'] ) : CP_POLLS_DEFAULT_cv_font;
        if ( ! in_array( $cv_font, $allowed_fonts, true ) ) {
            $cv_font = CP_POLLS_DEFAULT_cv_font;
        }

        $cv_bg     = preg_replace( '/[^0-9a-fA-F]/', '', isset( $post['cv_background'] ) ? (string) $post['cv_background'] : CP_POLLS_DEFAULT_cv_background );
        $cv_border = preg_replace( '/[^0-9a-fA-F]/', '', isset( $post['cv_border'] ) ? (string) $post['cv_border'] : CP_POLLS_DEFAULT_cv_border );

        $wpdb->update(
            $wpdb->prefix . $this->table_items,
            array(
                'form_structure'              => $safe_structure,
                'poll_limit'                  => sanitize_text_field( isset( $post['poll_limit'] ) ? $post['poll_limit'] : CP_POLLS_POLL_LIMIT ),
                'poll_private_reports'        => ( isset( $post['poll_private_reports'] ) && 'true' === $post['poll_private_reports'] ) ? 'true' : 'false',
                'poll_see_results'            => ( isset( $post['poll_see_results'] ) && 'false' === $post['poll_see_results'] ) ? 'false' : 'true',
                'poll_text_seeres'            => sanitize_text_field( isset( $post['poll_text_seeres'] ) ? $post['poll_text_seeres'] : CP_POLLS_POLL_TEXT_SEERES ),
                'poll_text_private'           => sanitize_text_field( isset( $post['poll_text_private'] ) ? $post['poll_text_private'] : CP_POLLS_POLL_TEXT_PRIVATE ),
                'poll_text_votes'             => sanitize_text_field( isset( $post['poll_text_votes'] ) ? $post['poll_text_votes'] : CP_POLLS_POLL_TEXT_VOTES ),
                'fp_from_email'               => sanitize_email( isset( $post['fp_from_email'] ) ? $post['fp_from_email'] : '' ),
                'fp_destination_emails'       => $this->sanitize_email_list( isset( $post['fp_destination_emails'] ) ? $post['fp_destination_emails'] : '' ),
                'fp_subject'                  => sanitize_text_field( isset( $post['fp_subject'] ) ? $post['fp_subject'] : '' ),
                'fp_inc_additional_info'      => ( isset( $post['fp_inc_additional_info'] ) && 'true' === $post['fp_inc_additional_info'] ) ? 'true' : 'false',
                'fp_return_page'              => esc_url_raw( isset( $post['fp_return_page'] ) ? trim( (string) $post['fp_return_page'] ) : '' ),
                'fp_message'                  => $fp_message,
                'fp_emailformat'              => $fp_format,
                'cu_enable_copy_to_user'      => ( isset( $post['cu_enable_copy_to_user'] ) && 'true' === $post['cu_enable_copy_to_user'] ) ? 'true' : 'false',
                'cu_user_email_field'         => sanitize_text_field( isset( $post['cu_user_email_field'] ) ? $post['cu_user_email_field'] : '' ),
                'cu_subject'                  => sanitize_text_field( isset( $post['cu_subject'] ) ? $post['cu_subject'] : '' ),
                'cu_message'                  => $cu_message,
                'cu_emailformat'              => $cu_format,
                'fp_emailfrommethod'          => ( isset( $post['fp_emailfrommethod'] ) && 'customer' === $post['fp_emailfrommethod'] ) ? 'customer' : 'fixed',
                'vs_text_is_required'         => sanitize_text_field( isset( $post['vs_text_is_required'] ) ? $post['vs_text_is_required'] : '' ),
                'vs_text_is_email'            => sanitize_text_field( isset( $post['vs_text_is_email'] ) ? $post['vs_text_is_email'] : '' ),
                'vs_text_datemmddyyyy'        => sanitize_text_field( isset( $post['vs_text_datemmddyyyy'] ) ? $post['vs_text_datemmddyyyy'] : '' ),
                'vs_text_dateddmmyyyy'        => sanitize_text_field( isset( $post['vs_text_dateddmmyyyy'] ) ? $post['vs_text_dateddmmyyyy'] : '' ),
                'vs_text_number'              => sanitize_text_field( isset( $post['vs_text_number'] ) ? $post['vs_text_number'] : '' ),
                'vs_text_digits'              => sanitize_text_field( isset( $post['vs_text_digits'] ) ? $post['vs_text_digits'] : '' ),
                'vs_text_max'                 => sanitize_text_field( isset( $post['vs_text_max'] ) ? $post['vs_text_max'] : '' ),
                'vs_text_min'                 => sanitize_text_field( isset( $post['vs_text_min'] ) ? $post['vs_text_min'] : '' ),
                'vs_text_submitbtn'           => sanitize_text_field( isset( $post['vs_text_submitbtn'] ) ? $post['vs_text_submitbtn'] : 'Submit' ),
                'vs_text_previousbtn'         => sanitize_text_field( isset( $post['vs_text_previousbtn'] ) ? $post['vs_text_previousbtn'] : 'Previous' ),
                'vs_text_nextbtn'             => sanitize_text_field( isset( $post['vs_text_nextbtn'] ) ? $post['vs_text_nextbtn'] : 'Next' ),
                'rep_enable'                  => ( isset( $post['rep_enable'] ) && 'yes' === $post['rep_enable'] ) ? 'yes' : 'no',
                'rep_days'                    => (string) max( 1, absint( isset( $post['rep_days'] ) ? $post['rep_days'] : 1 ) ),
                'rep_hour'                    => (string) min( 23, absint( isset( $post['rep_hour'] ) ? $post['rep_hour'] : 0 ) ),
                'rep_emails'                  => $this->sanitize_email_list( isset( $post['rep_emails'] ) ? $post['rep_emails'] : '' ),
                'rep_subject'                 => sanitize_text_field( isset( $post['rep_subject'] ) ? $post['rep_subject'] : '' ),
                'rep_emailformat'             => $rep_format,
                'rep_message'                 => $rep_message,
                'cv_enable_captcha'           => ( isset( $post['cv_enable_captcha'] ) && 'true' === $post['cv_enable_captcha'] ) ? 'true' : 'false',
                'cv_width'                    => (string) max( 60, min( 500, absint( isset( $post['cv_width'] ) ? $post['cv_width'] : CP_POLLS_DEFAULT_cv_width ) ) ),
                'cv_height'                   => (string) max( 30, min( 200, absint( isset( $post['cv_height'] ) ? $post['cv_height'] : CP_POLLS_DEFAULT_cv_height ) ) ),
                'cv_chars'                    => (string) max( 3, min( 10, absint( isset( $post['cv_chars'] ) ? $post['cv_chars'] : CP_POLLS_DEFAULT_cv_chars ) ) ),
                'cv_font'                     => $cv_font,
                'cv_min_font_size'            => (string) max( 10, min( 80, absint( isset( $post['cv_min_font_size'] ) ? $post['cv_min_font_size'] : CP_POLLS_DEFAULT_cv_min_font_size ) ) ),
                'cv_max_font_size'            => (string) max( 10, min( 80, absint( isset( $post['cv_max_font_size'] ) ? $post['cv_max_font_size'] : CP_POLLS_DEFAULT_cv_max_font_size ) ) ),
                'cv_noise'                    => (string) min( 1000, absint( isset( $post['cv_noise'] ) ? $post['cv_noise'] : CP_POLLS_DEFAULT_cv_noise ) ),
                'cv_noise_length'             => (string) max( 1, min( 30, absint( isset( $post['cv_noise_length'] ) ? $post['cv_noise_length'] : CP_POLLS_DEFAULT_cv_noise_length ) ) ),
                'cv_background'               => '' !== $cv_bg ? $cv_bg : CP_POLLS_DEFAULT_cv_background,
                'cv_border'                   => '' !== $cv_border ? $cv_border : CP_POLLS_DEFAULT_cv_border,
                'cv_text_enter_valid_captcha' => sanitize_text_field( isset( $post['cv_text_enter_valid_captcha'] ) ? $post['cv_text_enter_valid_captcha'] : '' ),
                'gdpr_ip_mode'                => $gdpr_ip_mode,
                'gdpr_cookie_days'            => $gdpr_cookie_days,
                'gdpr_consent_enabled'        => $gdpr_consent_en,
                'gdpr_consent_text'           => $gdpr_consent_txt,
            ),
            array( 'id' => absint( $this->item ) )
        );

        $this->clear_option_cache();
        $this->last_save_status = 'saved';
    }

    /**
     * Sanitize a comma- or semicolon-separated list of email addresses.
     *
     * @param string $raw Raw email list.
     * @return string
     */
    public function sanitize_email_list( $raw ) {
        $parts = preg_split( '/[,;]+/', (string) $raw );
        $clean = array();
        if ( is_array( $parts ) ) {
            foreach ( $parts as $part ) {
                $email = sanitize_email( trim( $part ) );
                if ( '' !== $email ) {
                    $clean[] = $email;
                }
            }
        }
        return implode( ', ', array_unique( $clean ) );
    }

    public function get_form_field_label( $fieldid, $form ) {
        if ( is_array( $form ) ) {
            foreach ( $form as $item ) {
                if ( is_object( $item ) && isset( $item->name ) && $item->name === $fieldid ) {
                    if ( isset( $item->shortlabel ) && '' !== $item->shortlabel ) {
                        return (string) $item->shortlabel;
                    }
                    return isset( $item->title ) ? (string) $item->title : (string) $fieldid;
                }
            }
        }
        return (string) $fieldid;
    }

    public function generateSafeFileName( $filename ) {
        $filename = sanitize_file_name( strtolower( wp_strip_all_tags( (string) $filename ) ) );
        $filename = preg_replace( '/[^a-z0-9_\-]/', '_', $filename );
        $filename = trim( (string) preg_replace( '/_+/', '_', $filename ), '_' );
        return '' !== $filename ? $filename : 'export';
    }

    /**
     * Whether PII (IP address & email) should be included in CSV exports and reports.
     *
     * @return bool
     */
    protected function should_include_pii_in_csv() {
        $val = ( 'true' === (string) $this->get_gdpr_option( 'include_pii_csv', CP_POLLS_DEFAULT_GDPR_INCLUDE_PII_CSV ) );
        return (bool) apply_filters( 'cppolls_include_pii_in_csv', $val );
    }

    /**
     * Export filtered poll submissions to UTF-8 CSV (protected by capability + nonce + prepared SQL).
     */
    public function export_csv() {
        if ( ! is_admin() || ! $this->is_administrator() ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to export data.', 'cp-polls' ), 403 );
        }

        $nonce = isset( $_GET['cppolls_csv_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['cppolls_csv_nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'cppolls_export_csv' ) ) {
            wp_die( esc_html__( 'Security check failed (invalid export nonce). Please return to the page and try again.', 'cp-polls' ), 403 );
        }

        global $wpdb;

        $this->setId( $this->get_param( 'cal', 'get' ) );
        $form = array();
        if ( $this->item > 0 ) {
            $decoded = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
            if ( is_array( $decoded ) && isset( $decoded[0] ) && is_array( $decoded[0] ) ) {
                $form = $decoded[0];
            }
        }

        $where_clauses = array( '1 = 1' );
        $where_args    = array();

        $search = sanitize_text_field( (string) $this->get_param( 'search', 'get' ) );
        if ( '' !== $search ) {
            $like            = '%' . $wpdb->esc_like( $search ) . '%';
            $where_clauses[] = '(data LIKE %s OR posted_data LIKE %s)';
            $where_args[]    = $like;
            $where_args[]    = $like;
        }

        $dfrom = sanitize_text_field( (string) $this->get_param( 'dfrom', 'get' ) );
        if ( $this->is_valid_ymd_date( $dfrom ) ) {
            $where_clauses[] = '`time` >= %s';
            $where_args[]    = $dfrom . ' 00:00:00';
        }

        $dto = sanitize_text_field( (string) $this->get_param( 'dto', 'get' ) );
        if ( $this->is_valid_ymd_date( $dto ) ) {
            $where_clauses[] = '`time` <= %s';
            $where_args[]    = $dto . ' 23:59:59';
        }

        if ( $this->item > 0 ) {
            $where_clauses[] = 'formid = %d';
            $where_args[]    = absint( $this->item );
        }

        $table = $wpdb->prefix . $this->table_messages;
        $sql   = "SELECT * FROM `{$table}` WHERE " . implode( ' AND ', $where_clauses ) . ' ORDER BY `time` DESC';
        if ( ! empty( $where_args ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $events = $wpdb->get_results( $wpdb->prepare( $sql, $where_args ) );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $events = $wpdb->get_results( $sql );
        }

        $include_pii = $this->should_include_pii_in_csv();
        $fields      = $include_pii
            ? array( 'Form', 'Time', 'IP Address', 'Email' )
            : array( 'Form', 'Time' );

        $values    = array();
        $form_name = $this->item > 0 ? (string) $this->get_option( 'form_name', '' ) : __( 'All Polls', 'cp-polls' );

        if ( is_array( $events ) ) {
            foreach ( $events as $event ) {
                $ip_display = $this->is_hashed_ip( $event->ipaddr ) ? '[hashed]' : (string) $event->ipaddr;
                $value      = $include_pii
                    ? array( $form_name, $event->time, $ip_display, $event->notifyto )
                    : array( $form_name, $event->time );

                $data = $this->decode_posted_data( $event->posted_data );
                $end  = count( $fields );
                for ( $i = 0; $i < $end; $i++ ) {
                    if ( isset( $data[ $fields[ $i ] ] ) ) {
                        $value[ $i ] = $data[ $fields[ $i ] ];
                        unset( $data[ $fields[ $i ] ] );
                    }
                }
                foreach ( $data as $k => $d ) {
                    if ( '_link' === substr( (string) $k, -5 ) ) {
                        continue;
                    }
                    $fields[] = $k;
                    $value[]  = $d;
                }
                $values[] = $value;
            }
        }

        $filename = $this->generateSafeFileName( $form_name ) . '_' . gmdate( 'Y_m_d' );

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '.csv"' );

        // Output UTF-8 BOM for Excel compatibility.
        echo "\xEF\xBB\xBF";
        $out = fopen( 'php://output', 'w' );
        if ( false !== $out ) {
            $header_row = array();
            foreach ( $fields as $f ) {
                $header_row[] = $this->encodeFormula( $this->get_form_field_label( $f, $form ) );
            }
            fputcsv( $out, $header_row );

            $col_count = count( $fields );
            foreach ( $values as $row_vals ) {
                $line = array();
                for ( $i = 0; $i < $col_count; $i++ ) {
                    $cell = isset( $row_vals[ $i ] ) ? $row_vals[ $i ] : '';
                    if ( is_array( $cell ) ) {
                        $cell = implode( ', ', $cell );
                    }
                    $line[] = $this->encodeFormula( (string) $cell );
                }
                fputcsv( $out, $line );
            }
            fclose( $out );
        }
        exit;
    }

    /**
     * Neutralize spreadsheet formula injection characters in CSV cells.
     *
     * @param string $text Raw cell text.
     * @return string
     */
    public function encodeFormula( $text ) {
        $text = (string) $text;
        $trim = ltrim( $text );
        if ( '' !== $trim && in_array( $trim[0], array( '=', '@', '+', '-', "\t", "\r", "\n" ), true ) ) {
            if ( '-' !== $trim[0] || ! is_numeric( $trim ) ) {
                return "'" . $text;
            }
        }
        return $text;
    }

    public function setId( $id ) {
        $this->item = absint( $id );
        $this->clear_option_cache();
    }

    public function translate_json( $str ) {
        $form_data = json_decode( $this->cleanJSON( $str ) );
        if ( ! is_array( $form_data ) || ! isset( $form_data[0], $form_data[1][0] ) ) {
            return (string) $str;
        }

        if ( isset( $form_data[1][0]->title ) ) {
            $form_data[1][0]->title = esc_html( __( (string) $form_data[1][0]->title, 'cp-polls' ) );
        }
        if ( isset( $form_data[1][0]->description ) ) {
            $form_data[1][0]->description = esc_html( __( (string) $form_data[1][0]->description, 'cp-polls' ) );
        }

        if ( is_array( $form_data[0] ) ) {
            $field_count = count( $form_data[0] );
            for ( $i = 0; $i < $field_count; $i++ ) {
                if ( ! is_object( $form_data[0][ $i ] ) ) {
                    continue;
                }
                if ( isset( $form_data[0][ $i ]->title ) ) {
                    $form_data[0][ $i ]->title = esc_html( __( (string) $form_data[0][ $i ]->title, 'cp-polls' ) );
                }
                if ( isset( $form_data[0][ $i ]->userhelpTooltip ) && is_string( $form_data[0][ $i ]->userhelpTooltip ) ) {
                    $form_data[0][ $i ]->userhelpTooltip = esc_html( __( $form_data[0][ $i ]->userhelpTooltip, 'cp-polls' ) );
                }
                if ( isset( $form_data[0][ $i ]->userhelp ) ) {
                    $form_data[0][ $i ]->userhelp = esc_html( __( (string) $form_data[0][ $i ]->userhelp, 'cp-polls' ) );
                }
                $ftype = isset( $form_data[0][ $i ]->ftype ) ? (string) $form_data[0][ $i ]->ftype : '';
                if ( in_array( $ftype, array( 'fradio', 'fcheck', 'fdropdown' ), true ) && ! empty( $form_data[0][ $i ]->choices ) && is_array( $form_data[0][ $i ]->choices ) ) {
                    $choice_count = count( $form_data[0][ $i ]->choices );
                    for ( $j = 0; $j < $choice_count; $j++ ) {
                        $form_data[0][ $i ]->choices[ $j ] = esc_html( __( (string) $form_data[0][ $i ]->choices[ $j ], 'cp-polls' ) );
                    }
                }
            }
        }

        $encoded = wp_json_encode( $form_data );
        return false !== $encoded ? $encoded : (string) $str;
    }

    /**
     * Build CSV payload for scheduled email reports (UTF-8, GDPR-aware).
     *
     * @param int    $formid    Poll ID.
     * @param string $form_name Poll name.
     * @return string
     */
    private function get_records_csv( $formid, $form_name = '' ) {
        global $wpdb;

        $formid       = absint( $formid );
        $last_sent_id = absint( get_option( 'CP_POLLS_last_sent_id_' . $formid, 0 ) );
        $msg_table    = $wpdb->prefix . $this->table_messages;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $events = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM `{$msg_table}` WHERE formid = %d AND id > %d ORDER BY id ASC",
                $formid,
                $last_sent_id
            )
        );

        if ( empty( $events ) ) {
            return '';
        }

        $this->setId( $formid );
        $decoded = json_decode( $this->cleanJSON( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
        $form    = ( is_array( $decoded ) && isset( $decoded[0] ) && is_array( $decoded[0] ) ) ? $decoded[0] : array();

        $include_pii = $this->should_include_pii_in_csv();
        $fields      = $include_pii
            ? array( 'Submission ID', 'Form', 'Time', 'IP Address', 'Email' )
            : array( 'Submission ID', 'Form', 'Time' );

        $values = array();
        foreach ( $events as $event ) {
            $ip_display   = $this->is_hashed_ip( $event->ipaddr ) ? '[hashed]' : (string) $event->ipaddr;
            $value        = $include_pii
                ? array( $event->id, $form_name, $event->time, $ip_display, $event->notifyto )
                : array( $event->id, $form_name, $event->time );
            $last_sent_id = absint( $event->id );
            $data         = $this->decode_posted_data( $event->posted_data );

            $end = count( $fields );
            for ( $i = 0; $i < $end; $i++ ) {
                if ( isset( $data[ $fields[ $i ] ] ) ) {
                    $value[ $i ] = $data[ $fields[ $i ] ];
                    unset( $data[ $fields[ $i ] ] );
                }
            }
            foreach ( $data as $k => $d ) {
                if ( '_link' === substr( (string) $k, -5 ) ) {
                    continue;
                }
                $fields[] = $k;
                $value[]  = $d;
            }
            $values[] = $value;
        }

        update_option( 'CP_POLLS_last_sent_id_' . $formid, $last_sent_id );

        $stream = fopen( 'php://temp', 'r+' );
        if ( false === $stream ) {
            return '';
        }
        fwrite( $stream, "\xEF\xBB\xBF" );

        $header_row = array();
        foreach ( $fields as $f ) {
            $header_row[] = $this->encodeFormula( $this->get_form_field_label( $f, $form ) );
        }
        fputcsv( $stream, $header_row );

        $col_count = count( $fields );
        foreach ( $values as $row_vals ) {
            $line = array();
            for ( $i = 0; $i < $col_count; $i++ ) {
                $cell = isset( $row_vals[ $i ] ) ? $row_vals[ $i ] : '';
                if ( is_array( $cell ) ) {
                    $cell = implode( ', ', $cell );
                }
                $line[] = $this->encodeFormula( (string) $cell );
            }
            fputcsv( $stream, $line );
        }

        rewind( $stream );
        $buffer = (string) stream_get_contents( $stream );
        fclose( $stream );

        return $buffer;
    }

    /**
     * Write CSV content to a non-public temporary file via wp_tempnam() for secure email attachment.
     *
     * @param string $prefix Safe filename prefix.
     * @param string $csv    CSV payload.
     * @return string Path to temp file, or empty string on failure.
     */
    private function create_temp_csv_file( $prefix, $csv ) {
        if ( ! function_exists( 'wp_tempnam' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $safe_base = $this->generateSafeFileName( $prefix ) . '_' . gmdate( 'Y_m_d' ) . '.csv';
        $tmp_file  = wp_tempnam( $safe_base );
        if ( ! is_string( $tmp_file ) || '' === $tmp_file ) {
            return '';
        }
        // Rename with .csv suffix in the system temp dir so email clients recognize the MIME type.
        $csv_path = preg_replace( '/\.tmp$/', '.csv', $tmp_file );
        if ( $csv_path !== $tmp_file && @rename( $tmp_file, $csv_path ) ) {
            $tmp_file = $csv_path;
        }
        if ( false === file_put_contents( $tmp_file, $csv ) ) {
            @unlink( $tmp_file );
            return '';
        }
        return $tmp_file;
    }

    /**
     * WP-Cron callback for global and per-poll scheduled CSV reports.
     * Eliminates public /wp-content/uploads/ CSV exposure and removes temp files immediately after sending.
     */
    public function run_scheduled_reports() {
        global $wpdb;

        $items_table = $wpdb->prefix . $this->table_items;

        // 1. Global reports across all polls.
        $global_enable = get_option( 'CP_POLLS_rep_enable', 'no' );
        $global_days   = max( 1, absint( get_option( 'CP_POLLS_rep_days', 1 ) ) );
        $global_emails = $this->sanitize_email_list( (string) get_option( 'CP_POLLS_rep_emails', '' ) );

        if ( 'yes' === $global_enable && '' !== $global_emails ) {
            $verify_after = gmdate( 'Y-m-d H:i:s', time() - ( $global_days * DAY_IN_SECONDS ) );
            $last_sent    = (string) get_option( 'CP_POLLS_last_sent0', '' );

            if ( '' === $last_sent || $last_sent < $verify_after ) {
                $rep_hour = min( 23, absint( get_option( 'CP_POLLS_rep_hour', 0 ) ) );
                update_option( 'CP_POLLS_last_sent0', gmdate( 'Y-m-d ' ) . sprintf( '%02d:00:00', $rep_hour ) );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $forms       = $wpdb->get_results( "SELECT id, form_name FROM `{$items_table}`" );
                $attachments = array();
                $text        = '';

                try {
                    if ( is_array( $forms ) ) {
                        foreach ( $forms as $form ) {
                            $csv = $this->get_records_csv( $form->id, $form->form_name );
                            if ( '' !== $csv ) {
                                $row_count = max( 0, substr_count( $csv, "\n" ) - 1 );
                                $text     .= sprintf( "- %d submissions from %s\n", $row_count, $form->form_name );
                                $tmp_path  = $this->create_temp_csv_file( $form->form_name, $csv );
                                if ( '' !== $tmp_path ) {
                                    $attachments[] = $tmp_path;
                                }
                            }
                        }
                    }

                    if ( ! empty( $attachments ) ) {
                        $from_email = sanitize_email( (string) get_option( 'CP_POLLS_fp_from_email', get_option( 'admin_email', '' ) ) );
                        $format     = get_option( 'CP_POLLS_rep_emailformat', 'text' );
                        $headers    = array();
                        if ( '' !== $from_email ) {
                            $headers[] = 'From: ' . $from_email;
                        }
                        $headers[] = ( 'html' === $format )
                            ? 'Content-Type: text/html; charset=UTF-8'
                            : 'Content-Type: text/plain; charset=UTF-8';

                        $body = (string) get_option( 'CP_POLLS_rep_message', '' );
                        $body = ( 'html' === $format ) ? $body . '<br />' . nl2br( esc_html( $text ) ) : $body . "\n" . $text;

                        wp_mail(
                            $global_emails,
                            sanitize_text_field( (string) get_option( 'CP_POLLS_rep_subject', 'Submissions report' ) ),
                            $body,
                            $headers,
                            $attachments
                        );
                    }
                } finally {
                    foreach ( $attachments as $file ) {
                        if ( is_string( $file ) && file_exists( $file ) ) {
                            @unlink( $file );
                        }
                    }
                }
            }
        }

        // 2. Per-poll reports.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $forms = $wpdb->get_results( "SELECT id, form_name, fp_from_email, rep_days, rep_hour, rep_emails, rep_subject, rep_emailformat, rep_message, rep_enable FROM `{$items_table}` WHERE rep_emails <> '' AND rep_enable = 'yes'" );
        if ( ! is_array( $forms ) ) {
            return;
        }

        foreach ( $forms as $form ) {
            $formid       = absint( $form->id );
            $days         = max( 1, absint( $form->rep_days ) );
            $verify_after = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
            $last_sent    = (string) get_option( 'CP_POLLS_last_sent' . $formid, '' );

            if ( '' !== $last_sent && $last_sent >= $verify_after ) {
                continue;
            }

            $rep_hour = min( 23, absint( $form->rep_hour ) );
            update_option( 'CP_POLLS_last_sent' . $formid, gmdate( 'Y-m-d ' ) . sprintf( '%02d:00:00', $rep_hour ) );

            $recipients = $this->sanitize_email_list( (string) $form->rep_emails );
            if ( '' === $recipients ) {
                continue;
            }

            $csv = $this->get_records_csv( $formid, $form->form_name );
            if ( '' === $csv ) {
                continue;
            }

            $tmp_path = $this->create_temp_csv_file( $form->form_name, $csv );
            if ( '' === $tmp_path ) {
                continue;
            }

            try {
                $from_email = sanitize_email( (string) $form->fp_from_email );
                $headers    = array();
                if ( '' !== $from_email ) {
                    $headers[] = 'From: ' . $from_email;
                }
                $headers[] = ( 'html' === $form->rep_emailformat )
                    ? 'Content-Type: text/html; charset=UTF-8'
                    : 'Content-Type: text/plain; charset=UTF-8';

                wp_mail(
                    $recipients,
                    sanitize_text_field( (string) $form->rep_subject ),
                    (string) $form->rep_message,
                    $headers,
                    array( $tmp_path )
                );
            } finally {
                if ( file_exists( $tmp_path ) ) {
                    @unlink( $tmp_path );
                }
            }
        }
    }

    /* =========================================================================
     * GDPR / WordPress Core Privacy API & Retention Helpers
     * ========================================================================= */

    /**
     * Anonymize PII in selected submission rows while preserving aggregate poll choice counts.
     *
     * @param int[] $row_ids Array of message row IDs.
     * @return int Number of rows anonymized.
     */
    public function anonymize_message_rows( $row_ids ) {
        global $wpdb;

        $ids = array_values( array_filter( array_map( 'absint', (array) $row_ids ) ) );
        if ( empty( $ids ) ) {
            return 0;
        }

        $msg_table    = $wpdb->prefix . $this->table_messages;
        $items_table  = $wpdb->prefix . $this->table_items;
        $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, formid, posted_data FROM `{$msg_table}` WHERE id IN ({$placeholders})", $ids ) );
        if ( empty( $rows ) ) {
            return 0;
        }

        // Cache poll field schemas by formid so we keep choice answers and scrub free-text/email PII.
        $schema_cache = array();
        $updated      = 0;

        foreach ( $rows as $row ) {
            $fid = absint( $row->formid );
            if ( ! isset( $schema_cache[ $fid ] ) ) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $raw_struct           = (string) $wpdb->get_var( $wpdb->prepare( "SELECT form_structure FROM `{$items_table}` WHERE id = %d", $fid ) );
                $decoded_struct       = json_decode( $this->cleanJSON( $raw_struct ) );
                $field_map            = array();
                if ( is_array( $decoded_struct ) && isset( $decoded_struct[0] ) && is_array( $decoded_struct[0] ) ) {
                    foreach ( $decoded_struct[0] as $field_obj ) {
                        if ( is_object( $field_obj ) && isset( $field_obj->name ) ) {
                            $field_map[ (string) $field_obj->name ] = array(
                                'ftype' => isset( $field_obj->ftype ) ? (string) $field_obj->ftype : '',
                                'title' => isset( $field_obj->title ) ? (string) $field_obj->title : (string) $field_obj->name,
                            );
                        }
                    }
                }
                $schema_cache[ $fid ] = $field_map;
            }

            $field_map = $schema_cache[ $fid ];
            $params    = $this->decode_posted_data( $row->posted_data );
            $cleaned   = array();
            $new_data  = '';

            foreach ( $params as $k => $val ) {
                if ( '_link' === substr( (string) $k, -5 ) || '_url' === substr( (string) $k, -4 ) ) {
                    continue;
                }
                if ( '_gdpr_consent' === $k ) {
                    $cleaned[ $k ] = $val;
                    continue;
                }
                $ftype = isset( $field_map[ $k ]['ftype'] ) ? $field_map[ $k ]['ftype'] : '';
                $title = isset( $field_map[ $k ]['title'] ) ? $field_map[ $k ]['title'] : (string) $k;

                // Preserve choice-based poll answers (radio, checkbox, dropdown) so vote tallies remain accurate.
                if ( in_array( $ftype, array( 'fradio', 'fcheck', 'fdropdown' ), true ) ) {
                    $cleaned[ $k ] = $val;
                    $new_data     .= $title . ': ' . ( is_array( $val ) ? implode( ', ', $val ) : (string) $val ) . "\n\n";
                }
            }

            $cleaned['_gdpr_anonymized'] = current_time( 'mysql' );
            if ( '' === $new_data ) {
                $new_data = __( '[Anonymized]', 'cp-polls' ) . "\n";
            }

            $res = $wpdb->update(
                $msg_table,
                array(
                    'ipaddr'      => '',
                    'notifyto'    => '',
                    'data'        => $new_data,
                    'posted_data' => $this->encode_posted_data( $cleaned ),
                ),
                array( 'id' => absint( $row->id ) ),
                array( '%s', '%s', '%s', '%s' ),
                array( '%d' )
            );
            if ( false !== $res ) {
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Daily WP-Cron task for automatic GDPR data retention cleanup.
     */
    public function run_gdpr_retention_cleanup() {
        global $wpdb;

        $days = absint( $this->get_gdpr_option( 'retention_days', CP_POLLS_DEFAULT_GDPR_RETENTION_DAYS ) );
        if ( $days <= 0 ) {
            return;
        }

        $action    = (string) $this->get_gdpr_option( 'retention_action', CP_POLLS_DEFAULT_GDPR_RETENTION_ACTION );
        $cutoff    = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
        $msg_table = $wpdb->prefix . $this->table_messages;

        if ( 'delete' === $action ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query( $wpdb->prepare( "DELETE FROM `{$msg_table}` WHERE `time` < %s", $cutoff ) );
            return;
        }

        // Default: anonymize PII in batches while keeping aggregate vote counts intact.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT id FROM `{$msg_table}` WHERE `time` < %s AND (ipaddr <> '' OR notifyto <> '') LIMIT 500",
                $cutoff
            )
        );
        if ( ! empty( $ids ) ) {
            $this->anonymize_message_rows( $ids );
        }
    }

    /**
     * Register WordPress Core Personal Data Exporter.
     *
     * @param array $exporters Registered exporters.
     * @return array
     */
    public function register_privacy_exporter( $exporters ) {
        $exporters['cp-polls'] = array(
            'exporter_friendly_name' => __( 'CP Polls Submissions', 'cp-polls' ),
            'callback'               => array( $this, 'privacy_exporter' ),
        );
        return $exporters;
    }

    /**
     * Export personal poll data matching an email address (Tools -> Export Personal Data).
     *
     * @param string $email_address User email address.
     * @param int    $page          Pagination page.
     * @return array
     */
    public function privacy_exporter( $email_address, $page = 1 ) {
        global $wpdb;

        $email = sanitize_email( (string) $email_address );
        if ( '' === $email ) {
            return array(
                'data' => array(),
                'done' => true,
            );
        }

        $per_page  = 100;
        $offset    = ( max( 1, absint( $page ) ) - 1 ) * $per_page;
        $msg_table = $wpdb->prefix . $this->table_messages;
        $like      = '%' . $wpdb->esc_like( $email ) . '%';

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM `{$msg_table}` WHERE notifyto = %s OR posted_data LIKE %s ORDER BY id ASC LIMIT %d OFFSET %d",
                $email,
                $like,
                $per_page,
                $offset
            )
        );

        $export_items = array();
        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $item_data = array(
                    array(
                        'name'  => __( 'Submission ID', 'cp-polls' ),
                        'value' => (string) absint( $row->id ),
                    ),
                    array(
                        'name'  => __( 'Poll ID', 'cp-polls' ),
                        'value' => (string) absint( $row->formid ),
                    ),
                    array(
                        'name'  => __( 'Submission Date', 'cp-polls' ),
                        'value' => (string) $row->time,
                    ),
                );
                if ( '' !== $row->notifyto ) {
                    $item_data[] = array(
                        'name'  => __( 'Email Address', 'cp-polls' ),
                        'value' => (string) $row->notifyto,
                    );
                }
                if ( '' !== $row->ipaddr && ! $this->is_hashed_ip( $row->ipaddr ) ) {
                    $item_data[] = array(
                        'name'  => __( 'IP Address', 'cp-polls' ),
                        'value' => (string) $row->ipaddr,
                    );
                }
                if ( '' !== trim( (string) $row->data ) ) {
                    $item_data[] = array(
                        'name'  => __( 'Submitted Responses', 'cp-polls' ),
                        'value' => trim( (string) $row->data ),
                    );
                }

                $export_items[] = array(
                    'group_id'    => 'cp-polls-submissions',
                    'group_label' => __( 'CP Polls Submissions', 'cp-polls' ),
                    'item_id'     => 'cp-polls-' . absint( $row->id ),
                    'data'        => $item_data,
                );
            }
        }

        return array(
            'data' => $export_items,
            'done' => ( ! is_array( $rows ) || count( $rows ) < $per_page ),
        );
    }

    /**
     * Register WordPress Core Personal Data Eraser.
     *
     * @param array $erasers Registered erasers.
     * @return array
     */
    public function register_privacy_eraser( $erasers ) {
        $erasers['cp-polls'] = array(
            'eraser_friendly_name' => __( 'CP Polls Submissions', 'cp-polls' ),
            'callback'             => array( $this, 'privacy_eraser' ),
        );
        return $erasers;
    }

    /**
     * Erase or anonymize personal poll data matching an email address (Tools -> Erase Personal Data).
     *
     * @param string $email_address User email address.
     * @param int    $page          Pagination page.
     * @return array
     */
    public function privacy_eraser( $email_address, $page = 1 ) {
        global $wpdb;

        $email = sanitize_email( (string) $email_address );
        if ( '' === $email ) {
            return array(
                'items_removed'  => false,
                'items_retained' => false,
                'messages'       => array(),
                'done'           => true,
            );
        }

        $per_page  = 100;
        $msg_table = $wpdb->prefix . $this->table_messages;
        $like      = '%' . $wpdb->esc_like( $email ) . '%';

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT id FROM `{$msg_table}` WHERE notifyto = %s OR posted_data LIKE %s ORDER BY id ASC LIMIT %d",
                $email,
                $like,
                $per_page
            )
        );

        if ( empty( $ids ) ) {
            return array(
                'items_removed'  => false,
                'items_retained' => false,
                'messages'       => array(),
                'done'           => true,
            );
        }

        $mode     = (string) $this->get_gdpr_option( 'erasure_mode', CP_POLLS_DEFAULT_GDPR_ERASURE_MODE );
        $removed  = false;
        $retained = false;
        $messages = array();

        if ( 'delete' === $mode ) {
            $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM `{$msg_table}` WHERE id IN ({$placeholders})", $ids ) );
            $removed = ( $deleted > 0 );
        } else {
            $anonymized = $this->anonymize_message_rows( $ids );
            $removed    = ( $anonymized > 0 );
            $retained   = ( $anonymized > 0 );
            if ( $anonymized > 0 ) {
                $messages[] = __( 'Personal information (IP address, email, and free-text fields) was erased from CP Polls submissions while preserving anonymized aggregate poll choices.', 'cp-polls' );
            }
        }

        return array(
            'items_removed'  => $removed,
            'items_retained' => $retained,
            'messages'       => $messages,
            'done'           => ( count( $ids ) < $per_page ),
        );
    }

    /**
     * Provide suggested GDPR Privacy Policy text under Settings -> Privacy -> Policy Guide.
     */
    public function add_privacy_policy_content() {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
            return;
        }

        $ip_mode        = (string) $this->get_gdpr_option( 'ip_mode', CP_POLLS_DEFAULT_GDPR_IP_MODE );
        $cookie_days    = max( 1, absint( $this->get_gdpr_option( 'cookie_days', CP_POLLS_DEFAULT_GDPR_COOKIE_DAYS ) ) );
        $retention_days = absint( $this->get_gdpr_option( 'retention_days', CP_POLLS_DEFAULT_GDPR_RETENTION_DAYS ) );

        $ip_descriptions = array(
            'none'      => __( 'We do not store visitor IP addresses when votes are submitted.', 'cp-polls' ),
            'hash'      => __( 'To prevent duplicate voting without storing personal IP addresses, we store an irreversible, site-salted cryptographic hash of the voter IP address.', 'cp-polls' ),
            'anonymize' => __( 'Visitor IP addresses are anonymized (truncated) before storage.', 'cp-polls' ),
            'full'      => __( 'Visitor IP addresses may be recorded alongside poll responses to prevent duplicate voting.', 'cp-polls' ),
        );
        $ip_text = isset( $ip_descriptions[ $ip_mode ] ) ? $ip_descriptions[ $ip_mode ] : $ip_descriptions['hash'];

        $retention_text = $retention_days > 0
            ? sprintf(
                /* translators: %d: number of days */
                __( 'Poll submission records older than %d days are automatically processed according to our retention policy.', 'cp-polls' ),
                $retention_days
            )
            : __( 'Poll responses are retained until manually deleted or anonymized by site administrators.', 'cp-polls' );

        $content  = '<h3>' . esc_html__( 'Polls and Voting (CP Polls)', 'cp-polls' ) . '</h3>';
        $content .= '<p>' . esc_html__( 'When you submit a vote through a poll on this website, we collect your selected poll choices and any optional fields you enter (such as an email address, if included on the form).', 'cp-polls' ) . '</p>';
        $content .= '<p>' . esc_html( $ip_text ) . '</p>';
        $content .= '<p>' . esc_html(
            sprintf(
                /* translators: %d: cookie duration in days */
                __( 'When cookie-based vote limiting is enabled on a poll, a functional cookie is stored in your browser for %d days solely to remember that you have already voted.', 'cp-polls' ),
                $cookie_days
            )
        ) . '</p>';
        $content .= '<p>' . esc_html( $retention_text ) . '</p>';

        wp_add_privacy_policy_content(
            'CP Polls',
            wp_kses_post( $content )
        );
    }
}
