<?php
/**
 * Module Builder - Delete Relationship Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$module_slug = input('module_slug', '');
$rel_id = (int)input('rel_id', 0);

if (!$module_slug || !$rel_id) {
    flash('danger', lang('mb_relationship_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    $rel = db_find('module_builder_relationships', $rel_id);
    
    if (!$rel) {
        flash('danger', lang('mb_relationship_not_found'));
        redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
    }

    // Delete relationship
    db_exec("DELETE FROM " . db_table('module_builder_relationships') . " WHERE id = ?", array($rel_id));

    flash('success', lang('mb_relationship_deleted'));
    redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
}