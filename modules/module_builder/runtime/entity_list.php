<?php
/**
 * Module Builder - Runtime Entity List View
 * Used by generated modules in runtime mode
 */
require_framework();
require_login();

// These variables should be passed from the calling module
// $entity_slug, $entity_name_en, $entity_name_ar, $columns, $actions

$entity_name = is_rtl() ? $entity_name_ar : $entity_name_en;
$page_title = $entity_name;
$primary_key = $primary_key ?? 'id';
if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string) $primary_key)) {
    $primary_key = 'id';
}

// Honour the live "Visible in lists" setting: metadata can change after the
// module was generated, so filter the baked columns against the database.
if (!empty($entity_slug) && db_table_exists('module_builder_fields')) {
    $liveVisibility = array();
    foreach (db_rows('SELECT db_column, is_visible FROM ' . db_table('module_builder_fields') . ' WHERE entity_slug = ?', array($entity_slug)) as $meta) {
        $liveVisibility[$meta['db_column']] = (int) $meta['is_visible'];
    }
    foreach (array_keys($columns) as $columnKey) {
        if (isset($liveVisibility[$columnKey]) && !$liveVisibility[$columnKey]) {
            unset($columns[$columnKey]);
        }
    }
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($entity_name) ?></h1>
    <div class="d-flex gap-2">
        <?php if (isset($actions['import'])): ?>
            <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=import') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-upload me-1"></i> <?= lang('import.title', 'Import') ?>
            </a>
        <?php endif; ?>
        <?php if (isset($actions['export'])): ?>
            <div class="btn-group">
                <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1"></i> <?= lang('export.title', 'Export') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (array('csv' => 'CSV', 'xlsx' => 'XLSX', 'docx' => 'DOCX', 'pdf' => 'PDF') as $fmt => $fmtLabel): ?>
                        <li>
                            <a class="dropdown-item" href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=export&format=' . $fmt) ?>">
                                <i class="bi bi-file-earmark-arrow-down me-1"></i> <?= $fmtLabel ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (isset($actions['create'])): ?>
            <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=create') ?>" class="btn btn-primary">
                <i class="bi bi-plus me-1"></i> <?= lang('common.create') ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th><?= lang('common.actions') ?></th>
                        <?php foreach ($columns as $col_key => $col): ?>
                            <th><?= e(of_localized($col['label'], 'en', 'ar')) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $table = db_table($entity_slug);
                    $records = db_rows('SELECT * FROM ' . $table . ' ORDER BY ' . db_ident($primary_key) . ' DESC LIMIT 100');
                    
                    if (empty($records)): ?>
                        <tr>
                            <td colspan="<?= count($columns) + 1 ?>" class="text-center text-muted py-4">
                                <?= lang('common.no_records', 'No records found.') ?>
                            </td>
                        </tr>
                    <?php else:
                        foreach ($records as $record): ?>
                            <tr>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if (isset($actions['view'])): ?>
                                        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=view&id=' . $record[$primary_key]) ?>" 
                                           class="btn btn-outline-info" title="<?= lang('common.view') ?>">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (isset($actions['edit'])): ?>
                                        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=edit&id=' . $record[$primary_key]) ?>" 
                                           class="btn btn-outline-primary" title="<?= lang('common.edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (isset($actions['delete'])): ?>
                                        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=delete&id=' . $record[$primary_key]) ?>" 
                                           class="btn btn-outline-danger" title="<?= lang('common.delete') ?>"
                                           onclick="return confirm('<?= lang('confirm_delete') ?>')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php foreach ($columns as $col_key => $col): ?>
                                    <td>
                                        <?php
                                        $value = $record[$col_key] ?? '';
                                        $type = $col['type'] ?? 'text';
                                        
                                        switch ($type) {
                                            case 'boolean':
                                                echo $value ? '<span class="badge bg-success">' . lang('enabled') . '</span>' : '<span class="badge bg-secondary">' . lang('disabled') . '</span>';
                                                break;
                                            case 'date':
                                                echo $value ? date('Y-m-d', strtotime($value)) : '-';
                                                break;
                                            case 'datetime':
                                                echo $value ? date('Y-m-d H:i', strtotime($value)) : '-';
                                                break;
                                            case 'number':
                                                echo is_numeric($value) ? number_format($value) : $value;
                                                break;
                                            case 'badge':
                                                echo '<span class="badge bg-secondary">' . e($value) . '</span>';
                                                break;
                                            case 'relation':
                                                // Try to get related record name
                                                echo $value ? '#' . $value : '-';
                                                break;
                                            default:
                                                echo e(substr($value, 0, 100)) . (strlen($value) > 100 ? '...' : '');
                                        }
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

