<?php
/**
 * OpenFrame — Workflow definition engine
 * ---------------------------------------
 * Workflow headers, versioned definition documents, structural validation,
 * publishing, triggers, registered automated actions and dynamic approver
 * resolvers. Execution lives in workflow_runtime.php.
 *
 * A definition document (stored as JSON on workflow_versions.definition):
 *
 *   array(
 *     'start_step' => 'start',
 *     'steps' => array(
 *       'start' => array('type' => 'start', 'title_en' => 'Start', 'transitions' => [...],
 *       'approve' => array(
 *         'type' => 'approval',
 *         'title_en' => 'Manager approval', 'title_ar' => 'موافقة المدير',
 *         'assignee' => array('type' => 'creator_manager', 'value' => '', 'fallback' => 'escalate_admin'),
 *         'completion' => array('policy' => 'all', 'min_approvals' => 1),
 *         'due' => 48,
 *         'transitions' => array(
 *            array('to' => 'end', 'on' => 'approve', 'condition' => null),
 *            array('to' => 'end', 'on' => 'reject', 'condition' => null),
 *         ),
 *       ),
 *       'end' => array('type' => 'end', 'outcome' => 'completed'),
 *     ),
 *   )
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Supported step types.
 *
 * @return array
 */
function workflow_step_types()
{
    return array(
        'start'       => lang('workflow.step_type_start', 'Start'),
        'end'         => lang('workflow.step_type_end', 'End'),
        'approval'    => lang('workflow.step_type_approval', 'Approval'),
        'review'      => lang('workflow.step_type_review', 'Review'),
        'assignment'  => lang('workflow.step_type_assignment', 'Assignment'),
        'notification'=> lang('workflow.step_type_notification', 'Notification'),
        'action'      => lang('workflow.step_type_action', 'Automated action'),
        'branch'      => lang('workflow.step_type_branch', 'Conditional branch'),
        'parallel'    => lang('workflow.step_type_parallel', 'Parallel execution'),
        'wait'        => lang('workflow.step_type_wait', 'Wait / delay'),
        'input'       => lang('workflow.step_type_input', 'User input / form'),
        'webhook'     => lang('workflow.step_type_webhook', 'Webhook / API'),
    );
}

/**
 * Assignee types for human steps.
 *
 * @return array
 */
function workflow_assignee_types()
{
    return array(
        'user'           => lang('workflow.assignee_user', 'Specific user'),
        'creator'        => lang('workflow.assignee_creator', 'Record creator'),
        'creator_manager'=> lang('workflow.assignee_creator_manager', 'Creator\u2019s manager'),
        'record_owner'   => lang('workflow.assignee_record_owner', 'Record owner / assignee'),
        'role'           => lang('workflow.assignee_role', 'User role'),
        'group'          => lang('workflow.assignee_group', 'User group'),
        'dept'           => lang('workflow.assignee_dept', 'Department'),
        'position'       => lang('workflow.assignee_position', 'Position'),
        'dynamic'        => lang('workflow.assignee_dynamic', 'Resolved by a registered rule'),
        'everyone'       => lang('workflow.assignee_everyone', 'All users'),
    );
}

/* ==================================================================
 * HEADERS
 * ================================================================== */

/**
 * All workflow definitions.
 *
 * @param bool $includeDisabled
 * @return array
 */
function workflow_definitions_all($includeDisabled = false)
{
    $where = $includeDisabled ? '' : 'WHERE enabled = 1';
    return db_rows('SELECT * FROM ' . db_table('workflow_definitions') . " $where ORDER BY name_en");
}

/**
 * One definition by id or slug.
 *
 * @param int|string $idOrSlug
 * @return array|null
 */
function workflow_definition_get($idOrSlug)
{
    if (is_numeric($idOrSlug)) {
        return db_find('workflow_definitions', (int) $idOrSlug);
    }
    return db_row('SELECT * FROM ' . db_table('workflow_definitions') . ' WHERE slug = ? LIMIT 1', array((string) $idOrSlug));
}

/**
 * Create or update a workflow header.
 *
 * @param string $slug
 * @param string $nameEn
 * @param string $nameAr
 * @param array  $opts  description_en, description_ar, module, entity_type_id, enabled
 * @return int  definition id
 */
