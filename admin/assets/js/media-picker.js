
jQuery(function ($) {
    'use strict';

    let mediaFrame;
    let activeField;

    $(document).on('click', '.mf-select-image', function (event) {
        event.preventDefault();

        activeField = $(this).closest('.mf-image-field');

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

                activeField.find('.mf-image-id').val(attachment.id);

                const $preview = activeField.find('.mf-image-preview');
                let $item = $preview.find('.mf-image-preview-item');

                if (!$item.length) {
                    $item = $('<div>', {
                        class: 'mf-image-preview-item'
                    });

                    $item.append($('<img>', {
                        alt: ''
                    }));

                    $item.append($('<button>', {
                        type: 'button',
                        class: 'mf-remove-image',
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

            const imageId = activeField.find('.mf-image-id').val();

            if (imageId) {
                const attachment = wp.media.attachment(imageId);
                attachment.fetch();
                selection.add(attachment);
            }
        });

        mediaFrame.open();
    });

    // Remove selected image.
    $(document).on('click', '.mf-remove-image', function (event) {
        event.preventDefault();

        const field = $(this).closest('.mf-image-field');

        field.find('.mf-image-id').val('');
        field.find('.mf-image-preview').empty();
    });
});
