(function ($) {
    'use strict';

    /**
     * Disable browser-native validation.
     * MetaFoundry will display its own validation messages.
     */
    $(function () {
        $('#post').attr('novalidate', 'novalidate');
    });

    /**
     * Get the validation settings for a field.
     */
    function getValidationSettings($field) {
        try {
            return JSON.parse($field.attr('data-metafoundry-validation') || '{}');
        } catch (error) {
            return {};
        }
    }

    /**
     * Get the field value.
     */
    function getFieldValue($field) {

        // Flexible Content is valid when at least one row has a selected layout.
        if ($field.hasClass('metafoundry-editor-flexible-field')) {

            const $rows = $field
                .find('.metafoundry-flexible-content-rows')
                .first()
                .children('.metafoundry-flexible-row');

            let hasValidRow = false;

            $rows.each(function () {

                const selectedLayout = $(this)
                    .find('> .metafoundry-flexible-layout-selector .metafoundry-flexible-layout-select')
                    .val();

                if (selectedLayout) {
                    hasValidRow = true;
                    return false;
                }
            });

            return hasValidRow ? 'flexible_has_rows' : '';
        }

        // Repeater fields are valid when at least one row exists.
        if ($field.hasClass('metafoundry-editor-repeater-field')) {

            const rowCount = $field
                .find('.metafoundry-repeater-rows')
                .first()
                .children('.metafoundry-repeater-row')
                .length;

            return rowCount > 0 ? 'repeater_has_rows' : '';
        }

        // Group fields are valid when at least one child field has a value.
        if ($field.hasClass('metafoundry-editor-group-field')) {

            let hasValue = false;

            $field.find('.metafoundry-editor-field').not($field).each(function () {

                const $child = $(this);

                if ($child.hasClass('metafoundry-editor-group-field')) {
                    return;
                }

                const childValue = getFieldValue($child);

                if (!isEmpty(childValue)) {
                    hasValue = true;
                    return false;
                }
            });

            return hasValue ? 'group_has_value' : '';
        }

        // Image field: valid when an attachment ID is selected.
        if ($field.find('.metafoundry-image-field').length) {
            const imageId = $field.find('.metafoundry-image-id').val();

            return imageId ? imageId : '';
        }

        // Gallery field: valid when at least one image is selected.
        if ($field.find('.metafoundry-gallery-field').length) {
            const galleryIds = $field.find('.metafoundry-gallery-id').map(function () {
                return $(this).val();
            }).get().filter(Boolean);

            return galleryIds;
        }

        const $inputs = $field.find(':input:enabled');

        const $checkboxes = $inputs.filter('[type="checkbox"]');
        const $radios = $inputs.filter('[type="radio"]');

        if ($checkboxes.length) {
            return $checkboxes.filter(':checked').map(function () {
                return $(this).val();
            }).get();
        }

        if ($radios.length) {
            return $radios.filter(':checked').val() || '';
        }

        const $input = $inputs.first();

        // Read the current TinyMCE content when available.
        if ($input.hasClass('metafoundry-wysiwyg')) {

            const editor = typeof tinymce !== 'undefined'
                ? tinymce.get($input.attr('id'))
                : null;

            if (editor && !editor.isHidden()) {
                return editor.getContent({ format: 'text' }).trim();
            }
        }

        return $input.val() || '';
    }

    /**
     * Check whether a value is empty.
     */
    function isEmpty(value) {
        if (Array.isArray(value)) {
            return value.length === 0;
        }

        return value === null || String(value).trim() === '';
    }

    /**
     * Validate a field.
     */
    function validateField($field) {

        // Hidden fields should not be validated.
        if (!$field.is(':visible')) {
            showFieldError($field, '');
            return true;
        }

        // Identify complex parent fields.
        const isGroup = $field.hasClass('metafoundry-editor-group-field');
        const isRepeater = $field.hasClass('metafoundry-editor-repeater-field');
        const isFlexible = $field.hasClass('metafoundry-editor-flexible-field');

        // Validate complex parent fields separately.
        // Do this before looking for a child input.
        if (isGroup || isRepeater || isFlexible) {

            const settings = getValidationSettings($field);
            const required = $field.attr('data-metafoundry-required') === '1';
            const value = getFieldValue($field);

            let error = '';

            if (required && isEmpty(value)) {
                error = settings.error_message || 'This field is required.';
            }

            showFieldError($field, error);

            return !error;
        }

        const settings = getValidationSettings($field);

        const required = $field.attr('data-metafoundry-required') === '1';

        const $input = $field.find(':input:enabled').first();

        if (!$input.length) {
            return true;
        }

        const value = getFieldValue($field);

        const type = $field.find(':input:enabled').first()
            .attr('type') || $input.prop('tagName').toLowerCase();

        const errorMessage = settings.error_message || '';

        const isWysiwyg = $field.find('.metafoundry-wysiwyg').length > 0;

        let error = '';

        // Required validation.
        if (required && isEmpty(value)) {
            error = errorMessage || 'This field is required.';
        }

        if (!error && !isEmpty(value)) {

            const stringValue = Array.isArray(value)
                ? value.join(', ')
                : String(value);

            // Length validation.
            const lengthValue = isWysiwyg
                ? stringValue.replace(/<[^>]*>/g, '').trim()
                : stringValue;

            if (
                ['text', 'textarea'].includes(type) || isWysiwyg
            ) {

                if (
                    settings.min_length !== '' &&
                    settings.min_length !== undefined &&
                    lengthValue.length < Number(settings.min_length)
                ) {
                    error = errorMessage ||
                        'Minimum length is ' + settings.min_length + ' characters.';
                }

                if (
                    !error &&
                    settings.max_length !== '' &&
                    settings.max_length !== undefined &&
                    lengthValue.length > Number(settings.max_length)
                ) {
                    error = errorMessage ||
                        'Maximum length is ' + settings.max_length + ' characters.';
                }
            }

            // Number validation.
            if (type === 'number' && !error) {

                const numberValue = Number(value);

                if (!Number.isFinite(numberValue)) {
                    error = errorMessage || 'Enter a valid number.';
                }

                if (
                    !error &&
                    settings.min_value !== '' &&
                    settings.min_value !== undefined &&
                    numberValue < Number(settings.min_value)
                ) {
                    error = errorMessage ||
                        'Minimum value is ' + settings.min_value + '.';
                }

                if (
                    !error &&
                    settings.max_value !== '' &&
                    settings.max_value !== undefined &&
                    numberValue > Number(settings.max_value)
                ) {
                    error = errorMessage ||
                        'Maximum value is ' + settings.max_value + '.';
                }
            }

            // Email validation.
            if (type === 'email' && !error) {

                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                if (!emailPattern.test(stringValue)) {
                    error = errorMessage || 'Enter a valid email address.';
                }
            }

            // URL and Link validation.
            if (['url', 'link'].includes(type) && !error) {

                try {
                    const parsedURL = new URL(stringValue);

                    if (!['http:', 'https:'].includes(parsedURL.protocol)) {
                        error = errorMessage || 'Enter a valid URL.';
                    }
                } catch (exception) {
                    error = errorMessage || 'Enter a valid URL.';
                }
            }
        }

        showFieldError($field, error);

        return error === '';
    }

    /**
     * Display or clear a field error.
     */
    function showFieldError($field, message) {

        let $error = $field.children('.metafoundry-validation-error');

        if (message) {

            if (!$error.length) {
                $error = $('<div>', {
                    class: 'metafoundry-validation-error',
                    role: 'alert'
                });

                $field.append($error);
            }

            $error.text(message);

            $field.addClass('metafoundry-field-invalid');
            $field.find(':input').attr('aria-invalid', 'true');

        } else {

            $error.remove();

            $field.removeClass('metafoundry-field-invalid');
            $field.find(':input').removeAttr('aria-invalid');
        }
    }

    /**
     * Validate fields on input and change.
     * Delegated events also support dynamically added Repeater fields.
     */
    $(document).on(
        'input change',
        '.metafoundry-editor-field :input',
        function () {

            const $field = $(this).closest('.metafoundry-editor-field');

            // Ignore fields hidden by conditional logic.
            if (!$field.is(':visible')) {
                showFieldError($field, '');
                return;
            }

            validateField($field);

            $field.parents('.metafoundry-editor-group-field').each(function () {
                validateField($(this));
            });
        }
    );

    /**
     * Revalidate Image and Gallery fields after media selection/removal.
     */
    $(document).on(
        'click',
        '.metafoundry-select-image, .metafoundry-remove-image, .metafoundry-select-gallery, .metafoundry-gallery-remove',
        function () {

            const $field = $(this).closest('.metafoundry-editor-field');

            if (!$field.length) {
                return;
            }

            requestAnimationFrame(function () {
                validateField($field);

                $field.parents('.metafoundry-editor-group-field, .metafoundry-editor-repeater-field').each(function () {
                    validateField($(this));
                });
            });
        }
    );

    /**
     * Revalidate Flexible Content after adding or removing rows.
     */
    $(document).on(
        'click',
        '.metafoundry-add-flexible-row, .metafoundry-remove-flexible-row',
        function () {

            const $flexible = $(this).closest('.metafoundry-editor-flexible-field');

            if (!$flexible.length) {
                return;
            }

            requestAnimationFrame(function () {

                validateField($flexible);

                // Revalidate parent Group and Repeater fields.
                $flexible.parents(
                    '.metafoundry-editor-group-field, .metafoundry-editor-repeater-field'
                ).each(function () {
                    validateField($(this));
                });
            });
        }
    );

    /**
     * Revalidate when a Flexible Content layout changes.
     */
    $(document).on(
        'change',
        '.metafoundry-flexible-layout-select',
        function () {

            const $row = $(this).closest('.metafoundry-flexible-row');
            const $flexible = $(this).closest('.metafoundry-editor-flexible-field');

            // Validate the selected layout's visible subfields.
            $row.find('.metafoundry-flexible-layout-panel:visible .metafoundry-editor-field').each(function () {
                validateField($(this));
            });

            if ($flexible.length) {
                validateField($flexible);
            }
        }
    );

    /**
     * Clear validation errors from inactive Flexible Content layouts.
     */
    $(document).on(
        'change',
        '.metafoundry-flexible-layout-select',
        function () {

            const $row = $(this).closest('.metafoundry-flexible-row');

            $row.find('.metafoundry-flexible-layout-panel[hidden] .metafoundry-editor-field').each(function () {
                showFieldError($(this), '');
            });
        }
    );

    /**
     * Revalidate Repeater fields after rows are added or removed.
     */
    $(document).on(
        'click',
        '.metafoundry-add-repeater-row, .metafoundry-remove-repeater-row',
        function () {

            const $repeater = $(this).closest('.metafoundry-editor-repeater-field');

            if (!$repeater.length) {
                return;
            }

            // Wait until the Repeater DOM has been updated.
            requestAnimationFrame(function () {

                validateField($repeater);

                // Also revalidate any parent Repeater or Group.
                $repeater.parents(
                    '.metafoundry-editor-repeater-field, .metafoundry-editor-group-field'
                ).each(function () {
                    validateField($(this));
                });
            });
        }
    );

    /**
     * Attach validation events to TinyMCE editors.
     */
    function attachTinyMCEValidation(editor) {

        if (!editor || editor._mfValidationAttached) {
            return;
        }

        editor._mfValidationAttached = true;

        editor.on('input keyup change SetContent', function () {

            const $textarea = $('#' + editor.id);
            const $field = $textarea.closest('.metafoundry-editor-field');

            if ($field.length) {
                validateField($field);
            }
        });
    }

    /**
     * Support existing and dynamically initialized TinyMCE editors.
     */
    if (typeof tinymce !== 'undefined') {

        tinymce.on('AddEditor', function (event) {
            attachTinyMCEValidation(event.editor);
        });

        tinymce.editors.forEach(function (editor) {
            attachTinyMCEValidation(editor);
        });
    }

    /**
     * Validate all visible MetaFoundry fields before submitting.
     */
    $(document).on('submit', '#post', function (event) {

        // Copy TinyMCE content into its associated textarea.
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
        }

        let isValid = true;
        let $firstInvalidField = null;

        $('#post .metafoundry-editor-field:visible').each(function () {

            const $field = $(this);

            // Skip fields inside inactive Flexible Content layouts.
            if ($field.closest('.metafoundry-flexible-layout-panel[hidden]').length) {
                return;
            }

            if (!validateField($field)) {

                isValid = false;

                if (!$firstInvalidField) {
                    $firstInvalidField = $field;
                }
            }
        });

        if (!isValid) {

            event.preventDefault();

            if ($firstInvalidField) {

                $('html, body').animate({
                    scrollTop: $firstInvalidField.offset().top - 120
                }, 400);

                const $input = $firstInvalidField
                    .find(':input:enabled:visible')
                    .first();

                if ($input.length) {
                    setTimeout(function () {
                        $input.trigger('focus');
                    }, 450);
                }
            }

            return false;
        }
    });

/**
 * Gutenberg save prevention.
 *
 * Prevent saving or publishing when MetaFoundry fields are invalid.
 */
function initGutenbergValidation(attempt) {

    attempt = attempt || 0;

    if (
        typeof wp === 'undefined' ||
        !wp.data ||
        !wp.data.subscribe ||
        !wp.data.dispatch ||
        !wp.data.select
    ) {
        if (attempt < 20) {
            setTimeout(function () {
                initGutenbergValidation(attempt + 1);
            }, 250);
        }

        return;
    }

    const editor = wp.data.dispatch('core/editor');

    if (
        !editor ||
        typeof editor.lockPostSaving !== 'function' ||
        typeof editor.unlockPostSaving !== 'function'
    ) {
        if (attempt < 20) {
            setTimeout(function () {
                initGutenbergValidation(attempt + 1);
            }, 250);
        }

        return;
    }

    const lockName = 'metafoundry-validation';
    let isSavingLocked = false;

    function validateMetaFoundryFields() {

        let isValid = true;

        $('.metafoundry-editor-field:visible').each(function () {

            const $field = $(this);

            // Ignore inactive Flexible Content layouts.
            if (
                $field.closest(
                    '.metafoundry-flexible-layout-panel[hidden]'
                ).length
            ) {
                return;
            }

            if (!validateField($field)) {
                isValid = false;
            }
        });

        if (isValid && isSavingLocked) {
            editor.unlockPostSaving(lockName);
            isSavingLocked = false;
        } else if (!isValid && !isSavingLocked) {
            editor.lockPostSaving(lockName);
            isSavingLocked = true;
        }

        return isValid;
    }

    // Validate whenever the editor state changes.
    wp.data.subscribe(function () {
        validateMetaFoundryFields();
    });

    // MetaFoundry fields are metabox inputs and do not necessarily update the
    // Gutenberg data store. Recheck the save lock directly when a field changes.
    $(document).on(
        'input change click',
        '.metafoundry-editor-field :input',
        function () {
            requestAnimationFrame(validateMetaFoundryFields);
        }
    );

    // Initial validation.
    validateMetaFoundryFields();
}

// Initialize after the editor is ready.

/**
 * Gutenberg save prevention.
 *
 * Validate only when MetaFoundry fields change.
 * Avoid subscribing to every Gutenberg data-store update.
 */
function initGutenbergValidation(attempt) {

    attempt = attempt || 0;

    if (
        typeof wp === 'undefined' ||
        !wp.data ||
        !wp.data.dispatch
    ) {
        if (attempt < 20) {
            setTimeout(function () {
                initGutenbergValidation(attempt + 1);
            }, 250);
        }
        return;
    }

    const editor = wp.data.dispatch('core/editor');

    if (
        !editor ||
        typeof editor.lockPostSaving !== 'function' ||
        typeof editor.unlockPostSaving !== 'function'
    ) {
        if (attempt < 20) {
            setTimeout(function () {
                initGutenbergValidation(attempt + 1);
            }, 250);
        }
        return;
    }

    const lockName = 'metafoundry-validation';
    let isSavingLocked = false;

    function validateMetaFoundryFields() {

        let isValid = true;

        $('.metafoundry-editor-field:visible').each(function () {

            const $field = $(this);

            if (
                $field.closest(
                    '.metafoundry-flexible-layout-panel[hidden]'
                ).length
            ) {
                return;
            }

            if (!validateField($field)) {
                isValid = false;
            }
        });

        if (!isValid && !isSavingLocked) {
            editor.lockPostSaving(lockName);
            isSavingLocked = true;
        } else if (isValid && isSavingLocked) {
            editor.unlockPostSaving(lockName);
            isSavingLocked = false;
        }

        return isValid;
    }

    // Validate only when MetaFoundry fields change.
    $(document).on(
        'input.mfGutenberg change.mfGutenberg',
        '.metafoundry-editor-field :input',
        function () {
            requestAnimationFrame(validateMetaFoundryFields);
        }
    );

    // Handle dynamic field changes.
    $(document).on(
        'click.mfGutenberg',
        '.metafoundry-add-repeater-row, .metafoundry-remove-repeater-row, .metafoundry-add-flexible-row, .metafoundry-remove-flexible-row',
        function () {
            requestAnimationFrame(validateMetaFoundryFields);
        }
    );

    // Initial validation.
    validateMetaFoundryFields();
}

// Initialize Gutenberg integration.
$(function () {
    initGutenbergValidation();
});


})(jQuery);
