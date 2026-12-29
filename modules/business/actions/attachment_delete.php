<?php
/**
 * Business / Action: attachment_delete.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();
of_user_can('business.records.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));

$meta = business_attachment_meta((int) input('id'));
business_attachment_delete((int) input('id'));
flash('success', lang('msg.deleted', 'Deleted successfully.'));
redirect(url('index.php?module=business&view=record&id=' . ($meta ? (int) $meta['record_id'] : 0)));
