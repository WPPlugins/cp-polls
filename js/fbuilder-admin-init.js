(function($) {
    'use strict';

    var randCaptcha = 1;

    function updateCaptchaPreview() {
        var cfg = window.CP_Polls_Admin_Config || {};
        var f   = document.forms.cpformconf;
        var img = document.getElementById('captchaimg');

        if (!f || !img || !cfg.captchaPreviewUrl) {
            return;
        }

        var cvBackground = (f.cv_background ? f.cv_background.value : 'ffffff').replace('#', '');
        var cvBorder     = (f.cv_border ? f.cv_border.value : '000000').replace('#', '');
        var fontVal      = (f.cv_font && f.cv_font.options && f.cv_font.selectedIndex >= 0)
            ? f.cv_font.options[f.cv_font.selectedIndex].value
            : 'font-1.ttf';

        var qs = '&width=' + encodeURIComponent(f.cv_width ? f.cv_width.value : '170') +
            '&height=' + encodeURIComponent(f.cv_height ? f.cv_height.value : '60') +
            '&letter_count=' + encodeURIComponent(f.cv_chars ? f.cv_chars.value : '5') +
            '&min_size=' + encodeURIComponent(f.cv_min_font_size ? f.cv_min_font_size.value : '25') +
            '&max_size=' + encodeURIComponent(f.cv_max_font_size ? f.cv_max_font_size.value : '35') +
            '&noise=' + encodeURIComponent(f.cv_noise ? f.cv_noise.value : '200') +
            '&noiselength=' + encodeURIComponent(f.cv_noise_length ? f.cv_noise_length.value : '4') +
            '&bcolor=' + encodeURIComponent(cvBackground) +
            '&border=' + encodeURIComponent(cvBorder) +
            '&font=' + encodeURIComponent(fontVal) +
            '&r=' + (randCaptcha++);

        img.src = cfg.captchaPreviewUrl + qs;
    }

    $(function() {
        var $builder = $('#fbuilder');
        if ($builder.length && typeof $builder.fbuilder === 'function') {
            var f = $builder.fbuilder();
            f.fBuild.loadData('form_structure');

            $('#saveForm').on('click', function() {
                f.fBuild.saveData('form_structure');
            });

            $('#tabs-1').on('click', '.itemForm', function() {
                f.fBuild.addItem($(this).attr('id'));
            });

            if (typeof $.fn.draggable === 'function' && typeof $.fn.droppable === 'function') {
                $('#tabs-1 .itemForm').draggable({
                    revert: 'invalid',
                    helper: 'clone',
                    cursor: 'move'
                });
                $builder.droppable({
                    accept: '#tabs-1 .itemForm',
                    drop: function(event, ui) {
                        f.fBuild.addItem(ui.draggable.attr('id'));
                    }
                });
            }
        }

        // Live captcha preview bindings (replaces inline onblur/onchange handlers).
        $(document).on(
            'change blur',
            'input[name="cv_width"], input[name="cv_height"], input[name="cv_chars"], input[name="cv_min_font_size"], input[name="cv_max_font_size"], input[name="cv_noise"], input[name="cv_noise_length"], input[name="cv_background"], input[name="cv_border"], select[name="cv_font"]',
            updateCaptchaPreview
        );

        updateCaptchaPreview();
    });
})(jQuery);
