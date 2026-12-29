<?php
/**
 * Module Builder - Module Create/Edit Form
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_module');
$module = $module ?? array();

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_module') ?>" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="slug" value="<?= e($module['slug']) ?>">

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
                            <input type="text" class="form-control" name="slug" value="<?= e($module['slug']) ?>" required
                                   pattern="[a-z0-9_-]+" title="<?= lang('mb_slug_help') ?>">
                            <div class="form-text"><?= lang('mb_slug_help') ?></div>
                            <div class="invalid-feedback"><?= lang('mb_slug_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_en') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_en" value="<?= e($module['name_en']) ?>" required>
                            <div class="invalid-feedback"><?= lang('mb_name_en_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_name_ar') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name_ar" value="<?= e($module['name_ar']) ?>" dir="rtl">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_description_en') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description_en" rows="3"><?= e($module['description_en']) ?></textarea>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_description_ar') ?></label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description_ar" rows="3" dir="rtl"><?= e($module['description_ar']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_appearance') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_icon') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="icon" value="<?= e($module['icon']) ?>" placeholder="bi-build-square">
                            <div class="form-text"><?= lang('mb_icon_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_version') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="version" value="<?= e($module['version']) ?>" placeholder="1.0.0">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_author') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="author" value="<?= e($module['author']) ?>" placeholder="OpenFrame">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_menu_settings') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_group_en') ?></label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" name="group_en" value="<?= e($module['group_en']) ?>" placeholder="Development">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_group_ar') ?></label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" name="group_ar" value="<?= e($module['group_ar']) ?>" placeholder="التطوير" dir="rtl">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_show_in_menu') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="menu" value="1" <?= $module['menu'] ? 'checked' : '' ?> id="menu_check">
                                <label class="form-check-label" for="menu_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-4 col-form-label"><?= lang('mb_show_in_submenu') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="submenu" value="1" <?= $module['submenu'] ? 'checked' : '' ?> id="submenu_check">
                                <label class="form-check-label" for="submenu_check"><?= lang('yes') ?></label>
                            </div>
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
                        <label class="col-sm-4 col-form-label"><?= lang('enabled') ?></label>
                        <div class="col-sm-8">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="enabled" value="1" <?= $module['enabled'] ? 'checked' : '' ?> id="enabled_check">
                                <label class="form-check-label" for="enabled_check"><?= lang('yes') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body text-end">
                    <a href="<?= url('index.php?module=module_builder') ?>" class="btn btn-outline-secondary me-2">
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

