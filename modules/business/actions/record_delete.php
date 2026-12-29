<?php
/**
 * Business / Action: record_delete — soft archive a record.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

$record = business_record_get((int) input('id'));
if (!$record) {
    flash('danger', lang('business.record_not_found', 'Record not found.'));
    redirect(url('index.php?module=business'));
    exit;
}
$typeSlug = $record['entity_type']['slug'] ?? '';

if (!of_entity_type_allowed($record['entity_type']) && !of_user_can('business.records.manage')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

business_record_delete((int) $record['id']);
flash('success', lang('business.record_archived', 'Record archived.'));
redirect(url('index.php?module=business&view=records&type=' . e($typeSlug)));
