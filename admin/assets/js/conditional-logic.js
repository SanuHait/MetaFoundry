
jQuery(function ($) {
    'use strict';

    /**
     * Get the value of a field.
     */
    function getFieldValue($field) {
        const $inputs = $field.find('input, select, textarea').filter(function () {
            return !$(this).prop('disabled');
        });

        if (!$inputs.length) {
            return '';
        }

        const $first = $inputs.first();
        const type = ($first.attr('type') || '').toLowerCase();

        if (type === 'checkbox') {
            const values = [];

            $inputs.filter(':checked').each(function () {
                values.push($(this).val());
            });

            return values;
        }

        if (type === 'radio') {
            return $inputs.filter(':checked').val() || '';
        }

        if (type === 'file') {
            return $first.val() || '';
        }

        if ($first.is('select[multiple]')) {
            return $first.val() || [];
        }

        return $first.val() || '';
    }

    /**
     * Check whether a value is empty.
     */
    function isEmpty(value) {
        return (
            value === '' ||
            value === null ||
            typeof value === 'undefined' ||
            (Array.isArray(value) && value.length === 0)
        );
    }

    /**
     * Evaluate one condition.
     */
    function evaluateRule(value, operator, expected) {
        const actual = Array.isArray(value) ? value.join(',') : String(value);
        const comparison = String(expected || '');

        switch (operator) {
            case 'has_value':
                return !isEmpty(value);

            case 'has_no_value':
                return isEmpty(value);

            case 'equals':
                return actual === comparison;

            case 'not_equals':
                return actual !== comparison;

            case 'contains':
                return Array.isArray(value)
                    ? value.includes(comparison)
                    : actual.includes(comparison);

            case 'not_contains':
                return Array.isArray(value)
                    ? !value.includes(comparison)
                    : !actual.includes(comparison);

            case 'matches_pattern':
                try {
                    return new RegExp(comparison).test(actual);
                } catch (error) {
                    return false;
                }

            case 'greater_than':
                return Number(actual) > Number(comparison);

            case 'less_than':
                return Number(actual) < Number(comparison);

            default:
                return false;
        }
    }

    /**
     * Evaluate all conditions for a field.
     */
    function evaluateField($target) {
        let conditions;

        try {
            conditions = JSON.parse(
                $target.attr('data-metafoundry-conditions') || '{}'
            );
        } catch (error) {
            return;
        }

        if (!conditions.enabled) {
            $target.prop('hidden', false);
            return;
        }

        const rules = Array.isArray(conditions.rules)
            ? conditions.rules
            : [];

        if (!rules.length) {
            $target.prop('hidden', false);
            return;
        }

        const results = rules.map(function (rule) {
            const $controller = $('.metafoundry-editor-field').filter(function () {
                return $(this).attr('data-metafoundry-field-name') === rule.field;
            }).first();

            if (!$controller.length) {
                return false;
            }

            return evaluateRule(
                getFieldValue($controller),
                rule.operator,
                rule.value
            );
        });

        const shouldShow = conditions.logic === 'any'
            ? results.some(Boolean)
            : results.every(Boolean);

        $target.prop('hidden', !shouldShow);
    }

    /**
     * Evaluate all conditional fields.
     */
    function updateConditionalFields() {
        $('.metafoundry-editor-field[data-metafoundry-conditional="1"]').each(function () {
            evaluateField($(this));
        });
    }

    // Update conditions when an editor field changes.
    $(document).on(
        'input change',
        '.metafoundry-editor-field input, .metafoundry-editor-field select, .metafoundry-editor-field textarea',
        updateConditionalFields
    );

    // Initial evaluation.
    updateConditionalFields();
});
