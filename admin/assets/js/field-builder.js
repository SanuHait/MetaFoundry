jQuery(function ($) {
    'use strict';

    const $list = $('#metafoundry-fields-list');
    const template = $('#metafoundry-field-row-template').html();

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
            $row.children('.metafoundry-field-row-content')
                .children('.metafoundry-field-grid')
                .find('.metafoundry-field-label')
                .first()
                .val() || ''
        );

        $row.children('.metafoundry-field-row-top')
            .find('.metafoundry-field-row-title')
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
        const $layouts = $wrap.children('.metafoundry-flexible-layouts-list');

        if (!$layouts.length) {
            return;
        }

        $layouts.attr('data-prefix', prefix + '[layouts]');

        $layouts.children('.metafoundry-flexible-layout').each(function (index) {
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

            const $subFields = $layout.children('.metafoundry-sub-fields-wrap')
                .children('.metafoundry-sub-fields-list');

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

        $container.children('.metafoundry-field-row').each(function (index) {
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
            const $subFields = $row.children('.metafoundry-field-row-content')
                .children('.metafoundry-sub-fields-wrap')
                .children('.metafoundry-sub-fields-list');

            if ($subFields.length) {
                const labelName = $row.children('.metafoundry-field-row-content')
                    .children('.metafoundry-field-grid')
                    .find('.metafoundry-field-label')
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

            const $flexibleWrap = $row.children('.metafoundry-field-row-content')
                .children('.metafoundry-flexible-layouts-wrap');

            if ($flexibleWrap.length) {
                const labelName = $row.children('.metafoundry-field-row-content')
                    .children('.metafoundry-field-grid')
                    .find('.metafoundry-field-label')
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
        $('.metafoundry-fields-list, .metafoundry-sub-fields-list').each(function () {
            const $container = $(this);
            const hasRows = $container.children('.metafoundry-field-row').length > 0;

            if ($container.is('#metafoundry-fields-list')) {
                $('.metafoundry-no-fields').prop('hidden', hasRows);
            } else {
                $container
                    .siblings('.metafoundry-empty-subfields')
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
        const index = $container.children('.metafoundry-field-row').length;

        const token = '__INDEX_' + depth + '__';

        const rowHtml = rowTemplate.replace(
            new RegExp(token, 'g'),
            index
        );

        const $row = $(rowHtml);

        $container.append($row);

        reindexCollection($container);
        updateEmptyStates();

        $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid > p:first-child .metafoundry-field-label')
            .trigger('focus');
    }

    /**
     * Add top-level field.
     */
    $('#metafoundry-add-field').on('click', function () {
        addField($list, template);
    });

    /**
     * Add repeater subfield.
     */
    $(document).on('click', '.metafoundry-add-subfield', function () {
        const $wrap = $(this).closest('.metafoundry-sub-fields-wrap');
        const $container = $wrap.children('.metafoundry-sub-fields-list');
        const rowTemplate = $wrap.children('.metafoundry-subfield-template').html();

        addField($container, rowTemplate);
    });

    /**
     * Return the next available Flexible Content layout index.
     */
    function getNextLayoutIndex($container) {
        let maxIndex = -1;

        $container.children('.metafoundry-flexible-layout').each(function () {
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
    $(document).on('click', '.metafoundry-add-layout', function () {
        const $wrap = $(this).closest('.metafoundry-flexible-layouts-wrap');
        const $container = $wrap.children('.metafoundry-flexible-layouts-list');
        const $template = $wrap.children('.metafoundry-flexible-layout-template');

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
        $wrap.children('.metafoundry-empty-layouts').prop('hidden', true);

        $layout.find('.metafoundry-layout-label').trigger('focus');
    });

    $(document).on('click', '.metafoundry-remove-layout', function () {
        const $wrap = $(this).closest('.metafoundry-flexible-layouts-wrap');
        $(this).closest('.metafoundry-flexible-layout').remove();

        reindexFlexibleLayouts(
            $wrap,
            ($wrap.children('.metafoundry-flexible-layouts-list').attr('data-prefix') || '')
                .replace(/\[layouts\]$/, '')
        );

        $wrap.children('.metafoundry-empty-layouts').prop(
            'hidden',
            $wrap.children('.metafoundry-flexible-layouts-list')
                .children('.metafoundry-flexible-layout').length > 0
        );
    });

    $(document).on('input', '.metafoundry-layout-label', function () {
        const $layout = $(this).closest('.metafoundry-flexible-layout');
        const $name = $layout.find('.metafoundry-layout-name').first();

        if (!$name.data('manually-edited')) {
            $name.val(makeFieldName($(this).val()));
        }

        $layout.find('.metafoundry-flexible-layout-title').text(
            $.trim($(this).val()) || 'New Layout'
        );
    });

    $(document).on('input', '.metafoundry-layout-name', function () {
        $(this).data('manually-edited', true);
        this.value = makeFieldName(this.value);
    });

    /**
     * Remove field.
     */
    $(document).on('click', '.metafoundry-remove-field', function () {
        const $row = $(this).closest('.metafoundry-field-row');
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
    $(document).on('click', '.metafoundry-toggle-field', function () {
        const $toggle = $(this);
        const $row = $toggle.closest('.metafoundry-field-row');
        const $content = $row.children('.metafoundry-field-row-content');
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
    $(document).on('input', '.metafoundry-field-label', function () {
        const $row = $(this).closest('.metafoundry-field-row');
        const $name = $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid > p:nth-child(2) .metafoundry-field-name');

        if (!$name.data('manually-edited')) {
            $name.val(makeFieldName($(this).val()));
        }

        updateRowTitle($row);
    });

    /**
     * Mark manually edited field names.
     */
    $(document).on('input', '.metafoundry-field-name', function () {
        $(this).data('manually-edited', true);
        this.value = makeFieldName(this.value);
    });

    /**
     * Show or hide field-specific settings.
     */
    $(document).on('change', '.metafoundry-field-type', function () {
        const $row = $(this).closest('.metafoundry-field-row');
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

        $row.find('.metafoundry-sub-fields-title').text(subFieldsTitle);

        const isImage = type === 'image';
        const isGallery = type === 'gallery';

        $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid > .metafoundry-choices-wrap')
            .prop('hidden', !showChoices);

        $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid > .metafoundry-image-settings')
            .prop('hidden', !isImage);

        $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid > .metafoundry-gallery-settings')
            .prop('hidden', !isGallery);

        $row.find('> .metafoundry-field-row-content > .metafoundry-sub-fields-wrap')
            .prop('hidden', !hasSubFields);

        $row.find('> .metafoundry-field-row-content > .metafoundry-flexible-layouts-wrap')
            .prop('hidden', !hasLayouts);
        // Toggle validation settings based on field type.
        $row.find('.metafoundry-validation-length-settings')
            .prop('hidden', !['text', 'textarea'].includes(type));

        $row.find('.metafoundry-validation-number-settings')
            .prop('hidden', type !== 'number');

        $row.find('.metafoundry-validation-email-settings')
            .prop('hidden', type !== 'email');

        $row.find('.metafoundry-validation-url-settings')
            .prop('hidden', type !== 'url');
    });
    
    /**
     * Toggle Conditional Logic settings.
     */
    $(document).on('change', '.metafoundry-conditional-enabled', function () {
        const $row = $(this).closest('.metafoundry-field-row');

        $row.find('> .metafoundry-field-row-content > .metafoundry-conditional-logic > .metafoundry-conditional-settings')
            .prop('hidden', !this.checked);
    });

    /**
     * Generate the next condition index.
     */
    function getNextConditionIndex($container) {
        let maxIndex = -1;

        $container.children('.metafoundry-conditional-rule').each(function () {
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
        $container.children('.metafoundry-conditional-rule').each(function (index) {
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
    $(document).on('click', '.metafoundry-add-condition', function () {
        const $settings = $(this).closest('.metafoundry-conditional-settings');
        const $container = $settings.children('.metafoundry-conditional-rules');
        const $template = $settings.children('.metafoundry-conditional-rule-template');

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
    $(document).on('click', '.metafoundry-remove-condition', function () {
        const $container = $(this).closest('.metafoundry-conditional-rules');

        $(this).closest('.metafoundry-conditional-rule').remove();

        reindexConditions($container);
    });

    /**
     * Show or hide comparison value based on the selected operator.
     */
    $(document).on('change', '.metafoundry-conditional-operator', function () {
        const operator = $(this).val();

        const requiresValue = ![
            'has_value',
            'has_no_value'
        ].includes(operator);

        $(this)
            .closest('.metafoundry-conditional-rule')
            .find('.metafoundry-conditional-value-wrap')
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
            handle: '.metafoundry-drag-handle',
            axis: 'y',
            items: '> .metafoundry-field-row',
            placeholder: 'metafoundry-sort-placeholder',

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
        $('.metafoundry-fields-list, .metafoundry-sub-fields-list').each(function () {
            enableSorting($(this));
        });
    }

    /**
     * Reindex all fields before saving.
     */
    $('#metafoundry-field-group-form').on('submit', function () {
        reindexCollection($list);
    });
    /**
     * Initialize validation settings for existing fields.
     */
    $('.metafoundry-field-row').each(function () {
        const $row = $(this);
        // The type select is inside a <p> within the field grid, so it is not
        // a direct child of the grid. The previous selector returned undefined
        // on page load and hid all type-specific validation settings.
        const type = $row.find('> .metafoundry-field-row-content > .metafoundry-field-grid .metafoundry-field-type').val();

        $row.find('.metafoundry-validation-length-settings')
            .prop('hidden', !['text', 'textarea'].includes(type));

        $row.find('.metafoundry-validation-number-settings')
            .prop('hidden', type !== 'number');

        $row.find('.metafoundry-validation-email-settings')
            .prop('hidden', type !== 'email');

        $row.find('.metafoundry-validation-url-settings')
            .prop('hidden', type !== 'url');
    });

    enableAllSorting();
    updateEmptyStates();
});
