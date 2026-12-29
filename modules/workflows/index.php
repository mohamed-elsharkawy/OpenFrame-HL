<?php
/**
 * OpenFrame — Module: Workflows (view)
 * Workflow definition management: header, structured step builder,
 * publishing, version history and instance monitoring.
 * POST writes are delegated to modules/workflows/actions/.
 *
 * Screens: ?module=workflows
 *          &view=edit&id=<id>        header + triggers
 *          &view=steps&id=<id>       step/transition builder
 *          &view=versions&id=<id>    version history
 *          &view=instances           instance monitoring
 *          &view=instance&id=<id>    instance detail + timeline
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

$action = input('action');
if ($action !== '' && preg_match('/^[A-Za-z0-9_]+$/', $action) && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

$view = input('view', 'list');
$curLang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);

/* ------------------------------------------------------------------
 * Working-draft helpers for the builder
 * ------------------------------------------------------------------ */

/**
 * The definition document the builder works on: the latest draft version,
 * else a copy of the latest published version, else a skeleton.
 *
 * @param int $workflowId
 * @return array  ['definition' => array, 'version_id' => int|null]
 */
function wfmod_working_definition($workflowId)
{
    $draft = db_row('SELECT * FROM ' . db_table('workflow_versions')
        . ' WHERE workflow_id = ? AND status = ? ORDER BY version DESC LIMIT 1',
        array((int) $workflowId, 'draft'));
    if ($draft) {
        $def = json_decode((string) $draft['definition'], true);
        return array('definition' => is_array($def) ? $def : array(), 'version_id' => (int) $draft['id']);
    }
    $published = workflow_latest_published((int) $workflowId);
    if ($published) {
        $def = json_decode((string) $published['definition'], true);
        return array('definition' => is_array($def) ? $def : array(), 'version_id' => null);
    }
    return array('definition' => array(
        'start_step' => 'start',
        'steps' => array(
            'start' => array('type' => 'start', 'title_en' => 'Start', 'title_ar' => 'بداية', 'transitions' => array()),
            'end'   => array('type' => 'end', 'title_en' => 'End', 'title_ar' => 'نهاية', 'outcome' => 'completed'),
        ),
    ), 'version_id' => null);
}

/**
 * Persist the working definition as the latest draft (in place if possible).
 *
 * @param int   $workflowId
 * @param array $definition
 * @return int version id
 */
function wfmod_save_draft_in_place($workflowId, array $definition)
{
    $errors = workflow_validate_definition($definition);
    if ($errors) {
        throw new InvalidArgumentException('Invalid workflow: ' . implode('; ', array_slice($errors, 0, 5)));
    }
    $draft = db_row('SELECT id FROM ' . db_table('workflow_versions')
        . ' WHERE workflow_id = ? AND status = ? ORDER BY version DESC LIMIT 1',
        array((int) $workflowId, 'draft'));
    if ($draft) {
        db_update('workflow_versions', array('definition' => json_encode($definition, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), 'id = ?', array((int) $draft['id']));
        return (int) $draft['id'];
    }
    return workflow_save_draft((int) $workflowId, $definition);
}

/* ==================================================================
 * LIST
 * ================================================================== */
function wfmod_view_list()
{
    $defs = workflow_definitions_all(true);
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-diagram-3 me-2"></i><?php echo e(lang('workflow.title', 'Workflows')); ?></h1>
        <a class="btn btn-primary btn-sm" href="<?php echo e(url('index.php?module=workflows&view=edit&id=new')); ?>"><i class="bi bi-plus-lg me-1"></i><?php echo e(lang('workflow.new', 'New workflow')); ?></a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(lang('workflow.name', 'Workflow')); ?></th>
                        <th><?php echo e(lang('workflow.slug', 'Slug')); ?></th>
                        <th><?php echo e(lang('workflow.versions', 'Versions')); ?></th>
                        <th><?php echo e(lang('workflow.latest', 'Latest published')); ?></th>
                        <th><?php echo e(lang('workflow.status', 'Status')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($defs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4"><?php echo e(lang('workflow.none', 'No workflows yet.')); ?></td></tr>
                <?php else: ?>
                    <?php foreach ($defs as $w):
                        $latest = workflow_latest_published((int) $w['id']);
                        $nVersions = (int) db_count('workflow_versions', 'workflow_id = ?', array((int) $w['id']));
                        ?>
                        <tr>
                            <td>
                                <a href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $w['id'])); ?>"><?php echo e($w['name_en']); ?></a>
                                <?php if ($w['name_ar'] !== ''): ?><span class="text-muted small"> / <?php echo e($w['name_ar']); ?></span><?php endif; ?>
                            </td>
                            <td><code><?php echo e($w['slug']); ?></code></td>
                            <td><?php echo $nVersions; ?></td>
                            <td><?php echo $latest ? 'v' . (int) $latest['version'] . ' (' . e($latest['published_at'] ?? '-') . ')' : '<span class="text-muted">—</span>'; ?></td>
                            <td><span class="badge text-bg-<?php echo $w['enabled'] ? 'success' : 'secondary'; ?>"><?php echo $w['enabled'] ? e(lang('workflow.enabled', 'Enabled')) : e(lang('workflow.disabled', 'Disabled')); ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $w['id'])); ?>" title="Builder"><i class="bi bi-pencil-square"></i></a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=versions&id=' . (int) $w['id'])); ?>" title="Versions"><i class="bi bi-clock-history"></i></a>
                                <a class="btn btn-sm btn-outline-info" href="<?php echo e(url('index.php?module=workflows&view=instances&workflow_id=' . (int) $w['id'])); ?>" title="Instances"><i class="bi bi-list-stars"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * HEADER + TRIGGERS
 * ================================================================== */
