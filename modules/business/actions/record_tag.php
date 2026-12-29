<?php
/**
 * Business / Action: record_tag — attach a tag to a record.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $tag = db_find('business_tags', (int) input('tag_id'));
    if (!$tag) {
        throw new InvalidArgumentException(lang('business.tag_not_found', 'Tag not found.'));
    }
    business_record_tag((int) input('id'), $tag['slug']);
    flash('success', lang('msg.saved', 'Saved successfully.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=business&view=record&id=' . (int) input('id')));
