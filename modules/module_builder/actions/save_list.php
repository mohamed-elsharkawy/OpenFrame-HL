<?php
/**
 * Module Builder - Save List Configuration Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$list_id = input('list_id', '');
$name = input('name', '');
$description = input('description', '');
$visible_column_ids = json_decode(input('visible_column_ids', '[]'), true);
$column_order = json_decode(input('column_order', '[]'), true);
$default_sort = input('default_sort', '');
$page_size = (int)input('page_size', 20);

if (!$entity_slug || !$name) {
    flash('danger', lang('mb_required_fields_missing'));
    redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
}

$entity = db_find('module_builder_entities', $entity_slug, 'slug');
if (!$entity) {
    flash('danger', lang('mb_entity_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    if ($list_id) {
        // Update
        $list = db_find('module_builder_lists', $list_id);
        if (!$list || $list['entity_id'] !== $entity['id']) {
            flash('danger', lang('mb_list_not_found'));
            redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
        }
        db_exec(
            "UPDATE " . db_table('module_builder_lists') . " SET name = ?, description = ?, visible_column_ids = ?, column_order = ?, default_sort = ?, page_size = ? WHERE id = ?",
            array($name, $description, json_encode($visible_column_ids), json_encode($column_order), $default_sort, $page_size, $list_id)
        );
        flash('success', lang('mb_list_updated'));
    } else {
        // Insert
        db_insert('module_builder_lists', array(
            'entity_id' => $entity['id'],
            'name' => $name,
            'description' => $description,
            'visible_column_ids' => json_encode($visible_column_ids),
            'column_order' => json_encode($column_order),
            'default_sort' => $default_sort,
            'page_size' => $page_size,
        ));
        flash('success', lang('mb_list_created'));
    }

    redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($list_id ? 'list_edit&entity_slug=' . $entity_slug . '&list_id=' . $list_id : 'list_create&entity_slug=' . $entity_slug)));
}