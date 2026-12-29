<?php
/**
 * Module Builder - Code Generation View
 */
require_framework();
require_login();

$page_title = $page_title ?? lang('mb_generate');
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
        <li class="breadcrumb-item active"><?= lang('mb_generate') ?></li>
    </ol>
</nav>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_generation_options') ?></h5>
            </div>
            <div class="card-body">
                <form id="generateForm">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="module_slug" value="<?= e($module_slug) ?>">

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_generation_mode') ?></label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mode" id="mode_runtime" value="runtime" checked>
                            <label class="form-check-label" for="mode_runtime">
                                <strong><?= lang('mb_mode_runtime') ?></strong>
                                <br><small class="text-muted"><?= lang('mb_mode_runtime_desc') ?></small>
                            </label>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="radio" name="mode" id="mode_codegen" value="codegen">
                            <label class="form-check-label" for="mode_codegen">
                                <strong><?= lang('mb_mode_codegen') ?></strong>
                                <br><small class="text-muted"><?= lang('mb_mode_codegen_desc') ?></small>
                            </label>
                        </div>
                    </div>

                    <div class="mb-3" id="codegenOptions" style="display: none;">
                        <label class="form-label"><?= lang('mb_output_format') ?></label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="output_zip" id="output_zip" value="1" checked>
                            <label class="form-check-label" for="output_zip"><?= lang('mb_output_zip') ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="output_folder" id="output_folder" value="1">
                            <label class="form-check-label" for="output_folder"><?= lang('mb_output_folder') ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_migrations" id="include_migrations" value="1" checked>
                            <label class="form-check-label" for="include_migrations"><?= lang('mb_include_migrations') ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_lang" id="include_lang" value="1" checked>
                            <label class="form-check-label" for="include_lang"><?= lang('mb_include_lang') ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="include_workflows" id="include_workflows" value="1">
                            <label class="form-check-label" for="include_workflows"><?= lang('mb_include_workflows') ?></label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?= lang('mb_entities_to_generate') ?></label>
                        <div id="entityCheckboxes" class="row">
                            <!-- Populated by JS -->
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="button" class="btn btn-outline-secondary" onclick="previewCode()"><?= lang('mb_preview_code') ?></button>
                        <button type="button" class="btn btn-primary" onclick="generateCode(this)"><?= lang('mb_generate') ?></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-4" id="previewCard" style="display: none;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?= lang('mb_code_preview') ?></h5>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="downloadPreview()"><i class="bi bi-download me-1"></i><?= lang('download') ?></button>
            </div>
            <div class="card-body">
                <div class="tabbed-preview">
                    <ul class="nav nav-tabs" id="previewTabs" role="tablist">
                        <!-- Tabs added dynamically -->
                    </ul>
                    <div class="tab-content" id="previewTabContent">
                        <!-- Content added dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_module_summary') ?></h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= lang('mb_name') ?></label>
                    <div class="fw-bold"><?= e(of_localized($module)) ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= lang('mb_slug') ?></label>
                    <code><?= e($module['slug']) ?></code>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= lang('mb_version') ?></label>
                    <div><?= e($module['version']) ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small"><?= lang('mb_group') ?></label>
                    <div><?= e(of_localized($module, 'group')) ?></div>
                </div>
                <hr>
                <div class="text-center">
                    <div class="display-4 text-primary" id="entityCount">0</div>
                    <div class="text-muted"><?= lang('mb_entities') ?></div>
                </div>
                <hr>
                <div class="text-center">
                    <div class="display-4 text-success" id="fieldCount">0</div>
                    <div class="text-muted"><?= lang('mb_fields') ?></div>
                </div>
                <hr>
                <div class="text-center">
                    <div class="display-4 text-info" id="relationshipCount">0</div>
                    <div class="text-muted"><?= lang('mb_relationships') ?></div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><?= lang('mb_generation_info') ?></h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_creates_module_folder') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_generates_info_php') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_generates_crud') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_bilingual_support') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_rtl_support') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_csrf_protection') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_permissions') ?></li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i><?= lang('mb_info_menu_integration') ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Load entities for selection
let moduleData = null;

