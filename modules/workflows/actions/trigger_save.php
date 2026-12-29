<?php
/**
 * Workflows / Action: trigger_save.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    workflow_trigger_save((int) input('workflow_id'), input('event'));
    flash('success', lang('msg.saved', 'Saved successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=workflows&view=edit&id=' . (int) input('workflow_id')));
