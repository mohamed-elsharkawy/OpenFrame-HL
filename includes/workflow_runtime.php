<?php
/**
 * OpenFrame — Workflow execution engine (runtime)
 * ------------------------------------------------
 * Starts workflow instances, activates steps, creates tasks, resolves
 * sequential/parallel/conditional routing, applies approval actions with
 * server-side authorization and concurrency guards, and drives the
 * instance lifecycle.
 *
 * Critical state transitions run inside db_transaction() and are protected
 * by conditional UPDATEs (WHERE status = 'pending'), so a task can never be
 * acted upon twice and concurrent submissions are safe.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Ensure built-in automated actions are registered.
 */
workflow_register_default_actions();

/* ==================================================================
 * CONTEXT
 * ================================================================== */

/**
 * Build the evaluation context for an instance (record fields flattened,
 * workflow variables, current user, requester, instance info).
 *
 * @param array $instance
 * @return array
 */
function wf_context(array $instance)
{
    $record = array();
    $recordId = (int) ($instance['record_id'] ?? 0);
    if ($recordId > 0) {
        $full = business_record_get($recordId);
        if ($full) {
            $record = $full;
            unset($record['fields']);
            $fields = isset($full['fields']) && is_array($full['fields']) ? $full['fields'] : array();
            foreach ($fields as $k => $fv) {
                $record[$k] = isset($fv['value']) ? $fv['value'] : null;
            }
        }
    }

    $vars = json_decode((string) ($instance['variables'] ?? ''), true);
    $vars = is_array($vars) ? $vars : array();

    $requester = null;
    $requesterId = (int) ($record['created_by'] ?? 0);
    if ($requesterId > 0) {
        $requester = db_find('users', $requesterId);
    }

    return array(
        'record'      => $record,
        'record_id'   => $recordId,
        'entity_type' => isset($record['entity_type']) && is_array($record['entity_type'])
            ? $record['entity_type']['slug']
            : null,
        'vars'        => $vars,
        'user'        => current_user() ? current_user() : array(),
        'user_id'     => current_user() ? (int) current_user()['id'] : 0,
        'requester'   => $requester,
        'requester_id'=> $requesterId,
        'instance'    => array('id' => (int) $instance['id'], 'status' => $instance['status']),
        'instance_id' => (int) $instance['id'],
    );
}

/**
 * Load + cache a definition document for a version.
 *
 * @param int $versionId
 * @return array
 */
function wf_definition_for_version($versionId)
{
    static $cache = array();
    $versionId = (int) $versionId;
    if (!isset($cache[$versionId])) {
        $version = workflow_version_get($versionId);
        $definition = $version ? json_decode((string) $version['definition'], true) : array();
        $cache[$versionId] = is_array($definition) ? $definition : array();
    }
    return $cache[$versionId];
}

/**
 * Cached definition for an instance row.
 *
 * @param array $instance
 * @return array
 */
function wf_instance_definition(array $instance)
{
    return wf_definition_for_version((int) $instance['version_id']);
}

/**
 * The step definition for an instance + step key.
 *
 * @param array  $instance
 * @param string $stepKey
 * @return array|null
 */
function wf_step_definition(array $instance, $stepKey)
{
    $def = wf_instance_definition($instance);
    $steps = isset($def['steps']) && is_array($def['steps']) ? $def['steps'] : array();
    return isset($steps[$stepKey]) ? $steps[$stepKey] : null;
}

/* ==================================================================
 * INSTANCES
 * ================================================================== */

/**
 * Start a workflow instance (pinned to the latest published version).
 *
 * @param string     $workflowSlug
 * @param string|int $entityType   entity type slug or id (may be null)
 * @param int|null   $recordId
 * @param array      $vars         initial workflow variables
 * @param array      $opts         started_by override
 * @return int instance id
 */
function workflow_start($workflowSlug, $entityType = null, $recordId = null, array $vars = array(), array $opts = array())
{
    $pub = workflow_latest_published_by_slug($workflowSlug);
    if (!$pub) {
        throw new RuntimeException("Workflow '$workflowSlug' has no published version.");
    }
    $errors = workflow_validate_definition($pub['definition']);
    if ($errors) {
        throw new RuntimeException('Published workflow is invalid: ' . implode('; ', $errors));
    }

    $entityTypeId = null;
    if ($entityType !== null && $entityType !== '') {
        $type = is_numeric($entityType) ? business_entity_type_get((int) $entityType) : business_entity_type_by_slug((string) $entityType);
        $entityTypeId = $type ? (int) $type['id'] : null;
    }

    $startedBy = isset($opts['started_by'])
        ? (int) $opts['started_by']
        : (current_user() ? (int) current_user()['id'] : null);

    $instanceId = db_transaction(function () use ($pub, $entityTypeId, $recordId, $vars, $startedBy) {
        $instanceId = db_insert('workflow_instances', array(
            'workflow_id'    => (int) $pub['workflow']['id'],
            'version_id'     => (int) $pub['version']['id'],
            'entity_type_id' => $entityTypeId,
            'record_id'      => $recordId !== null ? (int) $recordId : null,
            'status'         => 'running',
            'variables'      => json_encode($vars, JSON_UNESCAPED_UNICODE),
            'started_by'     => $startedBy,
            'started_at'     => now(),
            'updated_at'     => now(),
        ));

        $instance = db_find('workflow_instances', (int) $instanceId);

        business_log('workflow.instance', (int) $instanceId, 'started', 'workflow.audit.started',
            array('new_state' => array('status' => 'running')),
            isset($instance['record_id']) ? (int) $instance['record_id'] : null,
            (int) $instanceId);

        business_event('workflow.started', array(
            'instance_id'  => (int) $instanceId,
            'workflow_id'  => (int) $pub['workflow']['id'],
            'workflow'     => $pub['workflow']['slug'],
            'record_id'    => isset($instance['record_id']) ? (int) $instance['record_id'] : null,
            'entity_type_id' => $entityTypeId,
        ));

        $startStep = isset($pub['definition']['start_step']) ? (string) $pub['definition']['start_step'] : 'start';
        wf_activate_step($instance, $startStep);

        return (int) $instanceId;
    });

    return (int) $instanceId;
}

/**
 * Instance status string.
 *
 * @param int $instanceId
 * @return string|null
 */
function workflow_status($instanceId)
{
    $row = db_row('SELECT status FROM ' . db_table('workflow_instances') . ' WHERE id = ? LIMIT 1', array((int) $instanceId));
    return $row ? $row['status'] : null;
}

/**
 * Instance rows (paged) with workflow name.
 *
 * @param array $filters  workflow_id, status, record_id, entity_type_id
 * @param int   $page
 * @param int   $perPage
 * @return array
 */
function workflow_instances(array $filters = array(), $page = 1, $perPage = 20)
{
    $t = db_table('workflow_instances');
    $w = db_table('workflow_definitions');
    $where = array('1 = 1');
    $params = array();

    foreach (array('workflow_id', 'status', 'record_id', 'entity_type_id', 'started_by') as $k) {
        if (isset($filters[$k]) && $filters[$k] !== '') {
            $where[] = 'i.' . db_ident($k) . ' = ?';
            $params[] = $filters[$k];
        }
    }

    $sql = 'SELECT i.*, w.slug AS workflow_slug, w.name_en AS workflow_name_en, w.name_ar AS workflow_name_ar'
        . ' FROM ' . $t . ' i JOIN ' . $w . ' w ON w.id = i.workflow_id'
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY i.started_at DESC';

    return db_paginate($sql, $params, (int) $page, (int) $perPage);
}

/**
 * One instance with workflow name and step executions/tasks counts.
 *
 * @param int $instanceId
 * @return array|null
 */
