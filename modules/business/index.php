<?php
/**
 * OpenFrame — Module: Business (view)
 * Configurable business entities: dashboard, records, record details/forms,
 * entity type manager, custom field designer, statuses and relationships.
 * POST writes are delegated to modules/business/actions/.
 *
 * Screens: ?module=business
 *          &view=records&type=<slug>   &view=record&id=<id>   &view=form&type=<slug>&id=<id>
 *          &view=entities              &view=fields&type=<id>  &view=statuses&type=<id>
 *          &view=relationships
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

// Dispatch to action handler
$action = input('action');
if ($action !== '' && preg_match('/^[A-Za-z0-9_]+$/', $action) && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

$view = input('view', 'dashboard');

$curLang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);
$canManage = of_user_can('business.entities.manage');

/* ------------------------------------------------------------------
 * Field input renderer (shared by create/edit forms)
 * ------------------------------------------------------------------ */
function business_field_input_html(array $field, $current = null, array $users = array())
{
    $type    = $field['field_type'];
    $key     = $field['field_key'];
    $lang    = app_session_get('lang', OPENFRAME_DEFAULT_LANG);
    $req     = !empty($field['is_required']) ? ' required' : '';
    $label   = $lang === 'ar' && $field['label_ar'] !== '' ? $field['label_ar'] : $field['label_en'];
    $ph      = $lang === 'ar' && $field['placeholder_ar'] !== '' ? $field['placeholder_ar'] : ($field['placeholder_en'] ?? '');
    $phAttr  = $ph !== '' ? ' placeholder="' . e($ph) . '"' : '';
    $cur     = $current !== null ? $current : ($field['default_value'] ?? '');
    $options = json_decode((string) ($field['options'] ?? ''), true);
    $list    = is_array($options) ? ($options[$lang] ?? $options['en'] ?? array()) : array();

    $html  = '<label class="form-label">' . e($label) . ($req !== '' ? ' <span class="text-danger">*</span>' : '') . '</label>';

    switch ($type) {
        case 'textarea':
            $html .= '<textarea class="form-control" name="fields[' . e($key) . ']" rows="3"' . $req . $phAttr . '>' . e((string) $cur) . '</textarea>';
            break;
        case 'integer':
            $html .= '<input class="form-control" type="number" step="1" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
        case 'decimal':
        case 'currency':
            $html .= '<input class="form-control" type="number" step="any" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
        case 'date':
            $html .= '<input class="form-control" type="date" name="fields[' . e($key) . ']" value="' . e($cur ? date('Y-m-d', strtotime((string) $cur)) : '') . '"' . $req . '>';
            break;
        case 'datetime':
            $html .= '<input class="form-control" type="datetime-local" name="fields[' . e($key) . ']" value="' . e($cur ? date('Y-m-d\TH:i', strtotime((string) $cur)) : '') . '"' . $req . '>';
            break;
        case 'time':
            $html .= '<input class="form-control" type="time" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . '>';
            break;
        case 'checkbox':
            $checked = !empty($cur) && $cur !== '0' ? ' checked' : '';
            $html .= '<div class="form-check"><input class="form-check-input" type="checkbox" value="1" name="fields[' . e($key) . ']"' . $checked . '></div>';
            break;
        case 'radio':
            $html .= '<div>';
            foreach ($list as $opt) {
                $sel = ((string) $cur === (string) $opt) ? ' checked' : '';
                $html .= '<div class="form-check"><input class="form-check-input" type="radio" name="fields[' . e($key) . ']" value="' . e($opt) . '"' . $sel . '><label class="form-check-label">' . e($opt) . '</label></div>';
            }
            $html .= '</div>';
            break;
        case 'select':
            $html .= '<select class="form-select" name="fields[' . e($key) . ']"' . $req . '><option value="">—</option>';
            foreach ($list as $opt) {
                $sel = ((string) $cur === (string) $opt) ? ' selected' : '';
                $html .= '<option value="' . e($opt) . '"' . $sel . '>' . e($opt) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'multiselect':
            $selItems = is_array($cur) ? $cur : array();
            $html .= '<select class="form-select select2-multi" name="fields[' . e($key) . '][]" multiple data-placeholder="' . e(lang('common.select_options', 'Select options')) . '">';
            foreach ($list as $opt) {
                $sel = in_array($opt, $selItems, true) ? ' selected' : '';
                $html .= '<option value="' . e($opt) . '"' . $sel . '>' . e($opt) . '</option>';
            }
            $html .= '</select>';
            break;
        case 'email':
            $html .= '<input class="form-control" type="email" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
        case 'phone':
            $html .= '<input class="form-control" type="tel" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
        case 'url':
            $html .= '<input class="form-control" type="url" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
        case 'file':
        case 'image':
            $html .= '<input class="form-control" type="file" name="field_file_' . e($key) . '">';
            if ($cur) {
                $html .= '<div class="form-text">' . e((string) $cur) . ' (existing attachment id)</div>';
            }
            break;
        case 'user':
            $html .= '<select class="form-select select2-single" name="fields[' . e($key) . ']"' . $req . '><option value="">—</option>';
            foreach ($users as $u) {
                $sel = ((int) $cur === (int) $u['id']) ? ' selected' : '';
                $html .= '<option value="' . (int) $u['id'] . '"' . $sel . '>' . e($u['full_name']) . ' (' . e($u['username']) . ')</option>';
            }
            $html .= '</select>';
            break;
        default: // text
            $html .= '<input class="form-control" type="text" name="fields[' . e($key) . ']" value="' . e((string) $cur) . '"' . $req . $phAttr . '>';
            break;
    }

    return $html;
}

/* ==================================================================
 * DASHBOARD
 * ================================================================== */
function business_view_dashboard()
{
    $types = business_entity_types();
    $allowedTypes = array();
    foreach ($types as $typeRow) {
        if (of_entity_type_allowed($typeRow)) {
            $allowedTypes[] = $typeRow;
        }
    }
    $types = $allowedTypes;
    $allowedTypeIds = array_map(function ($t) { return (int) $t['id']; }, $types);
    $pendingTasks = current_user() ? workflow_my_tasks('pending', 1, 5) : array('rows' => array());
    $canManage = of_user_can('business.entities.manage');
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-briefcase me-2"></i><?php echo e(lang('business.dashboard', 'Business')); ?></h1>
        <?php if ($canManage): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=business&view=entities')); ?>">
                <i class="bi bi-gear me-1"></i><?php echo e(lang('business.manage_entities', 'Manage entity types')); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <?php if (empty($types)): ?>
            <div class="col-12">
                <div class="alert alert-info mb-0">
                    <?php echo e(lang('business.no_entities', 'No entity types yet.')); ?>
                    <?php if ($canManage): ?>
                        <a href="<?php echo e(url('index.php?module=business&view=entities')); ?>"><?php echo e(lang('business.create_first', 'Create one now.')); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($types as $type): ?>
                <?php $count = (int) db_count('business_records', 'entity_type_id = ? AND archived_at IS NULL', array((int) $type['id'])); ?>
                <div class="col-md-6 col-lg-4">
                    <a class="text-decoration-none" href="<?php echo e(url('index.php?module=business&view=records&type=' . e($type['slug']))); ?>">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge text-bg-primary me-2 fs-6"><i class="bi <?php echo e($type['icon']); ?>"></i></span>
                                    <h2 class="h6 card-title mb-0"><?php echo e($type['name_en']); ?></h2>
                                    <span class="ms-auto badge text-bg-light"><?php echo (int) $count; ?></span>
                                </div>
                                <p class="card-text small text-muted mb-0"><?php echo e(str_limit($type['description_en'], 90)); ?></p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i><?php echo e(lang('business.recent_records', 'Recent records')); ?></h5></div>
                <div class="card-body p-0">
                    <?php
                    $recent = array();
                    if (!empty($allowedTypeIds)) {
                        $recent = db_rows(
                            'SELECT r.id, r.ref_number, r.title, r.status_key, r.created_at, et.slug AS type_slug, et.name_en AS type_name'
                            . ' FROM ' . db_table('business_records') . ' r'
                            . ' JOIN ' . db_table('business_entity_types') . ' et ON et.id = r.entity_type_id'
                            . ' WHERE r.archived_at IS NULL AND r.entity_type_id IN (' . implode(',', array_fill(0, count($allowedTypeIds), '?')) . ')'
                            . ' ORDER BY r.created_at DESC LIMIT 8',
                            $allowedTypeIds
                        );
                    }
                    if (empty($recent)): ?>
                        <p class="text-muted small p-3 mb-0"><?php echo e(lang('business.no_records', 'No records yet.')); ?></p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <tbody>
                                <?php foreach ($recent as $r): ?>
                                    <tr>
                                        <td><span class="text-muted small"><?php echo e($r['ref_number']); ?></span></td>
                                        <td>
                                            <a href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $r['id'])); ?>"><?php echo e($r['title']); ?></a>
                                            <div class="small text-muted"><?php echo e($r['type_name']); ?></div>
                                        </td>
                                        <td><span class="badge text-bg-secondary"><?php echo e($r['status_key']); ?></span></td>
                                        <td class="small text-muted"><?php echo e($r['created_at']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-inbox me-2"></i><?php echo e(lang('business.my_tasks', 'My pending tasks')); ?></h5>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=my_tasks')); ?>"><?php echo e(lang('common.view', 'View')); ?></a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($pendingTasks['rows'])): ?>
                        <p class="text-muted small p-3 mb-0"><?php echo e(lang('business.no_tasks', 'No pending tasks.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($pendingTasks['rows'] as $t): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <a href="<?php echo e(url('index.php?module=my_tasks&view=task&id=' . (int) $t['id'])); ?>" class="small text-decoration-none"><?php echo e($t['title_en']); ?></a>
                                    <span class="badge text-bg-warning"><?php echo e($t['due_at'] ?? '-'); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * RECORDS LIST
 * ================================================================== */
function business_view_records()
{
    $typeSlug = input('type');
    $type = $typeSlug !== '' ? business_entity_type_by_slug($typeSlug) : null;

    if ($type && !of_entity_type_allowed($type)) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }

    if (!$type) {
        $types = array();
        foreach (business_entity_types() as $typeRow) {
            if (of_entity_type_allowed($typeRow)) {
                $types[] = $typeRow;
            }
        }
        ?>
        <h1 class="h4 mb-3"><i class="bi bi-list-columns me-2"></i><?php echo e(lang('business.records', 'Business records')); ?></h1>
        <?php if (empty($types)): ?>
            <div class="alert alert-info"><?php echo e(lang('business.no_entities', 'No entity types yet.')); ?></div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($types as $t): ?>
                    <div class="col-md-6 col-lg-4">
                        <a class="text-decoration-none" href="<?php echo e(url('index.php?module=business&view=records&type=' . e($t['slug']))); ?>">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <span class="badge text-bg-primary fs-6 mb-2"><i class="bi <?php echo e($t['icon']); ?>"></i></span>
                                    <h2 class="h6 mb-0"><?php echo e($t['name_en']); ?></h2>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php
        return;
    }

    $statuses = business_statuses((int) $type['id']);
    $filters = array(
        'q'       => input('q'),
        'status'  => input('status'),
        'sort'    => input('sort'),
        'dir'     => input('dir'),
    );
    $page = (int) input('page', '1');
    $result = business_records($type['slug'], $filters, $page, 20);
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">
            <i class="bi <?php echo e($type['icon']); ?> me-2"></i><?php echo e($type['name_en']); ?>
            <span class="badge text-bg-light ms-1"><?php echo e($type['ref_prefix']); ?></span>
        </h1>
        <a class="btn btn-primary btn-sm" href="<?php echo e(url('index.php?module=business&view=form&type=' . e($type['slug']))); ?>">
            <i class="bi bi-plus-lg me-1"></i><?php echo e(lang('business.new_record', 'New record')); ?>
        </a>
    </div>

    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="module" value="business">
        <input type="hidden" name="view" value="records">
        <input type="hidden" name="type" value="<?php echo e($type['slug']); ?>">
        <div class="col-md-5">
            <input class="form-control" name="q" value="<?php echo e(input('q')); ?>" placeholder="<?php echo e(lang('business.search', 'Search title, reference, description…')); ?>">
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value=""><?php echo e(lang('business.all_statuses', 'All statuses')); ?></option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?php echo e($s['status_key']); ?>" <?php echo input('status') === $s['status_key'] ? 'selected' : ''; ?>><?php echo e($s['name_en']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i><?php echo e(lang('common.search', 'Search')); ?></button>
        </div>
        <div class="col-auto">
            <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=records&type=' . e($type['slug']))); ?>"><?php echo e(lang('common.clear', 'Clear')); ?></a>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(lang('business.ref', 'Reference')); ?></th>
                        <th><?php echo e(lang('common.title', 'Title')); ?></th>
                        <th><?php echo e(lang('business.status', 'Status')); ?></th>
                        <th><?php echo e(lang('common.created', 'Created')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($result['rows'])): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4"><?php echo e(lang('business.no_records', 'No records found.')); ?></td></tr>
                <?php else: ?>
                    <?php foreach ($result['rows'] as $rec): ?>
                        <tr>
                            <td><span class="text-muted small"><?php echo e($rec['ref_number']); ?></span></td>
                            <td>
                                <a href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $rec['id'])); ?>"><?php echo e($rec['title']); ?></a>
                            </td>
                            <td><span class="badge text-bg-secondary"><?php echo e($rec['status_key']); ?></span></td>
                            <td class="small text-muted"><?php echo e($rec['created_at']); ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $rec['id'])); ?>"><i class="bi bi-eye"></i></a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=form&type=' . e($type['slug']) . '&id=' . (int) $rec['id'])); ?>"><i class="bi bi-pencil"></i></a>
                                <form method="post" class="d-inline" onsubmit="return confirm('<?php echo e(lang('business.confirm_archive', 'Archive this record?')); ?>');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="record_delete">
                                    <input type="hidden" name="id" value="<?php echo (int) $rec['id']; ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-archive"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <div class="card-footer d-flex justify-content-between align-items-center small">
                <span class="text-muted"><?php echo (int) $result['total']; ?> <?php echo e(lang('business.records', 'records')); ?></span>
                <span>
                    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                        <a class="btn btn-sm <?php echo $i === $result['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>"
                           href="<?php echo e(url('index.php?module=business&view=records&type=' . e($type['slug']) . '&page=' . $i)); ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </span>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/* ==================================================================
 * RECORD DETAIL
 * ================================================================== */
