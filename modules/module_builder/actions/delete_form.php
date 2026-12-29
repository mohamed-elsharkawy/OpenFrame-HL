<?php
/**
 * Module Builder - Delete Form Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$form_id = (int)input('form_id', 0);

if (!$entity_slug || !$form_id) {
    flash('danger', lang('mb_form_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    $form = db_find('module_builder_forms', $form_id);
    $entity = db_find('module_builder_entities', $entity_slug, 'slug');
    
    if (!$form || !$entity || $form['entity_id'] !== $entity['id']) {
        flash('danger', lang('mb_form_not_found'));
        redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
    }

    // Delete form fields
    db_exec("DELETE FROM " . db_table('module_builder_form_fields') . " WHERE form_id = ?", array($form_id));
    
    // Delete form
    db_exec("DELETE FROM " . db_table('module_builder_forms') . " WHERE id = ?", array($form_id));

    flash('success', lang('mb_form_deleted'));
    redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
}