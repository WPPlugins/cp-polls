/*!
 * CP Polls — Bundled Public Form & Poll Controller (v1.1.0)
 * Single static bundle: core renderer + radio control + async submit/captcha controller.
 */
(function($) {
    'use strict';

    $.fbuilder          = $.fbuilder || {};
    $.fbuilder.objName  = 'jQuery';
    $.fbuilder.controls = $.fbuilder.controls || {};
    $.fbuilder.forms    = $.fbuilder.forms || {};

    /**
     * Pure-JS HTML encoder (null-safe, encodes &, <, >, ", ').
     *
     * @param {*} value Raw value.
     * @return {string}
     */
    $.fbuilder.htmlEncode = function(value) {
        if (value === null || typeof value === 'undefined') {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    /**
     * Escape regex metacharacters.
     *
     * @param {*} value Raw string.
     * @return {string}
     */
    $.fbuilder.escape_symbol = function(value) {
        return String(value === null || typeof value === 'undefined' ? '' : value)
            .replace(/([\^\$\-\.\,\[\]\(\)\/\\\*\?\+\!\{\}])/g, '\\$1');
    };

    /**
     * Parse numeric or string field values cleanly.
     */
    $.fbuilder.parseVal = function(value, thousandSeparator, decimalSymbol) {
        if (value === '' || value === null || typeof value === 'undefined') {
            return 0;
        }
        var strVal = String(value);
        var thSep  = new RegExp($.fbuilder.escape_symbol(typeof thousandSeparator === 'undefined' ? ',' : thousandSeparator), 'g');
        var decSym = new RegExp($.fbuilder.escape_symbol(typeof decimalSymbol === 'undefined' ? '.' : decimalSymbol), 'g');
        var t      = strVal.replace(thSep, '').replace(decSym, '.').replace(/\s/g, '');
        var p      = /[+-]?((\d+(\.\d+)?)|(\.\d+))/.exec(t);

        return p ? Number(p[0]) : '"' + strVal.replace(/'/g, "\\'").replace(/\$/g, '') + '"';
    };

    var ALLOWED_PUBLIC_TYPES = [
        'ftext', 'fnumber', 'femail', 'fdate', 'ftextarea', 'fcheck',
        'fradio', 'fdropdown', 'ffile', 'fpassword', 'fPhone',
        'fCommentArea', 'fSectionBreak', 'fPageBreak', 'facceptance'
    ];

    /* -------------------------------------------------------------------------
     * Core Public Renderer Plugin
     * ------------------------------------------------------------------------- */
    $.fn.fbuilder = function(options) {
        var opt = $.extend(
            true,
            {
                pub: false,
                identifier: '',
                title: ''
            },
            options
        );

        var defaultMessages = {
            previous: 'Previous',
            next: 'Next',
            page: 'Page',
            of: 'of',
            required: 'This field is required.',
            email: 'Please enter a valid email address.',
            datemmddyyyy: 'Please enter a valid date with this format(mm/dd/yyyy)',
            dateddmmyyyy: 'Please enter a valid date with this format(dd/mm/yyyy)',
            number: 'Please enter a valid number.',
            digits: 'Please enter only digits.',
            equalTo: 'Please enter the same value again.',
            maxlength: 'Please enter no more than {0} characters.',
            minlength: 'Please enter at least {0} characters.',
            max: 'Please enter a value less than or equal to {0}.',
            min: 'Please enter a value greater than or equal to {0}.'
        };

        opt.messages = $.extend({}, defaultMessages, opt.messages || {});

        if ($.validator && typeof $.validator.format === 'function') {
            opt.messages.maxlength = $.validator.format(opt.messages.maxlength);
            opt.messages.minlength = $.validator.format(opt.messages.minlength);
            opt.messages.max       = $.validator.format(opt.messages.max);
            opt.messages.min       = $.validator.format(opt.messages.min);
            if ($.validator.messages) {
                $.extend($.validator.messages, opt.messages);
            }
        }

        var items   = [];
        var theForm = null;

        function attachConsentCaptchaAndSubmit($targetPage) {
            var $consent = $('#cppolls_gdpr_consent' + opt.identifier);
            if ($consent.length) {
                $consent.appendTo($targetPage);
            }

            var $captcha = $('#cpcaptchalayer' + opt.identifier);
            if ($captcha.length && $captcha.children().length > 0) {
                $captcha.removeClass('cpcaptchalayer cppolls-captcha-source').addClass('captcha').appendTo($targetPage);
            }

            var $subSource = $('#cp_subbtn' + opt.identifier);
            if ($subSource.length && $.trim($subSource.text()) !== '') {
                var $actionsRow = $('<div/>', { 'class': 'cppolls-actions' });
                var $btn = $('<button/>', {
                    type: 'submit',
                    'class': 'pbSubmit',
                    text: $.trim($subSource.text())
                });
                $actionsRow.append($btn);
                var $seeRes = $targetPage.closest('form').find('.cpseeresults');
                if ($seeRes.length) {
                    $actionsRow.append($seeRes);
                }
                $targetPage.append($actionsRow);
            }
        }

        var reloadItemsPublic = function() {
            var $fieldList  = $('#fieldlist' + opt.identifier);
            var $formHeader = $('#formheader' + opt.identifier);

            if (theForm.formtemplate) {
                $fieldList.closest('form').addClass(theForm.formtemplate);
            }

            for (var li = 0, lh = $.fbuilder.showSettings.formlayoutList.length; li < lh; li++) {
                $fieldList.removeClass($.fbuilder.showSettings.formlayoutList[li].id);
            }

            $fieldList.empty().addClass(theForm.formlayout);
            $formHeader.html(theForm.show());

            var page = 0;
            $fieldList.append('<div class="pb' + page + ' pbreak" data-page="' + page + '"></div>');

            for (var i = 0; i < items.length; i++) {
                items[i].index = i;
                if (items[i].ftype === 'fPageBreak') {
                    page++;
                    $fieldList.append('<div class="pb' + page + ' pbreak" data-page="' + page + '"></div>');
                } else {
                    var $pageDiv = $fieldList.find('.pb' + page);
                    $pageDiv.append(items[i].show());

                    var $fieldEl = $pageDiv.find('[data-field-name="' + items[i].name + '"], #' + items[i].name);
                    if (items[i].predefinedClick && $fieldEl.length) {
                        $fieldEl.addClass('predefinedClick').attr('data-predefined', items[i].predefined || '');
                    }
                    if (items[i].userhelpTooltip && $fieldEl.length) {
                        var $uhWrap = $fieldEl.closest('.fields');
                        var $uhSpan = $uhWrap.find('.uh');
                        $uhSpan.hide();
                        if ($uhSpan.text() !== '') {
                            $uhWrap.attr('data-uh', $uhSpan.text());
                        }
                    }
                }
            }

            if (page > 0) {
                $fieldList.find('.pb' + page).addClass('pbEnd');
                $fieldList.find('.pbreak .field').addClass('ignorepb');
                $fieldList.find('.pb0 .field').removeClass('ignorepb');

                $fieldList.find('.pbreak').each(function(index) {
                    var $pb       = $(this);
                    var $fieldset = $('<fieldset/>');
                    var $legend   = $('<legend/>').text(opt.messages.page + ' ' + (index + 1) + ' ' + opt.messages.of + ' ' + (page + 1));

                    $fieldset.append($legend);
                    $pb.children().appendTo($fieldset);

                    if (index === page) {
                        attachConsentCaptchaAndSubmit($fieldset);
                    }

                    var $prevBtn = $('<button/>', { type: 'button', 'class': 'pbPrevious', text: opt.messages.previous });
                    var $nextBtn = $('<button/>', { type: 'button', 'class': 'pbNext', text: opt.messages.next });
                    $fieldset.append($prevBtn, $nextBtn, '<div class="clearer"></div>');
                    $pb.append($fieldset);
                });

                $fieldList.find('.pbPrevious, .pbNext').on('click', function(evt) {
                    evt.preventDefault();
                    var $btn      = $(this);
                    var isPrev    = $btn.hasClass('pbPrevious');
                    var $form     = $btn.closest('form');
                    var isValidOk = isPrev || typeof $form.valid !== 'function' || $form.valid();

                    if (isValidOk) {
                        var curPage  = parseInt($btn.closest('.pbreak').attr('data-page'), 10) || 0;
                        var nextPage = isPrev ? curPage - 1 : curPage + 1;

                        $fieldList.find('.pbreak').hide().find('.field').addClass('ignorepb');
                        var $target = $fieldList.find('.pb' + nextPage);
                        $target.show().find('.field').removeClass('ignorepb');

                        var $firstField = $target.find('.field').first();
                        if ($firstField.length) {
                            try { $firstField[0].focus(); } catch (e) {}
                        }
                    }
                });
            } else {
                var $singlePage = $fieldList.find('.pb0');
                attachConsentCaptchaAndSubmit($singlePage);
                $singlePage.append('<div class="clearer"></div>');
            }

            $fieldList.find('.predefinedClick')
                .on('click focus', function() {
                    var $el = $(this);
                    if ($el.attr('data-predefined') === $el.val()) {
                        $el.val('');
                    }
                })
                .on('blur', function() {
                    var $el = $(this);
                    if ($el.val() === '') {
                        $el.val($el.attr('data-predefined') || '');
                    }
                });

            if (items.length > 0) {
                for (var k = 0; k < items.length; k++) {
                    if (typeof items[k].after_show === 'function') {
                        items[k].after_show();
                    }
                }

                $.fbuilder.showHideDep({ formIdentifier: opt.identifier, throwEvent: true });

                $fieldList.find('.depItemSel, .depItem').on('change', function() {
                    $.fbuilder.showHideDep({ formIdentifier: opt.identifier, throwEvent: true });
                });

                try {
                    if (typeof $.fn.tooltip === 'function') {
                        $('#fbuilder' + opt.identifier).tooltip({
                            show: false,
                            hide: false,
                            tooltipClass: 'uh-tooltip',
                            position: { my: 'left top', at: 'left bottom', collision: 'none' },
                            items: '[data-uh]',
                            content: function() {
                                return $.fbuilder.htmlEncode($(this).attr('data-uh'));
                            }
                        });
                    }
                } catch (e) {}
            }
        };

        var fform = function() {};
        $.extend(fform.prototype, {
            title: 'Untitled Form',
            description: "This is my form. Please fill it out. It's awesome!",
            formlayout: 'top_aligned',
            formtemplate: '',
            show: function() {
                var headerId = 'fform' + $.fbuilder.htmlEncode(opt.identifier);
                return '<div class="fform" id="' + headerId + '">' +
                    (this.title !== '' ? '<h1>' + $.fbuilder.htmlEncode(this.title) + '</h1>' : '') +
                    (this.description !== '' ? '<span>' + $.fbuilder.htmlEncode(this.description) + '</span>' : '') +
                    '</div>';
            }
        });

        var ffunct = {
            getItem: function(name) {
                for (var i = 0; i < items.length; i++) {
                    if (items[i].name === name) {
                        return items[i];
                    }
                }
                return false;
            },
            getItems: function() {
                return items;
            },
            loadData: function(f) {
                var $e = $('#' + f);
                if (!$e.length) {
                    return;
                }
                this.formId = $e.closest('form').attr('id') || '';

                var d = null;
                try {
                    d = JSON.parse($e.val());
                } catch (err) {
                    return;
                }

                if (Array.isArray(d) && d.length === 2 && Array.isArray(d[0])) {
                    items = [];
                    for (var i = 0; i < d[0].length; i++) {
                        var fieldDef = d[0][i];
                        if (!fieldDef || typeof fieldDef.ftype !== 'string') {
                            continue;
                        }
                        var ftype = fieldDef.ftype;
                        if (
                            ALLOWED_PUBLIC_TYPES.indexOf(ftype) !== -1 &&
                            Object.prototype.hasOwnProperty.call($.fbuilder.controls, ftype) &&
                            typeof $.fbuilder.controls[ftype] === 'function'
                        ) {
                            var obj = new $.fbuilder.controls[ftype]();
                            obj = $.extend(true, {}, obj, fieldDef);
                            obj.name = String(obj.name || '') + opt.identifier;
                            obj.form_identifier = opt.identifier;
                            items.push(obj);
                        }
                    }

                    theForm = new fform();
                    if (Array.isArray(d[1]) && d[1][0]) {
                        theForm = $.extend(theForm, d[1][0]);
                    }
                    reloadItemsPublic();
                }
            }
        };

        $.fbuilder.forms[opt.identifier] = ffunct;
        this.fBuild = ffunct;
        return this;
    };

    $.fbuilder.showSettings = {
        formlayoutList: [
            { id: 'top_aligned', name: 'Top Aligned' },
            { id: 'left_aligned', name: 'Left Aligned' },
            { id: 'right_aligned', name: 'Right Aligned' }
        ]
    };

    $.fbuilder.controls.ffields = function() {};
    $.extend($.fbuilder.controls.ffields.prototype, {
        form_identifier: '',
        name: '',
        shortlabel: '',
        index: -1,
        ftype: '',
        userhelp: '',
        userhelpTooltip: false,
        csslayout: '',
        init: function() {},
        show: function() { return ''; },
        after_show: function() {},
        val: function() {
            var $e = $('[data-field-name="' + this.name + '"]:not(.ignore), [id="' + this.name + '"]:not(.ignore)');
            if ($e.length) {
                return $.fbuilder.parseVal($.trim($e.val()));
            }
            return 0;
        }
    });

    $.fbuilder.showHideDep = function(configObj) {
        if (!configObj || typeof configObj.formIdentifier === 'undefined') {
            return;
        }
        var identifier = configObj.formIdentifier;
        if (typeof $.fbuilder.forms[identifier] === 'undefined') {
            return;
        }
        var toShow = [];
        var toHide = [];
        var items  = $.fbuilder.forms[identifier].getItems();
        for (var i = 0, h = items.length; i < h; i++) {
            if (typeof items[i].showHideDep === 'function') {
                items[i].showHideDep(toShow, toHide);
            }
        }
        if (typeof configObj.throwEvent === 'undefined' || configObj.throwEvent) {
            $(document).trigger('showHideDepEvent', $.fbuilder.forms[identifier].formId);
        }
    };

    /* -------------------------------------------------------------------------
     * Public Radio Field Control (fradio)
     * ------------------------------------------------------------------------- */
    $.fbuilder.controls.fradio = function() {};
    $.extend(
        $.fbuilder.controls.fradio.prototype,
        $.fbuilder.controls.ffields.prototype,
        {
            title: 'Select a Choice',
            ftype: 'fradio',
            layout: 'one_column',
            required: false,
            choiceSelected: '',
            showDep: false,
            init: function() {
                this.choices    = ['First Choice', 'Second Choice', 'Third Choice'];
                this.choicesVal = ['First Choice', 'Second Choice', 'Third Choice'];
                this.choicesDep = [[], [], []];
            },
            show: function() {
                var enc = $.fbuilder.htmlEncode;
                this.choices    = Array.isArray(this.choices) ? this.choices : [];
                this.choicesVal = Array.isArray(this.choicesVal) ? this.choicesVal : this.choices.slice(0);

                if (!Array.isArray(this.choicesDep)) {
                    this.choicesDep = [];
                    for (var initIdx = 0; initIdx < this.choices.length; initIdx++) {
                        this.choicesDep[initIdx] = [];
                    }
                }

                var classDep = '';
                for (var cIdx = 0; cIdx < this.choicesDep.length; cIdx++) {
                    if (Array.isArray(this.choicesDep[cIdx]) && this.choicesDep[cIdx].length > 0) {
                        classDep = 'depItem';
                        break;
                    }
                }

                var safeName   = enc(this.name);
                var safeLayout = enc(this.layout || 'one_column');
                var labelId    = 'label_' + safeName;
                var str        = '';

                for (var i = 0; i < this.choices.length; i++) {
                    var attrDep   = '';
                    var separator = '';
                    var d         = Array.isArray(this.choicesDep[i]) ? this.choicesDep[i] : [];

                    for (var j = 0; j < d.length; j++) {
                        if (d[j] && !/^\s*$/.test(String(d[j]))) {
                            attrDep += separator + String(d[j]).trim();
                            separator = ',';
                        }
                    }

                    var choiceText = typeof this.choices[i] !== 'undefined' ? String(this.choices[i]) : '';
                    var choiceVal  = typeof this.choicesVal[i] !== 'undefined' ? String(this.choicesVal[i]) : choiceText;
                    var isChecked  = (choiceText + ' - ' + choiceVal === this.choiceSelected);
                    var optId      = safeName + '_' + i;

                    str += '<div class="' + safeLayout + '">' +
                        '<label for="' + optId + '">' +
                        '<input' +
                        ' name="' + safeName + '"' +
                        ' id="' + optId + '"' +
                        ' data-field-name="' + safeName + '"' +
                        (attrDep !== '' ? ' data-dep="' + enc(attrDep) + '"' : '') +
                        ' class="field ' + classDep + ' group' + (this.required ? ' required' : '') + '"' +
                        ' value="' + enc(choiceVal) + '"' +
                        ' data-vt="' + enc(choiceText) + '"' +
                        ' type="radio"' +
                        ' data-choice-index="' + i + '"' +
                        (isChecked ? ' checked="checked"' : '') +
                        ' /> ' + enc(choiceText) +
                        '</label></div>';
                }

                return '<div class="fields ' + enc(this.csslayout) + '" id="field' + enc(this.form_identifier) + '-' + enc(this.index) + '" data-field-container="' + safeName + '" role="radiogroup" aria-labelledby="' + labelId + '">' +
                    '<label id="' + labelId + '">' + enc(this.title) + (this.required ? '<span class="r">*</span>' : '') + '</label>' +
                    '<div class="dfield">' + str + '<span class="uh">' + enc(this.userhelp) + '</span></div>' +
                    '<div class="clearer"></div>' +
                    '</div>';
            },
            showHideDep: function(toShow, toHide) {
                var fieldName      = this.name;
                var formIdentifier = this.form_identifier;
                var $items         = $('[data-field-name="' + fieldName + '"].depItem');

                if (!$items.length) {
                    return;
                }

                var $parent = $items.first().closest('.fields');
                $parent.find('.field').each(function() {
                    var $input = $(this);
                    var rawDep = $input.attr('data-dep') || $input.attr('dep') || '';
                    if (!rawDep) {
                        return;
                    }

                    var deps = rawDep.split(',');
                    for (var k = 0; k < deps.length; k++) {
                        var depBase = $.trim(deps[k]);
                        if (depBase === '') {
                            continue;
                        }
                        var targetName = depBase + formIdentifier;
                        if (toShow.indexOf(targetName) !== -1) {
                            continue;
                        }

                        var $targetWrap = $('[data-field-container="' + targetName + '"]');
                        if (!$targetWrap.length) {
                            $targetWrap = $('#' + targetName).closest('.fields');
                        }
                        if (!$targetWrap.length) {
                            continue;
                        }

                        var sourceName = $input.attr('data-field-name') || $input.attr('name') || '';
                        if ($input.is(':checked') && toHide.indexOf(sourceName) === -1) {
                            $targetWrap.css('display', '');
                            $targetWrap.find('.field').removeClass('ignore');

                            if (toShow.indexOf(targetName) === -1) {
                                toShow.push(targetName);
                            }
                            var hideIdx = toHide.indexOf(targetName);
                            if (hideIdx !== -1) {
                                toHide.splice(hideIdx, 1);
                            }
                        } else {
                            $targetWrap.css('display', 'none');
                            $targetWrap.find('.field').addClass('ignore');

                            if (toHide.indexOf(targetName) === -1) {
                                toHide.push(targetName);
                            }
                        }
                    }
                });
            },
            val: function() {
                var $e = $('input[name="' + this.name + '"]:checked:not(.ignore)');
                if ($e.length) {
                    return $.fbuilder.parseVal($e.val());
                }
                return 0;
            }
        }
    );

    /* -------------------------------------------------------------------------
     * Async Public Poll Controller (Vote Submit, Captcha Check, Results)
     * ------------------------------------------------------------------------- */
    function showCaptchaError(suffix, prefix) {
        var $err = $('#hdcaptcha_error' + suffix);
        var $inp = $('#hdcaptcha_' + prefix + '_post' + suffix);
        if ($inp.length && $err.length) {
            $inp.addClass('is-invalid').attr('aria-invalid', 'true');
            $err.show();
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

        if (cfg.captchaEnabled) {
            var $captchaInput = $form.find('input[name="hdcaptcha_' + prefix + '_post"]');
            var $tokenInput   = $form.find('input[name="cp_captcha_token"]');
            var captchaVal    = $captchaInput.length ? $.trim($captchaInput.val()) : '';

            if (captchaVal === '') {
                showCaptchaError(suffix, prefix);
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
                        showCaptchaError(suffix, prefix);
                        $form.data('cppollsSubmitting', false);
                        return;
                    }
                    submitPollAsync($form, cfg);
                })
                .fail(function() {
                    showCaptchaError(suffix, prefix);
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

        $form.find('[data-cppolls-see-results]').on('click', function(evt) {
            evt.preventDefault();
            loadPollResults(cfg);
        });

        // Bind public captcha refresh button & clear captcha error when user types.
        $form.on('click', '[data-cppolls-refresh-captcha]', function(evt) {
            evt.preventDefault();
            refreshCaptchaImage(suffix);
            $('#hdcaptcha_' + prefix + '_post' + suffix).val('').removeClass('is-invalid').removeAttr('aria-invalid').trigger('focus');
            $('#hdcaptcha_error' + suffix).hide();
        });

        $form.on('input', '#hdcaptcha_' + prefix + '_post' + suffix, function() {
            $(this).removeClass('is-invalid').removeAttr('aria-invalid');
            $('#hdcaptcha_error' + suffix).hide();
        });

        // Toggle .is-checked class on choice cards (fallback for browsers without CSS :has()).
        $form.on('change', 'input[type="radio"].field', function() {
            var $radio = $(this);
            var groupName = $radio.attr('name');
            $form.find('input[type="radio"][name="' + groupName + '"]').each(function() {
                $(this).closest('label').toggleClass('is-checked', $(this).is(':checked'));
            });
        });
        $form.find('input[type="radio"].field:checked').each(function() {
            $(this).closest('label').addClass('is-checked');
        });

        if (cfg.autoloadResults || $form.attr('data-cppolls-autoload') === '1') {
            loadPollResults(cfg);
        }

        if (typeof $.fn.validate === 'function') {
            $form.validate({
                ignore: '.ignore,.ignorepb',
                errorElement: 'div',
                errorClass: 'cppolls-field-error',
                highlight: function(element) {
                    var $el = $(element);
                    $el.closest('.fields').addClass('has-error');
                    if ($el.attr('name') === 'cppolls_gdpr_consent') {
                        $el.closest('.cppolls-gdpr-consent').addClass('has-error');
                    }
                },
                unhighlight: function(element) {
                    var $el = $(element);
                    $el.closest('.fields').removeClass('has-error');
                    if ($el.attr('name') === 'cppolls_gdpr_consent') {
                        $el.closest('.cppolls-gdpr-consent').removeClass('has-error');
                        $form.find('.cppolls-consent-error').hide();
                    }
                },
                errorPlacement: function(errEl, element) {
                    errEl.attr('role', 'alert');
                    if (element.attr('name') === 'cppolls_gdpr_consent') {
                        var $consentErr = $form.find('.cppolls-consent-error');
                        if ($consentErr.length) {
                            $consentErr.text(cfg.consentError || errEl.text()).show();
                            return;
                        }
                    }
                    var $target = element.closest('.dfield');
                    if ($target.length) {
                        $target.append(errEl);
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