function workflow_instance_get($instanceId)
{
    $row = db_row(
        'SELECT i.*, w.slug AS workflow_slug, w.name_en AS workflow_name_en, w.name_ar AS workflow_name_ar'
        . ' FROM ' . db_table('workflow_instances') . ' i'
        . ' JOIN ' . db_table('workflow_definitions') . ' w ON w.id = i.workflow_id'
        . ' WHERE i.id = ? LIMIT 1',
        array((int) $instanceId)
    );
    if (!$row) {
        return null;
    }
    $row['variables'] = json_decode((string) $row['variables'], true);
    $row['variables'] = is_array($row['variables']) ? $row['variables'] : array();
    return $row;
}

/**
 * Step executions timeline of an instance.
 *
 * @param int $instanceId
 * @return array
 */
function workflow_step_executions($instanceId)
{
    return db_rows('SELECT * FROM ' . db_table('workflow_step_executions')
        . ' WHERE instance_id = ? ORDER BY id ASC', array((int) $instanceId));
}

/**
 * Cancel an instance (authorization checked in the module/API layer).
 *
 * @param int    $instanceId
 * @param string $comment
 * @return void
 */
function workflow_cancel($instanceId, $comment = '')
{
    $instance = db_find('workflow_instances', (int) $instanceId);
    if (!$instance || in_array($instance['status'], array('completed', 'rejected', 'cancelled'), true)) {
        throw new InvalidArgumentException('Instance cannot be cancelled in its current state.');
    }

    db_transaction(function () use ($instance, $comment) {
        db_update('workflow_instances', array(
            'status'       => 'cancelled',
            'cancelled_by' => current_user() ? (int) current_user()['id'] : null,
            'cancel_reason'=> $comment !== '' ? $comment : null,
            'completed_at' => now(),
            'updated_at'   => now(),
        ), 'id = ?', array((int) $instance['id']));

        db_exec('UPDATE ' . db_table('workflow_tasks') . ' SET status = ?'
            . ' WHERE instance_id = ? AND status = ?',
            array('cancelled', (int) $instance['id'], 'pending'));

        business_log('workflow.instance', (int) $instance['id'], 'cancelled', 'workflow.audit.cancelled',
            array('new_state' => array('status' => 'cancelled'), 'details' => array('comment' => $comment)),
            (int) $instance['record_id'] ?? null, (int) $instance['id']);
    });

    business_event('workflow.cancelled', array(
        'instance_id' => (int) $instance['id'],
        'workflow_id' => (int) $instance['workflow_id'],
        'record_id'   => (int) $instance['record_id'] ?? null,
    ));
}

/**
 * Suspend / resume an instance.
 *
 * @param int $instanceId
 * @param bool $suspend
 * @return void
 */
function workflow_suspend($instanceId, $suspend = true)
{
    db_update('workflow_instances', array(
        'status'     => $suspend ? 'suspended' : 'running',
        'updated_at' => now(),
    ), 'id = ?', array((int) $instanceId));
}

/**
 * Resume a suspended instance.
 *
 * @param int $instanceId
 * @return void
 */
function workflow_resume($instanceId)
{
    workflow_suspend($instanceId, false);
}

/* ==================================================================
 * STEP ACTIVATION
 * ================================================================== */

/**
 * Activate a step: create/find its execution and run it by type.
 *
 * @param array  $instance
 * @param string $stepKey
 * @return void
 */
function wf_activate_step(array $instance, $stepKey)
{
    $step = wf_step_definition($instance, $stepKey);
    if (!$step) {
        wf_log((int) $instance['id'], 'error', "Step '$stepKey' not found in definition");
        wf_finish_instance($instance, 'failed');
        return;
    }
    $type = (string) ($step['type'] ?? '');

    // Reuse an existing execution row if the step is entered again (loops),
    // otherwise create a new one.
    $execution = db_row('SELECT * FROM ' . db_table('workflow_step_executions')
        . ' WHERE instance_id = ? AND step_key = ? LIMIT 1', array((int) $instance['id'], $stepKey));
    if ($execution) {
        db_update('workflow_step_executions', array(
            'status'     => 'active',
            'step_type'  => $type,
            'entered_at' => now(),
            'exited_at'  => null,
            'data'       => $execution['data'],
        ), 'id = ?', array((int) $execution['id']));
        $executionId = (int) $execution['id'];
    } else {
        $executionId = db_insert('workflow_step_executions', array(
            'instance_id' => (int) $instance['id'],
            'step_key'    => $stepKey,
            'step_type'   => $type,
            'status'      => 'active',
            'entered_at'  => now(),
            'data'        => null,
        ));
    }

    switch ($type) {
        case 'start':
            wf_complete_step($executionId, 'completed', array('auto' => true));
            break;

        case 'end':
            wf_complete_step($executionId, 'completed', array('auto' => true));
            break;

        case 'approval':
        case 'review':
        case 'input':
            wf_create_human_tasks($instance, $step, $stepKey, $executionId);
            break;

        case 'assignment':
            wf_create_human_tasks($instance, $step, $stepKey, $executionId, 'assignment');
            break;

        case 'notification':
            wf_run_notification($instance, $step);
            wf_complete_step($executionId, 'completed', array('auto' => true));
            break;

        case 'action':
            wf_run_actions($instance, $step, $executionId);
            break;

        case 'branch':
            wf_run_branch($instance, $step, $stepKey, $executionId);
            break;

        case 'parallel':
            wf_run_parallel($instance, $step, $stepKey, $executionId);
            break;

        case 'wait':
            wf_run_wait($instance, $step, $executionId);
            break;

        case 'webhook':
            wf_run_webhook($instance, $step, $executionId);
            break;

        default:
            wf_log((int) $instance['id'], 'error', "Unhandled step type '$type'");
            wf_complete_step($executionId, 'failed', array('auto' => true));
            break;
    }
}

/**
 * Create task(s) for a human step (approval/review/input/assignment).
 * Multiple assignees → parallel tasks with a completion policy.
 *
 * @param array  $instance
 * @param array  $step
 * @param string $stepKey
 * @param int    $executionId
 * @param string $taskType
 * @return void
 */
