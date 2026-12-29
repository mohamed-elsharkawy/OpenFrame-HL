<?php
/**
 * Business / Action: attachment_download — guarded file delivery.
 * Authorization: record creator, record assignee, or records.manage permission.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

$meta = business_attachment_meta((int) input('id'));
if (!$meta) {
    abort(404, lang('business.attachment_not_found', 'Attachment not found.'));
}
$record = business_record_get((int) $meta['record_id']);
if (!$record) {
    abort(404, lang('business.record_not_found', 'Record not found.'));
}

$user = current_user();
$uid = (int) $user['id'];
$allowed = $uid === (int) $record['created_by']
    || (int) $record['assigned_to'] === $uid
    || of_user_can('business.records.manage');
if (!$allowed) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

$info = business_attachment_path((int) $meta['id']);
if (!$info || !is_file($info['path'])) {
    abort(404, lang('business.attachment_not_found', 'Attachment not found.'));
}

if (!headers_sent()) {
    $downloadName = preg_replace('/[^\w\.\- ]+/u', '_', (string) $info['name']);
    if ($downloadName === null || $downloadName === '') {
        $downloadName = 'download';
    }
    $mime = strtolower((string) $meta['mime']);
    if (!in_array($mime, business_allowed_mimes(), true)) {
        $mime = 'application/octet-stream';
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (int) $meta['size']);
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('X-Content-Type-Options: nosniff');
}
readfile($info['path']);
exit;