function wfmod_view_edit()
{
    $idParam = input('id');
    if ($idParam === 'new') {
        $w = null;
    } else {
        $w = workflow_definition_get((int) $idParam);
        if (!$w) {
            echo '<div class="alert alert-danger">' . e(lang('workflow.not_found', 'Workflow not found.')) . '</div>';
            return;
        }
    }
    $types = business_entity_types(true);
    $triggers = $w ? workflow_triggers((int) $w['id']) : array();
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-diagram-3 me-2"></i><?php echo $w ? e(lang('workflow.edit', 'Edit workflow')) . ': ' . e($w['name_en']) : e(lang('workflow.new', 'New workflow')); ?></h1>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows')); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="definition_save">
                <input type="hidden" name="id" value="<?php echo $w ? (int) $w['id'] : 0; ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(lang('workflow.slug', 'Slug')); ?> <span class="text-danger">*</span></label>
                        <input class="form-control" name="slug" value="<?php echo e($w['slug'] ?? ''); ?>" required pattern="[a-z0-9_-]+">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(lang('common.name', 'Name (English)')); ?> <span class="text-danger">*</span></label>
                        <input class="form-control" name="name_en" value="<?php echo e($w['name_en'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(lang('common.name', 'Name (Arabic)')); ?></label>
                        <input class="form-control" name="name_ar" value="<?php echo e($w['name_ar'] ?? ''); ?>" dir="rtl">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo e(lang('workflow.entity_type', 'Associated entity type')); ?></label>
                        <select class="form-select" name="entity_type_id">
                            <option value="">—</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?php echo (int) $t['id']; ?>" <?php echo ($w['entity_type_id'] ?? 0) == $t['id'] ? 'selected' : ''; ?>><?php echo e($t['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?php echo e(lang('common.description', 'Description (English)')); ?></label>
                        <textarea class="form-control" name="description_en" rows="2"><?php echo e($w['description_en'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?php echo e(lang('common.description', 'Description (Arabic)')); ?></label>
                        <textarea class="form-control" name="description_ar" rows="2" dir="rtl"><?php echo e($w['description_ar'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?php echo e(lang('common.save', 'Save')); ?></button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($w): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="card-title mb-0"><i class="bi bi-lightning-charge me-2"></i><?php echo e(lang('workflow.triggers', 'Triggers')); ?></h5>
        </div>
        <div class="card-body">
            <form method="post" class="row g-2 mb-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="trigger_save">
                <input type="hidden" name="workflow_id" value="<?php echo (int) $w['id']; ?>">
                <div class="col-md-5">
                    <select class="form-select" name="event">
                        <option value="">—</option>
                        <option value="business.record.created"><?php echo e(lang('workflow.trigger_event_record_created', 'Record created')); ?></option>
                        <option value="business.record.updated"><?php echo e(lang('workflow.trigger_event_record_updated', 'Record updated')); ?></option>
                        <option value="workflow.completed"><?php echo e(lang('workflow.trigger_event_workflow_completed', 'Workflow completed')); ?></option>
                        <option value="workflow.started"><?php echo e(lang('workflow.trigger_event_workflow_started', 'Workflow started')); ?></option>
                        <option value="task.completed"><?php echo e(lang('workflow.trigger_event_task_completed', 'Task completed')); ?></option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-outline-primary" type="submit"><?php echo e(lang('workflow.add_trigger', 'Add trigger')); ?></button>
                </div>
            </form>
            <?php if (empty($triggers)): ?>
                <p class="text-muted small mb-0"><?php echo e(lang('workflow.no_triggers', 'No triggers.')); ?></p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($triggers as $tr): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <code><?php echo e($tr['event']); ?></code>
                            <span class="badge text-bg-<?php echo $tr['enabled'] ? 'success' : 'secondary'; ?>"><?php echo $tr['enabled'] ? e(lang('workflow.enabled', 'Enabled')) : e(lang('workflow.disabled', 'Disabled')); ?></span>
                            <form method="post" class="d-inline ms-2">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="trigger_delete">
                                <input type="hidden" name="id" value="<?php echo (int) $tr['id']; ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <?php endif;
}

/* ==================================================================
 * STEP BUILDER
 * ================================================================== */
function wfmod_view_steps()
{
    $workflow = workflow_definition_get((int) input('id'));
    if (!$workflow) {
        echo '<div class="alert alert-danger">' . e(lang('workflow.not_found', 'Workflow not found.')) . '</div>';
        return;
    }
    $work = wfmod_working_definition((int) $workflow['id']);
    $def = $work['definition'];
    $steps = isset($def['steps']) && is_array($def['steps']) ? $def['steps'] : array();
    $stepTypes = workflow_step_types();
    $assigneeTypes = workflow_assignee_types();

    $editKey = input('edit_step');
    $editing = $editKey !== '' && isset($steps[$editKey]) ? $steps[$editKey] : null;

    // Build target-step options (for transitions)
    $stepOptions = '';
    foreach ($steps as $k => $s) {
        $stepOptions .= '<option value="' . e($k) . '">' . e($k) . '</option>';
    }
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <a href="<?php echo e(url('index.php?module=workflows')); ?>" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i></a>
            <i class="bi bi-diagram-3 me-2"></i><?php echo e(lang('workflow.builder', 'Workflow builder')); ?> — <?php echo e($workflow['name_en']); ?>
        </h1>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=versions&id=' . (int) $workflow['id'])); ?>"><?php echo e(lang('workflow.versions', 'Versions')); ?></a>
            <form method="post" class="d-inline">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="publish">
                <input type="hidden" name="id" value="<?php echo (int) $workflow['id']; ?>">
                <button class="btn btn-sm btn-success" type="submit" onclick="return confirm('<?php echo e(lang('workflow.confirm_publish', 'Publish this workflow?')); ?>');">
                    <i class="bi bi-rocket-takeoff me-1"></i><?php echo e(lang('workflow.publish', 'Publish')); ?>
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <!-- Step list -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-list-steps me-2"></i><?php echo e(lang('workflow.steps', 'Steps')); ?></h5>
                    <a class="btn btn-sm btn-primary" href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $workflow['id'] . '&edit_step=new')); ?>"><i class="bi bi-plus-lg me-1"></i><?php echo e(lang('workflow.add_step', 'Add step')); ?></a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($steps as $key => $s): ?>
                            <?php $type = $s['type'] ?? ''; ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <code><?php echo e($key); ?></code>
                                    <span class="badge text-bg-light ms-2"><?php echo e($stepTypes[$type] ?? $type); ?></span>
                                    <?php if ($type === 'end'): ?><span class="badge text-bg-<?php echo ($s['outcome'] ?? 'completed') === 'completed' ? 'success' : 'danger'; ?> ms-1"><?php echo e($s['outcome'] ?? 'completed'); ?></span><?php endif; ?>
                                    <div class="small text-muted">
                                        <?php
                                        $trs = isset($s['transitions']) && is_array($s['transitions']) ? $s['transitions'] : array();
                                        if ($trs):
                                            foreach ($trs as $tr):
                                                echo '<span class="me-2"><i class="bi bi-arrow-right"></i> ' . e($tr['to'] ?? '') . ' [' . e($tr['on'] ?? 'complete') . ']</span>';
                                            endforeach;
                                        elseif ($type !== 'end' && $type !== 'start'):
                                            echo '<i>' . e(lang('workflow.no_transitions', 'no transitions')) . '</i>';
                                        endif;
                                        ?>
                                    </div>
                                </div>
                                <div class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $workflow['id'] . '&edit_step=' . e($key))); ?>"><i class="bi bi-pencil"></i></a>
                                    <?php if (!in_array($type, array('start', 'end'), true)): ?>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete step?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="step_delete">
                                            <input type="hidden" name="id" value="<?php echo (int) $workflow['id']; ?>">
                                            <input type="hidden" name="step_key" value="<?php echo e($key); ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step form -->
        <div class="col-lg-5">
            <?php if (input('edit_step') === 'new' || $editing): ?>
                <?php
                $isNew = !$editing;
                $s = $editing ? $editing : array('type' => 'approval', 'title_en' => '', 'title_ar' => '', 'description' => '', 'transitions' => array());
                $assignee = isset($s['assignee']) && is_array($s['assignee']) ? $s['assignee'] : array('type' => 'user', 'value' => '', 'fallback' => 'escalate_admin');
                $completion = isset($s['completion']) && is_array($s['completion']) ? $s['completion'] : array('policy' => 'all', 'min_approvals' => 1);
                ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0"><?php echo $isNew ? e(lang('workflow.add_step', 'Add step')) : e(lang('common.edit', 'Edit')) . ': ' . e($editKey); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="step_save">
                            <input type="hidden" name="id" value="<?php echo (int) $workflow['id']; ?>">
                            <input type="hidden" name="orig_key" value="<?php echo e($isNew ? '' : $editKey); ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label"><?php echo e(lang('workflow.step_key', 'Step key')); ?> <span class="text-danger">*</span></label>
                                    <input class="form-control" name="step_key" value="<?php echo e($isNew ? '' : $editKey); ?>" required pattern="[a-z0-9_-]+">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><?php echo e(lang('workflow.step_type', 'Type')); ?></label>
                                    <select class="form-select" name="step_type">
                                        <?php foreach ($stepTypes as $tk => $tl): ?>
                                            <option value="<?php echo e($tk); ?>" <?php echo $s['type'] === $tk ? 'selected' : ''; ?>><?php echo e($tl); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><?php echo e(lang('common.name', 'Title (English)')); ?></label>
                                    <input class="form-control" name="title_en" value="<?php echo e($s['title_en'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><?php echo e(lang('common.name', 'Title (Arabic)')); ?></label>
                                    <input class="form-control" name="title_ar" value="<?php echo e($s['title_ar'] ?? ''); ?>" dir="rtl">
                                </div>
                                <div class="col-12">
                                    <label class="form-label"><?php echo e(lang('common.description', 'Description')); ?></label>
                                    <textarea class="form-control" name="description" rows="2"><?php echo e($s['description'] ?? ''); ?></textarea>
                                </div>

                                <?php if (in_array($s['type'], array('approval', 'review', 'assignment', 'input'), true)): ?>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.assignee_type', 'Assignee type')); ?></label>
                                        <select class="form-select" name="assignee_type">
                                            <?php foreach ($assigneeTypes as $atk => $atl): ?>
                                                <option value="<?php echo e($atk); ?>" <?php echo ($assignee['type'] ?? '') === $atk ? 'selected' : ''; ?>><?php echo e($atl); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.assignee_value', 'Value')); ?></label>
                                        <input class="form-control" name="assignee_value" value="<?php echo e($assignee['value'] ?? ''); ?>">
                                        <div class="form-text">user id / resolver key / role name</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.fallback', 'Fallback')); ?></label>
                                        <select class="form-select" name="fallback">
                                            <option value="" <?php echo ($assignee['fallback'] ?? '') === '' ? 'selected' : ''; ?>>—</option>
                                            <option value="escalate_admin" <?php echo ($assignee['fallback'] ?? '') === 'escalate_admin' ? 'selected' : ''; ?>><?php echo e(lang('workflow.fallback_escalate_admin', 'Escalate to admins')); ?></option>
                                            <option value="auto_approve" <?php echo ($assignee['fallback'] ?? '') === 'auto_approve' ? 'selected' : ''; ?>><?php echo e(lang('workflow.fallback_auto_approve', 'Auto-approve')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.completion_policy', 'Completion policy')); ?></label>
                                        <select class="form-select" name="completion_policy">
                                            <option value="all" <?php echo ($completion['policy'] ?? 'all') === 'all' ? 'selected' : ''; ?>><?php echo e(lang('workflow.policy_all', 'All must approve')); ?></option>
                                            <option value="any" <?php echo ($completion['policy'] ?? '') === 'any' ? 'selected' : ''; ?>><?php echo e(lang('workflow.policy_any', 'Any one approval')); ?></option>
                                            <option value="min" <?php echo ($completion['policy'] ?? '') === 'min' ? 'selected' : ''; ?>><?php echo e(lang('workflow.policy_min', 'Minimum number')); ?></option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.min_approvals', 'Min approvals')); ?></label>
                                        <input class="form-control" type="number" name="min_approvals" value="<?php echo e($completion['min_approvals'] ?? 1); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.due_hours', 'Due after (hours)')); ?></label>
                                        <input class="form-control" type="number" name="due" value="<?php echo e($s['due'] ?? 0); ?>">
                                    </div>
                                <?php endif; ?>

                                <?php if ($s['type'] === 'wait'): ?>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.wait_hours', 'Wait (hours)')); ?></label>
                                        <input class="form-control" type="number" name="hours" value="<?php echo e($s['hours'] ?? 1); ?>">
                                    </div>
                                <?php endif; ?>

                                <?php if ($s['type'] === 'end'): ?>
                                    <div class="col-md-6">
                                        <label class="form-label"><?php echo e(lang('workflow.outcome', 'Outcome')); ?></label>
                                        <select class="form-select" name="outcome">
                                            <option value="completed" <?php echo ($s['outcome'] ?? 'completed') === 'completed' ? 'selected' : ''; ?>><?php echo e(lang('workflow.outcome_completed', 'Completed')); ?></option>
                                            <option value="rejected" <?php echo ($s['outcome'] ?? '') === 'rejected' ? 'selected' : ''; ?>><?php echo e(lang('workflow.outcome_rejected', 'Rejected')); ?></option>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if ($s['type'] === 'action'): ?>
                                    <div class="col-12">
                                        <label class="form-label"><?php echo e(lang('workflow.actions_json', 'Actions (JSON)')); ?></label>
                                        <textarea class="form-control font-monospace" name="actions_json" rows="4" placeholder="<?php echo e(lang('workflow.actions_json_placeholder', '[{\"action\":\"update_status\",\"params\":{\"status\":\"approved\"}}]')); ?>"><?php
                                            echo e(json_encode($s['actions'] ?? array(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                                        ?></textarea>
                                    </div>
                                <?php endif; ?>

                                <!-- Transitions -->
                                <div class="col-12">
                                    <label class="form-label"><?php echo e(lang('workflow.transitions', 'Transitions')); ?></label>
                                    <div id="transRows">
                                        <?php
                                        $trs = isset($s['transitions']) && is_array($s['transitions']) ? $s['transitions'] : array();
                                        if (empty($trs)) { $trs = array(array('to' => '', 'on' => 'complete', 'condition' => null)); }
                                        foreach ($trs as $tr):
                                            ?>
                                            <div class="row g-1 mb-1 trans-row">
                                                <div class="col-md-4">
                                                    <select class="form-select form-select-sm" name="tr_to[]">
                                                        <option value="">—</option>
                                                        <?php foreach ($steps as $k2 => $s2):
                                                            $sel = ($tr['to'] ?? '') === $k2 ? ' selected' : ''; ?>
                                                            <option value="<?php echo e($k2); ?>"<?php echo $sel; ?>><?php echo e($k2); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <select class="form-select form-select-sm" name="tr_on[]">
                                                        <?php foreach (array('complete', 'approve', 'reject', 'return', 'skip', 'default') as $on):
                                                            $sel = ($tr['on'] ?? 'complete') === $on ? ' selected' : ''; ?>
                                                            <option value="<?php echo e($on); ?>"<?php echo $sel; ?>><?php echo e($on); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <input class="form-control form-control-sm font-monospace" name="tr_cond[]" value="<?php echo $tr['condition'] ? e(json_encode($tr['condition'], JSON_UNESCAPED_UNICODE)) : ''; ?>" placeholder="<?php echo e(lang('workflow.condition_json_placeholder', 'condition JSON (optional)')); ?>">
                                                </div>
                                                <div class="col-md-1">
                                                    <button class="btn btn-sm btn-outline-danger w-100 trans-remove" type="button"><i class="bi bi-x-lg"></i></button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary" type="button" id="addTransRow"><i class="bi bi-plus-lg"></i> <?php echo e(lang('workflow.add_transition', 'Add transition')); ?></button>
                                </div>
                            </div>
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $workflow['id'])); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
                                <button class="btn btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                    (function () {
                        var addBtn = document.getElementById('addTransRow');
                        var rows = document.getElementById('transRows');
                        var targets = <?php echo json_encode(array_keys($steps)); ?>;
                        var opts = '';
                        targets.forEach(function (k) { opts += '<option value="' + k + '">' + k + '</option>'; });
                        addBtn.addEventListener('click', function () {
                            var div = document.createElement('div');
                            div.className = 'row g-1 mb-1 trans-row';
                            div.innerHTML =
                                '<div class="col-md-4"><select class="form-select form-select-sm" name="tr_to[]"><option value="">—</option>' + opts + '</select></div>' +
                                '<div class="col-md-3"><select class="form-select form-select-sm" name="tr_on[]">' +
                                ['complete','approve','reject','return','skip','default'].map(function (o) { return '<option value="' + o + '"><?php echo e(lang('workflow.transition_on_' . $o, $o)); ?></option>'; }).join('') +
                                '</select></div>' +
                                '<div class="col-md-4"><input class="form-control form-control-sm font-monospace" name="tr_cond[]" placeholder="<?php echo e(lang('workflow.condition_json_placeholder', 'condition JSON (optional)')); ?>"></div>' +
                                '<div class="col-md-1"><button class="btn btn-sm btn-outline-danger w-100 trans-remove" type="button"><i class="bi bi-x-lg"></i></button></div>';
                            rows.appendChild(div);
                        });
                        rows.addEventListener('click', function (e) {
                            if (e.target.closest('.trans-remove')) {
                                e.target.closest('.trans-row').remove();
                            }
                        });
                    })();
                </script>
            <?php else: ?>
                <div class="alert alert-info">
                    <?php echo e(lang('workflow.select_step', 'Select "Add step" or edit an existing step to configure it.')); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * VERSIONS
 * ================================================================== */
function wfmod_view_versions()
{
    $workflow = workflow_definition_get((int) input('id'));
    if (!$workflow) {
        echo '<div class="alert alert-danger">' . e(lang('workflow.not_found', 'Workflow not found.')) . '</div>';
        return;
    }
    $versions = workflow_versions((int) $workflow['id']);
    $diffA = (int) input('diff_a');
    $diffB = (int) input('diff_b');
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-clock-history me-2"></i><?php echo e(lang('workflow.versions', 'Versions')); ?> — <?php echo e($workflow['name_en']); ?></h1>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=steps&id=' . (int) $workflow['id'])); ?>"><?php echo e(lang('common.back', 'Back')); ?></a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(lang('workflow.version', 'Version')); ?></th>
                        <th><?php echo e(lang('workflow.status', 'Status')); ?></th>
                        <th><?php echo e(lang('workflow.published_at', 'Published at')); ?></th>
                        <th><?php echo e(lang('workflow.steps', 'Steps')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($versions as $v):
                    $def = json_decode((string) $v['definition'], true);
                    $n = is_array($def) && isset($def['steps']) ? count($def['steps']) : 0; ?>
                    <tr>
                        <td><strong>v<?php echo (int) $v['version']; ?></strong></td>
                        <td><span class="badge text-bg-<?php echo $v['status'] === 'published' ? 'success' : ($v['status'] === 'draft' ? 'warning' : 'secondary'); ?>"><?php echo e($v['status']); ?></span></td>
                        <td><?php echo e($v['published_at'] ?? '-'); ?></td>
                        <td><?php echo $n; ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=versions&id=' . (int) $workflow['id'] . '&diff_a=' . (int) $v['id'] . '&diff_b=' . $diffB)); ?>">A</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflows&view=versions&id=' . (int) $workflow['id'] . '&diff_a=' . $diffA . '&diff_b=' . (int) $v['id'])); ?>">B</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($diffA > 0 && $diffB > 0 && $diffA !== $diffB):
        $va = workflow_version_get($diffA);
        $vb = workflow_version_get($diffB);
        if ($va && $vb):
            $da = json_decode((string) $va['definition'], true);
            $db = json_decode((string) $vb['definition'], true);
            $diff = workflow_definition_diff($da, $db);
            ?>
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0">v<?php echo (int) $va['version']; ?> vs v<?php echo (int) $vb['version']; ?></h5></div>
                <div class="card-body">
                    <p><span class="badge text-bg-success">Added: <?php echo implode(', ', array_map('e', $diff['added'])); ?></span>
                        <span class="badge text-bg-danger">Removed: <?php echo implode(', ', array_map('e', $diff['removed'])); ?></span>
                        <span class="badge text-bg-warning">Changed: <?php echo implode(', ', array_map('e', $diff['changed'])); ?></span></p>
                </div>
            </div>
        <?php endif;
    endif;
}

