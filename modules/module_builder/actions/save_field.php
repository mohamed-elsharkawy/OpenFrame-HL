<?php
/**
 * Module Builder - Save Field Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$entity_slug = input('entity_slug', '');
$field_id = input('field_id', '');
$slug = input('slug', '');
$original_slug = input('original_slug', '');
$name_en = input('name_en', '');
$name_ar = input('name_ar', '');
$field_type = input('field_type', 'text');
$db_column = input('db_column', '');
$required = input('required', 0) ? 1 : 0;
$default_value = input('default_value', '');
$validation = input('validation', '');
$options_json = input('options_json', '');
$is_visible = input('is_visible', 0) ? 1 : 0;
$show_in_form = input('show_in_form', 0) ? 1 : 0;
$is_searchable = input('is_searchable', 0) ? 1 : 0;
$is_filterable = input('is_filterable', 0) ? 1 : 0;
$sort_order = (int)input('sort_order', 0);
$help_text_en = input('help_text_en', '');
$help_text_ar = input('help_text_ar', '');
$placeholder_en = input('placeholder_en', '');
$placeholder_ar = input('placeholder_ar', '');
$min_value = input('min_value', '');
$max_value = input('max_value', '');
$decimal_places = (int)input('decimal_places', 2);
$date_format = input('date_format', 'Y-m-d');
$relation_entity = input('relation_entity', '');
$relation_field = input('relation_field', '');
$formula_expression = input('formula_expression', '');
$depends_on = input('depends_on', '');
$show_conditions = input('show_conditions', '');

if (!$entity_slug || !$slug || !$name_en || !$db_column) {
    flash('danger', lang('mb_required_fields_missing'));
    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
}

if (!preg_match('/^[a-z0-9_]+$/', $slug) || !preg_match('/^[a-z0-9_]+$/', $db_column)) {
    flash('danger', lang('mb_invalid_slug'));
    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
}

$entity = db_find('module_builder_entities', $entity_slug, 'slug');
if (!$entity) {
    flash('danger', lang('mb_entity_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    $data = array(
        'entity_slug' => $entity_slug,
        'slug' => $slug,
        'name_en' => $name_en,
        'name_ar' => $name_ar,
        'field_type' => $field_type,
        'db_column' => $db_column,
        'required' => $required,
        'default_value' => $default_value,
        'validation' => $validation,
        'options_json' => $options_json,
        'is_visible' => $is_visible,
        'show_in_form' => $show_in_form,
        'is_searchable' => $is_searchable,
        'is_filterable' => $is_filterable,
        'sort_order' => $sort_order,
        'help_text_en' => $help_text_en,
        'help_text_ar' => $help_text_ar,
        'placeholder_en' => $placeholder_en,
        'placeholder_ar' => $placeholder_ar,
        'min_value' => $min_value ?: null,
        'max_value' => $max_value ?: null,
        'decimal_places' => $decimal_places,
        'date_format' => $date_format,
        'relation_entity' => $relation_entity,
        'relation_field' => $relation_field,
        'formula_expression' => $formula_expression,
        'depends_on' => $depends_on,
        'show_conditions' => $show_conditions,
    );

    if ($field_id) {
        // Update
        $field = db_find('module_builder_fields', $field_id);
        if (!$field || $field['entity_slug'] !== $entity_slug) {
            flash('danger', lang('mb_field_not_found'));
            redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
        }
        
        // Check if slug changed and new slug exists
        if ($original_slug && $original_slug !== $slug) {
            $exists = db_row("SELECT id FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? AND slug = ?", array($entity_slug, $slug));
            if ($exists) {
                flash('danger', lang('mb_field_slug_exists'));
                redirect(url('index.php?module=module_builder&action=field_edit&entity_slug=' . $entity_slug . '&field_id=' . $field_id));
            }
        }
        
        // Remove id from data
        unset($data['entity_slug']); // Don't update entity_slug
        db_exec(
            "UPDATE " . db_table('module_builder_fields') . " SET
                slug = ?, name_en = ?, name_ar = ?, field_type = ?, db_column = ?, required = ?,
                default_value = ?, validation = ?, options_json = ?, is_visible = ?, show_in_form = ?, is_searchable = ?,
                is_filterable = ?, sort_order = ?, help_text_en = ?, help_text_ar = ?,
                placeholder_en = ?, placeholder_ar = ?, min_value = ?, max_value = ?,
                decimal_places = ?, date_format = ?, relation_entity = ?, relation_field = ?,
                formula_expression = ?, depends_on = ?, show_conditions = ?
            WHERE id = ?",
            array(
                $data['slug'], $data['name_en'], $data['name_ar'], $data['field_type'], $data['db_column'],
                $data['required'], $data['default_value'], $data['validation'], $data['options_json'],
                $data['is_visible'], $data['show_in_form'], $data['is_searchable'], $data['is_filterable'], $data['sort_order'],
                $data['help_text_en'], $data['help_text_ar'], $data['placeholder_en'], $data['placeholder_ar'],
                $data['min_value'], $data['max_value'], $data['decimal_places'], $data['date_format'],
                $data['relation_entity'], $data['relation_field'], $data['formula_expression'],
                $data['depends_on'], $data['show_conditions'], $field_id
            )
        );
        flash('success', lang('mb_field_updated'));
    } else {
        // Insert
        $exists = db_row("SELECT id FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? AND slug = ?", array($entity_slug, $slug));
        if ($exists) {
            flash('danger', lang('mb_field_slug_exists'));
            redirect(url('index.php?module=module_builder&action=field_create&entity_slug=' . $entity_slug));
        }
        db_insert('module_builder_fields', $data);
        flash('success', lang('mb_field_created'));
    }

    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($field_id ? 'field_edit&entity_slug=' . $entity_slug . '&field_id=' . $field_id : 'field_create&entity_slug=' . $entity_slug)));
}