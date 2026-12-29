<?php
/**
 * Workflows / Action: publish — publish the current draft version.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.publish') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    $vid = workflow_publish((int) input('id'));
    flash('success', lang('workflow.published', 'Workflow published (v' . $vid . ').'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=workflows&view=steps&id=' . (int) input('id')));
