<?php
/**
 * Module Builder - Field List View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_fields');
$entity = $entity ?? array();
$module = $module ?? array();
$fields = $fields ?? array();
$entity_slug = $entity['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=field_create&entity_slug=' . $entity_slug) ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_field') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_fields') ?></li>
    </ol>
</nav>

<?php if (empty($fields)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-columns-gap display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_fields') ?></h4>
            <p class="text-muted"><?= lang('mb_no_fields_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=field_create&entity_slug=' . $entity_slug) ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_field') ?>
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
                            <th><?= lang('mb_field_type') ?></th>
                            <th><?= lang('mb_db_column') ?></th>
                            <th><?= lang('mb_required') ?></th>
                            <th><?= lang('mb_visible') ?></th>
                            <th><?= lang('mb_order') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fields as $field): ?>
                            <tr>
                                <td>
                                    <strong><?= e(of_localized($field)) ?></strong>
                                    <?php if ($field['help_text_en'] || $field['help_text_ar']): ?>
                                        <br><small class="text-muted"><?= e(of_localized($field, 'help_text')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($field['slug']) ?></code></td>
                                <td>
                                    <span class="badge bg-info"><?= e($field['field_type']) ?></span>
                                </td>
                                <td><code><?= e($field['db_column']) ?></code></td>
                                <td>
                                    <span class="badge bg-<?= $field['required'] ? 'danger' : 'secondary' ?>">
                                        <?= $field['required'] ? lang('yes') : lang('no') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $field['is_visible'] ? 'success' : 'secondary' ?>">
                                        <?= $field['is_visible'] ? lang('yes') : lang('no') ?>
                                    </span>
                                </td>
                                <td><?= e($field['sort_order']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=field_edit&entity_slug=' . $entity_slug . '&field_id=' . $field['id']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_field') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="field_id" value="<?= e($field['id']) ?>">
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

