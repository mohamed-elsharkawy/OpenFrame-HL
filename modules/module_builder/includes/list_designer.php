<?php
/**
 * OpenFrame �?? Module Builder / List and Search Designer
 * Visual designer for entity lists and search configurations.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

require_framework();
require_login();

$moduleId = input('module_id') ?: 'module_builder';
$entityId = input('entity_id');

// Load entity and its fields
$entitySql = "SELECT * FROM " . db_table('module_builder_entities') . " WHERE id = ?";
$entity = db_row($entitySql, array($entityId));

$fieldsSql = "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? ORDER BY sort_order, name_en";
$entityFields = db_rows($fieldsSql, array($moduleId . '_' . $entityId));

$visibleFields = array_filter($entityFields, function($f) { return $f['is_visible']; });
$searchableFields = array_filter($entityFields, function($f) { return $f['is_searchable']; });

// Handle list configuration save
if (input('action') === 'save_list' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $listName = input('list_name');
    $listDescription = input('list_description');
    $columnOrder = json_decode(input('column_order'), true) ?: array();
    $visibleColumnIds = json_decode(input('visible_column_ids'), true) ?: array();
    $defaultSort = input('default_sort') ?: '';
    $pageSize = (int) input('page_size') ?: 20;
    
    if (input('form_id')) {
        db_update('module_builder_lists', array(
            'name' => $listName,
            'description' => $listDescription,
            'column_order' => json_encode($columnOrder),
            'visible_column_ids' => json_encode($visibleColumnIds),
            'default_sort' => $defaultSort,
            'page_size' => $pageSize,
            'updated_at' => date('Y-m-d H:i:s'),
        ), 'id = ?', array(input('form_id')));
        $msg = lang('msg.updated', 'List configuration updated successfully.');
    } else {
        db_insert('module_builder_lists', array(
            'name' => $listName,
            'description' => $listDescription,
            'entity_id' => $entityId,
            'column_order' => json_encode($columnOrder),
            'visible_column_ids' => json_encode($visibleColumnIds),
            'default_sort' => $defaultSort,
            'page_size' => $pageSize,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $msg = lang('msg.saved', 'List configuration saved successfully.');
    }
    
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&entity_id=' . $entityId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}

// Handle list delete
if (input('action') === 'delete_list' && input('list_id')) {
    db_delete('module_builder_lists', 'id = ?', array(input('list_id')));
    $msg = lang('msg.deleted', 'List deleted successfully.');
    $msgType = 'success';
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&entity_id=' . $entityId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}
?>

<!-- ===== Page Header ===== -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">
        <i class="bi bi-table me-2"></i>
        <?php echo e(lang('list_designer', 'List and Search Designer')); ?>
    </h1>
    <a class="btn btn-sm btn-outline-secondary" onclick="window.location.href='?module=module_builder&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>'" title="<?php echo e(lang('back', 'Back')); ?>">
        <i class="bi bi-arrow-left me-1"></i> <?php echo e(lang('back', 'Back')); ?>
    </a>
</div>

<!-- ===== Messages ===== -->
<?php if (input('msg')): ?>
    <div class="alert alert-<?php echo input('msg_type') === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        <?php echo e(input('msg')); ?>
    </div>
<?php endif; ?>

<!-- ===== List Designer ===== -->
<div class="card shadow-sm" style="max-width: 800px; margin: 2rem auto;">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0"><?php echo e(lang('configure_list', 'Configure List')); ?></h6>
    </div>
    <div class="card-body">
        <form method="post" action="?module=module_builder&action=save_list&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>">
            <input type="hidden" name="action" value="save_list">
            <input type="hidden" name="entity_id" value="<?php echo e($entityId); ?>">
            <input type="hidden" name="module_id" value="<?php echo e($moduleId); ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('list_name', 'List Name')); ?> <span class="text-danger">*</span></span></label>
                        <input type="text" name="list_name" class="form-control" required value="<?php echo e(input('list_name') ?: 'List'); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('list_description', 'Description')); ?></span></label>
                        <textarea name="list_description" class="form-control" rows="3" placeholder="<?php echo e(lang('enter_description', 'Enter description')); ?>"><?php echo e(input('list_description') ?: ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <hr class="my-3">
            
            <h6 class="mb-3"><?php echo e(lang('visible_columns', 'Visible Columns')); ?></h6>
            <p class="text-muted small"><?php echo e(lang('select_columns_to_display', 'Select which columns to show in the list')); ?></p>
            
            <div class="accordion" id="visibleFieldAccordion">
                <?php foreach ($visibleFields as $field): ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="accordion" data-bs-target="#visibleFieldRow<?php echo $field['id']; ?>">
                                <i class="bi bi-check2-circle me-1"></i>
                                <span><?php echo e($field['name_en']); ?></span>
                            </button>
                        </h2>
                        <div class="accordion-body" id="visibleFieldRow<?php echo $field['id']; ?>">
                            <input type="hidden" name="visible_column_ids[]" value="<?php echo e($field['id']); ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <hr class="my-3">
            
            <h6 class="mb-3"><?php echo e(lang('column_order', 'Column Order')); ?></h6>
            <p class="text-muted small"><?php echo e(lang('drag_drop_reorder', 'Drag and drop to reorder columns. Columns not listed will be hidden.')); ?></p>
            
            <div class="accordion" id="columnOrderAccordion">
                <?php foreach ($entityFields as $field): ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="accordion" data-bs-target="#orderRow<?php echo $field['id']; ?>">
                                <i class="bi bi-drag me-1"></i>
                                <span><?php echo e($field['name_en']); ?> (<?php echo e($field['db_column']); ?>)</span>
                            </button>
                        </h2>
                        <div class="accordion-body" id="orderRow<?php echo $field['id']; ?>">
                            <input type="hidden" name="column_order[]" value="<?php echo e($field['id']); ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <hr class="my-3">
            
            <h6 class="mb-3"><?php echo e(lang('default_sort', 'Default Sort')); ?></h6>
            <p class="text-muted small"><?php echo e(lang('set_default_sort', 'Set the default sorting for the list')); ?></p>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('sort_by', 'Sort By')); ?></label>
                        <select name="default_sort" class="form-select">
                            <option value="" <?php echo input('default_sort') === '' ? 'selected' : ''; ?>><?php echo e(lang('no_sort', 'No sorting')); ?></option>
                            <?php foreach ($entityFields as $field): ?>
                                <option value="<?php echo $field['db_column']; ?>" 
                                    <?php echo input('default_sort') === $field['db_column'] ? 'selected' : ''; ?>>
                                    <?php echo e($field['name_en']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('page_size', 'Page Size')); ?></label>
                        <select name="page_size" class="form-select">
                            <option value="10" <?php echo (int)input('page_size') === 10 ? 'selected' : ''; ?>>10</option>
                            <option value="20" <?php echo (int)input('page_size', 20) === 20 ? 'selected' : ''; ?>>20</option>
                            <option value="50" <?php echo (int)input('page_size') === 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo (int)input('page_size') === 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                </div>
            </div>
            </div>
            
            <hr class="my-3">
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                <button type="submit" class="btn btn-primary"><?php echo e(lang('save', 'Save List Configuration')); ?></button>
                <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='?module=module_builder&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>'">
                    <?php echo e(lang('cancel', 'Cancel')); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize accordions
    var visibleAccordion = new bootstrap.Accordion(document.getElementById('visibleFieldAccordion'));
    var orderAccordion = new bootstrap.Accordion(document.getElementById('columnOrderAccordion'));
});
</script>