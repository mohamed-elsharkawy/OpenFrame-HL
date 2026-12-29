<?php
/**
 * Business / Action: relationship_save — create a relationship type.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('business.entities.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    business_relationship_type_save(array(
        'slug'                  => input('slug'),
        'name_en'               => input('name_en'),
        'name_ar'               => input('name_ar'),
        'source_entity_type_id' => input('source_entity_type_id'),
        'target_entity_type_id' => input('target_entity_type_id'),
        'rel_type'              => input('rel_type'),
        'label_en'              => input('label_en'),
        'reverse_label_en'      => input('reverse_label_en'),
    ));
    flash('success', lang('msg.saved', 'Saved successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=relationships'));
