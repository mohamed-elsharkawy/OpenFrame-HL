<?php
/**
 * OpenFrame — Module: Workflow History (view)
 * Unified audit timeline for workflows and business records.
 * Filters: subject_type, subject_id, record_id, instance_id, task_id, user_id, action, q (search).
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

if (!of_user_can('business.audit.view') && !of_user_can('workflow.instances.view')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

$view = input('view', 'audit');
$page = (int) input('page', '1');

$filters = array(
    'subject_type' => input('subject_type'),
    'subject_id'   => input('subject_id'),
    'record_id'    => input('record_id'),
    'instance_id'  => input('instance_id'),
    'task_id'      => input('task_id'),
    'user_id'      => input('user_id'),
    'action'       => input('action'),
    'q'            => input('q'),
);
$filters = array_filter($filters, function ($v) { return $v !== ''; });

$result = business_audit_logs($filters, $page, 30);

$subjectTypes = array(
    'business.record'     => lang('business.record', 'Business record'),
    'workflow.instance'   => lang('workflow.instance', 'Workflow instance'),
    'workflow.task'       => lang('workflow.task', 'Workflow task'),
    'workflow.definition' => lang('workflow.definition', 'Workflow definition'),
    'business.entity_type'=> lang('business.entity_type', 'Entity type'),
);
$users = db_rows('SELECT id, username, full_name FROM ' . db_table('users') . ' ORDER BY full_name');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0"><i class="bi bi-clock-history me-2"></i><?php echo e(lang('workflow_history.title', 'Workflow History')); ?></h1>
</div>

<form method="get" class="row g-2 mb-3">
    <input type="hidden" name="module" value="workflow_history">
    <input type="hidden" name="view" value="audit">
    <div class="col-md-3">
        <select class="form-select" name="subject_type">
            <option value=""><?php echo e(lang('common.all', 'All types')); ?></option>
            <?php foreach ($subjectTypes as $k => $v): ?>
                <option value="<?php echo e($k); ?>" <?php echo $filters['subject_type'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="user_id">
            <option value=""><?php echo e(lang('common.all', 'All users')); ?></option>
            <?php foreach ($users as $u): ?>
                <option value="<?php echo (int) $u['id']; ?>" <?php echo $filters['user_id'] == $u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <input class="form-control" name="q" placeholder="<?php echo e(lang('common.search', 'Search')); ?>" value="<?php echo e(input('q')); ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i><?php echo e(lang('common.filter', 'Filter')); ?></button>
    </div>
    <div class="col-auto">
        <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=workflow_history')); ?>"><?php echo e(lang('common.clear', 'Clear')); ?></a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th><?php echo e(lang('workflow_history.when', 'When')); ?></th>
                    <th><?php echo e(lang('workflow_history.who', 'Who')); ?></th>
                    <th><?php echo e(lang('workflow_history.what', 'What')); ?></th>
                    <th><?php echo e(lang('workflow_history.subject', 'Subject')); ?></th>
                    <th><?php echo e(lang('workflow_history.action', 'Action')); ?></th>
                    <th class="text-end"><?php echo e(lang('common.actions', 'Details')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($result['rows'])): ?>
                <tr><td colspan="6" class="text-center text-muted py-4"><?php echo e(lang('workflow_history.no_logs', 'No audit entries.')); ?></td></tr>
            <?php else: ?>
                <?php foreach ($result['rows'] as $a): ?>
                    <tr>
                        <td class="small text-muted"><?php echo e($a['created_at']); ?></td>
                        <td><?php echo e($a['user_name'] ?? '—'); ?></td>
                        <td><?php echo e($a['message']); ?></td>
                        <td class="small">
                            <?php if ($a['record_id']): ?>
                                <a href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $a['record_id'])); ?>">Record #<?php echo (int) $a['record_id']; ?></a>
                            <?php elseif ($a['instance_id']): ?>
                                <a href="<?php echo e(url('index.php?module=workflows&view=instance&id=' . (int) $a['instance_id'])); ?>">Instance #<?php echo (int) $a['instance_id']; ?></a>
                            <?php elseif ($a['task_id']): ?>
                                <a href="<?php echo e(url('index.php?module=my_tasks&view=task&id=' . (int) $a['task_id'])); ?>">Task #<?php echo (int) $a['task_id']; ?></a>
                            <?php elseif ($a['subject_id']): ?>
                                <?php echo e($a['subject_type'] ?? '-'); ?> #<?php echo (int) $a['subject_id']; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><span class="badge text-bg-light"><?php echo e($a['action']); ?></span></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=workflow_history&view=detail&id=' . (int) $a['id'])); ?>"><i class="bi bi-eye"></i></a>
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
                <a class="btn btn-sm <?php echo $i === $result['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo e(url('index.php?module=workflow_history&view=audit&page=' . $i)); ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
