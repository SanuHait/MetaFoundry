jQuery(function ($) {
    'use strict';

    /**
     * Replace an index token throughout template HTML.
     */
    function replaceIndexToken(html, token, index) {
        return html.split(token).join(String(index));
    }

    /**
     * Find the next available row index.
     */
    function getNextIndex($repeater) {
        let maxIndex = -1;

        $repeater.children('.mf-repeater-rows')
            .children('.mf-repeater-row')
            .each(function () {
                const index = parseInt($(this).attr('data-row-index'), 10);

                if (!isNaN(index)) {
                    maxIndex = Math.max(maxIndex, index);
                }
            });

        return maxIndex + 1;
    }

    /**
     * Initialize WordPress WYSIWYG editors.
     */
    function initializeWysiwyg($container) {
        if (!window.wp || !wp.editor) {
            return;
        }

        $container.find('textarea.mf-wysiwyg').each(function () {
            const textarea = this;
            const editorId = textarea.id;

            if (!editorId || textarea.dataset.mfEditorInitialized === '1') {
                return;
            }

            textarea.dataset.mfEditorInitialized = '1';

            wp.editor.initialize(editorId, {
                mediaButtons: true,
                tinymce: {
                    wpautop: true,
                    toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,unlink,undo,redo,fullscreen,wp_adv',
                    toolbar2: 'strikethrough,hr,forecolor,pastetext,removeformat,charmap,outdent,indent,wp_help'
                },
                quicktags: true
            });
        });
    }

    /**
     * Remove WordPress editor instances before removing a row.
     */
    function removeWysiwyg($container) {
        if (!window.wp || !wp.editor) {
            return;
        }

        $container.find('textarea.mf-wysiwyg').each(function () {
            const editorId = this.id;

            if (editorId && this.dataset.mfEditorInitialized === '1') {
                wp.editor.remove(editorId);
            }

            delete this.dataset.mfEditorInitialized;
        });
    }

    /**
     * Initialize sortable repeater rows.
     */
    function initializeSortable($container) {
        if (!$.fn.sortable) {
            return;
        }

        $container.find('.mf-repeater-rows').each(function () {
            const $rows = $(this);

            if ($rows.hasClass('ui-sortable')) {
                $rows.sortable('destroy');
            }

            $rows.sortable({
                handle: '.mf-repeater-drag',
                items: '> .mf-repeater-row',
                placeholder: 'mf-repeater-sort-placeholder',
                tolerance: 'pointer'
            });
        });
    }

    /**
     * Initialize components inside a newly added row.
     */
    function initializeRow($row) {
        initializeSortable($row);
        initializeWysiwyg($row);

        $(document).trigger('mf:repeater-row-added', [$row]);
    }

    /**
     * Add repeater row.
     */
    $(document).on('click', '.mf-add-repeater-row', function (event) {
        event.preventDefault();

        const $repeater = $(this).closest('.mf-repeater');
        const $template = $repeater.children('.mf-repeater-template');
        const $rows = $repeater.children('.mf-repeater-rows');

        if (!$template.length || !$rows.length) {
            return;
        }

        const token = $repeater.attr('data-index-token');

        if (!token) {
            return;
        }

        const index = getNextIndex($repeater);

        let html = $template.html();

        html = replaceIndexToken(html, token, index);

        const $newRow = $(html);

        $rows.append($newRow);

        initializeRow($newRow);
    });

    /**
     * Remove repeater row.
     */
    $(document).on('click', '.mf-remove-repeater-row', function (event) {
        event.preventDefault();

        if (!window.confirm('Are you sure you want to remove this row?')) {
            return;
        }

        const $row = $(this).closest('.mf-repeater-row');

        removeWysiwyg($row);

        $row.remove();
    });

    /**
     * Add a Flexible Content row.
     */
    $(document).on('click', '.mf-add-flexible-row', function (event) {
        event.preventDefault();

        const $flexible = $(this).closest('.mf-flexible-content');
        const $template = $flexible.children('.mf-flexible-content-template');
        const $rows = $flexible.children('.mf-flexible-content-rows');
        const token = $flexible.attr('data-index-token');

        if (!$template.length || !$rows.length || !token) {
            return;
        }

        const index = $rows.children('.mf-flexible-row').length;
        const html = $template.html().split(token).join(String(index));
        const $row = $(html);

        $rows.append($row);
        initializeSortable($row);
        initializeWysiwyg($row);
        $(document).trigger('mf:repeater-row-added', [$row]);
    });

    $(document).on('click', '.mf-remove-flexible-row', function (event) {
        event.preventDefault();

        const $row = $(this).closest('.mf-flexible-row');
        removeWysiwyg($row);
        $row.remove();
    });

    $(document).on('change', '.mf-flexible-layout-select', function () {
        const $row = $(this).closest('.mf-flexible-row');
        const layout = $(this).val();

        $row.find('.mf-flexible-layout-panel').each(function () {
            $(this).prop('hidden', $(this).attr('data-layout') !== layout);
        });
    });

    /**
     * Initialize existing repeaters and their editors.
     */
    initializeSortable($(document));
    initializeWysiwyg($(document));
});
