<?php
/**
 * Workflows / Action: step_save — save a step in the working draft.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

$workflowId = (int) input('id');
$origKey = input('orig_key');
$stepKey = input('step_key');
$type = input('step_type');

$assignee = array(
    'type'      => input('assignee_type'),
    'value'     => input('assignee_value'),
    'fallback'  => input('fallback'),
);
$completion = array(
    'policy'         => input('completion_policy'),
    'min_approvals'  => (int) input('min_approvals'),
);

$transitions = array();
$toArr = isset($_POST['tr_to']) && is_array($_POST['tr_to']) ? $_POST['tr_to'] : array();
$onArr = isset($_POST['tr_on']) && is_array($_POST['tr_on']) ? $_POST['tr_on'] : array();
$condArr = isset($_POST['tr_cond']) && is_array($_POST['tr_cond']) ? $_POST['tr_cond'] : array();
for ($i = 0; $i < count($toArr); $i++) {
    $to = trim((string) $toArr[$i]);
    if ($to === '') continue;
    $on = trim((string) ($onArr[$i] ?? 'complete'));
    $cond = trim((string) ($condArr[$i] ?? ''));
    $tr = array('to' => $to, 'on' => $on);
    if ($cond !== '') {
        $parsed = json_decode($cond, true);
        if (is_array($parsed)) {
            $tr['condition'] = $parsed;
        }
    }
    $transitions[] = $tr;
}

$step = array(
    'type'         => $type,
    'title_en'     => input('title_en'),
    'title_ar'     => input('title_ar'),
    'description'  => input('description'),
    'transitions'  => $transitions,
);
if (in_array($type, array('approval', 'review', 'assignment', 'input'), true)) {
    $step['assignee'] = $assignee;
    $step['completion'] = $completion;
    if ($type !== 'input') {
        $step['due'] = (int) input('due');
    }
}
if ($type === 'end') {
    $step['outcome'] = input('outcome');
}
if ($type === 'action') {
    $actionsJson = input('actions_json');
    $parsed = json_decode($actionsJson, true);
    if (is_array($parsed)) {
        $step['actions'] = $parsed;
    }
}
if ($type === 'wait') {
    $step['hours'] = (int) input('hours');
}

try {
    $work = wfmod_working_definition($workflowId);
    $def = $work['definition'];
    if (!isset($def['steps']) || !is_array($def['steps'])) {
        $def['steps'] = array();
    }
    if ($origKey !== '' && $origKey !== $stepKey && isset($def['steps'][$origKey])) {
        unset($def['steps'][$origKey]);
    }
    $def['steps'][$stepKey] = $step;

    wfmod_save_draft_in_place($workflowId, $def);
    flash('success', lang('msg.saved', 'Saved successfully.'));
    redirect(url('index.php?module=workflows&view=steps&id=' . $workflowId . '&edit_step=' . e($stepKey)));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
    redirect(url('index.php?module=workflows&view=steps&id=' . $workflowId . '&edit_step=' . e($origKey !== '' ? $origKey : 'new')));
}
