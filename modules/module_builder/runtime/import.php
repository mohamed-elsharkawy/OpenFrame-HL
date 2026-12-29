<?php
/**
 * Module Builder - Runtime Data Import
 *
 * Uploads a CSV, XLSX or DOCX file, previews the mapped rows and imports
 * them into the entity table.
 *
 * Variables passed from the calling module:
 * $entity_slug, $entity_name_en, $entity_name_ar, $columns
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/import.php';

$entity_slug = $entity_slug ?? '';
$columns = $columns ?? array();

if ($entity_slug === '') {
    abort(404);
}

$entityName = is_rtl() ? ($entity_name_ar ?? $entity_slug) : ($entity_name_en ?? $entity_slug);
$listUrl = url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=list');
$sessionKey = 'of_import_' . $entity_slug;

// Allowed columns with human labels.
$lang = html_lang();
$allowed = array();
foreach ($columns as $column => $meta) {
    $label = $meta['label'] ?? array();
    $allowed[$column] = is_array($label)
        ? ($label[$lang] ?? ($label['en'] ?? $column))
        : ($label !== '' ? $label : $column);
}

// Real database column types, for value coercion.
$columnTypes = array();
foreach (db_rows('SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?', array(DB_NAME, DB_PREFIX . $entity_slug)) as $col) {
    $columnTypes[$col['COLUMN_NAME']] = $col['COLUMN_TYPE'];
}

$errors = array();
$preview = null;
$summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = input('do', 'preview');

    if ($do === 'preview') {
        $file = $_FILES['import_file'] ?? null;

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = lang('import.no_file', 'Choose a file to import.');
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, of_import_formats(), true)) {
                $errors[] = lang('import.bad_type', 'Supported files: CSV, XLSX, DOCX.');
            } else {
                try {
                    $rows = of_import_read($file['tmp_name'], $ext);
                    $mapped = of_import_map($rows, $allowed);

                    if (empty($mapped['mapped'])) {
                        $errors[] = lang('import.no_match', 'No column of the file matches this entity. Check the header row.');
                    } elseif (empty($mapped['records'])) {
                        $errors[] = lang('import.no_rows', 'The file contains no data rows.');
                    } else {
                        $records = array_slice($mapped['records'], 0, 5000);
                        $_SESSION[$sessionKey] = array('records' => $records);
                        $preview = array(
                            'file'    => $file['name'],
                            'mapped'  => $mapped['mapped'],
                            'ignored' => $mapped['ignored'],
                            'records' => $records,
                            'skipped' => $mapped['skipped'],
                        );
                    }
                } catch (Throwable $ex) {
                    $errors[] = $ex->getMessage();
                }
            }
        }
    } elseif ($do === 'confirm') {
        $records = $_SESSION[$sessionKey]['records'] ?? array();
        unset($_SESSION[$sessionKey]);

        if (empty($records)) {
            $errors[] = lang('import.expired', 'Nothing to import (the upload expired). Try again.');
        } else {
            $inserted = 0;
            $failed = 0;
            foreach ($records as $record) {
                $data = array();
                foreach ($record as $column => $value) {
                    if (isset($columnTypes[$column])) {
                        $data[$column] = of_import_coerce($value, $columnTypes[$column]);
                    }
                }
                if (empty($data)) {
                    continue;
                }
                try {
                    db_insert($entity_slug, $data);
                    $inserted++;
                } catch (Throwable $ex) {
                    $failed++;
                }
            }
            $summary = array('inserted' => $inserted, 'failed' => $failed);
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-upload me-2"></i><?= e(lang('import.title', 'Import data')) ?> - <?= e($entityName) ?></h1>
    <a href="<?= e($listUrl) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i><?= e(lang('back', 'Back')) ?>
    </a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
<?php endforeach; ?>

<?php if ($summary !== null): ?>
    <div class="alert alert-<?= $summary['failed'] ? 'warning' : 'success' ?>">
        <i class="bi bi-check-circle me-1"></i>
        <?= e(lang('import.done', 'Import finished')) ?>:
        <strong><?= (int) $summary['inserted'] ?></strong> <?= e(lang('import.inserted', 'rows inserted')) ?>,
        <strong><?= (int) $summary['failed'] ?></strong> <?= e(lang('import.failed', 'failed')) ?>.
        <a href="<?= e($listUrl) ?>" class="alert-link ms-2"><?= e(lang('import.view_data', 'View the data')) ?></a>
    </div>
<?php endif; ?>

<?php if ($preview === null): ?>
    <div class="card">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="preview">
                <div class="mb-3">
                    <label class="form-label"><?= e(lang('import.file', 'File')) ?> (CSV, XLSX, DOCX)</label>
                    <input type="file" class="form-control" name="import_file" accept=".csv,.xlsx,.docx" required>
                    <div class="form-text"><?= e(lang('import.header_help', 'The first row must contain the column names (field names or labels).')) ?></div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-eye me-1"></i><?= e(lang('import.preview', 'Preview')) ?></button>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= e(lang('import.preview', 'Preview')) ?>: <?= e($preview['file']) ?></h5>
            <span class="badge bg-info"><?= count($preview['records']) ?> <?= e(lang('import.rows', 'rows')) ?></span>
        </div>
        <div class="card-body">
            <p class="mb-2 small">
                <strong><?= e(lang('import.mapped', 'Matched columns')) ?>:</strong>
                <?php foreach ($preview['mapped'] as $column => $header): ?>
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle"><?= e($header) ?> &rarr; <code><?= e($column) ?></code></span>
                <?php endforeach; ?>
            </p>
            <?php if (!empty($preview['ignored'])): ?>
                <p class="mb-2 small text-muted">
                    <strong><?= e(lang('import.ignored', 'Ignored columns')) ?>:</strong>
                    <?= e(implode(', ', $preview['ignored'])) ?>
                </p>
            <?php endif; ?>

            <div class="table-responsive" style="max-height: 320px;">
                <table class="table table-sm table-striped mb-0">
                    <thead class="table-light" style="position: sticky; top: 0;">
                        <tr>
                            <?php foreach (array_keys($preview['mapped']) as $column): ?>
                                <th><code><?= e($column) ?></code></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($preview['records'], 0, 10) as $record): ?>
                            <tr>
                                <?php foreach (array_keys($preview['mapped']) as $column): ?>
                                    <td><?= e($record[$column] ?? '') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="confirm">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-lg me-1"></i><?= e(lang('import.confirm', 'Import')) ?> <?= count($preview['records']) ?> <?= e(lang('import.rows', 'rows')) ?>
                </button>
            </form>
            <a href="<?= e(url('index.php?module=' . current_module() . '&entity=' . $entity_slug . '&action=import')) ?>" class="btn btn-outline-secondary">
                <?= e(lang('cancel', 'Cancel')) ?>
            </a>
        </div>
    </div>
<?php endif; ?>
