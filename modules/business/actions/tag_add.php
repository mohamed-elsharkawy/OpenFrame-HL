<?php
/**
 * Business / Action: tag_add — create a tag.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    business_tag_add(input('name_en'), input('name_ar'));
    flash('success', lang('msg.created', 'Created successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=tags'));
