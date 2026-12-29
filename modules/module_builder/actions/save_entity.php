<?php
/**
 * Module Builder - Save Entity Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$module_slug = input('module_slug', '');
$slug = input('slug', '');
$name_en = input('name_en', '');
$name_ar = input('name_ar', '');
$description_en = input('description_en', '');
$description_ar = input('description_ar', '');
$icon = input('icon', 'bi-box');
$color = input('color', '#6c757d');
$sort_order = (int)input('sort_order', 0);
$is_active = input('is_active', 0) ? 1 : 0;
$original_slug = input('original_slug', '');

if (!$module_slug || !$slug || !$name_en) {
    flash('danger', lang('mb_required_fields_missing'));
    redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug));
}

if (!preg_match('/^[a-z0-9_]+$/', $slug)) {
    flash('danger', lang('mb_invalid_entity_slug'));
    redirect(url('index.php?module=module_builder&action=entity_create&module_slug=' . $module_slug));
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    flash('danger', lang('mb_module_not_found'));
    redirect(url('index.php?module=module_builder'));
}

try {
    if ($original_slug && $original_slug !== $slug) {
        $exists = db_row("SELECT id FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? AND slug = ?", array($module_slug, $slug));
        if ($exists) {
            flash('danger', lang('mb_entity_slug_exists'));
            redirect(url('index.php?module=module_builder&action=entity_edit&module_slug=' . $module_slug . '&entity_slug=' . $original_slug));
        }
        db_exec(
            "UPDATE " . db_table('module_builder_entities') . " SET slug = ?, name_en = ?, name_ar = ?, description_en = ?, description_ar = ?, icon = ?, color = ?, sort_order = ?, is_active = ? WHERE module_slug = ? AND slug = ?",
            array($slug, $name_en, $name_ar, $description_en, $description_ar, $icon, $color, $sort_order, $is_active, $module_slug, $original_slug)
        );
        flash('success', lang('mb_entity_updated'));
    } else {
        $exists = db_row("SELECT id FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? AND slug = ?", array($module_slug, $slug));
        if ($exists) {
            flash('danger', lang('mb_entity_slug_exists'));
            redirect(url('index.php?module=module_builder&action=entity_create&module_slug=' . $module_slug));
        }
        db_insert('module_builder_entities', array(
            'module_slug' => $module_slug,
            'slug' => $slug,
            'name_en' => $name_en,
            'name_ar' => $name_ar,
            'description_en' => $description_en,
            'description_ar' => $description_ar,
            'icon' => $icon,
            'color' => $color,
            'sort_order' => $sort_order,
            'is_active' => $is_active,
        ));
        flash('success', lang('mb_entity_created'));
    }

    redirect(url('index.php?module=module_builder&action=fields&entity_slug=' . $slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($original_slug ? 'entity_edit&module_slug=' . $module_slug . '&entity_slug=' . $original_slug : 'entity_create&module_slug=' . $module_slug)));
}