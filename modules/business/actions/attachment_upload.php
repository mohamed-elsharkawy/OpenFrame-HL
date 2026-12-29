<?php
/**
 * Business / Action: attachment_upload.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

$recordId = (int) input('id');
$record = business_record_get($recordId);
if (!$record || !of_entity_type_allowed($record['entity_type'])) {
    abort(404, lang('business.record_not_found', 'Record not found.'));
}
$authUser = current_user();
$allowed = (int) $authUser['id'] === (int) $record['created_by']
    || (int) $record['assigned_to'] === (int) $authUser['id']
    || of_user_can('business.records.manage');
if (!$allowed) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

try {
    if (empty($_FILES['attachment'])) {
        throw new InvalidArgumentException(lang('business.no_file', 'No file uploaded.'));
    }
    business_attachment_add($recordId, $_FILES['attachment']);
    flash('success', lang('business.uploaded', 'File uploaded.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=record&id=' . $recordId));
