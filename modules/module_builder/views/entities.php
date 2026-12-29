<?php
/**
 * Module Builder - Entity List View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_entities');
$module = $module ?? array();
$entities = $entities ?? array();
$module_slug = $module['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <div>
        <a href="<?= url('index.php?module=module_builder&action=edit&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary me-2">
            <i class="bi bi-pencil me-1"></i> <?= lang('mb_edit_module') ?>
        </a>
        <a href="<?= url('index.php?module=module_builder&action=entity_create&module_slug=' . $module_slug) ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_entity') ?>
        </a>
    </div>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item active"><?= e(of_localized($module)) ?></li>
    </ol>
</nav>

<?php if (empty($entities)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-boxes display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_entities') ?></h4>
            <p class="text-muted"><?= lang('mb_no_entities_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=entity_create&module_slug=' . $module_slug) ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_entity') ?>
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
                            <th><?= lang('mb_icon') ?></th>
                            <th><?= lang('mb_order') ?></th>
                            <th><?= lang('mb_status') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entities as $entity): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-secondary me-2" style="background-color: <?= e($entity['color']) ?>;"><?= e($entity['icon']) ?></span>
                                        <strong><?= e(of_localized($entity)) ?></strong>
                                        <?php if ($entity['description_en'] || $entity['description_ar']): ?>
                                            <br><small class="text-muted"><?= e(of_localized($entity, 'description')) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><code><?= e($entity['slug']) ?></code></td>
                                <td><i class="<?= e($entity['icon']) ?> fa-lg"></i></td>
                                <td><?= e($entity['sort_order']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $entity['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $entity['is_active'] ? lang('active') : lang('inactive') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity['slug']) ?>" class="btn btn-outline-primary" title="<?= lang('mb_manage_fields') ?>">
                                            <i class="bi bi-columns-gap"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=forms&entity_slug=' . $entity['slug']) ?>" class="btn btn-outline-info" title="<?= lang('mb_manage_forms') ?>">
                                            <i class="bi bi-ui-checks"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=lists&entity_slug=' . $entity['slug']) ?>" class="btn btn-outline-success" title="<?= lang('mb_manage_lists') ?>">
                                            <i class="bi bi-list-ul"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=workflow&entity_slug=' . $entity['slug']) ?>" class="btn btn-outline-warning" title="<?= lang('mb_manage_workflow') ?>">
                                            <i class="bi bi-diagram-3"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=entity_edit&module_slug=' . $module_slug . '&entity_slug=' . $entity['slug']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_entity') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="entity_slug" value="<?= e($entity['slug']) ?>">
                                            <input type="hidden" name="module_slug" value="<?= e($module_slug) ?>">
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