function wf_create_human_tasks(array $instance, array $step, $stepKey, $executionId, $taskType = null)
{
    $taskType = $taskType !== null ? $taskType : (string) ($step['type'] ?? 'approval');
    $assignee = isset($step['assignee']) && is_array($step['assignee']) ? $step['assignee'] : array('type' => 'user', 'value' => '', 'fallback' => '');
    $resolved = workflow_resolve_approvers($assignee, wf_context($instance));

    if ($resolved['auto']) {
        // No eligible approver and fallback = auto approve: skip the step.
        wf_log((int) $instance['id'], 'info', "Step '$stepKey': no approver, auto-approved (fallback policy).");
        wf_complete_step($executionId, 'approved', array('auto' => true));
        return;
    }

    if (empty($resolved['ids'])) {
        // No approver and no fallback: pause the instance instead of losing it.
        db_update('workflow_instances', array('status' => 'suspended', 'updated_at' => now()), 'id = ?', array((int) $instance['id']));
        db_update('workflow_step_executions', array('status' => 'failed'), 'id = ?', array($executionId));
        wf_log((int) $instance['id'], 'warning', "Step '$stepKey': no eligible approver — instance suspended.");
        return;
    }

    $context = wf_context($instance);
    $dueHours = (int) ($step['due'] ?? 0);
    $dueAt = $dueHours > 0 ? date('Y-m-d H:i:s', time() + $dueHours * 3600) : null;
    $titleEn = (string) ($step['title_en'] ?? $stepKey);
    $titleAr = (string) ($step['title_ar'] ?? '');
    $description = (string) ($step['description'] ?? '');

    foreach ($resolved['ids'] as $uid) {
        $taskId = db_insert('workflow_tasks', array(
            'instance_id'       => (int) $instance['id'],
            'step_execution_id' => $executionId,
            'task_type'         => in_array($taskType, array('approval', 'review', 'assignment', 'input'), true) ? $taskType : 'approval',
            'title_en'          => $titleEn,
            'title_ar'          => $titleAr,
            'description'       => $description !== '' ? $description : null,
            'assignee_type'     => (string) ($assignee['type'] ?? 'user'),
            'assignee_value'    => (string) ($assignee['value'] ?? ''),
            'assigned_user_id'  => (int) $uid,
            'assigned_by'       => current_user() ? (int) current_user()['id'] : null,
            'status'            => 'pending',
            'due_at'            => $dueAt,
            'created_at'        => now(),
        ));

        business_log('workflow.task', $taskId, 'assigned', 'workflow.audit.task_assigned',
            array('new_state' => array('assigned_user_id' => (int) $uid)),
            isset($instance['record_id']) ? (int) $instance['record_id'] : null,
            (int) $instance['id'], $taskId);

        notify_user($uid, 'task.assigned', $titleEn, $titleAr,
            $description !== '' ? $description : $titleEn,
            $description !== '' ? $description : $titleAr,
            array('task_id' => $taskId, 'instance_id' => (int) $instance['id'], 'record_id' => isset($instance['record_id']) ? (int) $instance['record_id'] : null));

        business_event('task.assigned', array(
            'task_id'      => $taskId,
            'instance_id'  => (int) $instance['id'],
            'assigned_user_id' => (int) $uid,
        ));
    }
}

/**
 * Notification step: notify configured recipient(s), then complete.
 *
 * @param array $instance
 * @param array $step
 * @return void
 */
function wf_run_notification(array $instance, array $step)
{
    $context = wf_context($instance);
    $recipient = isset($step['recipient']) && is_array($step['recipient']) ? $step['recipient'] : array('type' => 'creator', 'value' => '');
    $resolved = workflow_resolve_approvers($recipient, $context);
    $titleEn = (string) ($step['title_en'] ?? of_engine_lang('en', 'notify.workflow_notification', 'Workflow notification'));
    $titleAr = (string) ($step['title_ar'] ?? of_engine_lang('ar', 'notify.workflow_notification', 'Workflow notification'));
    $messageEn = (string) ($step['message_en'] ?? $titleEn);
    $messageAr = (string) ($step['message_ar'] ?? $titleAr);

    $targets = $resolved['ids'];
    if (empty($targets) && !empty($step['to'])) {
        $targets = array((int) $step['to']);
    }
    foreach ($targets as $uid) {
        notify_user($uid, 'workflow.notification', $titleEn, $titleAr, $messageEn, $messageAr,
            array('instance_id' => (int) $instance['id'], 'record_id' => isset($instance['record_id']) ? (int) $instance['record_id'] : null));
    }
}

/**
 * Automated action step. Runs registered actions; if any tasks were created
 * the step stays open until they resolve, otherwise it completes.
 *
 * @param array $instance
 * @param array $step
 * @param int   $executionId
 * @return void
 */
function wf_run_actions(array $instance, array $step, $executionId)
{
    $actions = isset($step['actions']) && is_array($step['actions']) ? $step['actions'] : array();
    $context = wf_context($instance);
    $merged = array();
    $createdTasks = array();
    $maxAttempts = max(1, (int) ($step['retry'] ?? 1));

    foreach ($actions as $a) {
        if (!is_array($a)) {
            continue;
        }
        $key = (string) ($a['action'] ?? '');
        $params = isset($a['params']) && is_array($a['params']) ? $a['params'] : array();
        $attempt = 0;
        $result = null;
        while (true) {
            $attempt++;
            try {
                $result = workflow_run_action($key, $params, $context);
                break;
            } catch (Throwable $ex) {
                if ($attempt >= $maxAttempts) {
                    wf_log((int) $instance['id'], 'error', "Automated action '$key' failed after $attempt attempt(s): " . $ex->getMessage());
                    db_update('workflow_instances', array('status' => 'failed', 'updated_at' => now()), 'id = ?', array((int) $instance['id']));
                    db_update('workflow_step_executions', array('status' => 'failed'), 'id = ?', array($executionId));
                    return;
                }
                wf_log((int) $instance['id'], 'warning', "Automated action '$key' failed (attempt $attempt/$maxAttempts): " . $ex->getMessage());
            }
        }
        if (isset($result['vars']) && is_array($result['vars'])) {
            $merged = array_merge($merged, $result['vars']);
        }
        if (isset($result['tasks']) && is_array($result['tasks'])) {
            foreach ($result['tasks'] as $t) {
                $taskId = db_insert('workflow_tasks', array(
                    'instance_id'       => (int) $instance['id'],
                    'step_execution_id' => $executionId,
                    'task_type'         => 'assignment',
                    'title_en'          => (string) ($t['title_en'] ?? of_engine_lang('en', 'notify.action_required', 'Action required')),
                    'title_ar'          => (string) ($t['title_ar'] ?? of_engine_lang('ar', 'notify.action_required', 'Action required')),
                    'assignee_type'     => (string) ($t['assignee_type'] ?? 'user'),
                    'assignee_value'    => (string) ($t['assignee_value'] ?? ''),
                    'assigned_user_id'  => (int) ($t['assigned_user_id'] ?? 0),
                    'assigned_by'       => current_user() ? (int) current_user()['id'] : null,
                    'status'            => 'pending',
                    'due_at'            => isset($t['due_at']) ? $t['due_at'] : null,
                    'created_at'        => now(),
                ));
                $createdTasks[] = $taskId;
                notify_user((int) ($t['assigned_user_id'] ?? 0), 'task.assigned',
                    (string) ($t['title_en'] ?? of_engine_lang('en', 'notify.action_required', 'Action required')),
                    (string) ($t['title_ar'] ?? of_engine_lang('ar', 'notify.action_required', 'Action required')),
                    '', '', array('task_id' => $taskId, 'instance_id' => (int) $instance['id']));
            }
        }
    }

    if ($merged) {
        $instanceRow = db_find('workflow_instances', (int) $instance['id']);
        $vars = json_decode((string) $instanceRow['variables'], true);
        $vars = is_array($vars) ? $vars : array();
        $vars = array_merge($vars, $merged);
        db_update('workflow_instances', array('variables' => json_encode($vars, JSON_UNESCAPED_UNICODE), 'updated_at' => now()), 'id = ?', array((int) $instance['id']));
    }

    if ($createdTasks) {
        // Step stays active until the created tasks are resolved.
        return;
    }
    wf_complete_step($executionId, 'completed', array('auto' => true));
}

/**
 * Branch step: evaluate transitions, activate the passing target(s), complete.
 *
 * @param array  $instance
 * @param array  $step
 * @param string $stepKey
 * @param int    $executionId
 * @return void
 */
function wf_run_branch(array $instance, array $step, $stepKey, $executionId)
{
    $transitions = isset($step['transitions']) && is_array($step['transitions']) ? $step['transitions'] : array();
    $context = wf_context($instance);
    $chosen = array();

    foreach ($transitions as $tr) {
        if (!empty($tr['condition']) && is_array($tr['condition'])) {
            if (rules_evaluate($tr['condition'], $context)) {
                $chosen[] = (string) ($tr['to'] ?? '');
            }
        } elseif (!empty($tr['to'])) {
            $chosen[] = (string) $tr['to']; // unconditional branch target
        }
    }

    if (!$chosen) {
        wf_log((int) $instance['id'], 'warning', "Branch step '{$stepKey}': no condition matched — completing without routing.");
    }

    db_update('workflow_step_executions', array('status' => 'completed', 'exited_at' => now(),
        'data' => json_encode(array('routed' => $chosen), JSON_UNESCAPED_UNICODE)), 'id = ?', array($executionId));

    business_log('workflow.instance', (int) $instance['id'], 'branch', 'workflow.audit.branch',
        array('details' => array('routed' => $chosen)), null, (int) $instance['id']);

    foreach ($chosen as $to) {
        wf_activate_step($instance, $to);
    }
}

