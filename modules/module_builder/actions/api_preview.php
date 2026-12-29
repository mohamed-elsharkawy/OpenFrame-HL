<?php
/**
 * Module Builder - API: Preview Entity View
 */
require_framework();
require_login();

if (!of_user_can('module_builder.access')) {
    json_response(array('success' => false, 'message' => lang('err_permission_denied')));
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    json_response(array('success' => false, 'message' => 'Invalid JSON'));
    exit;
}

$module_slug = $input['module_slug'] ?? '';
$entity_slug = $input['entity_slug'] ?? '';
$mode = $input['mode'] ?? 'list';
$language = $input['language'] ?? 'en';
$rtl = $input['rtl'] ?? false;

if (!$module_slug || !$entity_slug) {
    json_response(array('success' => false, 'message' => 'Module slug and entity slug required'));
    exit;
}

$module = db_find('module_builder_modules', $module_slug, 'slug');
if (!$module) {
    json_response(array('success' => false, 'message' => lang('mb_module_not_found')));
    exit;
}

$entity = db_find('module_builder_entities', $entity_slug, 'slug');
if (!$entity || $entity['module_slug'] !== $module_slug) {
    json_response(array('success' => false, 'message' => lang('mb_entity_not_found')));
    exit;
}

$fields = db_rows(
    "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? ORDER BY sort_order, name_en",
    array($entity_slug)
);

$visible_fields = array_filter($fields, function($f) { return $f['is_visible']; });

try {
    if ($mode === 'list') {
        $html = renderPreviewList($entity, $visible_fields, $language, $rtl);
    } elseif ($mode === 'create') {
        $html = renderPreviewForm($entity, $visible_fields, $language, $rtl, 'create');
    } elseif ($mode === 'edit') {
        $html = renderPreviewForm($entity, $visible_fields, $language, $rtl, 'edit');
    } elseif ($mode === 'view') {
        $html = renderPreviewView($entity, $visible_fields, $language, $rtl);
    } else {
        json_response(array('success' => false, 'message' => 'Invalid mode'));
        exit;
    }

    json_response(array('success' => true, 'html' => $html));
} catch (Exception $e) {
    json_response(array('success' => false, 'message' => $e->getMessage()));
}

