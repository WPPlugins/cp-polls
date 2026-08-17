function cppolls_renderForm(id) {
    var $iframe = jQuery('iframe[name="editor-canvas"]');
    var inIframe = $iframe.length > 0;
    
    // Search the iframe if we are in the editor, otherwise search the main document
    var $context = inIframe ? $iframe.contents() : jQuery(document);

    var $formStructure = jQuery("#form_structure" + id, $context);
    var $fbuilderDiv   = jQuery("#fbuilder_" + id, $context);

    if ($formStructure.length && $fbuilderDiv.length) {      
        
        var $tempContainer;
        var $structurePlaceholder;
        var $builderPlaceholder;

        if (inIframe) {
            // 1. Create invisible placeholders (namespaced with cppolls_) to prevent conflicts
            $structurePlaceholder = jQuery('<div style="display:none;" id="cppolls_placeholder_struct_' + id + '"></div>');
            $builderPlaceholder   = jQuery('<div style="display:none;" id="cppolls_placeholder_build_' + id + '"></div>');
            
            $formStructure.before($structurePlaceholder);
            $fbuilderDiv.before($builderPlaceholder);

            // 2. Create a fake <form> in the main document. Namespaced to prevent conflict.
            $tempContainer = jQuery('<form id="cppolls_temp_form_' + id + '" style="position:fixed; top:0; left:0; width:800px; height:800px; visibility:hidden; z-index:-9999;"></form>').appendTo('body');
            
            // Move elements to the main document
            $tempContainer.append($formStructure).append($fbuilderDiv);
        }

        try {
            // 3. Initialize the form builder[cite: 7]
            var cp_appbooking_fbuilder_myconfig = {"obj":"{\"pub\":true,\"identifier\":\"_"+id+"\",\"messages\": {}}"};
            var f = jQuery("#fbuilder_" + id).fbuilder(jQuery.parseJSON(cp_appbooking_fbuilder_myconfig.obj));
            f.fBuild.loadData("form_structure" + id);
        } catch(e) {
            console.error("CP Polls Builder Error:", e);
        }

        if (inIframe) {
            // 4. Wait half a second to allow all asynchronous math/rendering to finish
            setTimeout(function() {
                // Move elements back to their exact original locations inside the iframe
                $structurePlaceholder.before($formStructure).remove();
                $builderPlaceholder.before($fbuilderDiv).remove();
                
                // Clean up our temporary form
                $tempContainer.remove();
            }, 500); 
        }

    } else {
        // If the ServerSideRender hasn't fetched the PHP HTML yet, wait and try again[cite: 7]
        setTimeout(function() { 
            cppolls_renderForm(id); 
        }, 100);
    }
}