function workflow_definition_save($slug, $nameEn, $nameAr, array $opts = array())
{
    $slug = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $slug));
    if ($slug === '') {
        throw new InvalidArgumentException('Workflow slug is required.');
    }
    if (trim((string) $nameEn) === '') {
        throw new InvalidArgumentException('Workflow English name is required.');
    }

    $existing = workflow_definition_get($slug);
    $id = $existing ? (int) $existing['id'] : 0;

    $dup = db_row('SELECT id FROM ' . db_table('workflow_definitions') . ' WHERE slug = ? AND id <> ?', array($slug, $id));
    if ($dup) {
        throw new InvalidArgumentException("Workflow slug '$slug' already exists.");
    }

    $values = array(
        'slug'            => $slug,
        'name_en'         => (string) $nameEn,
        'name_ar'         => (string) $nameAr,
        'description_en'  => (string) ($opts['description_en'] ?? ''),
        'description_ar'  => (string) ($opts['description_ar'] ?? ''),
        'module'          => !empty($opts['module']) ? (string) $opts['module'] : null,
        'entity_type_id'  => !empty($opts['entity_type_id']) ? (int) $opts['entity_type_id'] : null,
        'enabled'         => array_key_exists('enabled', $opts) ? (!empty($opts['enabled']) ? 1 : 0) : 1,
        'updated_at'      => now(),
    );

    if ($id > 0) {
        db_update('workflow_definitions', $values, 'id = ?', array($id));
    } else {
        $values['created_by'] = current_user() ? (int) current_user()['id'] : null;
        $values['created_at'] = now();
        $id = db_insert('workflow_definitions', $values);
    }

    return (int) $id;
}

/**
 * Soft-disable a workflow definition.
 *
 * @param int $id
 * @return void
 */
function workflow_definition_delete($id)
{
    db_update('workflow_definitions', array('enabled' => 0, 'updated_at' => now()), 'id = ?', array((int) $id));
}

/* ==================================================================
 * VERSIONS
 * ================================================================== */

/**
 * Version history of a workflow (newest first).
 *
 * @param int $workflowId
 * @return array
 */
function workflow_versions($workflowId)
{
    return db_rows('SELECT * FROM ' . db_table('workflow_versions')
        . ' WHERE workflow_id = ? ORDER BY version DESC', array((int) $workflowId));
}

/**
 * One version row.
 *
 * @param int $versionId
 * @return array|null
 */
function workflow_version_get($versionId)
{
    return db_find('workflow_versions', (int) $versionId);
}

/**
 * The latest published version of a workflow.
 *
 * @param int $workflowId
 * @return array|null
 */
function workflow_latest_published($workflowId)
{
    return db_row('SELECT * FROM ' . db_table('workflow_versions')
        . ' WHERE workflow_id = ? AND status = ? ORDER BY version DESC LIMIT 1',
        array((int) $workflowId, 'published'));
}

/**
 * The latest published version of a workflow by slug.
 *
 * @param string $slug
 * @return array|null  ['workflow' => row, 'version' => row, 'definition' => array]
 */
function workflow_latest_published_by_slug($slug)
{
    $workflow = workflow_definition_get($slug);
    if (!$workflow) {
        return null;
    }
    $version = workflow_latest_published((int) $workflow['id']);
    if (!$version) {
        return null;
    }
    $definition = json_decode((string) $version['definition'], true);
    return array(
        'workflow'   => $workflow,
        'version'    => $version,
        'definition' => is_array($definition) ? $definition : array(),
    );
}

/**
 * Store a validated draft version of a definition document.
 *
 * @param int   $workflowId
 * @param array $definition
 * @return int version id
 */
