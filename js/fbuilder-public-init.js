(function($) {
    'use strict';

    function showCaptchaError($form, suffix, prefix) {
        var $err = $('#hdcaptcha_error' + suffix);
        var $inp = $('#hdcaptcha_' + prefix + '_post' + suffix);
        if ($inp.length && $err.length) {
            $err.css('top', $inp.outerHeight());
            $err.css('display', 'inline');
            $inp.trigger('focus');
        }
    }

    function refreshCaptchaImage(suffix) {
        var $img = $('#captchaimg' + suffix);
        if (!$img.length) {
            return;
        }
        var baseSrc = $img.attr('data-base-src') || ($img.attr('src') || '').replace(/&r=\d+/, '');
        $img.attr('data-base-src', baseSrc);
        $img.attr('src', baseSrc + '&r=' + Math.floor((Math.random() * 999999) + 1));
    }

    function loadPollResults(cfg) {
        var suffix   = cfg.identifier;
        var prefix   = cfg.prefix;
        var $form    = $('#' + prefix + '_pform' + suffix);
        var $results = $('#' + prefix + '_presults' + suffix);

        var postData = {};
        postData[prefix + '_loadresults'] = '1';
        postData[prefix + '_id']          = String(cfg.pollId);

        $.ajax({
            type: 'POST',
            async: true,
            url: cfg.endpointUrl,
            data: postData
        }).done(function(msg) {
            $form.hide();
            $results.html(msg);
        });
    }

    function buildSubmissionPayload($form, suffix) {
        var hasFiles = false;
        $form.find('input[type="file"]').each(function() {
            if (!$(this).hasClass('ignore') && !$(this).hasClass('ignorepb') && this.files && this.files.length > 0) {
                hasFiles = true;
            }
        });

        var pairs = [];
        $form.find(':input').each(function() {
            var $el  = $(this);
            var name = $el.attr('name');
            if (!name || $el.prop('disabled') || $el.hasClass('ignore') || $el.hasClass('ignorepb')) {
                return;
            }
            if (name === 'form_structure' + suffix) {
                return;
            }
            var type = ($el.attr('type') || '').toLowerCase();
            if (type === 'submit' || type === 'button' || type === 'reset' || type === 'file') {
                return;
            }
            if ((type === 'radio' || type === 'checkbox') && !$el.is(':checked')) {
                return;
            }

            if ($el.is('select')) {
                $el.find('option:selected').each(function() {
                    var $opt = $(this);
                    var vt   = $opt.attr('data-vt');
                    if (typeof vt === 'undefined') {
                        vt = $opt.attr('vt');
                    }
                    pairs.push({ name: name, value: typeof vt !== 'undefined' ? vt : $opt.val() });
                });
            } else {
                var val = $el.val();
                if ((type === 'radio' || type === 'checkbox') && name !== 'cppolls_gdpr_consent') {
                    var vtAttr = $el.attr('data-vt');
                    if (typeof vtAttr === 'undefined') {
                        vtAttr = $el.attr('vt');
                    }
                    if (typeof vtAttr !== 'undefined') {
                        val = vtAttr;
                    }
                }
                pairs.push({ name: name, value: val });
            }
        });

        if (hasFiles && typeof window.FormData === 'function') {
            var fd = new window.FormData();
            for (var i = 0; i < pairs.length; i++) {
                fd.append(pairs[i].name, pairs[i].value);
            }
            $form.find('input[type="file"]').each(function() {
                var $f = $(this);
                if (!$f.hasClass('ignore') && !$f.hasClass('ignorepb') && this.files && this.files.length > 0) {
                    fd.append($f.attr('name'), this.files[0]);
                }
            });
            return { data: fd, isFormData: true };
        }

        return { data: $.param(pairs), isFormData: false };
    }

    function submitPollAsync($form, cfg) {
        var suffix   = cfg.identifier;
        var prefix   = cfg.prefix;
        var $results = $('#' + prefix + '_presults' + suffix);
        var $btn     = $form.find('.pbSubmit');
        var origHtml = $btn.attr('data-orig-html') || $btn.html();

        $btn.attr('data-orig-html', origHtml)
            .prop('disabled', true)
            .html('<div class="spinner" aria-label="Submitting"><div class="rect1"></div><div class="rect2"></div><div class="rect3"></div><div class="rect4"></div><div class="rect5"></div></div>');

        var payload    = buildSubmissionPayload($form, suffix);
        var ajaxParams = {
            type: 'POST',
            async: true,
            url: cfg.endpointUrl,
            data: payload.data
        };
        if (payload.isFormData) {
            ajaxParams.processData = false;
            ajaxParams.contentType = false;
        }

        $.ajax(ajaxParams)
            .done(function(msg) {
                var isError = (typeof msg === 'string' && msg.indexOf('cppolls-error-notice') !== -1);
                if (!isError && cfg.returnPage) {
                    window.location.href = cfg.returnPage;
                    return;
                }
                if (isError) {
                    $results.html(msg);
                    $btn.prop('disabled', false).html(origHtml);
                    $form.data('cppollsSubmitting', false);
                } else {
                    $form.hide();
                    $results.html(msg);
                }
            })
            .fail(function() {
                $results.html('<div class="cppolls-error-notice">' + $.fbuilder.htmlEncode(cfg.networkError || 'Error submitting vote. Please try again.') + '</div>');
                $btn.prop('disabled', false).html(origHtml);
                $form.data('cppollsSubmitting', false);
            });
    }

    function handleValidatedSubmit($form, cfg) {
        if ($form.data('cppollsSubmitting')) {
            return;
        }

        var suffix = cfg.identifier;
        var prefix = cfg.prefix;

        var $refInput = $form.find('input[name="cp_ref_page"]');
        if ($refInput.length) {
            $refInput.val(window.location.href);
        }

        // 1. Client-side GDPR consent check.
        if (cfg.consentEnabled) {
            var $consentBox = $form.find('input[name="cppolls_gdpr_consent"]');
            var $consentErr = $form.find('.cppolls-consent-error');
            if ($consentBox.length && !$consentBox.is(':checked')) {
                $consentErr.text(cfg.consentError || 'Please accept the privacy consent before voting.').show();
                $consentBox.trigger('focus');
                return;
            }
            $consentErr.hide();
        }

        // 2. Async captcha verification (eliminates deprecated synchronous XHR).
        if (cfg.captchaEnabled) {
            var $captchaInput = $form.find('input[name="hdcaptcha_' + prefix + '_post"]');
            var $tokenInput   = $form.find('input[name="cp_captcha_token"]');
            var captchaVal    = $captchaInput.length ? $.trim($captchaInput.val()) : '';

            if (captchaVal === '') {
                showCaptchaError($form, suffix, prefix);
                return;
            }

            $form.data('cppollsSubmitting', true);
            $('#hdcaptcha_error' + suffix).hide();

            var checkParams = {};
            checkParams[prefix + '_pform_process']     = '2';
            checkParams[prefix + '_id']                = String(cfg.pollId);
            checkParams.cp_captcha_token               = $tokenInput.length ? $tokenInput.val() : '';
            checkParams['hdcaptcha_' + prefix + '_post'] = captchaVal;

            $.ajax({
                type: 'GET',
                async: true,
                url: cfg.endpointUrl,
                data: checkParams
            })
                .done(function(res) {
                    if (typeof res === 'string' && res.indexOf('captchafailed') !== -1) {
                        refreshCaptchaImage(suffix);
                        showCaptchaError($form, suffix, prefix);
                        $form.data('cppollsSubmitting', false);
                        return;
                    }
                    submitPollAsync($form, cfg);
                })
                .fail(function() {
                    showCaptchaError($form, suffix, prefix);
                    $form.data('cppollsSubmitting', false);
                });
            return;
        }

        $form.data('cppollsSubmitting', true);
        submitPollAsync($form, cfg);
    }

    function initPollInstance(cfg) {
        if (!cfg || !cfg.identifier) {
            return;
        }
        var suffix   = cfg.identifier;
        var prefix   = cfg.prefix || 'CP_Polls';
        var $builder = $('#fbuilder' + suffix);
        var $form    = $('#' + prefix + '_pform' + suffix);

        if (!$builder.length || !$form.length || $form.data('cppollsInitialized')) {
            return;
        }
        $form.data('cppollsInitialized', true);

        var f = $builder.fbuilder({
            pub: true,
            identifier: suffix,
            messages: cfg.messages || {}
        });
        f.fBuild.loadData('form_structure' + suffix);

        // Bind "See results" button cleanly (no inline onclick).
        $form.find('[data-cppolls-see-results]').on('click', function(evt) {
            evt.preventDefault();
            loadPollResults(cfg);
        });

        // Auto-load results when user has already voted or shortcode has results="1".
        if (cfg.autoloadResults || $form.attr('data-cppolls-autoload') === '1') {
            loadPollResults(cfg);
        }

        if (typeof $.fn.validate === 'function') {
            $form.validate({
                ignore: '.ignore,.ignorepb',
                errorElement: 'div',
                errorPlacement: function(errEl, element) {
                    if (element.attr('name') === 'cppolls_gdpr_consent') {
                        var $consentErr = $form.find('.cppolls-consent-error');
                        if ($consentErr.length) {
                            $consentErr.text(cfg.consentError || errEl.text()).show();
                            return;
                        }
                    }
                    var $target = element.closest('.dfield');
                    if ($target.length) {
                        errEl.insertBefore($target);
                        errEl.addClass('message');
                        errEl.css({
                            position: 'absolute',
                            left: 0,
                            top: $target.parent().outerHeight(true)
                        });
                    } else {
                        errEl.insertAfter(element);
                    }
                },
                submitHandler: function() {
                    handleValidatedSubmit($form, cfg);
                    return false;
                }
            });
        } else {
            $form.on('submit', function(evt) {
                evt.preventDefault();
                handleValidatedSubmit($form, cfg);
            });
        }
    }

    window.CP_Polls_InitAll = function() {
        var list = window.CP_Polls_Instances;
        if (!Array.isArray(list)) {
            return;
        }
        for (var i = 0; i < list.length; i++) {
            initPollInstance(list[i]);
        }
    };

    $(function() {
        window.CP_Polls_InitAll();
    });
})(jQuery);
