<?php
/**
 * Module Builder - Save Form Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$form_id = input('form_id', '');
$name = input('name', '');
$description = input('description', '');
$form_type = input('form_type', 'create');
$form_fields_json = input('form_fields_json', '[]');

if (!$entity_slug || !$name) {
    flash('danger', lang('mb_required_fields_missing'));
    redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
}

$entity = db_find('module_builder_entities', $entity_slug, 'slug');
if (!$entity) {
    flash('danger', lang('mb_entity_not_found'));
    redirect(url('index.php?module=module_builder'));
}

$form_fields = json_decode($form_fields_json, true);
if (!is_array($form_fields)) {
    $form_fields = array();
}

try {
    if ($form_id) {
        // Update
        $form = db_find('module_builder_forms', $form_id);
        if (!$form || $form['entity_id'] !== $entity['id']) {
            flash('danger', lang('mb_form_not_found'));
            redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
        }
        db_exec(
            "UPDATE " . db_table('module_builder_forms') . " SET name = ?, description = ?, form_type = ? WHERE id = ?",
            array($name, $description, $form_type, $form_id)
        );
        // Delete existing form fields
        db_exec("DELETE FROM " . db_table('module_builder_form_fields') . " WHERE form_id = ?", array($form_id));
        flash('success', lang('mb_form_updated'));
    } else {
        // Insert
        $form_id = db_insert('module_builder_forms', array(
            'entity_id' => $entity['id'],
            'form_type' => $form_type,
            'name' => $name,
            'description' => $description,
        ));
        flash('success', lang('mb_form_created'));
    }

    // Insert form fields
    foreach ($form_fields as $index => $ff) {
        db_insert('module_builder_form_fields', array(
            'form_id' => $form_id,
            'field_slug' => $ff['field_slug'],
            'sort_order' => $ff['sort_order'] ?? $index,
        ));
    }

    redirect(url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($form_id ? 'form_edit&entity_slug=' . $entity_slug . '&form_id=' . $form_id : 'form_create&entity_slug=' . $entity_slug)));
}