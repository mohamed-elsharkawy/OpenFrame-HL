<?php
/**
 * Workflows / Action: step_delete — remove a step from the working draft.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

$workflowId = (int) input('id');
$stepKey = input('step_key');
$work = wfmod_working_definition($workflowId);
$def = $work['definition'];
if (isset($def['steps'][$stepKey])) {
    unset($def['steps'][$stepKey]);
    // Also remove any transitions pointing to this step
    foreach ($def['steps'] as $k => $s) {
        if (isset($s['transitions']) && is_array($s['transitions'])) {
            $def['steps'][$k]['transitions'] = array_values(array_filter($s['transitions'], function ($tr) use ($stepKey) {
                return ($tr['to'] ?? '') !== $stepKey;
            }));
        }
    }
    wfmod_save_draft_in_place($workflowId, $def);
    flash('success', lang('msg.deleted', 'Deleted successfully.'));
} else {
    flash('danger', lang('workflow.step_not_found', 'Step not found.'));
}
redirect(url('index.php?module=workflows&view=steps&id=' . $workflowId));
