<?php
/**
 * OpenFrame �?? Module Builder / Visual Form Designer
 * Drag-and-drop form designer for entity forms.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

require_framework();
require_login();

$moduleId = input('module_id') ?: 'module_builder';
$entityId = input('entity_id');
$formType = input('form_type'); // create, edit, view
$formId = input('form_id');

// Load entity and its fields
$entitySql = "SELECT * FROM " . db_table('module_builder_entities') . " WHERE id = ?";
$entity = db_row($entitySql, array($entityId));

$fieldsSql = "SELECT * FROM " . db_table('module_builder_fields') . " WHERE entity_slug = ? ORDER BY sort_order, name_en";
$entityFields = db_rows($fieldsSql, array($moduleId . '_' . $entityId));

$formFields = array();
if ($formId) {
    $formSql = "SELECT * FROM " . db_table('module_builder_form_fields') . " WHERE form_id = ? ORDER BY sort_order";
    $formFields = db_rows($formSql, array($formId));
}

// Handle form save
if (input('action') === 'save_form' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formName = input('form_name');
    $formDescription = input('form_description');
    
    if ($formId) {
        // Update existing form
        db_update('module_builder_forms', array(
            'name' => $formName,
            'description' => $formDescription,
            'updated_at' => date('Y-m-d H:i:s'),
        ), 'id = ?', array($formId));
        $msg = lang('msg.updated', 'Form updated successfully.');
    } else {
        // Create new form
        db_insert('module_builder_forms', array(
            'name' => $formName,
            'description' => $formDescription,
            'entity_id' => $entityId,
            'form_type' => $formType,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $msg = lang('msg.saved', 'Form created successfully.');
    }
    
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&entity_id=' . $entityId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}

// Handle field reordering
if (input('action') === 'reorder_fields') {
    $fieldIds = json_decode(input('field_ids'), true);
    foreach ($fieldIds as $idx => $fieldId) {
        db_update('module_builder_fields', array('sort_order' => $idx), 'id = ?', array($fieldId));
    }
    $msg = lang('msg.updated', 'Fields reordered successfully.');
    $msgType = 'success';
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&entity_id=' . $entityId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}
?>

<!-- ===== Page Header ===== -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">
        <i class="bi bi-ui-checks me-2"></i>
        <?php echo $formType === 'create' ? e(lang('create_form', 'Create Form')) : 
               ($formType === 'edit' ? e(lang('edit_form', 'Edit Form')) : e(lang('view_form', 'View Form'))); ?>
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

<!-- ===== Form Designer ===== -->
<div class="card shadow-sm" style="max-width: 900px; margin: 2rem auto;">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="bi bi-ui-checks me-1"></i>
            <?php echo $formType === 'create' ? e(lang('create_form', 'Create Form')) : 
                   ($formType === 'edit' ? e(lang('edit_form', 'Edit Form')) : e(lang('view_form', 'View Form'))); ?>
        </h5>
        <small class="text-muted">
            Entity: <?php echo e($entity ? $entity['name_en'] : 'N/A'); ?>
        </small>
    </div>
    <div class="card-body">
        <form method="post" action="?module=module_builder&action=save_form&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>&form_type=<?php echo e($formType); ?>">
            <input type="hidden" name="action" value="save_form">
            <input type="hidden" name="form_id" value="<?php echo e($formId ?: ''); ?>">
            <input type="hidden" name="form_type" value="<?php echo e($formType); ?>">
            <input type="hidden" name="module_id" value="<?php echo e($moduleId); ?>">
            <input type="hidden" name="entity_id" value="<?php echo e($entityId); ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('form_name', 'Form Name')); ?> <span class="text-danger">*</span></span></label>
                        <input type="text" name="form_name" class="form-control" required value="<?php echo e($formId ? $formFields[0]['form_name'] ?? '' : ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('form_description', 'Description')); ?></span></label>
                        <textarea name="form_description" class="form-control" rows="3" placeholder="<?php echo e(lang('enter_description', 'Enter description')); ?>"><?php echo e($formId ? $formFields[0]['form_description'] ?? '' : ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <hr class="my-3">
            
            <h6 class="mb-3"><?php echo e(lang('form_fields', 'Form Fields')); ?></h6>
            <p class="text-muted small"><?php echo e(lang('drag_drop', 'Drag and drop to reorder. Check/uncheck to show/hide in form.')); ?></p>
            
            <!-- Fields checklist -->
            <div class="accordion" id="fieldAccordion">
                <?php foreach ($entityFields as $idx => $field): 
                    $isChecked = false;
                    foreach ($formFields as $ff) {
                        if ($ff['field_slug'] === $field['slug']) {
                            $isChecked = true;
                            break;
                        }
                    }
                    ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="accordion" data-bs-target="#fieldRow<?php echo $field['id']; ?>">
                                <i class="bi bi-ui-checks me-1"></i>
                                <strong><?php echo e($field['name_en']); ?> <?php echo $entity ? ($entity['name_ar'] ? ' / ' . $entity['name_ar'] : '') : ''; ?></button>
                            </button>
                        </h2>
                        <div class="accordion-body" id="fieldRow<?php echo $field['id']; ?>">
                            <div class="row g-2">
                                <div class="col-12 col-md-2">
                                    <input type="checkbox" class="form-check-input" 
                                        id="field_<?php echo $field['id']; ?>"
                                        name="field_checkbox[][]" value="<?php echo e($field['slug']); ?>"
                                        <?php echo $isChecked ? 'checked' : ''; ?>>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label small"><?php echo e($field['name_en']); ?></label>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small"><?php echo e($field['field_type']); ?></label>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small"><?php echo e($field['db_column']); ?></label>
                                </div>
                                <div class="col-12 col-md-3">
                                    <a class="text-primary small" href="?module=module_builder&action=reorder_fields&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>&field_ids=<?php echo urlencode(json_encode(array_column($formFields, 'id'))); ?>">
                                        <?php echo e(lang('reorder', 'Reorder')); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                <button type="submit" class="btn btn-primary"><?php echo e(lang('save', 'Save Form')); ?></button>
                <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='?module=module_builder&module_id=<?php echo e($moduleId); ?>&entity_id=<?php echo e($entityId); ?>'">
                    <?php echo e(lang('cancel', 'Cancel')); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize accordion
    var accordionEl = document.getElementById('fieldAccordion');
    var accordion = new bootstrap.Accordion(accordionEl);
});
</script>