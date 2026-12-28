jQuery(function ($) {

    'use strict';

    const $groups = $('#metafoundry-location-groups');

    if (!$groups.length) {
        return;
    }

    function updateNames() {

        $groups.find('.metafoundry-location-group').each(function (groupIndex) {

            const $group = $(this);

            $group.find('[name]').each(function () {

                const name = $(this).attr('name');

                if (name) {
                    $(this).attr(
                        'name',
                        name.replace(
                            /metafoundry_location_rules\[groups\]\[\d+\]/,
                            'metafoundry_location_rules[groups][' + groupIndex + ']'
                        )
                    );
                }
            });

            $group.find('.metafoundry-location-rule').each(function (ruleIndex) {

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

            $group.find('.metafoundry-location-group-header strong').text(
                'Rule Group ' + (groupIndex + 1)
            );
        });
    }

    function updateRuleVisibility($rule) {

        const param = $rule.find('.metafoundry-location-param').val();

        $rule.find('.metafoundry-location-value').each(function () {

            const $input = $(this);

            const visible =
                (param === 'post_type' && $input.hasClass('metafoundry-location-post-type')) ||
                (param === 'post_id' && $input.hasClass('metafoundry-location-post-id')) ||
                (param === 'page_template' && $input.hasClass('metafoundry-location-template'));

            $input.prop('hidden', !visible);
            $input.prop('disabled', !visible);
        });

        const $taxonomy = $rule.find('.metafoundry-location-taxonomy-fields');

        $taxonomy.prop('hidden', param !== 'taxonomy_term');

        $taxonomy.find(':input').prop(
            'disabled',
            param !== 'taxonomy_term'
        );
    }

    function updateAllRules() {

        $groups.find('.metafoundry-location-rule').each(function () {
            updateRuleVisibility($(this));
        });

        updateNames();
    }

    // Change rule parameter.
    $groups.on('change', '.metafoundry-location-param', function () {

        updateRuleVisibility($(this).closest('.metafoundry-location-rule'));
        updateNames();
    });

    // Add a rule to a group.
    $groups.on('click', '.metafoundry-add-location-rule', function () {

        const $group = $(this).closest('.metafoundry-location-group');
        const $firstRule = $group.find('.metafoundry-location-rule').first();

        if (!$firstRule.length) {
            return;
        }

        const $newRule = $firstRule.clone();

        $newRule.find('select').each(function () {
            this.selectedIndex = 0;
        });

        $newRule.find('input').val('');

        $group.find('.metafoundry-location-rules').append($newRule);

        updateAllRules();
    });

    // Add a new rule group.
    $('#metafoundry-add-location-group').on('click', function () {

        const $firstGroup = $groups.find('.metafoundry-location-group').first();

        if (!$firstGroup.length) {
            return;
        }

        const $newGroup = $firstGroup.clone();

        $newGroup.find('.metafoundry-location-rules').empty();

        const $firstRule = $firstGroup.find('.metafoundry-location-rule').first();

        if ($firstRule.length) {

            const $newRule = $firstRule.clone();

            $newRule.find('select').each(function () {
                this.selectedIndex = 0;
            });

            $newRule.find('input').val('');

            $newGroup.find('.metafoundry-location-rules').append($newRule);
        }

        $newGroup.find('.metafoundry-location-relation').val('AND');

        $groups.append($newGroup);

        updateAllRules();
    });

    // Remove a rule.
    $groups.on('click', '.metafoundry-remove-location-rule', function () {

        const $rule = $(this).closest('.metafoundry-location-rule');
        const $ruleGroup = $rule.closest('.metafoundry-location-group');

        if ($ruleGroup.find('.metafoundry-location-rule').length <= 1) {
            alert('Each rule group must contain at least one rule.');
            return;
        }

        $rule.remove();

        updateNames();
    });

    // Remove a group.
    $groups.on('click', '.metafoundry-remove-rule-group', function () {

        if ($groups.find('.metafoundry-location-group').length <= 1) {
            alert('At least one rule group is required.');
            return;
        }

        $(this).closest('.metafoundry-location-group').remove();

        updateNames();
    });

    updateAllRules();

});
