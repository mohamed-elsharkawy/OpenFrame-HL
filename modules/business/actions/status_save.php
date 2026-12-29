<?php
/**
 * Business / Action: status_save — create a status for an entity type.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('business.entities.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

$typeId = (int) input('type');
try {
    business_status_save(array(
        'entity_type_id' => $typeId,
        'status_key'     => input('status_key'),
        'name_en'        => input('name_en'),
        'name_ar'        => input('name_ar'),
        'badge_class'    => input('badge_class'),
        'is_default'     => isset($_POST['is_default']),
        'is_terminal'    => isset($_POST['is_terminal']),
        'sort_order'     => input('sort_order'),
    ), (int) input('id'));
    flash('success', lang('msg.saved', 'Saved successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=statuses&type=' . $typeId));
