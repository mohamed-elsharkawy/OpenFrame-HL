<?php
/**
 * Module Builder - List Configuration View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_lists');
$entity = $entity ?? array();
$module = $module ?? array();
$lists = $lists ?? array();
$entity_slug = $entity['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=list_create&entity_slug=' . $entity_slug) ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_list') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=lists&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_lists') ?></li>
    </ol>
</nav>

<?php if (empty($lists)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-list-ul display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_lists') ?></h4>
            <p class="text-muted"><?= lang('mb_no_lists_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=list_create&entity_slug=' . $entity_slug) ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_list') ?>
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
                            <th><?= lang('mb_default_sort') ?></th>
                            <th><?= lang('mb_page_size') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lists as $list): ?>
                            <tr>
                                <td>
                                    <strong><?= e($list['name']) ?></strong>
                                    <?php if ($list['description']): ?>
                                        <br><small class="text-muted"><?= e($list['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($list['default_sort']) ?></code></td>
                                <td><?= e($list['page_size']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=list_edit&entity_slug=' . $entity_slug . '&list_id=' . $list['id']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_list') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="list_id" value="<?= e($list['id']) ?>">
                                            <input type="hidden" name="entity_slug" value="<?= e($entity_slug) ?>">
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

