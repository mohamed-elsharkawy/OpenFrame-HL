<?php
/**
 * OpenFrame — Module Builder
 * Main dashboard for creating and managing modules
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_module_builder_schema_ensure();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=home'));
}

$action = input('action', 'list');
$module_slug = input('module_slug');
$entity_slug = input('entity_slug');

switch ($action) {
    case 'list':
        $page_title = lang('mb_modules');
        $modules = db_rows("SELECT * FROM " . db_table('module_builder_modules') . " ORDER BY name_en");
        require_once __DIR__ . '/includes/activation.php';
        $readinessMap = array();
        foreach ($modules as $mod) {
            $readinessMap[$mod['slug']] = mb_module_workflow_readiness($mod['slug']);
        }
        include __DIR__ . '/views/list.php';
        break;

    case 'create':
    case 'edit':
        if ($action === 'edit') {
            if (!$module_slug) {
                flash('danger', lang('mb_module_not_found'));
                redirect(url('index.php?module=module_builder'));
            }
            $module = db_find('module_builder_modules', $module_slug, 'slug');
            if (!$module) {
                flash('danger', lang('mb_module_not_found'));
                redirect(url('index.php?module=module_builder'));
            }
            $page_title = lang('mb_edit_module') . ' ' . of_localized($module);
        } else {
            $module = array(
                'slug' => '',
                'name_en' => '',
                'name_ar' => '',
                'description_en' => '',
                'description_ar' => '',
                'icon' => 'bi-build-square',
                'version' => '1.0.0',
                'author' => 'OpenFrame',
                'enabled' => 1,
                'group_en' => 'Development',
                'group_ar' => 'التطوير',
                'menu' => 1,
                'submenu' => 1,
            );
            $page_title = lang('mb_create_module');
        }
        include __DIR__ . '/views/module_form.php';
        break;

    case 'entities':
        if (!$module_slug) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $module_slug, 'slug');
        if (!$module) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $page_title = lang('mb_entities') . ' - ' . of_localized($module);
        $entities = db_rows(
            "SELECT * FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? ORDER BY sort_order, name_en",
            array($module_slug)
        );
        include __DIR__ . '/views/entities.php';
        break;

    case 'entity_create':
    case 'entity_edit':
        if (!$module_slug) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $module_slug, 'slug');
        if (!$module) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }

        if ($action === 'entity_edit') {
            if (!$entity_slug) {
                flash('danger', lang('mb_entity_not_found'));
                redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
            }
            $entity = db_find('module_builder_entities', $entity_slug, 'slug');
            if (!$entity || $entity['module_slug'] !== $module_slug) {
                flash('danger', lang('mb_entity_not_found'));
                redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
            }
            $page_title = lang('mb_edit_entity') . ' ' . of_localized($entity);
        } else {
            $entity = array(
                'module_slug' => $module_slug,
                'slug' => '',
                'name_en' => '',
                'name_ar' => '',
                'description_en' => '',
                'description_ar' => '',
                'icon' => 'bi-box',
                'color' => '#6c757d',
                'sort_order' => 0,
                'is_active' => 1,
            );
            $page_title = lang('mb_create_entity');
        }
        include __DIR__ . '/views/entity_form.php';
        break;

    case 'fields':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');
        $page_title = lang('mb_fields') . ' - ' . of_localized($entity);
        $fields = db_rows(
            "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? ORDER BY sort_order, name_en",
            array($entity_slug)
        );
        include __DIR__ . '/views/fields.php';
        break;

    case 'field_create':
    case 'field_edit':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');

        if ($action === 'field_edit') {
            $field_id = input('field_id');
            $field = db_find('module_builder_fields', $field_id);
            if (!$field || $field['entity_slug'] !== $entity_slug) {
                flash('danger', lang('mb_field_not_found'));
                redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
            }
            $page_title = lang('mb_edit_field') . ' ' . of_localized($field);
        } else {
            $field = array(
                'entity_slug' => $entity_slug,
                'slug' => '',
                'name_en' => '',
                'name_ar' => '',
                'field_type' => 'text',
                'db_column' => '',
                'required' => 0,
                'default_value' => '',
                'validation' => '',
                'options_json' => '',
                'is_visible' => 1,
                'show_in_form' => 1,
                'is_searchable' => 1,
                'is_filterable' => 0,
                'sort_order' => 0,
                'help_text_en' => '',
                'help_text_ar' => '',
                'placeholder_en' => '',
                'placeholder_ar' => '',
                'min_value' => null,
                'max_value' => null,
                'decimal_places' => 2,
                'date_format' => 'Y-m-d',
                'relation_entity' => '',
                'relation_field' => '',
                'formula_expression' => '',
                'depends_on' => '',
                'show_conditions' => '',
            );
            $page_title = lang('mb_create_field');
        }
        include __DIR__ . '/views/field_form.php';
        break;

    case 'forms':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');
        $page_title = lang('mb_forms') . ' - ' . of_localized($entity);
        $forms = db_rows(
            "SELECT * FROM " . db_table('module_builder_forms') . " WHERE entity_id = ? ORDER BY form_type, name",
            array($entity['id'])
        );
        include __DIR__ . '/views/forms.php';
        break;

    case 'form_create':
    case 'form_edit':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');

        if ($action === 'form_edit') {
            $form_id = input('form_id');
            $form = db_find('module_builder_forms', $form_id);
            if (!$form || $form['entity_id'] !== $entity['id']) {
                flash('danger', lang('mb_form_not_found'));
                redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
            }
            $form_fields = db_rows(
                "SELECT fff.*, mbf.name_en, mbf.name_ar, mbf.field_type
                 FROM " . db_table('module_builder_form_fields') . " fff
                 JOIN " . db_table('module_builder_fields') . " mbf ON mbf.slug = fff.field_slug AND mbf.entity_slug = ?
                 WHERE fff.form_id = ? ORDER BY fff.sort_order",
                array($entity_slug, $form_id)
            );
            $page_title = lang('mb_edit_form') . ' ' . $form['name'];
        } else {
            $form = array(
                'entity_id' => $entity['id'],
                'form_type' => 'create',
                'name' => '',
                'description' => '',
            );
            $form_fields = array();
            $page_title = lang('mb_create_form');
        }
        $fields = db_rows(
            "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? ORDER BY sort_order, name_en",
            array($entity_slug)
        );
        include __DIR__ . '/views/form_form.php';
        break;

    case 'lists':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');
        $page_title = lang('mb_lists') . ' - ' . of_localized($entity);
        $lists = db_rows(
            "SELECT * FROM " . db_table('module_builder_lists') . " WHERE entity_id = ? ORDER BY name",
            array($entity['id'])
        );
        include __DIR__ . '/views/lists.php';
        break;

    case 'list_create':
    case 'list_edit':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');

        if ($action === 'list_edit') {
            $list_id = input('list_id');
            $list = db_find('module_builder_lists', $list_id);
            if (!$list || $list['entity_id'] !== $entity['id']) {
                flash('danger', lang('mb_list_not_found'));
                redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
            }
            $page_title = lang('mb_edit_list') . ' ' . $list['name'];
        } else {
            $list = array(
                'entity_id' => $entity['id'],
                'name' => '',
                'description' => '',
                'column_order' => array(),
                'visible_column_ids' => array(),
                'default_sort' => '',
                'page_size' => 20,
            );
            $page_title = lang('mb_create_list');
        }
        $fields = db_rows(
            "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? AND is_visible = 1 ORDER BY sort_order, name_en",
            array($entity_slug)
        );
        include __DIR__ . '/views/list_form.php';
        break;

    case 'relationships':
        if (!$module_slug) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $module_slug, 'slug');
        if (!$module) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $page_title = lang('mb_relationships') . ' - ' . of_localized($module);
        $entities = db_rows(
            "SELECT * FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? AND is_active = 1 ORDER BY sort_order, name_en",
            array($module_slug)
        );
        $relationships = db_rows(
            "SELECT * FROM " . db_table('module_builder_relationships') . " WHERE source_entity LIKE ? OR target_entity LIKE ?",
            array($module_slug . '_%', $module_slug . '_%')
        );
        include __DIR__ . '/views/relationships.php';
        break;

    case 'relationship_create':
    case 'relationship_edit':
        if (!$module_slug) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $module_slug, 'slug');
        if (!$module) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entities = db_rows(
            "SELECT * FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? AND is_active = 1 ORDER BY sort_order, name_en",
            array($module_slug)
        );

        if ($action === 'relationship_edit') {
            $rel_id = input('rel_id');
            $relationship = db_find('module_builder_relationships', $rel_id);
            if (!$relationship) {
                flash('danger', lang('mb_relationship_not_found'));
                redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
            }
            $page_title = lang('mb_edit_relationship');
        } else {
            $relationship = array(
                'source_entity' => '',
                'target_entity' => '',
                'relationship_type' => 'one_to_many',
                'foreign_key' => '',
                'junction_table' => '',
                'delete_behavior' => 'cascade',
                'update_behavior' => 'cascade',
            );
            $page_title = lang('mb_create_relationship');
        }
        include __DIR__ . '/views/relationship_form.php';
        break;

    case 'workflow':
        if (!$entity_slug) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $entity = db_find('module_builder_entities', $entity_slug, 'slug');
        if (!$entity) {
            flash('danger', lang('mb_entity_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $entity['module_slug'], 'slug');
        $page_title = lang('mb_workflow') . ' - ' . of_localized($entity);

        // Existing workflow for this entity (same slug the designer saves with),
        // so the canvas shows the current steps instead of starting empty.
        $existing_workflow = null;
        $existing_definition = array();
        $wf_slug = substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower($entity['module_slug'] . '_' . $entity['slug'] . '_workflow')), 0, 60);
        $existing_workflow = db_row('SELECT * FROM ' . db_table('workflow_definitions') . ' WHERE slug = ? LIMIT 1', array($wf_slug));
        if ($existing_workflow) {
            $existing_version = db_row(
                'SELECT * FROM ' . db_table('workflow_versions') . ' WHERE workflow_id = ? ORDER BY version DESC LIMIT 1',
                array((int) $existing_workflow['id'])
            );
            if ($existing_version) {
                $decoded = json_decode((string) $existing_version['definition'], true);
                if (is_array($decoded)) {
                    $existing_definition = $decoded;
                }
            }
        }

        include __DIR__ . '/views/workflow.php';
        break;

    case 'preview':
        if (!$module_slug) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $module = db_find('module_builder_modules', $module_slug, 'slug');
        if (!$module) {
            flash('danger', lang('mb_module_not_found'));
            redirect(url('index.php?module=module_builder'));
        }
        $page_title = lang('mb_preview') . ' - ' . of_localized($module);
        include __DIR__ . '/views/preview.php';
        break;

    case 'save_module':
        include __DIR__ . '/actions/save_module.php';
        break;

    case 'save_entity':
        include __DIR__ . '/actions/save_entity.php';
        break;

    case 'save_field':
        include __DIR__ . '/actions/save_field.php';
        break;

    case 'save_form':
        include __DIR__ . '/actions/save_form.php';
        break;

    case 'save_list':
        include __DIR__ . '/actions/save_list.php';
        break;

    case 'save_relationship':
        include __DIR__ . '/actions/save_relationship.php';
        break;

    case 'save_workflow':
        include __DIR__ . '/actions/save_workflow.php';
        break;

    case 'generate':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            include __DIR__ . '/actions/generate.php';
        } else {
            if (!$module_slug) {
                flash('danger', lang('mb_module_not_found'));
                redirect(url('index.php?module=module_builder'));
            }
            $module = db_find('module_builder_modules', $module_slug, 'slug');
            if (!$module) {
                flash('danger', lang('mb_module_not_found'));
                redirect(url('index.php?module=module_builder'));
            }
            $page_title = lang('mb_generate') . ' - ' . of_localized($module);
            include __DIR__ . '/views/generate.php';
        }
        break;

    case 'delete_module':
        include __DIR__ . '/actions/delete_module.php';
        break;

    case 'publish':
        include __DIR__ . '/actions/publish.php';
        break;

    case 'delete_entity':
        include __DIR__ . '/actions/delete_entity.php';
        break;

    case 'delete_field':
        include __DIR__ . '/actions/delete_field.php';
        break;

    case 'delete_form':
        include __DIR__ . '/actions/delete_form.php';
        break;

    case 'delete_list':
        include __DIR__ . '/actions/delete_list.php';
        break;

    case 'delete_relationship':
        include __DIR__ . '/actions/delete_relationship.php';
        break;

    case 'api_module_data':
        include __DIR__ . '/actions/api_module_data.php';
        break;

    case 'api_preview':
        include __DIR__ . '/actions/api_preview.php';
        break;

    case 'download_zip':
        $file = basename(input('file', ''));
        if ($file !== '' && substr($file, -4) === '.zip' && file_exists(sys_get_temp_dir() . '/' . $file)) {
            // Drop buffered layout output: the body must be the raw zip.
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $file . '"');
            header('Content-Length: ' . filesize(sys_get_temp_dir() . '/' . $file));
            readfile(sys_get_temp_dir() . '/' . $file);
            exit;
        }
        flash('danger', 'File not found');
        redirect(url('index.php?module=module_builder'));
        break;

    default:
        redirect(url('index.php?module=module_builder'));
}