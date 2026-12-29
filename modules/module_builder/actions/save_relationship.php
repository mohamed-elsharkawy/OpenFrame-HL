<?php
/**
 * Module Builder - Save Relationship Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$module_slug = input('module_slug', '');
$rel_id = input('rel_id', '');
$source_entity = input('source_entity', '');
$target_entity = input('target_entity', '');
$relationship_type = input('relationship_type', 'one_to_many');
$foreign_key = input('foreign_key', '');
$junction_table = input('junction_table', '');
$delete_behavior = input('delete_behavior', 'cascade');
$update_behavior = input('update_behavior', 'cascade');

if (!$module_slug || !$source_entity || !$target_entity || !$relationship_type) {
    flash('danger', lang('mb_required_fields_missing'));
    redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
}

if ($source_entity === $target_entity && $relationship_type !== 'one_to_one') {
    flash('danger', lang('mb_self_relationship_invalid'));
    redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    flash('danger', lang('mb_module_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    if ($rel_id) {
        // Update
        $rel = db_find('module_builder_relationships', $rel_id);
        if (!$rel) {
            flash('danger', lang('mb_relationship_not_found'));
            redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
        }
        db_exec(
            "UPDATE " . db_table('module_builder_relationships') . " SET source_entity = ?, target_entity = ?, relationship_type = ?, foreign_key = ?, junction_table = ?, delete_behavior = ?, update_behavior = ? WHERE id = ?",
            array($source_entity, $target_entity, $relationship_type, $foreign_key, $junction_table, $delete_behavior, $update_behavior, $rel_id)
        );
        flash('success', lang('mb_relationship_updated'));
    } else {
        // Check if relationship already exists
        $exists = db_row("SELECT id FROM " . db_table('module_builder_relationships') . " WHERE source_entity = ? AND target_entity = ?", array($source_entity, $target_entity));
        if ($exists) {
            flash('danger', lang('mb_relationship_exists'));
            redirect(url('index.php?module=module_builder&action=relationship_create&module_slug=' . $module_slug));
        }
        db_insert('module_builder_relationships', array(
            'source_entity' => $source_entity,
            'target_entity' => $target_entity,
            'relationship_type' => $relationship_type,
            'foreign_key' => $foreign_key,
            'junction_table' => $junction_table,
            'delete_behavior' => $delete_behavior,
            'update_behavior' => $update_behavior,
        ));
        flash('success', lang('mb_relationship_created'));
    }

    redirect(url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($rel_id ? 'relationship_edit&module_slug=' . $module_slug . '&rel_id=' . $rel_id : 'relationship_create&module_slug=' . $module_slug)));
}