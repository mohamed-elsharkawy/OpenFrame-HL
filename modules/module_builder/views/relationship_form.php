<?php
/**
 * Module Builder - Relationship Create/Edit Form
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_create_relationship');
$relationship = $relationship ?? array();
$module = $module ?? array();
$entities = $entities ?? array();
$module_slug = $module['slug'] ?? '';

$rel_types = array(
    'one_to_one' => 'One to One',
    'one_to_many' => 'One to Many',
    'many_to_one' => 'Many to One',
    'many_to_many' => 'Many to Many',
);

$delete_behaviors = array(
    'cascade' => 'Cascade',
    'set_null' => 'Set Null',
    'restrict' => 'Restrict',
);

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
    </a>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug) ?>"><?= lang('mb_relationships') ?></a></li>
        <li class="breadcrumb-item active"><?= e($page_title) ?></li>
    </ol>
</nav>

<form method="post" action="<?= url('index.php?module=module_builder&action=save_relationship') ?>" class="needs-validation" novalidate id="relationshipForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="module_slug" value="<?= e($module_slug) ?>">
    <input type="hidden" name="rel_id" value="<?= e($relationship['id'] ?? '') ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_relationship_settings') ?></h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_source_entity') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="source_entity" id="source_entity" required onchange="updateForeignKey()">
                                <option value=""><?= lang('mb_select_entity') ?></option>
                                <?php foreach ($entities as $e): ?>
                                    <option value="<?= e($e['slug']) ?>" <?= ($relationship['source_entity'] ?? '') === $e['slug'] ? 'selected' : '' ?>>
                                        <?= e(of_localized($e)) ?> <code>(<?= e($e['slug']) ?>)</code>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= lang('mb_source_entity_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_target_entity') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="target_entity" id="target_entity" required onchange="updateForeignKey()">
                                <option value=""><?= lang('mb_select_entity') ?></option>
                                <?php foreach ($entities as $e): ?>
                                    <option value="<?= e($e['slug']) ?>" <?= ($relationship['target_entity'] ?? '') === $e['slug'] ? 'selected' : '' ?>>
                                        <?= e(of_localized($e)) ?> <code>(<?= e($e['slug']) ?>)</code>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= lang('mb_target_entity_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_relationship_type') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="relationship_type" id="relationship_type" required onchange="toggleRelationshipFields()">
                                <option value=""><?= lang('mb_select_type') ?></option>
                                <?php foreach ($rel_types as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($relationship['relationship_type'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= lang('mb_relationship_type_required') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="foreign_key_group">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_foreign_key') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="foreign_key" id="foreign_key" value="<?= e($relationship['foreign_key'] ?? '') ?>" placeholder="e.g., country_id">
                            <div class="form-text"><?= lang('mb_foreign_key_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3" id="junction_table_group" style="display: none;">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_junction_table') ?></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="junction_table" id="junction_table" value="<?= e($relationship['junction_table'] ?? '') ?>" placeholder="e.g., user_roles">
                            <div class="form-text"><?= lang('mb_junction_table_help') ?></div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_delete_behavior') ?></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="delete_behavior">
                                <?php foreach ($delete_behaviors as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($relationship['delete_behavior'] ?? 'cascade') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label"><?= lang('mb_update_behavior') ?></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="update_behavior">
                                <?php foreach ($delete_behaviors as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($relationship['update_behavior'] ?? 'cascade') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><?= lang('mb_relationship_preview') ?></h5>
                </div>
                <div class="card-body">
                    <div id="relationshipPreview" class="text-center text-muted py-4">
                        <i class="bi bi-diagram-3 display-1"></i>
                        <p class="mt-2"><?= lang('mb_configure_to_preview') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-end">
                    <a href="<?= url('index.php?module=module_builder&action=relationships&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary me-2">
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

<script>
const entities = <?= js_json($entities) ?>;

function updateForeignKey() {
    const source = document.getElementById('source_entity').value;
    const target = document.getElementById('target_entity').value;
    const fkInput = document.getElementById('foreign_key');

    if (source && target && source !== target) {
        // Find target entity to get its slug for FK naming
        const targetEntity = entities.find(e => e.slug === target);
        if (targetEntity) {
            // Suggest foreign key name: target_singular_id
            const suggested = targetEntity.slug.replace(/_/g, '').replace(/s$/, '') + '_id';
            fkInput.value = suggested;
        }
    }
}

function toggleRelationshipFields() {
    const type = document.getElementById('relationship_type').value;
    const fkGroup = document.getElementById('foreign_key_group');
    const junctionGroup = document.getElementById('junction_table_group');

    if (type === 'many_to_many') {
        fkGroup.style.display = 'none';
        junctionGroup.style.display = 'block';
    } else {
        fkGroup.style.display = 'block';
        junctionGroup.style.display = 'none';
    }
    updatePreview();
}

function updatePreview() {
    const source = document.getElementById('source_entity').value;
    const target = document.getElementById('target_entity').value;
    const type = document.getElementById('relationship_type').value;
    const preview = document.getElementById('relationshipPreview');

    if (!source || !target || !type) {
        preview.innerHTML = `
            <i class="bi bi-diagram-3 display-1"></i>
            <p class="mt-2"><?= lang('mb_configure_to_preview') ?></p>
        `;
        return;
    }

    const sourceEntity = entities.find(e => e.slug === source);
    const targetEntity = entities.find(e => e.slug === target);

    const sourceName = sourceEntity ? sourceEntity.name_<?= is_rtl() ? 'ar' : 'en' ?> : source;
    const targetName = targetEntity ? targetEntity.name_<?= is_rtl() ? 'ar' : 'en' ?> : target;

    let icon = '';
    let label = '';

    switch (type) {
        case 'one_to_one':
            icon = '➡️';
            label = '1:1';
            break;
        case 'one_to_many':
            icon = '➡️';
            label = '1:N';
            break;
        case 'many_to_one':
            icon = '⬅️';
            label = 'N:1';
            break;
        case 'many_to_many':
            icon = '↔️';
            label = 'N:M';
            break;
    }

    preview.innerHTML = `
        <div class="d-flex align-items-center justify-content-center gap-3">
            <div class="text-end">
                <div class="fw-bold">${sourceName}</div>
                <small class="text-muted">${source}</small>
            </div>
            <div class="text-center">
                <span style="font-size: 2rem;">${icon}</span>
                <div class="badge bg-primary mt-1">${label}</div>
            </div>
            <div>
                <div class="fw-bold">${targetName}</div>
                <small class="text-muted">${target}</small>
            </div>
        </div>
    `;
}

document.addEventListener('DOMContentLoaded', function() {
    toggleRelationshipFields();
    updateForeignKey();
    updatePreview();

    document.getElementById('source_entity').addEventListener('change', updatePreview);
    document.getElementById('target_entity').addEventListener('change', updatePreview);
    document.getElementById('relationship_type').addEventListener('change', updatePreview);
});
</script>

