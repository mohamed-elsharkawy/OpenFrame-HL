<?php
/**
 * Module Builder - Relationships View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_relationships');
$module = $module ?? array();
$entities = $entities ?? array();
$relationships = $relationships ?? array();
$module_slug = $module['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=relationship_create&module_slug=' . $module_slug) ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_relationship') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_relationships') ?></li>
    </ol>
</nav>

<?php if (empty($relationships)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-diagram-3 display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_relationships') ?></h4>
            <p class="text-muted"><?= lang('mb_no_relationships_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=relationship_create&module_slug=' . $module_slug) ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_relationship') ?>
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
                            <th><?= lang('mb_source_entity') ?></th>
                            <th><?= lang('mb_target_entity') ?></th>
                            <th><?= lang('mb_relationship_type') ?></th>
                            <th><?= lang('mb_foreign_key') ?></th>
                            <th><?= lang('mb_junction_table') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($relationships as $rel): ?>
                            <?php
                            $source = null;
                            $target = null;
                            foreach ($entities as $e) {
                                if ($e['slug'] === $rel['source_entity']) $source = $e;
                                if ($e['slug'] === $rel['target_entity']) $target = $e;
                            }
                            ?>
                            <tr>
                                <td><?= $source ? e(of_localized($source)) : e($rel['source_entity']) ?></td>
                                <td><?= $target ? e(of_localized($target)) : e($rel['target_entity']) ?></td>
                                <td>
                                    <span class="badge bg-<?= 
                                        $rel['relationship_type'] === 'one_to_many' ? 'primary' :
                                        ($rel['relationship_type'] === 'many_to_one' ? 'info' :
                                        ($rel['relationship_type'] === 'many_to_many' ? 'warning' : 'success'))
                                    ?>">
                                        <?= lang('mb_rel_type_' . $rel['relationship_type']) ?>
                                    </span>
                                </td>
                                <td><code><?= e($rel['foreign_key']) ?></code></td>
                                <td><code><?= e($rel['junction_table']) ?></code></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=relationship_edit&module_slug=' . $module_slug . '&rel_id=' . $rel['id']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_relationship') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="rel_id" value="<?= e($rel['id']) ?>">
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

