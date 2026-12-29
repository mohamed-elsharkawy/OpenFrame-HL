<?php
/**
 * Module Builder - List Configuration Form (Visual Designer)
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_list');
$list = $list ?? array();
$entity = $entity ?? array();
$module = $module ?? array();
$fields = $fields ?? array();
$entity_slug = $entity['slug'] ?? '';

$visible_columns = $list['visible_column_ids'] ?? array();
if (is_string($visible_columns)) {
    $visible_columns = json_decode($visible_columns, true) ?: array();
}
$column_order = $list['column_order'] ?? array();
if (is_string($column_order)) {
    $column_order = json_decode($column_order, true) ?: array();
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= e($page_title) ?></li>
    </ol>
</nav>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_list') ?>" class="needs-validation" novalidate id="listForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="entity_slug" value="<?= e($entity_slug) ?>">
    <input type="hidden" name="list_id" value="<?= e($list['id'] ?? '') ?>">
    <input type="hidden" name="visible_column_ids" id="visible_column_ids" value='<?= e(json_encode($visible_columns)) ?>'>
    <input type="hidden" name="column_order" id="column_order" value='<?= e(json_encode($column_order)) ?>'>

    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_list_settings') ?></h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_name') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?= e($list['name']) ?>" required>
                        <div class="invalid-feedback"><?= lang('mb_name_required') ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_description') ?></label>
                        <textarea class="form-control" name="description" rows="2"><?= e($list['description']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_default_sort') ?></label>
                        <input type="text" class="form-control" name="default_sort" value="<?= e($list['default_sort']) ?>" placeholder="name_en ASC">
                        <div class="form-text"><?= lang('mb_default_sort_help') ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_page_size') ?></label>
                        <input type="number" class="form-control" name="page_size" value="<?= e($list['page_size']) ?>" min="5" max="100">
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_available_columns') ?></h5>
                </div>
                <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                    <?php if (empty($fields)): ?>
                        <div class="p-3 text-center text-muted">
                            <?= lang('mb_no_fields_available') ?>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($fields as $f): ?>
                                <div class="list-group-item p-2">
                                    <div class="form-check">
                                        <input class="form-check-input column-checkbox" type="checkbox"
                                               value="<?= e($f['db_column']) ?>"
                                               id="col_<?= e($f['db_column']) ?>"
                                               <?= in_array($f['db_column'], $visible_columns) ? 'checked' : '' ?>
                                               data-field-type="<?= e($f['field_type']) ?>"
                                               data-field-name="<?= e(of_localized($f)) ?>">
                                        <label class="form-check-label" for="col_<?= e($f['db_column']) ?>">
                                            <strong><?= e(of_localized($f)) ?></strong>
                                            <br><small class="text-muted"><code><?= e($f['db_column']) ?></code> (<?= e($f['field_type']) ?>)</small>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?= lang('mb_column_order') ?></h5>
                    <small class="text-muted"><?= lang('drag_drop_reorder') ?></small>
                </div>
                <div class="card-body">
                    <div id="columnOrderContainer" class="sortable-columns">
                        <?php if (empty($column_order)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-list-ol display-1"></i>
                                <p class="mt-2"><?= lang('mb_no_columns_ordered') ?></p>
                                <p class="small"><?= lang('mb_check_columns_above') ?></p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($column_order as $index => $col): ?>
                                <div class="column-row card mb-2" data-column="<?= e($col) ?>">
                                    <div class="card-body p-2">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-grip-vertical text-muted me-2 drag-handle" style="cursor: grab;"></i>
                                            <div class="flex-grow-1">
                                                <?php
                                                $field_info = null;
                                                foreach ($fields as $f) {
                                                    if ($f['db_column'] === $col) {
                                                        $field_info = $f;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <div class="fw-bold"><?= $field_info ? e(of_localized($field_info)) : e($col) ?></div>
                                                <small class="text-muted"><code><?= e($col) ?></code></small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-column-btn" data-column="<?= e($col) ?>" title="<?= lang('remove') ?>">
                                                <i class="bi bi-x"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body text-end">
                    <a href="<?= url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary me-2">
                        <?= lang('cancel') ?>
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= lang('save') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= url('assets/js/of-sortable.js') ?>"></script>
<script>
const allFields = <?= js_json($fields) ?>;
let visibleColumns = <?= js_json($visible_columns) ?>;
let columnOrder = <?= js_json($column_order) ?>;

function updateHiddenInputs() {
    document.getElementById('visible_column_ids').value = JSON.stringify(visibleColumns);
    document.getElementById('column_order').value = JSON.stringify(columnOrder);
}

function renderColumnOrder() {
    const container = document.getElementById('columnOrderContainer');
    if (columnOrder.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="bi bi-list-ol display-1"></i>
                <p class="mt-2"><?= lang('mb_no_columns_ordered') ?></p>
                <p class="small"><?= lang('mb_check_columns_above') ?></p>
            </div>
        `;
        return;
    }

    container.innerHTML = columnOrder.map(col => {
        const field_info = allFields.find(f => f.db_column === col);
        return `
            <div class="column-row card mb-2" data-column="${col}">
                <div class="card-body p-2">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-grip-vertical text-muted me-2 drag-handle" style="cursor: grab;"></i>
                        <div class="flex-grow-1">
                            <div class="fw-bold">${field_info ? field_info.name_<?= is_rtl() ? 'ar' : 'en' ?> : col}</div>
                            <small class="text-muted"><code>${col}</code></small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-column-btn" data-column="${col}" title="<?= lang('remove') ?>">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');

    attachColumnEvents();
}

function attachColumnEvents() {
    // Remove column
    document.querySelectorAll('.remove-column-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const col = this.dataset.column;
            columnOrder = columnOrder.filter(c => c !== col);
            visibleColumns = visibleColumns.filter(c => c !== col);
            // Uncheck checkbox
            const checkbox = document.getElementById('col_' + col);
            if (checkbox) checkbox.checked = false;
            updateHiddenInputs();
            renderColumnOrder();
        });
    });

    // Sortable (dependency-free helper, see assets/js/of-sortable.js)
    ofSortable(document.getElementById('columnOrderContainer'), {
        handle: '.drag-handle',
        onEnd: function() {
            const items = document.querySelectorAll('.column-row');
            columnOrder = Array.from(items).map(item => item.dataset.column);
            updateHiddenInputs();
        }
    });
}

// Checkbox events
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.column-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            const col = this.value;
            if (this.checked) {
                if (!visibleColumns.includes(col)) {
                    visibleColumns.push(col);
                }
                if (!columnOrder.includes(col)) {
                    columnOrder.push(col);
                }
            } else {
                visibleColumns = visibleColumns.filter(c => c !== col);
                columnOrder = columnOrder.filter(c => c !== col);
            }
            updateHiddenInputs();
            renderColumnOrder();
        });
    });

    renderColumnOrder();
});
</script>

