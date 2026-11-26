<?php
/**
 * Optional Opt-In Deactivation Feedback Modal — Modernized & GDPR-Compliant.
 *
 * - Strictly opt-in: no personal data (email/site URL) is sent unless explicitly checked.
 * - Capability-checked (activate_plugins) + nonce-verified AJAX endpoint.
 * - Zero jQuery UI Dialog dependency; uses a clean modern modal overlay.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_enqueue_scripts', 'cpcppolls_feedback_insert_adminScripts', 1 );
add_action( 'wp_ajax_cpcppolls_feedback', 'cpcppolls_feedback' );

$cpcppolls_plugfile         = 'cp-polls.php';
$cpcppolls_plugslug         = 'cp-polls';
$cpcppolls_supportlink      = 'https://wordpress.dwbooster.com/support';
$cpcppolls_supportlink_full = $cpcppolls_supportlink . '?priority-support=yes';

if ( ! get_option( 'installed_' . $cpcppolls_plugslug, '' ) ) {
    update_option( 'installed_' . $cpcppolls_plugslug, time() );
}

function cpcppolls_feedback_insert_adminScripts( $hook ) {
    if ( 'plugins.php' === $hook && current_user_can( 'activate_plugins' ) ) {
        add_action( 'admin_footer', 'cpcppolls_feedback_javascript' );
    }
}

/**
 * AJAX handler for strictly opt-in deactivation feedback.
 */
