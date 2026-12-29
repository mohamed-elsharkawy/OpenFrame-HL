<?php
/**
 * Module Builder - Module List View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_modules');
$modules = $modules ?? array();
$readinessMap = $readinessMap ?? array();

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_module') ?>
    </a>
</div>

<?php if (empty($modules)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-build-square display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_modules') ?></h4>
            <p class="text-muted"><?= lang('mb_no_modules_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_module') ?>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><?= lang('mb_name') ?></th>
                            <th><?= lang('mb_slug') ?></th>
                            <th><?= lang('mb_version') ?></th>
                            <th><?= lang('mb_group') ?></th>
                            <th><?= lang('mb_status') ?></th>
                            <th><?= lang('mb_workflow_ready', 'Workflow') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modules as $mod): ?>
                            <?php $ready = isset($readinessMap[$mod['slug']]) ? $readinessMap[$mod['slug']] : array('ready' => true, 'missing' => array()); ?>
                            <tr>
                                <td>
                                    <strong><?= e(of_localized($mod)) ?></strong>
                                    <?php if ($mod['description_en'] || $mod['description_ar']): ?>
                                        <br><small class="text-muted"><?= e(of_localized($mod, 'description')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($mod['slug']) ?></code></td>
                                <td><?= e($mod['version']) ?></td>
                                <td><?= e(of_localized($mod, 'group')) ?></td>
                                <td>
                                    <span class="badge bg-<?= $mod['enabled'] ? 'success' : 'secondary' ?>">
                                        <?= $mod['enabled'] ? lang('enabled') : lang('disabled') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ready['ready']): ?>
                                        <span class="badge bg-success" title="<?= lang('mb_workflow_ready_help') ?>">
                                            <i class="bi bi-check-circle me-1"></i><?= lang('mb_workflow_ready', 'Ready') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger" title="<?= lang('mb_workflow_not_ready_help') ?>">
                                            <i class="bi bi-x-circle me-1"></i><?= lang('mb_workflow_ready', 'Workflow') ?>
                                        </span>
                                        <div class="small text-muted mt-1">
                                            <?php foreach ($ready['missing'] as $entity): ?>
                                                <div><?= e(of_localized($entity)) ?> <?= $entity['defined'] ? '(' . lang('draft') . ')' : '' ?></div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $mod['slug']) ?>" class="btn btn-outline-primary" title="<?= lang('mb_manage_entities') ?>">
                                            <i class="bi bi-boxes"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=relationships&module_slug=' . $mod['slug']) ?>" class="btn btn-outline-info" title="<?= lang('mb_manage_relationships') ?>">
                                            <i class="bi bi-diagram-3"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=edit&module_slug=' . $mod['slug']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=preview&module_slug=' . $mod['slug']) ?>" class="btn btn-outline-success" title="<?= lang('mb_preview') ?>">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=generate&module_slug=' . $mod['slug']) ?>" class="btn btn-outline-warning" title="<?= lang('mb_generate') ?>">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=publish') ?>" class="d-inline" onsubmit="return confirm('<?= lang('mb_publish_module_confirm') ?>')">
                                            <input type="hidden" name="module_slug" value="<?= e($mod['slug']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <button type="submit" class="btn btn-outline-success" title="<?= lang('mb_publish') ?>">
                                                <i class="bi bi-rocket-takeoff"></i>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_module') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="module_slug" value="<?= e($mod['slug']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="<?= lang('delete') ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

