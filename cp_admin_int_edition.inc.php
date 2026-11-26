<?php

if ( ! defined( 'ABSPATH' ) || ! is_admin() || ! $this->is_administrator() ) {
    wp_die( esc_html__( 'Direct access not allowed.', 'cp-polls' ), 403 );
}

$nonce          = wp_create_nonce( 'cfpoll_update_actions_post' );
$cpid           = 'CP_POLLS';
$plugslug       = $this->menu_parameter;
$saved_contents = $this->get_custom_css();
$back_url       = admin_url( 'options-general.php?page=' . $plugslug );
?>
<div class="wrap cppolls-admin">
    <form method="post" action="" name="cpformconf">
        <input name="rsave" type="hidden" value="<?php echo esc_attr( $nonce ); ?>" />
        <input name="<?php echo esc_attr( $cpid ); ?>_post_edition" type="hidden" value="1" />
        <input name="cfwpp_edit" type="hidden" value="css" />

        <div class="cpp-topbar">
            <div class="cpp-topbar-left">
                <a class="cpp-back-link" href="<?php echo esc_url( $back_url ); ?>">
                    <span class="dashicons dashicons-arrow-left-alt2"></span>
                    <?php esc_html_e( 'Polls', 'cp-polls' ); ?>
                </a>
                <div>
                    <h1 class="cpp-topbar-title"><?php esc_html_e( 'Custom Poll Styles (CSS)', 'cp-polls' ); ?></h1>
                    <p class="cpp-topbar-subtitle"><?php esc_html_e( 'Preserved across plugin updates and loaded safely via wp_add_inline_style().', 'cp-polls' ); ?></p>
                </div>
            </div>
            <div class="cpp-topbar-right">
                <button type="submit" name="submit" class="button button-primary cpp-icon-label">
                    <span class="dashicons dashicons-saved"></span>
                    <?php esc_html_e( 'Save CSS', 'cp-polls' ); ?>
                </button>
            </div>
        </div>

        <?php if ( 'saved' === $this->last_save_status ) : ?>
            <div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Custom CSS saved.', 'cp-polls' ); ?></strong></p></div>
        <?php elseif ( 'error' === $this->last_save_status ) : ?>
            <div class="notice notice-error is-dismissible"><p><strong><?php echo esc_html( $this->last_save_error ); ?></strong></p></div>
        <?php endif; ?>

        <div class="cpp-card">
            <div class="cpp-card-header">
                <h2><span class="dashicons dashicons-art"></span> <?php esc_html_e( 'CSS Editor', 'cp-polls' ); ?></h2>
                <span class="cpp-help"><?php esc_html_e( 'Tip: Scope selectors under .cppolls-wrap (e.g., .cppolls-wrap .pbSubmit { ... })', 'cp-polls' ); ?></span>
            </div>
            <div class="cpp-card-body">
                <textarea name="editionarea" id="editionarea" class="large-text code" rows="20"><?php echo esc_textarea( $saved_contents ); ?></textarea>
            </div>
            <div class="cpp-card-footer">
                <a class="button" href="<?php echo esc_url( $back_url ); ?>"><?php esc_html_e( 'Back to Polls', 'cp-polls' ); ?></a>
                <button type="submit" name="submit" id="submit" class="button button-primary"><?php esc_html_e( 'Save CSS', 'cp-polls' ); ?></button>
            </div>
        </div>
    </form>
</div>
