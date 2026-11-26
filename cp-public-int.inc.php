<?php
if ( ! defined( 'ABSPATH' ) || ! defined( 'CP_AUTH_INCLUDE' ) ) {
    exit;
}

$alreadyvoted     = isset( $alreadyvoted ) ? (bool) $alreadyvoted : ( $this->has_already_voted() || ( isset( $results ) && '1' === (string) $results ) );
$counter_suffix   = '_' . absint( $this->print_counter );
$form_id_attr     = $this->prefix . '_pform' . $counter_suffix;
$results_id_attr  = $this->prefix . '_presults' . $counter_suffix;
$captcha_enabled  = ( 'false' !== $this->get_option( 'cv_enable_captcha', CP_POLLS_DEFAULT_cv_enable_captcha ) );
$consent_enabled  = $this->get_effective_consent_enabled();
$endpoint_url     = trailingslashit( home_url( '/' ) );
$structure_json   = $this->cleanJSON( $this->translate_json( $this->get_option( 'form_structure', CP_POLLS_DEFAULT_form_structure ) ) );
$structure_json   = str_replace( array( "\r", "\n" ), '', $structure_json );

$captcha_img_url = '';
if ( $captcha_enabled ) {
    $captcha_img_url = add_query_arg(
        array(
            $this->prefix . '_captcha' => 'captcha',
            'cp_poll_id'               => absint( $this->item ),
            'cp_token'                 => isset( $captcha_token ) ? $captcha_token : '',
        ),
        $endpoint_url
    );
}
?>
<div class="cppolls-wrap">
    <div id="cpresults<?php echo esc_attr( $counter_suffix ); ?>" class="cppolls-results-container">
        <div id="<?php echo esc_attr( $results_id_attr ); ?>" class="cppolls-results"></div>
    </div>

    <form<?php echo $alreadyvoted ? ' style="display:none;"' : ''; ?>
        class="cpp_form no-prefetch"
        name="<?php echo esc_attr( $form_id_attr ); ?>"
        id="<?php echo esc_attr( $form_id_attr ); ?>"
        action="<?php echo esc_url( $endpoint_url ); ?>"
        method="post"
        enctype="multipart/form-data"
        data-cppolls-autoload="<?php echo $alreadyvoted ? '1' : '0'; ?>">

        <input type="hidden" name="cp_pform_psequence" value="<?php echo esc_attr( $counter_suffix ); ?>" />
        <input type="hidden" name="<?php echo esc_attr( $this->prefix ); ?>_pform_process" value="1" />
        <input type="hidden" name="<?php echo esc_attr( $this->prefix ); ?>_id" value="<?php echo absint( $this->item ); ?>" />
        <input type="hidden" name="cp_ref_page" value="<?php echo esc_attr( $endpoint_url ); ?>" />
        <?php if ( $captcha_enabled ) : ?>
        <input type="hidden" name="cp_captcha_token" value="<?php echo esc_attr( isset( $captcha_token ) ? $captcha_token : '' ); ?>" />
        <?php endif; ?>
        <input type="hidden" name="form_structure<?php echo esc_attr( $counter_suffix ); ?>" id="form_structure<?php echo esc_attr( $counter_suffix ); ?>" size="180" value="<?php echo esc_attr( $structure_json ); ?>" />

        <div id="fbuilder" class="cppolls-fbuilder">
            <div id="fbuilder<?php echo esc_attr( $counter_suffix ); ?>">
                <div id="formheader<?php echo esc_attr( $counter_suffix ); ?>"></div>
                <div id="fieldlist<?php echo esc_attr( $counter_suffix ); ?>"></div>
            </div>
        </div>

        <?php if ( $consent_enabled ) : ?>
            <?php
            $raw_consent_text = $this->get_effective_consent_text();
            $privacy_url      = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
            $policy_link_html = '' !== $privacy_url
                ? '<a href="' . esc_url( $privacy_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'cp-polls' ) . '</a>'
                : esc_html__( 'Privacy Policy', 'cp-polls' );
            $consent_html = str_replace( '{privacy_policy}', $policy_link_html, esc_html( $raw_consent_text ) );
            ?>
            <div id="cppolls_gdpr_consent<?php echo esc_attr( $counter_suffix ); ?>" class="cppolls-gdpr-consent">
                <label class="cppolls-consent-label">
                    <input type="checkbox" name="cppolls_gdpr_consent" value="1" required="required" />
                    <span><?php echo wp_kses( $consent_html, array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ); ?></span>
                </label>
                <div class="cppolls-field-error cppolls-consent-error" style="display:none;" role="alert"></div>
            </div>
        <?php endif; ?>

        <div id="cpcaptchalayer<?php echo esc_attr( $counter_suffix ); ?>" class="cpcaptchalayer cppolls-captcha-source">
            <?php if ( $captcha_enabled ) : ?>
                <div class="cppolls-captcha-box">
                    <label class="cppolls-captcha-label" for="hdcaptcha_<?php echo esc_attr( $this->prefix ); ?>_post<?php echo esc_attr( $counter_suffix ); ?>">
                        <?php esc_html_e( 'Security verification', 'cp-polls' ); ?>
                    </label>
                    <div class="cppolls-captcha-media">
                        <img src="<?php echo esc_url( $captcha_img_url ); ?>"
                             data-base-src="<?php echo esc_attr( $captcha_img_url ); ?>"
                             id="captchaimg<?php echo esc_attr( $counter_suffix ); ?>"
                             alt="<?php esc_attr_e( 'Security code', 'cp-polls' ); ?>"
                             class="skip-lazy cppolls-captcha-img" />
                        <button type="button"
                                class="cppolls-captcha-refresh"
                                data-cppolls-refresh-captcha="<?php echo esc_attr( $counter_suffix ); ?>"
                                title="<?php esc_attr_e( 'Generate a new security code', 'cp-polls' ); ?>">
                            &#8635; <?php esc_html_e( 'Refresh', 'cp-polls' ); ?>
                        </button>
                    </div>
                    <div class="dfield cppolls-captcha-input-wrap">
                        <input type="text"
                               size="20"
                               autocomplete="off"
                               placeholder="<?php esc_attr_e( 'Enter the letters shown above', 'cp-polls' ); ?>"
                               name="hdcaptcha_<?php echo esc_attr( $this->prefix ); ?>_post"
                               id="hdcaptcha_<?php echo esc_attr( $this->prefix ); ?>_post<?php echo esc_attr( $counter_suffix ); ?>"
                               value="" />
                        <div class="cppolls-field-error cpefb_error message"
                             id="hdcaptcha_error<?php echo esc_attr( $counter_suffix ); ?>"
                             role="alert"
                             style="display:none;">
                            <?php echo esc_html( $this->get_option( 'cv_text_enter_valid_captcha', CP_POLLS_DEFAULT_cv_text_enter_valid_captcha ) ); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div id="cp_subbtn<?php echo esc_attr( $counter_suffix ); ?>" class="cp_subbtn"><?php echo esc_html( $button_label ); ?></div>
        <div class="clearer"></div>

        <?php
        $option_private = $this->get_option( 'poll_private_reports', CP_POLLS_POLL_PRIVATE_REPORTS );
        $option_seeres  = $this->get_option( 'poll_see_results', CP_POLLS_POLL_SEE_RESULTS );
        if ( ! $alreadyvoted && ( 'false' === $option_private || '' === $option_private ) && ( 'true' === $option_seeres || '' === $option_seeres ) ) :
            $seeres_label = (string) $this->get_option( 'poll_text_seeres', CP_POLLS_POLL_TEXT_SEERES );
            $seeres_label = '' === $seeres_label ? CP_POLLS_POLL_TEXT_SEERES : $seeres_label;
            ?>
            <div class="cpseeresults">
                <button type="button" class="cpseeresultstext cppolls-link-btn" data-cppolls-see-results="1">
                    <?php echo esc_html( $seeres_label ); ?>
                </button>
            </div>
        <?php endif; ?>
    </form>
</div>
