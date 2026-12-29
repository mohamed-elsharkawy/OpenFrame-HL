<?php
/**
 * Module Builder - Module Preview View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_preview');
$module = $module ?? array();
$module_slug = $module['slug'] ?? '';

?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e($page_title) ?></h1>
    <div class="btn-group">
        <a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> <?= lang('back') ?>
        </a>
        <a href="<?= url('index.php?module=module_builder&action=generate&module_slug=' . $module_slug) ?>" class="btn btn-primary">
            <i class="bi bi-download me-1"></i> <?= lang('mb_generate') ?>
        </a>
    </div>
</div>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder') ?>"><?= lang('mb_modules') ?></a></li>
        <li class="breadcrumb-item"><a href="<?= url('index.php?module=module_builder&action=entities&module_slug=' . $module_slug) ?>"><?= e(of_localized($module)) ?></a></li>
        <li class="breadcrumb-item active"><?= lang('mb_preview') ?></li>
    </ol>
</div>

<div class="row">
    <div class="col-lg-3">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_module_info') ?></h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-4 text-muted"><?= lang('mb_name') ?></dt>
                    <dd class="col-8 fw-bold"><?= e(of_localized($module)) ?></dd>
                    <dt class="col-4 text-muted"><?= lang('mb_slug') ?></dt>
                    <dd class="col-8"><code><?= e($module['slug']) ?></code></dd>
                    <dt class="col-4 text-muted"><?= lang('mb_version') ?></dt>
                    <dd class="col-8"><?= e($module['version']) ?></dd>
                    <dt class="col-4 text-muted"><?= lang('mb_group') ?></dt>
                    <dd class="col-8"><?= e(of_localized($module, 'group')) ?></dd>
                    <dt class="col-4 text-muted"><?= lang('mb_status') ?></dt>
                    <dd class="col-8"><span class="badge bg-<?= $module['enabled'] ? 'success' : 'secondary' ?>"><?= $module['enabled'] ? lang('enabled') : lang('disabled') ?></span></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_entities') ?></h5>
            </div>
            <div class="card-body" id="entityList">
                <div class="text-center text-muted py-3">
                    <i class="bi bi-boxes display-4"></i>
                    <p class="mt-2"><?= lang('mb_loading') ?></p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_preview_actions') ?></h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-primary" onclick="switchLanguage('en')">
                        <i class="bi bi-translate me-1"></i> <?= lang('mb_preview_en') ?>
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="switchLanguage('ar')">
                        <i class="bi bi-translate me-1"></i> <?= lang('mb_preview_ar') ?>
                    </button>
                    <hr>
                    <button type="button" class="btn btn-outline-success" onclick="previewList()">
                        <i class="bi bi-list-ul me-1"></i> <?= lang('mb_preview_list') ?>
                    </button>
                    <button type="button" class="btn btn-outline-info" onclick="previewCreate()">
                        <i class="bi bi-plus-circle me-1"></i> <?= lang('mb_preview_create') ?>
                    </button>
                    <button type="button" class="btn btn-outline-warning" onclick="previewEdit()">
                        <i class="bi bi-pencil me-1"></i> <?= lang('mb_preview_edit') ?>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="previewView()">
                        <i class="bi bi-eye me-1"></i> <?= lang('mb_preview_view') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="previewTitle"><?= lang('mb_select_entity') ?></h5>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleRTL()">
                        <i class="bi bi-arrow-left-right me-1"></i> RTL
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="refreshPreview()">
                        <i class="bi bi-arrow-clockwise me-1"></i> <?= lang('refresh') ?>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="previewContainer">
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-eye display-1"></i>
                        <p class="mt-2"><?= lang('mb_select_entity_to_preview') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentEntity = null;
let currentLanguage = '<?= is_rtl() ? 'ar' : 'en' ?>';
let isRTL = currentLanguage === 'ar';
let entities = [];

async function loadEntities() {
    try {
        const response = await fetch('<?= url('index.php?module=module_builder&action=api_module_data&module_slug=' . $module_slug) ?>');
        const data = await response.json();
        entities = data.entities || [];
        renderEntityList();
    } catch (e) {
        console.error(e);
    }
}

function renderEntityList() {
    const container = document.getElementById('entityList');
    if (entities.length === 0) {
        container.innerHTML = '<p class="text-muted text-center"><?= lang('mb_no_entities') ?></p>';
        return;
    }

    container.innerHTML = entities.map(entity => `
        <div class="entity-item p-2 border-bottom" data-slug="${entity.slug}">
            <div class="d-flex align-items-center">
                <span class="badge me-2" style="background-color: ${entity.color};">${entity.icon}</span>
                <div class="flex-grow-1">
                    <div class="fw-bold entity-name-en">${entity.name_en}</div>
                    <div class="small text-muted entity-name-ar">${entity.name_ar}</div>
                </div>
            </div>
        </div>
    `).join('');

    // Add click handlers
    container.querySelectorAll('.entity-item').forEach(item => {
        item.addEventListener('click', function() {
            container.querySelectorAll('.entity-item').forEach(i => i.classList.remove('bg-light'));
            this.classList.add('bg-light');
            selectEntity(this.dataset.slug);
        });
    });
}

function selectEntity(slug) {
    currentEntity = entities.find(e => e.slug === slug);
    if (!currentEntity) return;

    document.getElementById('previewTitle').textContent = currentEntity.name_en;
    previewList();
}

function switchLanguage(lang) {
    currentLanguage = lang;
    isRTL = lang === 'ar';
    document.documentElement.setAttribute('dir', isRTL ? 'rtl' : 'ltr');
    document.documentElement.setAttribute('lang', lang);

    // Update entity names in sidebar
    document.querySelectorAll('.entity-name-en').forEach(el => {
        const slug = el.closest('.entity-item').dataset.slug;
        const entity = entities.find(e => e.slug === slug);
        if (entity) {
            el.textContent = lang === 'ar' ? entity.name_ar : entity.name_en;
        }
    });

    // Refresh preview
    if (currentEntity) {
        refreshPreview();
    }
}

function toggleRTL() {
    isRTL = !isRTL;
    currentLanguage = isRTL ? 'ar' : 'en';
    switchLanguage(currentLanguage);
}

async function previewList() {
    if (!currentEntity) return;
    await renderPreview('list');
}

async function previewCreate() {
    if (!currentEntity) return;
    await renderPreview('create');
}

async function previewEdit() {
    if (!currentEntity) return;
    await renderPreview('edit');
}

async function previewView() {
    if (!currentEntity) return;
    await renderPreview('view');
}

async function renderPreview(mode) {
    const container = document.getElementById('previewContainer');
    container.innerHTML = '<div class="text-center py-4"><div class="spinner-border"></div></div>';

    try {
        const response = await fetch('<?= url('index.php?module=module_builder&action=api_preview') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                module_slug: '<?= e($module_slug) ?>',
                entity_slug: currentEntity.slug,
                mode: mode,
                language: currentLanguage,
                rtl: isRTL
            })
        });

        const result = await response.json();

        if (result.success) {
            container.innerHTML = result.html;
            // Apply RTL if needed
            if (isRTL) {
                container.setAttribute('dir', 'rtl');
            }
        } else {
            container.innerHTML = `<div class="alert alert-danger">${result.message || '<?= lang('err_preview_failed') ?>'}</div>`;
        }
    } catch (e) {
        container.innerHTML = `<div class="alert alert-danger"><?= lang('err_preview_failed') ?></div>`;
        console.error(e);
    }
}

function refreshPreview() {
    if (!currentEntity) return;
    // Determine current mode from active button or default to list
    renderPreview('list');
}

document.addEventListener('DOMContentLoaded', loadEntities);
</script>

