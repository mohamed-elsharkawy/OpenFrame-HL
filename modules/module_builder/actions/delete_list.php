<?php
/**
 * Module Builder - Delete List Configuration Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$list_id = (int)input('list_id', 0);

if (!$entity_slug || !$list_id) {
    flash('danger', lang('mb_list_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    $list = db_find('module_builder_lists', $list_id);
    $entity = db_find('module_builder_entities', $entity_slug, 'slug');
    
    if (!$list || !$entity || $list['entity_id'] !== $entity['id']) {
        flash('danger', lang('mb_list_not_found'));
        redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
    }

    // Delete list
    db_exec("DELETE FROM " . db_table('module_builder_lists') . " WHERE id = ?", array($list_id));

    flash('success', lang('mb_list_deleted'));
    redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug));
}