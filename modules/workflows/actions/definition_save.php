<?php
/**
 * Workflows / Action: definition_save — create/update workflow header.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('workflow.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    $id = workflow_definition_save(
        input('slug'),
        input('name_en'),
        input('name_ar'),
        array(
            'description_en' => input('description_en'),
            'description_ar' => input('description_ar'),
            'entity_type_id' => input('entity_type_id'),
        )
    );
    flash('success', lang('msg.saved', 'Saved successfully.'));
    redirect(url('index.php?module=workflows&view=steps&id=' . $id));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
    $edit = (int) input('id');
    redirect(url('index.php?module=workflows&view=edit' . ($edit > 0 ? '&id=' . $edit : '&id=new')));
}
