<?php
/**
 * Module Builder - Workflow Designer View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_workflow');
$entity = $entity ?? array();
$module = $module ?? array();
$entity_slug = $entity['slug'] ?? '';

/* Existing workflow (passed by index.php) -> initial canvas state + settings. */
$existing_workflow   = $existing_workflow ?? null;
$existing_definition = $existing_definition ?? array();

$initialSteps          = array();
$existingName         = '';
$existingDescription  = '';
$existingTrigger      = 'business.record.created';

if (is_array($existing_definition) && !empty($existing_definition['steps']) && is_array($existing_definition['steps'])) {
    $existingName        = (string) ($existing_definition['name'] ?? ($existing_workflow['name_en'] ?? ''));
    $existingDescription = (string) ($existing_definition['description'] ?? ($existing_workflow['description_en'] ?? ''));
    $existingTrigger     = (string) ($existing_definition['trigger'] ?? 'business.record.created');

    $stepIndex = 0;
    foreach ($existing_definition['steps'] as $stepId => $step) {
        if (!is_array($step)) {
            continue;
        }
        $props = array();
        foreach (array('assignee', 'due', 'completion', 'fields', 'actions', 'conditions', 'branches',
                       'duration', 'unit', 'url', 'method', 'headers', 'outcome') as $key) {
            if (array_key_exists($key, $step)) {
                $props[$key] = $step[$key];
            }
        }
        $props['transitions'] = isset($step['transitions']) && is_array($step['transitions']) ? $step['transitions'] : array();

        $initialSteps[(string) $stepId] = array(
            'id'         => (string) $stepId,
            'type'       => (string) ($step['type'] ?? 'review'),
            'title_en'   => (string) ($step['title_en'] ?? $stepId),
            'title_ar'   => (string) ($step['title_ar'] ?? ($step['title_en'] ?? $stepId)),
            'x'          => 100 + ($stepIndex % 4) * 200,
            'y'          => 100 + intdiv($stepIndex, 4) * 150,
            'properties' => $props,
        );
        $stepIndex++;
    }
}

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <div class="btn-group">
        <button type="button" class="btn btn-outline-primary" onclick="addStep('start')">
            <i class="bi bi-play-circle me-1"></i> <?= lang('mb_add_start') ?>
        </button>
        <button type="button" class="btn btn-outline-success" onclick="addStep('approval')">
            <i class="bi bi-check-circle me-1"></i> <?= lang('mb_add_approval') ?>
        </button>
        <button type="button" class="btn btn-outline-info" onclick="addStep('review')">
            <i class="bi bi-eye me-1"></i> <?= lang('mb_add_review') ?>
        </button>
        <button type="button" class="btn btn-outline-warning" onclick="addStep('branch')">
            <i class="bi bi-diagram-3 me-1"></i> <?= lang('mb_add_branch') ?>
        </button>
        <button type="button" class="btn btn-outline-danger" onclick="addStep('end')">
            <i class="bi bi-stop-circle me-1"></i> <?= lang('mb_add_end') ?>
        </button>
    </div>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_workflow') ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?= lang('mb_workflow_canvas') ?></h5>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" onclick="saveWorkflow()">
                        <i class="bi bi-save me-1"></i> <?= lang('save') ?>
                    </button>
                    <button type="button" class="btn btn-outline-success" onclick="publishWorkflow()">
                        <i class="bi bi-send me-1"></i> <?= lang('mb_publish') ?>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="workflowCanvas" class="workflow-canvas p-4" style="min-height: 500px; background: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 8px; position: relative;">
                    <div class="text-center text-muted py-5" id="emptyCanvas">
                        <i class="bi bi-diagram-3 display-1"></i>
                        <p class="mt-2"><?= lang('mb_no_workflow_steps') ?></p>
                        <p class="small"><?= lang('mb_add_steps_above') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_step_properties') ?></h5>
            </div>
            <div class="card-body">
                <div id="stepProperties">
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-gear display-1"></i>
                        <p class="mt-2"><?= lang('mb_select_step') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_workflow_settings') ?></h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label"><?= lang('mb_workflow_name') ?></label>
                    <input type="text" class="form-control" id="workflow_name" value="<?= e($existingName) ?>" placeholder="<?= lang('mb_workflow_name_placeholder') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label"><?= lang('mb_workflow_description') ?></label>
                    <textarea class="form-control" id="workflow_description" rows="2"><?= e($existingDescription) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label"><?= lang('mb_trigger_event') ?></label>
                    <select class="form-select" id="workflow_trigger">
                        <option value="business.record.created" <?= $existingTrigger === 'business.record.created' ? 'selected' : '' ?>><?= lang('mb_trigger_created') ?></option>
                        <option value="business.record.updated" <?= $existingTrigger === 'business.record.updated' ? 'selected' : '' ?>><?= lang('mb_trigger_updated') ?></option>
                        <option value="business.record.deleted" <?= $existingTrigger === 'business.record.deleted' ? 'selected' : '' ?>><?= lang('mb_trigger_deleted') ?></option>
                        <option value="manual" <?= $existingTrigger === 'manual' ? 'selected' : '' ?>><?= lang('mb_trigger_manual') ?></option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Step Property Modal -->
