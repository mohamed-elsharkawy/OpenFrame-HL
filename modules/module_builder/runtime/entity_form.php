<?php
/**
 * Module Builder - Runtime Entity Form View (Create/Edit)
 * Used by generated modules in runtime mode
 */
require_framework();
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
}

// Variables passed from calling module:
// $entity_slug, $entity_name_en, $entity_name_ar, $fields, $record (for edit), $mode ('create' or 'edit')

$entity_name = is_rtl() ? $entity_name_ar : $entity_name_en;
$is_edit = $mode === 'edit';
$primary_key = $primary_key ?? 'id';
$page_title = ($is_edit ? lang('common.edit') : lang('common.create')) . ' ' . $entity_name;

// Honour the live "Show in forms" setting (metadata can change after generation).
$liveFormVisibility = array();
if (!empty($entity_slug) && db_table_exists('module_builder_fields')) {
    foreach (db_rows('SELECT db_column, show_in_form FROM ' . db_table('module_builder_fields') . ' WHERE entity_slug = ?', array($entity_slug)) as $meta) {
        $liveFormVisibility[$meta['db_column']] = (int) $meta['show_in_form'];
    }
}

$action_url = $is_edit 
    ? url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=edit&id=' . $record[$primary_key])
    : url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=create');

/**
 * Normalise a field's options_json to a list of ['value' => ..., 'label' => ...].
 *
 * Both documented formats are accepted:
 *   - plain list:  ["planning", "active"]
 *   - object list: [{"value":"planning","label_en":"Planning","label_ar":"تخطيط"}]
 * Labels use the current language (label_ar for RTL) with a fallback.
 *
 * Defined before the HTML so it exists when renderRuntimeField() runs.
 *
 * @param array $field
 * @return array<int,array{value:string,label:string}>
 */
function renderRuntimeOptions($field)
{
    $raw = !empty($field['options_json']) ? json_decode((string) $field['options_json'], true) : array();
    if (!is_array($raw)) {
        return array();
    }

    $rtl = function_exists('is_rtl') ? is_rtl() : false;
    $options = array();

    foreach ($raw as $opt) {
        if (is_array($opt)) {
            $value = isset($opt['value']) ? (string) $opt['value'] : '';
            $labelEn = isset($opt['label_en']) ? (string) $opt['label_en'] : '';
            $labelAr = isset($opt['label_ar']) ? (string) $opt['label_ar'] : '';
            $label = $rtl
                ? ($labelAr !== '' ? $labelAr : $labelEn)
                : ($labelEn !== '' ? $labelEn : $labelAr);
            if ($value === '') {
                $value = $labelEn !== '' ? $labelEn : $labelAr;
            }
            if ($label === '') {
                $label = $value;
            }
            $options[] = array('value' => $value, 'label' => $label);
        } else {
            $options[] = array('value' => (string) $opt, 'label' => (string) $opt);
        }
    }

    return $options;
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=list') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back', 'Back') ?>
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="<?= e($action_url) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            
            <div class="row">
                <?php foreach ($fields as $field): 
                    if (isset($field['show_in_form']) && !$field['show_in_form']) {
                        continue; // Hidden from forms by the field's "Show in forms" setting.
                    }
                    if (isset($liveFormVisibility[$field['db_column']]) && !$liveFormVisibility[$field['db_column']]) {
                        continue; // Hidden after generation via the live metadata.
                    }
                    $label = of_localized($field);
                    $placeholder = is_rtl() ? ($field['placeholder_ar'] ?? '') : ($field['placeholder_en'] ?? '');
                    $help = is_rtl() ? ($field['help_text_ar'] ?? '') : ($field['help_text_en'] ?? '');
                    $required = $field['required'] ? 'required' : '';
                    $name = $field['db_column'];
                    $value = $is_edit ? ($record[$name] ?? '') : ($field['default_value'] ?? '');
                ?>
                <div class="col-md-6 mb-3">
                    <label class="form-label"><?= e($label) ?><?= $field['required'] ? ' <span class="text-danger">*</span>' : '' ?></label>
                    <?php echo renderRuntimeField($field, $name, $value, $placeholder, $help, $required, $is_edit); ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> <?= lang('common.save') ?>
                </button>
                <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=list') ?>" class="btn btn-outline-secondary">
                    <?= lang('common.cancel') ?>
                </a>
            </div>
        </form>
    </div>
</div>

<?php

