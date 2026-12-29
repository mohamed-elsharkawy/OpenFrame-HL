<?php
/**
 * Module Builder - Delete Entity Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$module_slug = input('module_slug', '');
$entity_slug = input('entity_slug', '');

if (!$module_slug || !$entity_slug) {
    flash('danger', lang('mb_entity_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    // Check if entity has relationships
    $relationships = db_find_all('module_builder_relationships', array());
    $has_relations = false;
    foreach ($relationships as $rel) {
        if ($rel['source_entity'] === $entity_slug || $rel['target_entity'] === $entity_slug) {
            $has_relations = true;
            break;
        }
    }
    
    if ($has_relations) {
        flash('danger', lang('mb_entity_has_relationships'));
        redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
    }

    // Delete fields first
    db_exec("DELETE FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ?", array($entity_slug));
    
    // Delete forms
    $forms = db_find_all('module_builder_forms', array());
    foreach ($forms as $form) {
        $entity = db_find('module_builder_entities', $form['entity_id']);
        if ($entity && $entity['slug'] === $entity_slug) {
            db_exec("DELETE FROM " . db_table('module_builder_form_fields') . " WHERE form_id = ?", array($form['id']));
            db_exec("DELETE FROM " . db_table('module_builder_forms') . " WHERE id = ?", array($form['id']));
        }
    }
    
    // Delete lists
    $lists = db_find_all('module_builder_lists', array());
    foreach ($lists as $list) {
        $entity = db_find('module_builder_entities', $list['entity_id']);
        if ($entity && $entity['slug'] === $entity_slug) {
            db_exec("DELETE FROM " . db_table('module_builder_lists') . " WHERE id = ?", array($list['id']));
        }
    }
    
    // Delete entity
    db_exec("DELETE FROM " . db_table('module_builder_entities') . " WHERE slug = ? AND module_slug = ?", array($entity_slug, $module_slug));

    flash('success', lang('mb_entity_deleted'));
    redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
}