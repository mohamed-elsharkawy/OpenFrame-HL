<?php
/**
 * Module Builder - Form Create/Edit (Visual Designer)
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_form');
$form = $form ?? array();
$entity = $entity ?? array();
$module = $module ?? array();
$fields = $fields ?? array();
$form_fields = $form_fields ?? array();
$entity_slug = $entity['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= e($page_title) ?></li>
    </ol>
</nav>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_form') ?>" class="needs-validation" novalidate id="formForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="entity_slug" value="<?= e($entity_slug) ?>">
    <input type="hidden" name="form_id" value="<?= e($form['id'] ?? '') ?>">
    <input type="hidden" name="form_fields_json" id="form_fields_json" value='<?= e(json_encode($form_fields)) ?>'>

    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_form_settings') ?></h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_name') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?= e($form['name']) ?>" required>
                        <div class="invalid-feedback"><?= lang('mb_name_required') ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_description') ?></label>
                        <textarea class="form-control" name="description" rows="2"><?= e($form['description']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_form_type') ?> <span class="text-danger">*</span></label>
                        <select class="form-select" name="form_type" required>
                            <option value="create" <?= ($form['form_type'] ?? '') === 'create' ? 'selected' : '' ?>><?= lang('mb_form_type_create') ?></option>
                            <option value="edit" <?= ($form['form_type'] ?? '') === 'edit' ? 'selected' : '' ?>><?= lang('mb_form_type_edit') ?></option>
                            <option value="view" <?= ($form['form_type'] ?? '') === 'view' ? 'selected' : '' ?>><?= lang('mb_form_type_view') ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_available_fields') ?></h5>
                </div>
                <div class="card-body p-0" style="max-height: 500px; overflow-y: auto;">
                    <?php if (empty($fields)): ?>
                        <div class="p-3 text-center text-muted">
                            <?= lang('mb_no_fields_available') ?>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($fields as $f): ?>
                                <div class="list-group-item field-item p-2" data-field='<?= e(json_encode(array(
                                    'slug' => $f['slug'],
                                    'name_en' => $f['name_en'],
                                    'name_ar' => $f['name_ar'],
                                    'field_type' => $f['field_type'],
                                    'required' => $f['required'],
                                    'db_column' => $f['db_column'],
                                ))) ?>'>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-grip-vertical text-muted me-2 drag-handle" style="cursor: grab;"></i>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold"><?= e(of_localized($f)) ?></div>
                                            <small class="text-muted"><?= e($f['field_type']) ?> <code><?= e($f['db_column']) ?></code></small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary add-field" data-field-slug="<?= e($f['slug']) ?>" title="<?= lang('mb_add_to_form') ?>">
                                            <i class="bi bi-plus"></i>
                                        </button>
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
                    <h5 class="mb-0"><?= lang('mb_form_layout') ?></h5>
                    <small class="text-muted"><?= lang('drag_drop_reorder') ?></small>
                </div>
                <div class="card-body">
                    <div id="formFieldsContainer" class="sortable-form-fields">
                        <?php if (empty($form_fields)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-ui-checks display-1"></i>
                                <p class="mt-2"><?= lang('mb_no_fields_in_form') ?></p>
                                <p class="small"><?= lang('mb_drag_fields_here') ?></p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($form_fields as $index => $ff): ?>
                                <div class="form-field-row card mb-2" data-field-slug="<?= e($ff['field_slug']) ?>" data-sort-order="<?= e($ff['sort_order']) ?>">
                                    <div class="card-body p-2">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-grip-vertical text-muted me-2 drag-handle" style="cursor: grab;"></i>
                                            <div class="flex-grow-1">
                                                <?php
                                                $field_info = null;
                                                foreach ($fields as $f) {
                                                    if ($f['slug'] === $ff['field_slug']) {
                                                        $field_info = $f;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <div class="fw-bold"><?= $field_info ? e(of_localized($field_info)) : e($ff['field_slug']) ?></div>
                                                <small class="text-muted">
                                                    <?php if ($field_info): ?>
                                                        <?= e($field_info['field_type']) ?> <code><?= e($field_info['db_column']) ?></code>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-danger remove-field-btn" data-field-slug="<?= e($ff['field_slug']) ?>" title="<?= lang('remove_from_form') ?>">
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </div>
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
                    <a href="<?= url('index.php?module=module_builder&action=forms&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary me-2">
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
// Sortable form fields
let formFields = <?= js_json($form_fields) ?>;

function updateFormFieldsJson() {
    document.getElementById('form_fields_json').value = JSON.stringify(formFields);
}

function renderFormFields() {
    const container = document.getElementById('formFieldsContainer');
    if (formFields.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="bi bi-ui-checks display-1"></i>
                <p class="mt-2"><?= lang('mb_no_fields_in_form') ?></p>
                <p class="small"><?= lang('mb_drag_fields_here') ?></p>
            </div>
        `;
        return;
    }

    container.innerHTML = formFields.map((ff, index) => {
        const field_info = fields.find(f => f.slug === ff.field_slug);
        return `
            <div class="form-field-row card mb-2" data-field-slug="${ff.field_slug}" data-sort-order="${ff.sort_order}">
                <div class="card-body p-2">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-grip-vertical text-muted me-2 drag-handle" style="cursor: grab;"></i>
                        <div class="flex-grow-1">
                            <div class="fw-bold">${field_info ? field_info.name_<?= is_rtl() ? 'ar' : 'en' ?> : ff.field_slug}</div>
                            <small class="text-muted">
                                ${field_info ? `${field_info.field_type} <code>${field_info.db_column}</code>` : ''}
                            </small>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-danger remove-field-btn" data-field-slug="${ff.field_slug}" title="<?= lang('remove_from_form') ?>">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');

    // Re-attach event listeners
    attachFormFieldEvents();

    // Re-mark rows as draggable after every render (dependency-free helper).
    ofSortable(container, {
        handle: '.drag-handle',
        onEnd: function() {
            const items = container.querySelectorAll('.form-field-row');
            formFields = Array.from(items).map((item, index) => ({
                field_slug: item.dataset.fieldSlug,
                sort_order: index
            }));
            updateFormFieldsJson();
        }
    });
}

const fields = <?= js_json($fields) ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Add field buttons
    document.querySelectorAll('.add-field').forEach(btn => {
        btn.addEventListener('click', function() {
            const fieldSlug = this.dataset.fieldSlug;
            if (formFields.some(f => f.field_slug === fieldSlug)) {
                alert('<?= lang('mb_field_already_added') ?>');
                return;
            }
            formFields.push({
                field_slug: fieldSlug,
                sort_order: formFields.length
            });
            updateFormFieldsJson();
            renderFormFields();
        });
    });

    // Remove field buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-field-btn')) {
            const fieldSlug = e.target.closest('.remove-field-btn').dataset.fieldSlug;
            formFields = formFields.filter(f => f.field_slug !== fieldSlug);
            // Re-index sort_order
            formFields.forEach((f, i) => f.sort_order = i);
            updateFormFieldsJson();
            renderFormFields();
        }
    });

    // Initialize
    renderFormFields();
});
</script>

