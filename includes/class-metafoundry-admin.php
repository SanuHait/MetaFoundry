<?php
/**
 * MetaFoundry Admin.
 *
 * @package MetaFoundry
 */

defined( 'ABSPATH' ) || exit;

class MetaFoundry_Admin {

    /**
     * Available field types.
     */
    private $field_types = array(
        'text'     => 'Text',
        'textarea' => 'Textarea',
        'number'   => 'Number',
        'email'    => 'Email',
        'url'      => 'URL',
        'wysiwyg'  => 'WYSIWYG',
        'image'    => 'Image',
        'gallery' => 'Gallery',
        'select'   => 'Select',
        'checkbox' => 'Checkbox',
        'radio'    => 'Radio',
        'link'     => 'Link',
        'group'    => 'Group',
        'repeater' => 'Repeater',
        'flexible_content' => 'Flexible Content',
    );

    /**
     * Constructor.
     */
    public function __construct() {

        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );

        add_action(
            'admin_enqueue_scripts',
            array( $this, 'enqueue_assets' )
        );

        add_action(
            'admin_post_mf_save_field_group',
            array( $this, 'save_field_group' )
        );

        add_action(
            'admin_post_mf_delete_field_group',
            array( $this, 'delete_field_group' )
        );

        add_action(
            'admin_post_mf_export_field_groups',
            array( $this, 'export_field_groups' )
        );

        add_action(
            'admin_post_mf_import_field_groups',
            array( $this, 'import_field_groups' )
        );