/* ==================================================================
 * INSTANCES
 * ================================================================== */
function wfmod_view_instances()
{
    $filters = array(
        'workflow_id' => input('workflow_id'),
        'status'      => input('status'),
    );
    $page = (int) input('page', '1');
    $result = workflow_instances(array_filter($filters, function ($v) { return $v !== ''; }), $page, 20);
    $defs = workflow_definitions_all(true);
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-list-stars me-2"></i><?php echo e(lang('workflow.instances', 'Workflow instances')); ?></h1>
    </div>

    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="module" value="workflows">
        <input type="hidden" name="view" value="instances">
        <div class="col-md-4">
            <select class="form-select" name="workflow_id">
                <option value=""><?php echo e(lang('workflow.all_workflows', 'All workflows')); ?></option>
                <?php foreach ($defs as $d): ?>
                    <option value="<?php echo (int) $d['id']; ?>" <?php echo $filters['workflow_id'] == $d['id'] ? 'selected' : ''; ?>><?php echo e($d['name_en']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value=""><?php echo e(lang('workflow.all_statuses', 'All statuses')); ?></option>
                <?php foreach (array('running', 'waiting', 'completed', 'rejected', 'cancelled', 'failed', 'suspended') as $st): ?>
                    <option value="<?php echo e($st); ?>" <?php echo $filters['status'] === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-funnel me-1"></i><?php echo e(lang('common.filter', 'Filter')); ?></button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th><?php echo e(lang('workflow.name', 'Workflow')); ?></th>
                        <th><?php echo e(lang('workflow.status', 'Status')); ?></th>
                        <th><?php echo e(lang('workflow.record', 'Record')); ?></th>
                        <th><?php echo e(lang('workflow.started', 'Started')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($result['rows'])): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4"><?php echo e(lang('workflow.no_instances', 'No instances found.')); ?></td></tr>
                <?php else: ?>
                    <?php foreach ($result['rows'] as $ins): ?>
                        <tr>
                            <td><a href="<?php echo e(url('index.php?module=workflows&view=instance&id=' . (int) $ins['id'])); ?>">#<?php echo (int) $ins['id']; ?></a></td>
                            <td><?php echo e($ins['workflow_name_en']); ?></td>
                            <td><span class="badge text-bg-<?php echo $ins['status'] === 'completed' ? 'success' : ($ins['status'] === 'running' || $ins['status'] === 'waiting' ? 'primary' : 'danger'); ?>"><?php echo e($ins['status']); ?></span></td>
                            <td><?php echo $ins['record_id'] ? '<a href="' . e(url('index.php?module=business&view=record&id=' . (int) $ins['record_id'])) . '">#' . (int) $ins['record_id'] . '</a>' : '—'; ?></td>
                            <td class="small text-muted"><?php echo e($ins['started_at']); ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=workflows&view=instance&id=' . (int) $ins['id'])); ?>"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <div class="card-footer">
                <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                    <a class="btn btn-sm <?php echo $i === $result['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo e(url('index.php?module=workflows&view=instances&page=' . $i)); ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/* ==================================================================
 * INSTANCE DETAIL
 * ================================================================== */
function wfmod_view_instance()
{
    $ins = workflow_instance_get((int) input('id'));
    if (!$ins) {
        echo '<div class="alert alert-danger">' . e(lang('workflow.instance_not_found', 'Instance not found.')) . '</div>';
        return;
    }
    $executions = workflow_step_executions((int) $ins['id']);
    $tasks = db_rows('SELECT * FROM ' . db_table('workflow_tasks') . ' WHERE instance_id = ? ORDER BY id', array((int) $ins['id']));
    $logs = workflow_logs((int) $ins['id']);
    $def = wf_instance_definition($ins);
    $steps = isset($def['steps']) ? $def['steps'] : array();
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <a href="<?php echo e(url('index.php?module=workflows&view=instances')); ?>" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i></a>
            <i class="bi bi-diagram-3 me-2"></i><?php echo e(lang('workflow.instance', 'Instance')); ?> #<?php echo (int) $ins['id']; ?>
            <span class="badge text-bg-<?php echo $ins['status'] === 'completed' ? 'success' : ($ins['status'] === 'running' || $ins['status'] === 'waiting' ? 'primary' : 'danger'); ?> ms-2"><?php echo e($ins['status']); ?></span>
        </h1>
        <?php if (in_array($ins['status'], array('running', 'waiting', 'suspended'), true)): ?>
            <form method="post" onsubmit="return confirm('Cancel this instance?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="instance_cancel">
                <input type="hidden" name="id" value="<?php echo (int) $ins['id']; ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x-circle me-1"></i><?php echo e(lang('workflow.cancel_instance', 'Cancel instance')); ?></button>
            </form>
        <?php endif; ?>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('workflow.details', 'Details')); ?></h5></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><th class="text-muted" style="width:35%"><?php echo e(lang('workflow.name', 'Workflow')); ?></th><td><?php echo e($ins['workflow_name_en']); ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('workflow.version', 'Version')); ?></th><td>v<?php echo (int) $ins['version_id']; ?> (pinned)</td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('workflow.record', 'Record')); ?></th>
                            <td><?php echo $ins['record_id'] ? '<a href="' . e(url('index.php?module=business&view=record&id=' . (int) $ins['record_id'])) . '">#' . (int) $ins['record_id'] . '</a>' : '—'; ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('workflow.started', 'Started')); ?></th><td><?php echo e($ins['started_at']); ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('workflow.completed', 'Completed')); ?></th><td><?php echo e($ins['completed_at'] ?? '-'); ?></td></tr>
                        <?php if ($ins['cancel_reason']): ?><tr><th class="text-muted"><?php echo e(lang('workflow.cancel_reason', 'Cancel reason')); ?></th><td><?php echo e($ins['cancel_reason']); ?></td></tr><?php endif; ?>
                    </table>
                    <?php if (!empty($ins['variables'])): ?>
                        <h6 class="mt-3"><?php echo e(lang('workflow.variables', 'Variables')); ?></h6>
                        <pre class="small bg-body-tertiary rounded p-2"><?php echo e(json_encode($ins['variables'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); ?></pre>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('workflow.steps_execution', 'Step executions')); ?></h5></div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($executions as $ex): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <code><?php echo e($ex['step_key']); ?></code>
                                    <span class="badge text-bg-light ms-2"><?php echo e($ex['step_type']); ?></span>
                                </div>
                                <span class="badge text-bg-<?php echo $ex['status'] === 'completed' ? 'success' : ($ex['status'] === 'active' ? 'primary' : ($ex['status'] === 'failed' ? 'danger' : 'secondary')); ?>"><?php echo e($ex['status']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('workflow.tasks', 'Tasks')); ?></h5></div>
                <div class="card-body p-0">
                    <?php if (empty($tasks)): ?>
                        <p class="text-muted small p-3 mb-0"><?php echo e(lang('workflow.no_tasks', 'No tasks.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($tasks as $t): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="<?php echo e(url('index.php?module=my_tasks&view=task&id=' . (int) $t['id'])); ?>"><?php echo e($t['title_en']); ?></a>
                                        <div class="small text-muted"><?php echo e($t['assignee_type']); ?>: <?php echo e($t['assigned_user_id'] ? (db_find('users', (int) $t['assigned_user_id'])['full_name'] ?? '—') : '—'); ?></div>
                                    </div>
                                    <span class="badge text-bg-<?php echo $t['status'] === 'pending' ? 'warning' : ($t['status'] === 'approved' || $t['status'] === 'completed' ? 'success' : 'secondary'); ?>"><?php echo e($t['status']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('workflow.logs', 'Logs')); ?></h5></div>
                <div class="card-body p-0">
                    <?php if (empty($logs)): ?>
                        <p class="text-muted small p-3 mb-0">—</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($logs as $l): ?>
                                <li class="list-group-item small px-3">
                                    <span class="badge text-bg-<?php echo $l['level'] === 'error' ? 'danger' : ($l['level'] === 'warning' ? 'warning' : 'secondary'); ?>"><?php echo e($l['level']); ?></span>
                                    <?php echo e($l['message']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * DISPATCH
 * ================================================================== */
switch ($view) {
    case 'edit':
        wfmod_view_edit();
        break;
    case 'steps':
        wfmod_view_steps();
        break;
    case 'versions':
        wfmod_view_versions();
        break;
    case 'instances':
        wfmod_view_instances();
        break;
    case 'instance':
        wfmod_view_instance();
        break;
    default:
        wfmod_view_list();
        break;
}
