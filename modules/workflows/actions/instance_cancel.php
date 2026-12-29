<?php
/**
 * Workflows / Action: instance_cancel — cancel a running instance.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    workflow_cancel((int) input('id'), '');
    flash('success', lang('workflow.cancelled', 'Instance cancelled.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=workflows&view=instances'));
