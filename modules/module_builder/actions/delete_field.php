<?php
/**
 * Module Builder - Delete Field Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$field_id = (int)input('field_id', 0);

if (!$entity_slug || !$field_id) {
    flash('danger', lang('mb_field_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    $field = db_find('module_builder_fields', $field_id);
    if (!$field || $field['entity_slug'] !== $entity_slug) {
        flash('danger', lang('mb_field_not_found'));
        redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
    }

    // Check if field is used in forms (form fields store the field slug)
    $form_fields = db_find_all('module_builder_form_fields', array('field_slug' => $field['slug']));
    if ($form_fields) {
        flash('danger', lang('mb_field_used_in_forms'));
        redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
    }

    // Check if field is used in lists (lists store database column names)
    $lists = db_find_all('module_builder_lists', array());
    foreach ($lists as $list) {
        $cols = json_decode($list['visible_column_ids'], true);
        if (is_array($cols) && in_array($field['db_column'], $cols)) {
            flash('danger', lang('mb_field_used_in_lists'));
            redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
        }
    }

    // Delete field
    db_exec("DELETE FROM " . db_table('module_builder_fields') . " WHERE id = ?", array($field_id));

    flash('success', lang('mb_field_deleted'));
    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
}