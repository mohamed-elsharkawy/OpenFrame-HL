<?php
/**
 * Module Builder - Code Generation Action
 */
require_framework();
require_login();
csrf_check();

if (!of_user_can('module_builder.access')) {
    json_response(array('success' => false, 'message' => lang('err_permission_denied')));
    exit;
}

$module_slug = input('module_slug', '');
$mode = input('mode', 'runtime');
// entities[] is an array: input() only returns scalars.
$entities = isset($_POST['entities']) && is_array($_POST['entities'])
    ? array_values(array_filter($_POST['entities'], 'is_string'))
    : array();
$output_zip = input('output_zip', 1) ? true : false;
$output_folder = input('output_folder', 0) ? true : false;
$include_migrations = input('include_migrations', 1) ? true : false;
$include_lang = input('include_lang', 1) ? true : false;
$include_workflows = input('include_workflows', 0) ? true : false;
$preview = input('preview', 0) ? true : false;

if (!$module_slug) {
    json_response(array('success' => false, 'message' => 'Module slug required'));
    exit;
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    json_response(array('success' => false, 'message' => lang('mb_module_not_found')));
    exit;
}

// Load module data
$entities_data = db_find_all('module_builder_entities', array('module_slug' => $module_slug));
$fields_data = db_find_all('module_builder_fields', array());
$forms_data = db_find_all('module_builder_forms', array());
$lists_data = db_find_all('module_builder_lists', array());
$relationships_data = db_find_all('module_builder_relationships', array());

// Filter by selected entities
if (!empty($entities)) {
    $entities_data = array_filter($entities_data, function($e) use ($entities) {
        return in_array($e['slug'], $entities);
    });
    $entity_slugs = array_column($entities_data, 'slug');
    $fields_data = array_filter($fields_data, function($f) use ($entity_slugs) {
        return in_array($f['entity_slug'], $entity_slugs);
    });
    $forms_data = array_filter($forms_data, function($f) use ($entity_slugs) {
        $entity = db_find('module_builder_entities', $f['entity_id']);
        return $entity && in_array($entity['slug'], $entity_slugs);
    });
    $lists_data = array_filter($lists_data, function($l) use ($entity_slugs) {
        $entity = db_find('module_builder_entities', $l['entity_id']);
        return $entity && in_array($entity['slug'], $entity_slugs);
    });
    $relationships_data = array_filter($relationships_data, function($r) use ($entity_slugs) {
        return in_array($r['source_entity'], $entity_slugs) || in_array($r['target_entity'], $entity_slugs);
    });
}

// Organize data by entity
$entity_fields = array();
foreach ($fields_data as $field) {
    $entity_fields[$field['entity_slug']][] = $field;
}

$entity_forms = array();
foreach ($forms_data as $form) {
    $entity = db_find('module_builder_entities', $form['entity_id']);
    if ($entity) {
        $entity_forms[$entity['slug']][] = $form;
    }
}

$entity_lists = array();
foreach ($lists_data as $list) {
    $entity = db_find('module_builder_entities', $list['entity_id']);
    if ($entity) {
        $entity_lists[$entity['slug']][] = $list;
    }
}

try {
    if ($mode === 'runtime') {
        // Runtime mode - save metadata to database for runtime use
        $metadata = array(
            'module' => $module,
            'entities' => $entities_data,
            'fields' => $entity_fields,
            'forms' => $entity_forms,
            'lists' => $entity_lists,
            'relationships' => $relationships_data,
            'generated_at' => date('c'),
        );
        
        // Save to module_builder_generated table
        $existing = db_row("SELECT id FROM " . db_table('module_builder_generated') . " WHERE module_slug = ?", array($module_slug));
        if ($existing) {
            db_exec("UPDATE " . db_table('module_builder_generated') . " SET metadata = ?, generated_at = ? WHERE module_slug = ?", 
                array(json_encode($metadata, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), $module_slug));
        } else {
            db_insert('module_builder_generated', array(
                'module_slug' => $module_slug,
                'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE),
                'mode' => 'runtime',
                'generated_at' => date('Y-m-d H:i:s'),
            ));
        }
        
        if ($preview) {
            json_response(array('success' => true, 'files' => array(), 'message' => lang('mb_runtime_saved')));
        } else {
            json_response(array('success' => true, 'message' => lang('mb_runtime_saved')));
        }
    } else {
        // Code generation mode - generate PHP files
        require_once OPENFRAME_PATH . '/modules/module_builder/includes/CodeGenerator.php';
        $generator = new CodeGenerator($module, $entities_data, $entity_fields, $entity_forms, $entity_lists, $relationships_data);
        $files = $generator->generate($include_migrations, $include_lang, $include_workflows);
        
        if ($preview) {
            json_response(array('success' => true, 'files' => $files));
        } else {
            if ($output_zip) {
                // Create zip download (native ZipArchive, no helper needed)
                $zip_name = $module_slug . '_' . date('Ymd_His') . '.zip';
                $zip_path = sys_get_temp_dir() . '/' . $zip_name;
                
                $zip = new ZipArchive();
                if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
                    foreach ($files as $filename => $content) {
                        $zip->addFromString($filename, $content);
                    }
                    $zip->close();
                }
                
                json_response(array('success' => true, 'message' => lang('mb_generation_success'), 'download_url' => url('index.php?module=module_builder&action=download_zip&file=' . $zip_name)));
            } else {
                // Write to module folder
                $module_path = OPENFRAME_PATH . '/modules/' . $module_slug;
                if (!is_dir($module_path)) {
                    mkdir($module_path, 0755, true);
                }
                foreach ($files as $filename => $content) {
                    $filepath = $module_path . '/' . $filename;
                    $dir = dirname($filepath);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    file_put_contents($filepath, $content);
                }
                
                // Regenerate groups
                if (function_exists('cron_generate_groups_file')) {
                    cron_generate_groups_file(OPENFRAME_PATH);
                }
                
                json_response(array('success' => true, 'message' => lang('mb_generation_success')));
            }
        }
    }
} catch (Exception $e) {
    json_response(array('success' => false, 'message' => $e->getMessage()));
}