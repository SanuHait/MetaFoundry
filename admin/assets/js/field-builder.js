jQuery(function ($) {
    'use strict';

    const $list = $('#mf-fields-list');
    const template = $('#mf-field-row-template').html();

    if (!$list.length || !template) {
        return;
    }

    /**
     * Reindex field names after adding, removing or sorting.
     */
    function reindexRows() {
        $list.find('.mf-field-row').each(function (index) {
            $(this).find('[name]').each(function () {
                const name = $(this).attr('name');

                if (name) {
                    $(this).attr(
                        'name',
                        name.replace(/fields\[[^\]]+\]/, 'fields[' + index + ']')
                    );
                }
            });
        });
    }

    /**
     * Update empty state.
     */
    function updateEmptyState() {
        $('.mf-no-fields').prop(
            'hidden',
            $list.find('.mf-field-row').length > 0
        );
    }

    /**
     * Generate field name from label.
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
     * Update row heading.
     */
    function updateRowTitle($row) {
        const label = $.trim($row.find('.mf-field-label').val());

        $row.find('.mf-field-row-title').text(label || 'New Field');
    }

    /**
     * Add field.
     */
    $('#mf-add-field').on('click', function () {
        const index = $list.find('.mf-field-row').length;

        const rowHtml = template.replace(/__INDEX__/g, index);

        const $row = $(rowHtml);

        $list.append($row);

        updateEmptyState();

        $row.find('.mf-field-label').trigger('focus');
    });

    /**
     * Remove field.
     */
    $list.on('click', '.mf-remove-field', function () {
        $(this).closest('.mf-field-row').remove();

        reindexRows();
        updateEmptyState();
    });

    /**
     * Automatically generate field name.
     */
    $list.on('input', '.mf-field-label', function () {
        const $row = $(this).closest('.mf-field-row');

        const $name = $row.find('.mf-field-name');

        if (!$name.data('manually-edited')) {
            $name.val(makeFieldName($(this).val()));
        }

        updateRowTitle($row);
    });

    /**
     * Mark manually edited field names.
     */
    $list.on('input', '.mf-field-name', function () {
        $(this).data('manually-edited', true);

        this.value = makeFieldName(this.value);
    });

    /**
     * Show choices configuration for relevant field types.
     */
    $list.on('change', '.mf-field-type', function () {
        const type = $(this).val();

        const showChoices = [
            'select',
            'checkbox',
            'radio'
        ].includes(type);

        $(this)
            .closest('.mf-field-row')
            .find('.mf-choices-wrap')
            .prop('hidden', !showChoices);
    });

    /**
     * Drag and drop sorting.
     */
    if ($.fn.sortable) {
        $list.sortable({
            handle: '.mf-drag-handle',
            axis: 'y',
            placeholder: 'mf-sort-placeholder',
            update: reindexRows
        });
    }

    /**
     * Ensure correct indexes before submission.
     */
    $('#mf-field-group-form').on('submit', function () {
        reindexRows();
    });

    updateEmptyState();
});
