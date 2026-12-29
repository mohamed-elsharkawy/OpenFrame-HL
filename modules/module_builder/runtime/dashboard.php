<?php
/**
 * Module Builder - Runtime Entity Dashboard
 * Used by generated modules in runtime mode
 */
require_framework();
require_login();

// Variables passed from calling module:
// $entities - array of entities with slug, name_en, name_ar, icon, color

?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3 mb-0"><?= lang('mb_module_summary') ?></h1>
    </div>
</div>

<div class="row">
    <?php foreach ($entities as $slug => $entity): 
        // Accept both DB rows (name_en/name_ar/slug) and the generated
        // dashboard shape (slug => ['name' => ['en'..,'ar'..], 'icon', 'color']).
        $name = is_rtl()
            ? ($entity['name_ar'] ?? ($entity['name']['ar'] ?? ''))
            : ($entity['name_en'] ?? ($entity['name']['en'] ?? ''));
        $icon = $entity['icon'] ?? 'bi-box';
        $color = $entity['color'] ?? '#6c757d';
        $slug = $entity['slug'] ?? $slug;
    ?>
    <div class="col-md-6 col-lg-4 col-xl-3 mb-4">
        <a href="<?= url('index.php?module=' . current_module() . '&entity=' . $slug . '&action=list') ?>" class="text-decoration-none text-dark">
            <div class="card h-100 entity-card" style="border-left: 4px solid <?= e($color) ?>; transition: transform 0.2s, box-shadow 0.2s;">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="entity-icon me-3" style="font-size: 2rem; color: <?= e($color) ?>;">
                            <i class="bi <?= e($icon) ?>"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-1"><?= e($name) ?></h5>
                            <small class="text-muted"><?= e($slug) ?></small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="btn btn-sm btn-outline-primary flex-fill" style="padding: 0.25rem 0.5rem;">
                            <i class="bi bi-list-ul me-1"></i> <?= lang('common.list') ?>
                        </span>
                        <span class="btn btn-sm btn-outline-success flex-fill" style="padding: 0.25rem 0.5rem;">
                            <i class="bi bi-plus me-1"></i> <?= lang('common.create') ?>
                        </span>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
    
    <?php if (empty($entities)): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-build-square display-1 text-muted"></i>
                <p class="mt-3 text-muted"><?= lang('mb_no_entities') ?></p>
                <a href="<?= url('index.php?module=module_builder') ?>" class="btn btn-primary">
                    <i class="bi bi-gear me-1"></i> <?= lang('mb_create_entity') ?>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.entity-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.entity-icon {
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(var(--bs-primary-rgb), 0.1);
    border-radius: 8px;
}
</style>

