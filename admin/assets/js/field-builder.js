jQuery(function ($) {
    'use strict';

    const $list = $('#mf-fields-list');
    const template = $('#mf-field-row-template').html();

    if (!$list.length || !template) {
        return;
    }

    /**
     * Generate a field name from its label.
     */
    function makeFieldName(value) {
        return String(value || '')
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s_-]/g, '')
            .replace(/[\s-]+/g, '_')
            .replace(/_+/g, '_');
    }

    /**
     * Update the field row title.
     */
    function updateRowTitle($row) {
        const label = $.trim(
            $row.children('.mf-field-row-content')
                .children('.mf-field-grid')
                .find('.mf-field-label')
                .first()
                .val() || ''
        );

        $row.children('.mf-field-row-top')
            .find('.mf-field-row-title')
            .text(label || 'New Field');
    }

    /**
     * Replace the index belonging to one field collection.
     */
    function replaceCollectionIndex(name, prefix, index) {
        const escapedPrefix = prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const pattern = new RegExp('^' + escapedPrefix + '\\[\\d+\\]');

        return name.replace(pattern, prefix + '[' + index + ']');
    }

    /**
     * Reindex Flexible Content layouts and their nested fields.
     *
     * Layout inputs are a separate collection from normal subfields, so they
     * must be updated explicitly when their parent field moves.
     */
    function reindexFlexibleLayouts($wrap, prefix) {
        const $layouts = $wrap.children('.mf-flexible-layouts-list');

        if (!$layouts.length) {
            return;
        }

        $layouts.attr('data-prefix', prefix + '[layouts]');

        $layouts.children('.mf-flexible-layout').each(function (index) {
            const $layout = $(this);
            const layoutPrefix = prefix + '[layouts]';

            $layout.attr('data-layout-index', index);

            $layout.find('[name]').each(function () {
                const name = $(this).attr('name');

                if (name) {
                    $(this).attr(
                        'name',
                        replaceCollectionIndex(name, layoutPrefix, index)
                    );
                }
            });

            const $subFields = $layout.children('.mf-sub-fields-wrap')
                .children('.mf-sub-fields-list');

            if ($subFields.length) {
                $subFields.attr(
                    'data-prefix',
                    layoutPrefix + '[' + index + '][sub_fields]'
                );

                reindexCollection($subFields);
            }
        });
    }

    /**
     * Reindex a field collection recursively.
     */
    function reindexCollection($container) {
        const prefix = $container.attr('data-prefix');

        if (!prefix) {
            return;
        }

        $container.children('.mf-field-row').each(function (index) {
            const $row = $(this);

            // Update this row and all its descendant input names.
            $row.find('[name]').addBack('[name]').each(function () {
                const currentName = $(this).attr('name');

                if (currentName) {
                    $(this).attr(
                        'name',
                        replaceCollectionIndex(currentName, prefix, index)
                    );
                }
            });

            // Update the nested collection prefix after this row is reindexed.
            const $subFields = $row.children('.mf-field-row-content')
                .children('.mf-sub-fields-wrap')
                .children('.mf-sub-fields-list');

            if ($subFields.length) {
                const labelName = $row.children('.mf-field-row-content')
                    .children('.mf-field-grid')
                    .find('.mf-field-label')
                    .first()
                    .attr('name');

                if (labelName) {
                    $subFields.attr(
                        'data-prefix',
                        labelName.replace(/\[label\]$/, '[sub_fields]')
                    );

                    reindexCollection($subFields);
                }
            }

            const $flexibleWrap = $row.children('.mf-field-row-content')
                .children('.mf-flexible-layouts-wrap');

            if ($flexibleWrap.length) {
                const labelName = $row.children('.mf-field-row-content')
                    .children('.mf-field-grid')
                    .find('.mf-field-label')
                    .first()
                    .attr('name');

                if (labelName) {
                    reindexFlexibleLayouts(
                        $flexibleWrap,
                        labelName.replace(/\[label\]$/, '')
                    );
                }
            }
        });
    }

    /**
     * Update empty states for all collections.
     */
    function updateEmptyStates() {
        $('.mf-fields-list, .mf-sub-fields-list').each(function () {
            const $container = $(this);
            const hasRows = $container.children('.mf-field-row').length > 0;

            if ($container.is('#mf-fields-list')) {
                $('.mf-no-fields').prop('hidden', hasRows);
            } else {
                $container
                    .siblings('.mf-empty-subfields')
                    .prop('hidden', hasRows);
            }
        });
    }

    /**
     * Add a field to a collection.
     */
    function addField($container, rowTemplate) {
        if (!rowTemplate) {
            return;
        }

        const depth = parseInt($container.attr('data-depth'), 10) || 0;
        const index = $container.children('.mf-field-row').length;

        const token = '__INDEX_' + depth + '__';

        const rowHtml = rowTemplate.replace(
            new RegExp(token, 'g'),
            index
        );

        const $row = $(rowHtml);

        $container.append($row);

        reindexCollection($container);
        updateEmptyStates();

        $row.find('> .mf-field-row-content > .mf-field-grid > p:first-child .mf-field-label')
            .trigger('focus');
    }

    /**
     * Add top-level field.
     */
    $('#mf-add-field').on('click', function () {
        addField($list, template);
    });

    /**
     * Add repeater subfield.
     */
    $(document).on('click', '.mf-add-subfield', function () {
        const $wrap = $(this).closest('.mf-sub-fields-wrap');
        const $container = $wrap.children('.mf-sub-fields-list');
        const rowTemplate = $wrap.children('.mf-subfield-template').html();

        addField($container, rowTemplate);
    });

    /**
     * Return the next available Flexible Content layout index.
     */
    function getNextLayoutIndex($container) {
        let maxIndex = -1;

        $container.children('.mf-flexible-layout').each(function () {
            const index = parseInt($(this).attr('data-layout-index'), 10);

            if (!isNaN(index)) {
                maxIndex = Math.max(maxIndex, index);
            }
        });

        return maxIndex + 1;
    }

    /**
     * Add a Flexible Content layout definition.
     */
    $(document).on('click', '.mf-add-layout', function () {
        const $wrap = $(this).closest('.mf-flexible-layouts-wrap');
        const $container = $wrap.children('.mf-flexible-layouts-list');
        const $template = $wrap.children('.mf-flexible-layout-template');

        if (!$container.length || !$template.length) {
            return;
        }

        const index = getNextLayoutIndex($container);
        const html = $template.html().replace(/__LAYOUT_INDEX__/g, index);
        const $layout = $(html);

        $container.append($layout);
        reindexFlexibleLayouts(
            $wrap,
            ($container.attr('data-prefix') || '').replace(/\[layouts\]$/, '')
        );
        $wrap.children('.mf-empty-layouts').prop('hidden', true);

        $layout.find('.mf-layout-label').trigger('focus');
    });

    $(document).on('click', '.mf-remove-layout', function () {
        const $wrap = $(this).closest('.mf-flexible-layouts-wrap');
        $(this).closest('.mf-flexible-layout').remove();

        reindexFlexibleLayouts(
            $wrap,
            ($wrap.children('.mf-flexible-layouts-list').attr('data-prefix') || '')
                .replace(/\[layouts\]$/, '')
        );

        $wrap.children('.mf-empty-layouts').prop(
            'hidden',
            $wrap.children('.mf-flexible-layouts-list')
                .children('.mf-flexible-layout').length > 0
        );
    });

    $(document).on('input', '.mf-layout-label', function () {
        const $layout = $(this).closest('.mf-flexible-layout');
        const $name = $layout.find('.mf-layout-name').first();

        if (!$name.data('manually-edited')) {
            $name.val(makeFieldName($(this).val()));
        }

        $layout.find('.mf-flexible-layout-title').text(
            $.trim($(this).val()) || 'New Layout'
        );
    });

    $(document).on('input', '.mf-layout-name', function () {
        $(this).data('manually-edited', true);
        this.value = makeFieldName(this.value);
    });

    /**
     * Remove field.
     */
    $(document).on('click', '.mf-remove-field', function () {
        const $row = $(this).closest('.mf-field-row');
        const $container = $row.parent();

        $row.remove();

        reindexCollection($container);
        updateEmptyStates();
    });

    /**
     * Expand or collapse a field's settings.
     *
     * This works for top-level fields and every nested field because all
     * field rows use the same markup and class names.
     */
    $(document).on('click', '.mf-toggle-field', function () {
        const $toggle = $(this);
        const $row = $toggle.closest('.mf-field-row');
        const $content = $row.children('.mf-field-row-content');
        const isExpanded = 'true' === $toggle.attr('aria-expanded');

        $content.prop('hidden', isExpanded);
        $row.toggleClass('is-collapsed', isExpanded);
        $toggle.attr('aria-expanded', isExpanded ? 'false' : 'true');
        $toggle.attr(
            'aria-label',
            isExpanded ? 'Expand field settings' : 'Collapse field settings'
        );
        $toggle.find('.dashicons')
            .toggleClass('dashicons-arrow-up-alt2', !isExpanded)
            .toggleClass('dashicons-arrow-down-alt2', isExpanded);
        $toggle.find('.screen-reader-text').text(
            isExpanded ? 'Expand field settings' : 'Collapse field settings'
        );
    });

    /**
     * Automatically generate field names.
     */
    $(document).on('input', '.mf-field-label', function () {
        const $row = $(this).closest('.mf-field-row');
        const $name = $row.find('> .mf-field-row-content > .mf-field-grid > p:nth-child(2) .mf-field-name');

        if (!$name.data('manually-edited')) {
            $name.val(makeFieldName($(this).val()));
        }

        updateRowTitle($row);
    });

    /**
     * Mark manually edited field names.
     */
    $(document).on('input', '.mf-field-name', function () {
        $(this).data('manually-edited', true);
        this.value = makeFieldName(this.value);
    });

    /**
     * Show or hide field-specific settings.
     */
    $(document).on('change', '.mf-field-type', function () {
        const $row = $(this).closest('.mf-field-row');
        const type = $(this).val();

        const showChoices = [
            'select',
            'checkbox',
            'radio'
        ].includes(type);

        const hasSubFields = ['repeater', 'group'].includes(type);
        const hasLayouts = type === 'flexible_content';
        
        const subFieldsTitle = type === 'group'
            ? 'Group Sub Fields'
            : 'Repeater Sub Fields';

        $row.find('.mf-sub-fields-title').text(subFieldsTitle);

        const isImage = type === 'image';
        const isGallery = type === 'gallery';

        $row.find('> .mf-field-row-content > .mf-field-grid > .mf-choices-wrap')
            .prop('hidden', !showChoices);

        $row.find('> .mf-field-row-content > .mf-field-grid > .mf-image-settings')
            .prop('hidden', !isImage);

        $row.find('> .mf-field-row-content > .mf-field-grid > .mf-gallery-settings')
            .prop('hidden', !isGallery);

        $row.find('> .mf-field-row-content > .mf-sub-fields-wrap')
            .prop('hidden', !hasSubFields);

        $row.find('> .mf-field-row-content > .mf-flexible-layouts-wrap')
            .prop('hidden', !hasLayouts);
        // Toggle validation settings based on field type.
        $row.find('.mf-validation-length-settings')
            .prop('hidden', !['text', 'textarea'].includes(type));

        $row.find('.mf-validation-number-settings')
            .prop('hidden', type !== 'number');

        $row.find('.mf-validation-email-settings')
            .prop('hidden', type !== 'email');

        $row.find('.mf-validation-url-settings')
            .prop('hidden', type !== 'url');
    });
    
    /**
     * Toggle Conditional Logic settings.
     */
    $(document).on('change', '.mf-conditional-enabled', function () {
        const $row = $(this).closest('.mf-field-row');

        $row.find('> .mf-field-row-content > .mf-conditional-logic > .mf-conditional-settings')
            .prop('hidden', !this.checked);
    });

    /**
     * Generate the next condition index.
     */
    function getNextConditionIndex($container) {
        let maxIndex = -1;

        $container.children('.mf-conditional-rule').each(function () {
            const $input = $(this).find('input[name*="[field]"]').first();
            const name = $input.attr('name') || '';

            const match = name.match(/\[rules\]\[(\d+)\]/);

            if (match) {
                maxIndex = Math.max(maxIndex, parseInt(match[1], 10));
            }
        });

        return maxIndex + 1;
    }

    /**
     * Reindex condition names after removal.
     */
    function reindexConditions($container) {
        $container.children('.mf-conditional-rule').each(function (index) {
            const $rule = $(this);

            $rule.find('[name]').each(function () {
                const name = $(this).attr('name');

                if (name) {
                    $(this).attr(
                        'name',
                        name.replace(
                            /\[rules\]\[\d+\]/,
                            '[rules][' + index + ']'
                        )
                    );
                }
            });
        });
    }

    /**
     * Add a new conditional rule.
     */
    $(document).on('click', '.mf-add-condition', function () {
        const $settings = $(this).closest('.mf-conditional-settings');
        const $container = $settings.children('.mf-conditional-rules');
        const $template = $settings.children('.mf-conditional-rule-template');

        if (!$container.length || !$template.length) {
            return;
        }

        const index = getNextConditionIndex($container);

        const html = $template.html().replace(
            /__RULE_INDEX__/g,
            index
        );

        const $rule = $(html);

        $container.append($rule);

        $rule.find('input[name*="[field]"]').trigger('focus');
    });

    /**
     * Remove a conditional rule.
     */
    $(document).on('click', '.mf-remove-condition', function () {
        const $container = $(this).closest('.mf-conditional-rules');

        $(this).closest('.mf-conditional-rule').remove();

        reindexConditions($container);
    });

    /**
     * Show or hide comparison value based on the selected operator.
     */
    $(document).on('change', '.mf-conditional-operator', function () {
        const operator = $(this).val();

        const requiresValue = ![
            'has_value',
            'has_no_value'
        ].includes(operator);

        $(this)
            .closest('.mf-conditional-rule')
            .find('.mf-conditional-value-wrap')
            .prop('hidden', !requiresValue);
    });


    /**
     * Drag and drop sorting.
     */
    function enableSorting($container) {
        if (!$.fn.sortable || $container.data('sortable-enabled')) {
            return;
        }

        $container.sortable({
            handle: '.mf-drag-handle',
            axis: 'y',
            items: '> .mf-field-row',
            placeholder: 'mf-sort-placeholder',

            update: function () {
                reindexCollection($container);
            }
        });

        $container.data('sortable-enabled', true);
    }

    /**
     * Enable sorting for existing and newly created nested collections.
     */
    function enableAllSorting() {
        $('.mf-fields-list, .mf-sub-fields-list').each(function () {
            enableSorting($(this));
        });
    }

    /**
     * Reindex all fields before saving.
     */
    $('#mf-field-group-form').on('submit', function () {
        reindexCollection($list);
    });
    /**
     * Initialize validation settings for existing fields.
     */
    $('.mf-field-row').each(function () {
        const $row = $(this);
        // The type select is inside a <p> within the field grid, so it is not
        // a direct child of the grid. The previous selector returned undefined
        // on page load and hid all type-specific validation settings.
        const type = $row.find('> .mf-field-row-content > .mf-field-grid .mf-field-type').val();

        $row.find('.mf-validation-length-settings')
            .prop('hidden', !['text', 'textarea'].includes(type));

        $row.find('.mf-validation-number-settings')
            .prop('hidden', type !== 'number');

        $row.find('.mf-validation-email-settings')
            .prop('hidden', type !== 'email');

        $row.find('.mf-validation-url-settings')
            .prop('hidden', type !== 'url');
    });

    enableAllSorting();
    updateEmptyStates();
});
