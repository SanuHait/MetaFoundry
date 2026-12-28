=== MetaFoundry ===
Contributors: sanuhait
Tags: custom-fields, custom-meta, field-builder, repeater, flexible-content
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build reusable WordPress custom fields with nested fields, conditional logic, validation, and a developer-friendly API.

== Description ==

MetaFoundry is a flexible custom field management framework for WordPress. It helps developers and site administrators create reusable field groups and manage structured content without writing custom meta box code for every project.

Create field groups, configure field types, define where fields appear, and retrieve saved values using simple PHP functions.

= Features =

* Visual custom field group builder.
* Location rules for assigning field groups to supported content types and specific posts.
* Multiple field types, including Text, Textarea, Number, Email, URL, WYSIWYG, Image, Gallery, Select, Checkbox, Radio, and Link.
* Group fields for organizing related fields.
* Repeater fields with nested repeater support.
* Flexible Content fields with configurable layouts.
* Nested subfields for supported complex field types.
* Conditional Logic with All and Any rule matching.
* Field validation, including required fields, minimum and maximum length, numeric limits, email, and URL validation.
* Gutenberg editor validation and save prevention for invalid fields.
* WordPress Media Library integration for image and gallery fields.
* Developer API for retrieving field values.
* JSON import and export for field group configurations.
* Import selected field groups and export individual or multiple groups.

= Developer API =

Retrieve an individual field value:

`metafoundry_get_field( 'field_name', $post_id );`

Retrieve all field values:

`metafoundry_get_fields( $post_id );`

Example:

`$heading = metafoundry_get_field( 'hero_heading', get_the_ID() );`

Use the returned values in your theme templates as needed.

== Installation ==

1. Upload the `metafoundry` folder to the `/wp-content/plugins/` directory, or upload the ZIP file through Plugins > Add New Plugin > Upload Plugin.
2. Activate MetaFoundry through the Plugins menu in WordPress.
3. Open MetaFoundry from the WordPress dashboard.
4. Create a field group.
5. Configure your fields and location rules.
6. Edit a matching post or page to enter field values.
7. Retrieve saved values using the MetaFoundry developer API.

== Frequently Asked Questions ==

= What is MetaFoundry? =

MetaFoundry is a custom field management framework that allows you to create reusable field groups and manage structured content in WordPress.

= Does MetaFoundry support nested fields? =

Yes. MetaFoundry supports Group, Repeater, and Flexible Content fields with nested subfields, subject to supported nesting limits.

= Can I use MetaFoundry fields in my theme? =

Yes. Use `metafoundry_get_field()` to retrieve an individual field or `metafoundry_get_fields()` to retrieve all field values for a post.

= Does MetaFoundry support the Gutenberg editor? =

Yes. MetaFoundry integrates its custom fields into the WordPress editing experience and provides client-side validation.

= Can I export and import field groups? =

Yes. You can export selected field group configurations to JSON and import selected groups from a MetaFoundry JSON export.

= Does MetaFoundry export individual post values? =

No. Import and export are intended for field group configurations, not individual post field values.

= Can I use MetaFoundry with custom post types? =

Field groups can be assigned using the available location rules. The available options depend on the location rules implemented in your installed version.

== Screenshots ==

1. MetaFoundry dashboard.
2. Field group management screen.
3. Field group builder.
4. Field type configuration.
5. Location rules configuration.
6. Conditional Logic settings.
7. Field validation settings.
8. Nested Repeater and Group fields.
9. Flexible Content layout builder.
10. Import and Export screen.

== Changelog ==

= 1.0.0 =
* Initial stable release.
* Added visual field group builder.
* Added supported custom field types.
* Added nested Group and Repeater fields.
* Added Flexible Content fields and layouts.
* Added location rules.
* Added Conditional Logic.
* Added field validation and Gutenberg integration.
* Added WordPress Media Library integration.
* Added developer API functions.
* Added JSON field group import and export.

== Upgrade Notice ==

= 1.0.0 =
Initial stable release of MetaFoundry.
