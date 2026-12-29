<?php
/**
 * Business / Action: comment_add.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    business_comment_add((int) input('id'), input('body'));
    flash('success', lang('msg.created', 'Created successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=record&id=' . (int) input('id')));
