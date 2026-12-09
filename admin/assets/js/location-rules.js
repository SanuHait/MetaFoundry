jQuery(function ($) {

    'use strict';

    const $groups = $('#mf-location-groups');

    if (!$groups.length) {
        return;
    }

    function updateNames() {

        $groups.find('.mf-location-group').each(function (groupIndex) {

            const $group = $(this);

            $group.find('[name]').each(function () {

                const name = $(this).attr('name');

                if (name) {
                    $(this).attr(
                        'name',
                        name.replace(
                            /mf_location_rules\[groups\]\[\d+\]/,
                            'mf_location_rules[groups][' + groupIndex + ']'
                        )
                    );
                }
            });

            $group.find('.mf-location-rule').each(function (ruleIndex) {

                $(this).find('[name]').each(function () {

                    const name = $(this).attr('name');

                    if (name) {
                        $(this).attr(
                            'name',
                            name.replace(
                                /\[rules\]\[\d+\]/,
                                '[rules][' + ruleIndex + ']'
                            )
                        );
                    }
                });
            });

            $group.find('.mf-location-group-header strong').text(
                'Rule Group ' + (groupIndex + 1)
            );
        });
    }

    function updateRuleVisibility($rule) {

        const param = $rule.find('.mf-location-param').val();

        $rule.find('.mf-location-value').each(function () {

            const $input = $(this);

            const visible =
                (param === 'post_type' && $input.hasClass('mf-location-post-type')) ||
                (param === 'post_id' && $input.hasClass('mf-location-post-id')) ||
                (param === 'page_template' && $input.hasClass('mf-location-template'));

            $input.prop('hidden', !visible);
            $input.prop('disabled', !visible);
        });

        const $taxonomy = $rule.find('.mf-location-taxonomy-fields');

        $taxonomy.prop('hidden', param !== 'taxonomy_term');

        $taxonomy.find(':input').prop(
            'disabled',
            param !== 'taxonomy_term'
        );
    }

    function updateAllRules() {

        $groups.find('.mf-location-rule').each(function () {
            updateRuleVisibility($(this));
        });

        updateNames();
    }

    // Change rule parameter.
    $groups.on('change', '.mf-location-param', function () {

        updateRuleVisibility($(this).closest('.mf-location-rule'));
        updateNames();
    });

    // Add a rule to a group.
    $groups.on('click', '.mf-add-location-rule', function () {

        const $group = $(this).closest('.mf-location-group');
        const $firstRule = $group.find('.mf-location-rule').first();

        if (!$firstRule.length) {
            return;
        }

        const $newRule = $firstRule.clone();

        $newRule.find('select').each(function () {
            this.selectedIndex = 0;
        });

        $newRule.find('input').val('');

        $group.find('.mf-location-rules').append($newRule);

        updateAllRules();
    });

    // Add a new rule group.
    $('#mf-add-location-group').on('click', function () {

        const $firstGroup = $groups.find('.mf-location-group').first();

        if (!$firstGroup.length) {
            return;
        }

        const $newGroup = $firstGroup.clone();

        $newGroup.find('.mf-location-rules').empty();

        const $firstRule = $firstGroup.find('.mf-location-rule').first();

        if ($firstRule.length) {

            const $newRule = $firstRule.clone();

            $newRule.find('select').each(function () {
                this.selectedIndex = 0;
            });

            $newRule.find('input').val('');

            $newGroup.find('.mf-location-rules').append($newRule);
        }

        $newGroup.find('.mf-location-relation').val('AND');

        $groups.append($newGroup);

        updateAllRules();
    });

    // Remove a rule.
    $groups.on('click', '.mf-remove-location-rule', function () {

        const $rule = $(this).closest('.mf-location-rule');
        const $ruleGroup = $rule.closest('.mf-location-group');

        if ($ruleGroup.find('.mf-location-rule').length <= 1) {
            alert('Each rule group must contain at least one rule.');
            return;
        }

        $rule.remove();

        updateNames();
    });

    // Remove a group.
    $groups.on('click', '.mf-remove-rule-group', function () {

        if ($groups.find('.mf-location-group').length <= 1) {
            alert('At least one rule group is required.');
            return;
        }

        $(this).closest('.mf-location-group').remove();

        updateNames();
    });

    updateAllRules();

});
