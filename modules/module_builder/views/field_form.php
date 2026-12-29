<?php
/**
 * Module Builder - Field Create/Edit Form
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_field');
$field = $field ?? array();
$entity = $entity ?? array();
$module = $module ?? array();
$entity_slug = $entity['slug'] ?? '';

// Field type options
$field_types = array(
    'text' => 'Text (Short)',
    'textarea' => 'Text Area (Long)',
    'richtext' => 'Rich Text (HTML)',
    'number' => 'Integer Number',
    'decimal' => 'Decimal Number',
    'date' => 'Date',
    'datetime' => 'Date & Time',
    'time' => 'Time',
    'boolean' => 'Boolean (Checkbox)',
    'select' => 'Select (Dropdown)',
    'multiselect' => 'Multi-Select',
    'radio' => 'Radio Buttons',
    'checkbox' => 'Checkbox List',
    'email' => 'Email',
    'url' => 'URL',
    'file' => 'File Upload',
    'image' => 'Image Upload',
    'relation' => 'Relation (Entity)',
    'lookup' => 'Lookup (External)',
    'formula' => 'Formula (Computed)',
    'guid' => 'GUID (Computed)',
    'auto_increment' => 'Auto Increment (Number)',
    'json' => 'JSON Data',
    'tags' => 'Tags',
    'autocomplete' => 'Autocomplete',
    'encrypted' => 'Encrypted Text',
    'computed' => 'Computed (PHP)',
    'hidden' => 'Hidden Field',
);

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= e($page_title) ?></li>
    </ol>
</nav>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_field') ?>" class="needs-validation" novalidate id="fieldForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="entity_slug" value="<?= e($entity_slug) ?>">
    <input type="hidden" name="field_id" value="<?= e($field['id'] ?? '') ?>">
    <input type="hidden" name="original_slug" value="<?= e($field['slug'] ?? '') ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_basic_info') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_slug') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="slug" value="<?= e($field['slug']) ?>" required
                                   pattern="[a-z0-9_]+" title="<?= lang('mb_field_slug_help') ?>">
                            <div class="form-text"><?= lang('mb_field_slug_help') ?></div>
                            <div class="invalid-feedback"><?= lang('mb_slug_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_en') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_en" value="<?= e($field['name_en']) ?>" required>
                            <div class="invalid-feedback"><?= lang('mb_name_en_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_ar') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_ar" value="<?= e($field['name_ar']) ?>" dir="rtl">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_field_type') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="field_type" id="field_type" required onchange="toggleFieldOptions()">
                                <?php foreach ($field_types as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($field['field_type'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= lang('mb_field_type_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_db_column') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="db_column" value="<?= e($field['db_column']) ?>" required
                                   pattern="[a-z0-9_]+" title="<?= lang('mb_db_column_help') ?>">
                            <div class="form-text"><?= lang('mb_db_column_help') ?></div>
                            <div class="invalid-feedback"><?= lang('mb_db_column_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_required') ?></label>
                        <div class="col-sm-10">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="required" value="1" <?= $field['required'] ? 'checked' : '' ?> id="required_check">
                                <label class="form-check-label" for="required_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3" id="default_value_group">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_default_value') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="default_value" value="<?= e($field['default_value']) ?>">
                        </div>
                    </div>

                    <div class="row mb-3" id="validation_group">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_validation') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="validation" value="<?= e($field['validation']) ?>" placeholder="e.g., min:1,max:100,email">
                            <div class="form-text"><?= lang('mb_validation_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="options_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_options_json') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="options_json" rows="4" placeholder='[{"value": "1", "label_en": "Option 1", "label_ar": "خيار 1"}]'><?= e($field['options_json']) ?></textarea>
                            <div class="form-text"><?= lang('mb_options_json_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="relation_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_relation_entity') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="relation_entity" value="<?= e($field['relation_entity']) ?>" placeholder="module_entity">
                            <div class="form-text"><?= lang('mb_relation_entity_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="relation_field_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_relation_field') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="relation_field" value="<?= e($field['relation_field']) ?>" placeholder="name_en">
                            <div class="form-text"><?= lang('mb_relation_field_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="formula_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_formula_expression') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="formula_expression" rows="3"><?= e($field['formula_expression']) ?></textarea>
                            <div class="form-text"><?= lang('mb_formula_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="decimal_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_decimal_places') ?></label>
                        <div class="col-sm-10">
                            <input type="number" class="form-control" name="decimal_places" value="<?= e($field['decimal_places']) ?>" min="0" max="10">
                        </div>
                    </div>

                    <div class="row mb-3" id="date_format_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_date_format') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="date_format" value="<?= e($field['date_format']) ?>" placeholder="Y-m-d">
                        </div>
                    </div>

                    <div class="row mb-3" id="range_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_min_value') ?></label>
                        <div class="col-sm-5">
                            <input type="number" class="form-control" name="min_value" value="<?= e($field['min_value']) ?>" step="any">
                        </div>
                        <label class="col-sm-1 col-form-label text-end"><?= lang('mb_max_value') ?></label>
                        <div class="col-sm-4">
                            <input type="number" class="form-control" name="max_value" value="<?= e($field['max_value']) ?>" step="any">
                        </div>
                    </div>

                    <div class="row mb-3" id="depends_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_depends_on') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="depends_on" value="<?= e($field['depends_on']) ?>" placeholder="field_slug">
                            <div class="form-text"><?= lang('mb_depends_on_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="show_conditions_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_show_conditions') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="show_conditions" rows="3"><?= e($field['show_conditions']) ?></textarea>
                            <div class="form-text"><?= lang('mb_show_conditions_help') ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_help_text') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_help_text_en') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="help_text_en" rows="2"><?= e($field['help_text_en']) ?></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_help_text_ar') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="help_text_ar" rows="2" dir="rtl"><?= e($field['help_text_ar']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_placeholders') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_placeholder_en') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="placeholder_en" value="<?= e($field['placeholder_en']) ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_placeholder_ar') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="placeholder_ar" value="<?= e($field['placeholder_ar']) ?>" dir="rtl">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_visibility') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_show_in_form', 'Show in forms') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="show_in_form" value="1"
                                       <?= ($field['show_in_form'] ?? 1) ? 'checked' : '' ?> id="show_in_form_check">
                                <label class="form-check-label" for="show_in_form_check"><?= lang('yes') ?></label>
                            </div>
                            <div class="form-text"><?= lang('mb_show_in_form_help', 'Unchecked fields are left out of create/edit forms. Formula, Auto Increment and computed fields are hidden by default.') ?></div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_is_visible') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_visible" value="1" <?= $field['is_visible'] ? 'checked' : '' ?> id="visible_check">
                                <label class="form-check-label" for="visible_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_is_searchable') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_searchable" value="1" <?= $field['is_searchable'] ? 'checked' : '' ?> id="searchable_check">
                                <label class="form-check-label" for="searchable_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_is_filterable') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_filterable" value="1" <?= $field['is_filterable'] ? 'checked' : '' ?> id="filterable_check">
                                <label class="form-check-label" for="filterable_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_sort_order') ?></label>
                        <div class="col-sm-8">
                            <input type="number" class="form-control" name="sort_order" value="<?= e($field['sort_order']) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body text-end">
                    <a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug) ?>" class="btn btn-outline-secondary me-2">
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

<script>
function toggleFieldOptions() {
    const type = document.getElementById('field_type').value;

    // Hide all conditional groups
    const groups = [
        'options_group', 'relation_group', 'relation_field_group',
        'formula_group', 'decimal_group', 'date_format_group',
        'range_group', 'depends_group', 'show_conditions_group',
        'default_value_group', 'validation_group'
    ];

    groups.forEach(g => {
        document.getElementById(g).style.display = 'none';
    });

    // Show relevant groups based on field type
    switch (type) {
        case 'select':
        case 'multiselect':
        case 'radio':
        case 'checkbox':
            document.getElementById('options_group').style.display = 'block';
            break;
        case 'relation':
            document.getElementById('relation_group').style.display = 'block';
            document.getElementById('relation_field_group').style.display = 'block';
            break;
        case 'formula':
            document.getElementById('formula_group').style.display = 'block';
            break;
        case 'decimal':
            document.getElementById('decimal_group').style.display = 'block';
            break;
        case 'date':
        case 'datetime':
        case 'time':
            document.getElementById('date_format_group').style.display = 'block';
            break;
        case 'number':
        case 'decimal':
            document.getElementById('range_group').style.display = 'block';
            break;
        case 'computed':
            document.getElementById('formula_group').style.display = 'block';
            break;
    }

    // Always show these for most types
    if (!['formula', 'computed', 'hidden', 'guid', 'auto_increment'].includes(type)) {
        document.getElementById('default_value_group').style.display = 'block';
        document.getElementById('validation_group').style.display = 'block';
        document.getElementById('depends_group').style.display = 'block';
        document.getElementById('show_conditions_group').style.display = 'block';
    }

    // Automated/computed fields are hidden from forms by default,
    // unless the admin explicitly toggled the checkbox.
    const formVisibility = document.getElementById('show_in_form_check');
    if (formVisibility && formVisibility.dataset.touched !== '1') {
        formVisibility.checked = !['formula', 'auto_increment', 'computed'].includes(type);
    }
}

// A manual toggle wins over the type-based default.
document.addEventListener('DOMContentLoaded', function () {
    const formVisibility = document.getElementById('show_in_form_check');
    if (formVisibility) {
        formVisibility.addEventListener('change', function () {
            this.dataset.touched = '1';
        });
    }
});

// Initialize on load
document.addEventListener('DOMContentLoaded', toggleFieldOptions);
</script>

