/*!
 * CP Polls — Bundled Modern Admin & Visual Form Builder (v1.1.0)
 * Single static bundle: zero jQuery UI dependencies, native HTML5 Drag & Drop,
 * tabbed admin UI, clipboard shortcode copy, live captcha preview, and HiDPI charts.
 */
(function($) {
    'use strict';

    $.fbuilder              = $.fbuilder || {};
    $.fbuilder.objName      = 'jQuery';
    $.fbuilder.typeList     = [];
    $.fbuilder.categoryList = {};
    $.fbuilder.controls     = {};

    /**
     * Pure-JS HTML encoder (null-safe, encodes &, <, >, ", ').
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

    var enc = $.fbuilder.htmlEncode;

    $.fbuilder.showSettings = {
        sizeList: [
            { id: 'small', name: 'Small' },
            { id: 'medium', name: 'Medium' },
            { id: 'large', name: 'Large' }
        ],
        layoutList: [
            { id: 'one_column', name: 'One Column' },
            { id: 'two_column', name: 'Two Columns' },
            { id: 'three_column', name: 'Three Columns' },
            { id: 'side_by_side', name: 'Side by Side' }
        ],
        formlayoutList: [
            { id: 'top_aligned', name: 'Top Aligned' },
            { id: 'left_aligned', name: 'Left Aligned' },
            { id: 'right_aligned', name: 'Right Aligned' }
        ],
        formTemplateDic: {}
    };

    /* -------------------------------------------------------------------------
     * Field Control Registry (Active + Pro Stubs)
     * ------------------------------------------------------------------------- */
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
        isProStub: false,
        init: function() {},
        display: function() { return ''; },
        showAllSettings: function() { return ''; },
        editItemEvents: function() {}
    });

    // Active Control: Radio Buttons (fradio)
    $.fbuilder.typeList.push({
        id: 'fradio',
        name: 'Radio Buttons',
        icon: 'dashicons-marker',
        description: 'Single-choice poll question with optional dependent follow-ups',
        isPro: false
    });

    $.fbuilder.controls.fradio = function() {};
    $.extend(
        $.fbuilder.controls.fradio.prototype,
        $.fbuilder.controls.ffields.prototype,
        {
            title: 'Select a Choice',
            ftype: 'fradio',
            layout: 'one_column',
            required: true,
            choiceSelected: '',
            showDep: false,
            isProStub: false,

            init: function() {
                this.choices    = ['First Choice', 'Second Choice', 'Third Choice'];
                this.choicesVal = ['First Choice', 'Second Choice', 'Third Choice'];
                this.choicesDep = [[], [], []];
            },

            ensureArrays: function() {
                this.choices    = Array.isArray(this.choices) ? this.choices : ['First Choice'];
                this.choicesVal = Array.isArray(this.choicesVal) ? this.choicesVal : this.choices.slice(0);
                if (!Array.isArray(this.choicesDep)) {
                    this.choicesDep = [];
                }
                for (var i = 0; i < this.choices.length; i++) {
                    if (typeof this.choicesVal[i] === 'undefined') {
                        this.choicesVal[i] = this.choices[i];
                    }
                    if (!Array.isArray(this.choicesDep[i])) {
                        this.choicesDep[i] = [];
                    }
                }
            },

            countDependencies: function() {
                this.ensureArrays();
                var count = 0;
                for (var i = 0; i < this.choicesDep.length; i++) {
                    for (var j = 0; j < this.choicesDep[i].length; j++) {
                        if (this.choicesDep[i][j] && $.trim(String(this.choicesDep[i][j])) !== '') {
                            count++;
                        }
                    }
                }
                return count;
            },

            display: function() {
                this.ensureArrays();
                var safeLayout = enc(this.layout || 'one_column');
                var depCount   = this.countDependencies();
                var choicesHtml = '';

                for (var i = 0; i < this.choices.length; i++) {
                    var isChecked = (this.choices[i] + ' - ' + this.choicesVal[i] === this.choiceSelected);
                    var hasDep    = this.choicesDep[i].some(function(d) { return d && $.trim(String(d)) !== ''; });
                    choicesHtml += '<div class="cpp-preview-choice ' + safeLayout + '">' +
                        '<span class="cpp-preview-radio' + (isChecked ? ' is-checked' : '') + '" aria-hidden="true"></span>' +
                        '<span class="cpp-preview-choice-text">' + enc(this.choices[i] || '(Empty choice)') + '</span>' +
                        (hasDep ? '<span class="cpp-dep-pill" title="Shows dependent question"><span class="dashicons dashicons-randomize"></span></span>' : '') +
                        '</div>';
                }

                return '<div class="cpp-field-preview">' +
                    '<div class="cpp-field-preview-title">' +
                        '<span>' + enc(this.title || 'Untitled Question') + '</span>' +
                        (this.required ? '<span class="cpp-req-star" title="Required">*</span>' : '') +
                    '</div>' +
                    '<div class="cpp-preview-choices layout-' + safeLayout + '">' + choicesHtml + '</div>' +
                    (this.userhelp ? '<div class="cpp-field-preview-help">' + enc(this.userhelp) + '</div>' : '') +
                    (depCount > 0 ? '<div class="cpp-field-preview-meta"><span class="dashicons dashicons-randomize"></span> ' + depCount + ' conditional rule' + (depCount > 1 ? 's' : '') + '</div>' : '') +
                    '</div>';
            },

            showAllSettings: function(allItems) {
                this.ensureArrays();
                var layoutOptions = '';
                var layouts = $.fbuilder.showSettings.layoutList;
                for (var li = 0; li < layouts.length; li++) {
                    layoutOptions += '<option value="' + enc(layouts[li].id) + '"' + (layouts[li].id === this.layout ? ' selected="selected"' : '') + '>' + enc(layouts[li].name) + '</option>';
                }

                var choicesRows = '';
                for (var i = 0; i < this.choices.length; i++) {
                    var isChecked = (this.choiceSelected === this.choices[i] + ' - ' + this.choicesVal[i]);
                    var deps      = this.choicesDep[i];
                    var depHtml   = '';
                    var depLen    = deps.length > 0 ? deps.length : 1;

                    for (var j = 0; j < depLen; j++) {
                        var depVal = typeof deps[j] !== 'undefined' ? deps[j] : '';
                        var opts   = '<option value="">— None —</option>';
                        for (var k = 0; k < allItems.length; k++) {
                            if (allItems[k].name !== this.name) {
                                opts += '<option value="' + enc(allItems[k].name) + '"' + (allItems[k].name === depVal ? ' selected="selected"' : '') + '>' +
                                    enc(allItems[k].name + ' — ' + (allItems[k].title || 'Untitled')) +
                                    '</option>';
                            }
                        }
                        depHtml += '<div class="cpp-dep-row">' +
                            '<span class="cpp-dep-label">If selected, show:</span>' +
                            '<select class="cpp-dep-select" data-i="' + i + '" data-j="' + j + '">' + opts + '</select>' +
                            '<button type="button" class="cpp-icon-btn cpp-dep-add" data-i="' + i + '" data-j="' + j + '" title="Add dependent field"><span class="dashicons dashicons-plus-alt2"></span></button>' +
                            '<button type="button" class="cpp-icon-btn cpp-dep-remove" data-i="' + i + '" data-j="' + j + '" title="Remove dependency"><span class="dashicons dashicons-minus"></span></button>' +
                            '</div>';
                    }

                    choicesRows += '<div class="cpp-choice-item" draggable="true" data-choice-idx="' + i + '">' +
                        '<div class="cpp-choice-main">' +
                            '<span class="cpp-choice-drag dashicons dashicons-menu" title="Drag to reorder choice"></span>' +
                            '<input type="radio" class="cpp-choice-default" name="cpp_default_choice" data-i="' + i + '" ' + (isChecked ? 'checked="checked"' : '') + ' title="Pre-selected default choice" />' +
                            '<input type="text" class="cpp-choice-text" data-i="' + i + '" value="' + enc(this.choices[i]) + '" placeholder="Choice label" />' +
                            '<input type="text" class="cpp-choice-value" data-i="' + i + '" value="' + enc(this.choicesVal[i]) + '" placeholder="Stored value" />' +
                            '<div class="cpp-choice-btns">' +
                                '<button type="button" class="cpp-icon-btn cpp-choice-up" data-i="' + i + '" ' + (i === 0 ? 'disabled="disabled"' : '') + ' title="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
                                '<button type="button" class="cpp-icon-btn cpp-choice-down" data-i="' + i + '" ' + (i === this.choices.length - 1 ? 'disabled="disabled"' : '') + ' title="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
                                '<button type="button" class="cpp-icon-btn cpp-choice-add" data-i="' + i + '" title="Add choice below"><span class="dashicons dashicons-plus-alt2"></span></button>' +
                                '<button type="button" class="cpp-icon-btn cpp-choice-remove is-danger" data-i="' + i + '" title="Delete choice"><span class="dashicons dashicons-trash"></span></button>' +
                            '</div>' +
                        '</div>' +
                        '<div class="cpp-choice-deps' + (this.showDep ? ' is-open' : '') + '">' + depHtml + '</div>' +
                        '</div>';
                }

                return '<div class="cpp-inspector-group">' +
                        '<div class="cpp-inspector-header">' +
                            '<span class="cpp-pill-badge">Radio Buttons</span>' +
                            '<code class="cpp-field-tag" title="Email merge tag">&lt;%' + enc(this.name) + '%&gt;</code>' +
                        '</div>' +
                        '<div class="cpp-field-ctrl">' +
                            '<label for="cpp_sTitle">Question / Field Label</label>' +
                            '<textarea id="cpp_sTitle" rows="2">' + enc(this.title) + '</textarea>' +
                        '</div>' +
                        '<div class="cpp-field-ctrl cpp-inline-check">' +
                            '<label><input type="checkbox" id="cpp_sRequired" ' + (this.required ? 'checked="checked"' : '') + ' /> Required question</label>' +
                        '</div>' +
                        '<div class="cpp-field-ctrl">' +
                            '<label for="cpp_sLayout">Choice Layout</label>' +
                            '<select id="cpp_sLayout">' + layoutOptions + '</select>' +
                        '</div>' +
                    '</div>' +
                    '<div class="cpp-inspector-group">' +
                        '<div class="cpp-group-title-row">' +
                            '<strong>Choices</strong>' +
                            '<button type="button" class="button-link cpp-toggle-deps">' +
                                '<span class="dashicons dashicons-randomize"></span> ' +
                                (this.showDep ? 'Hide Dependencies' : 'Show Dependencies') +
                            '</button>' +
                        '</div>' +
                        '<div class="cpp-choice-cols"><span></span><span></span><span>Label</span><span>Value</span><span></span></div>' +
                        '<div class="cpp-choices-list" id="cpp-choices-list">' + choicesRows + '</div>' +
                        '<button type="button" class="button button-secondary button-small cpp-add-choice-end"><span class="dashicons dashicons-plus-alt2"></span> Add Choice</button>' +
                        (this.choiceSelected ? ' <button type="button" class="button-link cpp-clear-default">Clear default</button>' : '') +
                    '</div>' +
                    '<div class="cpp-inspector-group">' +
                        '<div class="cpp-field-ctrl">' +
                            '<label for="cpp_sUserhelp">Helper Instructions (optional)</label>' +
                            '<textarea id="cpp_sUserhelp" rows="2">' + enc(this.userhelp) + '</textarea>' +
                        '</div>' +
                        '<div class="cpp-field-ctrl cpp-inline-check">' +
                            '<label><input type="checkbox" id="cpp_sUserhelpTooltip" ' + (this.userhelpTooltip ? 'checked="checked"' : '') + ' /> Display instructions as hover tooltip</label>' +
                        '</div>' +
                        '<div class="cpp-field-ctrl">' +
                            '<label for="cpp_sShortlabel">CSV Export Short Label (optional)</label>' +
                            '<input type="text" id="cpp_sShortlabel" value="' + enc(this.shortlabel) + '" placeholder="Uses question label if empty" />' +
                        '</div>' +
                        '<div class="cpp-field-ctrl">' +
                            '<label for="cpp_sCsslayout">Additional CSS Classes</label>' +
                            '<input type="text" id="cpp_sCsslayout" value="' + enc(this.csslayout) + '" placeholder="e.g. column2" />' +
                        '</div>' +
                    '</div>';
            }
        }
    );

    // Compact data-driven Pro Field Stubs (keeps palette informative without clutter)
    var PRO_STUBS = [
        { id: 'fcheck',        name: 'Checkboxes',       icon: 'dashicons-yes-alt' },
        { id: 'fdropdown',     name: 'Dropdown',         icon: 'dashicons-arrow-down' },
        { id: 'ftext',         name: 'Single Line Text', icon: 'dashicons-editor-textcolor' },
        { id: 'ftextarea',     name: 'Text Area',        icon: 'dashicons-text' },
        { id: 'femail',        name: 'Email',            icon: 'dashicons-email' },
        { id: 'fnumber',       name: 'Number',           icon: 'dashicons-calculator' },
        { id: 'fdate',         name: 'Date / Time',      icon: 'dashicons-calendar-alt' },
        { id: 'fPhone',        name: 'Phone',            icon: 'dashicons-phone' },
        { id: 'ffile',         name: 'Upload File',      icon: 'dashicons-upload' },
        { id: 'fcurrency',     name: 'Currency',         icon: 'dashicons-money-alt' },
        { id: 'fpassword',     name: 'Password',         icon: 'dashicons-lock' },
        { id: 'fCommentArea',  name: 'Instruct. Text',   icon: 'dashicons-info-outline' },
        { id: 'fhidden',       name: 'Hidden',           icon: 'dashicons-hidden' },
        { id: 'fSectionBreak', name: 'Section Break',    icon: 'dashicons-minus' },
        { id: 'fPageBreak',    name: 'Page Break',       icon: 'dashicons-editor-insertmore' },
        { id: 'fsummary',      name: 'Summary',          icon: 'dashicons-list-view' }
    ];

    PRO_STUBS.forEach(function(stub) {
        $.fbuilder.typeList.push({
            id: stub.id,
            name: stub.name,
            icon: stub.icon,
            isPro: true
        });
        $.fbuilder.controls[stub.id] = function() {};
        $.extend(
            $.fbuilder.controls[stub.id].prototype,
            $.fbuilder.controls.ffields.prototype,
            {
                title: stub.name,
                ftype: stub.id,
                isProStub: true,
                display: function() {
                    return '<div class="cpp-pro-notice-inline"><strong>' + enc(stub.name) + '</strong> is available in <a href="https://wordpress.dwbooster.com/forms/cp-polls#download" target="_blank" rel="noopener noreferrer">CP Polls Pro</a>.</div>';
                },
                showAllSettings: function() {
                    return '<div class="cpp-pro-notice-box"><p><strong>' + enc(stub.name) + '</strong> is part of the commercial edition.</p><p><a class="button button-primary" href="https://wordpress.dwbooster.com/forms/cp-polls#download" target="_blank" rel="noopener noreferrer">View Pro Features</a></p></div>';
                }
            }
        );
    });

    function createControl(ftype) {
        if (
            typeof ftype === 'string' &&
            Object.prototype.hasOwnProperty.call($.fbuilder.controls, ftype) &&
            typeof $.fbuilder.controls[ftype] === 'function'
        ) {
            return new $.fbuilder.controls[ftype]();
        }
        return null;
    }

    /* -------------------------------------------------------------------------
     * Modern Visual Form Builder Controller (Native HTML5 Drag & Drop)
     * ------------------------------------------------------------------------- */
    function initVisualBuilder() {
        var $studio = $('#cpp-builder-studio');
        var $structInput = $('#form_structure');
        if (!$studio.length || !$structInput.length) {
            return;
        }

        var items       = [];
        var selectedIdx = -1; // -1 = none, -2 = poll header, >=0 = field index
        var activeInspectorTab = 'add'; // 'add' | 'field' | 'header'
        var formMeta    = {
            title: 'Untitled Poll',
            description: '',
            formlayout: 'top_aligned',
            formtemplate: ''
        };

        var dragState = {
            active: false,
            source: null, // 'palette' | 'canvas' | 'choice'
            ftype: null,
            fromIndex: -1,
            dropIndex: -1
        };

        var $paletteActive = $('#cpp-palette-active');
        var $palettePro    = $('#cpp-palette-pro');
        var $fieldPanel    = $('#cpp-inspector-field');
        var $headerPanel   = $('#cpp-inspector-header');
        var $canvasHeader  = $('#cpp-canvas-header');
        var $canvasList    = $('#cpp-canvas-list');
        var $fieldCount    = $('#cpp-builder-field-count');
        var $dropIndicator = $('<div class="cpp-drop-indicator" aria-hidden="true"><span>Drop field here</span></div>');

        function nextFieldName() {
            var maxN = 0;
            for (var i = 0; i < items.length; i++) {
                var num = parseInt(String(items[i].name || '').replace(/fieldname/g, ''), 10);
                if (!isNaN(num) && num > maxN) {
                    maxN = num;
                }
            }
            return 'fieldname' + (maxN + 1);
        }

        function syncToInput() {
            for (var i = 0; i < items.length; i++) {
                items[i].index = i;
            }
            var json = JSON.stringify([items, [formMeta]], function(key, val) {
                if (key === 'fBuild' || key === 'isProStub' || typeof val === 'function') {
                    return undefined;
                }
                return val;
            });
            $structInput.val(json);
            syncEmailFieldDropdown();
        }

        function syncEmailFieldDropdown() {
            var $emailSelect = $('#cu_user_email_field');
            if (!$emailSelect.length) {
                return;
            }
            var defVal = $emailSelect.attr('def') || $emailSelect.val() || '';
            $emailSelect.empty();
            var hasAny = false;
            for (var i = 0; i < items.length; i++) {
                if (items[i].ftype === 'femail') {
                    hasAny = true;
                    $emailSelect.append(
                        $('<option/>', {
                            value: items[i].name,
                            selected: items[i].name === defVal,
                            text: items[i].name + ' (' + (items[i].title || '') + ')'
                        })
                    );
                }
            }
            if (!hasAny) {
                $emailSelect.append($('<option/>', { value: '', text: '— No email field in poll —' }));
            }
        }

        function switchInspectorTab(tabKey) {
            activeInspectorTab = tabKey;
            $studio.find('.cpp-inspector-tab').removeClass('is-active').attr('aria-selected', 'false');
            $studio.find('.cpp-inspector-tab[data-itab="' + tabKey + '"]').addClass('is-active').attr('aria-selected', 'true');
            $studio.find('.cpp-inspector-pane').removeClass('is-active');
            $studio.find('.cpp-inspector-pane[data-ipane="' + tabKey + '"]').addClass('is-active');
        }

        function renderPalette() {
            $paletteActive.empty();
            $palettePro.empty();

            $.fbuilder.typeList.forEach(function(def) {
                if (!def.isPro) {
                    var $card = $('<div/>', {
                        'class': 'cpp-palette-item is-active-control',
                        draggable: true,
                        tabindex: 0,
                        role: 'button',
                        'data-ftype': def.id,
                        'aria-label': 'Add or drag ' + def.name
                    }).html(
                        '<span class="cpp-palette-icon dashicons ' + enc(def.icon || 'dashicons-feedback') + '"></span>' +
                        '<div class="cpp-palette-info">' +
                            '<strong>' + enc(def.name) + '</strong>' +
                            (def.description ? '<span>' + enc(def.description) + '</span>' : '') +
                        '</div>' +
                        '<span class="cpp-palette-action" title="Click to add or drag onto canvas"><span class="dashicons dashicons-plus-alt2"></span></span>'
                    );
                    $paletteActive.append($card);
                } else {
                    var $proChip = $('<a/>', {
                        'class': 'cpp-palette-pro-chip',
                        href: 'https://wordpress.dwbooster.com/forms/cp-polls#download',
                        target: '_blank',
                        rel: 'noopener noreferrer',
                        title: def.name + ' — Available in CP Polls Pro'
                    }).html(
                        '<span class="dashicons ' + enc(def.icon || 'dashicons-lock') + '"></span>' +
                        '<span>' + enc(def.name) + '</span>' +
                        '<span class="cpp-pro-tag">PRO</span>'
                    );
                    $palettePro.append($proChip);
                }
            });
        }

        function renderCanvasHeader() {
            var isSel = (selectedIdx === -2);
            $canvasHeader
                .toggleClass('is-selected', isSel)
                .html(
                    '<div class="cpp-canvas-header-inner">' +
                        '<div class="cpp-canvas-header-badge">Poll Header</div>' +
                        '<h3 class="cpp-canvas-title">' + enc(formMeta.title || 'Untitled Poll') + '</h3>' +
                        (formMeta.description ? '<p class="cpp-canvas-desc">' + enc(formMeta.description) + '</p>' : '<p class="cpp-canvas-desc is-placeholder">Click to add a poll description...</p>') +
                    '</div>'
                );
        }

        function renderCanvasFields(flashIndex) {
            $canvasList.empty();
            $fieldCount.text(items.length + ' ' + (items.length === 1 ? 'question' : 'questions'));

            if (items.length === 0) {
                $canvasList.append(
                    '<div class="cpp-canvas-empty">' +
                        '<span class="dashicons dashicons-plus-alt"></span>' +
                        '<strong>Drop a poll question here</strong>' +
                        '<p>Drag <em>Radio Buttons</em> from the left panel or click it to add your first question.</p>' +
                    '</div>'
                );
                return;
            }

            for (var i = 0; i < items.length; i++) {
                items[i].index = i;
                var isSel = (i === selectedIdx);
                var $card = $('<div/>', {
                    'class': 'cpp-canvas-field' + (isSel ? ' is-selected' : '') + (flashIndex === i ? ' is-just-added' : ''),
                    draggable: true,
                    'data-index': i
                });

                var toolbar = '<div class="cpp-field-toolbar">' +
                    '<span class="cpp-drag-handle" title="Drag to reorder"><span class="dashicons dashicons-move"></span></span>' +
                    '<span class="cpp-field-num">Q' + (i + 1) + '</span>' +
                    '<span class="cpp-field-id-chip">' + enc(items[i].name) + '</span>' +
                    '<div class="cpp-field-actions">' +
                        '<button type="button" class="cpp-icon-btn cpp-act-up" data-index="' + i + '" ' + (i === 0 ? 'disabled="disabled"' : '') + ' title="Move Up"><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
                        '<button type="button" class="cpp-icon-btn cpp-act-down" data-index="' + i + '" ' + (i === items.length - 1 ? 'disabled="disabled"' : '') + ' title="Move Down"><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
                        '<button type="button" class="cpp-icon-btn cpp-act-dup" data-index="' + i + '" title="Duplicate Question"><span class="dashicons dashicons-admin-page"></span></button>' +
                        '<button type="button" class="cpp-icon-btn cpp-act-del is-danger" data-index="' + i + '" title="Delete Question"><span class="dashicons dashicons-trash"></span></button>' +
                    '</div>' +
                    '</div>';

                $card.html(toolbar + '<div class="cpp-field-body">' + items[i].display() + '</div>');
                $canvasList.append($card);
            }
        }

        function renderFieldInspector() {
            if (selectedIdx < 0 || !items[selectedIdx]) {
                $fieldPanel.html(
                    '<div class="cpp-inspector-empty">' +
                        '<span class="dashicons dashicons-edit"></span>' +
                        '<strong>No question selected</strong>' +
                        '<p>Click any question in the poll preview on the right to edit its choices, layout, and conditional logic.</p>' +
                    '</div>'
                );
                return;
            }
            $fieldPanel.html(items[selectedIdx].showAllSettings(items));
            bindFieldInspectorEvents(items[selectedIdx]);
        }

        function renderHeaderInspector() {
            var layoutOpts = '';
            var layouts    = $.fbuilder.showSettings.formlayoutList;
            for (var i = 0; i < layouts.length; i++) {
                layoutOpts += '<option value="' + enc(layouts[i].id) + '"' + (layouts[i].id === formMeta.formlayout ? ' selected="selected"' : '') + '>' + enc(layouts[i].name) + '</option>';
            }

            $headerPanel.html(
                '<div class="cpp-inspector-group">' +
                    '<div class="cpp-field-ctrl">' +
                        '<label for="cpp_fTitle">Poll Header Title</label>' +
                        '<input type="text" id="cpp_fTitle" value="' + enc(formMeta.title) + '" />' +
                    '</div>' +
                    '<div class="cpp-field-ctrl">' +
                        '<label for="cpp_fDescription">Poll Description</label>' +
                        '<textarea id="cpp_fDescription" rows="3">' + enc(formMeta.description) + '</textarea>' +
                    '</div>' +
                    '<div class="cpp-field-ctrl">' +
                        '<label for="cpp_fLayout">Label Alignment</label>' +
                        '<select id="cpp_fLayout">' + layoutOpts + '</select>' +
                    '</div>' +
                '</div>'
            );

            $('#cpp_fTitle').on('input', function() {
                formMeta.title = $(this).val();
                renderCanvasHeader();
                syncToInput();
            });
            $('#cpp_fDescription').on('input', function() {
                formMeta.description = $(this).val();
                renderCanvasHeader();
                syncToInput();
            });
            $('#cpp_fLayout').on('change', function() {
                formMeta.formlayout = $(this).val();
                syncToInput();
            });
        }

        function bindFieldInspectorEvents(field) {
            if (!field || field.ftype !== 'fradio') {
                return;
            }

            // Live-text bindings update ONLY canvas preview + JSON (never destroy focus in inspector!).
            $('#cpp_sTitle').on('input', function() {
                field.title = $(this).val();
                renderCanvasFields();
                syncToInput();
            });

            $('#cpp_sRequired').on('change', function() {
                field.required = $(this).is(':checked');
                renderCanvasFields();
                syncToInput();
            });

            $('#cpp_sLayout').on('change', function() {
                field.layout = $(this).val();
                renderCanvasFields();
                syncToInput();
            });

            $('#cpp_sUserhelp').on('input', function() {
                field.userhelp = $(this).val();
                renderCanvasFields();
                syncToInput();
            });

            $('#cpp_sUserhelpTooltip').on('change', function() {
                field.userhelpTooltip = $(this).is(':checked');
                syncToInput();
            });

            $('#cpp_sShortlabel').on('input', function() {
                field.shortlabel = $(this).val();
                syncToInput();
            });

            $('#cpp_sCsslayout').on('input', function() {
                field.csslayout = $(this).val();
                syncToInput();
            });

            $fieldPanel.find('.cpp-choice-text').on('input', function() {
                var idx = parseInt($(this).attr('data-i'), 10);
                var val = $(this).val();
                if (field.choices[idx] === field.choicesVal[idx]) {
                    $(this).closest('.cpp-choice-main').find('.cpp-choice-value').val(val);
                    field.choicesVal[idx] = val;
                }
                field.choices[idx] = val;
                renderCanvasFields();
                syncToInput();
            });

            $fieldPanel.find('.cpp-choice-value').on('input', function() {
                var idx = parseInt($(this).attr('data-i'), 10);
                field.choicesVal[idx] = $(this).val();
                renderCanvasFields();
                syncToInput();
            });

            $fieldPanel.find('.cpp-choice-default').on('change', function() {
                var idx = parseInt($(this).attr('data-i'), 10);
                if ($(this).is(':checked')) {
                    field.choiceSelected = field.choices[idx] + ' - ' + field.choicesVal[idx];
                }
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
            });

            $fieldPanel.find('.cpp-clear-default').on('click', function() {
                field.choiceSelected = '';
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
            });

            $fieldPanel.find('.cpp-toggle-deps').on('click', function() {
                field.showDep = !field.showDep;
                renderFieldInspector();
                syncToInput();
            });

            $fieldPanel.find('.cpp-choice-up').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                if (i > 0) {
                    moveChoice(field, i, i - 1);
                }
            });

            $fieldPanel.find('.cpp-choice-down').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                if (i < field.choices.length - 1) {
                    moveChoice(field, i, i + 1);
                }
            });

            $fieldPanel.find('.cpp-choice-add').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10) + 1;
                field.choices.splice(i, 0, 'New Choice');
                field.choicesVal.splice(i, 0, 'New Choice');
                field.choicesDep.splice(i, 0, []);
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
                $fieldPanel.find('.cpp-choice-text[data-i="' + i + '"]').trigger('focus').trigger('select');
            });

            $fieldPanel.find('.cpp-add-choice-end').on('click', function() {
                var i = field.choices.length;
                field.choices.push('New Choice');
                field.choicesVal.push('New Choice');
                field.choicesDep.push([]);
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
                $fieldPanel.find('.cpp-choice-text[data-i="' + i + '"]').trigger('focus').trigger('select');
            });

            $fieldPanel.find('.cpp-choice-remove').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                if (field.choices[i] + ' - ' + field.choicesVal[i] === field.choiceSelected) {
                    field.choiceSelected = '';
                }
                if (field.choices.length <= 1) {
                    field.choices[0]    = '';
                    field.choicesVal[0] = '';
                    field.choicesDep[0] = [];
                } else {
                    field.choices.splice(i, 1);
                    field.choicesVal.splice(i, 1);
                    field.choicesDep.splice(i, 1);
                }
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
            });

            $fieldPanel.find('.cpp-dep-select').on('change', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                var j = parseInt($(this).attr('data-j'), 10);
                if (!Array.isArray(field.choicesDep[i])) {
                    field.choicesDep[i] = [];
                }
                field.choicesDep[i][j] = $(this).val();
                renderCanvasFields();
                syncToInput();
            });

            $fieldPanel.find('.cpp-dep-add').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                var j = parseInt($(this).attr('data-j'), 10);
                if (!Array.isArray(field.choicesDep[i])) {
                    field.choicesDep[i] = [];
                }
                field.choicesDep[i].splice(j + 1, 0, '');
                renderFieldInspector();
                syncToInput();
            });

            $fieldPanel.find('.cpp-dep-remove').on('click', function() {
                var i = parseInt($(this).attr('data-i'), 10);
                var j = parseInt($(this).attr('data-j'), 10);
                if (!Array.isArray(field.choicesDep[i]) || field.choicesDep[i].length <= 1) {
                    field.choicesDep[i] = [''];
                } else {
                    field.choicesDep[i].splice(j, 1);
                }
                renderCanvasFields();
                renderFieldInspector();
                syncToInput();
            });

            // Native Drag & Drop reordering for Radio Choices
            var choiceDragFrom = -1;
            $fieldPanel.find('.cpp-choice-item')
                .on('dragstart', function(e) {
                    // Don't hijack text selection inside inputs
                    if ($(e.target).is('input, select, textarea, button')) {
                        e.preventDefault();
                        return;
                    }
                    choiceDragFrom = parseInt($(this).attr('data-choice-idx'), 10);
                    $(this).addClass('is-dragging');
                    var dt = e.originalEvent.dataTransfer;
                    if (dt) {
                        dt.effectAllowed = 'move';
                        dt.setData('text/plain', 'choice:' + choiceDragFrom);
                    }
                })
                .on('dragover', function(e) {
                    if (choiceDragFrom < 0) {
                        return;
                    }
                    e.preventDefault();
                    $(this).addClass('is-drag-over');
                })
                .on('dragleave', function() {
                    $(this).removeClass('is-drag-over');
                })
                .on('drop', function(e) {
                    if (choiceDragFrom < 0) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    var toIdx = parseInt($(this).attr('data-choice-idx'), 10);
                    $(this).removeClass('is-drag-over');
                    if (!isNaN(toIdx) && toIdx !== choiceDragFrom) {
                        moveChoice(field, choiceDragFrom, toIdx);
                    }
                    choiceDragFrom = -1;
                })
                .on('dragend', function() {
                    choiceDragFrom = -1;
                    $fieldPanel.find('.cpp-choice-item').removeClass('is-dragging is-drag-over');
                });
        }

        function moveChoice(field, fromIdx, toIdx) {
            var c  = field.choices.splice(fromIdx, 1)[0];
            var cv = field.choicesVal.splice(fromIdx, 1)[0];
            var cd = field.choicesDep.splice(fromIdx, 1)[0];
            field.choices.splice(toIdx, 0, c);
            field.choicesVal.splice(toIdx, 0, cv);
            field.choicesDep.splice(toIdx, 0, cd);
            renderCanvasFields();
            renderFieldInspector();
            syncToInput();
        }

        function addFieldAt(ftype, insertIndex) {
            var obj = createControl(ftype);
            if (!obj || obj.isProStub) {
                return;
            }
            obj.init();
            obj.name = nextFieldName();
            var idx = (typeof insertIndex === 'number' && insertIndex >= 0 && insertIndex <= items.length)
                ? insertIndex
                : items.length;
            items.splice(idx, 0, obj);
            selectedIdx = idx;
            syncToInput();
            renderCanvasHeader();
            renderCanvasFields(idx);
            renderFieldInspector();
            switchInspectorTab('field');
        }

        function moveField(fromIdx, toIdx) {
            if (fromIdx < 0 || fromIdx >= items.length || toIdx < 0 || toIdx >= items.length || fromIdx === toIdx) {
                return;
            }
            var moved = items.splice(fromIdx, 1)[0];
            items.splice(toIdx, 0, moved);
            if (selectedIdx === fromIdx) {
                selectedIdx = toIdx;
            }
            syncToInput();
            renderCanvasFields(toIdx);
            if (selectedIdx >= 0) {
                renderFieldInspector();
            }
        }

        function duplicateField(idx) {
            if (!items[idx]) {
                return;
            }
            var cloneObj = createControl(items[idx].ftype);
            if (!cloneObj) {
                return;
            }
            var rawCopy = JSON.parse(JSON.stringify(items[idx], function(k, v) {
                return (k === 'fBuild' || k === 'isProStub' || typeof v === 'function') ? undefined : v;
            }));
            cloneObj = $.extend(true, cloneObj, rawCopy, { name: nextFieldName() });
            items.splice(idx + 1, 0, cloneObj);
            selectedIdx = idx + 1;
            syncToInput();
            renderCanvasFields(selectedIdx);
            renderFieldInspector();
            switchInspectorTab('field');
        }

        function deleteField(idx) {
            if (!items[idx]) {
                return;
            }
            items.splice(idx, 1);
            if (selectedIdx === idx) {
                selectedIdx = items.length > 0 ? Math.min(idx, items.length - 1) : -1;
            } else if (selectedIdx > idx) {
                selectedIdx--;
            }
            syncToInput();
            renderCanvasFields();
            renderFieldInspector();
            if (selectedIdx < 0) {
                switchInspectorTab('add');
            }
        }

        function computeCanvasDropIndex(clientY) {
            var cards = $canvasList.children('.cpp-canvas-field').toArray();
            if (cards.length === 0) {
                return 0;
            }
            for (var i = 0; i < cards.length; i++) {
                var rect = cards[i].getBoundingClientRect();
                var mid  = rect.top + rect.height / 2;
                if (clientY < mid) {
                    return i;
                }
            }
            return cards.length;
        }

        function placeDropIndicator(index) {
            var cards = $canvasList.children('.cpp-canvas-field');
            if (cards.length === 0) {
                $canvasList.addClass('is-drag-over');
                return;
            }
            $canvasList.removeClass('is-drag-over');
            if (index <= 0) {
                $dropIndicator.insertBefore(cards.first());
            } else if (index >= cards.length) {
                $dropIndicator.insertAfter(cards.last());
            } else {
                $dropIndicator.insertBefore(cards.eq(index));
            }
        }

        function clearDragVisuals() {
            dragState.active    = false;
            dragState.source    = null;
            dragState.ftype     = null;
            dragState.fromIndex = -1;
            dragState.dropIndex = -1;
            $dropIndicator.detach();
            $canvasList.removeClass('is-drag-over');
            $studio.find('.is-dragging').removeClass('is-dragging');
        }

        // Inspector Tab clicks
        $studio.on('click', '.cpp-inspector-tab', function() {
            var key = $(this).attr('data-itab');
            switchInspectorTab(key);
            if (key === 'header') {
                selectedIdx = -2;
                renderCanvasHeader();
                renderCanvasFields();
                renderHeaderInspector();
            }
        });

        // Palette: Click or Keyboard Enter/Space to add
        $paletteActive.on('click keydown', '.cpp-palette-item', function(e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') {
                return;
            }
            if (e.type === 'keydown') {
                e.preventDefault();
            }
            addFieldAt($(this).attr('data-ftype'));
        });

        // Palette: Drag Start / End
        $paletteActive.on('dragstart', '.cpp-palette-item', function(e) {
            dragState.active    = true;
            dragState.source    = 'palette';
            dragState.ftype     = $(this).attr('data-ftype');
            dragState.fromIndex = -1;
            $(this).addClass('is-dragging');
            var dt = e.originalEvent.dataTransfer;
            if (dt) {
                dt.effectAllowed = 'copy';
                dt.setData('text/plain', 'palette:' + dragState.ftype);
            }
        });
        $paletteActive.on('dragend', '.cpp-palette-item', clearDragVisuals);

        // Canvas Header click -> Edit Poll Header
        $canvasHeader.on('click', function() {
            selectedIdx = -2;
            renderCanvasHeader();
            renderCanvasFields();
            renderHeaderInspector();
            switchInspectorTab('header');
        });

        // Canvas Field interactions (select, move up/down, duplicate, delete)
        $canvasList.on('click', '.cpp-canvas-field', function(e) {
            if ($(e.target).closest('.cpp-field-actions').length) {
                return;
            }
            selectedIdx = parseInt($(this).attr('data-index'), 10);
            renderCanvasHeader();
            renderCanvasFields();
            renderFieldInspector();
            switchInspectorTab('field');
        });

        $canvasList.on('click', '.cpp-act-up', function(e) {
            e.stopPropagation();
            var idx = parseInt($(this).attr('data-index'), 10);
            moveField(idx, idx - 1);
        });

        $canvasList.on('click', '.cpp-act-down', function(e) {
            e.stopPropagation();
            var idx = parseInt($(this).attr('data-index'), 10);
            moveField(idx, idx + 1);
        });

        $canvasList.on('click', '.cpp-act-dup', function(e) {
            e.stopPropagation();
            duplicateField(parseInt($(this).attr('data-index'), 10));
        });

        $canvasList.on('click', '.cpp-act-del', function(e) {
            e.stopPropagation();
            deleteField(parseInt($(this).attr('data-index'), 10));
        });

        // Canvas Field Drag Start / End
        $canvasList.on('dragstart', '.cpp-canvas-field', function(e) {
            if ($(e.target).closest('button, input, a').length) {
                e.preventDefault();
                return;
            }
            dragState.active    = true;
            dragState.source    = 'canvas';
            dragState.fromIndex = parseInt($(this).attr('data-index'), 10);
            $(this).addClass('is-dragging');
            var dt = e.originalEvent.dataTransfer;
            if (dt) {
                dt.effectAllowed = 'move';
                dt.setData('text/plain', 'canvas:' + dragState.fromIndex);
            }
        });
        $canvasList.on('dragend', '.cpp-canvas-field', clearDragVisuals);

        // Canvas Drop Zone (handles both Palette->Canvas and Canvas->Canvas seamlessly)
        $canvasList.on('dragover', function(e) {
            if (!dragState.active) {
                return;
            }
            e.preventDefault();
            var dt = e.originalEvent.dataTransfer;
            if (dt) {
                dt.dropEffect = dragState.source === 'palette' ? 'copy' : 'move';
            }
            var targetIdx = computeCanvasDropIndex(e.originalEvent.clientY);
            dragState.dropIndex = targetIdx;
            placeDropIndicator(targetIdx);
        });

        $canvasList.on('dragleave', function(e) {
            if (!dragState.active) {
                return;
            }
            var related = e.originalEvent.relatedTarget;
            if (!related || !$.contains($canvasList[0], related)) {
                $dropIndicator.detach();
                $canvasList.removeClass('is-drag-over');
            }
        });

        $canvasList.on('drop', function(e) {
            if (!dragState.active) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();

            var dropIdx = dragState.dropIndex >= 0
                ? dragState.dropIndex
                : computeCanvasDropIndex(e.originalEvent.clientY);

            if (dragState.source === 'palette' && dragState.ftype) {
                var ftype = dragState.ftype;
                clearDragVisuals();
                addFieldAt(ftype, dropIdx);
            } else if (dragState.source === 'canvas' && dragState.fromIndex >= 0) {
                var fromIdx = dragState.fromIndex;
                var adjustedTo = dropIdx > fromIdx ? dropIdx - 1 : dropIdx;
                clearDragVisuals();
                moveField(fromIdx, adjustedTo);
            } else {
                clearDragVisuals();
            }
        });

        // Quick "+ Add Question" button in canvas toolbar
        $('#cpp-quick-add-radio').on('click', function() {
            addFieldAt('fradio');
        });

        // Ensure JSON is fresh right before submitting the poll settings form
        $structInput.closest('form').on('submit', function() {
            syncToInput();
        });

        // Initial Load from #form_structure
        (function loadInitial() {
            var parsed = null;
            try {
                parsed = JSON.parse($structInput.val());
            } catch (err) {
                parsed = null;
            }

            items = [];
            if (Array.isArray(parsed) && parsed.length === 2) {
                if (Array.isArray(parsed[0])) {
                    for (var i = 0; i < parsed[0].length; i++) {
                        var raw = parsed[0][i];
                        if (!raw || typeof raw.ftype !== 'string') {
                            continue;
                        }
                        var inst = createControl(raw.ftype);
                        if (!inst) {
                            continue;
                        }
                        inst = $.extend(true, inst, raw);
                        items.push(inst);
                    }
                }
                if (Array.isArray(parsed[1]) && parsed[1][0]) {
                    formMeta = $.extend(formMeta, parsed[1][0]);
                }
            }

            renderPalette();
            renderCanvasHeader();
            renderCanvasFields();
            renderHeaderInspector();
            renderFieldInspector();
            syncEmailFieldDropdown();
        })();
    }

    /* -------------------------------------------------------------------------
     * Modern Admin Navigation Tabs (persisted per page via sessionStorage/hash)
     * ------------------------------------------------------------------------- */
    function initAdminTabs() {
        var $nav = $('.cpp-nav-tabs');
        if (!$nav.length) {
            return;
        }
        var storageKey = 'cppolls_tab_' + ($nav.attr('data-tab-group') || 'default');

        function activateTab(tabId) {
            var $targetBtn   = $nav.find('[data-cpp-tab="' + tabId + '"]');
            var $targetPanel = $('.cpp-tab-panel[data-cpp-panel="' + tabId + '"]');
            if (!$targetBtn.length || !$targetPanel.length) {
                return false;
            }
            $nav.find('[data-cpp-tab]').removeClass('is-active').attr('aria-selected', 'false');
            $targetBtn.addClass('is-active').attr('aria-selected', 'true');
            $('.cpp-tab-panel').removeClass('is-active').attr('hidden', 'hidden');
            $targetPanel.addClass('is-active').removeAttr('hidden');
            try {
                window.sessionStorage.setItem(storageKey, tabId);
            } catch (e) {}
            return true;
        }

        $nav.on('click', '[data-cpp-tab]', function(e) {
            e.preventDefault();
            var tabId = $(this).attr('data-cpp-tab');
            activateTab(tabId);
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#tab-' + tabId);
            }
        });

        // Restore active tab from URL hash or sessionStorage
        var initialTab = '';
        if (window.location.hash && window.location.hash.indexOf('#tab-') === 0) {
            initialTab = window.location.hash.replace('#tab-', '');
        } else {
            try {
                initialTab = window.sessionStorage.getItem(storageKey) || '';
            } catch (e) {}
        }

        if (!initialTab || !activateTab(initialTab)) {
            var firstId = $nav.find('[data-cpp-tab]').first().attr('data-cpp-tab');
            if (firstId) {
                activateTab(firstId);
            }
        }
    }

    /* -------------------------------------------------------------------------
     * Copy-to-Clipboard Shortcode Pills
     * ------------------------------------------------------------------------- */
    function initCopyShortcodes() {
        $(document).on('click', '.cpp-copy-shortcode', function() {
            var $btn = $(this);
            var text = $btn.attr('data-copy') || '';
            if (!text) {
                return;
            }

            function showCopied() {
                var $label = $btn.find('.cpp-copy-label');
                var orig   = $label.attr('data-orig') || $label.text();
                $label.attr('data-orig', orig).text('Copied!');
                $btn.addClass('is-copied');
                setTimeout(function() {
                    $label.text(orig);
                    $btn.removeClass('is-copied');
                }, 1600);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(showCopied, function() {});
            } else {
                var $tmp = $('<textarea/>').val(text).css({ position: 'fixed', opacity: 0 }).appendTo('body');
                $tmp[0].select();
                try {
                    document.execCommand('copy');
                    showCopied();
                } catch (e) {}
                $tmp.remove();
            }
        });
    }

    /* -------------------------------------------------------------------------
     * Live Captcha Preview Updater
     * ------------------------------------------------------------------------- */
    function initCaptchaPreview() {
        var cfg = window.CP_Polls_Admin_Config || {};
        var img = document.getElementById('captchaimg');
        var f   = document.forms.cpformconf;
        if (!img || !f || !cfg.captchaPreviewUrl) {
            return;
        }
        var randCaptcha = 1;

        function refreshPreview() {
            var cvBg   = (f.cv_background ? f.cv_background.value : 'ffffff').replace('#', '');
            var cvBrd  = (f.cv_border ? f.cv_border.value : '000000').replace('#', '');
            var cvFont = (f.cv_font && f.cv_font.options && f.cv_font.selectedIndex >= 0)
                ? f.cv_font.options[f.cv_font.selectedIndex].value
                : 'font-1.ttf';

            var qs = '&width=' + encodeURIComponent(f.cv_width ? f.cv_width.value : '170') +
                '&height=' + encodeURIComponent(f.cv_height ? f.cv_height.value : '60') +
                '&letter_count=' + encodeURIComponent(f.cv_chars ? f.cv_chars.value : '5') +
                '&min_size=' + encodeURIComponent(f.cv_min_font_size ? f.cv_min_font_size.value : '25') +
                '&max_size=' + encodeURIComponent(f.cv_max_font_size ? f.cv_max_font_size.value : '35') +
                '&noise=' + encodeURIComponent(f.cv_noise ? f.cv_noise.value : '200') +
                '&noiselength=' + encodeURIComponent(f.cv_noise_length ? f.cv_noise_length.value : '4') +
                '&bcolor=' + encodeURIComponent(cvBg) +
                '&border=' + encodeURIComponent(cvBrd) +
                '&font=' + encodeURIComponent(cvFont) +
                '&r=' + (randCaptcha++);

            img.src = cfg.captchaPreviewUrl + qs;
        }

        $(document).on(
            'change blur',
            'input[name="cv_width"], input[name="cv_height"], input[name="cv_chars"], input[name="cv_min_font_size"], input[name="cv_max_font_size"], input[name="cv_noise"], input[name="cv_noise_length"], input[name="cv_background"], input[name="cv_border"], select[name="cv_font"]',
            refreshPreview
        );
        $('#cpp-refresh-captcha').on('click', refreshPreview);
        refreshPreview();
    }

    /* -------------------------------------------------------------------------
     * Votes List & Print Helpers
     * ------------------------------------------------------------------------- */
    function initVotesHelpers() {
        $('#cppolls-select-all').on('change', function() {
            $('.cppolls-row-cb').prop('checked', $(this).is(':checked'));
        });

        $(document).on('click', '.cpp-delete-single-vote', function() {
            var id  = $(this).attr('data-vote-id');
            var msg = $(this).attr('data-confirm') || 'Are you sure you want to delete this vote record?';
            if (window.confirm(msg)) {
                $('#cppolls-single-delete-id').val(id);
                $('#cppolls-single-delete-form').trigger('submit');
            }
        });

        $(document).on('click', '.cpp-print-btn', function() {
            var el = document.getElementById('dex_printable_contents');
            if (!el) {
                return;
            }
            var w = window.open('', '_blank', 'width=900,height=650');
            if (!w) {
                return;
            }
            w.document.write(
                '<!doctype html><html><head><title>CP Polls Print</title>' +
                '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;padding:24px;color:#1d2327;}' +
                '.cpnopr{display:none!important;}table{width:100%;border-collapse:collapse;font-size:13px;}' +
                'th,td{padding:8px 10px;border:1px solid #dcdcde;text-align:left;vertical-align:top;}th{background:#f6f7f7;}</style>' +
                '</head><body>' + el.innerHTML + '</body></html>'
            );
            w.document.close();
            w.focus();
            w.print();
            w.close();
        });
    }

    /* -------------------------------------------------------------------------
     * High-DPI Modern Canvas Line Charts (Reports Screen)
     * ------------------------------------------------------------------------- */
    function initReportCharts() {
        $('canvas.cpp-line-chart').each(function() {
            var canvas = this;
            if (!canvas.getContext) {
                return;
            }
            var raw = $(canvas).attr('data-questions');
            if (!raw) {
                return;
            }
            var seriesList;
            try {
                seriesList = JSON.parse(raw);
            } catch (e) {
                return;
            }
            if (!Array.isArray(seriesList) || !seriesList.length) {
                return;
            }

            var dpr    = window.devicePixelRatio || 1;
            var cssW   = Math.max(280, Math.floor($(canvas).parent().width() || 360));
            var cssH   = parseInt($(canvas).attr('data-height'), 10) || 210;
            canvas.width        = cssW * dpr;
            canvas.height       = cssH * dpr;
            canvas.style.width  = cssW + 'px';
            canvas.style.height = cssH + 'px';

            var ctx = canvas.getContext('2d');
            ctx.scale(dpr, dpr);

            var padL = 34;
            var padR = 14;
            var padT = 16;
            var padB = 24;
            var plotW = cssW - padL - padR;
            var plotH = cssH - padT - padB;

            var maxVal = 0;
            var maxLen = 0;
            seriesList.forEach(function(s) {
                var vals = Array.isArray(s.values) ? s.values : [];
                if (vals.length > maxLen) {
                    maxLen = vals.length;
                }
                vals.forEach(function(v) {
                    if (v > maxVal) {
                        maxVal = v;
                    }
                });
            });

            var yMax  = Math.max(4, Math.ceil(maxVal * 1.15));
            var ticks = 4;

            // Gridlines & Y labels
            ctx.font      = '11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
            ctx.fillStyle = '#646970';
            ctx.textAlign = 'right';

            for (var t = 0; t <= ticks; t++) {
                var val = Math.round((yMax / ticks) * (ticks - t));
                var y   = Math.round(padT + (plotH / ticks) * t) + 0.5;
                ctx.strokeStyle = '#eceef1';
                ctx.lineWidth   = 1;
                ctx.beginPath();
                ctx.moveTo(padL, y);
                ctx.lineTo(cssW - padR, y);
                ctx.stroke();
                ctx.fillText(String(val), padL - 6, y + 4);
            }

            if (maxLen === 0) {
                ctx.textAlign = 'center';
                ctx.fillStyle = '#8c8f94';
                ctx.fillText('No submissions in this range', padL + plotW / 2, padT + plotH / 2);
                return;
            }

            seriesList.forEach(function(s) {
                var vals  = Array.isArray(s.values) ? s.values : [];
                var color = s.color || '#2271b1';
                if (!vals.length) {
                    return;
                }

                var points = vals.map(function(v, idx) {
                    var x = vals.length > 1
                        ? padL + (idx / (vals.length - 1)) * plotW
                        : padL + plotW / 2;
                    var y = padT + plotH - (v / yMax) * plotH;
                    return { x: x, y: y };
                });

                // Soft gradient area fill
                var grad = ctx.createLinearGradient(0, padT, 0, padT + plotH);
                grad.addColorStop(0, 'rgba(34, 113, 177, 0.20)');
                grad.addColorStop(1, 'rgba(34, 113, 177, 0.01)');

                ctx.beginPath();
                ctx.moveTo(points[0].x, padT + plotH);
                points.forEach(function(pt) { ctx.lineTo(pt.x, pt.y); });
                ctx.lineTo(points[points.length - 1].x, padT + plotH);
                ctx.closePath();
                ctx.fillStyle = grad;
                ctx.fill();

                // Crisp line stroke
                ctx.beginPath();
                points.forEach(function(pt, idx) {
                    if (idx === 0) {
                        ctx.moveTo(pt.x, pt.y);
                    } else {
                        ctx.lineTo(pt.x, pt.y);
                    }
                });
                ctx.strokeStyle = color;
                ctx.lineWidth   = 2;
                ctx.lineJoin    = 'round';
                ctx.stroke();

                // Data dots (only if reasonable count so long date ranges stay clean)
                if (points.length <= 45) {
                    points.forEach(function(pt) {
                        ctx.beginPath();
                        ctx.arc(pt.x, pt.y, 3, 0, Math.PI * 2);
                        ctx.fillStyle   = '#ffffff';
                        ctx.fill();
                        ctx.lineWidth   = 2;
                        ctx.strokeStyle = color;
                        ctx.stroke();
                    });
                }
            });
        });
    }

    /* -------------------------------------------------------------------------
     * Custom CSS CodeMirror Initializer
     * ------------------------------------------------------------------------- */
    function initCodeEditor() {
        var el = document.getElementById('editionarea');
        if (!el || typeof window.wp === 'undefined' || !window.wp.codeEditor) {
            return;
        }
        var settings = window.wp.codeEditor.defaultSettings ? $.extend(true, {}, window.wp.codeEditor.defaultSettings) : {};
        settings.codemirror = $.extend({}, settings.codemirror, { mode: 'css', lineNumbers: true });
        window.wp.codeEditor.initialize($(el), settings);
    }

    $(function() {
        initAdminTabs();
        initCopyShortcodes();
        initVisualBuilder();
        initCaptchaPreview();
        initVotesHelpers();
        initReportCharts();
        initCodeEditor();
    });
})(jQuery);