/**
 * Parallel step: activate all branches; join happens as branches complete.
 *
 * @param array  $instance
 * @param array  $step
 * @param string $stepKey
 * @param int    $executionId
 * @return void
 */
function wf_run_parallel(array $instance, array $step, $stepKey, $executionId)
{
    $branches = isset($step['branches']) && is_array($step['branches']) ? $step['branches'] : array();
    db_update('workflow_step_executions', array('data' => json_encode(array(
        'branches' => $branches,
        'completion' => isset($step['completion']) ? $step['completion'] : array('policy' => 'all', 'min_approvals' => 1),
    ), JSON_UNESCAPED_UNICODE)), 'id = ?', array($executionId));

    foreach ($branches as $b) {
        $bExecution = db_insert('workflow_step_executions', array(
            'instance_id' => (int) $instance['id'],
            'step_key'    => (string) $b,
            'step_type'   => 'parallel_branch',
            'status'      => 'active',
            'entered_at'  => now(),
            'data'        => json_encode(array('parent_execution_id' => $executionId), JSON_UNESCAPED_UNICODE),
        ));
        // Mark the branch execution as a child and activate the branch step normally.
        $childDef = wf_step_definition($instance, (string) $b);
        if ($childDef) {
            wf_activate_step($instance, (string) $b);
        } else {
            db_update('workflow_step_executions', array('status' => 'completed', 'exited_at' => now()), 'id = ?', array($bExecution));
        }
    }
}

/**
 * Wait step: park the instance until the configured time.
 *
 * @param array $instance
 * @param array $step
 * @param int   $executionId
 * @return void
 */
function wf_run_wait(array $instance, array $step, $executionId)
{
    $hours = (int) ($step['hours'] ?? 0);
    $until = isset($step['until']) ? strtotime((string) $step['until']) : false;
    $dueAt = $until !== false ? date('Y-m-d H:i:s', $until) : date('Y-m-d H:i:s', time() + ($hours > 0 ? $hours * 3600 : 3600));

    db_update('workflow_step_executions', array('status' => 'waiting', 'data' => json_encode(array('due_at' => $dueAt), JSON_UNESCAPED_UNICODE)), 'id = ?', array($executionId));
    db_update('workflow_instances', array('status' => 'waiting', 'updated_at' => now()), 'id = ?', array((int) $instance['id']));
}

/**
 * Webhook step: call the registered API adapter, then complete.
 *
 * @param array $instance
 * @param array $step
 * @param int   $executionId
 * @return void
 */
function wf_run_webhook(array $instance, array $step, $executionId)
{
    $adapter = $GLOBALS['of_workflow_api_adapter'] ?? null;
    $params = isset($step['request']) && is_array($step['request']) ? $step['request'] : array();
    $context = wf_context($instance);
    try {
        if (is_callable($adapter)) {
            $result = call_user_func($adapter, $params, $context);
            wf_log((int) $instance['id'], 'info', 'Webhook step executed.', array('result' => $result));
        } else {
            wf_log((int) $instance['id'], 'warning', 'Webhook step skipped: no API adapter registered.');
        }
        wf_complete_step($executionId, 'completed', array('auto' => true));
    } catch (Throwable $ex) {
        wf_log((int) $instance['id'], 'error', 'Webhook step failed: ' . $ex->getMessage());
        db_update('workflow_instances', array('status' => 'failed', 'updated_at' => now()), 'id = ?', array((int) $instance['id']));
        db_update('workflow_step_executions', array('status' => 'failed'), 'id = ?', array($executionId));
    }
}

/* ==================================================================
 * STEP COMPLETION + ROUTING
 * ================================================================== */

/**
 * Mark a step execution completed and route onwards (or finish the instance
 * for end steps). Child branch executions only check the parallel join.
 *
 * @param int    $executionId
 * @param string $result      completed|approved|rejected|returned|skipped|failed
 * @param array  $extra
 * @return void
 */
function wf_complete_step($executionId, $result, array $extra = array())
{
    $execution = db_find('workflow_step_executions', (int) $executionId);
    if (!$execution) {
        return;
    }
    $instance = db_find('workflow_instances', (int) $execution['instance_id']);
    if (!$instance) {
        return;
    }

    $data = json_decode((string) $execution['data'], true);
    $data = is_array($data) ? $data : array();
    $data['result'] = $result;
    if (isset($extra['auto'])) {
        $data['auto'] = true;
    }

    db_update('workflow_step_executions', array(
        'status'   => $result === 'failed' ? 'failed' : 'completed',
        'exited_at'=> now(),
        'data'     => json_encode($data, JSON_UNESCAPED_UNICODE),
    ), 'id = ?', array((int) $executionId));

    $step = wf_step_definition($instance, (string) $execution['step_key']);
    $type = $step ? (string) ($step['type'] ?? '') : (string) $execution['step_type'];

    business_log('workflow.instance', (int) $instance['id'], 'step_completed', 'workflow.audit.step_completed',
        array('details' => array('step' => $execution['step_key'], 'result' => $result)), null, (int) $instance['id']);

    business_event('workflow.step.completed', array(
        'instance_id' => (int) $instance['id'],
        'step'        => $execution['step_key'],
        'result'      => $result,
    ));

    // End step -> finish instance.
    if ($type === 'end') {
        $outcome = $step ? (string) ($step['outcome'] ?? 'completed') : 'completed';
        wf_finish_instance($instance, $outcome);
        return;
    }

    // Child of a parallel group -> check the join; do not route the branch itself.
    $parentId = isset($data['parent_execution_id']) ? (int) $data['parent_execution_id'] : 0;
    if ($parentId > 0) {
        wf_check_parallel_join($parentId);
        return;
    }

    wf_advance_from_step($instance, (string) $execution['step_key'], $result);
}

/**
 * Route from a completed step through its transitions (conditions respected).
 *
 * @param array  $instance
 * @param string $stepKey
 * @param string $result
 * @return void
 */
function wf_advance_from_step(array $instance, $stepKey, $result)
{
    $step = wf_step_definition($instance, $stepKey);
    $transitions = $step && isset($step['transitions']) && is_array($step['transitions'])
        ? $step['transitions'] : array();

    $matched = array();
    $fallback = array();
    // Runtime results are past tense ("approved"), while designers may store
    // the trigger as the action name ("approve"). Treat both as equivalent.
    $aliases = array(
        'approve' => 'approved',
        'reject'  => 'rejected',
        'return'  => 'returned',
        'skip'    => 'skipped',
    );
    foreach ($transitions as $tr) {
        $on = (string) ($tr['on'] ?? 'complete');
        $normalized = isset($aliases[$on]) ? $aliases[$on] : $on;
        if ($normalized === $result || $on === $result) {
            $matched[] = $tr;
        } elseif ($on === 'default') {
            $fallback[] = $tr;
        } elseif ($on === 'complete' && in_array($result, array('completed', 'approved', 'rejected', 'returned', 'skipped'), true)) {
            $matched[] = $tr;
        }
    }
    if (!$matched) {
        $matched = $fallback;
    }
    if (!$matched) {
        wf_log((int) $instance['id'], 'warning', "Step '$stepKey': no outgoing transition for result '$result'.");
        return;
    }

    $context = wf_context($instance);
    foreach ($matched as $tr) {
        if (!empty($tr['condition']) && is_array($tr['condition'])) {
            if (!rules_evaluate($tr['condition'], $context)) {
                continue;
            }
        }
        $to = (string) ($tr['to'] ?? '');
        if ($to !== '') {
            wf_activate_step($instance, $to);
        }
    }
}