function cpcppolls_feedback() {
    global $cpcppolls_plugfile, $cpcppolls_plugslug;

    if ( ! current_user_can( 'activate_plugins' ) ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }

    $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'cppolls-feedback' ) ) {
        wp_send_json_error( array( 'message' => 'Invalid nonce' ), 403 );
    }

    if ( ! function_exists( 'get_plugin_data' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $plugin_path  = dirname( __FILE__ ) . '/' . $cpcppolls_plugfile;
    $plugin_data  = file_exists( $plugin_path ) ? get_plugin_data( $plugin_path ) : array( 'Name' => 'CP Polls', 'Version' => '' );
    $installed_at = absint( get_option( 'installed_' . $cpcppolls_plugslug, 0 ) );
    $elapsed      = $installed_at > 0 ? max( 0, time() - $installed_at ) : 0;

    $answer = isset( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
    $opinfo = isset( $_POST['opinfo'] ) ? sanitize_text_field( wp_unslash( $_POST['opinfo'] ) ) : '';
    $oinfo  = isset( $_POST['oinfo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['oinfo'] ) ) : '';

    if ( '' === $answer || '-' === $answer ) {
        wp_send_json_success();
    }

    $data = array(
        'answer'      => $answer,
        'otherplugin' => $opinfo,
        'otherinfo'   => $oinfo,
        'plugin'      => isset( $plugin_data['Name'] ) ? (string) $plugin_data['Name'] : 'CP Polls',
        'pluginv'     => isset( $plugin_data['Version'] ) ? (string) $plugin_data['Version'] : '',
        'wordpress'   => get_bloginfo( 'version' ),
        'itime'       => $elapsed,
        'phpversion'  => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
    );

    // GDPR Privacy-by-Default: only include email & site URL when explicitly opted in.
    $share_contact = ( isset( $_POST['share_contact'] ) && '1' === (string) wp_unslash( $_POST['share_contact'] ) );
    if ( $share_contact ) {
        $current_user    = wp_get_current_user();
        $site_url        = home_url( '/' );
        $parsed_host     = wp_parse_url( $site_url, PHP_URL_HOST );
        $data['email']   = sanitize_email( $current_user->user_email );
        $data['website'] = is_string( $parsed_host ) ? $parsed_host : '';
        $data['url']     = esc_url_raw( $site_url );
    }

    wp_remote_post(
        'https://wordpress.dwbooster.com/licensesystem/debug-data.php',
        array(
            'body'    => $data,
            'timeout' => 5,
        )
    );

    wp_send_json_success();
}

/**
 * Render modern, accessible deactivation feedback modal on plugins.php.
 */
function cpcppolls_feedback_javascript() {
    global $cpcppolls_plugslug, $cpcppolls_supportlink, $cpcppolls_supportlink_full;
    $nonce = wp_create_nonce( 'cppolls-feedback' );
    ?>
    <style>
        .cpp-fb-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(2px);
            z-index: 100050;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .cpp-fb-backdrop.is-open {
            display: flex;
        }
        .cpp-fb-modal {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
            width: 100%;
            max-width: 540px;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1d2327;
        }
        .cpp-fb-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-bottom: 1px solid #eaecf0;
            background: #fbfcfd;
        }
        .cpp-fb-header h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cpp-fb-close {
            background: transparent;
            border: none;
            color: #646970;
            cursor: pointer;
            padding: 4px;
            border-radius: 6px;
            line-height: 1;
        }
        .cpp-fb-close:hover {
            background: #f0f0f1;
            color: #1d2327;
        }
        .cpp-fb-body {
            padding: 18px 20px;
        }
        .cpp-fb-intro {
            margin: 0 0 14px;
            font-size: 13.5px;
            color: #50575e;
        }
        .cpp-fb-option {
            display: block;
            border: 1px solid #eaecf0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .cpp-fb-option:hover {
            border-color: #b8d3eb;
            background: #f9fbfd;
        }
        .cpp-fb-option input[type="radio"] {
            margin-right: 8px;
        }
        .cpp-fb-detail {
            display: none;
            margin: 8px 0 0 24px;
        }
        .cpp-fb-detail input[type="text"],
        .cpp-fb-detail textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 10px;
            border: 1px solid #c3c4c7;
            border-radius: 6px;
            font-size: 13px;
        }
        .cpp-fb-help-box {
            padding: 10px 12px;
            background: #eef5fb;
            border: 1px solid rgba(34, 113, 177, 0.25);
            border-radius: 6px;
            font-size: 12.5px;
            color: #1d2327;
        }
        .cpp-fb-consent {
            display: none;
            margin-top: 14px;
            padding: 10px 12px;
            background: #f6f7f9;
            border-radius: 8px;
            font-size: 12.5px;
            color: #50575e;
        }
        .cpp-fb-consent label {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
        }
        .cpp-fb-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 14px 20px;
            border-top: 1px solid #eaecf0;
            background: #fbfcfd;
        }
        .cpp-fb-footer-right {
            display: flex;
            gap: 8px;
            align-items: center;
        }
    </style>

    <div class="cpp-fb-backdrop" id="cpp-feedback-modal" role="dialog" aria-modal="true" aria-labelledby="cpp-fb-title">
        <div class="cpp-fb-modal">
            <div class="cpp-fb-header">
                <h2 id="cpp-fb-title">
                    <span class="dashicons dashicons-chart-bar" style="color:#2271b1;"></span>
                    <?php esc_html_e( 'Quick Feedback — CP Polls', 'cp-polls' ); ?>
                </h2>
                <button type="button" class="cpp-fb-close" id="cpp-fb-close" aria-label="<?php esc_attr_e( 'Close', 'cp-polls' ); ?>">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
            <div class="cpp-fb-body">
                <p class="cpp-fb-intro"><?php esc_html_e( 'If you have a moment, let us know why you are deactivating CP Polls. Feedback is completely anonymous by default.', 'cp-polls' ); ?></p>
                <form id="cpfeedbackform">
                    <label class="cpp-fb-option">
                        <input type="radio" name="abcm_reason" value="no-work" />
                        <span><?php esc_html_e( "The plugin didn't work as expected", 'cp-polls' ); ?></span>
                        <div class="cpp-fb-detail" data-detail="no-work">
                            <div class="cpp-fb-help-box">
                                <strong><?php esc_html_e( 'We can help!', 'cp-polls' ); ?></strong>
                                <?php esc_html_e( 'We offer free support — feel free to open a ticket at', 'cp-polls' ); ?>
                                <a href="<?php echo esc_url( $cpcppolls_supportlink_full ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $cpcppolls_supportlink ); ?></a>.
                            </div>
                        </div>
                    </label>

                    <label class="cpp-fb-option">
                        <input type="radio" name="abcm_reason" value="temporary-deactivation" />
                        <span><?php esc_html_e( "It's a temporary deactivation (debugging)", 'cp-polls' ); ?></span>
                    </label>

                    <label class="cpp-fb-option">
                        <input type="radio" name="abcm_reason" value="better-plugin" />
                        <span><?php esc_html_e( 'I found another plugin', 'cp-polls' ); ?></span>
                        <div class="cpp-fb-detail" data-detail="better-plugin">
                            <input type="text" name="abcm_otherpinfo" placeholder="<?php esc_attr_e( 'Which plugin? (optional)', 'cp-polls' ); ?>" />
                        </div>
                    </label>

                    <label class="cpp-fb-option">
                        <input type="radio" name="abcm_reason" value="other" />
                        <span><?php esc_html_e( 'Other reason', 'cp-polls' ); ?></span>
                        <div class="cpp-fb-detail" data-detail="other">
                            <textarea name="abcm_otherinfo" rows="2" placeholder="<?php esc_attr_e( 'Tell us how we can improve (optional)', 'cp-polls' ); ?>"></textarea>
                        </div>
                    </label>

                    <div class="cpp-fb-consent" id="cpp-fb-consent-box">
                        <label>
                            <input type="checkbox" name="cpp_share_contact" value="1" />
                            <span><?php esc_html_e( 'Optional: Also share my admin email and site URL so support can follow up with me.', 'cp-polls' ); ?></span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="cpp-fb-footer">
                <a class="button-link" href="<?php echo esc_url( $cpcppolls_supportlink_full ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Get Free Support', 'cp-polls' ); ?>
                </a>
                <div class="cpp-fb-footer-right">
                    <button type="button" class="button" id="cpp-fb-cancel"><?php esc_html_e( 'Cancel', 'cp-polls' ); ?></button>
                    <button type="button" class="button button-primary" id="cpp-fb-submit"><?php esc_html_e( 'Skip & Deactivate', 'cp-polls' ); ?></button>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
    (function($) {
        'use strict';

        $(function() {
            var $deactivateLink = $('[data-slug="<?php echo esc_js( $cpcppolls_plugslug ); ?>"] .deactivate a');
            var $modal          = $('#cpp-feedback-modal');
            var $submitBtn      = $('#cpp-fb-submit');
            var $consentBox     = $('#cpp-fb-consent-box');
            var redirectUrl     = '';

            if (!$deactivateLink.length || !$modal.length) {
                return;
            }

            function closeModal() {
                $modal.removeClass('is-open');
            }

            $deactivateLink.on('click', function(e) {
                e.preventDefault();
                redirectUrl = $(this).attr('href') || '';
                $modal.addClass('is-open');
            });

            $('#cpp-fb-close, #cpp-fb-cancel').on('click', closeModal);
            $modal.on('click', function(e) {
                if (e.target === $modal[0]) {
                    closeModal();
                }
            });
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $modal.hasClass('is-open')) {
                    closeModal();
                }
            });

            $modal.on('change', 'input[name="abcm_reason"]', function() {
                var val = $(this).val();
                $modal.find('.cpp-fb-detail').hide();
                $modal.find('.cpp-fb-detail[data-detail="' + val + '"]').show();
                $consentBox.show();
                $submitBtn.text(<?php echo wp_json_encode( __( 'Submit & Deactivate', 'cp-polls' ) ); ?>);
            });

            $submitBtn.on('click', function() {
                var reason = $modal.find('input[name="abcm_reason"]:checked').val();
                if (!reason) {
                    window.location.href = redirectUrl;
                    return;
                }

                $submitBtn.prop('disabled', true).text(<?php echo wp_json_encode( __( 'Deactivating...', 'cp-polls' ) ); ?>);

                $.ajax({
                    type: 'POST',
                    url: window.ajaxurl,
                    timeout: 4000,
                    data: {
                        action: 'cpcppolls_feedback',
                        _wpnonce: <?php echo wp_json_encode( $nonce ); ?>,
                        answer: reason,
                        opinfo: $modal.find('input[name="abcm_otherpinfo"]').val() || '',
                        oinfo: $modal.find('textarea[name="abcm_otherinfo"]').val() || '',
                        share_contact: $modal.find('input[name="cpp_share_contact"]').is(':checked') ? '1' : '0'
                    }
                }).always(function() {
                    window.location.href = redirectUrl;
                });
            });
        });
    })(jQuery);
    </script>
    <?php
}
