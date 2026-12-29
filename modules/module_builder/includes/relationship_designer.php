<?php
/**
 * OpenFrame �?? Module Builder / Relationship Designer
 * Visual relationship designer between entities.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

require_framework();
require_login();

$moduleId = input('module_id') ?: 'module_builder';
$entityId = input('entity_id');
$relatedEntity = input('related_entity');
$relType = input('rel_type');

// Load entities for the module
$entitySql = "SELECT * FROM " . db_table('module_builder_entities') . " WHERE module_slug = ? ORDER BY sort_order, name_en";
$allEntities = db_rows($entitySql, array($moduleId));

// Handle relationship save
if (input('action') === 'save_rel') {
    $sourceEntity = input('source_entity');
    $targetEntity = input('target_entity');
    $relType = input('rel_type') ?: 'one_to_many';
    $fk = input('foreign_key') ?: '';
    $junction = input('junction_table') ?: '';
    $deleteBehavior = input('delete_behavior') ?: 'cascade';
    $updateBehavior = input('update_behavior') ?: 'cascade';
    
    // Validate
    if (!$sourceEntity || !$targetEntity) {
        throw new Exception('Source and target entities are required.');
    }
    if ($sourceEntity === $targetEntity) {
        throw new Exception('Source and target cannot be the same entity.');
    }
    
    // Check if relationship already exists
    $existing = db_row('SELECT * FROM ' . db_table('module_builder_relationships') . ' WHERE source_entity = ? AND target_entity = ?', 
        array($sourceEntity, $targetEntity));
    
    if ($existing) {
        // Update
        db_update('module_builder_relationships', array(
            'relationship_type' => $relType,
            'foreign_key' => $fk,
            'junction_table' => $junction,
            'delete_behavior' => $deleteBehavior,
            'update_behavior' => $updateBehavior,
            'updated_at' => date('Y-m-d H:i:s'),
        ), 'id = ?', array($existing['id']));
        $msg = lang('msg.updated', 'Relationship updated successfully.');
    } else {
        // Create
        db_insert('module_builder_relationships', array(
            'source_entity' => $sourceEntity,
            'target_entity' => $targetEntity,
            'relationship_type' => $relType,
            'foreign_key' => $fk,
            'junction_table' => $junction,
            'delete_behavior' => $deleteBehavior,
            'update_behavior' => $updateBehavior,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $msg = lang('msg.saved', 'Relationship saved successfully.');
    }
    
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}

// Handle relationship delete
if (input('action') === 'delete_rel' && input('rel_id')) {
    db_delete('module_builder_relationships', 'id = ?', array(input('rel_id')));
    $msg = lang('msg.deleted', 'Relationship deleted successfully.');
    $msgType = 'success';
    $redirectUrl = url('index.php?module=module_builder&module_id=' . $moduleId . '&msg=' . urlencode($msg) . '&msg_type=' . urlencode($msgType));
    redirect($redirectUrl);
}
?>

<!-- ===== Page Header ===== -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">
        <i class="bi bi-link-45deg me-2"></i>
        <?php echo e(lang('relationships', 'Relationships')); ?>
    </h1>
    <a class="btn btn-sm btn-outline-secondary" onclick="window.location.href='?module=module_builder&module_id=<?php echo e($moduleId); ?>'" title="<?php echo e(lang('back', 'Back')); ?>">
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

<!-- ===== Relationship Form ===== -->
<div class="card shadow-sm" style="max-width: 700px; margin: 2rem auto;">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0">
            <i class="bi bi-link-45deg me-1"></i>
            <?php echo empty($relatedEntity) ? e(lang('add_relationship', 'Add Relationship')) : e(lang('edit_relationship', 'Edit Relationship')); ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="post" action="?module=module_builder&action=save_rel&module_id=<?php echo e($moduleId); ?>">
            <input type="hidden" name="action" value="save_rel">
            <input type="hidden" name="module_id" value="<?php echo e($moduleId); ?>">
            <input type="hidden" name="entity_id" value="<?php echo e($entityId); ?>">
            <input type="hidden" name="related_entity" value="<?php echo e($relatedEntity); ?>">
            <input type="hidden" name="rel_type" value="<?php echo e($relType); ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('source_entity', 'Source Entity')); ?> <span class="text-danger">*</span></span></label>
                        <select name="source_entity" class="form-select" onchange="updateRelatedOptions()">
                            <option value=""><?php echo e(lang('select_source', 'Select Source')); ?></option>
                            <?php foreach ($allEntities as $e): ?>
                                <option value="<?php echo e($e['slug']); ?>" 
                                    <?php echo $relatedEntity === $e['slug'] ? 'selected' : ''; ?>>
                                    <?php echo e($e['name_en']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('target_entity', 'Target Entity')); ?> <span class="text-danger">*</span></span></label>
                        <select name="target_entity" class="form-select" id="targetEntitySelect" onchange="updateRelatedOptions()">
                            <option value=""><?php echo e(lang('select_target', 'Select Target')); ?></option>
                            <?php foreach ($allEntities as $e): ?>
                                <option value="<?php echo e($e['slug']); ?>" 
                                    <?php echo $relatedEntity === $e['slug'] ? 'selected' : ''; ?>>
                                    <?php echo e($e['name_en']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="related_entity" id="relatedEntityHidden" value="<?php echo e($relatedEntity); ?>">
            </div>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('relationship_type', 'Relationship Type')); ?> <span class="text-danger">*</span></span></label>
                        <select name="rel_type" class="form-select" required>
                            <option value="one_to_one" <?php echo $relType === 'one_to_one' ? 'selected' : ''; ?>>One-to-One</option>
                            <option value="one_to_many" <?php echo $relType === 'one_to_many' ? 'selected' : ''; ?>>One-to-Many</option>
                            <option value="many_to_one" <?php echo $relType === 'many_to_one' ? 'selected' : ''; ?>>Many-to-One</option>
                            <option value="many_to_many" <?php echo $relType === 'many_to_many' ? 'selected' : ''; ?>>Many-to-Many</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('foreign_key', 'Foreign Key')); ?></span></label>
                        <input type="text" name="foreign_key" class="form-control"
                            placeholder="e.g., department_id">
                    </div>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('junction_table', 'Junction Table (Many-to-Many)')); ?></span></label>
                        <input type="text" name="junction_table" class="form-control"
                            placeholder="e.g., category_product">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('delete_behavior', 'Delete Behavior')); ?></span></label>
                        <select name="delete_behavior" class="form-select">
                            <option value="cascade" <?php echo $deleteBehavior === 'cascade' ? 'selected' : ''; ?>>Cascade</option>
                            <option value="set_null" <?php echo $deleteBehavior === 'set_null' ? 'selected' : ''; ?>>Set Null</option>
                            <option value="restrict" <?php echo $deleteBehavior === 'restrict' ? 'selected' : ''; ?>>Restrict</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('update_behavior', 'Update Behavior')); ?></span></label>
                        <select name="update_behavior" class="form-select">
                            <option value="cascade" <?php echo $updateBehavior === 'cascade' ? 'selected' : ''; ?>>Cascade</option>
                            <option value="set_null" <?php echo $updateBehavior === 'set_null' ? 'selected' : ''; ?>>Set Null</option>
                            <option value="restrict" <?php echo $updateBehavior === 'restrict' ? 'selected' : ''; ?>>Restrict</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                <button type="submit" class="btn btn-primary"><?php echo e(lang('save', 'Save Relationship')); ?></button>
                <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='?module=module_builder&module_id=<?php echo e($moduleId); ?>'">
                    <?php echo e(lang('cancel', 'Cancel')); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updateRelatedOptions() {
    var source = document.querySelector('select[name="source_entity"]').value;
    var targetSelect = document.querySelector('select[name="target_entity"]');
    
    // Reset and rebuild target options
    targetSelect.innerHTML = '<option value=""><?php echo e(lang('select_target', 'Select Target')); ?></option>';
    
    var allOptions = <?php echo json_encode(array_values(array_column($allEntities, 'slug'))); ?>;
    var currentRelated = document.getElementById('relatedEntityHidden').value;
    
    allOptions.forEach(function(slug) {
        var opt = document.createElement('option');
        opt.value = slug;
        opt.textContent = slug; // Would ideally use names
        if (slug === currentRelated) opt.selected = true;
        targetSelect.appendChild(opt);
    });
});
</script>