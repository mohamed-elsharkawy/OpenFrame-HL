<?php
/**
 * Business / Action: entity_type_save — create/update an entity type.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('business.entities.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

try {
    $id = business_entity_type_save(array(
        'slug'            => input('slug'),
        'name_en'         => input('name_en'),
        'name_ar'         => input('name_ar'),
        'description_en'  => input('description_en'),
        'description_ar'  => input('description_ar'),
        'icon'            => input('icon'),
        'ref_prefix'      => input('ref_prefix'),
        'access_mode'     => input('access_mode'),
        'allow_comments'  => isset($_POST['allow_comments']),
        'allow_attachments' => isset($_POST['allow_attachments']),
        'allow_tags'      => isset($_POST['allow_tags']),
        'is_active'       => isset($_POST['is_active']),
    ), (int) input('id'));
    flash('success', lang('msg.saved', 'Saved successfully.'));
    redirect(url('index.php?module=business&view=entities'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
    $edit = (int) input('id');
    redirect(url('index.php?module=business&view=entities' . ($edit > 0 ? '&edit=' . $edit : '&edit=new')));
}
