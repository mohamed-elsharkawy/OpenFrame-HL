<?php
/**
 * Business / Action: relate — link two records.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    business_relate((int) input('record_id'), (int) input('target_record'), input('rel_type'));
    flash('success', lang('business.related', 'Linked successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=record&id=' . (int) input('record_id')));
