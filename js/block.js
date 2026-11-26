(function(blocks, element, blockEditor, components, serverSideRender, i18n) {
    'use strict';

    if (!blocks || !element || !components) {
        return;
    }

    var el                = element.createElement;
    var Fragment          = element.Fragment;
    var __                = i18n && i18n.__ ? i18n.__ : function(s) { return s; };
    var InspectorControls = blockEditor && blockEditor.InspectorControls ? blockEditor.InspectorControls : null;
    var useBlockProps     = blockEditor && blockEditor.useBlockProps ? blockEditor.useBlockProps : function() { return {}; };
    var SelectControl     = components.SelectControl;
    var PanelBody         = components.PanelBody;
    var Notice            = components.Notice;
    var ServerSideRender  = serverSideRender;

    var iconCppolls = el('img', {
        width: 20,
        height: 20,
        alt: '',
        src: 'data:image/gif;base64,R0lGODlhFAARAOYAAO/n6f/8//38/eLi+/b2/ubp+ufr9env+uPt/NDi9t/r+Feo9/j5+sTf90ms/obB81Or8Vas7VOh2luo4nq660Cn7Eqj41Gm31it6FSg1HW348fc6jeq8kKj4Uqj2k6q5Umg1Uuj2UibzU+l2qTa/ajS7Tmm4juj3j+m30Om4UKi2Eqp31Ok0nC65GWixpnS9J7Y+qjS66zW77zj+jak3kGx6EKw50mm112y33LC6r/k+Mni7z6n10Gr3kWx4kml0YfN76nf96bX7bTR3lqmx6nU5TijzEeozUekxtbr80apyrPi8rXd6rri77zi78Pg6fv+/5HK27/k7+f5/uHv89/09167x8vw8o3Iytn+//D///H///P7+97/+ff6+OT06Pj7+P3/+/L+5Pz/9/r79v39+v39+/79+vv6+f/5+f////7+/vHx8QAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACwAAAAAFAARAAAHnYAMSEgMhYaHiIYODgwSEiA3kTc9PT5mZmiHi42PkpOVl5mGEBAMGRkhK6orJiY0YWFlhzY2pqe3uIZghrSJvogsLLa4xLeGCwsMExMeP84/R9HSR4YREQwXFx0p3Cko3+Ao1dfZ293h4IY1Nb/tDBgYw7nt8AwqKkYV+hXuODgMHz7wsEDQgjsiRAAKLGiwHUI1ECNK/GXFijtfgQAAOw=='
    });

    blocks.registerBlockType('cppolls/form-rendering', {
        apiVersion: 3,
        title: __('CP Polls', 'cp-polls'),
        icon: iconCppolls,
        category: 'cppolls',
        supports: {
            customClassName: false,
            className: false
        },
        attributes: {
            formId: {
                type: 'string',
                default: ''
            },
            instanceId: {
                type: 'string',
                default: ''
            }
        },
        edit: function(props) {
            var blockProps    = useBlockProps();
            var attributes    = props.attributes;
            var setAttributes = props.setAttributes;
            var rawForms      = (typeof window.cppolls_forms !== 'undefined' && Array.isArray(window.cppolls_forms.forms))
                ? window.cppolls_forms.forms
                : [];

            if (!rawForms.length) {
                return el(
                    'div',
                    blockProps,
                    Notice
                        ? el(Notice, { status: 'warning', isDismissible: false }, __('Please create a poll first under Settings -> CP Polls.', 'cp-polls'))
                        : el('p', null, __('Please create a poll first under Settings -> CP Polls.', 'cp-polls'))
                );
            }

            var selectOptions = [
                { value: '', label: __('— Select a poll —', 'cp-polls') }
            ].concat(rawForms);

            var activeFormId = attributes.formId || '';

            return el(
                'div',
                blockProps,
                InspectorControls && el(
                    InspectorControls,
                    { key: 'cppolls_inspector' },
                    el(
                        PanelBody,
                        { title: __('Poll Settings', 'cp-polls'), initialOpen: true },
                        el(SelectControl, {
                            label: __('Select Poll', 'cp-polls'),
                            value: activeFormId,
                            options: selectOptions,
                            onChange: function(val) {
                                setAttributes({ formId: val });
                            }
                        })
                    ),
                    el(
                        PanelBody,
                        { title: __('Help & Support', 'cp-polls'), initialOpen: false },
                        el('p', null,
                            __('Need help configuring your poll? ', 'cp-polls'),
                            el('a', {
                                href: 'https://wordpress.org/support/plugin/cp-polls',
                                target: '_blank',
                                rel: 'noopener noreferrer'
                            }, __('Visit Support Forum', 'cp-polls'))
                        )
                    )
                ),
                el(SelectControl, {
                    label: __('CP Polls', 'cp-polls'),
                    value: activeFormId,
                    options: selectOptions,
                    onChange: function(val) {
                        setAttributes({ formId: val });
                    }
                }),
                activeFormId && ServerSideRender && el(ServerSideRender, {
                    block: 'cppolls/form-rendering',
                    attributes: {
                        formId: activeFormId,
                        instanceId: attributes.instanceId || ''
                    }
                })
            );
        },
        save: function() {
            return null;
        }
    });
})(
    window.wp && window.wp.blocks,
    window.wp && window.wp.element,
    window.wp && (window.wp.blockEditor || window.wp.editor),
    window.wp && window.wp.components,
    window.wp && window.wp.serverSideRender,
    window.wp && window.wp.i18n
);
