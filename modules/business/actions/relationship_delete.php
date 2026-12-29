<?php
/**
 * Business / Action: relationship_delete.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_user_can('business.entities.manage') || abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
csrf_check();

business_relationship_type_delete((int) input('id'));
flash('success', lang('msg.deleted', 'Deleted successfully.'));
redirect(url('index.php?module=business&view=relationships'));