/**
 * Check whether a parallel join is satisfied; when it is, complete the
 * parallel execution and route onwards.
 *
 * @param int $parallelExecutionId
 * @return void
 */
function wf_check_parallel_join($parallelExecutionId)
{
    $parallel = db_find('workflow_step_executions', (int) $parallelExecutionId);
    if (!$parallel) {
        return;
    }
    $data = json_decode((string) $parallel['data'], true);
    $data = is_array($data) ? $data : array();
    $branches = isset($data['branches']) ? $data['branches'] : array();
    $completion = isset($data['completion']) && is_array($data['completion']) ? $data['completion'] : array('policy' => 'all', 'min_approvals' => 1);
    $policy = (string) ($completion['policy'] ?? 'all');
    $min = (int) ($completion['min_approvals'] ?? 1);

    $instance = db_find('workflow_instances', (int) $parallel['instance_id']);

    $completed = 0;
    $total = 0;
    foreach ($branches as $b) {
        $row = db_row('SELECT status FROM ' . db_table('workflow_step_executions')
            . ' WHERE instance_id = ? AND step_key = ? LIMIT 1', array((int) $parallel['instance_id'], (string) $b));
        if (!$row) {
            continue;
        }
        $total++;
        if ($row['status'] === 'completed') {
            $completed++;
        }
    }

    $join = false;
    if ($policy === 'any') {
        $join = $completed > 0;
    } elseif ($policy === 'min') {
        $join = $completed >= $min;
    } else {
        $join = $total > 0 && $completed >= $total;
    }

    if ($join && $instance) {
        // A parallel group is satisfied: cancel tasks that are still pending in
        // sibling branches so they do not linger in assignees' inboxes.
        $branchKeys = array();
        foreach ($branches as $b) {
            $branchKeys[] = (string) $b;
        }
        if ($branchKeys) {
            $in = implode(',', array_fill(0, count($branchKeys), '?'));
            db_exec(
                'UPDATE ' . db_table('workflow_step_executions')
                . ' SET status = ?, exited_at = ? WHERE instance_id = ? AND step_key IN (' . $in . ')'
                . ' AND status IN (?, ?)',
                array_merge(array('skipped', now(), (int) $parallel['instance_id']), $branchKeys, array('active', 'pending'))
            );
            $pending = db_rows(
                'SELECT tk.* FROM ' . db_table('workflow_tasks') . ' tk'
                . ' JOIN ' . db_table('workflow_step_executions') . ' e ON e.id = tk.step_execution_id'
                . ' WHERE e.instance_id = ? AND e.step_key IN (' . $in . ') AND tk.status = ?',
                array_merge(array((int) $parallel['instance_id']), $branchKeys, array('pending'))
            );
            if ($pending) {
                wf_cancel_sibling_tasks($pending, 'skipped');
            }
        }
        wf_complete_step((int) $parallel['id'], 'completed', array('auto' => true));
    }
}

/**
 * Finish an instance with a final status and fire completion events.
 *
 * @param array  $instance
 * @param string $status  completed | rejected | cancelled | failed
 * @return void
 */
function wf_finish_instance(array $instance, $status)
{
    $status = in_array($status, array('completed', 'rejected', 'cancelled', 'failed'), true) ? $status : 'completed';

    db_update('workflow_instances', array(
        'status'       => $status,
        'completed_at' => now(),
        'updated_at'   => now(),
    ), 'id = ?', array((int) $instance['id']));

    business_log('workflow.instance', (int) $instance['id'], $status, 'workflow.audit.' . $status,
        array('new_state' => array('status' => $status)), null, (int) $instance['id']);

    $event = 'workflow.completed';
    if ($status === 'rejected') {
        $event = 'workflow.rejected';
    } elseif ($status === 'cancelled') {
        $event = 'workflow.cancelled';
    } elseif ($status === 'failed') {
        $event = 'workflow.failed';
    }

    business_event($event, array(
        'instance_id' => (int) $instance['id'],
        'workflow_id' => (int) $instance['workflow_id'],
        'record_id'   => (int) $instance['record_id'] ?? null,
        'status'      => $status,
    ));

    // Notify the requester about the outcome.
    $workflow = workflow_definition_get((int) $instance['workflow_id']);
    $nameEn = $workflow ? $workflow['name_en'] : 'Workflow';
    $nameAr = $workflow && $workflow['name_ar'] !== '' ? $workflow['name_ar'] : $nameEn;
    $requesterId = (int) ($instance['started_by'] ?? 0);
    if ($requesterId > 0) {
        if ($status === 'completed') {
            notify_user(
                $requesterId,
                'workflow.completed',
                of_engine_lang('en', 'notify.workflow_completed', 'Workflow completed'),
                of_engine_lang('ar', 'notify.workflow_completed', 'Workflow completed'),
                of_engine_lang('en', 'notify.workflow_completed_body', 'Workflow "{name}" has completed.', array('{name}' => $nameEn)),
                of_engine_lang('ar', 'notify.workflow_completed_body', 'Workflow "{name}" has completed.', array('{name}' => $nameAr)),
                array('instance_id' => (int) $instance['id'])
            );
        } elseif ($status === 'rejected') {
            notify_user(
                $requesterId,
                'workflow.rejected',
                of_engine_lang('en', 'notify.workflow_rejected', 'Workflow rejected'),
                of_engine_lang('ar', 'notify.workflow_rejected', 'Workflow rejected'),
                of_engine_lang('en', 'notify.workflow_rejected_body', 'Workflow "{name}" was rejected.', array('{name}' => $nameEn)),
                of_engine_lang('ar', 'notify.workflow_rejected_body', 'Workflow "{name}" was rejected.', array('{name}' => $nameAr)),
                array('instance_id' => (int) $instance['id'])
            );
        }
    }
}

/**
 * Check whether a human step's tasks satisfy its completion policy; when
 * done, complete the step execution with the aggregated result.
 *
 * @param int $executionId
 * @return void
 */
