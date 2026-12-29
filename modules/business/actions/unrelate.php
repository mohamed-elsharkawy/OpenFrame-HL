<?php
/**
 * Business / Action: unrelate — remove a relationship link.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

$rel = db_find('business_relationships', (int) input('relationship_id'));
business_unrelate((int) input('relationship_id'));
flash('success', lang('msg.deleted', 'Deleted successfully.'));
redirect(url('index.php?module=business&view=record&id=' . ($rel ? (int) $rel['source_record_id'] : 0)));