function renderPreviewList($entity, $fields, $language, $rtl) {
    $dir = $rtl ? 'rtl' : 'ltr';
    $lang = $language === 'ar' ? 'ar' : 'en';
    
    $entity_name = $lang === 'ar' ? $entity['name_ar'] : $entity['name_en'];
    $field_names = array();
    foreach ($fields as $field) {
        $field_names[$field['db_column']] = $lang === 'ar' ? $field['name_ar'] : $field['name_en'];
    }
    
    ob_start();
    ?>
    <div class="card" dir="<?= $dir ?>">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= e($entity_name) ?></h5>
            <a href="#" class="btn btn-sm btn-primary"><i class="bi bi-plus me-1"></i> <?= lang('mb_create') ?></a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th><?= lang('common.actions') ?></th>
                            <?php foreach ($fields as $field): ?>
                                <th><?= e($field_names[$field['db_column']]) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="<?= count($fields) + 1 ?>" class="text-center text-muted py-4">
                                <?= lang('mb_no_preview_data') ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function renderPreviewForm($entity, $fields, $language, $rtl, $mode) {
    $dir = $rtl ? 'rtl' : 'ltr';
    $lang = $language === 'ar' ? 'ar' : 'en';

    // Respect the field's "Show in forms" setting.
    $fields = array_filter($fields, function ($f) {
        return !isset($f['show_in_form']) || !empty($f['show_in_form']);
    });
    
    $entity_name = $lang === 'ar' ? $entity['name_ar'] : $entity['name_en'];
    $action_text = $mode === 'create' ? lang('mb_create') : lang('mb_edit');
    
    ob_start();
    ?>
    <div class="card" dir="<?= $dir ?>">
        <div class="card-header">
            <h5 class="mb-0"><?= e($action_text . ' ' . $entity_name) ?></h5>
        </div>
        <div class="card-body">
            <form>
                <div class="row">
                    <?php foreach ($fields as $field): 
                        $label = $lang === 'ar' ? $field['name_ar'] : $field['name_en'];
                        $placeholder = $lang === 'ar' ? $field['placeholder_ar'] : $field['placeholder_en'];
                        $help = $lang === 'ar' ? $field['help_text_ar'] : $field['help_text_en'];
                    ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><?= e($label) ?><?= $field['required'] ? ' <span class="text-danger">*</span>' : '' ?></label>
                        <?php echo renderPreviewField($field, $placeholder, $help, $mode); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?= lang('mb_save') ?></button>
                    <a href="#" class="btn btn-outline-secondary"><?= lang('mb_cancel') ?></a>
                </div>
            </form>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function renderPreviewView($entity, $fields, $language, $rtl) {
    $dir = $rtl ? 'rtl' : 'ltr';
    $lang = $language === 'ar' ? 'ar' : 'en';
    
    $entity_name = $lang === 'ar' ? $entity['name_ar'] : $entity['name_en'];
    
    ob_start();
    ?>
    <div class="card" dir="<?= $dir ?>">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= e($entity_name) ?> - <?= lang('mb_view') ?></h5>
            <div class="btn-group">
                <a href="#" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> <?= lang('mb_edit') ?></a>
                <a href="#" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i> <?= lang('mb_delete') ?></a>
            </div>
        </div>
        <div class="card-body">
            <dl class="row">
                <?php foreach ($fields as $field): 
                    $label = $lang === 'ar' ? $field['name_ar'] : $field['name_en'];
                ?>
                <dt class="col-sm-3"><?= e($label) ?></dt>
                <dd class="col-sm-9 text-muted">[Sample data for <?= e($field['db_column']) ?>]</dd>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function previewOptions($field) {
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
            $label = $rtl ? ($labelAr !== '' ? $labelAr : $labelEn) : ($labelEn !== '' ? $labelEn : $labelAr);
            if ($value === '') { $value = $labelEn !== '' ? $labelEn : $labelAr; }
            if ($label === '') { $label = $value; }
            $options[] = array('value' => $value, 'label' => $label);
        } else {
            $options[] = array('value' => (string) $opt, 'label' => (string) $opt);
        }
    }
    return $options;
}

function renderPreviewField($field, $placeholder, $help, $mode) {
    $type = $field['field_type'];
    $name = $field['db_column'];
    $required = $field['required'] ? 'required' : '';
    
    switch ($type) {
        case 'auto_increment':
            return '<input type="text" class="form-control font-monospace" value="" readonly placeholder="' . e(lang('mb_auto_assigned', 'Assigned automatically')) . '">'
                . '<div class="form-text">' . e($help ?: lang('mb_auto_assigned', 'Assigned automatically')) . '</div>';
        case 'guid':
            return '<div class="input-group"><input type="text" class="form-control font-monospace" value="00000000-0000-4000-8000-000000000000" readonly><span class="input-group-text"><i class="bi bi-magic"></i></span></div>'
                . '<div class="form-text">' . e($help ?: lang('mb_guid_auto', 'Generated automatically')) . '</div>';
        case 'textarea':
        case 'richtext':
            return '<textarea class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . ' rows="3"></textarea>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'number':
        case 'integer':
            return '<input type="number" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'decimal':
        case 'currency':
            return '<input type="number" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" step="0.01" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'date':
            return '<input type="date" class="form-control" name="' . $name . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'datetime':
            return '<input type="datetime-local" class="form-control" name="' . $name . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'time':
            return '<input type="time" class="form-control" name="' . $name . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'boolean':
        case 'checkbox':
        case 'toggle':
            return '<div class="form-check"><input class="form-check-input" type="checkbox" name="' . $name . '" value="1" id="check_' . $name . '"><label class="form-check-label" for="check_' . $name . '">' . lang('enabled') . '</label></div>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'select':
            $options = previewOptions($field);
            $html = '<select class="form-select" name="' . $name . '" ' . $required . '>';
            $html .= '<option value="">' . lang('common.select_options') . '</option>';
            foreach ($options as $opt) {
                $html .= '<option value="' . e($opt['value']) . '">' . e($opt['label']) . '</option>';
            }
            $html .= '</select>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'radio':
            $options = previewOptions($field);
            $html = '<div class="form-check">';
            foreach ($options as $opt) {
                $html .= '<div class="form-check"><input class="form-check-input" type="radio" name="' . $name . '" value="' . e($opt['value']) . '" id="radio_' . $name . '_' . md5($opt['value']) . '"><label class="form-check-label" for="radio_' . $name . '_' . md5($opt['value']) . '">' . e($opt['label']) . '</label></div>';
            }
            $html .= '</div>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'multiselect':
            $options = previewOptions($field);
            $html = '<select class="form-select" name="' . $name . '[]" multiple ' . $required . '>';
            foreach ($options as $opt) {
                $html .= '<option value="' . e($opt['value']) . '">' . e($opt['label']) . '</option>';
            }
            $html .= '</select>';
            return $html . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'email':
            return '<input type="email" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'url':
            return '<input type="url" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'phone':
            return '<input type="tel" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'file':
        case 'image':
            return '<input type="file" class="form-control" name="' . $name . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'relation':
            return '<select class="form-select" name="' . $name . '" ' . $required . '><option value="">' . lang('common.select_options') . '</option><option value="1">Sample related record</option></select>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        case 'password':
            return '<input type="password" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
        default:
            return '<input type="text" class="form-control" name="' . $name . '" placeholder="' . e($placeholder) . '" ' . $required . '>' . ($help ? '<div class="form-text">' . e($help) . '</div>' : '');
    }
}