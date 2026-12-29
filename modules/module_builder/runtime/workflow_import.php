<?php
/**
 * Module Builder - Runtime Workflow Importer
 * Used by generated modules to install their shipped workflow definitions.
 *
 * Variables passed from the calling module:
 * $workflow_files - array of JSON files (exported definitions)
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

if (!of_user_can('workflow.manage')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=' . current_module()));
}

$workflow_files = $workflow_files ?? array();
$results = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($workflow_files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if (!is_array($data) || empty($data['slug']) || empty($data['name_en'])) {
            continue;
        }

        try {
            $workflow_id = workflow_definition_save($data['slug'], $data['name_en'], $data['name_ar'] ?? '', array(
                'description_en' => $data['description_en'] ?? '',
                'description_ar' => $data['description_ar'] ?? '',
                'module'         => $data['module'] ?? current_module(),
                'enabled'        => 1,
            ));

            $version_id = 0;
            if (!empty($data['definition']) && is_array($data['definition'])) {
                $version_id = workflow_save_draft($workflow_id, $data['definition']);
            }

            $trigger_count = 0;
            foreach ((array) ($data['triggers'] ?? array()) as $trg) {
                if (empty($trg['event'])) {
                    continue;
                }
                $filters = !empty($trg['filters']) ? json_decode($trg['filters'], true) : null;
                workflow_trigger_save($workflow_id, $trg['event'], is_array($filters) ? $filters : null);
                $trigger_count++;
            }

            $results[] = array(
                'ok'      => true,
                'file'    => basename($file),
                'message' => 'Workflow #' . $workflow_id . ' - version ' . $version_id . ', triggers ' . $trigger_count,
            );
        } catch (Throwable $ex) {
            $results[] = array('ok' => false, 'file' => basename($file), 'message' => $ex->getMessage());
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= e(lang('mb_manage_workflow')) ?></h1>
    <a href="<?= url('index.php?module=' . current_module()) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= e(lang('back', 'Back')) ?>
    </a>
</div>

<?php foreach ($results as $r): ?>
    <div class="alert alert-<?= $r['ok'] ? 'success' : 'danger' ?> py-2">
        <strong><?= e($r['file']) ?></strong>: <?= e($r['message']) ?>
    </div>
<?php endforeach; ?>

<div class="card">
    <div class="card-body">
        <h2 class="h5 mb-3"><i class="bi bi-diagram-3 me-2"></i><?= e(lang('mb_manage_workflow')) ?></h2>

        <?php if (empty($workflow_files)): ?>
            <p class="text-muted"><?= e(lang('mb_no_workflow_steps')) ?></p>
        <?php else: ?>
            <p class="text-muted"><?= e(lang('mb_generation_info')) ?></p>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach ($workflow_files as $file):
                    $data = json_decode(file_get_contents($file), true); ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-diagram-3 me-2"></i>
                            <?= e(of_localized($data ?? array(), 'name_en', 'name_ar')) ?>
                            <?php if (!empty($data['definition']['steps'])): ?>
                                <span class="badge bg-secondary ms-2"><?= count($data['definition']['steps']) ?> steps</span>
                            <?php endif; ?>
                        </span>
                        <code><?= e(basename($file)) ?></code>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-download me-1"></i> Import workflows
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
