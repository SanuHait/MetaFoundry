
jQuery(function ($) {
    'use strict';

    let mediaFrame;
    let activeField;

    $(document).on('click', '.metafoundry-select-image', function (event) {
        event.preventDefault();

        activeField = $(this).closest('.metafoundry-image-field');

        if (!mediaFrame) {

            mediaFrame = wp.media({
                title: 'Select image',
                button: {
                    text: 'Use this image'
                },
                library: {
                    type: 'image'
                },
                multiple: false
            });

            mediaFrame.on('select', function () {
                const attachment = mediaFrame
                    .state()
                    .get('selection')
                    .first()
                    .toJSON();

                const imageUrl = attachment.sizes &&
                    attachment.sizes.thumbnail
                    ? attachment.sizes.thumbnail.url
                    : attachment.url;

                activeField.find('.metafoundry-image-id').val(attachment.id);

                const $preview = activeField.find('.metafoundry-image-preview');
                let $item = $preview.find('.metafoundry-image-preview-item');

                if (!$item.length) {
                    $item = $('<div>', {
                        class: 'metafoundry-image-preview-item'
                    });

                    $item.append($('<img>', {
                        alt: ''
                    }));

                    $item.append($('<button>', {
                        type: 'button',
                        class: 'metafoundry-remove-image',
                        'aria-label': 'Remove image',
                        html: '&times;'
                    }));

                    $preview.empty().append($item);
                }

                $item.find('img').attr({
                    src: imageUrl,
                    alt: attachment.alt || ''
                });
            });
        }

        // Load the currently selected image for this field.
        mediaFrame.off('open');
        mediaFrame.on('open', function () {
            const selection = mediaFrame.state().get('selection');
            selection.reset();

            const imageId = activeField.find('.metafoundry-image-id').val();

            if (imageId) {
                const attachment = wp.media.attachment(imageId);
                attachment.fetch();
                selection.add(attachment);
            }
        });

        mediaFrame.open();
    });

    // Remove selected image.
    $(document).on('click', '.metafoundry-remove-image', function (event) {
        event.preventDefault();

        const field = $(this).closest('.metafoundry-image-field');

        field.find('.metafoundry-image-id').val('');
        field.find('.metafoundry-image-preview').empty();
    });


    // ==========================================
    // MetaFoundry Gallery Picker
    // ==========================================

    let galleryFrame;
    let activeGallery;

    /**
     * Update hidden gallery inputs to match preview order.
     */
    function updateGalleryInputs($gallery) {

        const $inputs = $gallery.find('.metafoundry-gallery-inputs');
        const name = $gallery.attr('data-input-name') ||
            $inputs.attr('data-input-name') ||
            $inputs.find('.metafoundry-gallery-id').first().attr('name');

        $inputs.empty();

        $gallery.find('.metafoundry-gallery-item').each(function () {

            const imageId = $(this).attr('data-image-id');

            if (!imageId || !name) {
                return;
            }

            $('<input>', {
                type: 'hidden',
                name: name,
                value: imageId,
                class: 'metafoundry-gallery-id'
            }).appendTo($inputs);
        });
    }

    /**
     * Initialize gallery sorting.
     */
    function initializeGallerySortable($container) {

        $container.find('.metafoundry-gallery-preview').each(function () {

            const $preview = $(this);

            if ($preview.hasClass('ui-sortable')) {
                return;
            }

            $preview.sortable({
                items: '> .metafoundry-gallery-item',
                placeholder: 'metafoundry-gallery-placeholder',
                cursor: 'move',
                tolerance: 'pointer',

                update: function () {
                    updateGalleryInputs($preview.closest('.metafoundry-gallery-field'));
                }
            });
        });
    }

    /**
     * Open WordPress native Gallery workflow.
     */
    $(document).on('click', '.metafoundry-select-gallery', function (event) {

        event.preventDefault();

        activeGallery = $(this).closest('.metafoundry-gallery-field');

        // Create the native WordPress Gallery frame.
        galleryFrame = wp.media({
            frame: 'post',
            state: 'gallery',
            title: 'Create Gallery',
            library: {
                type: 'image'
            },
            button: {
                text: 'Insert Gallery'
            }
        });

        // Load previously selected images.
        galleryFrame.on('open', function () {

            const state = galleryFrame.state();
            const selection = state.get('selection');

            if (!selection) {
                return;
            }

            selection.reset();

            activeGallery.find('.metafoundry-gallery-id').each(function () {

                const imageId = parseInt($(this).val(), 10);

                if (!imageId) {
                    return;
                }

                const attachment = wp.media.attachment(imageId);

                attachment.fetch();

                selection.add(attachment);
            });
        });

        // Receive images after Insert Gallery is clicked.
        galleryFrame.on('update', function (selection) {

            const $preview = activeGallery.find('.metafoundry-gallery-preview');

            $preview.empty();

            selection.each(function (attachment) {

                const image = attachment.toJSON();

                const imageUrl = image.sizes && image.sizes.thumbnail
                    ? image.sizes.thumbnail.url
                    : image.url;

                const $item = $('<div>', {
                    class: 'metafoundry-gallery-item',
                    'data-image-id': image.id
                });

                $('<img>', {
                    src: imageUrl,
                    alt: image.alt || ''
                }).appendTo($item);

                $('<span>', {
                    class: 'metafoundry-gallery-drag dashicons dashicons-move',
                    title: 'Drag to reorder'
                }).appendTo($item);

                $('<button>', {
                    type: 'button',
                    class: 'metafoundry-gallery-remove',
                    'aria-label': 'Remove image',
                    html: '&times;'
                }).appendTo($item);

                $preview.append($item);
            });

            updateGalleryInputs(activeGallery);

            initializeGallerySortable(activeGallery);
        });

        galleryFrame.open();
    });


    /**
     * Remove an individual gallery image.
     */
    $(document).on('click', '.metafoundry-gallery-remove', function (event) {

        event.preventDefault();

        const $gallery = $(this).closest('.metafoundry-gallery-field');

        $(this).closest('.metafoundry-gallery-item').remove();

        updateGalleryInputs($gallery);
    });

    // Always synchronize gallery previews before the post form is submitted.
    $(document).on('submit', '#post', function () {
        $(this).find('.metafoundry-gallery-field').each(function () {
            updateGalleryInputs($(this));
        });
    });

    // Initialize sorting for existing gallery fields.
    initializeGallerySortable($(document));

    // Initialize sorting for gallery fields added dynamically.
    $(document).on('mf:repeater-row-added', function (event, $row) {

        initializeGallerySortable($row);
    });

});