function wf_check_step_completion($executionId)
{
    $execution = db_find('workflow_step_executions', (int) $executionId);
    if (!$execution || $execution['status'] === 'completed') {
        return;
    }
    $instance = db_find('workflow_instances', (int) $execution['instance_id']);
    if (!$instance) {
        return;
    }
    $step = wf_step_definition($instance, (string) $execution['step_key']);
    $type = $step ? (string) ($step['type'] ?? '') : (string) $execution['step_type'];

    $tasks = db_rows('SELECT * FROM ' . db_table('workflow_tasks')
        . ' WHERE step_execution_id = ? ORDER BY id', array((int) $executionId));

    if (!$tasks) {
        return;
    }

    $done = false;
    $result = 'completed';

    if (in_array($type, array('approval', 'review'), true)) {
        $completion = $step && isset($step['completion']) && is_array($step['completion'])
            ? $step['completion'] : array('policy' => 'all', 'min_approvals' => 1);
        $policy = (string) ($completion['policy'] ?? 'all');
        $min = max(1, (int) ($completion['min_approvals'] ?? 1));

        $terminal = 0;
        $approved = 0;
        $rejected = 0;
        $returned = 0;
        $cancelled = 0;
        foreach ($tasks as $t) {
            if (in_array($t['status'], array('approved', 'rejected', 'returned', 'cancelled', 'expired'), true)) {
                $terminal++;
                if ($t['status'] === 'approved') {
                    $approved++;
                } elseif ($t['status'] === 'rejected') {
                    $rejected++;
                } elseif ($t['status'] === 'returned') {
                    $returned++;
                } else {
                    $cancelled++;
                }
            }
        }

        if ($policy === 'any') {
            if ($terminal > 0) {
                $done = true;
                $result = $rejected > 0 ? 'rejected' : ($returned > 0 ? 'returned' : ($approved > 0 ? 'approved' : 'skipped'));
                wf_cancel_sibling_tasks($tasks, $result);
            }
        } elseif ($policy === 'min') {
            if ($approved >= $min) {
                $done = true;
                $result = 'approved';
                wf_cancel_sibling_tasks($tasks, $result);
            } elseif ($rejected > 0 && ($approved + count($tasks) - $terminal) < $min) {
                $done = true;
                $result = 'rejected';
            }
        } else { // all
            if ($terminal >= count($tasks)) {
                $done = true;
                if ($rejected > 0) {
                    $result = 'rejected';
                } elseif ($returned > 0) {
                    $result = 'returned';
                } elseif ($approved >= count($tasks)) {
                    $result = 'approved';
                } else {
                    $result = 'skipped';
                }
            }
        }
    } else {
        // assignment / input / action-created tasks: done when all terminal
        $terminal = 0;
        foreach ($tasks as $t) {
            if (in_array($t['status'], array('completed', 'approved', 'rejected', 'returned', 'cancelled', 'expired'), true)) {
                $terminal++;
            }
        }
        if ($terminal >= count($tasks)) {
            $done = true;
            $result = 'completed';
        }
    }

    if ($done) {
        wf_complete_step((int) $executionId, $result);
    }
}

/**
 * Cancel remaining pending tasks of a step once the policy is satisfied.
 *
 * @param array  $tasks
 * @param string $result
 * @return void
 */
function wf_cancel_sibling_tasks(array $tasks, $result)
{
    foreach ($tasks as $t) {
        if ($t['status'] !== 'pending') {
            continue;
        }
        db_update('workflow_tasks', array(
            'status'       => 'cancelled',
            'completed_at' => now(),
            'result'       => $result,
        ), 'id = ?', array((int) $t['id']));
        db_insert('workflow_task_actions', array(
            'task_id'    => (int) $t['id'],
            'user_id'    => null,
            'action'     => 'cancel',
            'comment'    => lang('tasks.superseded_comment', 'Superseded by the step completion policy.'),
            'created_at' => now(),
        ));
    }
}

/* ==================================================================
 * TASKS
 * ================================================================== */

/**
 * Effective assignee of a task (takes the most recent delegate/reassign
 * action into account).
 *
 * @param array $task
 * @return int|null
 */
function wf_task_effective_assignee(array $task)
{
    $row = db_row('SELECT data FROM ' . db_table('workflow_task_actions')
        . ' WHERE task_id = ? AND action IN (\'delegate\', \'reassign\') ORDER BY id DESC LIMIT 1',
        array((int) $task['id']));
    if ($row && $row['data']) {
        $data = json_decode((string) $row['data'], true);
        if (is_array($data) && !empty($data['to'])) {
            return (int) $data['to'];
        }
    }

    // Standing delegation: the delegator's responsibilities are handled by
    // the delegatee while the delegation is active.
    if (!empty($task['assigned_user_id'])) {
        $delegatee = of_active_delegatee((int) $task['assigned_user_id']);
        if ($delegatee !== null) {
            return $delegatee;
        }
    }

    return $task['assigned_user_id'] ? (int) $task['assigned_user_id'] : null;
}

/**
 * The current user's task inbox.
 *
 * @param string $scope   pending | completed | overdue | delegated | reassigned_by_me | all
 * @param int    $page
 * @param int    $perPage
 * @return array
 */
function workflow_my_tasks($scope = 'pending', $page = 1, $perPage = 20)
{
    $user = current_user();
    $uid = $user ? (int) $user['id'] : 0;

    $t = db_table('workflow_tasks');
    $i = db_table('workflow_instances');
    $w = db_table('workflow_definitions');
    $where = array('1 = 1');
    $params = array();

    if ($scope === 'delegated') {
        $where[] = 'tk.assigned_user_id = ?';
        $params[] = $uid;
        $where[] = 'EXISTS (SELECT 1 FROM ' . db_table('workflow_task_actions') . ' ta'
            . ' WHERE ta.task_id = tk.id AND ta.action IN (\'delegate\', \'reassign\')'
            . ' AND ta.data LIKE ?)';
        $params[] = '%"to":' . $uid . '%';
        $where[] = "tk.status = 'pending'";
    } elseif ($scope === 'reassigned_by_me') {
        $where[] = 'EXISTS (SELECT 1 FROM ' . db_table('workflow_task_actions') . ' ta'
            . ' WHERE ta.task_id = tk.id AND ta.action = \'reassign\' AND ta.user_id = ?)';
        $params[] = $uid;
    } elseif ($scope === 'delegated_to_me') {
        $where[] = "tk.status = 'pending'";
        $where[] = 'EXISTS (SELECT 1 FROM ' . db_table('delegations') . ' d'
            . ' WHERE d.delegator_id = tk.assigned_user_id AND d.delegatee_id = ? AND d.status = ?)';
        $params[] = $uid;
        $params[] = 'active';
    } elseif ($scope === 'completed') {
        $where[] = 'tk.assigned_user_id = ?';
        $params[] = $uid;
        $where[] = "tk.status IN ('approved','rejected','returned','completed','cancelled','expired')";
    } elseif ($scope === 'overdue') {
        $where[] = 'tk.assigned_user_id = ?';
        $params[] = $uid;
        $where[] = "tk.status = 'pending' AND tk.due_at IS NOT NULL AND tk.due_at < ?";
        $params[] = now();
    } elseif ($scope === 'all') {
        $where[] = 'tk.assigned_user_id = ?';
        $params[] = $uid;
    } else {
        // Default "pending": my own tasks plus the ones delegated to me.
        $where[] = "tk.status = 'pending'";
        $where[] = '(tk.assigned_user_id = ?'
            . ' OR EXISTS (SELECT 1 FROM ' . db_table('delegations') . ' d'
            . ' WHERE d.delegator_id = tk.assigned_user_id AND d.delegatee_id = ? AND d.status = ?))';
        $params[] = $uid;
        $params[] = $uid;
        $params[] = 'active';
    }

    $sql = 'SELECT tk.*, i.status AS instance_status, i.record_id,'
        . ' w.slug AS workflow_slug, w.name_en AS workflow_name_en, w.name_ar AS workflow_name_ar'
        . ' FROM ' . $t . ' tk'
        . ' JOIN ' . $i . ' i ON i.id = tk.instance_id'
        . ' JOIN ' . $w . ' w ON w.id = i.workflow_id'
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY tk.priority DESC, tk.created_at DESC';

    return db_paginate($sql, $params, (int) $page, (int) $perPage);
}

/**
 * One task with instance + workflow context.
 *
 * @param int $taskId
 * @return array|null
 */
function workflow_task_get($taskId)
{
    $row = db_row(
        'SELECT tk.*, i.status AS instance_status, i.record_id, i.workflow_id,'
        . ' w.slug AS workflow_slug, w.name_en AS workflow_name_en, w.name_ar AS workflow_name_ar'
        . ' FROM ' . db_table('workflow_tasks') . ' tk'
        . ' JOIN ' . db_table('workflow_instances') . ' i ON i.id = tk.instance_id'
        . ' JOIN ' . db_table('workflow_definitions') . ' w ON w.id = i.workflow_id'
        . ' WHERE tk.id = ? LIMIT 1',
        array((int) $taskId)
    );
    return $row ? $row : null;
}

