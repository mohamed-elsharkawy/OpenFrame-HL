<?php
/**
 * Module Builder - Save Workflow Action (AJAX / JSON)
 *
 * Receives the visual designer state and stores it through the
 * workflow engine services (includes/workflow.php):
 *   - workflow_definition_save()  header (slug, names, module)
 *   - workflow_save_draft()       validated version document
 *   - workflow_trigger_save()     event trigger
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

if (!of_user_can('module_builder.access')) {
    json_response(array('success' => false, 'message' => lang('err_permission_denied')));
}

// Read JSON input
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    json_response(array('success' => false, 'message' => 'Invalid JSON'));
}

$entity_slug = (string) ($payload['entity_slug'] ?? '');
$name        = trim((string) ($payload['name'] ?? ''));
$description = (string) ($payload['description'] ?? '');
$trigger     = (string) ($payload['trigger'] ?? 'business.record.created');
$steps       = is_array($payload['steps'] ?? null) ? $payload['steps'] : array();
$connections = is_array($payload['connections'] ?? null) ? $payload['connections'] : array();
$publish     = !empty($payload['publish']);

if ($entity_slug === '') {
    json_response(array('success' => false, 'message' => 'Entity slug required'));
}

$entity = db_find('module_builder_entities', $entity_slug, 'slug');
if (!$entity) {
    json_response(array('success' => false, 'message' => lang('mb_entity_not_found')));
}

if ($name === '') {
    $name = of_localized($entity) . ' workflow';
}

/* ---------------- Build the workflow definition document ---------------- */

$definition = array(
    'name'        => $name,
    'description' => $description,
    'trigger'     => $trigger,
    'start_step'  => null,
    'steps'       => array(),
);

// Find the start step.
foreach ($steps as $stepId => $step) {
    if (($step['type'] ?? '') === 'start') {
        $definition['start_step'] = $stepId;
        break;
    }
}

if ($definition['start_step'] === null) {
    json_response(array('success' => false, 'message' => 'Workflow must have a start step'));
}

// Connections drawn on the canvas become transitions.
$connectionTransitions = array();
foreach ($connections as $conn) {
    $from = (string) ($conn['from'] ?? '');
    $to   = (string) ($conn['to'] ?? '');
    if ($from !== '' && $to !== '') {
        $connectionTransitions[$from][] = array(
            'to'    => $to,
            'on'    => 'complete',
            'label' => (string) ($conn['label'] ?? ''),
        );
    }
}

/**
 * Map the designer's assignee choice to a workflow-engine assignee definition.
 *
 * The designer offers three choices (user / role / resolver). Resolver values
 * are engine assignee types or dynamic resolver keys, so they are translated:
 *   record_owner    -> type record_owner
 *   record_creator  -> type creator
 *   creator_manager -> type creator_manager
 *   anything else   -> type dynamic (must be registered with
 *                        workflow_register_approver_resolver($key, $handler))
 *
 * @param mixed $assignee
 * @return array
 */
function of_mb_normalize_assignee($assignee)
{
    if (!is_array($assignee)) {
        $assignee = array();
    }
    $type     = (string) ($assignee['type'] ?? 'user');
    $value    = (string) ($assignee['value'] ?? '');
    $fallback = (string) ($assignee['fallback'] ?? 'escalate_admin');

    if ($type === 'resolver') {
        if ($value === 'record_owner') {
            return array('type' => 'record_owner', 'value' => '', 'fallback' => $fallback);
        }
        if ($value === 'record_creator' || $value === 'creator') {
            return array('type' => 'creator', 'value' => '', 'fallback' => $fallback);
        }
        if ($value === 'creator_manager') {
            return array('type' => 'creator_manager', 'value' => '', 'fallback' => $fallback);
        }
        // Dynamic resolver key (entity_manager, supervisor, department_head, ...)
        return array('type' => 'dynamic', 'value' => $value !== '' ? $value : 'record_owner', 'fallback' => $fallback);
    }

    return array('type' => $type, 'value' => $value, 'fallback' => $fallback);
}