<div class="modal fade" id="stepPropertyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?= lang('mb_step_properties') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="stepPropertyContent">
                <!-- Dynamic content loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= lang('cancel') ?></button>
                <button type="button" class="btn btn-primary" onclick="saveStepProperties()"><?= lang('save') ?></button>
            </div>
        </div>
    </div>
</div>

<script>
// Workflow designer state (preloaded from the saved workflow definition, if any)
let workflowSteps = <?= json_encode((object) $initialSteps, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let workflowConnections = [];
let selectedStepId = null;
let stepCounter = Object.keys(workflowSteps).length;

const stepTypes = {
    'start': { label: '<?= lang('mb_step_start') ?>', color: '#28a745', icon: 'bi-play-circle' },
    'end': { label: '<?= lang('mb_step_end') ?>', color: '#dc3545', icon: 'bi-stop-circle' },
    'approval': { label: '<?= lang('mb_step_approval') ?>', color: '#007bff', icon: 'bi-check-circle' },
    'review': { label: '<?= lang('mb_step_review') ?>', color: '#17a2b8', icon: 'bi-eye' },
    'assignment': { label: '<?= lang('mb_step_assignment') ?>', color: '#6f42c1', icon: 'bi-person-plus' },
    'input': { label: '<?= lang('mb_step_input') ?>', color: '#fd7e14', icon: 'bi-input-cursor' },
    'action': { label: '<?= lang('mb_step_action') ?>', color: '#20c997', icon: 'bi-lightning' },
    'branch': { label: '<?= lang('mb_step_branch') ?>', color: '#ffc107', icon: 'bi-diagram-3' },
    'parallel': { label: '<?= lang('mb_step_parallel') ?>', color: '#6c757d', icon: 'bi-diagram-2' },
    'wait': { label: '<?= lang('mb_step_wait') ?>', color: '#e83e8c', icon: 'bi-hourglass' },
    'webhook': { label: '<?= lang('mb_step_webhook') ?>', color: '#343a40', icon: 'bi-webhook' },
};

function addStep(type) {
    stepCounter++;
    const stepId = type + '_' + stepCounter;
    const stepType = stepTypes[type];

    const step = {
        id: stepId,
        type: type,
        title_en: stepType.label,
        title_ar: stepType.label,
        x: 100 + (Object.keys(workflowSteps).length % 4) * 200,
        y: 100 + Math.floor(Object.keys(workflowSteps).length / 4) * 150,
        properties: getDefaultProperties(type)
    };

    workflowSteps[stepId] = step;
    renderCanvas();
    selectStep(stepId);
}

function getDefaultProperties(type) {
    const defaults = {
        start: { transitions: [] },
        end: { outcome: 'completed' },
        approval: { assignee: { type: 'resolver', value: 'record_owner' }, completion: { policy: 'all', min_approvals: 1 }, due: 24, transitions: [] },
        review: { assignee: { type: 'resolver', value: 'record_owner' }, due: 24, transitions: [] },
        assignment: { assignee: { type: 'resolver', value: 'record_owner' }, due: 24, transitions: [] },
        input: { fields: [], assignee: { type: 'resolver', value: 'record_owner' }, due: 24, transitions: [] },
        action: { actions: [], transitions: [] },
        branch: { conditions: [], transitions: [] },
        parallel: { branches: [], transitions: [] },
        wait: { duration: 24, unit: 'hours', transitions: [] },
        webhook: { url: '', method: 'POST', headers: {}, transitions: [] },
    };
    return defaults[type] || {};
}

function renderCanvas() {
    const canvas = document.getElementById('workflowCanvas');
    const empty = document.getElementById('emptyCanvas');

    if (Object.keys(workflowSteps).length === 0) {
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';

    let html = '';

    // Render steps
    Object.values(workflowSteps).forEach(step => {
        const stepType = stepTypes[step.type];
        const isSelected = step.id === selectedStepId;

        html += `
            <div class="workflow-step" id="step_${step.id}"
                 style="position: absolute; left: ${step.x}px; top: ${step.y}px; z-index: 10;"
                 onclick="selectStep('${step.id}')"
                 draggable="true"
                 ondragstart="dragStep(event, '${step.id}')">
                <div class="card step-card ${isSelected ? 'border-primary' : ''}" style="width: 180px; border-left: 4px solid ${stepType.color};">
                    <div class="card-body p-2">
                        <div class="d-flex align-items-center mb-1">
                            <i class="bi ${stepType.icon} me-2" style="color: ${stepType.color}; font-size: 1.2rem;"></i>
                            <strong class="flex-grow-1" style="font-size: 0.85rem;">${step.title_en}</strong>
                            <button type="button" class="btn btn-sm btn-outline-danger p-0" onclick="event.stopPropagation(); deleteStep('${step.id}')" title="<?= lang('delete') ?>">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                        <small class="text-muted">${stepType.label}</small>
                        <div class="step-connectors mt-2">
                            <div class="connector-output" ondrop="dropConnection(event)" ondragover="allowDrop(event)" data-step="${step.id}" title="<?= lang('mb_connect_from') ?>"></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    // Render connections (SVG lines)
    if (workflowConnections.length > 0) {
        html += '<svg style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 5;">';
        workflowConnections.forEach(conn => {
            const from = workflowSteps[conn.from];
            const to = workflowSteps[conn.to];
            if (from && to) {
                const fromX = from.x + 180; // right edge of card
                const fromY = from.y + 30;  // middle of card
                const toX = to.x;           // left edge of card
                const toY = to.y + 30;      // middle of card

                // Curved line
                const ctrlX = (fromX + toX) / 2;
                html += `
                    <path d="M ${fromX} ${fromY} Q ${ctrlX} ${fromY} ${toX} ${toY}"
                          stroke="#6c757d" stroke-width="2" fill="none"
                          marker-end="url(#arrowhead)"/>
                `;
            }
        });
        html += '<defs><marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto"><polygon points="0 0, 10 3.5, 0 7" fill="#6c757d" /></marker></defs></svg>';
    }

    canvas.innerHTML = html + '<div id="emptyCanvas" style="display: none;"></div>';

    // Make steps draggable
    document.querySelectorAll('.workflow-step').forEach(el => {
        el.addEventListener('dragend', function(e) {
            const stepId = this.dataset.stepId || this.id.replace('step_', '');
            const step = workflowSteps[stepId];
            if (step) {
                step.x = parseInt(this.style.left);
                step.y = parseInt(this.style.top);
                renderCanvas();
            }
        });
    });
}

function dragStep(e, stepId) {
    e.dataTransfer.setData('stepId', stepId);
    selectedStepId = stepId;
    renderCanvas();
    showStepProperties(stepId);
}

function allowDrop(e) {
    e.preventDefault();
}

function dropConnection(e) {
    e.preventDefault();
    const fromStepId = e.dataTransfer.getData('stepId');
    const toStepId = e.target.dataset.step;

    if (fromStepId && toStepId && fromStepId !== toStepId) {
        // Check if connection already exists
        const exists = workflowConnections.some(c => c.from === fromStepId && c.to === toStepId);
        if (!exists) {
            workflowConnections.push({ from: fromStepId, to: toStepId, label: '' });
            renderCanvas();
        }
    }
}

function selectStep(stepId) {
    selectedStepId = stepId;
    renderCanvas();
    showStepProperties(stepId);
}

function showStepProperties(stepId) {
    const step = workflowSteps[stepId];
    if (!step) return;

    const stepType = stepTypes[step.type];
    const container = document.getElementById('stepProperties');

    let html = `
        <div class="mb-3">
            <label class="form-label">${stepType.label}</label>
            <input type="text" class="form-control" value="${step.id}" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label"><?= lang('mb_step_title_en') ?></label>
            <input type="text" class="form-control" id="prop_title_en" value="${step.title_en}">
        </div>
        <div class="mb-3">
            <label class="form-label"><?= lang('mb_step_title_ar') ?></label>
            <input type="text" class="form-control" id="prop_title_ar" value="${step.title_ar}" dir="rtl">
        </div>
    `;

    // Type-specific properties
    switch (step.type) {
        case 'approval':
        case 'review':
        case 'assignment':
            html += `
                <hr>
                <h6><?= lang('mb_assignee_settings') ?></h6>
                <div class="mb-2">
                    <label class="form-label"><?= lang('mb_assignee_type') ?></label>
                    <select class="form-select" id="prop_assignee_type" onchange="toggleAssigneeFields()">
                        <option value="user" ${step.properties.assignee?.type === 'user' ? 'selected' : ''}>User</option>
                        <option value="role" ${step.properties.assignee?.type === 'role' ? 'selected' : ''}>Role</option>
                        <option value="resolver" ${step.properties.assignee?.type === 'resolver' ? 'selected' : ''}>Resolver</option>
                    </select>
                </div>
                <div class="mb-2" id="prop_assignee_user" style="display: none;">
                    <label class="form-label"><?= lang('mb_user_id') ?></label>
                    <input type="text" class="form-control" id="prop_assignee_value" value="${step.properties.assignee?.value || ''}">
                </div>
                <div class="mb-2" id="prop_assignee_role" style="display: none;">
                    <label class="form-label"><?= lang('mb_role_name') ?></label>
                    <input type="text" class="form-control" id="prop_assignee_value" value="${step.properties.assignee?.value || ''}">
                </div>
                <div class="mb-2" id="prop_assignee_resolver" style="display: none;">
                    <label class="form-label"><?= lang('mb_resolver_type') ?></label>
                    <select class="form-select" id="prop_assignee_resolver">
                        <option value="record_owner" ${step.properties.assignee?.value === 'record_owner' ? 'selected' : ''}>Record Owner</option>
                        <option value="record_creator" ${step.properties.assignee?.value === 'record_creator' ? 'selected' : ''}>Record Creator</option>
                        <option value="entity_manager" ${step.properties.assignee?.value === 'entity_manager' ? 'selected' : ''}>Entity Manager</option>
                        <option value="supervisor" ${step.properties.assignee?.value === 'supervisor' ? 'selected' : ''}>Supervisor</option>
                        <option value="department_head" ${step.properties.assignee?.value === 'department_head' ? 'selected' : ''}>Department Head</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label"><?= lang('mb_due_hours') ?></label>
                    <input type="number" class="form-control" id="prop_due" value="${step.properties.due || 24}" min="1">
                </div>
            `;
            if (step.type === 'approval') {
                html += `
                    <div class="mb-2">
                        <label class="form-label"><?= lang('mb_completion_policy') ?></label>
                        <select class="form-select" id="prop_completion_policy">
                            <option value="all" ${step.properties.completion?.policy === 'all' ? 'selected' : ''}>All Must Approve</option>
                            <option value="any" ${step.properties.completion?.policy === 'any' ? 'selected' : ''}>Any Can Approve</option>
                            <option value="min" ${step.properties.completion?.policy === 'min' ? 'selected' : ''}>Minimum Approvals</option>
                        </select>
                    </div>
                    <div class="mb-2" id="prop_min_approvals" style="display: none;">
                        <label class="form-label"><?= lang('mb_min_approvals') ?></label>
                        <input type="number" class="form-control" id="prop_min_approvals_val" value="${step.properties.completion?.min_approvals || 1}" min="1">
                    </div>
                `;
            }
            break;

        case 'branch':
            html += `
                <hr>
                <h6><?= lang('mb_branch_conditions') ?></h6>
                <div id="branchConditions">
                    ${(step.properties.conditions || []).map((c, i) => `
                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="row">
                                    <div class="col-5">
                                        <input type="text" class="form-control" value="${c.field || ''}" placeholder="Field (e.g., record.amount)">
                                    </div>
                                    <div class="col-3">
                                        <select class="form-select">
                                            <option value="eq" ${c.operator === 'eq' ? 'selected' : ''}>=</option>
                                            <option value="ne" ${c.operator === 'ne' ? 'selected' : ''}>!=</option>
                                            <option value="gt" ${c.operator === 'gt' ? 'selected' : ''}>&gt;</option>
                                            <option value="lt" ${c.operator === 'lt' ? 'selected' : ''}>&lt;</option>
                                            <option value="contains" ${c.operator === 'contains' ? 'selected' : ''}>Contains</option>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <input type="text" class="form-control" value="${c.value || ''}" placeholder="Value">
                                    </div>
                                    <div class="col-1">
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.card').remove()"><i class="bi bi-x"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addBranchCondition()"><i class="bi bi-plus me-1"></i><?= lang('mb_add_condition') ?></button>
            `;
            break;

        case 'action':
            html += `
                <hr>
                <h6><?= lang('mb_automated_actions') ?></h6>
                <div id="actionList">
                    ${(step.properties.actions || []).map((a, i) => `
                        <div class="card mb-2">
                            <div class="card-body p-2">
                                <div class="d-flex gap-2">
                                    <select class="form-select form-select-sm" style="width: auto;">
                                        <option value="update_status" ${a.type === 'update_status' ? 'selected' : ''}>Update Status</option>
                                        <option value="set_field" ${a.type === 'set_field' ? 'selected' : ''}>Set Field</option>
                                        <option value="send_notification" ${a.type === 'send_notification' ? 'selected' : ''}>Send Notification</option>
                                        <option value="send_email" ${a.type === 'send_email' ? 'selected' : ''}>Send Email</option>
                                    </select>
                                    <input type="text" class="form-control form-control-sm" value="${JSON.stringify(a.params || {})}" placeholder="Parameters (JSON)">
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.card').remove()"><i class="bi bi-x"></i></button>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addAction()"><i class="bi bi-plus me-1"></i><?= lang('mb_add_action') ?></button>
            `;
            break;

        case 'wait':
            html += `
                <hr>
                <h6><?= lang('mb_wait_settings') ?></h6>
                <div class="row mb-2">
                    <div class="col-6">
                        <label class="form-label"><?= lang('mb_duration') ?></label>
                        <input type="number" class="form-control" id="prop_wait_duration" value="${step.properties.duration || 24}" min="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label"><?= lang('mb_unit') ?></label>
                        <select class="form-select" id="prop_wait_unit">
                            <option value="minutes" ${step.properties.unit === 'minutes' ? 'selected' : ''}>Minutes</option>
                            <option value="hours" ${step.properties.unit === 'hours' ? 'selected' : ''}>Hours</option>
                            <option value="days" ${step.properties.unit === 'days' ? 'selected' : ''}>Days</option>
                        </select>
                    </div>
                </div>
            `;
            break;
    }

    // Transitions
    html += `
        <hr>
        <h6><?= lang('mb_transitions') ?></h6>
        <div id="transitionsList">
            ${(step.properties.transitions || []).map((t, i) => `
                <div class="input-group mb-2">
                    <input type="text" class="form-control" value="${t.to || ''}" placeholder="Target Step ID">
                    <input type="text" class="form-control" value="${t.on || 'complete'}" placeholder="Event (complete, approve, reject, etc.)">
                    <button type="button" class="btn btn-outline-danger" onclick="this.closest('.input-group').remove()"><i class="bi bi-x"></i></button>
                </div>
            `).join('')}
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addTransition('${stepId}')"><i class="bi bi-plus me-1"></i><?= lang('mb_add_transition') ?></button>
    `;

    container.innerHTML = html;

    // Initialize assignee toggle
    if (['approval', 'review', 'assignment'].includes(step.type)) {
        toggleAssigneeFields();
    }
}

function toggleAssigneeFields() {
    const type = document.getElementById('prop_assignee_type')?.value;
    document.getElementById('prop_assignee_user')?.style.setProperty('display', type === 'user' ? 'block' : 'none');
    document.getElementById('prop_assignee_role')?.style.setProperty('display', type === 'role' ? 'block' : 'none');
    document.getElementById('prop_assignee_resolver')?.style.setProperty('display', type === 'resolver' ? 'block' : 'none');
}

function addTransition(stepId) {
    const list = document.getElementById('transitionsList');
    list.innerHTML += `
        <div class="input-group mb-2">
            <input type="text" class="form-control" placeholder="Target Step ID">
            <input type="text" class="form-control" value="complete" placeholder="Event">
            <button type="button" class="btn btn-outline-danger" onclick="this.closest('.input-group').remove()"><i class="bi bi-x"></i></button>
        </div>
    `;
}

function addBranchCondition() {
    const container = document.getElementById('branchConditions');
    container.innerHTML += `
        <div class="card mb-2">
            <div class="card-body p-2">
                <div class="row">
                    <div class="col-5"><input type="text" class="form-control" placeholder="Field"></div>
                    <div class="col-3"><select class="form-select"><option value="eq">=</option><option value="ne">!=</option><option value="gt">&gt;</option><option value="lt">&lt;</option></select></div>
                    <div class="col-3"><input type="text" class="form-control" placeholder="Value"></div>
                    <div class="col-1"><button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.card').remove()"><i class="bi bi-x"></i></button></div>
                </div>
            </div>
        </div>
    `;
}

function addAction() {
    const container = document.getElementById('actionList');
    container.innerHTML += `
        <div class="card mb-2">
            <div class="card-body p-2">
                <div class="d-flex gap-2">
                    <select class="form-select form-select-sm" style="width: auto;">
                        <option value="update_status">Update Status</option>
                        <option value="set_field">Set Field</option>
                        <option value="send_notification">Send Notification</option>
                        <option value="send_email">Send Email</option>
                    </select>
                    <input type="text" class="form-control form-control-sm" placeholder="Parameters (JSON)">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.card').remove()"><i class="bi bi-x"></i></button>
                </div>
            </div>
        </div>
    `;
}

function saveStepProperties() {
    if (!selectedStepId) return;
    const step = workflowSteps[selectedStepId];
    if (!step) return;

    step.title_en = document.getElementById('prop_title_en')?.value || step.title_en;
    step.title_ar = document.getElementById('prop_title_ar')?.value || step.title_ar;

    // Save type-specific properties
    if (['approval', 'review', 'assignment'].includes(step.type)) {
        const assigneeType = document.getElementById('prop_assignee_type')?.value;
        let assigneeValue = '';
        if (assigneeType === 'resolver') {
            assigneeValue = document.getElementById('prop_assignee_resolver')?.value || 'record_owner';
        } else {
            assigneeValue = document.getElementById('prop_assignee_value')?.value || '';
        }
        step.properties.assignee = { type: assigneeType, value: assigneeValue };
        step.properties.due = parseInt(document.getElementById('prop_due')?.value) || 24;

        if (step.type === 'approval') {
            step.properties.completion = {
                policy: document.getElementById('prop_completion_policy')?.value || 'all',
                min_approvals: parseInt(document.getElementById('prop_min_approvals_val')?.value) || 1
            };
        }
    }

    if (step.type === 'branch') {
        step.properties.conditions = [];
        document.querySelectorAll('#branchConditions .card').forEach(card => {
            const inputs = card.querySelectorAll('input, select');
            if (inputs.length >= 3) {
                step.properties.conditions.push({
                    field: inputs[0].value,
                    operator: inputs[1].value,
                    value: inputs[2].value
                });
            }
        });
    }

    if (step.type === 'action') {
        step.properties.actions = [];
        document.querySelectorAll('#actionList .card').forEach(card => {
            const selects = card.querySelector('select');
            const input = card.querySelector('input');
            if (selects && input) {
                try {
                    step.properties.actions.push({
                        type: selects.value,
                        params: JSON.parse(input.value || '{}')
                    });
                } catch (e) {
                    step.properties.actions.push({ type: selects.value, params: {} });
                }
            }
        });
    }

    if (step.type === 'wait') {
        step.properties.duration = parseInt(document.getElementById('prop_wait_duration')?.value) || 24;
        step.properties.unit = document.getElementById('prop_wait_unit')?.value || 'hours';
    }

    // Transitions
    step.properties.transitions = [];
    document.querySelectorAll('#transitionsList .input-group').forEach(group => {
        const inputs = group.querySelectorAll('input');
        if (inputs.length >= 2 && inputs[0].value) {
            step.properties.transitions.push({
                to: inputs[0].value,
                on: inputs[1].value || 'complete'
            });
        }
    });

    renderCanvas();
    const modal = bootstrap.Modal.getInstance(document.getElementById('stepPropertyModal'));
    if (modal) modal.hide();
}

function deleteStep(stepId) {
    if (!confirm('<?= lang('confirm_delete') ?>')) return;
    delete workflowSteps[stepId];
    workflowConnections = workflowConnections.filter(c => c.from !== stepId && c.to !== stepId);
    if (selectedStepId === stepId) selectedStepId = null;
    renderCanvas();
    document.getElementById('stepProperties').innerHTML = `
        <div class="text-center text-muted py-4">
            <i class="bi bi-gear display-1"></i>
            <p class="mt-2"><?= lang('mb_select_step') ?></p>
        </div>
    `;
}

function saveWorkflow(publish = false) {
    // Save to server via AJAX
    const data = {
        entity_slug: '<?= e($entity_slug) ?>',
        name: document.getElementById('workflow_name').value,
        description: document.getElementById('workflow_description').value,
        trigger: document.getElementById('workflow_trigger').value,
        steps: workflowSteps,
        connections: workflowConnections,
        publish: publish ? 1 : 0
    };

    fetch('<?= url('index.php?module=module_builder&action=save_workflow') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= csrf_token() ?>' },
        body: JSON.stringify(data)
    }).then(r => r.json()).then(res => {
        if (res.success) {
            flash('success', '<?= lang('mb_workflow_saved') ?>' + (res.published_version ? ' (v' + res.published_version + ')' : ''));
        } else {
            flash('danger', res.message || '<?= lang('err_save_failed') ?>');
        }
    });
}

function publishWorkflow() {
    if (!confirm('<?= lang('mb_publish_confirm') ?>')) return;
    saveWorkflow(true);
}

document.addEventListener('DOMContentLoaded', renderCanvas);
</script>

