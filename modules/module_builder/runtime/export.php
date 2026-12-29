<?php
/**
 * Module Builder - Runtime Data Export
 *
 * Downloads the records of an entity as CSV, XLSX, DOCX or PDF.
 * Variables passed from the calling module:
 * $entity_slug, $entity_name_en, $entity_name_ar, $columns, $primary_key
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/export.php';

$entity_slug = $entity_slug ?? '';
$primary_key = $primary_key ?? 'id';
$columns = $columns ?? array();

if ($entity_slug === '') {
    abort(404);
}

$format = strtolower(input('format', 'csv'));
if (!in_array($format, of_export_formats(), true)) {
    $format = 'csv';
}

// Human labels in the current interface language.
$lang = html_lang();
$exportColumns = array();
foreach ($columns as $column => $meta) {
    $label = $meta['label'] ?? array();
    if (is_array($label)) {
        $exportColumns[$column] = $label[$lang] ?? ($label['en'] ?? $column);
    } else {
        $exportColumns[$column] = $label !== '' ? $label : $column;
    }
}

$rows = db_rows(
    'SELECT * FROM ' . db_table($entity_slug) . ' ORDER BY ' . db_ident($primary_key) . ' DESC LIMIT 50000'
);

$entityName = is_rtl() ? ($entity_name_ar ?? $entity_slug) : ($entity_name_en ?? $entity_slug);

of_export_send($format, $entity_slug . '_' . date('Ymd_His'), $exportColumns, $rows, $entityName);