async function loadModuleData() {
    try {
        const response = await fetch('<?= url('index.php?module=module_builder&action=api_module_data&module_slug=' . $module_slug) ?>');
        const data = await response.json();
        moduleData = data;
        renderEntityCheckboxes();
        updateCounts();
    } catch (e) {
        console.error(e);
    }
}

function renderEntityCheckboxes() {
    const container = document.getElementById('entityCheckboxes');
    if (!moduleData || !moduleData.entities) {
        container.innerHTML = '<div class="col-12 text-muted"><?= lang('mb_no_entities') ?></div>';
        return;
    }

    container.innerHTML = moduleData.entities.map(entity => `
        <div class="col-md-6 mb-2">
            <div class="form-check">
                <input class="form-check-input entity-checkbox" type="checkbox"
                       name="entities[]" value="${entity.slug}" id="entity_${entity.slug}" checked>
                <label class="form-check-label" for="entity_${entity.slug}">
                    <strong>${entity.name_en}</strong> <code>(${entity.slug})</code>
                </label>
            </div>
        </div>
    `).join('');
}

function updateCounts() {
    if (!moduleData) return;
    document.getElementById('entityCount').textContent = moduleData.entities?.length || 0;
    document.getElementById('fieldCount').textContent = moduleData.fields?.length || 0;
    document.getElementById('relationshipCount').textContent = moduleData.relationships?.length || 0;
}

// Mode toggle
document.querySelectorAll('input[name="mode"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.getElementById('codegenOptions').style.display = this.value === 'codegen' ? 'block' : 'none';
    });
});

async function generateCode(btn) {
    const form = document.getElementById('generateForm');
    const formData = new FormData(form);
    const mode = formData.get('mode');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span><?= lang('mb_generating') ?>';

    try {
        const response = await fetch('<?= url('index.php?module=module_builder&action=generate') ?>', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            if (mode === 'codegen' && result.download_url) {
                // Trigger download
                window.location.href = result.download_url;
            }
            flash('success', result.message || '<?= lang('mb_generation_success') ?>');
        } else {
            flash('danger', result.message || '<?= lang('err_generation_failed') ?>');
        }
    } catch (e) {
        flash('danger', '<?= lang('err_generation_failed') ?>');
        console.error(e);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<?= lang('mb_generate') ?>';
    }
}

async function previewCode() {
    const form = document.getElementById('generateForm');
    const formData = new FormData(form);
    formData.set('preview', '1');

    try {
        const response = await fetch('<?= url('index.php?module=module_builder&action=generate') ?>', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success && result.files) {
            showPreview(result.files);
        } else {
            flash('danger', result.message || '<?= lang('err_preview_failed') ?>');
        }
    } catch (e) {
        flash('danger', '<?= lang('err_preview_failed') ?>');
        console.error(e);
    }
}

function showPreview(files) {
    const tabs = document.getElementById('previewTabs');
    const content = document.getElementById('previewTabContent');

    tabs.innerHTML = '';
    content.innerHTML = '';

    Object.keys(files).forEach((filename, index) => {
        const tabId = 'preview-tab-' + index;
        const safeName = filename.replace(/[^a-zA-Z0-9]/g, '_');

        tabs.innerHTML += `
            <li class="nav-item" role="presentation">
                <button class="nav-link ${index === 0 ? 'active' : ''}" id="${tabId}" data-bs-toggle="tab" data-bs-target="#${safeName}" type="button" role="tab">
                    ${filename}
                </button>
            </li>
        `;

        content.innerHTML += `
            <div class="tab-pane fade ${index === 0 ? 'show active' : ''}" id="${safeName}" role="tabpanel">
                <pre class="bg-dark text-light p-3 rounded" style="max-height: 500px; overflow: auto;"><code>${escapeHtml(files[filename])}</code></pre>
            </div>
        `;
    });

    document.getElementById('previewCard').style.display = 'block';
    // Scroll to preview
    document.getElementById('previewCard').scrollIntoView({ behavior: 'smooth' });
}

function downloadPreview() {
    // Create a zip download from preview
    alert('<?= lang('mb_download_preview_not_impl') ?>');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function flash(type, message) {
    // Use existing flash system
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.body.appendChild(alertDiv);
    setTimeout(() => alertDiv.remove(), 5000);
}

// Initialize
document.addEventListener('DOMContentLoaded', loadModuleData);
</script>

