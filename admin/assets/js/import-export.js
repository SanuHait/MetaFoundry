jQuery(document).ready(function ($) {

    $('#mf-select-all-groups').on('change', function () {

        $('.mf-export-group').prop(
            'checked',
            $(this).is(':checked')
        );

    });

    $('.mf-export-group').on('change', function () {

        const total = $('.mf-export-group').length;

        const checked = $('.mf-export-group:checked').length;

        $('#mf-select-all-groups').prop(
            'checked',
            total > 0 && total === checked
        );

    });

    $('#mf-import-select-all').on('change', function () {
        $('.mf-import-group').prop('checked', $(this).is(':checked'));
    });

    $('.mf-import-group').on('change', function () {
        const total = $('.mf-import-group').length;
        const checked = $('.mf-import-group:checked').length;

        $('#mf-import-select-all').prop(
            'checked',
            total > 0 && total === checked
        );
    });

});
