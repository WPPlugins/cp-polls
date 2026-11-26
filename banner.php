<?php
/**
 * CodePeople Review Banner — Modernized, GDPR-safe (zero external requests),
 * capability-gated, and properly hooked to admin_init + admin_notices.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $codepeople_promote_banner_plugins;
if ( empty( $codepeople_promote_banner_plugins ) || ! is_array( $codepeople_promote_banner_plugins ) ) {
    $codepeople_promote_banner_plugins = array();
}

if ( ! function_exists( 'codepeople_handle_promote_banner_action' ) ) {
    /**
     * Process review banner dismissal before output begins.
     */
    function codepeople_handle_promote_banner_action() {
        global $codepeople_promote_banner_plugins;

        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( empty( $codepeople_promote_banner_plugins ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
            return;
        }
        if ( empty( $_POST['codepeople_promote_banner_nonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST['codepeople_promote_banner_nonce'] ) );
        if ( ! wp_verify_nonce( $nonce, 'codepeople_promote_banner_action' ) ) {
            return;
        }

        $slug = isset( $_POST['codepeople_promote_banner_plugin'] )
            ? sanitize_key( wp_unslash( $_POST['codepeople_promote_banner_plugin'] ) )
            : '';

        if ( '' === $slug || empty( $codepeople_promote_banner_plugins[ $slug ] ) ) {
            return;
        }

        $action = isset( $_POST['codepeople_promote_banner_action'] )
            ? sanitize_key( wp_unslash( $_POST['codepeople_promote_banner_action'] ) )
            : 'no-thanks';

        if ( 'remind-later' === $action ) {
            // Defer banner for another 14 days.
            set_transient( 'codepeople_promote_banner_' . $slug, time() + ( 7 * DAY_IN_SECONDS ), 0 );
        } else {
            // Permanently dismiss.
            set_transient( 'codepeople_promote_banner_' . $slug, -1, 0 );
        }

        if ( 'set-review' === $action && ! empty( $codepeople_promote_banner_plugins[ $slug ]['plugin_url'] ) ) {
            wp_safe_redirect( esc_url_raw( $codepeople_promote_banner_plugins[ $slug ]['plugin_url'] ) );
            exit;
        }
    }
    add_action( 'admin_init', 'codepeople_handle_promote_banner_action' );
}

if ( ! function_exists( 'codepeople_add_promote_banner' ) ) {
    /**
     * Render a clean, accessible WordPress admin notice after 7 days of usage.
     */
    function codepeople_add_promote_banner() {
        global $codepeople_promote_banner_plugins;

        if ( empty( $codepeople_promote_banner_plugins ) || ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && in_array( $screen->base, array( 'post', 'site-editor' ), true ) ) {
            return;
        }

        $minimum_days = 7 * DAY_IN_SECONDS;
        $now          = time();

        foreach ( $codepeople_promote_banner_plugins as $plugin_slug => $plugin_data ) {
            $safe_slug = sanitize_key( (string) $plugin_slug );
            if ( '' === $safe_slug ) {
                continue;
            }

            $value = get_transient( 'codepeople_promote_banner_' . $safe_slug );
            if ( false === $value ) {
                set_transient( 'codepeople_promote_banner_' . $safe_slug, $now, 0 );
                continue;
            }

            $ts = (int) $value;
            if ( $ts > 0 && ( $now - $ts ) >= $minimum_days ) {
                $plugin_name = ! empty( $plugin_data['plugin_name'] ) ? (string) $plugin_data['plugin_name'] : 'CP Polls';
                $plugin_url  = ! empty( $plugin_data['plugin_url'] ) ? (string) $plugin_data['plugin_url'] : '';
                $nonce       = wp_create_nonce( 'codepeople_promote_banner_action' );
                ?>
                <style>
                    .codepeople-review-notice {
                        display: flex;
                        align-items: center;
                        gap: 16px;
                        padding: 14px 18px;
                        border-left-color: #2271b1;
                    }
                    .codepeople-review-notice__icon {
                        width: 44px;
                        height: 44px;
                        border-radius: 10px;
                        background: #eef5fb;
                        color: #2271b1;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        flex-shrink: 0;
                    }
                    .codepeople-review-notice__icon .dashicons {
                        font-size: 22px;
                        width: 22px;
                        height: 22px;
                    }
                    .codepeople-review-notice__body {
                        flex: 1;
                        min-width: 0;
                    }
                    .codepeople-review-notice__body p {
                        margin: 0 0 10px;
                        font-size: 13.5px;
                        line-height: 1.5;
                    }
                    .codepeople-review-notice__actions {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 8px;
                        align-items: center;
                    }
                    .codepeople-review-notice__actions form {
                        margin: 0;
                        display: inline-flex;
                    }
                    @media (max-width: 640px) {
                        .codepeople-review-notice {
                            flex-direction: column;
                            align-items: flex-start;
                        }
                    }
                </style>
                <div class="notice notice-info codepeople-review-notice" id="codepeople-review-banner">
                    <div class="codepeople-review-notice__icon" aria-hidden="true">
                        <span class="dashicons dashicons-star-filled"></span>
                    </div>
                    <div class="codepeople-review-notice__body">
                        <p>
                            <strong>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %s: plugin name */
                                        __( 'Enjoying %s?', 'cp-polls' ),
                                        $plugin_name
                                    )
                                );
                                ?>
                            </strong>
                            <?php esc_html_e( 'Its core features are free and actively maintained. A quick review on WordPress.org helps us keep improving it. Thank you!', 'cp-polls' ); ?>
                        </p>
                        <div class="codepeople-review-notice__actions">
                            <?php if ( '' !== $plugin_url ) : ?>
                                <form method="post">
                                    <input type="hidden" name="codepeople_promote_banner_plugin" value="<?php echo esc_attr( $safe_slug ); ?>" />
                                    <input type="hidden" name="codepeople_promote_banner_action" value="set-review" />
                                    <input type="hidden" name="codepeople_promote_banner_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                                    <button type="submit" class="button button-primary">
                                        <?php esc_html_e( 'Leave a Review', 'cp-polls' ); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post">
                                <input type="hidden" name="codepeople_promote_banner_plugin" value="<?php echo esc_attr( $safe_slug ); ?>" />
                                <input type="hidden" name="codepeople_promote_banner_action" value="remind-later" />
                                <input type="hidden" name="codepeople_promote_banner_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                                <button type="submit" class="button button-secondary">
                                    <?php esc_html_e( 'Remind Me Later', 'cp-polls' ); ?>
                                </button>
                            </form>
                            <form method="post">
                                <input type="hidden" name="codepeople_promote_banner_plugin" value="<?php echo esc_attr( $safe_slug ); ?>" />
                                <input type="hidden" name="codepeople_promote_banner_action" value="no-thanks" />
                                <input type="hidden" name="codepeople_promote_banner_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                                <button type="submit" class="button-link" style="color:#646970;">
                                    <?php esc_html_e( 'No Thanks', 'cp-polls' ); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php
                return;
            }
        }
    }
    add_action( 'admin_notices', 'codepeople_add_promote_banner' );
}