jQuery(function() {             
    (function( blocks, element, blockEditor, components, serverSideRender ) {
        var el = element.createElement;
        var Fragment = element.Fragment;
        var useEffect = element.useEffect;
        
        // Handle backward compatibility just in case WP version is older
        var InspectorControls = blockEditor ? blockEditor.InspectorControls : window.wp.editor.InspectorControls;        
        var SelectControl = components.SelectControl;
        var PanelBody = components.PanelBody;
        var ServerSideRender = serverSideRender;

        const iconcppolls = el('img', { width: 20, height: 20, src:  "data:image/gif;base64,R0lGODlhFAARAOYAAO/n6f/8//38/eLi+/b2/ubp+ufr9env+uPt/NDi9t/r+Feo9/j5+sTf90ms/obB81Or8Vas7VOh2luo4nq660Cn7Eqj41Gm31it6FSg1HW348fc6jeq8kKj4Uqj2k6q5Umg1Uuj2UibzU+l2qTa/ajS7Tmm4juj3j+m30Om4UKi2Eqp31Ok0nC65GWixpnS9J7Y+qjS66zW77zj+jak3kGx6EKw50mm112y33LC6r/k+Mni7z6n10Gr3kWx4kml0YfN76nf96bX7bTR3lqmx6nU5TijzEeozUekxtbr80apyrPi8rXd6rri77zi78Pg6fv+/5HK27/k7+f5/uHv89/09167x8vw8o3Iytn+//D///H///P7+97/+ff6+OT06Pj7+P3/+/L+5Pz/9/r79v39+v39+/79+vv6+f/5+f////7+/vHx8QAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAACwAAAAAFAARAAAHnYAMSEgMhYaHiIYODgwSEiA3kTc9PT5mZmiHi42PkpOVl5mGEBAMGRkhK6orJiY0YWFlhzY2pqe3uIZghrSJvogsLLa4xLeGCwsMExMeP84/R9HSR4YREQwXFx0p3Cko3+Ao1dfZ293h4IY1Nb/tDBgYw7nt8AwqKkYV+hXuODgMHz7wsEDQgjsiRAAKLGiwHUI1ECNK/GXFijtfgQAAOw==" } );            
                
        /* Plugin Category[cite: 7] */
        var categorySlug = 'cppolls';
        var categoryExists = blocks.getCategories().some(function(cat) { return cat.slug === categorySlug; });
        if (!categoryExists) {
            blocks.getCategories().push({slug: categorySlug, title: 'CP Polls'});
        }

        blocks.registerBlockType( 'cppolls/form-rendering', {
            apiVersion: 3, 
            title: 'CP Polls', 
            icon: iconcppolls,    
            category: 'cppolls',
            supports: {
                customClassName: false,
                className: false
            },
            attributes: {
                formId: { type: 'string' },
                instanceId: { type: 'string' }
            },           
            edit: function( props ) {             
                var attributes = props.attributes;
                var setAttributes = props.setAttributes;
                var isSelected = props.isSelected;
                var formOptions = typeof cppolls_forms !== 'undefined' ? cppolls_forms.forms : [];

                useEffect(function() {
                    if (!formOptions.length) return;
                    
                    var currentFormId = attributes.formId;
                    var currentInstanceId = attributes.instanceId;
                    var needsUpdate = false;

                    if (!currentInstanceId) {                        
                        currentInstanceId = formOptions[0].value + parseInt(Math.random() * 100000, 10);
                        needsUpdate = true;
                    }
                    if (!currentFormId) {
                        currentFormId = formOptions[0].value;
                        needsUpdate = true;
                    }

                    if (needsUpdate) {
                        setAttributes({ formId: currentFormId, instanceId: currentInstanceId });
                    }

                    if (currentInstanceId) {
                        cppolls_renderForm(currentInstanceId);
                    }
                }, []); 

                if (!formOptions.length) {
                    return el("div", null, 'Please create a payment form first.');
                }
                                                       
                return el(
                    Fragment, 
                    null,
                    isSelected && el(
                        InspectorControls,
                        { key: 'cppolls_inspector' },
                        el(
                            PanelBody,
                            { title: 'Help & Support' },
                            el('span', { style: { fontStyle: 'italic' } }, 'If you need help: '),
                            el('a', { href: 'https://wordpress.dwbooster.com/contact-us', target: '_blank' }, 'CLICK HERE')
                        )
                    ),			    		
                    el(SelectControl, {
                        value: attributes.formId,
                        options: formOptions,
                        onChange: function(evt) {         
                            var newInstanceId = evt + parseInt(Math.random() * 100000, 10);
                            setAttributes({ formId: evt, instanceId: newInstanceId });
                            cppolls_renderForm(newInstanceId);                                   
                        }
                    }),
                    el(ServerSideRender, {
                        block: "cppolls/form-rendering",
                        attributes: attributes
                    })			    		
                );
            },
            save: function() {
                return null; 
            }
        });
    })(
        window.wp.blocks,
        window.wp.element,
        window.wp.blockEditor || window.wp.editor,
        window.wp.components,
        window.wp.serverSideRender
    );
});