/**
 * Action history of a task.
 *
 * @param int $taskId
 * @return array
 */
function workflow_task_actions($taskId)
{
    return db_rows(
        'SELECT a.*, u.full_name AS user_name FROM ' . db_table('workflow_task_actions') . ' a'
        . ' LEFT JOIN ' . db_table('users') . ' u ON u.id = a.user_id'
        . ' WHERE a.task_id = ? ORDER BY a.created_at DESC',
        array((int) $taskId)
    );
}

/* ==================================================================
 * TASK ACTIONS (approve/reject/...)
 * ================================================================== */

/**
 * Authorization + duplicate-submission guard for acting on a task.
 * Throws RuntimeException with a safe message on failure.
 *
 * @param int    $taskId
 * @param string $actorUserId
 * @return array  task row
 */
function wf_authorize_task_action($taskId, $actorUserId)
{
    $task = workflow_task_get((int) $taskId);
    if (!$task) {
        throw new RuntimeException('Task not found.');
    }
    if ($task['status'] !== 'pending') {
        throw new RuntimeException('This task has already been acted upon.');
    }
    if ($task['instance_status'] === 'cancelled') {
        throw new RuntimeException('This workflow instance has been cancelled.');
    }

    $assignee = wf_task_effective_assignee($task);
    $allowed = $assignee !== null && (int) $actorUserId === (int) $assignee;
    if (!$allowed) {
        // Evaluate the permission against the acting user, not the session.
        $actor = db_find('users', (int) $actorUserId);
        $allowed = $actor ? of_user_can('workflow.approve', $actor) : false;
    }
    if (!$allowed) {
        throw new RuntimeException('You are not authorized to act on this task.');
    }

    return $task;
}

/**
 * Record an action on a task and update its state (transactional).
 *
 * @param string $action
 * @param int    $taskId
 * @param string $comment
 * @param array  $data
 * @return array  ['task' => ..., 'instance' => ..., 'result' => string]
 */
function wf_task_action($action, $taskId, $comment = '', array $data = array())
{
    $user = current_user();
    if (!$user) {
        throw new RuntimeException('You must be logged in.');
    }
    $actorUserId = (int) $user['id'];

    $task = wf_authorize_task_action($taskId, $actorUserId);
    $instance = db_find('workflow_instances', (int) $task['instance_id']);

    $allowed = array('approve', 'reject', 'return', 'info_request', 'delegate', 'reassign', 'escalate', 'skip', 'complete', 'cancel');
    if (!in_array($action, $allowed, true)) {
        throw new InvalidArgumentException("Unsupported task action '$action'.");
    }

    $statusMap = array(
        'approve' => 'approved', 'reject' => 'rejected', 'return' => 'returned',
        'complete' => 'completed', 'skip' => 'cancelled', 'cancel' => 'cancelled',
    );

    $result = db_transaction(function () use ($action, $task, $taskId, $actorUserId, $comment, $data, $statusMap, $instance) {
        if (in_array($action, array('delegate', 'reassign'), true)) {
            $to = (int) ($data['to'] ?? 0);
            if ($to <= 0) {
                throw new InvalidArgumentException('Target user is required.');
            }
            if (!db_find('users', $to)) {
                throw new InvalidArgumentException('Target user does not exist.');
            }
            $updated = db_update('workflow_tasks', array('assigned_user_id' => $to), 'id = ? AND status = ?', array($taskId, 'pending'));
            if ($updated === 0) {
                throw new RuntimeException('This task has already been acted upon.');
            }
        } elseif ($action === 'info_request') {
            // Task stays pending; the request is recorded in the history.
            $updated = 1;
        } elseif ($action === 'escalate') {
            $updated = db_update('workflow_tasks', array('priority' => 2), 'id = ? AND status = ?', array($taskId, 'pending'));
            if ($updated === 0) {
                throw new RuntimeException('This task has already been acted upon.');
            }
        } else {
            $newStatus = isset($statusMap[$action]) ? $statusMap[$action] : 'pending';
            $updated = db_update('workflow_tasks', array(
                'status'       => $newStatus,
                'completed_at' => now(),
                'completed_by' => $actorUserId,
                'result'       => $action,
                'comment'      => $comment !== '' ? $comment : null,
            ), 'id = ? AND status = ?', array($taskId, 'pending'));
            if ($updated === 0) {
                throw new RuntimeException('This task has already been acted upon.');
            }
        }

        db_insert('workflow_task_actions', array(
            'task_id'    => $taskId,
            'user_id'    => $actorUserId,
            'action'     => $action,
            'comment'    => $comment !== '' ? $comment : null,
            'data'       => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now(),
        ));

        business_log('workflow.task', $taskId, $action, 'workflow.audit.task_' . $action,
            array('new_state' => array('status' => isset($statusMap[$action]) ? $statusMap[$action] : 'pending')),
            isset($instance['record_id']) ? (int) $instance['record_id'] : null,
            (int) $instance['id'], $taskId);

        // After terminal actions, check whether the step is now complete.
        if (isset($statusMap[$action]) && $task['step_execution_id']) {
            wf_check_step_completion((int) $task['step_execution_id']);
        }

        return true;
    });

    // Notifications + events outside the transaction.
    $taskNow = workflow_task_get($taskId);
    $newStatus = $taskNow ? $taskNow['status'] : 'pending';

    if ($action === 'approve') {
        notify_user((int) ($taskNow['assigned_user_id'] ?? 0) === $actorUserId ? 0 : (int) ($taskNow['assigned_user_id'] ?? 0),
            'task.approved',
            of_engine_lang('en', 'notify.task_approved', 'Task approved'),
            of_engine_lang('ar', 'notify.task_approved', 'Task approved'),
            $comment !== '' ? $comment : of_engine_lang('en', 'notify.task_approved_body', 'Approved'),
            $comment !== '' ? $comment : of_engine_lang('ar', 'notify.task_approved_body', 'Approved'),
            array('task_id' => $taskId, 'instance_id' => (int) $instance['id']));
        business_event('workflow.approved', array('task_id' => $taskId, 'instance_id' => (int) $instance['id'], 'record_id' => (int) $instance['record_id'] ?? null));
    } elseif ($action === 'reject') {
        business_event('workflow.rejected', array('task_id' => $taskId, 'instance_id' => (int) $instance['id'], 'record_id' => (int) $instance['record_id'] ?? null));
    }

    business_event('task.completed', array('task_id' => $taskId, 'instance_id' => (int) $instance['id'], 'status' => $newStatus));

    return array('task' => $taskNow, 'instance' => $instance, 'result' => $newStatus);
}

/* ------------------------------------------------------------------ */
/* Public task action API */
/* ------------------------------------------------------------------ */

/**
 * Approve a task (server-side authorization enforced).
 *
 * @param int    $taskId
 * @param string $comment
 * @param array  $data
 * @return array
 */
function workflow_approve($taskId, $comment = '', array $data = array())
{
    return wf_task_action('approve', $taskId, $comment, $data);
}

/**
 * Reject a task.
 */
function workflow_reject($taskId, $comment = '', array $data = array())
{
    return wf_task_action('reject', $taskId, $comment, $data);
}

/**
 * Return a task for correction.
 */
function workflow_return($taskId, $comment = '', array $data = array())
{
    return wf_task_action('return', $taskId, $comment, $data);
}

/**
 * Request additional information (task stays pending).
 */
function workflow_request_info($taskId, $comment = '', array $data = array())
{
    return wf_task_action('info_request', $taskId, $comment, $data);
}

