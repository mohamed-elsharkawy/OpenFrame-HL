<?php
/**
 * Module Builder - Form List View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_forms');
$entity = $entity ?? array();
$module = $module ?? array();
$forms = $forms ?? array();
$entity_slug = $entity['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <div class="btn-group">
        <a href="<?= url('index.php?module=module_builder&action=form_create&entity_slug=' . $entity_slug . '&form_type=create') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_form') ?>
        </a>
        <a href="<?= url('index.php?module=module_builder&action=form_create&entity_slug=' . $entity_slug . '&form_type=edit') ?>" class="btn btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_edit_form') ?>
        </a>
        <a href="<?= url('index.php?module=module_builder&action=form_create&entity_slug=' . $entity_slug . '&form_type=view') ?>" class="btn btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_view_form') ?>
        </a>
    </div>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module['slug']) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=fields&entity_slug=' . $entity_slug) ?>"><?= e(of_localized($entity)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_forms') ?></li>
    </ol>
</nav>

<?php if (empty($forms)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-ui-checks display-1 text-muted"></i>
            <h4 class="mt-3"><?= lang('mb_no_forms') ?></h4>
            <p class="text-muted"><?= lang('mb_no_forms_desc') ?></p>
            <a href="<?= url('index.php?module=module_builder&action=form_create&entity_slug=' . $entity_slug) ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_create_form') ?>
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
                            <th><?= lang('mb_form_type') ?></th>
                            <th><?= lang('mb_fields_count') ?></th>
                            <th class="text-end"><?= lang('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($forms as $form): ?>
                            <tr>
                                <td>
                                    <strong><?= e($form['name']) ?></strong>
                                    <?php if ($form['description']): ?>
                                        <br><small class="text-muted"><?= e($form['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $form['form_type'] === 'create' ? 'success' : ($form['form_type'] === 'edit' ? 'warning' : 'info') ?>">
                                        <?= lang('mb_form_type_' . $form['form_type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $count = db_count('module_builder_form_fields', 'form_id = ?', array($form['id']));
                                    echo $count;
                                    ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=module_builder&action=form_edit&entity_slug=' . $entity_slug . '&form_id=' . $form['id']) ?>" class="btn btn-outline-secondary" title="<?= lang('edit') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="<?= url('index.php?module=module_builder&action=preview_form&entity_slug=' . $entity_slug . '&form_id=' . $form['id']) ?>" class="btn btn-outline-success" title="<?= lang('preview') ?>">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=module_builder&action=delete_form') ?>" class="d-inline" onsubmit="return confirm('<?= lang('confirm_delete') ?>')">
                                            <input type="hidden" name="form_id" value="<?= e($form['id']) ?>">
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