function renderRuntimeField($field, $name, $value, $placeholder, $help, $required, $is_edit = false) {
    $type = $field['field_type'];
    $options = renderRuntimeOptions($field);
    
    switch ($type) {
        case 'auto_increment':
            // Primary key assigned by the database: read-only.
            return '<input type="text" class="form-control font-monospace" value="' . e($value) . '" readonly placeholder="' . e(lang('mb_auto_assigned', 'Assigned automatically')) . '">'
                . '<div class="form-text">' . e($help ?: lang('mb_auto_assigned', 'Assigned automatically')) . '</div>';

        case 'guid':
            return '<div class="input-group"><input type="text" class="form-control font-monospace" value="' . e($value) . '" readonly><span class="input-group-text"><i class="bi bi-magic"></i></span></div>'
                . '<div class="form-text">' . e($help ?: lang('mb_guid_auto', 'Generated automatically')) . '</div>';

        case 'textarea':
        case 'richtext':
            return '<textarea class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . ' rows="4">' . e($value) . '</textarea>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'number':
        case 'integer':
            return '<input type="number" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'decimal':
        case 'currency':
            $step = isset($field['decimal_places']) ? '0.' . str_repeat('0', $field['decimal_places'] - 1) . '1' : '0.01';
            return '<input type="number" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" step="' . $step . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'date':
            return '<input type="date" class="form-control" name="' . $name . '" value="' . e($value) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'datetime':
            $datetime_value = $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
            return '<input type="datetime-local" class="form-control" name="' . $name . '" value="' . e($datetime_value) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'time':
            return '<input type="time" class="form-control" name="' . $name . '" value="' . e($value) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'boolean':
        case 'checkbox':
        case 'toggle':
            $checked = $value ? 'checked' : '';
            return '<div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="' . $name . '" value="1" id="check_' . $name . '" ' . $checked . '><label class="form-check-label" for="check_' . $name . '">' . lang('enabled') . '</label></div>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'select':
            $html = '<select class="form-select" name="' . $name . '" ' . $required . '>';
            $html .= '<option value="">' . lang('common.select_options') . '</option>';
            foreach ($options as $opt) {
                $selected = ($value == $opt['value']) ? 'selected' : '';
                $html .= '<option value="' . e($opt['value']) . '" ' . $selected . '>' . e($opt['label']) . '</option>';
            }
            $html .= '</select>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'radio':
            $html = '<div>';
            foreach ($options as $opt) {
                $checked = ($value == $opt['value']) ? 'checked' : '';
                $id = 'radio_' . $name . '_' . md5($opt['value']);
                $html .= '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="' . $name . '" value="' . e($opt['value']) . '" id="' . $id . '" ' . $checked . ' ' . $required . '><label class="form-check-label" for="' . $id . '">' . e($opt['label']) . '</label></div>';
            }
            $html .= '</div>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'multiselect':
            $selected_values = is_array($value) ? $value : (json_decode($value, true) ?: array());
            $html = '<select class="form-select" name="' . $name . '[]" multiple ' . $required . '>';
            foreach ($options as $opt) {
                $selected = in_array($opt['value'], $selected_values) ? 'selected' : '';
                $html .= '<option value="' . e($opt['value']) . '" ' . $selected . '>' . e($opt['label']) . '</option>';
            }
            $html .= '</select>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'email':
            return '<input type="email" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'url':
            return '<input type="url" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'phone':
            return '<input type="tel" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'file':
        case 'image':
            $html = '<input type="file" class="form-control" name="' . $name . '" ' . $required . '>';
            if ($is_edit && $value) {
                $html .= '<div class="mt-2"><small class="text-muted">Current: ' . e($value) . '</small></div>';
            }
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'relation':
            $related_entity = (string) ($field['relation_entity'] ?? '');
            $display_column = 'id';
            $related_records = array();

            if ($related_entity !== '' && db_table_exists($related_entity)) {
                $column_exists = function ($column) use ($related_entity) {
                    if (function_exists('of_db_column_exists')) {
                        return of_db_column_exists($related_entity, $column);
                    }
                    try {
                        db_rows('SELECT ' . db_ident($column) . ' FROM ' . db_table($related_entity) . ' LIMIT 0');
                        return true;
                    } catch (Exception $ex) {
                        return false;
                    }
                };

                // Use the configured display field, then sensible fallbacks
                // (the related table may be users, a generated entity, ...).
                $configured = trim((string) ($field['relation_field'] ?? ''));
                $candidates = array();
                if ($configured !== '') {
                    if (is_rtl() && substr($configured, -3) === '_en' && $column_exists(substr($configured, 0, -3) . '_ar')) {
                        $candidates[] = substr($configured, 0, -3) . '_ar';
                    }
                    $candidates[] = $configured;
                }
                if (is_rtl()) {
                    $candidates[] = 'name_ar';
                }
                $candidates[] = 'name_en';
                $candidates[] = 'full_name';
                $candidates[] = 'title';
                $candidates[] = 'name';

                foreach ($candidates as $candidate) {
                    if ($column_exists($candidate)) {
                        $display_column = $candidate;
                        break;
                    }
                }

                if ($display_column === 'id') {
                    $related_records = db_rows('SELECT id FROM ' . db_table($related_entity) . ' ORDER BY id');
                } else {
                    $related_records = db_rows(
                        'SELECT id, ' . db_ident($display_column) . ' AS label FROM ' . db_table($related_entity)
                        . ' ORDER BY ' . db_ident($display_column)
                    );
                }
            }

            $html = '<select class="form-select" name="' . $name . '" ' . $required . '>';
            $html .= '<option value="">' . lang('common.select_options') . '</option>';
            foreach ($related_records as $rec) {
                $selected = ($value == $rec['id']) ? 'selected' : '';
                $label = isset($rec['label']) && (string) $rec['label'] !== '' ? $rec['label'] : $rec['id'];
                $html .= '<option value="' . $rec['id'] . '" ' . $selected . '>' . e($label) . '</option>';
            }
            $html .= '</select>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        case 'password':
            return '<input type="password" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . ' autocomplete="new-password">' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        
        default:
            return '<input type="text" class="form-control" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
    }
}