// Convert designer steps to the workflow document format.
foreach ($steps as $stepId => $step) {
    $type = (string) ($step['type'] ?? '');
    $props = is_array($step['properties'] ?? null) ? $step['properties'] : array();

    $wfStep = array(
        'type'     => $type,
        'title_en' => (string) ($step['title_en'] ?? $stepId),
        'title_ar' => (string) ($step['title_ar'] ?? $step['title_en'] ?? $stepId),
    );

    switch ($type) {
        case 'approval':
        case 'review':
        case 'assignment':
            $wfStep['assignee'] = of_mb_normalize_assignee($props['assignee'] ?? array('type' => 'resolver', 'value' => 'record_owner'));
            $wfStep['due'] = (int) ($props['due'] ?? 24);
            if ($type === 'approval') {
                $wfStep['completion'] = $props['completion'] ?? array('policy' => 'all', 'min_approvals' => 1);
            }
            break;
        case 'input':
            $wfStep['fields']   = $props['fields'] ?? array();
            $wfStep['assignee'] = of_mb_normalize_assignee($props['assignee'] ?? array('type' => 'resolver', 'value' => 'record_owner'));
            $wfStep['due']      = (int) ($props['due'] ?? 24);
            break;
        case 'action':
            $wfStep['actions'] = $props['actions'] ?? array();
            break;
        case 'branch':
            $wfStep['conditions'] = $props['conditions'] ?? array();
            break;
        case 'parallel':
            $wfStep['branches'] = $props['branches'] ?? array();
            break;
        case 'wait':
            $wfStep['duration'] = (int) ($props['duration'] ?? 24);
            $wfStep['unit']     = (string) ($props['unit'] ?? 'hours');
            break;
        case 'webhook':
            $wfStep['url']     = (string) ($props['url'] ?? '');
            $wfStep['method']  = (string) ($props['method'] ?? 'POST');
            $wfStep['headers'] = $props['headers'] ?? array();
            break;
        case 'end':
            $wfStep['outcome'] = (string) ($props['outcome'] ?? 'completed');
            break;
    }

    // Transitions: explicit properties first, then canvas connections.
    $transitions = array();
    foreach ((array) ($props['transitions'] ?? array()) as $tr) {
        if (!empty($tr['to'])) {
            $transitions[] = $tr;
        }
    }
    foreach ((array) ($connectionTransitions[$stepId] ?? array()) as $tr) {
        $duplicate = false;
        foreach ($transitions as $existing) {
            if (($existing['to'] ?? '') === $tr['to']) {
                $duplicate = true;
                break;
            }
        }
        if (!$duplicate) {
            $transitions[] = array('to' => $tr['to'], 'on' => $tr['on']);
        }
    }
    if ($transitions) {
        $wfStep['transitions'] = $transitions;
    }

    $definition['steps'][$stepId] = $wfStep;
}

/* ---------------- Persist through the workflow services ---------------- */

try {
    $slug = substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower($entity['module_slug'] . '_' . $entity_slug . '_workflow')), 0, 60);

    $workflow_id = workflow_definition_save($slug, $name, $name, array(
        'description_en' => $description,
        'description_ar' => $description,
        'module'         => $entity['module_slug'],
        'enabled'        => 1,
    ));

    $version_id = workflow_save_draft($workflow_id, $definition);

    if ($trigger !== 'manual') {
        // Scope the trigger to this module's entity: only records of this
        // entity start the workflow, never other modules' records.
        workflow_trigger_save($workflow_id, $trigger, array(
            'op'    => 'and',
            'rules' => array(
                array('field' => 'module', 'operator' => 'eq', 'value' => $entity['module_slug']),
                array('field' => 'entity', 'operator' => 'eq', 'value' => $entity_slug),
            ),
        ));
    }

    // Publish so triggers can actually start instances.
    $published_version = 0;
    if ($publish) {
        $published_version = workflow_publish($workflow_id);
    }

    json_response(array(
        'success'    => true,
        'message'    => lang('mb_workflow_saved'),
        'workflow_id' => $workflow_id,
        'version_id' => $version_id,
        'published_version' => $published_version,
    ));
} catch (Throwable $ex) {
    json_response(array('success' => false, 'message' => $ex->getMessage()));
}
