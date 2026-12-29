<?php
/**
 * Business / Action: record_save — create or update a business record.
 * Handles dynamic custom fields and file/image uploads.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

$typeSlug = input('type');
$type = business_entity_type_by_slug($typeSlug);
if (!$type) {
    flash('danger', lang('business.type_not_found', 'Entity type not found.'));
    redirect(url('index.php?module=business'));
    exit;
}
if (!of_entity_type_allowed($type)) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

$id = (int) input('id');
$title = input('title');
$values = array();

// Collect custom field values from fields[<key>] (multi-selects arrive as arrays)
if (isset($_POST['fields']) && is_array($_POST['fields'])) {
    foreach ($_POST['fields'] as $key => $val) {
        if (!is_string($key)) {
            continue;
        }
        $values[$key] = is_array($val) ? $val : trim((string) $val);
    }
}

try {
    if ($title === '') {
        throw new InvalidArgumentException(lang('common.required', 'Title is required.'));
    }

    // Required-field validation against the entity definition
    $fields = business_entity_fields((int) $type['id']);
    foreach ($fields as $f) {
        if (!empty($f['is_required'])) {
            $k = $f['field_key'];
            $v = array_key_exists($k, $values) ? $values[$k] : '';
            if (is_array($v)) {
                $v = implode(',', $v);
            }
            if (trim((string) $v) === '') {
                throw new InvalidArgumentException(lang('business.field_required', 'Required field:') . ' ' . e($f['label_en']));
            }
        }
    }

    $opts = array(
        'description' => input('description'),
        'assigned_to' => input('assigned_to'),
        'status_key'  => input('status_key'),
    );

    if ($id > 0) {
        business_record_update($id, $values, $opts);
        $record = business_record_get($id);
    } else {
        $record = business_record_create($type['slug'], $title, $values, $opts);
        $id = (int) $record['id'];
    }

    // File/image custom fields: upload and store the attachment id
    foreach ($fields as $f) {
        if (!in_array($f['field_type'], array('file', 'image'), true)) {
            continue;
        }
        $k = $f['field_key'];
        if (isset($_FILES['field_file_' . $k]) && ($_FILES['field_file_' . $k]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $attId = business_attachment_add($id, $_FILES['field_file_' . $k]);
            business_record_update($id, array($k => (int) $attId), array());
        }
    }

    flash('success', lang('msg.saved', 'Saved successfully.'));
    redirect(url('index.php?module=business&view=record&id=' . $id));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
    redirect(url('index.php?module=business&view=form&type=' . e($typeSlug) . ($id > 0 ? '&id=' . $id : '')));
}
