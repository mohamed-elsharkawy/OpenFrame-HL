<?php
/**
 * Module Builder - API: Get Module Data
 */
require_framework();
require_login();

if (!of_user_can('module_builder.access')) {
    json_response(array('success' => false, 'message' => lang('err_permission_denied')));
    exit;
}

$module_slug = input('module_slug', '');

if (!$module_slug) {
    json_response(array('success' => false, 'message' => 'Module slug required'));
    exit;
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    json_response(array('success' => false, 'message' => lang('mb_module_not_found')));
    exit;
}

$entities = db_rows(
    "SELECT * FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? AND is_active = 1 ORDER BY sort_order, name_en",
    array($module_slug)
);

$fields = db_rows(
    "SELECT f.*, e.slug as entity_slug FROM " . db_table('module_builder_fields') . " f
     JOIN " . db_table('module_builder_entities') . " e ON e.slug = f.entity_slug
     WHERE e.module_slug = ? ORDER BY f.entity_slug, f.sort_order",
    array($module_slug)
);

$forms = db_rows(
    "SELECT f.*, e.slug as entity_slug FROM " . db_table('module_builder_forms') . " f
     JOIN " . db_table('module_builder_entities') . " e ON e.id = f.entity_id
     WHERE e.module_slug = ? ORDER BY f.entity_id, f.form_type",
    array($module_slug)
);

$lists = db_rows(
    "SELECT l.*, e.slug as entity_slug FROM " . db_table('module_builder_lists') . " l
     JOIN " . db_table('module_builder_entities') . " e ON e.id = l.entity_id
     WHERE e.module_slug = ?",
    array($module_slug)
);

$relationships = db_rows(
    "SELECT * FROM " . db_table('module_builder_relationships') . " WHERE source_entity LIKE ? OR target_entity LIKE ?",
    array($module_slug . '_%', $module_slug . '_%')
);

$entity_data = array();
foreach ($entities as $entity) {
    $entity_fields = array_filter($fields, function($f) use ($entity) { return $f['entity_slug'] === $entity['slug']; });
    $entity_forms = array_filter($forms, function($f) use ($entity) { return $f['entity_slug'] === $entity['slug']; });
    $entity_lists = array_filter($lists, function($l) use ($entity) { return $l['entity_slug'] === $entity['slug']; });
    
    $entity_data[] = array(
        'id' => $entity['id'],
        'slug' => $entity['slug'],
        'name_en' => $entity['name_en'],
        'name_ar' => $entity['name_ar'],
        'description_en' => $entity['description_en'],
        'description_ar' => $entity['description_ar'],
        'icon' => $entity['icon'],
        'color' => $entity['color'],
        'sort_order' => $entity['sort_order'],
        'is_active' => $entity['is_active'],
        'fields' => array_values($entity_fields),
        'forms' => array_values($entity_forms),
        'lists' => array_values($entity_lists),
    );
}

json_response(array(
    'success' => true,
    'module' => $module,
    'entities' => $entity_data,
    'fields' => $fields,
    'forms' => $forms,
    'lists' => $lists,
    'relationships' => $relationships,
));