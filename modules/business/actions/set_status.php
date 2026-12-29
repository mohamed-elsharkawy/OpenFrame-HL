<?php
/**
 * Business / Action: set_status — change a record's status.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    business_set_status((int) input('id'), input('status'));
    flash('success', lang('msg.saved', 'Saved successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
$record = business_record_get((int) input('id'));
redirect(url('index.php?module=business&view=record&id=' . (int) input('id')));
