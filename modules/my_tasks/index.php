<?php
/**
 * OpenFrame — Module: My Tasks (view)
 * Personal task inbox with filters: pending, awaiting approval, delegated,
 * reassigned by me, completed, overdue, all. Task detail with actions.
 * POST actions: approve, reject, return, info, delegate, reassign, escalate, complete, skip, cancel.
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

/* ==================================================================
 * LIST (main inbox)
 * ================================================================== */
function my_tasks_view_list()
{
    $scope = input('scope', 'pending');
    $page = (int) input('page', '1');
    $result = workflow_my_tasks($scope, $page, 20);

    $scopes = array(
        'pending'          => lang('tasks.pending', 'Pending'),
        'awaiting_approval'=> lang('tasks.awaiting_approval', 'Awaiting approval'),
        'delegated'        => lang('tasks.delegated', 'Delegated to me'),
        'reassigned_by_me' => lang('tasks.reassigned_by_me', 'Reassigned by me'),
        'completed'        => lang('tasks.completed', 'Completed'),
        'overdue'          => lang('tasks.overdue', 'Overdue'),
        'all'              => lang('tasks.all', 'All'),
    );
    $labels = array(
        'pending'          => lang('tasks.pending', 'Pending'),
        'awaiting_approval'=> lang('tasks.awaiting_approval', 'Awaiting approval'),
        'delegated'        => lang('tasks.delegated', 'Delegated to me'),
        'reassigned_by_me' => lang('tasks.reassigned_by_me', 'Reassigned by me'),
        'completed'        => lang('tasks.completed', 'Completed'),
        'overdue'          => lang('tasks.overdue', 'Overdue'),
        'all'              => lang('tasks.all', 'All'),
    );
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-inbox me-2"></i><?php echo e(lang('my_tasks.title', 'My Tasks')); ?></h1>
    </div>

    <nav class="mb-3">
        <div class="nav nav-pills flex-wrap gap-2" role="tablist">
            <?php foreach ($scopes as $key => $label): ?>
                <a class="nav-link <?php echo $scope === $key ? 'active' : ''; ?>"
                   href="<?php echo e(url('index.php?module=my_tasks&scope=' . $key)); ?>"><?php echo e($label); ?></a>
            <?php endforeach; ?>
        </div>
    </nav>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(lang('tasks.workflow', 'Workflow')); ?></th>
                        <th><?php echo e(lang('tasks.task', 'Task')); ?></th>
                        <th><?php echo e(lang('tasks.type', 'Type')); ?></th>
                        <th><?php echo e(lang('tasks.due', 'Due')); ?></th>
                        <th><?php echo e(lang('tasks.priority', 'Priority')); ?></th>
                        <th><?php echo e(lang('tasks.status', 'Status')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($result['rows'])): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4"><?php echo e(lang('tasks.no_tasks', 'No tasks.')); ?></td></tr>
                <?php else: ?>
                    <?php foreach ($result['rows'] as $t):
                        $effAssignee = wf_task_effective_assignee($t);
                        $isDelegated = $effAssignee !== null && $effAssignee !== (int) $t['assigned_user_id'];
                        ?>
                        <tr <?php echo $t['status'] === 'overdue' || ($t['status'] === 'pending' && $t['due_at'] && $t['due_at'] < now()) ? 'class="table-danger"' : ''; ?>>
                            <td><a href="<?php echo e(url('index.php?module=workflows&view=instance&id=' . (int) $t['instance_id'])); ?>"><?php echo e($t['workflow_name_en']); ?></a></td>
                            <td>
                                <a href="<?php echo e(url('index.php?module=my_tasks&view=task&id=' . (int) $t['id'])); ?>">
                                    <?php echo e($t['title_en']); ?>
                                </a>
                                <?php if ($isDelegated): ?>
                                    <span class="badge text-bg-info ms-2"><?php echo e(lang('tasks.delegated', 'Delegated')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge text-bg-light"><?php echo e($t['task_type']); ?></span></td>
                            <td class="small"><?php echo $t['due_at'] ? e($t['due_at']) : '<span class="text-muted">—</span>'; ?></td>
                            <td><?php echo (int) $t['priority'] > 0 ? '<span class="badge text-bg-warning">' . (int) $t['priority'] . '</span>' : '<span class="text-muted">—</span>'; ?></td>
                            <td><span class="badge text-bg-<?php echo $t['status'] === 'pending' ? 'warning' : ($t['status'] === 'approved' || $t['status'] === 'completed' ? 'success' : ($t['status'] === 'rejected' ? 'danger' : 'secondary')); ?>"><?php echo e($t['status']); ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=my_tasks&view=task&id=' . (int) $t['id'])); ?>"><i class="bi bi-eye"></i></a>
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
                    <a class="btn btn-sm <?php echo $i === $result['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo e(url('index.php?module=my_tasks&scope=' . e($scope) . '&page=' . $i)); ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/* ==================================================================
 * TASK DETAIL + ACTIONS
 * ================================================================== */
function my_tasks_view_task()
{
    $task = workflow_task_get((int) input('id'));
    if (!$task) {
        echo '<div class="alert alert-danger">' . e(lang('tasks.not_found', 'Task not found.')) . '</div>';
        return;
    }

    $effAssignee = wf_task_effective_assignee($task);
    $canAct = $effAssignee !== null && (int) $effAssignee === (int) current_user()['id'];
    $canAct = $canAct || of_user_can('workflow.approve');

    $actions = workflow_task_actions((int) $task['id']);
    $stepExec = $task['step_execution_id'] ? db_find('workflow_step_executions', (int) $task['step_execution_id']) : null;
    $instance = db_find('workflow_instances', (int) $task['instance_id']);
    $record = $instance && $instance['record_id'] ? business_record_get((int) $instance['record_id']) : null;
    $allUsers = db_rows('SELECT id, username, full_name FROM ' . db_table('users') . ' ORDER BY full_name');
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <a href="<?php echo e(url('index.php?module=my_tasks&scope=' . e(input('scope', 'pending')))); ?>" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i></a>
            <i class="bi bi-card-checklist me-2"></i><?php echo e($task['title_en']); ?>
            <span class="badge text-bg-<?php echo $task['status'] === 'pending' ? 'warning' : ($task['status'] === 'approved' || $task['status'] === 'completed' ? 'success' : 'secondary'); ?> ms-2"><?php echo e($task['status']); ?></span>
        </h1>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('tasks.details', 'Task details')); ?></h5></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><th class="text-muted" style="width:35%"><?php echo e(lang('tasks.workflow', 'Workflow')); ?></th><td><?php echo e($task['workflow_name_en']); ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('tasks.type', 'Type')); ?></th><td><?php echo e($task['task_type']); ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('tasks.assignee_type', 'Assignee type')); ?></th><td><?php echo e($task['assignee_type']); ?>: <?php echo e($task['assignee_value']); ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('tasks.assigned_to', 'Assigned to')); ?></th><td><?php echo $effAssignee ? (db_find('users', (int) $effAssignee)['full_name'] ?? '—') : '—'; ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('tasks.due', 'Due')); ?></th><td><?php echo $task['due_at'] ? e($task['due_at']) : '<span class="text-muted">—</span>'; ?></td></tr>
                        <tr><th class="text-muted"><?php echo e(lang('tasks.priority', 'Priority')); ?></th><td><?php echo (int) $task['priority'] > 0 ? '<span class="badge text-bg-warning">' . (int) $task['priority'] . '</span>' : '<span class="text-muted">—</span>'; ?></td></tr>
                    </table>
                    <?php if ($task['description'] !== ''): ?>
                        <p class="mt-2"><?php echo nl2br(e($task['description'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($record): ?>
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('tasks.record', 'Related record')); ?></h5></div>
                    <div class="card-body">
                        <a href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $record['id'])); ?>">
                            <?php echo e($record['ref_number']); ?> — <?php echo e($record['title']); ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('tasks.history', 'Action history')); ?></h5></div>
                <div class="card-body p-0">
                    <?php if (empty($actions)): ?>
                        <p class="text-muted small p-3 mb-0"><?php echo e(lang('tasks.no_history', 'No actions yet.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($actions as $a): ?>
                                <li class="list-group-item small px-3">
                                    <strong><?php echo e($a['user_name'] ?? '—'); ?></strong>
                                    <span class="badge text-bg-<?php echo $a['action'] === 'approve' ? 'success' : ($a['action'] === 'reject' ? 'danger' : 'secondary'); ?> ms-2"><?php echo e($a['action']); ?></span>
                                    <?php if ($a['comment'] !== ''): ?><div class="mt-1"><?php echo e($a['comment']); ?></div><?php endif; ?>
                                    <div class="text-muted"><?php echo e($a['created_at']); ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($canAct && $task['status'] === 'pending'): ?>
                <div class="card shadow-sm mb-3 sticky-top" style="top: 80px;">
                    <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('tasks.actions', 'Actions')); ?></h5></div>
                    <div class="card-body">
                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_approve">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.comment', 'Comment (optional)')); ?></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="2"></textarea>
                            </div>
                            <button class="btn btn-success w-100" type="submit"><i class="bi bi-check-lg me-1"></i><?php echo e(lang('tasks.approve', 'Approve')); ?></button>
                        </form>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_reject">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.comment_required', 'Reason')); ?> <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="2" required></textarea>
                            </div>
                            <button class="btn btn-danger w-100" type="submit"><i class="bi bi-x-lg me-1"></i><?php echo e(lang('tasks.reject', 'Reject')); ?></button>
                        </form>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_return">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.comment_required', 'Reason')); ?> <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="2" required></textarea>
                            </div>
                            <button class="btn btn-warning w-100" type="submit"><i class="bi bi-arrow-return-left me-1"></i><?php echo e(lang('tasks.return', 'Return for correction')); ?></button>
                        </form>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_info">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.info_request', 'Information needed')); ?> <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="2" required></textarea>
                            </div>
                            <button class="btn btn-info w-100" type="submit"><i class="bi bi-question-circle me-1"></i><?php echo e(lang('tasks.request_info', 'Request info')); ?></button>
                        </form>

                        <?php if ($task['task_type'] === 'assignment' || $task['task_type'] === 'input'): ?>
                            <form method="post" class="mb-3">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="task_complete">
                                <div class="mb-2">
                                    <label class="form-label small"><?php echo e(lang('tasks.completion_note', 'Completion note (optional)')); ?></label>
                                    <textarea class="form-control form-control-sm" name="comment" rows="2"></textarea>
                                </div>
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-square me-1"></i><?php echo e(lang('tasks.complete', 'Complete')); ?></button>
                            </form>
                        <?php endif; ?>

                        <hr>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_delegate">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.delegate_to', 'Delegate to')); ?></label>
                                <select class="form-select form-select-sm" name="to_user" required>
                                    <option value="">—</option>
                                    <?php foreach ($allUsers as $u): ?>
                                        <option value="<?php echo (int) $u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.comment', 'Comment (optional)')); ?></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="1"></textarea>
                            </div>
                            <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-person-plus me-1"></i><?php echo e(lang('tasks.delegate', 'Delegate')); ?></button>
                        </form>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_reassign">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.reassign_to', 'Reassign to')); ?></label>
                                <select class="form-select form-select-sm" name="to_user" required>
                                    <option value="">—</option>
                                    <?php foreach ($allUsers as $u): ?>
                                        <option value="<?php echo (int) $u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.comment', 'Comment (optional)')); ?></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="1"></textarea>
                            </div>
                            <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-arrow-left-right me-1"></i><?php echo e(lang('tasks.reassign', 'Reassign')); ?></button>
                        </form>

                        <form method="post" class="mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="task_escalate">
                            <div class="mb-2">
                                <label class="form-label small"><?php echo e(lang('tasks.escalation_reason', 'Reason')); ?> <span class="text-danger">*</span></label>
                                <textarea class="form-control form-control-sm" name="comment" rows="2" required></textarea>
                            </div>
                            <button class="btn btn-outline-danger w-100" type="submit><i class="bi bi-arrow-up-circle me-1"></i><?php echo e(lang('tasks.escalate', 'Escalate')); ?></button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <?php echo e(lang('tasks.no_action', 'No actions available for this task.')); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * DISPATCH
 * ================================================================== */
switch ($view) {
    case 'task':
        my_tasks_view_task();
        break;
    default:
        my_tasks_view_list();
        break;
}
