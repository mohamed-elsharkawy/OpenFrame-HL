<?php
/**
 * Module Builder - Entity Create/Edit Form
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_entity');
$entity = $entity ?? array();
$module = $module ?? array();
$module_slug = $module['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item active"><?= e($page_title) ?></li>
    </ol>
</nav>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_entity') ?>" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="module_slug" value="<?= e($module_slug) ?>">
    <input type="hidden" name="slug" value="<?= e($entity['slug']) ?>">
    <input type="hidden" name="original_slug" value="<?= e($entity['slug']) ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_basic_info') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_slug') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="slug" value="<?= e($entity['slug']) ?>" required
                                   pattern="[a-z0-9_]+" title="<?= lang('mb_entity_slug_help') ?>">
                            <div class="form-text"><?= lang('mb_entity_slug_help') ?></div>
                            <div class="invalid-feedback"><?= lang('mb_slug_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_en') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_en" value="<?= e($entity['name_en']) ?>" required>
                            <div class="invalid-feedback"><?= lang('mb_name_en_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_ar') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_ar" value="<?= e($entity['name_ar']) ?>" dir="rtl">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_description_en') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description_en" rows="3"><?= e($entity['description_en']) ?></textarea>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_description_ar') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description_ar" rows="3" dir="rtl"><?= e($entity['description_ar']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_appearance') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_icon') ?></label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" name="icon" value="<?= e($entity['icon']) ?>" placeholder="bi-box">
                            <div class="form-text"><?= lang('mb_icon_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_color') ?></label>
                        <div class="col-sm-8">
                            <input type="color" class="form-control form-control-color" name="color" value="<?= e($entity['color']) ?>">
                            <div class="form-text"><?= lang('mb_color_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_sort_order') ?></label>
                        <div class="col-sm-8">
                            <input type="number" class="form-control" name="sort_order" value="<?= e($entity['sort_order']) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_status') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('active') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= $entity['is_active'] ? 'checked' : '' ?> id="active_check">
                                <label class="form-check-label" for="active_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body text-end">
                    <a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary me-2">
                        <?= lang('cancel') ?>
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= lang('save') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

