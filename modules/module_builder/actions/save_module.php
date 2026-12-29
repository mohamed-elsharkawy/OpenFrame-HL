<?php
/**
 * Module Builder - Save Module Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=module_builder'));
}

$slug = input('slug', '');
$name_en = input('name_en', '');
$name_ar = input('name_ar', '');
$description_en = input('description_en', '');
$description_ar = input('description_ar', '');
$icon = input('icon', 'bi-build-square');
$version = input('version', '1.0.0');
$author = input('author', 'OpenFrame');
$enabled = input('enabled', 0) ? 1 : 0;
$group_en = input('group_en', 'Development');
$group_ar = input('group_ar', 'التطوير');
$menu = input('menu', 0) ? 1 : 0;
$submenu = input('submenu', 0) ? 1 : 0;
$original_slug = input('original_slug', '');

if (!$slug || !$name_en) {
    flash('danger', lang('mb_name_en_required'));
    redirect(url('index.php?module=module_builder&action=create'));
}

if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
    flash('danger', lang('mb_invalid_slug'));
    redirect(url('index.php?module=module_builder&action=create'));
}

$db = db();

try {
    if ($original_slug && $original_slug !== $slug) {
        // Check if new slug exists
        $exists = db_row("SELECT id FROM " . db_table('module_builder_modules') . " WHERE slug = ?", array($slug));
        if ($exists) {
            flash('danger', lang('mb_slug_exists'));
            redirect(url('index.php?module=module_builder&action=edit&module_slug=' . $original_slug));
        }
        // Update
        db_exec(
            "UPDATE " . db_table('module_builder_modules') . " SET slug = ?, name_en = ?, name_ar = ?, description_en = ?, description_ar = ?, icon = ?, version = ?, author = ?, enabled = ?, group_en = ?, group_ar = ?, menu = ?, submenu = ? WHERE slug = ?",
            array($slug, $name_en, $name_ar, $description_en, $description_ar, $icon, $version, $author, $enabled, $group_en, $group_ar, $menu, $submenu, $original_slug)
        );
        flash('success', lang('mb_module_updated'));
    } else {
        // Check if slug exists
        $exists = db_row("SELECT id FROM " . db_table('module_builder_modules') . " WHERE slug = ?", array($slug));
        if ($exists) {
            flash('danger', lang('mb_slug_exists'));
            redirect(url('index.php?module=module_builder&action=create'));
        }
        // Insert
        db_insert('module_builder_modules', array(
            'slug' => $slug,
            'name_en' => $name_en,
            'name_ar' => $name_ar,
            'description_en' => $description_en,
            'description_ar' => $description_ar,
            'icon' => $icon,
            'version' => $version,
            'author' => $author,
            'enabled' => $enabled,
            'group_en' => $group_en,
            'group_ar' => $group_ar,
            'menu' => $menu,
            'submenu' => $submenu,
        ));
        flash('success', lang('mb_module_created'));
    }

    // Regenerate groups file
    if (function_exists('cron_generate_groups_file')) {
        cron_generate_groups_file(OPENFRAME_PATH);
    }

    redirect(url('index.php?module=module_builder&action=entities&module_slug=' . $slug));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
    redirect(url('index.php?module=module_builder&action=' . ($original_slug ? 'edit&module_slug=' . $original_slug : 'create')));
}