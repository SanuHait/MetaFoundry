jQuery(document).ready(function ($) {

    $('#metafoundry-select-all-groups').on('change', function () {

        $('.metafoundry-export-group').prop(
            'checked',
            $(this).is(':checked')
        );

    });

    $('.metafoundry-export-group').on('change', function () {

        const total = $('.metafoundry-export-group').length;

        const checked = $('.metafoundry-export-group:checked').length;

        $('#metafoundry-select-all-groups').prop(
            'checked',
            total > 0 && total === checked
        );

    });

    $('#metafoundry-import-select-all').on('change', function () {
        $('.metafoundry-import-group').prop('checked', $(this).is(':checked'));
    });

    $('.metafoundry-import-group').on('change', function () {
        const total = $('.metafoundry-import-group').length;
        const checked = $('.metafoundry-import-group:checked').length;

        $('#metafoundry-import-select-all').prop(
            'checked',
            total > 0 && total === checked
        );
    });

});
