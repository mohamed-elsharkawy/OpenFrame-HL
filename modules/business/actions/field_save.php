<?php
/**
 * Business / Action: field_save — create/update a custom field.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('business.entities.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

$typeId = (int) input('type');
try {
    business_field_save($typeId, array(
        'field_key'     => input('field_key'),
        'label_en'      => input('label_en'),
        'label_ar'      => input('label_ar'),
        'field_type'    => input('field_type'),
        'is_required'   => isset($_POST['is_required']),
        'default_value' => input('default_value'),
        'options_en'    => input('options_en'),
        'options_ar'    => input('options_ar'),
        'min_value'     => input('min_value'),
        'max_value'     => input('max_value'),
        'display_order' => input('display_order'),
        'is_visible'    => isset($_POST['is_visible']),
        'is_searchable' => isset($_POST['is_searchable']),
    ), (int) input('id'));
    flash('success', lang('msg.saved', 'Saved successfully.'));
    redirect(url('index.php?module=business&view=fields&type=' . $typeId));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
    redirect(url('index.php?module=business&view=fields&type=' . $typeId));
}