function business_view_record()
{
    $id = (int) input('id');
    $record = business_record_get($id);
    if (!$record) {
        echo '<div class="alert alert-danger">' . e(lang('business.record_not_found', 'Record not found.')) . '</div>';
        return;
    }
    $type = $record['entity_type'];
    if (!of_entity_type_allowed($type)) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }
    $statuses = business_statuses((int) $type['id']);
    $relationships = business_related_records($id);
    $comments = business_comment_list($id);
    $attachments = db_rows('SELECT * FROM ' . db_table('business_attachments') . ' WHERE record_id = ? ORDER BY id', array($id));
    $tags = business_record_tags($id);
    $activity = business_activity($id, 20);
    $allUsers = db_rows('SELECT id, username, full_name FROM ' . db_table('users') . ' ORDER BY full_name');
    $canManage = of_user_can('business.records.manage');
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <a href="<?php echo e(url('index.php?module=business&view=records&type=' . e($type['slug']))); ?>" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i></a>
            <i class="bi <?php echo e($type['icon']); ?> me-2"></i><?php echo e($record['title']); ?>
            <span class="text-muted fs-6"><?php echo e($record['ref_number']); ?></span>
        </h1>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=form&type=' . e($type['slug']) . '&id=' . $id)); ?>"><i class="bi bi-pencil me-1"></i><?php echo e(lang('common.edit', 'Edit')); ?></a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-card-text me-2"></i><?php echo e(lang('business.details', 'Details')); ?></h5>
                    <form method="post" class="d-flex align-items-center gap-2 mb-0">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="set_status">
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <select class="form-select form-select-sm" name="status">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?php echo e($s['status_key']); ?>" <?php echo $record['status_key'] === $s['status_key'] ? 'selected' : ''; ?>><?php echo e($s['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <span class="badge text-bg-secondary"><?php echo e($record['status_key']); ?></span>
                        <span class="text-muted small ms-2"><?php echo e(lang('business.created_by', 'Created by')); ?>: <?php echo e($record['created_by'] ? (db_find('users', (int) $record['created_by'])['full_name'] ?? '—') : '—'); ?></span>
                        <?php if ($record['assigned_to']): ?>
                            <span class="text-muted small ms-2"><?php echo e(lang('business.assigned_to', 'Assigned to')); ?>: <?php echo e(db_find('users', (int) $record['assigned_to'])['full_name'] ?? '—'); ?></span>
                        <?php endif; ?>
                        <?php if ($record['workflow_instance_id']): ?>
                            <a class="small ms-2" href="<?php echo e(url('index.php?module=workflows&view=instance&id=' . (int) $record['workflow_instance_id'])); ?>"><i class="bi bi-diagram-3 me-1"></i><?php echo e(lang('business.view_workflow', 'View workflow')); ?></a>
                        <?php endif; ?>
                    </div>

                    <?php if ($record['description'] !== ''): ?>
                        <p class="text-muted"><?php echo nl2br(e($record['description'])); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($record['fields'])): ?>
                        <table class="table table-sm align-middle">
                            <?php foreach ($record['fields'] as $key => $fv): ?>
                                <?php if (empty($fv['field']['is_visible'])) continue; ?>
                                <tr>
                                    <th style="width:35%" class="text-muted"><?php echo e(app_session_get('lang') === 'ar' && $fv['field']['label_ar'] !== '' ? $fv['field']['label_ar'] : $fv['field']['label_en']); ?></th>
                                    <td><?php echo $fv['display']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Relationships -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-diagram-3 me-2"></i><?php echo e(lang('business.relationships', 'Relationships')); ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($canManage): ?>
                        <form method="post" class="row g-2 mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="relate">
                            <input type="hidden" name="record_id" value="<?php echo $id; ?>">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="rel_type" required>
                                    <option value="">—</option>
                                    <?php foreach (business_relationship_types((int) $type['id']) as $rt): ?>
                                        <option value="<?php echo e($rt['slug']); ?>"><?php echo e($rt['name_en']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="target_record" required>
                                    <option value="">—</option>
                                    <?php
                                    $relatedIds = array();
                                    foreach ($relationships as $rr) {
                                        $relatedIds[(int) $rr['record']['id']] = true;
                                    }
                                    $candidates = db_rows(
                                        'SELECT id, title FROM ' . db_table('business_records')
                                        . ' WHERE archived_at IS NULL ORDER BY created_at DESC LIMIT 300'
                                    );
                                    foreach ($candidates as $c):
                                        ?>
                                        <option value="<?php echo (int) $c['id']; ?>" <?php echo isset($relatedIds[(int) $c['id']]) ? 'disabled' : ''; ?>><?php echo e($c['title']); ?> (#<?php echo (int) $c['id']; ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-link-45deg me-1"></i><?php echo e(lang('business.relate', 'Link')); ?></button>
                            </div>
                        </form>
                    <?php endif; ?>
                    <?php if (empty($relationships)): ?>
                        <p class="text-muted small mb-0"><?php echo e(lang('business.no_relationships', 'No related records.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($relationships as $rr): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <span class="badge text-bg-light me-2"><?php echo e($rr['label']); ?></span>
                                        <a href="<?php echo e(url('index.php?module=business&view=record&id=' . (int) $rr['record']['id'])); ?>"><?php echo e($rr['record']['title']); ?></a>
                                        <span class="small text-muted">#<?php echo (int) $rr['record']['id']; ?></span>
                                    </div>
                                    <?php if ($canManage): ?>
                                        <form method="post" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="unrelate">
                                            <input type="hidden" name="relationship_id" value="<?php echo (int) $rr['relationship']['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attachments -->
            <?php if ($type['allow_attachments']): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="bi bi-paperclip me-2"></i><?php echo e(lang('business.attachments', 'Attachments')); ?></h5>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" class="row g-2 mb-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="attachment_upload">
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <div class="col-md-8">
                            <input class="form-control form-control-sm" type="file" name="attachment" required>
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-upload me-1"></i><?php echo e(lang('business.upload', 'Upload')); ?></button>
                        </div>
                    </form>
                    <?php if (empty($attachments)): ?>
                        <p class="text-muted small mb-0"><?php echo e(lang('business.no_attachments', 'No attachments.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($attachments as $a): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <a href="<?php echo e(url('index.php?module=business&action=attachment_download&id=' . (int) $a['id'])); ?>"><i class="bi bi-download me-1"></i><?php echo e($a['original_name']); ?></a>
                                    <span class="small text-muted"><?php echo e(number_format((int) $a['size'] / 1024, 1)); ?> KB
                                        <?php if ($canManage): ?>
                                            <form method="post" class="d-inline ms-2">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="attachment_delete">
                                                <input type="hidden" name="id" value="<?php echo (int) $a['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Comments -->
            <?php if ($type['allow_comments']): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="bi bi-chat-dots me-2"></i><?php echo e(lang('business.comments', 'Comments')); ?></h5>
                </div>
                <div class="card-body">
                    <form method="post" class="mb-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="comment_add">
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <div class="input-group">
                            <input class="form-control" name="body" placeholder="<?php echo e(lang('business.write_comment', 'Write a comment…')); ?>" required>
                            <button class="btn btn-outline-primary" type="submit"><?php echo e(lang('business.add', 'Add')); ?></button>
                        </div>
                    </form>
                    <?php if (empty($comments)): ?>
                        <p class="text-muted small mb-0"><?php echo e(lang('business.no_comments', 'No comments yet.')); ?></p>
                    <?php else: ?>
                        <?php foreach ($comments as $c): ?>
                            <div class="border-start border-2 ps-3 mb-2">
                                <div class="small text-muted"><strong><?php echo e($c['user_name'] ?? '—'); ?></strong> · <?php echo e($c['created_at']); ?></div>
                                <div><?php echo e($c['body']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><i class="bi bi-tags me-2"></i><?php echo e(lang('business.tags', 'Tags')); ?></h5></div>
                <div class="card-body">
                    <?php if ($type['allow_tags']): ?>
                        <form method="post" class="d-flex gap-2 mb-3">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="record_tag">
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <select class="form-select form-select-sm" name="tag_id" required>
                                <option value="">—</option>
                                <?php foreach (business_tags_all() as $t): ?>
                                    <option value="<?php echo (int) $t['id']; ?>"><?php echo e($t['name_en']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-plus-lg"></i></button>
                        </form>
                        <a href="<?php echo e(url('index.php?module=business&view=tags')); ?>" class="small"><?php echo e(lang('business.manage_tags', 'Manage tags')); ?></a>
                    <?php endif; ?>
                    <?php if (empty($tags)): ?>
                        <p class="text-muted small mb-0"><?php echo e(lang('business.no_tags', 'No tags.')); ?></p>
                    <?php else: ?>
                        <?php foreach ($tags as $t): ?>
                            <span class="badge text-bg-info me-1">
                                <?php echo e($t['name_en']); ?>
                                <form method="post" class="d-inline">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="record_untag">
                                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                                    <input type="hidden" name="tag_id" value="<?php echo (int) $t['id']; ?>">
                                    <button class="btn-close btn-close-sm ms-1" type="submit" aria-label="x"></button>
                                </form>
                            </span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i><?php echo e(lang('business.activity', 'Activity')); ?></h5></div>
                <div class="card-body p-0">
                    <?php if (empty($activity)): ?>
                        <p class="text-muted small p-3 mb-0"><?php echo e(lang('business.no_activity', 'No activity yet.')); ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($activity as $a): ?>
                                <li class="list-group-item small px-3">
                                    <strong><?php echo e($a['user_name'] ?? '—'); ?></strong>
                                    <span class="text-muted"><?php echo e($a['action']); ?></span>
                                    <div class="text-muted"><?php echo e($a['created_at']); ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * RECORD FORM (create/edit)
 * ================================================================== */
function business_view_form()
{
    $typeSlug = input('type');
    $type = $typeSlug !== '' ? business_entity_type_by_slug($typeSlug) : null;
    if (!$type) {
        echo '<div class="alert alert-danger">' . e(lang('business.type_not_found', 'Entity type not found.')) . '</div>';
        return;
    }
    if (!of_entity_type_allowed($type)) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }

    $id = (int) input('id');
    $record = $id > 0 ? business_record_get($id) : null;
    $fields = business_entity_fields((int) $type['id']);
    $allUsers = db_rows('SELECT id, username, full_name FROM ' . db_table('users') . ' ORDER BY full_name');
    $statuses = business_statuses((int) $type['id']);

    $title = $record ? $record['title'] : '';
    $description = $record ? $record['description'] : '';
    $assignedTo = $record ? (int) $record['assigned_to'] : 0;
    $statusKey = $record ? $record['status_key'] : business_default_status((int) $type['id']);

    // current custom values keyed by field_key
    $current = array();
    if ($record) {
        foreach ($record['fields'] as $k => $fv) {
            $current[$k] = $fv['value'];
        }
    }
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <i class="bi <?php echo e($type['icon']); ?> me-2"></i>
            <?php echo $record ? e(lang('business.edit_record', 'Edit record')) . ': ' . e($record['title']) : e(lang('business.new_record', 'New record')); ?>
        </h1>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=records&type=' . e($type['slug']))); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="record_save">
                <input type="hidden" name="type" value="<?php echo e($type['slug']); ?>">
                <input type="hidden" name="id" value="<?php echo $id; ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label"><?php echo e(lang('common.title', 'Title')); ?> <span class="text-danger">*</span></label>
                        <input class="form-control" name="title" value="<?php echo e($title); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?php echo e(lang('business.status', 'Status')); ?></label>
                        <select class="form-select" name="status_key">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?php echo e($s['status_key']); ?>" <?php echo $statusKey === $s['status_key'] ? 'selected' : ''; ?>><?php echo e($s['name_en']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label"><?php echo e(lang('business.assigned_to', 'Assigned to')); ?></label>
                        <select class="form-select select2-single" name="assigned_to">
                            <option value="">—</option>
                            <?php foreach ($allUsers as $u): ?>
                                <option value="<?php echo (int) $u['id']; ?>" <?php echo $assignedTo === (int) $u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?php echo e(lang('common.description', 'Description')); ?></label>
                        <textarea class="form-control" name="description" rows="2"><?php echo e($description); ?></textarea>
                    </div>

                    <?php foreach ($fields as $f): ?>
                        <?php if (!empty($f['is_visible'])): ?>
                            <div class="col-md-6">
                                <?php echo business_field_input_html($f, isset($current[$f['field_key']]) ? $current[$f['field_key']] : null, $allUsers); ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?php echo e(lang('common.save', 'Save')); ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * ENTITY TYPE MANAGER
 * ================================================================== */
function business_view_entities()
{
    if (!of_user_can('business.entities.manage')) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }

    $editId = (int) input('edit');
    $editing = $editId > 0 ? business_entity_type_get($editId) : null;
    $types = business_entity_types(true);
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-diagram-2 me-2"></i><?php echo e(lang('business.manage_entities', 'Entity types')); ?></h1>
        <?php if (!$editing): ?>
            <a class="btn btn-primary btn-sm" href="<?php echo e(url('index.php?module=business&view=entities&edit=new')); ?>"><i class="bi bi-plus-lg me-1"></i><?php echo e(lang('business.new_type', 'New entity type')); ?></a>
        <?php endif; ?>
    </div>

    <?php if ($editing || input('edit') === 'new'): ?>
        <?php if (input('edit') === 'new'): $editing = array(); endif; ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0"><?php echo empty($editing) ? e(lang('business.create_type', 'Create entity type')) : e(lang('common.edit', 'Edit')) . ': ' . e($editing['name_en']); ?></h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="entity_type_save">
                    <input type="hidden" name="id" value="<?php echo isset($editing['id']) ? (int) $editing['id'] : 0; ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('business.slug', 'Slug')); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" name="slug" value="<?php echo e($editing['slug'] ?? ''); ?>" required pattern="[a-z0-9_-]+">
                            <div class="form-text">e.g. customers, suppliers, projects</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (English)')); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" name="name_en" value="<?php echo e($editing['name_en'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (Arabic)')); ?></label>
                            <input class="form-control" name="name_ar" value="<?php echo e($editing['name_ar'] ?? ''); ?>" dir="rtl">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('business.icon', 'Icon')); ?></label>
                            <input class="form-control" name="icon" value="<?php echo e($editing['icon'] ?? 'bi-folder'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('business.ref_prefix', 'Reference prefix')); ?></label>
                            <input class="form-control" name="ref_prefix" value="<?php echo e($editing['ref_prefix'] ?? 'REC'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?php echo e(lang('business.access_mode', 'Access mode')); ?></label>
                            <select class="form-select" name="access_mode">
                                <option value="all" <?php echo ($editing['access_mode'] ?? 'all') === 'all' ? 'selected' : ''; ?>><?php echo e(lang('business.access_all', 'All users')); ?></option>
                                <option value="restricted" <?php echo ($editing['access_mode'] ?? '') === 'restricted' ? 'selected' : ''; ?>><?php echo e(lang('business.access_restricted', 'Restricted (permission)')); ?></option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label"><?php echo e(lang('common.description', 'Description (English)')); ?></label>
                            <textarea class="form-control" name="description_en" rows="2"><?php echo e($editing['description_en'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label"><?php echo e(lang('common.description', 'Description (Arabic)')); ?></label>
                            <textarea class="form-control" name="description_ar" rows="2" dir="rtl"><?php echo e($editing['description_ar'] ?? ''); ?></textarea>
                        </div>
                        <div class="col-12 d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_comments" value="1" <?php echo ($editing['allow_comments'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label"><?php echo e(lang('business.allow_comments', 'Comments')); ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_attachments" value="1" <?php echo ($editing['allow_attachments'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label"><?php echo e(lang('business.allow_attachments', 'Attachments')); ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="allow_tags" value="1" <?php echo ($editing['allow_tags'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label"><?php echo e(lang('business.allow_tags', 'Tags')); ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" <?php echo ($editing['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label"><?php echo e(lang('business.is_active', 'Active')); ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=entities')); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
                        <button class="btn btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><?php echo e(lang('business.entity', 'Entity type')); ?></th>
                        <th><?php echo e(lang('business.slug', 'Slug')); ?></th>
                        <th><?php echo e(lang('business.records', 'Records')); ?></th>
                        <th><?php echo e(lang('business.status', 'Status')); ?></th>
                        <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($types as $t): ?>
                    <tr>
                        <td>
                            <i class="bi <?php echo e($t['icon']); ?> me-2"></i><?php echo e($t['name_en']); ?>
                            <?php if ($t['name_ar'] !== ''): ?><span class="text-muted small"> / <?php echo e($t['name_ar']); ?></span><?php endif; ?>
                        </td>
                        <td><code><?php echo e($t['slug']); ?></code></td>
                        <td><?php echo (int) db_count('business_records', 'entity_type_id = ?', array((int) $t['id'])); ?></td>
                        <td><span class="badge text-bg-<?php echo $t['is_active'] ? 'success' : 'secondary'; ?>"><?php echo $t['is_active'] ? e(lang('common.enabled', 'Enabled')) : e(lang('common.disabled', 'Disabled')); ?></span></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=fields&type=' . (int) $t['id'])); ?>" title="Fields"><i class="bi bi-ui-checks"></i></a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=statuses&type=' . (int) $t['id'])); ?>" title="Statuses"><i class="bi bi-tag"></i></a>
                            <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=business&view=entities&edit=' . (int) $t['id'])); ?>" title="<?php echo e(lang('common.edit', 'Edit')); ?>"><i class="bi bi-pencil"></i></a>
                            <?php if ((int) db_count('business_records', 'entity_type_id = ?', array((int) $t['id'])) === 0): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="entity_type_delete">
                                    <input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * FIELD DESIGNER
 * ================================================================== */
function business_view_fields()
{
    if (!of_user_can('business.entities.manage')) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }
    $typeId = (int) input('type');
    $type = business_entity_type_get($typeId);
    if (!$type) {
        echo '<div class="alert alert-danger">' . e(lang('business.type_not_found', 'Entity type not found.')) . '</div>';
        return;
    }
    $fields = business_entity_fields($typeId);
    $fieldTypes = business_field_types();
    $editId = (int) input('edit');
    $editing = $editId > 0 ? business_field_get($editId) : null;
    if ($editing && (int) $editing['entity_type_id'] !== $typeId) {
        $editing = null;
    }
    $options = array('en' => array(), 'ar' => array());
    if ($editing && $editing['options']) {
        $opts = json_decode((string) $editing['options'], true);
        $options = is_array($opts) ? $opts : array('en' => array(), 'ar' => array());
    }
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-ui-checks me-2"></i><?php echo e(lang('business.custom_fields', 'Custom fields')); ?> — <?php echo e($type['name_en']); ?></h1>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=entities')); ?>"><?php echo e(lang('common.back', 'Back')); ?></a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><?php echo $editing ? e(lang('common.edit', 'Edit')) . ': ' . e($editing['field_key']) : e(lang('business.add_field', 'Add field')); ?></h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="field_save">
                        <input type="hidden" name="type" value="<?php echo $typeId; ?>">
                        <input type="hidden" name="id" value="<?php echo $editing ? (int) $editing['id'] : 0; ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('business.field_key', 'Field key')); ?> <span class="text-danger">*</span></label>
                                <input class="form-control" name="field_key" value="<?php echo e($editing['field_key'] ?? ''); ?>" required pattern="[a-z0-9_]+">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('business.field_type', 'Type')); ?></label>
                                <select class="form-select" name="field_type">
                                    <?php foreach ($fieldTypes as $fk => $fl): ?>
                                        <option value="<?php echo e($fk); ?>" <?php echo ($editing['field_type'] ?? '') === $fk ? 'selected' : ''; ?>><?php echo e($fl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('business.label_en', 'Label (English)')); ?></label>
                                <input class="form-control" name="label_en" value="<?php echo e($editing['label_en'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?php echo e(lang('business.label_ar', 'Label (Arabic)')); ?></label>
                                <input class="form-control" name="label_ar" value="<?php echo e($editing['label_ar'] ?? ''); ?>" dir="rtl">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo e(lang('business.display_order', 'Order')); ?></label>
                                <input class="form-control" type="number" name="display_order" value="<?php echo e($editing['display_order'] ?? 0); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo e(lang('business.default_value', 'Default value')); ?></label>
                                <input class="form-control" name="default_value" value="<?php echo e($editing['default_value'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo e(lang('business.min_value', 'Min value')); ?></label>
                                <input class="form-control" name="min_value" value="<?php echo e($editing['min_value'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?php echo e(lang('business.max_value', 'Max value')); ?></label>
                                <input class="form-control" name="max_value" value="<?php echo e($editing['max_value'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?php echo e(lang('business.options', 'Options (one per line — English)')); ?></label>
                                <textarea class="form-control" name="options_en" rows="3"><?php echo e(implode("\n", $options['en'])); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?php echo e(lang('business.options', 'Options (one per line — Arabic)')); ?></label>
                                <textarea class="form-control" name="options_ar" rows="3" dir="rtl"><?php echo e(implode("\n", $options['ar'])); ?></textarea>
                            </div>
                            <div class="col-12 d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_required" value="1" <?php echo !empty($editing['is_required']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label"><?php echo e(lang('business.is_required', 'Required')); ?></label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_visible" value="1" <?php echo ($editing['is_visible'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label"><?php echo e(lang('business.is_visible', 'Visible')); ?></label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_searchable" value="1" <?php echo ($editing['is_searchable'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label"><?php echo e(lang('business.is_searchable', 'Searchable')); ?></label>
                                </div>
                            </div>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=fields&type=' . $typeId)); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
                            <button class="btn btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo e(lang('business.field', 'Field')); ?></th>
                                <th><?php echo e(lang('business.field_type', 'Type')); ?></th>
                                <th><?php echo e(lang('business.is_required', 'Req.')); ?></th>
                                <th><?php echo e(lang('business.order', 'Order')); ?></th>
                                <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($fields)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4"><?php echo e(lang('business.no_fields', 'No custom fields yet.')); ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($fields as $f): ?>
                                <tr>
                                    <td><code><?php echo e($f['field_key']); ?></code> — <?php echo e($f['label_en']); ?></td>
                                    <td><span class="badge text-bg-light"><?php echo e($f['field_type']); ?></span></td>
                                    <td><?php echo $f['is_required'] ? '<i class="bi bi-check-lg text-success"></i>' : ''; ?></td>
                                    <td><?php echo (int) $f['display_order']; ?></td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo e(url('index.php?module=business&view=fields&type=' . $typeId . '&edit=' . (int) $f['id'])); ?>"><i class="bi bi-pencil"></i></a>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete field?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="field_delete">
                                            <input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * STATUS MANAGER
 * ================================================================== */
function business_view_statuses()
{
    if (!of_user_can('business.entities.manage')) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }
    $typeId = (int) input('type');
    $type = business_entity_type_get($typeId);
    if (!$type) {
        echo '<div class="alert alert-danger">' . e(lang('business.type_not_found', 'Entity type not found.')) . '</div>';
        return;
    }
    $statuses = business_statuses($typeId);
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-tags me-2"></i><?php echo e(lang('business.statuses', 'Statuses')); ?> — <?php echo e($type['name_en']); ?></h1>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo e(url('index.php?module=business&view=entities')); ?>"><?php echo e(lang('common.back', 'Back')); ?></a>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('business.add_status', 'Add status')); ?></h5></div>
                <div class="card-body">
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="status_save">
                        <input type="hidden" name="type" value="<?php echo $typeId; ?>">
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.status_key', 'Status key')); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" name="status_key" required pattern="[a-z0-9_-]+">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (English)')); ?></label>
                            <input class="form-control" name="name_en" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (Arabic)')); ?></label>
                            <input class="form-control" name="name_ar" dir="rtl">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.badge', 'Badge colour')); ?></label>
                            <select class="form-select" name="badge_class">
                                <?php foreach (array('secondary', 'primary', 'success', 'warning', 'danger', 'info', 'dark') as $b): ?>
                                    <option value="<?php echo e($b); ?>"><?php echo e($b); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.sort_order', 'Sort order')); ?></label>
                            <input class="form-control" type="number" name="sort_order" value="0">
                        </div>
                        <div class="d-flex gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1">
                                <label class="form-check-label"><?php echo e(lang('business.is_default', 'Default')); ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_terminal" value="1">
                                <label class="form-check-label"><?php echo e(lang('business.is_terminal', 'Terminal')); ?></label>
                            </div>
                        </div>
                        <button class="btn btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo e(lang('business.status_key', 'Key')); ?></th>
                                <th><?php echo e(lang('common.name', 'Name')); ?></th>
                                <th><?php echo e(lang('business.default', 'Default')); ?></th>
                                <th><?php echo e(lang('business.terminal', 'Terminal')); ?></th>
                                <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($statuses as $s): ?>
                            <tr>
                                <td><code><?php echo e($s['status_key']); ?></code></td>
                                <td><span class="badge text-bg-<?php echo e($s['badge_class']); ?>"><?php echo e($s['name_en']); ?></span></td>
                                <td><?php echo $s['is_default'] ? '<i class="bi bi-check-lg text-success"></i>' : ''; ?></td>
                                <td><?php echo $s['is_terminal'] ? '<i class="bi bi-check-lg text-success"></i>' : ''; ?></td>
                                <td class="text-end">
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete status?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="status_delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * RELATIONSHIP MANAGER
 * ================================================================== */
function business_view_relationships()
{
    if (!of_user_can('business.entities.manage')) {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }
    $types = business_entity_types(true);
    $rels = business_relationship_types();
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-diagram-3 me-2"></i><?php echo e(lang('business.relationship_types', 'Relationship types')); ?></h1>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white"><h5 class="card-title mb-0"><?php echo e(lang('business.add_relationship', 'Add relationship type')); ?></h5></div>
                <div class="card-body">
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="relationship_save">
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.slug', 'Slug')); ?> <span class="text-danger">*</span></label>
                            <input class="form-control" name="slug" required pattern="[a-z0-9_-]+">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (English)')); ?></label>
                            <input class="form-control" name="name_en" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('common.name', 'Name (Arabic)')); ?></label>
                            <input class="form-control" name="name_ar" dir="rtl">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.source_type', 'Source entity type')); ?></label>
                            <select class="form-select" name="source_entity_type_id" required>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?php echo (int) $t['id']; ?>"><?php echo e($t['name_en']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.target_type', 'Target entity type')); ?></label>
                            <select class="form-select" name="target_entity_type_id" required>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?php echo (int) $t['id']; ?>"><?php echo e($t['name_en']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.rel_type', 'Relationship type')); ?></label>
                            <select class="form-select" name="rel_type">
                                <option value="one_to_one"><?php echo e(lang('business.one_to_one', 'One to one')); ?></option>
                                <option value="one_to_many" selected><?php echo e(lang('business.one_to_many', 'One to many')); ?></option>
                                <option value="many_to_many"><?php echo e(lang('business.many_to_many', 'Many to many')); ?></option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.label', 'Relation label')); ?></label>
                            <input class="form-control" name="label_en" placeholder="<?php echo e(lang('business.rel_label_placeholder', 'has projects')); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label"><?php echo e(lang('business.reverse_label', 'Reverse label')); ?></label>
                            <input class="form-control" name="reverse_label_en" placeholder="<?php echo e(lang('business.rel_reverse_label_placeholder', 'belongs to')); ?>">
                        </div>
                        <button class="btn btn-primary" type="submit"><?php echo e(lang('common.save', 'Save')); ?></button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo e(lang('business.relationship', 'Relationship')); ?></th>
                                <th><?php echo e(lang('business.source_type', 'Source')); ?> → <?php echo e(lang('business.target_type', 'Target')); ?></th>
                                <th><?php echo e(lang('business.rel_type', 'Type')); ?></th>
                                <th class="text-end"><?php echo e(lang('common.actions', 'Actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($rels)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4"><?php echo e(lang('business.no_relationships', 'No relationship types yet.')); ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($rels as $r):
                                $src = business_entity_type_get((int) $r['source_entity_type_id']);
                                $tgt = business_entity_type_get((int) $r['target_entity_type_id']);
                                ?>
                                <tr>
                                    <td><code><?php echo e($r['slug']); ?></code> — <?php echo e($r['name_en']); ?></td>
                                    <td><?php echo e($src['name_en'] ?? '?'); ?> → <?php echo e($tgt['name_en'] ?? '?'); ?></td>
                                    <td><span class="badge text-bg-light"><?php echo e($r['rel_type']); ?></span></td>
                                    <td class="text-end">
                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete relationship type?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="relationship_delete">
                                            <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * TAG MANAGER
 * ================================================================== */
function business_view_tags()
{
    $tags = business_tags_all();
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="bi bi-tags me-2"></i><?php echo e(lang('business.manage_tags', 'Tags')); ?></h1>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" class="row g-2 mb-3">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="tag_add">
                <div class="col-md-4">
                    <input class="form-control" name="name_en" placeholder="<?php echo e(lang('business.tag_name', 'Tag name (English)')); ?>" required>
                </div>
                <div class="col-md-4">
                    <input class="form-control" name="name_ar" placeholder="<?php echo e(lang('business.tag_name_ar', 'Tag name (Arabic)')); ?>" dir="rtl">
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary" type="submit"><?php echo e(lang('business.add', 'Add')); ?></button>
                </div>
            </form>
            <?php if (empty($tags)): ?>
                <p class="text-muted small mb-0"><?php echo e(lang('business.no_tags', 'No tags.')); ?></p>
            <?php else: ?>
                <?php foreach ($tags as $t): ?>
                    <span class="badge text-bg-info me-1 fs-6"><?php echo e($t['name_en']); ?></span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

/* ==================================================================
 * VIEW DISPATCH
 * ================================================================== */
switch ($view) {
    case 'records':
        business_view_records();
        break;
    case 'record':
        business_view_record();
        break;
    case 'form':
        business_view_form();
        break;
    case 'entities':
        business_view_entities();
        break;
    case 'fields':
        business_view_fields();
        break;
    case 'statuses':
        business_view_statuses();
        break;
    case 'relationships':
        business_view_relationships();
        break;
    case 'tags':
        business_view_tags();
        break;
    default:
        business_view_dashboard();
        break;
}
