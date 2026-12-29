<?php
/**
 * Business / Action: record_untag — remove a tag from a record.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

business_record_untag((int) input('id'), (int) input('tag_id'));
flash('success', lang('msg.saved', 'Saved successfully.'));
redirect(url('index.php?module=business&view=record&id=' . (int) input('id')));