/**
 * Complete an assignment/input task.
 */
function workflow_complete($taskId, $comment = '', array $data = array())
{
    return wf_task_action('complete', $taskId, $comment, $data);
}

/**
 * Skip a task where permitted (maps to cancelled).
 */
function workflow_skip($taskId, $comment = '', array $data = array())
{
    return wf_task_action('skip', $taskId, $comment, $data);
}

/**
 * Delegate a pending task to another user.
 */
function workflow_delegate($taskId, $toUserId, $comment = '', array $data = array())
{
    $data['to'] = (int) $toUserId;
    return wf_task_action('delegate', $taskId, $comment, $data);
}

/**
 * Reassign a pending task to another user.
 */
function workflow_reassign($taskId, $toUserId, $comment = '', array $data = array())
{
    $data['to'] = (int) $toUserId;
    return wf_task_action('reassign', $taskId, $comment, $data);
}

/**
 * Escalate a task (raises priority and notifies admins).
 */
function workflow_escalate($taskId, $comment = '', array $data = array())
{
    $result = wf_task_action('escalate', $taskId, $comment, $data);
    $admins = db_rows("SELECT id FROM " . db_table('users') . " WHERE level IN ('admin','superadmin')");
    foreach ($admins as $a) {
        notify_user((int) $a['id'], 'task.escalated',
            of_engine_lang('en', 'notify.task_escalated', 'Task escalated'),
            of_engine_lang('ar', 'notify.task_escalated', 'Task escalated'),
            of_engine_lang('en', 'notify.task_escalated_body', 'A task has been escalated.'),
            of_engine_lang('ar', 'notify.task_escalated_body', 'A task has been escalated.'),
            array('task_id' => (int) $taskId, 'instance_id' => $result['instance']['id'] ?? null));
    }
    return $result;
}

/* ==================================================================
 * LOG + CRON
 * ================================================================== */

/**
 * Write a runtime diagnostic log row.
 *
 * @param int|null $instanceId
 * @param string   $level
 * @param string   $message
 * @param array    $data
 * @return void
 */
function wf_log($instanceId, $level, $message, array $data = array())
{
    $level = in_array($level, array('debug', 'info', 'warning', 'error'), true) ? $level : 'info';
    db_insert('workflow_logs', array(
        'instance_id' => $instanceId !== null ? (int) $instanceId : null,
        'level'       => $level,
        'message'     => (string) $message,
        'data'        => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
        'created_at'  => now(),
    ));
}

/**
 * Runtime logs of an instance.
 *
 * @param int $instanceId
 * @return array
 */
function workflow_logs($instanceId)
{
    return db_rows('SELECT * FROM ' . db_table('workflow_logs')
        . ' WHERE instance_id = ? ORDER BY id DESC LIMIT 100', array((int) $instanceId));
}

/**
 * Resume expired wait steps (cron).
 *
 * @param int $limit
 * @return int
 */
function wf_process_waits($limit = 50)
{
    $executions = db_rows(
        'SELECT * FROM ' . db_table('workflow_step_executions')
        . ' WHERE status = ? AND instance_id IN (SELECT id FROM ' . db_table('workflow_instances')
        . ' WHERE status = ?) ORDER BY id ASC LIMIT ' . (int) $limit,
        array('waiting', 'waiting')
    );

    $resumed = 0;
    foreach ($executions as $ex) {
        $data = json_decode((string) $ex['data'], true);
        $due = is_array($data) ? (string) ($data['due_at'] ?? '') : '';
        if ($due === '' || strtotime($due) > time()) {
            continue;
        }
        $instance = db_find('workflow_instances', (int) $ex['instance_id']);
        db_update('workflow_instances', array('status' => 'running', 'updated_at' => now()), 'id = ?', array((int) $ex['instance_id']));
        wf_complete_step((int) $ex['id'], 'completed', array('auto' => true));
        $resumed++;
    }
    return $resumed;
}

/**
 * Maximum processing attempts for a queued event before it is marked failed.
 *
 * @return int
 */
function wf_event_max_attempts()
{
    return 3;
}

/**
 * Process the durable event queue: evaluate trigger filters and start
 * workflows (cron). Idempotent — each row is consumed once, and transient
 * failures are retried up to wf_event_max_attempts() before the row is
 * marked failed.
 *
 * @param int $limit
 * @return int
 */
function wf_process_event_queue($limit = 50)
{
    $rows = db_rows(
        'SELECT * FROM ' . db_table('workflow_events')
        . ' WHERE status = ? ORDER BY id ASC LIMIT ' . (int) $limit,
        array('pending')
    );

    $processed = 0;
    foreach ($rows as $row) {
        $payload = json_decode((string) $row['payload'], true);
        $payload = is_array($payload) ? $payload : array();
        $trigger = isset($payload['trigger_id']) ? db_find('workflow_triggers', (int) $payload['trigger_id']) : null;
        $workflowId = isset($payload['workflow_id']) ? (int) $payload['workflow_id'] : 0;
        $context = isset($payload['context']) && is_array($payload['context']) ? $payload['context'] : array();

        $ok = true;
        $error = null;
        try {
            if (!$trigger || (int) $trigger['enabled'] !== 1) {
                $ok = false;
            } elseif ($workflowId <= 0) {
                $ok = false;
            } else {
                $filters = json_decode((string) ($trigger['filters'] ?? ''), true);
                $matched = !is_array($filters) || empty($filters) || rules_evaluate($filters, $context);
                if (!$matched) {
                    // The event was consumed successfully; the trigger filter
                    // simply chose not to start this workflow. Do not retry.
                    $error = 'filter did not match';
                } else {
                    $workflow = workflow_definition_get($workflowId);
                    if (!$workflow) {
                        $ok = false;
                        $error = 'workflow not found';
                    } else {
                        $recordId = isset($context['record_id']) ? (int) $context['record_id'] : null;
                        $entityType = isset($context['entity_type']) ? (string) $context['entity_type'] : null;
                        $vars = array('trigger_event' => $row['event'], 'trigger_payload' => $context);
                        workflow_start($workflow['slug'], $entityType, $recordId, $vars);
                    }
                }
            }
        } catch (Throwable $ex) {
            $ok = false;
            $error = $ex->getMessage();
        }

        $attempts = (int) $row['attempts'] + 1;
        $retry = !$ok && $attempts < wf_event_max_attempts();
        db_update('workflow_events', array(
            'status'       => $ok ? 'processed' : ($retry ? 'pending' : 'failed'),
            'attempts'     => $attempts,
            'last_error'   => $error,
            'processed_at' => $ok || !$retry ? now() : null,
        ), 'id = ?', array((int) $row['id']));

        $processed++;
    }
    return $processed;
}

/**
 * Notify assignees about overdue tasks (cron).
 *
 * @param int $limit
 * @return int
 */
function wf_process_overdue($limit = 100)
{
    $rows = db_rows(
        'SELECT * FROM ' . db_table('workflow_tasks')
        . ' WHERE status = ? AND due_at IS NOT NULL AND due_at < ? ORDER BY due_at ASC LIMIT ' . (int) $limit,
        array('pending', now())
    );

    foreach ($rows as $task) {
        notify_user((int) $task['assigned_user_id'], 'task.overdue',
            of_engine_lang('en', 'notify.task_overdue', 'Task overdue'),
            of_engine_lang('ar', 'notify.task_overdue', 'Task overdue'),
            of_engine_lang('en', 'notify.task_overdue_body', 'Your task is overdue.'),
            of_engine_lang('ar', 'notify.task_overdue_body', 'Your task is overdue.'),
            array('task_id' => (int) $task['id'], 'instance_id' => (int) $task['instance_id']));
    }
    return count($rows);
}
