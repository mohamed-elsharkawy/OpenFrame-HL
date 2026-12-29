<?php
/**
 * Module Builder - Runtime Entity View
 * Used by generated modules in runtime mode
 */
require_framework();
require_login();

// Variables passed from calling module:
// $entity_slug, $entity_name_en, $entity_name_ar, $fields, $record

$entity_name = is_rtl() ? $entity_name_ar : $entity_name_en;
$page_title = $entity_name . ' - ' . lang('mb_view');
$primary_key = $primary_key ?? 'id';

// Honour the live "Visible in lists" setting (metadata can change after generation).
if (!empty($entity_slug) && db_table_exists('module_builder_fields')) {
    $liveVisibility = array();
    foreach (db_rows('SELECT db_column, is_visible FROM ' . db_table('module_builder_fields') . ' WHERE entity_slug = ?', array($entity_slug)) as $meta) {
        $liveVisibility[$meta['db_column']] = (int) $meta['is_visible'];
    }
    $fields = array_values(array_filter($fields, function ($field) use ($liveVisibility) {
        return !isset($liveVisibility[$field['db_column']]) || $liveVisibility[$field['db_column']];
    }));
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($entity_name) ?></h1>
    <div class="btn-group">
        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=edit&id=' . $record[$primary_key]) ?>" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-1"></i> <?= lang('common.edit') ?>
        </a>
        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=delete&id=' . $record[$primary_key]) ?>" class="btn btn-outline-danger" onclick="return confirm('<?= lang('confirm_delete') ?>')">
            <i class="bi bi-trash me-1"></i> <?= lang('common.delete') ?>
        </a>
        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=list') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> <?= lang('common.back') ?? 'Back' ?>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <dl class="row">
            <?php foreach ($fields as $field): 
                $label = of_localized($field);
                $value = $record[$field['db_column']] ?? '';
                $type = $field['field_type'];
            ?>
            <dt class="col-sm-3"><?= e($label) ?></dt>
            <dd class="col-sm-9">
                <?php
                switch ($type) {
                    case 'boolean':
                    case 'checkbox':
                    case 'toggle':
                        echo $value ? '<span class="badge bg-success">' . lang('enabled') . '</span>' : '<span class="badge bg-secondary">' . lang('disabled') . '</span>';
                        break;
                    case 'date':
                        echo $value ? date('Y-m-d', strtotime($value)) : '-';
                        break;
                    case 'datetime':
                        echo $value ? date('Y-m-d H:i', strtotime($value)) : '-';
                        break;
                    case 'number':
                    case 'integer':
                    case 'auto_increment':
                        echo is_numeric($value) ? number_format($value) : '-';
                        break;
                    case 'decimal':
                    case 'currency':
                        echo is_numeric($value) ? number_format($value, $field['decimal_places'] ?? 2) : '-';
                        break;
                    case 'relation':
                        echo $value ? '#' . $value : '-';
                        break;
                    case 'textarea':
                    case 'richtext':
                        echo $value ? nl2br(e($value)) : '-';
                        break;
                    default:
                        echo $value ? e($value) : '-';
                }
                ?>
            </dd>
            <?php endforeach; ?>
        </dl>
    </div>
</div>