        add_action(
            'admin_post_mf_confirm_import_field_groups',
            array( $this, 'confirm_import_field_groups' )
        );
    }

    /**
     * Register admin menu.
     */
    public function register_admin_menu() {

        add_menu_page(
            'MetaFoundry',
            'MetaFoundry',
            'manage_options',
            'metafoundry',
            array( $this, 'render_dashboard' ),
            'dashicons-screenoptions',
            58
        );

        add_submenu_page(
            'metafoundry',
            'Field Groups',
            'Field Groups',
            'manage_options',
            'metafoundry-field-groups',
            array( $this, 'render_field_groups' )
        );

        add_submenu_page(
            'metafoundry',
            'Add New Field Group',
            'Add New',
            'manage_options',
            'metafoundry-field-group',
            array( $this, 'render_field_group_editor' )
        );

        add_submenu_page(
            'metafoundry',
            'Import / Export',
            'Import / Export',
            'manage_options',
            'metafoundry-import-export',
            array( $this, 'render_import_export' )
        );
    }

    /**
     * Render Import / Export page.
     */
    public function render_import_export() {

        $this->check_permissions();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status parameters; no state is changed.
        if ( isset( $_GET['mf_imported'], $_GET['mf_skipped'] ) ) {

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status parameter.
            $imported = absint( $_GET['mf_imported'] );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status parameter.
            $skipped  = absint( $_GET['mf_skipped'] );

            printf(
                '<div class="notice notice-success is-dismissible"><p>%1$s</p></div>',
                esc_html(
                    sprintf(
                        'Import completed. %1$d field group(s) imported and %2$d skipped.',
                        $imported,
                        $skipped
                    )
                )
            );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token only selects a temporary preview; no state is changed.
        if ( ! empty( $_GET['mf_import_token'] ) ) {
            $this->render_import_preview();
            return;
        }

        $groups = get_posts(
            array(
                'post_type'      => 'mf_field_group',
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );
        ?>

        <div class="wrap mf-wrap">

            <h1>Import / Export</h1>

            <p class="mf-intro">
                Import and export MetaFoundry field group configurations.
            </p>

            <div class="mf-panel">

                <h2>Export Field Groups</h2>

                <p>Select individual field groups or select all.</p>

                <form method="post"
                    action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

                    <input type="hidden"
                        name="action"
                        value="mf_export_field_groups">

                    <?php wp_nonce_field( 'mf_export_field_groups' ); ?>

                    <p>
                        <label>
                            <input type="checkbox"
                                id="mf-select-all-groups">
                            <strong>Select All Field Groups</strong>
                        </label>
                    </p>

                    <hr>

                    <?php if ( ! empty( $groups ) ) : ?>

                        <div class="mf-export-groups-list">

                            <?php foreach ( $groups as $group ) : ?>

                                <p>
                                    <label>
                                        <input type="checkbox"
                                            class="mf-export-group"
                                            name="group_ids[]"
                                            value="<?php echo esc_attr( $group->ID ); ?>">

                                        <?php echo esc_html( $group->post_title ); ?>

                                    </label>
                                </p>

                            <?php endforeach; ?>

                        </div>

                        <button type="submit"
                                class="button button-primary">
                            Export Selected Groups
                        </button>

                    <?php else : ?>

                        <p>No field groups available to export.</p>

                    <?php endif; ?>

                </form>

            </div>

            <div class="mf-panel">

                <h2>Import Field Groups</h2>

                <p>
                    Upload a previously exported MetaFoundry JSON file.
                </p>

                <form method="post"
                    action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                    enctype="multipart/form-data">

                    <input type="hidden"
                        name="action"
                        value="mf_import_field_groups">

                    <?php wp_nonce_field( 'mf_import_field_groups' ); ?>

                    <input type="file"
                        name="mf_import_file"
                        accept=".json,application/json"
                        required>

                    <p>
                        <button type="submit"
                                class="button button-primary">
                            Upload and Preview
                        </button>
                    </p>

                </form>

            </div>

        </div>

        <?php
    }

    //import field groups from uploaded JSON file.
    public function import_field_groups() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'You do not have permission to import field groups.' );
        }

        check_admin_referer( 'mf_import_field_groups' );

        $raw_file = isset( $_FILES['mf_import_file'] ) && is_array( $_FILES['mf_import_file'] )
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload metadata is validated and normalized below before use.
            ? $_FILES['mf_import_file']
            : array();

        if (
            ! isset( $raw_file['error'] ) ||
            UPLOAD_ERR_OK !== (int) $raw_file['error'] ||
            ! isset( $raw_file['tmp_name'] ) ||
            ! is_string( $raw_file['tmp_name'] ) ||
            ! is_uploaded_file( $raw_file['tmp_name'] )
        ) {
            wp_die( 'Please upload a valid JSON file.' );
        }

        $file = array(
            'name'     => isset( $raw_file['name'] ) && is_scalar( $raw_file['name'] )
                ? sanitize_file_name( $raw_file['name'] )
                : '',
            'size'     => isset( $raw_file['size'] ) && is_numeric( $raw_file['size'] )
                ? absint( $raw_file['size'] )
                : 0,
            'tmp_name' => $raw_file['tmp_name'],
        );

        // Limit upload size to 5 MB.
        if ( $file['size'] > 5 * MB_IN_BYTES ) {
            wp_die( 'The import file must be smaller than 5 MB.' );
        }

        // Validate file extension.
        $extension = strtolower(
            pathinfo( $file['name'], PATHINFO_EXTENSION )
        );

        if ( 'json' !== $extension ) {
            wp_die( 'Only JSON files are supported.' );
        }

        // Read uploaded JSON.
        $json = file_get_contents( $file['tmp_name'] );

        if ( false === $json ) {
            wp_die( 'Unable to read the uploaded file.' );
        }

        $data = json_decode( $json, true );

        if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
            wp_die( 'Invalid JSON file.' );
        }

        // Validate MetaFoundry export format.
        if (
            ! isset( $data['format'], $data['version'], $data['groups'] ) ||
            'metafoundry' !== $data['format'] ||
            1 !== (int) $data['version'] ||
            ! is_array( $data['groups'] ) ||
            empty( $data['groups'] )
        ) {
            wp_die( 'This is not a valid MetaFoundry export file.' );
        }

        // Validate individual groups.
        foreach ( $data['groups'] as $group ) {

            if (
                ! is_array( $group ) ||
                empty( $group['title'] ) ||
                ! isset( $group['fields'] ) ||
                ! is_array( $group['fields'] )
            ) {
                wp_die( 'The import file contains an invalid field group.' );
            }

            if (
                isset( $group['location_rules'] ) &&
                ! is_array( $group['location_rules'] )
            ) {
                wp_die( 'The import file contains invalid location rules.' );
            }
        }

        // Store validated data temporarily.
        $token = wp_generate_password( 32, false, false );

        $transient_key = 'mf_import_preview_' .
            get_current_user_id() . '_' . $token;

        set_transient(
            $transient_key,
            $data,
            15 * MINUTE_IN_SECONDS
        );

        // Redirect to preview.
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'             => 'metafoundry-import-export',
                    'mf_import_token'  => $token,
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }

    // Render import preview page.
    private function render_import_preview() {

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only token check for a temporary preview.
        if ( empty( $_GET['mf_import_token'] ) ) {
            return;
        }

        $token = sanitize_text_field(
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only token used to retrieve a temporary preview.
            wp_unslash( $_GET['mf_import_token'] )
        );

        if ( ! preg_match( '/^[a-zA-Z0-9]{32}$/', $token ) ) {
            echo '<div class="notice notice-error"><p>Invalid import token.</p></div>';
            return;
        }

        $transient_key = 'mf_import_preview_' .
            get_current_user_id() . '_' . $token;

        $data = get_transient( $transient_key );

        if ( false === $data || empty( $data['groups'] ) ) {
            echo '<div class="notice notice-error"><p>Import preview expired. Please upload the file again.</p></div>';
            return;
        }

        ?>
        <div class="wrap">
            <h2>Import Preview</h2>

            <p>Select the field groups you want to import.</p>

            <form
                method="post"
                action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
            >

                <?php wp_nonce_field( 'mf_confirm_import_field_groups' ); ?>

                <input type="hidden" name="action" value="mf_confirm_import_field_groups">

                <input
                    type="hidden"
                    name="import_token"
                    value="<?php echo esc_attr( $token ); ?>"
                >

                <p>
                    <label>
                        <input type="checkbox" id="mf-import-select-all">
                        <strong>Select All</strong>
                    </label>
                </p>

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th style="width:40px;">Select</th>
                            <th>Field Group</th>
                            <th>Fields</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ( $data['groups'] as $index => $group ) : ?>

                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        class="mf-import-group"
                                        name="group_indexes[]"
                                        value="<?php echo esc_attr( $index ); ?>"
                                    >
                                </td>

                                <td>
                                    <strong>
                                        <?php echo esc_html( $group['title'] ); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo esc_html( count( $group['fields'] ) ); ?>
                                </td>

                                <td>
                                    <?php echo esc_html( $group['status'] ?? 'publish' ); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>
                </table>

                <p>
                    <button type="submit" class="button button-primary">
                        Import Selected Groups
                    </button>
                </p>

            </form>
        </div>
        <?php
    }

    /**
     * Load admin CSS and JS.
     */
    public function enqueue_assets( $hook ) {

        if ( false === strpos( $hook, 'metafoundry' ) ) {
            return;
        }

        wp_enqueue_style(
            'metafoundry-admin',
            METAF_URL . 'admin/assets/css/admin.css',
            array(),
            METAF_VERSION
        );

        wp_enqueue_media();

        wp_enqueue_script( 'jquery-ui-sortable' );

        wp_enqueue_script(
            'metafoundry-field-builder',
            METAF_URL . 'admin/assets/js/field-builder.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            METAF_VERSION,
            true
        );

        wp_enqueue_script(
            'metafoundry-location-rules',
            METAF_URL . 'admin/assets/js/location-rules.js',
            array( 'jquery' ),
            METAF_VERSION,
            true
        );
    }

    /**
     * Dashboard screen.
     */
    public function render_dashboard() {

        $this->check_permissions();
        ?>
        <div class="wrap mf-wrap">

            <h1>MetaFoundry</h1>

            <p class="mf-intro">
                Build and manage reusable custom field groups for WordPress.
            </p>

            <div class="mf-dashboard-grid">

                <div class="mf-panel">
                    <h2>Field Groups</h2>

                    <p>
                        Create field groups and define reusable custom fields.
                    </p>

                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=metafoundry-field-groups' ) ); ?>"
                       class="button button-primary">
                        Manage Field Groups
                    </a>
                </div>
                

            </div>
        </div>
        <?php
    }

   // Confirm and import selected field groups from the preview.
    public function confirm_import_field_groups() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'You do not have permission to import field groups.' );
        }

        check_admin_referer( 'mf_confirm_import_field_groups' );

        $token = isset( $_POST['import_token'] )
            ? sanitize_text_field( wp_unslash( $_POST['import_token'] ) )
            : '';

        if ( ! preg_match( '/^[a-zA-Z0-9]{32}$/', $token ) ) {
            wp_die( 'Invalid import request.' );
        }

        $transient_key = 'mf_import_preview_' .
            get_current_user_id() . '_' . $token;

        $data = get_transient( $transient_key );

        if ( false === $data || empty( $data['groups'] ) ) {
            wp_die( 'Import preview expired. Please upload the file again.' );
        }

        $selected_indexes = isset( $_POST['group_indexes'] )
            ? array_map(
                'absint',
                (array) wp_unslash( $_POST['group_indexes'] )
            )
            : array();

        $selected_indexes = array_unique( $selected_indexes );

        if ( empty( $selected_indexes ) ) {
            wp_die( 'Please select at least one field group.' );
        }

        $imported = 0;
        $skipped  = 0;

        foreach ( $selected_indexes as $index ) {

            if ( ! isset( $data['groups'][ $index ] ) ) {
                $skipped++;
                continue;
            }

            $group = $data['groups'][ $index ];

            if (
                empty( $group['title'] ) ||
                ! is_scalar( $group['title'] ) ||
                ! isset( $group['fields'] ) ||
                ! is_array( $group['fields'] )
            ) {
                $skipped++;
                continue;
            }

            $title = sanitize_text_field( $group['title'] );

            if ( '' === $title ) {
                $skipped++;
                continue;
            }

            // Check for an existing group with the same title.
            $existing = get_posts(
                array(
                    'post_type'      => 'mf_field_group',
                    'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
                    'title'          => $title,
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                )
            );

            if ( ! empty( $existing ) ) {
                $skipped++;
                continue;
            }

            // Sanitize imported field definitions using the same recursive
            // sanitizer used by the field-group editor.
            $clean_fields = $this->sanitize_field_definitions( $group['fields'] );

            // Do not silently import a partially sanitized field group.
            if ( count( $clean_fields ) !== count( $group['fields'] ) ) {
                $skipped++;
                continue;
            }

            // Validate sanitized field definitions.
            $valid_fields = true;

            foreach ( $clean_fields as $field ) {

                if (
                    ! is_array( $field ) ||
                    empty( $field['name'] ) ||
                    empty( $field['label'] ) ||
                    empty( $field['type'] ) ||
                    ! array_key_exists( (string) $field['type'], $this->field_types )
                ) {
                    $valid_fields = false;
                    break;
                }
            }

            if ( ! $valid_fields ) {
                $skipped++;
                continue;
            }

            $status = isset( $group['status'] ) &&
                in_array( $group['status'], array( 'publish', 'draft' ), true )
                    ? $group['status']
                    : 'draft';

            // Create the field group.
            $post_id = wp_insert_post(
                array(
                    'post_type'   => 'mf_field_group',
                    'post_title'  => $title,
                    'post_status' => $status,
                ),
                true
            );

            if ( is_wp_error( $post_id ) || ! $post_id ) {
                $skipped++;
                continue;
            }

            // Preserve field definitions and nested configurations.
            update_post_meta(
                $post_id,
                '_mf_fields',
                $clean_fields
            );

            // Preserve only structurally valid location rules. This prevents
            // malformed imported arrays from reaching the rule evaluator.
            $location_rules = isset( $group['location_rules'] ) &&
                is_array( $group['location_rules'] )
                    ? $group['location_rules']
                    : array();

            if ( ! $this->has_valid_location_rule_structure( $location_rules ) ) {
                wp_delete_post( $post_id, true );
                $skipped++;
                continue;
            }

            update_post_meta(
                $post_id,
                '_mf_location_rules',
                $location_rules
            );

            $imported++;
        }

        delete_transient( $transient_key );

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'         => 'metafoundry-import-export',
                    'mf_imported'  => $imported,
                    'mf_skipped'   => $skipped,
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }

    /**
     * Field groups listing.
     */
    public function render_field_groups() {

        $this->check_permissions();

        $groups = get_posts(
            array(
                'post_type'      => 'mf_field_group',
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => -1,
                'orderby'        => 'date',
                'order'          => 'DESC',
            )
        );
        ?>

        <div class="wrap mf-wrap">

            <h1 class="wp-heading-inline">Field Groups</h1>

            <a href="<?php echo esc_url( admin_url( 'admin.php?page=metafoundry-field-group' ) ); ?>"
               class="page-title-action">
                Add New
            </a>

            <hr class="wp-header-end">

            <?php $this->render_notice(); ?>

            <?php if ( empty( $groups ) ) : ?>

                <div class="mf-empty-state">
                    <h2>No field groups yet</h2>

                    <p>Create your first field group to get started.</p>

                    <a class="button button-primary"
                       href="<?php echo esc_url( admin_url( 'admin.php?page=metafoundry-field-group' ) ); ?>">
                        Create Field Group
                    </a>
                </div>

            <?php else : ?>

                <table class="widefat striped mf-groups-table">

                    <thead>
                        <tr>
                            <th>Field Group</th>
                            <th>Fields</th>
                            <th>Last Modified</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ( $groups as $group ) : ?>

                        <?php
                        $fields = get_post_meta(
                            $group->ID,
                            '_mf_fields',
                            true
                        );

                        $field_count = is_array( $fields )
                            ? count( $fields )
                            : 0;

                        $edit_url = add_query_arg(
                            array(
                                'page'     => 'metafoundry-field-group',
                                'group_id' => $group->ID,
                            ),
                            admin_url( 'admin.php' )
                        );
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <a href="<?php echo esc_url( $edit_url ); ?>">
                                        <?php echo esc_html( $group->post_title ); ?>
                                    </a>
                                </strong>
                            </td>

                            <td>
                                <?php echo esc_html( $field_count ); ?>
                            </td>

                            <td>
                                <?php echo esc_html( get_the_modified_date( '', $group ) ); ?>
                            </td>

                            <td>

                                <a href="<?php echo esc_url( $edit_url ); ?>">
                                    Edit
                                </a>

                                |

                                <form method="post"
                                      action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                                      class="mf-inline-form"
                                      onsubmit="return confirm('Delete this field group?');">

                                    <input type="hidden"
                                           name="action"
                                           value="mf_delete_field_group">

                                    <input type="hidden"
                                           name="group_id"
                                           value="<?php echo esc_attr( $group->ID ); ?>">

                                    <?php wp_nonce_field( 'mf_delete_field_group_' . $group->ID ); ?>

                                    <button type="submit" class="button-link-delete">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

        <?php
    }

    /**
     * Field group editor.
     */
    public function render_field_group_editor() {

        $this->check_permissions();

        $group_id = isset( $_GET['group_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor selection; saving requires a separate POST nonce.
            ? absint( $_GET['group_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor selection; saving requires a separate POST nonce.
            : 0;

        $group = $group_id ? get_post( $group_id ) : null;

        if (
            $group_id &&
            ( ! $group || 'mf_field_group' !== $group->post_type )
        ) {
            wp_die( esc_html__( 'Field group not found.', 'metafoundry' ) );
        }

        $fields = $group
            ? get_post_meta( $group_id, '_mf_fields', true )
            : array();

        $location = $group
            ? get_post_meta( $group_id, '_mf_location_rules', true )
            : 'page';

        if ( ! is_string( $location ) || '' === $location ) {
            $location = 'page';
        }

        if ( ! is_array( $fields ) ) {
            $fields = array();
        }

        $title = $group ? $group->post_title : '';
        ?>

        <div class="wrap mf-wrap">

            <h1>
                <?php echo $group ? 'Edit Field Group' : 'Add New Field Group'; ?>
            </h1>

            <?php $this->render_notice(); ?>

            <form method="post"
                  action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                  id="mf-field-group-form">

                <input type="hidden"
                       name="action"
                       value="mf_save_field_group">

                <input type="hidden"
                       name="group_id"
                       value="<?php echo esc_attr( $group_id ); ?>">

                <?php wp_nonce_field( 'mf_save_field_group' ); ?>

                <div class="mf-editor-header">

                    <input type="text"
                           id="mf-group-title"
                           name="group_title"
                           class="mf-title-input"
                           value="<?php echo esc_attr( $title ); ?>"
                           placeholder="Enter field group title"
                           required>

                    <button type="submit"
                            class="button button-primary button-large">
                        Save Field Group
                    </button>

                </div>


                <div class="mf-panel" style="margin-bottom: 20px;">

                    <h2>Location Rules</h2>

                    <p>
                        Choose where this field group should appear.
                    </p>

                    <table class="form-table">

                        <tr>
                            <th>
                                <label for="mf-location">Show this field group on</label>
                            </th>

                            <td>
                                <?php $this->render_location_rules( $group_id ); ?>

                                <p class="description">
                                    The field group will appear when editing the selected content type.
                                </p>
                            </td>
                        </tr>

                    </table>

                </div>


                <div class="mf-panel mf-fields-panel">

                    <div class="mf-panel-heading">

                        <div>
                            <h2>Fields</h2>
                            <p>Add fields and drag them to change their order.</p>
                        </div>

                        <button type="button"
                                class="button button-secondary"
                                id="mf-add-field">
                            + Add Field
                        </button>

                    </div>

                    <div id="mf-fields-list"
                    class="mf-fields-list"
                    data-depth="0"
                    data-prefix="fields">

                        <?php
                        foreach ( $fields as $index => $field ) {
                            $this->render_field_row( $index, $field );
                        }
                        ?>

                    </div>

                    <p class="mf-no-fields"
                       <?php echo empty( $fields ) ? '' : 'hidden'; ?>>
                        No fields added yet. Click Add Field to get started.
                    </p>

                </div>

                <div class="mf-editor-footer">

                    <a class="button button-secondary"
                       href="<?php echo esc_url( admin_url( 'admin.php?page=metafoundry-field-groups' ) ); ?>">
                        Back to Field Groups
                    </a>

                    <button type="submit"
                            class="button button-primary button-large">
                        Save Field Group
                    </button>

                </div>

            </form>

            <template id="mf-field-row-template">
                <?php
                $this->render_field_row(
                    '__INDEX_0__',
                    array(),
                    true,
                    'fields',
                    0
                );
                ?>
            </template>

        </div>

        <?php
    }

    
    /**
     * Render one field row, including nested repeater fields.
     */
    private function render_field_row( $index, $field = array(), $template = false, $parent_prefix = 'fields', $depth = 0 ) {

        $defaults = array(
            'label'        => '',
            'name'         => '',
            'type'         => 'text',
            'instructions' => '',
            'required'     => 0,
            'choices'      => '',
            'return_format' => 'id',
            'preview_size' => 'thumbnail',
            'sub_fields'   => array(),
            'layouts'      => array(),
            'conditional_logic' => array(
                'enabled' => 0,
                'logic'   => 'all',
                'rules'   => array(),
            ),
            'validation' => array(
                'min_length'       => '',
                'max_length'       => '',
                'min_value'        => '',
                'max_value'        => '',
                'email_validation' => 0,
                'url_validation'   => 0,
                'error_message'    => '',
            ),
        );

        $field = wp_parse_args( $field, $defaults );
        $validation = wp_parse_args(
            is_array( $field['validation'] )
                ? $field['validation']
                : array(),
            array(
                'min_length'       => '',
                'max_length'       => '',
                'min_value'        => '',
                'max_value'        => '',
                'email_validation' => 0,
                'url_validation'   => 0,
                'error_message'    => '',
            )
        );
        $conditional_logic = wp_parse_args(
            is_array( $field['conditional_logic'] )
                ? $field['conditional_logic']
                : array(),
            array(
                'enabled' => 0,
                'logic'   => 'all',
                'rules'   => array(),
            )
        );

        $conditional_rules = is_array( $conditional_logic['rules'] )
            ? $conditional_logic['rules']
            : array();

        $index_token = '__INDEX_' . absint( $depth ) . '__';

        $row_index = $template ? $index_token : $index;

        $prefix = $parent_prefix . '[' . $row_index . ']';

        $sub_fields = is_array( $field['sub_fields'] )
            ? $field['sub_fields']
            : array();

        $layouts = is_array( $field['layouts'] )
            ? $field['layouts']
            : array();

        $has_sub_fields = in_array(
            $field['type'],
            array( 'repeater', 'group' ),
            true
        );
        $has_layouts = 'flexible_content' === $field['type'];
        ?>

        <div class="mf-field-row" data-depth="<?php echo esc_attr( $depth ); ?>">

            <div class="mf-field-row-top">

                <span class="mf-drag-handle">
                    <span class="dashicons dashicons-move"></span>
                </span>

                <strong class="mf-field-row-title">
                    <?php echo esc_html( $field['label'] ?: 'New Field' ); ?>
                </strong>

                <button type="button" class="button-link-delete mf-remove-field">
                    Remove
                </button>

                <button
                    type="button"
                    class="button mf-toggle-field"
                    aria-expanded="true"
                    aria-label="Collapse field settings"
                >
                    <span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
                    <span class="screen-reader-text">Collapse field settings</span>
                </button>

            </div>

            <div class="mf-field-row-content">

                <div class="mf-field-grid">

                    <p>
                        <label>Field Label</label>

                        <input type="text"
                            class="widefat mf-field-label"
                            name="<?php echo esc_attr( $prefix . '[label]' ); ?>"
                            value="<?php echo esc_attr( $field['label'] ); ?>"
                            placeholder="e.g. Hero Heading"
                            required>
                    </p>

                    <p>
                        <label>Field Name</label>

                        <input type="text"
                            class="widefat mf-field-name"
                            name="<?php echo esc_attr( $prefix . '[name]' ); ?>"
                            value="<?php echo esc_attr( $field['name'] ); ?>"
                            placeholder="hero_heading"
                            required>
                    </p>

                    <p>
                        <label>Field Type</label>

                        <select class="widefat mf-field-type"
                                name="<?php echo esc_attr( $prefix . '[type]' ); ?>">

                            <?php foreach ( $this->field_types as $type => $label ) : ?>

                                <option value="<?php echo esc_attr( $type ); ?>"
                                    <?php selected( $field['type'], $type ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </p>

                    <p class="mf-required-control">
                        <label>
                            <input type="checkbox"
                                name="<?php echo esc_attr( $prefix . '[required]' ); ?>"
                                value="1"
                                <?php checked( ! empty( $field['required'] ) ); ?>>
                            Required field
                        </label>
                    </p>

                    <p class="mf-full-width">

                        <label>Instructions</label>

                        <textarea class="widefat"
                                rows="2"
                                name="<?php echo esc_attr( $prefix . '[instructions]' ); ?>"
                                placeholder="Optional help text for editors"><?php echo esc_textarea( $field['instructions'] ); ?></textarea>

                    </p>

                    <p class="mf-full-width mf-choices-wrap"
                    <?php echo in_array( $field['type'], array( 'select', 'checkbox', 'radio' ), true ) ? '' : 'hidden'; ?>>

                        <label>Choices (one per line)</label>

                        <textarea class="widefat"
                                rows="3"
                                name="<?php echo esc_attr( $prefix . '[choices]' ); ?>"
                                placeholder="red : Red&#10;blue : Blue"><?php echo esc_textarea( $field['choices'] ); ?></textarea>

                        <span class="description">
                            Use the format value : Label, one choice per line.
                        </span>

                    </p>
                    <p class="mf-full-width mf-image-settings"
                        <?php echo 'image' === $field['type'] ? '' : 'hidden'; ?>>

                        <label>Return Format</label>

                        <select
                            class="widefat mf-image-return-format"
                            name="<?php echo esc_attr( $prefix . '[return_format]' ); ?>">

                            <option value="id"
                                <?php selected( $field['return_format'], 'id' ); ?>>
                                Image ID
                            </option>

                            <option value="url"
                                <?php selected( $field['return_format'], 'url' ); ?>>
                                Image URL
                            </option>

                            <option value="array"
                                <?php selected( $field['return_format'], 'array' ); ?>>
                                Image Array
                            </option>

                        </select>

                        <span class="description">
                            Choose the format returned by the MetaFoundry template API.
                        </span>

                    </p>

                    <p class="mf-full-width mf-gallery-settings"
                        <?php echo 'gallery' === $field['type'] ? '' : 'hidden'; ?>>

                        <label>Return Format</label>

                        <select
                            class="widefat mf-gallery-return-format"
                            name="<?php echo esc_attr( $prefix . '[return_format]' ); ?>">

                            <option value="id"
                                <?php selected( $field['return_format'], 'id' ); ?>>
                                Image IDs
                            </option>

                            <option value="url"
                                <?php selected( $field['return_format'], 'url' ); ?>>
                                Image URLs
                            </option>

                            <option value="array"
                                <?php selected( $field['return_format'], 'array' ); ?>>
                                Image Array
                            </option>

                        </select>

                        <br><br>

                        <label>Preview Size</label>

                        <select
                            class="widefat"
                            name="<?php echo esc_attr( $prefix . '[preview_size]' ); ?>">

                            <option value="thumbnail"
                                <?php selected( $field['preview_size'], 'thumbnail' ); ?>>
                                Thumbnail
                            </option>

                            <option value="medium"
                                <?php selected( $field['preview_size'], 'medium' ); ?>>
                                Medium
                            </option>

                            <option value="large"
                                <?php selected( $field['preview_size'], 'large' ); ?>>
                                Large
                            </option>

                        </select>

                    </p>

                </div>

                <div class="mf-validation-settings">

                    <hr>

                    <h4><?php esc_html_e( 'Field Validation', 'metafoundry' ); ?></h4>

                    <div class="mf-validation-length-settings"
                        <?php echo in_array( $field['type'], array( 'text', 'textarea' ), true ) ? '' : 'hidden'; ?>>

                        <div class="mf-field-grid">

                            <p>
                                <label><?php esc_html_e( 'Minimum Length', 'metafoundry' ); ?></label>

                                <input
                                    type="number"
                                    min="0"
                                    class="widefat"
                                    name="<?php echo esc_attr( $prefix . '[validation][min_length]' ); ?>"
                                    value="<?php echo esc_attr( $validation['min_length'] ); ?>"
                                    placeholder="e.g. 3">
                            </p>

                            <p>
                                <label><?php esc_html_e( 'Maximum Length', 'metafoundry' ); ?></label>

                                <input
                                    type="number"
                                    min="0"
                                    class="widefat"
                                    name="<?php echo esc_attr( $prefix . '[validation][max_length]' ); ?>"
                                    value="<?php echo esc_attr( $validation['max_length'] ); ?>"
                                    placeholder="e.g. 100">
                            </p>

                        </div>

                    </div>

                    <div class="mf-validation-number-settings"
                        <?php echo 'number' === $field['type'] ? '' : 'hidden'; ?>>

                        <div class="mf-field-grid">

                            <p>
                                <label><?php esc_html_e( 'Minimum Value', 'metafoundry' ); ?></label>

                                <input
                                    type="number"
                                    step="any"
                                    class="widefat"
                                    name="<?php echo esc_attr( $prefix . '[validation][min_value]' ); ?>"
                                    value="<?php echo esc_attr( $validation['min_value'] ); ?>"
                                    placeholder="e.g. 18">
                            </p>

                            <p>
                                <label><?php esc_html_e( 'Maximum Value', 'metafoundry' ); ?></label>

                                <input
                                    type="number"
                                    step="any"
                                    class="widefat"
                                    name="<?php echo esc_attr( $prefix . '[validation][max_value]' ); ?>"
                                    value="<?php echo esc_attr( $validation['max_value'] ); ?>"
                                    placeholder="e.g. 100">
                            </p>

                        </div>

                    </div>

                    <div class="mf-validation-email-settings"
                        <?php echo 'email' === $field['type'] ? '' : 'hidden'; ?>>

                        <label>
                            <input
                                type="checkbox"
                                name="<?php echo esc_attr( $prefix . '[validation][email_validation]' ); ?>"
                                value="1"
                                <?php checked( ! empty( $validation['email_validation'] ) ); ?>>

                            <?php esc_html_e( 'Validate email address', 'metafoundry' ); ?>
                        </label>

                    </div>

                    <div class="mf-validation-url-settings"
                        <?php echo 'url' === $field['type'] ? '' : 'hidden'; ?>>

                        <label>
                            <input
                                type="checkbox"
                                name="<?php echo esc_attr( $prefix . '[validation][url_validation]' ); ?>"
                                value="1"
                                <?php checked( ! empty( $validation['url_validation'] ) ); ?>>

                            <?php esc_html_e( 'Validate URL', 'metafoundry' ); ?>
                        </label>

                    </div>

                    <p class="mf-full-width">

                        <label><?php esc_html_e( 'Custom Error Message', 'metafoundry' ); ?></label>

                        <input
                            type="text"
                            class="widefat"
                            name="<?php echo esc_attr( $prefix . '[validation][error_message]' ); ?>"
                            value="<?php echo esc_attr( $validation['error_message'] ); ?>"
                            placeholder="Please enter a valid value.">

                    </p>

                </div>

                <div class="mf-conditional-logic">

                <hr>

                <h4><?php esc_html_e( 'Conditional Logic', 'metafoundry' ); ?></h4>

                <label>
                    <input
                        type="checkbox"
                        class="mf-conditional-enabled"
                        name="<?php echo esc_attr( $prefix . '[conditional_logic][enabled]' ); ?>"
                        value="1"
                        <?php checked( ! empty( $conditional_logic['enabled'] ) ); ?>
                    >
                    Enable Conditional Logic
                </label>

                <div class="mf-conditional-settings"
                    <?php echo ! empty( $conditional_logic['enabled'] ) ? '' : 'hidden'; ?>>

                    <p>
                        <label>Show this field when</label>

                        <select
                            class="widefat mf-conditional-logic-type"
                            name="<?php echo esc_attr( $prefix . '[conditional_logic][logic]' ); ?>">

                            <option value="all" <?php selected( $conditional_logic['logic'], 'all' ); ?>>
                                All conditions match (AND)
                            </option>

                            <option value="any" <?php selected( $conditional_logic['logic'], 'any' ); ?>>
                                Any condition matches (OR)
                            </option>

                        </select>
                    </p>

                    <div class="mf-conditional-rules">

                        <?php foreach ( $conditional_rules as $rule_index => $rule ) : ?>

                            <?php
                            $rule = wp_parse_args(
                                $rule,
                                array(
                                    'field'    => '',
                                    'operator' => 'has_value',
                                    'value'    => '',
                                )
                            );
                            ?>

                            <div class="mf-conditional-rule">

                                <p>
                                    <label>Field Name</label>
                                    <input
                                        type="text"
                                        class="widefat"
                                        name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][' . $rule_index . '][field]' ); ?>"
                                        value="<?php echo esc_attr( $rule['field'] ); ?>"
                                        placeholder="e.g. enable_button">
                                </p>

                                <p>
                                    <label>Operator</label>

                                    <select
                                        class="widefat mf-conditional-operator"
                                        name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][' . $rule_index . '][operator]' ); ?>">

                                        <option value="has_value" <?php selected( $rule['operator'], 'has_value' ); ?>>Has any value</option>
                                        <option value="has_no_value" <?php selected( $rule['operator'], 'has_no_value' ); ?>>Has no value</option>
                                        <option value="matches_pattern" <?php selected( $rule['operator'], 'matches_pattern' ); ?>>Value matches pattern</option>
                                        <option value="contains" <?php selected( $rule['operator'], 'contains' ); ?>>Value contains</option>
                                        <option value="not_contains" <?php selected( $rule['operator'], 'not_contains' ); ?>>Value does not contain</option>
                                        <option value="equals" <?php selected( $rule['operator'], 'equals' ); ?>>Equals</option>
                                        <option value="not_equals" <?php selected( $rule['operator'], 'not_equals' ); ?>>Does not equal</option>
                                        <option value="greater_than" <?php selected( $rule['operator'], 'greater_than' ); ?>>Greater than</option>
                                        <option value="less_than" <?php selected( $rule['operator'], 'less_than' ); ?>>Less than</option>

                                    </select>
                                </p>

                                <p class="mf-conditional-value-wrap"
                                    <?php echo in_array( $rule['operator'], array( 'has_value', 'has_no_value' ), true ) ? 'hidden' : ''; ?>>

                                    <label>Comparison Value</label>

                                    <input
                                        type="text"
                                        class="widefat mf-conditional-value"
                                        name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][' . $rule_index . '][value]' ); ?>"
                                        value="<?php echo esc_attr( $rule['value'] ); ?>"
                                        placeholder="Enter comparison value">

                                </p>

                                <button type="button" class="button-link-delete mf-remove-condition">
                                    Remove Condition
                                </button>

                                <hr>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <template class="mf-conditional-rule-template">
                        <div class="mf-conditional-rule">

                            <p>
                                <label>Field Name</label>
                                <input type="text" class="widefat"
                                    name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][__RULE_INDEX__][field]' ); ?>"
                                    placeholder="e.g. enable_button">
                            </p>

                            <p>
                                <label>Operator</label>
                                <select class="widefat mf-conditional-operator"
                                    name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][__RULE_INDEX__][operator]' ); ?>">

                                    <option value="has_value">Has any value</option>
                                    <option value="has_no_value">Has no value</option>
                                    <option value="matches_pattern">Value matches pattern</option>
                                    <option value="contains">Value contains</option>
                                    <option value="not_contains">Value does not contain</option>
                                    <option value="equals">Equals</option>
                                    <option value="not_equals">Does not equal</option>
                                    <option value="greater_than">Greater than</option>
                                    <option value="less_than">Less than</option>

                                </select>
                            </p>

                            <p class="mf-conditional-value-wrap" hidden>
                                <label>Comparison Value</label>
                                <input type="text" class="widefat mf-conditional-value"
                                    name="<?php echo esc_attr( $prefix . '[conditional_logic][rules][__RULE_INDEX__][value]' ); ?>"
                                    placeholder="Enter comparison value">
                            </p>

                            <button type="button" class="button-link-delete mf-remove-condition">
                                Remove Condition
                            </button>

                            <hr>

                        </div>
                    </template>

                    <button type="button" class="button mf-add-condition">
                        + Add Condition
                    </button>

                </div>
            </div>

                
                <?php if ( $depth < 4 ) : ?>

                    <div class="mf-sub-fields-wrap"
                        <?php echo $has_sub_fields ? '' : 'hidden'; ?>>

                        <hr>

                        <div class="mf-sub-fields-heading">

                            <strong class="mf-sub-fields-title">
                                <?php
                                echo 'group' === $field['type']
                                    ? esc_html__( 'Group Sub Fields', 'metafoundry' )
                                    : esc_html__( 'Repeater Sub Fields', 'metafoundry' );
                                ?>
                            </strong>

                            <button type="button"
                                    class="button button-secondary mf-add-subfield">
                                + Add Sub Field
                            </button>

                        </div>

                        <div class="mf-sub-fields-list"
                            data-depth="<?php echo esc_attr( $depth + 1 ); ?>"
                            data-prefix="<?php echo esc_attr( $prefix . '[sub_fields]' ); ?>">

                            <?php
                            foreach ( $sub_fields as $sub_index => $sub_field ) {

                                $this->render_field_row(
                                    $sub_index,
                                    $sub_field,
                                    false,
                                    $prefix . '[sub_fields]',
                                    $depth + 1
                                );
                            }
                            ?>

                        </div>

                        <template class="mf-subfield-template">
                            <?php
                            $this->render_field_row(
                                '__INDEX_' . ( $depth + 1 ) . '__',
                                array(),
                                true,
                                $prefix . '[sub_fields]',
                                $depth + 1
                            );
                            ?>
                        </template>

                        <p class="description mf-empty-subfields"
                        <?php echo empty( $sub_fields ) ? '' : 'hidden'; ?>>
                            No subfields added yet.
                        </p>

                    </div>

                <?php else : ?>

                    <p class="description">
                        Maximum nested field depth reached.
                    </p>

                <?php endif; ?>

                <?php if ( $has_layouts || 0 === $depth ) : ?>

                <div class="mf-flexible-layouts-wrap"
                    <?php echo $has_layouts ? '' : 'hidden'; ?>>

                        <hr>

                        <div class="mf-sub-fields-heading">
                            <strong>Flexible Content Layouts</strong>
                            <button type="button" class="button button-secondary mf-add-layout">
                                + Add Layout
                            </button>
                        </div>

                        <div class="mf-flexible-layouts-list"
                            data-prefix="<?php echo esc_attr( $prefix . '[layouts]' ); ?>">

                            <?php foreach ( $layouts as $layout_index => $layout ) : ?>
                                <?php $this->render_flexible_layout( $layout_index, $layout, false, $prefix . '[layouts]' ); ?>
                            <?php endforeach; ?>

                        </div>

                        <template class="mf-flexible-layout-template">
                            <?php $this->render_flexible_layout( '__LAYOUT_INDEX__', array(), true, $prefix . '[layouts]' ); ?>
                        </template>

                        <p class="description mf-empty-layouts"
                            <?php echo empty( $layouts ) ? '' : 'hidden'; ?>>
                            No layouts added yet.
                        </p>

                </div>

                <?php endif; ?>


            </div>

        </div>

        <?php
    }

    /**
     * Render one Flexible Content layout definition.
     *
     * @param int|string $index Layout index or template token.
     * @param array       $layout Layout definition.
     * @param bool        $template Whether this is a template row.
     * @param string      $parent_prefix Parent field prefix.
     */
    private function render_flexible_layout( $index, $layout = array(), $template = false, $parent_prefix = 'fields' ) {

        $layout = wp_parse_args(
            $layout,
            array(
                'label'      => '',
                'name'       => '',
                'sub_fields' => array(),
            )
        );

        $layout_prefix = $parent_prefix . '[' . $index . ']';
        $sub_fields    = is_array( $layout['sub_fields'] ) ? $layout['sub_fields'] : array();
        ?>

        <div class="mf-flexible-layout" data-layout-index="<?php echo esc_attr( $index ); ?>">
            <div class="mf-flexible-layout-header">
                <strong class="mf-flexible-layout-title">
                    <?php echo esc_html( $layout['label'] ?: 'New Layout' ); ?>
                </strong>
                <button type="button" class="button-link-delete mf-remove-layout">Remove Layout</button>
            </div>

            <div class="mf-field-grid">
                <p>
                    <label>Layout Label</label>
                    <input type="text" class="widefat mf-layout-label"
                        name="<?php echo esc_attr( $layout_prefix . '[label]' ); ?>"
                        value="<?php echo esc_attr( $layout['label'] ); ?>"
                        placeholder="e.g. Hero Section">
                </p>
                <p>
                    <label>Layout Name</label>
                    <input type="text" class="widefat mf-layout-name"
                        name="<?php echo esc_attr( $layout_prefix . '[name]' ); ?>"
                        value="<?php echo esc_attr( $layout['name'] ); ?>"
                        placeholder="hero_section">
                </p>
            </div>

            <div class="mf-sub-fields-wrap">
                <div class="mf-sub-fields-heading">
                    <strong>Layout Fields</strong>
                    <button type="button" class="button button-secondary mf-add-subfield">+ Add Field</button>
                </div>

                <div class="mf-sub-fields-list"
                    data-depth="1"
                    data-prefix="<?php echo esc_attr( $layout_prefix . '[sub_fields]' ); ?>">
                    <?php foreach ( $sub_fields as $sub_index => $sub_field ) : ?>
                        <?php $this->render_field_row( $sub_index, $sub_field, false, $layout_prefix . '[sub_fields]', 1 ); ?>
                    <?php endforeach; ?>
                </div>

                <template class="mf-subfield-template">
                    <?php $this->render_field_row( '__INDEX_1__', array(), true, $layout_prefix . '[sub_fields]', 1 ); ?>
                </template>

                <p class="description mf-empty-subfields" <?php echo empty( $sub_fields ) ? '' : 'hidden'; ?>>
                    No layout fields added yet.
                </p>
            </div>
        </div>

        <?php
    }
 
    /**
     * Check the shape of imported location rules before storing them.
     *
     * @param mixed $location_rules Imported location rules.
     * @return bool
     */
    private function has_valid_location_rule_structure( $location_rules ) {

        if ( empty( $location_rules ) ) {
            return true;
        }

        if (
            ! is_array( $location_rules ) ||
            ! isset( $location_rules['groups'] ) ||
            ! is_array( $location_rules['groups'] )
        ) {
            return false;
        }

        foreach ( $location_rules['groups'] as $rule_group ) {

            if ( ! is_array( $rule_group ) ) {
                return false;
            }

            if (
                isset( $rule_group['relation'] ) &&
                ! is_scalar( $rule_group['relation'] )
            ) {
                return false;
            }

            if (
                isset( $rule_group['rules'] ) &&
                ! is_array( $rule_group['rules'] )
            ) {
                return false;
            }

            foreach ( $rule_group['rules'] ?? array() as $rule ) {

                if ( ! is_array( $rule ) ) {
                    return false;
                }

                foreach ( array( 'param', 'operator', 'value', 'taxonomy' ) as $key ) {

                    if (
                        isset( $rule[ $key ] ) &&
                        ! is_scalar( $rule[ $key ] )
                    ) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Sanitize field definitions recursively.
     *
     * @param array $raw_fields Submitted field definitions.
     * @return array
     */
    private function sanitize_field_definitions( $raw_fields ) {

        if ( ! is_array( $raw_fields ) ) {
            return array();
        }

        // Initialize collection variables.
        $clean_fields = array();
        $used_names   = array();

        foreach ( $raw_fields as $raw_field ) {

            if ( ! is_array( $raw_field ) ) {
                continue;
            }

            $label = isset( $raw_field['label'] ) && is_scalar( $raw_field['label'] )
                ? sanitize_text_field( $raw_field['label'] )
                : '';

            $name = isset( $raw_field['name'] ) && is_scalar( $raw_field['name'] )
                ? sanitize_key( $raw_field['name'] )
                : '';

            $type = isset( $raw_field['type'] ) && is_scalar( $raw_field['type'] )
                ? sanitize_key( $raw_field['type'] )
                : 'text';

            // Validate field type.
            if ( ! isset( $this->field_types[ $type ] ) ) {
                continue;
            }

            // Generate field name if empty.
            if ( '' === $name ) {
                $name = sanitize_key(
                    str_replace( ' ', '_', strtolower( $label ) )
                );
            }

            if ( '' === $name && '' === $label ) {
                continue;
            }

            if ( '' === $label ) {
                $label = ucwords( str_replace( '_', ' ', $name ) );
            }

            // Ensure names are unique within this field collection.
            $base_name = $name;
            $suffix    = 2;

            while ( in_array( $name, $used_names, true ) ) {
                $name = $base_name . '_' . $suffix;
                $suffix++;
            }

            $used_names[] = $name;

            // Prepare field definition.
            $clean_field = array(
                'id' => ! empty( $raw_field['id'] )
                    ? sanitize_key( $raw_field['id'] )
                    : 'mf_' . strtolower(
                        wp_generate_password( 8, false, false )
                    ),

                'label'        => $label,
                'name'         => $name,
                'type'         => $type,

                'instructions' => isset( $raw_field['instructions'] ) && is_scalar( $raw_field['instructions'] )
                    ? sanitize_textarea_field( $raw_field['instructions'] )
                    : '',

                'required' => isset( $raw_field['required'] )
                    && '1' === (string) $raw_field['required']
                    ? 1
                    : 0,

                'choices' => isset( $raw_field['choices'] ) && is_scalar( $raw_field['choices'] )
                    ? sanitize_textarea_field( $raw_field['choices'] )
                    : '',

                'preview_size' => isset( $raw_field['preview_size'] ) &&
                    in_array(
                        $raw_field['preview_size'],
                        array( 'thumbnail', 'medium', 'large' ),
                        true
                    )
                        ? $raw_field['preview_size']
                        : 'thumbnail',
                'return_format' => (
                    in_array( $type, array( 'image', 'gallery' ), true ) &&
                    isset( $raw_field['return_format'] ) &&
                    in_array(
                        $raw_field['return_format'],
                        array( 'id', 'url', 'array' ),
                        true
                    )
                )
                    ? $raw_field['return_format']
                    : 'id',
            );

            /**
             * Sanitize field validation settings.
             */
            $raw_validation = isset( $raw_field['validation'] )
                && is_array( $raw_field['validation'] )
                    ? $raw_field['validation']
                    : array();

            $min_length = isset( $raw_validation['min_length'] )
                && '' !== $raw_validation['min_length']
                    ? absint( $raw_validation['min_length'] )
                    : '';

            $max_length = isset( $raw_validation['max_length'] )
                && '' !== $raw_validation['max_length']
                    ? absint( $raw_validation['max_length'] )
                    : '';

            $min_value = isset( $raw_validation['min_value'] )
                && is_numeric( $raw_validation['min_value'] )
                    ? (string) $raw_validation['min_value']
                    : '';

            $max_value = isset( $raw_validation['max_value'] )
                && is_numeric( $raw_validation['max_value'] )
                    ? (string) $raw_validation['max_value']
                    : '';

            $clean_field['validation'] = array(
                'min_length'       => $min_length,
                'max_length'       => $max_length,
                'min_value'        => $min_value,
                'max_value'        => $max_value,
                'email_validation' => ! empty( $raw_validation['email_validation'] ) ? 1 : 0,
                'url_validation'   => ! empty( $raw_validation['url_validation'] ) ? 1 : 0,
                'error_message'    => isset( $raw_validation['error_message'] ) && is_scalar( $raw_validation['error_message'] )
                    ? sanitize_text_field( $raw_validation['error_message'] )
                    : '',
            );


            // Recursively sanitize Group and Repeater subfields.
            if ( in_array( $type, array( 'group', 'repeater' ), true ) ) {

                $clean_field['sub_fields'] =
                    $this->sanitize_field_definitions(
                        isset( $raw_field['sub_fields'] )
                            ? $raw_field['sub_fields']
                            : array()
                    );
            }

            if ( 'flexible_content' === $type ) {
                $clean_field['layouts'] = $this->sanitize_flexible_layouts(
                    isset( $raw_field['layouts'] ) ? $raw_field['layouts'] : array()
                );
            }
            // Sanitize Conditional Logic configuration.
            $raw_logic = isset( $raw_field['conditional_logic'] )
                && is_array( $raw_field['conditional_logic'] )
                    ? $raw_field['conditional_logic']
                    : array();

            $allowed_operators = array(
                'has_value',
                'has_no_value',
                'matches_pattern',
                'contains',
                'not_contains',
                'equals',
                'not_equals',
                'greater_than',
                'less_than',
            );

            $clean_rules = array();

            if ( ! empty( $raw_logic['rules'] ) && is_array( $raw_logic['rules'] ) ) {

                foreach ( $raw_logic['rules'] as $raw_rule ) {

                    if ( ! is_array( $raw_rule ) ) {
                        continue;
                    }

                    $rule_field = isset( $raw_rule['field'] ) && is_scalar( $raw_rule['field'] )
                        ? sanitize_key( $raw_rule['field'] )
                        : '';

                    $operator = isset( $raw_rule['operator'] ) && is_scalar( $raw_rule['operator'] )
                        ? sanitize_key( $raw_rule['operator'] )
                        : 'has_value';

                    if ( '' === $rule_field || ! in_array( $operator, $allowed_operators, true ) ) {
                        continue;
                    }

                    $clean_rules[] = array(
                        'field'    => $rule_field,
                        'operator' => $operator,
                        'value'    => isset( $raw_rule['value'] ) && is_scalar( $raw_rule['value'] )
                            ? sanitize_text_field( $raw_rule['value'] )
                            : '',
                    );
                }
            }

            $clean_field['conditional_logic'] = array(
                'enabled' => ! empty( $raw_logic['enabled'] ) ? 1 : 0,
                'logic'   => isset( $raw_logic['logic'] ) && 'any' === $raw_logic['logic']
                    ? 'any'
                    : 'all',
                'rules'   => $clean_rules,
            );

            $clean_fields[] = $clean_field;
        }

        return $clean_fields;
    }

    /**
     * Sanitize Flexible Content layout definitions.
     *
     * @param mixed $raw_layouts Submitted layouts.
     * @return array
     */
    private function sanitize_flexible_layouts( $raw_layouts ) {

        if ( ! is_array( $raw_layouts ) ) {
            return array();
        }

        $clean_layouts = array();
        $used_names    = array();

        foreach ( $raw_layouts as $raw_layout ) {

            if ( ! is_array( $raw_layout ) ) {
                continue;
            }

            $label = isset( $raw_layout['label'] ) && is_scalar( $raw_layout['label'] )
                ? sanitize_text_field( $raw_layout['label'] )
                : '';
            $name = isset( $raw_layout['name'] ) && is_scalar( $raw_layout['name'] )
                ? sanitize_key( $raw_layout['name'] )
                : '';

            if ( '' === $name ) {
                $name = sanitize_key( str_replace( ' ', '_', strtolower( $label ) ) );
            }

            if ( '' === $name && '' === $label ) {
                continue;
            }

            if ( '' === $label ) {
                $label = ucwords( str_replace( '_', ' ', $name ) );
            }

            $base_name = $name;
            $suffix    = 2;

            while ( in_array( $name, $used_names, true ) ) {
                $name = $base_name . '_' . $suffix;
                $suffix++;
            }

            $used_names[] = $name;

            $clean_layouts[] = array(
                'label'      => $label,
                'name'       => $name,
                'sub_fields' => $this->sanitize_field_definitions(
                    isset( $raw_layout['sub_fields'] ) ? $raw_layout['sub_fields'] : array()
                ),
            );
        }

        return $clean_layouts;
    }


    /**
     * Save field group.
     */
    
    public function save_field_group() {

        $this->check_permissions();

        check_admin_referer( 'mf_save_field_group' );

        $group_id = isset( $_POST['group_id'] )
            ? absint( $_POST['group_id'] )
            : 0;

        $title = isset( $_POST['group_title'] )
            ? sanitize_text_field( wp_unslash( $_POST['group_title'] ) )
            : '';

        if ( empty( $title ) ) {
            wp_die( 'Please enter a field group title.' );
        }

        // Ensure the field group post type is registered.
        if ( ! post_type_exists( 'mf_field_group' ) ) {
            wp_die( 'MetaFoundry field group storage is not registered.' );
        }

        // Prepare the post data.
        $post_data = array(
            'post_type'   => 'mf_field_group',
            'post_status' => 'publish',
            'post_title'  => $title,
        );

        // Update existing group or create a new one.
        if ( $group_id ) {

            $existing = get_post( $group_id );

            if (
                ! $existing ||
                'mf_field_group' !== $existing->post_type
            ) {
                wp_die( 'The field group you are trying to update does not exist.' );
            }

            $post_data['ID'] = $group_id;
        }

        $saved_id = wp_insert_post( $post_data, true );

        if ( is_wp_error( $saved_id ) ) {
            wp_die( esc_html( $saved_id->get_error_message() ) );
        }

        // Verify that WordPress saved the field group.
        $saved_group = get_post( $saved_id );

        if (
            ! $saved_group ||
            'mf_field_group' !== $saved_group->post_type
        ) {
            wp_die(
                'Field group could not be retrieved after saving. Group ID: ' .
                absint( $saved_id )
            );
        }

        // Collect submitted fields.
        $raw_fields = isset( $_POST['fields'] )
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized recursively by sanitize_field_definitions() immediately below.
            ? wp_unslash( $_POST['fields'] )
            : array();

        // Sanitize fields recursively, including nested repeater subfields.
        $clean_fields = $this->sanitize_field_definitions( $raw_fields );

        // Save the configured fields for this field group.
        update_post_meta(
            $saved_id,
            '_mf_fields',
            $clean_fields
        );

        /**
         * Save advanced location rules.
         */
        $raw_location_rules = isset( $_POST['mf_location_rules'] )
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Values are allow-listed and sanitized recursively below.
            && is_array( $_POST['mf_location_rules'] )
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Values are allow-listed and sanitized recursively below.
            ? wp_unslash( $_POST['mf_location_rules'] )
            : array();

        $clean_location_rules = array(
            'groups' => array(),
        );

        $allowed_params = array(
            'post_type',
            'post_id',
            'page_template',
            'taxonomy_term',
        );

        $allowed_operators = array(
            '==',
            '!=',
        );

        if (
            isset( $raw_location_rules['groups'] ) &&
            is_array( $raw_location_rules['groups'] )
        ) {

            foreach ( $raw_location_rules['groups'] as $raw_group ) {

                if ( ! is_array( $raw_group ) ) {
                    continue;
                }

                $relation = isset( $raw_group['relation'] )
                    ? strtoupper( sanitize_text_field( $raw_group['relation'] ) )
                    : 'AND';

                if ( ! in_array( $relation, array( 'AND', 'OR' ), true ) ) {
                    $relation = 'AND';
                }

                $clean_group = array(
                    'relation' => $relation,
                    'rules'    => array(),
                );

                if ( empty( $raw_group['rules'] ) || ! is_array( $raw_group['rules'] ) ) {
                    continue;
                }

                foreach ( $raw_group['rules'] as $raw_rule ) {

                    if ( ! is_array( $raw_rule ) ) {
                        continue;
                    }

                    $param = isset( $raw_rule['param'] )
                        ? sanitize_key( $raw_rule['param'] )
                        : '';

                    $operator = isset( $raw_rule['operator'] )
                        ? sanitize_text_field( $raw_rule['operator'] )
                        : '==';

                    $value = isset( $raw_rule['value'] )
                        ? sanitize_text_field( $raw_rule['value'] )
                        : '';

                    if (
                        ! in_array( $param, $allowed_params, true ) ||
                        ! in_array( $operator, $allowed_operators, true ) ||
                        '' === $value
                    ) {
                        continue;
                    }

                    $clean_rule = array(
                        'param'    => $param,
                        'operator' => $operator,
                        'value'    => $value,
                    );

                    if ( 'post_type' === $param ) {

                        if ( ! post_type_exists( $value ) ) {
                            continue;
                        }

                    } elseif ( 'post_id' === $param ) {

                        $value = absint( $value );

                        if ( ! $value || ! get_post( $value ) ) {
                            continue;
                        }

                        $clean_rule['value'] = (string) $value;

                    } elseif ( 'page_template' === $param ) {

                        if ( 'default' !== $value && ! array_key_exists( $value, wp_get_theme()->get_page_templates() ) ) {
                            continue;
                        }

                    } elseif ( 'taxonomy_term' === $param ) {

                        $taxonomy = isset( $raw_rule['taxonomy'] )
                            ? sanitize_key( $raw_rule['taxonomy'] )
                            : '';

                        $term_id = absint( $value );

                        if (
                            ! taxonomy_exists( $taxonomy ) ||
                            ! $term_id ||
                            ! term_exists( $term_id, $taxonomy )
                        ) {
                            continue;
                        }

                        $clean_rule['value']    = (string) $term_id;
                        $clean_rule['taxonomy'] = $taxonomy;
                    }

                    $clean_group['rules'][] = $clean_rule;
                }

                if ( ! empty( $clean_group['rules'] ) ) {
                    $clean_location_rules['groups'][] = $clean_group;
                }
            }
        }

        // Save the new location rules.
        update_post_meta(
            $saved_id,
            '_mf_location_rules',
            $clean_location_rules
        );


        // Verify the saved ID and redirect.
        $redirect_url = add_query_arg(
            array(
                'page'     => 'metafoundry-field-group',
                'group_id' => $saved_id,
                'mf_notice' => 'saved',
            ),
            admin_url( 'admin.php' )
        );

        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Export all field groups as JSON.
     */
    public function export_field_groups() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'You do not have permission to export field groups.' );
        }

        check_admin_referer( 'mf_export_field_groups' );

        // Get selected group IDs.
        $group_ids = isset( $_POST['group_ids'] )
            ? array_map( 'absint', (array) wp_unslash( $_POST['group_ids'] ) )
            : array();

        $group_ids = array_values(
            array_unique(
                array_filter( $group_ids )
            )
        );

        if ( empty( $group_ids ) ) {
            wp_die( 'Please select at least one field group to export.' );
        }

        // Fetch only selected field groups.
        $groups = get_posts(
            array(
                'post_type'      => 'mf_field_group',
                'post_status'    => array( 'publish', 'draft' ),
                'post__in'       => $group_ids,
                'posts_per_page' => -1,
                'orderby'        => 'post__in',
            )
        );

        if ( empty( $groups ) ) {
            wp_die( 'No valid field groups were found.' );
        }

        // Prepare export data.
        $export_data = array(
            'format'      => 'metafoundry',
            'version'     => 1,
            'exported_at' => current_time( 'mysql' ),
            'groups'      => array(),
        );

        foreach ( $groups as $group ) {

            $fields = get_post_meta(
                $group->ID,
                '_mf_fields',
                true
            );

            $location_rules = get_post_meta(
                $group->ID,
                '_mf_location_rules',
                true
            );

            $export_data['groups'][] = array(
                'title'          => $group->post_title,
                'status'         => $group->post_status,
                'fields'         => is_array( $fields ) ? $fields : array(),
                'location_rules' => $location_rules,
            );
        }

        // Download JSON file.
        $filename = 'metafoundry-export-' . gmdate( 'Y-m-d-H-i-s' ) . '.json';

        nocache_headers();

        header(
            'Content-Disposition: attachment; filename="' . $filename . '"'
        );

        wp_send_json(
            $export_data,
            200,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        );
    }


    /**
     * Delete field group.
     */
    public function delete_field_group() {

        $this->check_permissions();

        $group_id = isset( $_POST['group_id'] )
            ? absint( $_POST['group_id'] )
            : 0;

        check_admin_referer( 'mf_delete_field_group_' . $group_id );

        $group = get_post( $group_id );

        if ( $group && 'mf_field_group' === $group->post_type ) {
            wp_delete_post( $group_id, true );
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'      => 'metafoundry-field-groups',
                    'mf_notice' => 'deleted',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }

    /**
     * Render admin notices.
     */
    private function render_notice() {

        $notice = isset( $_GET['mf_notice'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice selector; no state is changed.
            ? sanitize_key( wp_unslash( $_GET['mf_notice'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice selector; no state is changed.
            : '';

        $messages = array(
            'saved'   => 'Field group saved successfully.',
            'deleted' => 'Field group deleted successfully.',
        );

        if ( isset( $messages[ $notice ] ) ) {

            echo '<div class="notice notice-success is-dismissible"><p>';

            echo esc_html( $messages[ $notice ] );

            echo '</p></div>';
        }
    }

    /**
     * Check permissions.
     */
    private function check_permissions() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'metafoundry' ) );
        }
    }
/**
 * Render the advanced location rules interface.
 *
 * @param int $group_id Field group ID.
 */
    private function render_location_rules( $group_id ) {

    $configuration = get_post_meta(
        $group_id,
        '_mf_location_rules',
        true
    );

    // Convert legacy location metadata when necessary.
    if ( empty( $configuration ) && class_exists( 'MetaFoundry_Location_Rules' ) ) {
        $configuration = MetaFoundry_Location_Rules::migrate_legacy_location(
            $group_id
        );
    }

    if (
        ! is_array( $configuration ) ||
        empty( $configuration['groups'] )
    ) {
        $legacy = get_post_meta( $group_id, '_mf_location', true );

        $configuration = array(
            'groups' => array(
                array(
                    'relation' => 'AND',
                    'rules' => array(
                        array(
                            'param'    => 'post_type',
                            'operator' => '==',
                            'value'    => $legacy ? $legacy : 'page',
                        ),
                    ),
                ),
            ),
        );
    }

    $post_types = get_post_types(
        array( 'show_ui' => true ),
        'objects'
    );

    $templates = wp_get_theme()->get_page_templates();

    $taxonomies = get_taxonomies(
        array( 'public' => true ),
        'objects'
    );

    ?>
    <div class="mf-panel mf-location-panel">

        <h2><?php esc_html_e( 'Location Rules', 'metafoundry' ); ?></h2>

        <p class="description">
            Choose where this field group should appear.
            Rules inside a group use AND or OR. Separate groups use OR.
        </p>

        <div id="mf-location-groups">

            <?php foreach ( $configuration['groups'] as $group_index => $rule_group ) : ?>

                <div class="mf-location-group">

                    <div class="mf-location-group-header">

                        <strong>
                            <?php
                            echo esc_html(
                                sprintf(
                                    // translators: %d is the one-based rule group number.
                                    __( 'Rule Group %d', 'metafoundry' ),
                                    $group_index + 1
                                )
                            );
                            ?>
                        </strong>

                        <label>
                            <?php esc_html_e( 'Match', 'metafoundry' ); ?>

                            <select
                                name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][relation]"
                                class="mf-location-relation"
                            >
                                <option value="AND" <?php selected( $rule_group['relation'] ?? 'AND', 'AND' ); ?>>
                                    AND
                                </option>

                                <option value="OR" <?php selected( $rule_group['relation'] ?? 'AND', 'OR' ); ?>>
                                    OR
                                </option>
                            </select>
                        </label>

                        <button type="button" class="button-link-delete mf-remove-rule-group">
                            <?php esc_html_e( 'Remove Group', 'metafoundry' ); ?>
                        </button>

                    </div>

                    <div class="mf-location-rules">

                        <?php foreach ( ( $rule_group['rules'] ?? array() ) as $rule_index => $rule ) : ?>

                            <?php
                            $param = $rule['param'] ?? 'post_type';
                            $operator = $rule['operator'] ?? '==';
                            $value = $rule['value'] ?? '';
                            ?>

                            <div class="mf-location-rule">

                                <select
                                    class="mf-location-param"
                                    name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][param]"
                                >
                                    <option value="post_type" <?php selected( $param, 'post_type' ); ?>>
                                        Post Type
                                    </option>

                                    <option value="post_id" <?php selected( $param, 'post_id' ); ?>>
                                        Specific Post / Page / Product ID
                                    </option>

                                    <option value="page_template" <?php selected( $param, 'page_template' ); ?>>
                                        Page Template
                                    </option>

                                    <option value="taxonomy_term" <?php selected( $param, 'taxonomy_term' ); ?>>
                                        Taxonomy Term
                                    </option>
                                </select>

                                <select
                                    name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][operator]"
                                >
                                    <option value="==" <?php selected( $operator, '==' ); ?>>
                                        is equal to
                                    </option>

                                    <option value="!=" <?php selected( $operator, '!=' ); ?>>
                                        is not equal to
                                    </option>
                                </select>

                                <select
                                    class="mf-location-value mf-location-post-type"
                                    name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][value]"
                                    <?php echo 'post_type' !== $param ? 'hidden' : ''; ?>
                                >
                                    <?php foreach ( $post_types as $post_type_object ) : ?>
                                        <option
                                            value="<?php echo esc_attr( $post_type_object->name ); ?>"
                                            <?php selected( $value, $post_type_object->name ); ?>
                                        >
                                            <?php echo esc_html( $post_type_object->labels->singular_name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <input
                                    type="number"
                                    min="1"
                                    class="mf-location-value mf-location-post-id"
                                    name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][value]"
                                    value="<?php echo 'post_id' === $param ? esc_attr( $value ) : ''; ?>"
                                    placeholder="Enter content ID"
                                    <?php echo 'post_id' !== $param ? 'hidden' : ''; ?>
                                >

                                <select
                                    class="mf-location-value mf-location-template"
                                    name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][value]"
                                    <?php echo 'page_template' !== $param ? 'hidden' : ''; ?>
                                >
                                    <option value="default" <?php selected( $value, 'default' ); ?>>
                                        Default Template
                                    </option>

                                    <?php foreach ( $templates as $template_file => $template_name ) : ?>
                                        <option
                                            value="<?php echo esc_attr( $template_file ); ?>"
                                            <?php selected( $value, $template_file ); ?>
                                        >
                                            <?php echo esc_html( $template_name ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <div
                                    class="mf-location-taxonomy-fields"
                                    <?php echo 'taxonomy_term' !== $param ? 'hidden' : ''; ?>
                                >

                                    <select
                                        name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][taxonomy]"
                                        class="mf-location-taxonomy"
                                    >
                                        <?php foreach ( $taxonomies as $taxonomy ) : ?>
                                            <option
                                                value="<?php echo esc_attr( $taxonomy->name ); ?>"
                                                <?php selected( $rule['taxonomy'] ?? '', $taxonomy->name ); ?>
                                            >
                                                <?php echo esc_html( $taxonomy->labels->singular_name ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <input
                                        type="number"
                                        min="1"
                                        name="mf_location_rules[groups][<?php echo esc_attr( $group_index ); ?>][rules][<?php echo esc_attr( $rule_index ); ?>][value]"
                                        value="<?php echo 'taxonomy_term' === $param ? esc_attr( $value ) : ''; ?>"
                                        placeholder="Term ID"
                                    >

                                </div>

                                <button type="button" class="button-link-delete mf-remove-location-rule">
                                    Remove
                                </button>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <button type="button" class="button mf-add-location-rule">
                        + Add Rule
                    </button>

                </div>

            <?php endforeach; ?>

        </div>

        <button type="button" class="button button-secondary" id="mf-add-location-group">
            + Add Rule Group
        </button>

    </div>
    <?php
}

}