function workflow_save_draft($workflowId, array $definition)
{
    $errors = workflow_validate_definition($definition);
    if ($errors) {
        throw new InvalidArgumentException('Workflow definition is invalid: ' . implode('; ', $errors));
    }

    $max = (int) db_column('SELECT COALESCE(MAX(version), 0) FROM ' . db_table('workflow_versions') . ' WHERE workflow_id = ?', array((int) $workflowId));
    $version = $max + 1;

    return (int) db_insert('workflow_versions', array(
        'workflow_id'  => (int) $workflowId,
        'version'      => $version,
        'status'       => 'draft',
        'definition'   => json_encode($definition, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'created_at'   => now(),
    ));
}

/**
 * Publish the latest draft version (or create one from a provided document).
 * Previous published versions are archived; running instances stay pinned
 * to their own version_id so publishing never breaks them.
 *
 * @param int   $workflowId
 * @param array|null $definition  optional document to save+publish directly
 * @return int version id
 */
function workflow_publish($workflowId, $definition = null)
{
    $workflowId = (int) $workflowId;

    if (is_array($definition)) {
        $errors = workflow_validate_definition($definition);
        if ($errors) {
            throw new InvalidArgumentException('Workflow definition is invalid: ' . implode('; ', $errors));
        }
        $max = (int) db_column('SELECT COALESCE(MAX(version), 0) FROM ' . db_table('workflow_versions') . ' WHERE workflow_id = ?', array($workflowId));
        $versionId = db_insert('workflow_versions', array(
            'workflow_id'  => $workflowId,
            'version'      => $max + 1,
            'status'       => 'published',
            'definition'   => json_encode($definition, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'published_by' => current_user() ? (int) current_user()['id'] : null,
            'published_at' => now(),
            'created_at'   => now(),
        ));
    } else {
        $draft = db_row('SELECT * FROM ' . db_table('workflow_versions')
            . ' WHERE workflow_id = ? AND status = ? ORDER BY version DESC LIMIT 1',
            array($workflowId, 'draft'));
        if (!$draft) {
            throw new InvalidArgumentException('There is no draft version to publish.');
        }
        $versionId = (int) $draft['id'];
        db_update('workflow_versions', array(
            'status'       => 'published',
            'published_by' => current_user() ? (int) current_user()['id'] : null,
            'published_at' => now(),
        ), 'id = ?', array($versionId));
    }

    // Archive other published versions (history preserved; instances stay pinned).
    db_exec('UPDATE ' . db_table('workflow_versions')
        . ' SET status = ? WHERE workflow_id = ? AND id <> ? AND status = ?',
        array('archived', $workflowId, $versionId, 'published'));

    db_update('workflow_definitions', array('enabled' => 1, 'updated_at' => now()), 'id = ?', array($workflowId));

    business_log('workflow.definition', $workflowId, 'published', 'workflow.audit.published',
        array('new_state' => array('version_id' => $versionId)));

    return (int) $versionId;
}

/**
 * Structural validation of a definition document.
 *
 * @param array $definition
 * @return array  list of error strings (empty = valid)
 */
function workflow_validate_definition(array $definition)
{
    $errors = array();

    $steps = isset($definition['steps']) && is_array($definition['steps']) ? $definition['steps'] : array();
    $startStep = isset($definition['start_step']) ? (string) $definition['start_step'] : 'start';

    if (empty($steps)) {
        $errors[] = 'The workflow has no steps.';
        return $errors;
    }
    if (!isset($steps[$startStep])) {
        $errors[] = "Start step '$startStep' does not exist.";
        return $errors;
    }
    if (($steps[$startStep]['type'] ?? '') !== 'start') {
        $errors[] = "Start step '$startStep' must have type 'start'.";
    }

    $hasEnd = false;
    foreach ($steps as $key => $step) {
        if (!preg_match('/^[a-z0-9_\-]{1,60}$/', (string) $key)) {
            $errors[] = "Invalid step key '$key'.";
            continue;
        }
        if (!is_array($step)) {
            $errors[] = "Step '$key' is not an array.";
            continue;
        }
        $type = (string) ($step['type'] ?? '');
        if (!array_key_exists($type, workflow_step_types())) {
            $errors[] = "Step '$key' has unsupported type '$type'.";
            continue;
        }
        if ($type === 'end') {
            $hasEnd = true;
        }

        $transitions = isset($step['transitions']) && is_array($step['transitions']) ? $step['transitions'] : array();
        foreach ($transitions as $i => $tr) {
            if (!is_array($tr)) {
                $errors[] = "Step '$key' transition #$i is not an array.";
                continue;
            }
            $to = isset($tr['to']) ? (string) $tr['to'] : '';
            if ($to === '' || !isset($steps[$to])) {
                $errors[] = "Step '$key' transition #$i references unknown step '$to'.";
            }
            $on = isset($tr['on']) ? (string) $tr['on'] : 'complete';
            if (!in_array($on, array('complete', 'approve', 'reject', 'return', 'skip', 'default'), true)) {
                $errors[] = "Step '$key' transition #$i has unsupported 'on' value '$on'.";
            }
            if (isset($tr['condition']) && $tr['condition'] !== null && $tr['condition'] !== '') {
                foreach (rules_validate($tr['condition']) as $e) {
                    $errors[] = "Step '$key' transition #$i condition: $e";
                }
            }
        }

        // Assignee validation for human steps
        if (in_array($type, array('approval', 'review', 'assignment', 'input'), true)) {
            $assignee = isset($step['assignee']) && is_array($step['assignee']) ? $step['assignee'] : array();
            $aType = (string) ($assignee['type'] ?? 'user');
            if (!array_key_exists($aType, workflow_assignee_types())) {
                $errors[] = "Step '$key' has unsupported assignee type '$aType'.";
            }
            if ($aType === 'user' && empty($assignee['value'])) {
                $errors[] = "Step '$key' (specific user) needs a value.";
            }
        }
    }

    if (!$hasEnd) {
        $errors[] = 'The workflow has no end step.';
    }

    // Reachability: every step must be reachable from start and able to reach an end.
    $reachable = array($startStep => true);
    $queue = array($startStep);
    while ($queue) {
        $key = array_shift($queue);
        $step = $steps[$key];
        foreach (isset($step['transitions']) && is_array($step['transitions']) ? $step['transitions'] : array() as $tr) {
            $to = isset($tr['to']) ? (string) $tr['to'] : '';
            if ($to !== '' && isset($steps[$to]) && empty($reachable[$to])) {
                $reachable[$to] = true;
                $queue[] = $to;
            }
        }
        if (($step['type'] ?? '') === 'parallel' && isset($step['branches']) && is_array($step['branches'])) {
            foreach ($step['branches'] as $b) {
                if (isset($steps[$b]) && empty($reachable[$b])) {
                    $reachable[$b] = true;
                    $queue[] = $b;
                }
            }
        }
    }
    foreach ($steps as $key => $step) {
        if (empty($reachable[$key])) {
            $errors[] = "Step '$key' is unreachable from the start step.";
        }
    }

    // Every reachable step must be able to reach an end (reverse BFS).
    $toEnd = array();
    $queue = array();
    foreach ($steps as $key => $step) {
        if (($step['type'] ?? '') === 'end') {
            $toEnd[$key] = true;
            $queue[] = $key;
        }
    }
    while ($queue) {
        $key = array_shift($queue);
        foreach ($steps as $sk => $step) {
            if (!empty($toEnd[$sk])) {
                continue;
            }
            $transitions = isset($step['transitions']) && is_array($step['transitions']) ? $step['transitions'] : array();
            $canReach = false;
            foreach ($transitions as $tr) {
                $to = isset($tr['to']) ? (string) $tr['to'] : '';
                if ($to !== '' && !empty($toEnd[$to])) {
                    $canReach = true;
                    break;
                }
            }
            if (($step['type'] ?? '') === 'parallel' && !$canReach) {
                $branches = isset($step['branches']) && is_array($step['branches']) ? $step['branches'] : array();
                foreach ($branches as $b) {
                    if (!empty($toEnd[$b])) {
                        $canReach = true;
                        break;
                    }
                }
            }
            if ($canReach) {
                $toEnd[$sk] = true;
                $queue[] = $sk;
            }
        }
    }
    foreach ($steps as $key => $step) {
        if (empty($toEnd[$key])) {
            $errors[] = "Step '$key' cannot reach an end step (dead end).";
        }
    }

    return $errors;
}

/**
 * Diff two version documents (keys/values changed per step).
 *
 * @param array|null $v1
 * @param array|null $v2
 * @return array  ['added' => [...], 'removed' => [...], 'changed' => [...]]
 */
function workflow_definition_diff($v1, $v2)
{
    $v1 = is_array($v1) ? $v1 : array();
    $v2 = is_array($v2) ? $v2 : array();
    $s1 = isset($v1['steps']) ? $v1['steps'] : array();
    $s2 = isset($v2['steps']) ? $v2['steps'] : array();

    $added = array_keys(array_diff_key($s2, $s1));
    $removed = array_keys(array_diff_key($s1, $s2));
    $changed = array();
    foreach (array_intersect_key($s1, $s2) as $k => $a) {
        if (json_encode($a) !== json_encode($s2[$k])) {
            $changed[] = $k;
        }
    }
    return array('added' => $added, 'removed' => $removed, 'changed' => $changed);
}

/* ==================================================================
 * TRIGGERS
 * ================================================================== */

/**
 * Triggers of a workflow.
 *
 * @param int $workflowId
 * @return array
 */
function workflow_triggers($workflowId)
{
    return db_rows('SELECT * FROM ' . db_table('workflow_triggers')
        . ' WHERE workflow_id = ? ORDER BY id', array((int) $workflowId));
}

/**
 * All enabled triggers for an event.
 *
 * @param string $event
 * @return array
 */
function workflow_triggers_for_event($event)
{
    return db_rows('SELECT * FROM ' . db_table('workflow_triggers')
        . ' WHERE event = ? AND enabled = 1 ORDER BY id', array((string) $event));
}

/**
 * Create/update a trigger.
 *
 * @param int         $workflowId
 * @param string      $event
 * @param array|null  $filters  rule array or null
 * @param int         $id
 * @return int
 */
function workflow_trigger_save($workflowId, $event, $filters = null, $id = 0)
{
    $id = (int) $id;
    $event = trim((string) $event);
    if ($event === '') {
        throw new InvalidArgumentException('Trigger event is required.');
    }
    $filterJson = null;
    if (is_array($filters) && !empty($filters)) {
        foreach (rules_validate($filters) as $e) {
            throw new InvalidArgumentException('Trigger filter invalid: ' . $e);
        }
        $filterJson = json_encode($filters, JSON_UNESCAPED_UNICODE);
    }

    $values = array(
        'workflow_id' => (int) $workflowId,
        'event'       => $event,
        'filters'     => $filterJson,
        'enabled'     => 1,
    );

    if ($id > 0) {
        db_update('workflow_triggers', $values, 'id = ?', array($id));
    } else {
        $values['created_at'] = now();
        $id = db_insert('workflow_triggers', $values);
    }

    return (int) $id;
}

/**
 * Delete a trigger.
 *
 * @param int $id
 * @return void
 */
function workflow_trigger_delete($id)
{
    db_delete('workflow_triggers', 'id = ?', array((int) $id));
}

/* ==================================================================
 * AUTOMATED ACTIONS (registered handlers — never inline PHP)
 * ================================================================== */

/**
 * Registered automated action handlers.
 *
 * @var array<string,callable>
 */
$GLOBALS['of_workflow_actions'] = array();

/**
 * Register an automated action handler.
 *
 *   workflow_register_action('send_report', function ($params, $context) { ...; return ['vars' => [...]]; });
 *
 * @param string   $key
 * @param callable $handler  receives ($params, $context), may return array
 * @return void
 */
function workflow_register_action($key, callable $handler)
{
    $GLOBALS['of_workflow_actions'][(string) $key] = $handler;
}

/**
 * Registered action keys.
 *
 * @return array
 */
function workflow_action_keys()
{
    return array_keys($GLOBALS['of_workflow_actions'] ?? array());
}

/**
 * Run a registered automated action. Throws on unknown action; catches
 * handler exceptions and reports via workflow_logs (caller decides).
 *
 * @param string $key
 * @param array  $params
 * @param array  $context
 * @return array  result (may include 'vars', 'log', 'tasks')
 */
function workflow_run_action($key, array $params, array $context)
{
    $key = (string) $key;
    if (!isset($GLOBALS['of_workflow_actions'][$key])) {
        throw new RuntimeException("Unknown automated action '$key'.");
    }
    $result = call_user_func($GLOBALS['of_workflow_actions'][$key], $params, $context);
    return is_array($result) ? $result : array();
}

/**
 * Register the built-in automated actions.
 *
 * @return void
 */
function workflow_register_default_actions()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    // Update the business record status.
    workflow_register_action('update_status', function ($params, $context) {
        $status = (string) ($params['status'] ?? '');
        $recordId = (int) ($context['record_id'] ?? ($context['record']['id'] ?? 0));
        if ($status !== '' && $recordId > 0) {
            business_set_status($recordId, $status);
        }
        return array('log' => 'status->' . $status);
    });

    // Set a custom field value on the record.
    workflow_register_action('set_field', function ($params, $context) {
        $field = (string) ($params['field'] ?? '');
        $value = $params['value'] ?? '';
        $recordId = (int) ($context['record_id'] ?? ($context['record']['id'] ?? 0));
        if ($field !== '' && $recordId > 0) {
            business_record_update($recordId, array($field => $value));
        }
        return array('log' => "field $field updated");
    });

    // Merge values into workflow variables.
    workflow_register_action('update_variable', function ($params, $context) {
        return array('vars' => isset($params['vars']) && is_array($params['vars']) ? $params['vars'] : array());
    });

    // Send an in-app notification.
    workflow_register_action('notify', function ($params, $context) {
        $userId = (int) ($params['user'] ?? 0);
        if ($userId <= 0) {
            $userId = (int) ($context['requester_id'] ?? ($context['record']['created_by'] ?? 0));
        }
        $titleEn = (string) ($params['title_en'] ?? of_engine_lang('en', 'notify.workflow_notification', 'Workflow notification'));
        $titleAr = (string) ($params['title_ar'] ?? of_engine_lang('ar', 'notify.workflow_notification', 'Workflow notification'));
        $messageEn = (string) ($params['message_en'] ?? '');
        $messageAr = (string) ($params['message_ar'] ?? '');
        notify_user($userId, 'workflow.notification', $titleEn, $titleAr, $messageEn, $messageAr,
            array('instance_id' => $context['instance_id'] ?? null, 'record_id' => $context['record_id'] ?? null));
        return array();
    });

    // Start another workflow for the same record.
    workflow_register_action('start_workflow', function ($params, $context) {
        $slug = (string) ($params['workflow'] ?? '');
        if ($slug === '') {
            return array();
        }
        $vars = isset($params['vars']) && is_array($params['vars']) ? $params['vars'] : array();
        $vars['triggered_by'] = $context['instance_id'] ?? null;
        $instanceId = workflow_start($slug,
            isset($context['entity_type']) ? $context['entity_type'] : null,
            isset($context['record_id']) ? (int) $context['record_id'] : null,
            $vars
        );
        return array('log' => "started workflow $slug", 'vars' => array('child_instance_id' => $instanceId));
    });

    // External API call through a registered adapter (none by default).
    workflow_register_action('api_call', function ($params, $context) {
        $adapter = $GLOBALS['of_workflow_api_adapter'] ?? null;
        if (!is_callable($adapter)) {
            throw new RuntimeException('No API adapter registered for the api_call action.');
        }
        return call_user_func($adapter, $params, $context);
    });

    // Create an assignment task (keeps the step open until completed).
    workflow_register_action('create_task', function ($params, $context) {
        $assigneeType = (string) ($params['assignee_type'] ?? 'user');
        $assigneeValue = (string) ($params['assignee'] ?? '');
        $resolved = workflow_resolve_approvers(
            array('type' => $assigneeType, 'value' => $assigneeValue, 'fallback' => 'escalate_admin'),
            $context
        );
        $titleEn = (string) ($params['title_en'] ?? of_engine_lang('en', 'notify.action_required', 'Action required'));
        $titleAr = (string) ($params['title_ar'] ?? of_engine_lang('ar', 'notify.action_required', 'Action required'));
        $dueHours = isset($params['due']) ? (int) $params['due'] : 0;

        $tasks = array();
        foreach ($resolved['ids'] as $uid) {
            $tasks[] = array(
                'assignee_type' => $assigneeType,
                'assignee_value' => $assigneeValue,
                'assigned_user_id' => $uid,
                'title_en' => $titleEn,
                'title_ar' => $titleAr,
                'due_at'   => $dueHours > 0 ? date('Y-m-d H:i:s', time() + $dueHours * 3600) : null,
            );
        }
        return array('tasks' => $tasks);
    });
}

/**
 * Optional API adapter for the api_call action.
 *
 * @var callable|null
 */
$GLOBALS['of_workflow_api_adapter'] = null;

/**
 * Register an adapter for the api_call automated action.
 *
 * @param callable $adapter  receives ($params, $context)
 * @return void
 */
function workflow_register_api_adapter(callable $adapter)
{
    $GLOBALS['of_workflow_api_adapter'] = $adapter;
}

/* ==================================================================
 * DYNAMIC APPROVER RESOLVERS
 * ================================================================== */

/**
 * Registered approver resolvers.
 *
 * @var array<string,callable>
 */
$GLOBALS['of_approver_resolvers'] = array();

/**
 * Register an approver resolver for a type/key.
 *
 *   workflow_register_approver_resolver('manager', function ($value, $context) {
 *       $uid = (int) ($context['record']['created_by'] ?? 0);
 *       $u = db_find('users', $uid);
 *       return $u && !empty($u['manager_id']) ? array((int) $u['manager_id']) : array();
 *   });
 *
 * @param string   $key
 * @param callable $resolver  receives ($value, $context) -> array of user ids
 * @return void
 */
function workflow_register_approver_resolver($key, callable $resolver)
{
    $GLOBALS['of_approver_resolvers'][(string) $key] = $resolver;
}

/**
 * Resolve the approver user-ids for an assignee configuration.
 *
 * @param array $assignee  type, value, fallback
 * @param array $context
 * @return array  ['ids' => int[], 'auto' => bool]
 */
function workflow_resolve_approvers(array $assignee, array $context)
{
    $type = (string) ($assignee['type'] ?? 'user');
    $value = (string) ($assignee['value'] ?? '');
    $fallback = (string) ($assignee['fallback'] ?? '');
    $record = isset($context['record']) && is_array($context['record']) ? $context['record'] : array();
    $ids = array();

    switch ($type) {
        case 'user':
            $ids = array((int) $value);
            break;
        case 'creator':
            $ids = array((int) ($record['created_by'] ?? 0));
            break;
        case 'record_owner':
            $ids = array((int) ($record['assigned_to'] ?? ($record['created_by'] ?? 0)));
            break;
        case 'creator_manager':
            if (isset($GLOBALS['of_approver_resolvers']['manager'])) {
                $ids = call_user_func($GLOBALS['of_approver_resolvers']['manager'], $value, $context);
            }
            break;
        case 'role':
        case 'group':
        case 'dept':
        case 'position':
            if (isset($GLOBALS['of_approver_resolvers'][$type])) {
                $ids = call_user_func($GLOBALS['of_approver_resolvers'][$type], $value, $context);
            }
            break;
        case 'dynamic':
            if ($value !== '' && isset($GLOBALS['of_approver_resolvers'][$value])) {
                $ids = call_user_func($GLOBALS['of_approver_resolvers'][$value], $value, $context);
            }
            break;
        case 'everyone':
            $rows = db_rows('SELECT id FROM ' . db_table('users') . ' ORDER BY id');
            $ids = array_map('intval', array_column($rows, 'id'));
            break;
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));

    // Drop ids that do not belong to an existing user (stale config, typos).
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = db_rows('SELECT id FROM ' . db_table('users') . ' WHERE id IN (' . $in . ')', $ids);
        $existing = array_map('intval', array_column($rows, 'id'));
        $ids = array_values(array_intersect($ids, $existing));
    }

    if (empty($ids)) {
        if ($fallback === 'escalate_admin') {
            $rows = db_rows("SELECT id FROM " . db_table('users') . " WHERE level IN ('admin','superadmin') ORDER BY id");
            return array('ids' => array_map('intval', array_column($rows, 'id')), 'auto' => false);
        }
        if ($fallback === 'auto_approve') {
            return array('ids' => array(), 'auto' => true);
        }
        return array('ids' => array(), 'auto' => false);
    }

    return array('ids' => $ids, 'auto' => false);
}
