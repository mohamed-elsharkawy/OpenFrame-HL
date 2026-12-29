<?php
/**
 * Module Builder - Publish Module Action
 *
 * Makes a built module live:
 *   1. generates the native PHP files into /modules/<slug>
 *   2. enables the module (builder row, info.php and opf_modules)
 *   3. regenerates includes/groups.php so the menu shows it
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$module_slug = input('module_slug', '');

if (!$module_slug) {
    flash('danger', lang('mb_module_not_found'));
    redirect(url('index.php?module=module_builder'));
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    flash('danger', lang('mb_module_not_found'));
    redirect(url('index.php?module=module_builder'));
}

// Activation rule: every active entity needs a defined + published workflow.
require_once __DIR__ . '/includes/activation.php';
$readiness = mb_module_workflow_readiness($module_slug);
if (!$readiness['ready']) {
    $names = array();
    foreach ($readiness['missing'] as $entity) {
        $names[] = of_localized($entity) . ($entity['defined'] ? ' (draft)' : '');
    }
    flash('danger', lang('mb_publish_requires_workflow')
        . ' ' . lang('mb_publish_missing_entities', 'Entities without a published workflow: {list}', array('{list}' => implode(', ', $names))));
    redirect(url('index.php?module=module_builder&action=generate&module_slug=' . $module_slug));
}

try {
    // Load module data (same shape as the generate action).
    $entities_data = db_find_all('module_builder_entities', array('module_slug' => $module_slug));
    if (!$entities_data) {
        flash('danger', lang('mb_no_entities_desc'));
        redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
    }

    $fields_data        = db_find_all('module_builder_fields', array());
    $forms_data         = db_find_all('module_builder_forms', array());
    $lists_data         = db_find_all('module_builder_lists', array());
    $relationships_data = db_find_all('module_builder_relationships', array());

    $entity_fields = array();
    foreach ($fields_data as $field) {
        $entity_fields[$field['entity_slug']][] = $field;
    }

    $entity_forms = array();
    foreach ($forms_data as $form) {
        $entity = db_find('module_builder_entities', $form['entity_id']);
        if ($entity) {
            $entity_forms[$entity['slug']][] = $form;
        }
    }

    $entity_lists = array();
    foreach ($lists_data as $list) {
        $entity = db_find('module_builder_entities', $list['entity_id']);
        if ($entity) {
            $entity_lists[$entity['slug']][] = $list;
        }
    }

    // Publish implies enabled: update the builder row first so info.php is
    // generated with 'enabled' => true.
    db_update('module_builder_modules', array('enabled' => 1), 'slug = ?', array($module_slug));
    $module['enabled'] = 1;

    require_once OPENFRAME_PATH . '/modules/module_builder/includes/CodeGenerator.php';
    $generator = new CodeGenerator($module, $entities_data, $entity_fields, $entity_forms, $entity_lists, $relationships_data);
    $files = $generator->generate(true, true, true);

    $module_path = OPENFRAME_PATH . '/modules/' . $module_slug;
    foreach ($files as $filename => $content) {
        $filepath = $module_path . '/' . $filename;
        $dir = dirname($filepath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($filepath, $content);
    }

    // Register in opf_modules (menu overrides) and make sure it is enabled.
    if (db_table_exists('modules')) {
        sync_modules_to_db();
        db_update('modules', array('enabled' => 1), 'slug = ?', array($module_slug));
    }

    // Refresh the menu groups so the new module (and group) show up.
    require_once OPENFRAME_PATH . '/cron.php';
    cron_generate_groups_file(OPENFRAME_PATH);

    flash('success', lang('mb_module_published', 'Module published successfully. It is now available in the menus.'));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=module_builder'));
