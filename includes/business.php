<?php
/**
 * OpenFrame — Business Management services
 * -----------------------------------------
 * Configurable business entity types, dynamic custom fields, records,
 * statuses, relationships, comments, attachments, tags and the audit log.
 *
 * All functions are plain PHP and use the OpenFrame db_* helpers.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/* ==================================================================
 * ENTITY TYPES
 * ================================================================== */

/**
 * All entity types (optionally including inactive).
 *
 * @param bool $includeInactive
 * @return array
 */
function business_entity_types($includeInactive = false)
{
    $where = $includeInactive ? '' : 'WHERE is_active = 1';
    return db_rows('SELECT * FROM ' . db_table('business_entity_types') . " $where ORDER BY name_en");
}

/**
 * One entity type by id.
 *
 * @param int $id
 * @return array|null
 */
function business_entity_type_get($id)
{
    return db_find('business_entity_types', (int) $id);
}

/**
 * One entity type by slug.
 *
 * @param string $slug
 * @return array|null
 */
function business_entity_type_by_slug($slug)
{
    return db_row('SELECT * FROM ' . db_table('business_entity_types') . ' WHERE slug = ? LIMIT 1', array((string) $slug));
}

/**
 * Create or update an entity type.
 *
 * @param array $data  keys: slug, name_en, name_ar, description_en, description_ar,
 *                     icon, ref_prefix, access_mode, allow_comments, allow_attachments,
 *                     allow_tags, is_active
 * @param int   $id
 * @return int  the entity type id
 */
function business_entity_type_save(array $data, $id = 0)
{
    $id = (int) $id;

    $slug = preg_replace('/[^a-z0-9_\-]/i', '', strtolower((string) ($data['slug'] ?? '')));
    if ($slug === '') {
        throw new InvalidArgumentException('Entity type slug is required.');
    }
    if (preg_match('/^[a-z0-9_\-]+$/', $slug) !== 1) {
        throw new InvalidArgumentException('Slug may contain only letters, digits, dash and underscore.');
    }

    // uniqueness check
    $dup = db_row('SELECT id FROM ' . db_table('business_entity_types') . ' WHERE slug = ? AND id <> ?', array($slug, $id));
    if ($dup) {
        throw new InvalidArgumentException("Slug '$slug' already exists.");
    }

    $values = array(
        'slug'            => $slug,
        'name_en'         => (string) ($data['name_en'] ?? $slug),
        'name_ar'         => (string) ($data['name_ar'] ?? ''),
        'description_en'  => (string) ($data['description_en'] ?? ''),
        'description_ar'  => (string) ($data['description_ar'] ?? ''),
        'icon'            => (string) ($data['icon'] ?? 'bi-folder'),
        'ref_prefix'      => (string) ($data['ref_prefix'] ?? 'REC'),
        'access_mode'     => (($data['access_mode'] ?? 'all') === 'restricted') ? 'restricted' : 'all',
        'allow_comments'  => !empty($data['allow_comments']) ? 1 : 0,
        'allow_attachments' => !empty($data['allow_attachments']) ? 1 : 0,
        'allow_tags'      => !empty($data['allow_tags']) ? 1 : 0,
        'is_active'       => array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
        'updated_at'      => now(),
    );

    if ($id > 0 && business_entity_type_get($id)) {
        db_update('business_entity_types', $values, 'id = ?', array($id));
    } else {
        $values['created_by'] = current_user() ? (int) current_user()['id'] : null;
        $values['created_at'] = now();
        $id = db_insert('business_entity_types', $values);
    }

    business_log('business.entity_type', $id, 'saved', 'business.audit.entity_type_saved',
        array('new_state' => $values), null, null, null, $id);

    return (int) $id;
}

/**
 * Delete an entity type (refuses when records exist).
 *
 * @param int $id
 * @return void
 */
function business_entity_type_delete($id)
{
    $id = (int) $id;
    $type = business_entity_type_get($id);
    if (!$type) {
        return;
    }
    $n = (int) db_count('business_records', 'entity_type_id = ?', array($id));
    if ($n > 0) {
        throw new InvalidArgumentException('Cannot delete an entity type that has records.');
    }
    db_delete('business_entity_fields', 'entity_type_id = ?', array($id));
    db_delete('business_statuses', 'entity_type_id = ?', array($id));
    db_delete('business_relationship_types', 'source_entity_type_id = ? OR target_entity_type_id = ?', array($id, $id));
    db_delete('business_entity_types', 'id = ?', array($id));
    business_log('business.entity_type', $id, 'deleted', 'business.audit.entity_type_deleted');
}

/* ==================================================================
 * CUSTOM FIELDS
 * ================================================================== */

/**
 * Supported field types.
 *
 * @return array  key => human label
 */
function business_field_types()
{
    return array(
        'text'        => lang('business.ft_text', 'Text'),
        'textarea'    => lang('business.ft_textarea', 'Textarea'),
        'integer'     => lang('business.ft_integer', 'Integer'),
        'decimal'     => lang('business.ft_decimal', 'Decimal'),
        'currency'    => lang('business.ft_currency', 'Currency'),
        'date'        => lang('business.ft_date', 'Date'),
        'datetime'    => lang('business.ft_datetime', 'Date & time'),
        'time'        => lang('business.ft_time', 'Time'),
        'checkbox'    => lang('business.ft_checkbox', 'Checkbox'),
        'radio'       => lang('business.ft_radio', 'Radio'),
        'select'      => lang('business.ft_select', 'Select'),
        'multiselect' => lang('business.ft_multiselect', 'Multi-select'),
        'email'       => lang('business.ft_email', 'Email'),
        'phone'       => lang('business.ft_phone', 'Phone'),
        'url'         => lang('business.ft_url', 'URL'),
        'file'        => lang('business.ft_file', 'File attachment'),
        'image'       => lang('business.ft_image', 'Image'),
        'user'        => lang('business.ft_user', 'User'),
        'entity'      => lang('business.ft_entity', 'Entity relationship'),
    );
}

/**
 * Fields of an entity type (sorted).
 *
 * @param int $typeId
 * @return array
 */
function business_entity_fields($typeId)
{
    return db_rows(
        'SELECT * FROM ' . db_table('business_entity_fields')
        . ' WHERE entity_type_id = ? ORDER BY display_order, id',
        array((int) $typeId)
    );
}

/**
 * One field.
 *
 * @param int $id
 * @return array|null
 */
function business_field_get($id)
{
    return db_find('business_entity_fields', (int) $id);
}

/**
 * Create or update a custom field.
 *
 * @param int   $typeId
 * @param array $data
 * @param int   $id
 * @return int
 */
function business_field_save($typeId, array $data, $id = 0)
{
    $typeId = (int) $typeId;
    $id = (int) $id;

    $key = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($data['field_key'] ?? '')));
    if ($key === '') {
        throw new InvalidArgumentException('Field key is required (letters, digits, underscore).');
    }
    $fieldType = (string) ($data['field_type'] ?? 'text');
    if (!array_key_exists($fieldType, business_field_types())) {
        throw new InvalidArgumentException("Unsupported field type '$fieldType'.");
    }

    $dup = db_row('SELECT id FROM ' . db_table('business_entity_fields')
        . ' WHERE entity_type_id = ? AND field_key = ? AND id <> ?', array($typeId, $key, $id));
    if ($dup) {
        throw new InvalidArgumentException("Field key '$key' already exists for this entity type.");
    }

    $options = null;
    if (in_array($fieldType, array('select', 'radio', 'multiselect'), true)) {
        $opts = array(
            'en' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($data['options_en'] ?? ''))))),
            'ar' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($data['options_ar'] ?? ''))))),
        );
        $options = json_encode($opts, JSON_UNESCAPED_UNICODE);
    }

    $validation = null;
    if (!empty($data['validation_json'])) {
        $decoded = json_decode((string) $data['validation_json'], true);
        if (is_array($decoded)) {
            $validation = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        }
    }

    $values = array(
        'entity_type_id'        => $typeId,
        'field_key'             => $key,
        'label_en'              => (string) ($data['label_en'] ?? $key),
        'label_ar'              => (string) ($data['label_ar'] ?? ''),
        'field_type'            => $fieldType,
        'is_required'           => !empty($data['is_required']) ? 1 : 0,
        'default_value'         => (string) ($data['default_value'] ?? ''),
        'placeholder_en'        => (string) ($data['placeholder_en'] ?? ''),
        'placeholder_ar'        => (string) ($data['placeholder_ar'] ?? ''),
        'options'               => $options,
        'validation'            => $validation,
        'min_value'             => ($data['min_value'] ?? '') !== '' ? $data['min_value'] : null,
        'max_value'             => ($data['max_value'] ?? '') !== '' ? $data['max_value'] : null,
        'display_order'         => (int) ($data['display_order'] ?? 0),
        'is_visible'            => array_key_exists('is_visible', $data) ? (!empty($data['is_visible']) ? 1 : 0) : 1,
        'is_editable'           => array_key_exists('is_editable', $data) ? (!empty($data['is_editable']) ? 1 : 0) : 1,
        'is_searchable'         => array_key_exists('is_searchable', $data) ? (!empty($data['is_searchable']) ? 1 : 0) : 1,
        'conditional_visibility'=> !empty($data['conditional_visibility']) ? (string) $data['conditional_visibility'] : null,
        'updated_at'            => now(),
    );

    if ($id > 0 && business_field_get($id)) {
        db_update('business_entity_fields', $values, 'id = ?', array($id));
    } else {
        $values['created_at'] = now();
        $id = db_insert('business_entity_fields', $values);
    }

    return (int) $id;
}

/**
 * Delete a custom field (also removes stored values).
 *
 * @param int $id
 * @return void
 */
function business_field_delete($id)
{
    $id = (int) $id;
    db_delete('business_field_values', 'field_id = ?', array($id));
    db_delete('business_entity_fields', 'id = ?', array($id));
}

/* ==================================================================
 * STATUSES
 * ================================================================== */

/**
 * Localized label for a business record status.
 *
 * Resolves type-specific statuses first, then shared (entity_type_id NULL)
 * defaults, with a type-aware cache for list rendering.
 *
 * @param int    $typeId
 * @param string $statusKey
 * @return string
 */
function business_status_label($typeId, $statusKey)
{
    static $cache = array();

    $typeId = (int) $typeId;
    $statusKey = (string) $statusKey;
    if ($statusKey === '') {
        return '';
    }

    $cacheKey = $typeId . ':' . $statusKey;
    if (!isset($cache[$cacheKey])) {
        $row = db_row(
            'SELECT * FROM ' . db_table('business_statuses')
            . ' WHERE (entity_type_id = ? OR entity_type_id IS NULL) AND status_key = ?'
            . ' ORDER BY entity_type_id DESC LIMIT 1',
            array($typeId, $statusKey)
        );
        $cache[$cacheKey] = $row ? of_localized($row) : '';
    }

    return $cache[$cacheKey] !== '' ? $cache[$cacheKey] : $statusKey;
}

/**
 * Statuses: shared defaults (entity_type_id NULL) plus type-specific.
 *
 * @param int|null $typeId
 * @return array
 */
function business_statuses($typeId = null)
{
    if ($typeId !== null) {
        return db_rows(
            'SELECT * FROM ' . db_table('business_statuses')
            . ' WHERE entity_type_id = ? OR entity_type_id IS NULL ORDER BY sort_order, id',
            array((int) $typeId)
        );
    }
    return db_rows('SELECT * FROM ' . db_table('business_statuses') . ' WHERE entity_type_id IS NULL ORDER BY sort_order, id');
}

/**
 * The default status key for an entity type.
 *
 * @param int $typeId
 * @return string
 */
function business_default_status($typeId = null)
{
    $row = db_row('SELECT status_key FROM ' . db_table('business_statuses')
        . ' WHERE (entity_type_id = ? OR entity_type_id IS NULL) AND is_default = 1 ORDER BY entity_type_id DESC LIMIT 1',
        array($typeId !== null ? (int) $typeId : 0));
    return $row ? $row['status_key'] : 'draft';
}

/**
 * Save a status (create/update). entity_type_id NULL = shared default.
 *
 * @param array $data
 * @param int   $id
 * @return int
 */
function business_status_save(array $data, $id = 0)
{
    $id = (int) $id;
    $key = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) ($data['status_key'] ?? '')));
    if ($key === '') {
        throw new InvalidArgumentException('Status key is required.');
    }

    $typeId = !empty($data['entity_type_id']) ? (int) $data['entity_type_id'] : null;
    $dup = db_row('SELECT id FROM ' . db_table('business_statuses')
        . ' WHERE (entity_type_id = ? OR (entity_type_id IS NULL AND ? = 0)) AND status_key = ? AND id <> ?',
        array($typeId, $typeId ? 0 : 0, $key, $id));
    if ($dup) {
        throw new InvalidArgumentException("Status key '$key' already exists.");
    }

    $values = array(
        'entity_type_id' => $typeId,
        'status_key'     => $key,
        'name_en'        => (string) ($data['name_en'] ?? $key),
        'name_ar'        => (string) ($data['name_ar'] ?? ''),
        'badge_class'    => (string) ($data['badge_class'] ?? 'secondary'),
        'is_default'     => !empty($data['is_default']) ? 1 : 0,
        'is_terminal'    => !empty($data['is_terminal']) ? 1 : 0,
        'sort_order'     => (int) ($data['sort_order'] ?? 0),
        'updated_at'     => now(),
    );

    if ($id > 0) {
        db_update('business_statuses', $values, 'id = ?', array($id));
    } else {
        $values['created_at'] = now();
        $id = db_insert('business_statuses', $values);
    }

    if (!empty($values['is_default'])) {
        db_exec('UPDATE ' . db_table('business_statuses') . ' SET is_default = 0 WHERE id <> ? AND (entity_type_id = ? OR entity_type_id IS NULL)',
            array($id, $typeId ? $typeId : 0));
    }

    return (int) $id;
}

/**
 * Delete a status.
 *
 * @param int $id
 * @return void
 */
function business_status_delete($id)
{
    db_delete('business_statuses', 'id = ?', array((int) $id));
}

/**
 * Change a record's status (validated against its entity type).
 *
 * @param int    $recordId
 * @param string $statusKey
 * @return void
 */
function business_set_status($recordId, $statusKey)
{
    $recordId = (int) $recordId;
    $record = business_record_get($recordId);
    if (!$record) {
        throw new InvalidArgumentException('Record not found.');
    }
    $statusKey = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $statusKey));
    $status = db_row('SELECT * FROM ' . db_table('business_statuses')
        . ' WHERE (entity_type_id = ? OR entity_type_id IS NULL) AND status_key = ? LIMIT 1',
        array((int) $record['entity_type_id'], $statusKey));
    if (!$status) {
        throw new InvalidArgumentException("Status '$statusKey' is not defined for this entity type.");
    }

    $old = $record['status_key'];
    db_update('business_records', array('status_key' => $statusKey, 'updated_at' => now()), 'id = ?', array($recordId));

    business_log('business.record', $recordId, 'status_changed', 'business.audit.status_changed',
        array('old_state' => array('status_key' => $old), 'new_state' => array('status_key' => $statusKey)),
        $recordId, null, null, (int) $record['entity_type_id']);

    business_event('business.record.updated', array(
        'record_id' => $recordId,
        'entity_type_id' => (int) $record['entity_type_id'],
        'changed' => array('status_key' => $statusKey),
        'record' => business_event_record(array_merge($record, array('status_key' => $statusKey))),
    ));
}

/* ==================================================================
 * RECORDS
 * ================================================================== */

/**
 * Normalise a raw submitted value into stored columns for a field type.
 *
 * @param array $field
 * @param mixed $value
 * @return array  keys: value, value_number, value_date, value_ref
 */
function business_normalize_value(array $field, $value)
{
    $type = $field['field_type'];
    $result = array('value' => null, 'value_number' => null, 'value_date' => null, 'value_ref' => null);

    if ($value === null) {
        return $result;
    }

    switch ($type) {
        case 'integer':
        case 'decimal':
        case 'currency':
            $result['value'] = ($value === '' || $value === null) ? null : (string) $value;
            $result['value_number'] = ($value === '' || $value === null) ? null : (float) $value;
            break;

        case 'date':
            $result['value'] = ($value === '') ? null : (string) $value;
            $result['value_date'] = ($value === '') ? null : date('Y-m-d 00:00:00', strtotime((string) $value));
            break;

        case 'datetime':
            $result['value'] = ($value === '') ? null : (string) $value;
            $result['value_date'] = ($value === '') ? null : date('Y-m-d H:i:s', strtotime((string) $value));
            break;

        case 'time':
            $result['value'] = ($value === '') ? null : (string) $value;
            break;

        case 'checkbox':
            $result['value'] = (!empty($value) && $value !== '0' && $value !== 'false') ? '1' : '0';
            break;

        case 'multiselect':
            $items = is_array($value) ? array_values(array_filter($value, 'is_scalar')) : array();
            $result['value'] = json_encode($items, JSON_UNESCAPED_UNICODE);
            break;

        case 'user':
            $result['value'] = (string) (int) $value;
            $result['value_ref'] = (int) $value > 0 ? (int) $value : null;
            break;

        case 'entity':
            $refId = is_array($value) ? (int) ($value['id'] ?? 0) : (int) $value;
            $result['value'] = json_encode(array('id' => $refId, 'type' => isset($value['type']) ? $value['type'] : null), JSON_UNESCAPED_UNICODE);
            $result['value_ref'] = $refId > 0 ? $refId : null;
            break;

        default: // text, textarea, email, phone, url, select, radio, file, image
            $result['value'] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
            break;
    }

    return $result;
}

/**
 * Read a field's stored value in a friendly/typed form.
 *
 * @param array $field
 * @param array $valueRow  business_field_values row
 * @return mixed
 */
function business_decode_value(array $field, $valueRow)
{
    $type = $field['field_type'];
    $raw = isset($valueRow['value']) ? $valueRow['value'] : null;

    switch ($type) {
        case 'integer':
            return $valueRow['value_number'] !== null ? (int) $valueRow['value_number'] : null;
        case 'decimal':
        case 'currency':
            return $valueRow['value_number'] !== null ? (float) $valueRow['value_number'] : null;
        case 'date':
        case 'datetime':
            return $valueRow['value_date'] !== null ? $valueRow['value_date'] : null;
        case 'multiselect':
            $items = $raw !== null && $raw !== '' ? json_decode((string) $raw, true) : array();
            return is_array($items) ? $items : array();
        case 'entity':
            if ($valueRow['value_ref']) {
                return array('id' => (int) $valueRow['value_ref'], 'type' => null);
            }
            return null;
        case 'user':
            return $valueRow['value_ref'] ? (int) $valueRow['value_ref'] : null;
        default:
            return $raw;
    }
}

/**
 * Human display value for a field.
 *
 * @param array $field
 * @param array $valueRow
 * @return string
 */
function business_display_value(array $field, $valueRow)
{
    $type = $field['field_type'];
    $raw = isset($valueRow['value']) ? $valueRow['value'] : null;
    $lang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);

    switch ($type) {
        case 'checkbox':
            return (!empty($raw) && $raw !== '0')
                ? lang('business.display_yes', 'Yes')
                : lang('business.display_no', 'No');
        case 'date':
            $d = $valueRow['value_date'];
            return $d ? e(date('Y-m-d', strtotime($d))) : '';
        case 'datetime':
            return $valueRow['value_date'] ? e($valueRow['value_date']) : '';
        case 'multiselect':
            $items = json_decode((string) $raw, true);
            $labels = array();
            foreach ((array) $items as $it) {
                $labels[] = business_option_label($field, $it, $lang);
            }
            return e(implode(', ', array_filter($labels)));
        case 'select':
        case 'radio':
            return e(business_option_label($field, $raw, $lang));
        case 'user':
            if ($valueRow['value_ref']) {
                $u = db_find('users', (int) $valueRow['value_ref']);
                return $u ? e($u['full_name']) : '';
            }
            return '';
        case 'entity':
            if ($valueRow['value_ref']) {
                $r = db_find('business_records', (int) $valueRow['value_ref']);
                return $r ? e($r['title']) : '';
            }
            return '';
        case 'file':
        case 'image':
            if ($valueRow['value_ref']) {
                $a = db_find('business_attachments', (int) $valueRow['value_ref']);
                return $a ? e($a['original_name']) : '';
            }
            return '';
        default:
            return e((string) $raw);
    }
}

/**
 * Label of an option for select/radio/multiselect.
 *
 * @param array  $field
 * @param string $key
 * @param string $lang
 * @return string
 */
function business_option_label(array $field, $key, $lang = null)
{
    $lang = $lang !== null ? $lang : app_session_get('lang', OPENFRAME_DEFAULT_LANG);
    $options = json_decode((string) ($field['options'] ?? ''), true);
    $en = is_array($options) && isset($options['en']) && is_array($options['en']) ? $options['en'] : array();
    $localized = is_array($options) && isset($options[$lang]) && is_array($options[$lang]) ? $options[$lang] : array();
    if (empty($en)) {
        $en = $localized;
    }

    $idx = array_search($key, $en, true);
    if ($idx === false) {
        // Legacy rows may store the localized label itself.
        $idx = array_search($key, $localized, true);
    }
    if ($idx === false) {
        return (string) $key;
    }
    return isset($localized[$idx]) && (string) $localized[$idx] !== ''
        ? (string) $localized[$idx]
        : (string) ($en[$idx] ?? $key);
}

/**
 * Generate the next reference number for an entity type (atomic counter).
 *
 * @param array $type
 * @return string
 */
function business_next_ref(array $type)
{
    db_exec('UPDATE ' . db_table('business_entity_types') . ' SET last_ref_seq = last_ref_seq + 1 WHERE id = ?',
        array((int) $type['id']));
    $row = db_row('SELECT last_ref_seq FROM ' . db_table('business_entity_types') . ' WHERE id = ?', array((int) $type['id']));
    $seq = $row ? (int) $row['last_ref_seq'] : 1;
    return (string) $type['ref_prefix'] . '-' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
}

/**
 * Create a business record (with custom field values) inside a transaction.
 *
 * @param string|int $typeSlug
 * @param string     $title
 * @param array      $values   field_key => raw value
 * @param array      $opts     assigned_to, status_key, description, workflow (start a workflow after create)
 * @return array  the created record (business_record_get)
 */
function business_record_create($typeSlug, $title, array $values = array(), array $opts = array())
{
    $type = is_numeric($typeSlug)
        ? business_entity_type_get((int) $typeSlug)
        : business_entity_type_by_slug((string) $typeSlug);
    if (!$type) {
        throw new InvalidArgumentException('Entity type not found.');
    }

    $title = trim((string) $title);
    if ($title === '') {
        throw new InvalidArgumentException('Record title is required.');
    }

    $fields = business_entity_fields((int) $type['id']);
    $errors = business_validate_field_values($fields, $values);
    if ($errors) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }
    $statusKey = !empty($opts['status_key'])
        ? preg_replace('/[^a-z0-9_\-]/', '', (string) $opts['status_key'])
        : business_default_status((int) $type['id']);

    $userId = current_user() ? (int) current_user()['id'] : null;

    $recordId = db_transaction(function () use ($type, $title, $values, $fields, $opts, $statusKey, $userId) {
        $ref = business_next_ref($type);
        $recordId = db_insert('business_records', array(
            'entity_type_id'      => (int) $type['id'],
            'ref_number'          => $ref,
            'title'               => $title,
            'description'         => (string) ($opts['description'] ?? ''),
            'status_key'          => $statusKey,
            'created_by'          => $userId,
            'assigned_to'         => !empty($opts['assigned_to']) ? (int) $opts['assigned_to'] : null,
            'created_at'          => now(),
            'updated_at'          => now(),
        ));

        business_save_field_values($recordId, $fields, $values);
        return $recordId;
    });

    $record = business_record_get($recordId);

    business_log('business.record', $recordId, 'created', 'business.audit.record_created',
        array('new_state' => array('ref_number' => $record['ref_number'], 'title' => $record['title'])),
        $recordId, null, null, (int) $type['id']);

    business_event('business.record.created', array(
        'record_id'      => $recordId,
        'entity_type_id' => (int) $type['id'],
        'entity_type'    => $type['slug'],
        'record'         => business_event_record($record),
    ));

    if (!empty($opts['workflow'])) {
        $instanceId = workflow_start(
            (string) $opts['workflow'],
            $type['slug'],
            $recordId,
            !empty($opts['workflow_vars']) ? $opts['workflow_vars'] : array()
        );
        db_update('business_records', array('workflow_instance_id' => $instanceId, 'updated_at' => now()), 'id = ?', array($recordId));
        $record = business_record_get($recordId);
    }

    return $record;
}

/**
 * Validate submitted custom-field values against the field definitions.
 *
 * Central enforcement so API callers get the same guarantees as the module
 * action. Returns a list of human-readable, localized error messages.
 *
 * @param array $fields   business_entity_fields() rows
 * @param array $values   field_key => raw value
 * @param bool  $isUpdate when true, absent keys are treated as untouched
 * @return array
 */
function business_validate_field_values(array $fields, array $values, $isUpdate = false)
{
    $errors = array();

    foreach ($fields as $field) {
        $key = (string) $field['field_key'];
        $has = array_key_exists($key, $values);
        if ($isUpdate && !$has) {
            continue;
        }
        $raw = $has ? $values[$key] : ($field['default_value'] ?? null);
        $type = (string) $field['field_type'];
        $label = of_localized($field, 'label_en', 'label_ar');

        $isEmpty = $raw === null || $raw === '' || (is_array($raw) && count($raw) === 0);
        if (!empty($field['is_required']) && $isEmpty) {
            $errors[] = lang('business.error_required', 'Field "{field}" is required.', array('{field}' => $label));
            continue;
        }
        if ($isEmpty) {
            continue;
        }

        $options = json_decode((string) ($field['options'] ?? ''), true);
        $enOptions = is_array($options) && isset($options['en']) && is_array($options['en']) ? $options['en'] : array();

        switch ($type) {
            case 'integer':
                if (!is_numeric($raw) || (float) $raw != (int) $raw) {
                    $errors[] = lang('business.error_integer', 'Field "{field}" must be a whole number.', array('{field}' => $label));
                    break;
                }
                // fall through to range check
            case 'decimal':
            case 'currency':
                if (!is_numeric($raw)) {
                    $errors[] = lang('business.error_number', 'Field "{field}" must be a number.', array('{field}' => $label));
                    break;
                }
                if ($field['min_value'] !== null && $field['min_value'] !== '' && (float) $raw < (float) $field['min_value']) {
                    $errors[] = lang('business.error_min', 'Field "{field}" must be at least {min}.', array('{field}' => $label, '{min}' => $field['min_value']));
                }
                if ($field['max_value'] !== null && $field['max_value'] !== '' && (float) $raw > (float) $field['max_value']) {
                    $errors[] = lang('business.error_max', 'Field "{field}" must be at most {max}.', array('{field}' => $label, '{max}' => $field['max_value']));
                }
                break;
            case 'email':
                if (!filter_var((string) $raw, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = lang('business.error_email', 'Field "{field}" must be a valid e-mail address.', array('{field}' => $label));
                }
                break;
            case 'url':
                if (!filter_var((string) $raw, FILTER_VALIDATE_URL)) {
                    $errors[] = lang('business.error_url', 'Field "{field}" must be a valid URL.', array('{field}' => $label));
                }
                break;
            case 'date':
            case 'datetime':
            case 'time':
                if (strtotime((string) $raw) === false) {
                    $errors[] = lang('business.error_date', 'Field "{field}" must be a valid date/time.', array('{field}' => $label));
                }
                break;
            case 'select':
            case 'radio':
                if ($enOptions && !in_array((string) $raw, $enOptions, true)) {
                    $errors[] = lang('business.error_option', 'Field "{field}" has an invalid option.', array('{field}' => $label));
                }
                break;
            case 'multiselect':
                if ($enOptions) {
                    foreach ((array) $raw as $item) {
                        if (!in_array((string) $item, $enOptions, true)) {
                            $errors[] = lang('business.error_option', 'Field "{field}" has an invalid option.', array('{field}' => $label));
                            break;
                        }
                    }
                }
                break;
        }
    }

    return $errors;
}

/**
 * Flatten a record + its custom field values for rule/trigger contexts.
 *
 * Custom fields are exposed as record.<field_key> so trigger filters can use
 * the same dot-notation paths as the workflow runtime.
 *
 * @param array $record  business_record_get() result
 * @return array
 */
function business_event_record(array $record)
{
    $out = $record;
    $fields = isset($record['fields']) && is_array($record['fields']) ? $record['fields'] : array();
    unset($out['fields']);
    foreach ($fields as $k => $fv) {
        $out[$k] = isset($fv['value']) ? $fv['value'] : null;
    }
    return $out;
}

/**
 * Persist custom field values for a record.
 *
 * @param int   $recordId
 * @param array $fields
 * @param array $values  field_key => raw value
 * @return void
 */
function business_save_field_values($recordId, array $fields, array $values)
{
    foreach ($fields as $field) {
        $key = $field['field_key'];
        $has = array_key_exists($key, $values);
        $raw = $has ? $values[$key] : ($field['default_value'] ?? '');

        if (!$has && $raw === '') {
            continue; // untouched, leave as-is on update
        }
        if ($raw === '' || $raw === null) {
            // clear
            db_delete('business_field_values', 'record_id = ? AND field_id = ?', array($recordId, (int) $field['id']));
            continue;
        }

        $norm = business_normalize_value($field, $raw);
        $row = db_row('SELECT id FROM ' . db_table('business_field_values')
            . ' WHERE record_id = ? AND field_id = ? LIMIT 1', array($recordId, (int) $field['id']));
        if ($row) {
            db_update('business_field_values', $norm, 'id = ?', array((int) $row['id']));
        } else {
            $norm['record_id'] = $recordId;
            $norm['field_id'] = (int) $field['id'];
            db_insert('business_field_values', $norm);
        }
    }
}

/**
 * Load a record with entity type and resolved custom fields.
 *
 * @param int $id
 * @return array|null  ['...record cols', 'entity_type' => array, 'fields' => key=>typed]
 */
function business_record_get($id)
{
    $record = db_find('business_records', (int) $id);
    if (!$record) {
        return null;
    }
    $type = business_entity_type_get((int) $record['entity_type_id']);
    $fields = business_entity_fields((int) $record['entity_type_id']);

    $valueRows = db_rows('SELECT * FROM ' . db_table('business_field_values') . ' WHERE record_id = ?', array((int) $id));
    $byField = array();
    foreach ($valueRows as $vr) {
        $byField[(int) $vr['field_id']] = $vr;
    }

    $fieldMap = array();
    foreach ($fields as $f) {
        $vr = isset($byField[(int) $f['id']]) ? $byField[(int) $f['id']] : array('value' => null, 'value_number' => null, 'value_date' => null, 'value_ref' => null);
        $fieldMap[$f['field_key']] = array(
            'field'   => $f,
            'value'   => business_decode_value($f, $vr),
            'display' => business_display_value($f, $vr),
        );
    }

    $record['entity_type'] = $type ? $type : array();
    $record['fields'] = $fieldMap;

    return $record;
}

/**
 * Update a business record (title, description, assignee, custom fields).
 *
 * @param int   $id
 * @param array $values  field_key => raw value
 * @param array $opts    title, description, assigned_to
 * @return array  updated record
 */
function business_record_update($id, array $values = array(), array $opts = array())
{
    $record = business_record_get((int) $id);
    if (!$record) {
        throw new InvalidArgumentException('Record not found.');
    }

    $data = array('updated_at' => now());
    if (array_key_exists('title', $opts) && $opts['title'] !== '') {
        $data['title'] = trim((string) $opts['title']);
    }
    if (array_key_exists('description', $opts)) {
        $data['description'] = (string) $opts['description'];
    }
    if (array_key_exists('assigned_to', $opts)) {
        $data['assigned_to'] = !empty($opts['assigned_to']) ? (int) $opts['assigned_to'] : null;
    }
    if ($data !== array('updated_at' => now())) {
        db_update('business_records', $data, 'id = ?', array((int) $id));
    }

    $fields = business_entity_fields((int) $record['entity_type_id']);
    $errors = business_validate_field_values($fields, $values, true);
    if ($errors) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }
    business_save_field_values((int) $id, $fields, $values);

    $updated = business_record_get((int) $id);

    business_log('business.record', (int) $id, 'updated', 'business.audit.record_updated',
        array('old_state' => array('title' => $record['title']), 'new_state' => array('title' => $updated['title'])),
        (int) $id, null, null, (int) $record['entity_type_id']);

    business_event('business.record.updated', array(
        'record_id'      => (int) $id,
        'entity_type_id' => (int) $record['entity_type_id'],
        'record'         => business_event_record($updated),
    ));

    return $updated;
}

/**
 * Soft-delete (archive) a record.
 *
 * @param int $id
 * @return void
 */
function business_record_delete($id)
{
    $record = business_record_get((int) $id);
    if (!$record) {
        return;
    }
    db_update('business_records', array('archived_at' => now(), 'updated_at' => now()), 'id = ?', array((int) $id));
    business_log('business.record', (int) $id, 'deleted', 'business.audit.record_archived',
        array(), (int) $id, null, null, (int) $record['entity_type_id']);
    business_event('business.record.deleted', array('record_id' => (int) $id, 'entity_type_id' => (int) $record['entity_type_id']));
}

/**
 * Search/filter/sort/paginate records of an entity type.
 *
 * @param string|int $typeSlug
 * @param array      $filters  q, status, assigned_to, created_by, field_<key> (equality/LIKE),
 *                             date_from, date_to, include_archived
 * @param int        $page
 * @param int        $perPage
 * @return array  db_paginate result with 'rows' (records with typed field values)
 */
function business_records($typeSlug, array $filters = array(), $page = 1, $perPage = 20)
{
    $type = is_numeric($typeSlug)
        ? business_entity_type_get((int) $typeSlug)
        : business_entity_type_by_slug((string) $typeSlug);
    if (!$type) {
        return array('rows' => array(), 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 0);
    }

    $t = db_table('business_records');
    $where = array('r.entity_type_id = ?');
    $params = array((int) $type['id']);

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(r.title LIKE ? OR r.ref_number LIKE ? OR r.description LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if (!empty($filters['status'])) {
        $where[] = 'r.status_key = ?';
        $params[] = (string) $filters['status'];
    }
    if (!empty($filters['assigned_to'])) {
        $where[] = 'r.assigned_to = ?';
        $params[] = (int) $filters['assigned_to'];
    }
    if (!empty($filters['created_by'])) {
        $where[] = 'r.created_by = ?';
        $params[] = (int) $filters['created_by'];
    }
    if (empty($filters['include_archived'])) {
        $where[] = 'r.archived_at IS NULL';
    }
    if (!empty($filters['date_from'])) {
        $where[] = 'r.created_at >= ?';
        $params[] = date('Y-m-d 00:00:00', strtotime((string) $filters['date_from']));
    }
    if (!empty($filters['date_to'])) {
        $where[] = 'r.created_at <= ?';
        $params[] = date('Y-m-d 23:59:59', strtotime((string) $filters['date_to']));
    }

    // custom-field equality filter: filter_field + filter_value
    if (!empty($filters['filter_field']) && array_key_exists('filter_value', $filters) && $filters['filter_value'] !== '') {
        $fieldRow = db_row('SELECT id FROM ' . db_table('business_entity_fields')
            . ' WHERE entity_type_id = ? AND field_key = ? LIMIT 1', array((int) $type['id'], (string) $filters['filter_field']));
        if ($fieldRow) {
            $where[] = 'EXISTS (SELECT 1 FROM ' . db_table('business_field_values') . ' vf'
                . ' WHERE vf.record_id = r.id AND vf.field_id = ? AND vf.value = ?)';
            $params[] = (int) $fieldRow['id'];
            $params[] = (string) $filters['filter_value'];
        }
    }

    $sortWhitelist = array('created_at', 'updated_at', 'title', 'ref_number', 'id');
    $sort = in_array($filters['sort'] ?? '', $sortWhitelist, true) ? (string) $filters['sort'] : 'created_at';
    $dir = (($filters['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

    $sql = 'SELECT r.* FROM ' . $t . ' r'
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY r.' . db_ident($sort) . ' ' . $dir;

    $pageResult = db_paginate($sql, $params, (int) $page, (int) $perPage);

    $rows = array();
    foreach ($pageResult['rows'] as $row) {
        $rows[] = business_record_get((int) $row['id']);
    }
    $pageResult['rows'] = $rows;

    return $pageResult;
}

/* ==================================================================
 * RELATIONSHIPS
 * ================================================================== */

/**
 * Relationship types (optionally filtered by source entity type).
 *
 * @param int|null $sourceTypeId
 * @return array
 */
function business_relationship_types($sourceTypeId = null)
{
    if ($sourceTypeId !== null) {
        return db_rows('SELECT * FROM ' . db_table('business_relationship_types')
            . ' WHERE source_entity_type_id = ? OR target_entity_type_id = ? ORDER BY name_en',
            array((int) $sourceTypeId, (int) $sourceTypeId));
    }
    return db_rows('SELECT * FROM ' . db_table('business_relationship_types') . ' ORDER BY name_en');
}

/**
 * One relationship type.
 *
 * @param int $id
 * @return array|null
 */
function business_relationship_type_get($id)
{
    return db_find('business_relationship_types', (int) $id);
}

/**
 * Create/update a relationship type.
 *
 * @param array $data
 * @param int   $id
 * @return int
 */
function business_relationship_type_save(array $data, $id = 0)
{
    $id = (int) $id;
    $slug = preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) ($data['slug'] ?? '')));
    if ($slug === '') {
        throw new InvalidArgumentException('Relationship slug is required.');
    }
    $dup = db_row('SELECT id FROM ' . db_table('business_relationship_types') . ' WHERE slug = ? AND id <> ?', array($slug, $id));
    if ($dup) {
        throw new InvalidArgumentException("Relationship slug '$slug' already exists.");
    }

    $values = array(
        'slug'                  => $slug,
        'name_en'               => (string) ($data['name_en'] ?? $slug),
        'name_ar'               => (string) ($data['name_ar'] ?? ''),
        'source_entity_type_id' => (int) ($data['source_entity_type_id'] ?? 0),
        'target_entity_type_id' => (int) ($data['target_entity_type_id'] ?? 0),
        'rel_type'              => in_array($data['rel_type'] ?? '', array('one_to_one', 'one_to_many', 'many_to_many'), true) ? $data['rel_type'] : 'one_to_many',
        'label_en'              => (string) ($data['label_en'] ?? ''),
        'label_ar'              => (string) ($data['label_ar'] ?? ''),
        'reverse_label_en'      => (string) ($data['reverse_label_en'] ?? ''),
        'reverse_label_ar'      => (string) ($data['reverse_label_ar'] ?? ''),
        'updated_at'            => now(),
    );

    if ($id > 0 && business_relationship_type_get($id)) {
        db_update('business_relationship_types', $values, 'id = ?', array($id));
    } else {
        $values['created_at'] = now();
        $id = db_insert('business_relationship_types', $values);
    }

    return (int) $id;
}

/**
 * Delete a relationship type.
 *
 * @param int $id
 * @return void
 */
function business_relationship_type_delete($id)
{
    db_delete('business_relationships', 'relationship_type_id = ?', array((int) $id));
    db_delete('business_relationship_types', 'id = ?', array((int) $id));
}

/**
 * Link two records by relationship slug.
 *
 * @param int    $fromId
 * @param int    $toId
 * @param string $relSlug
 * @return int relationship id
 */
function business_relate($fromId, $toId, $relSlug)
{
    $rel = db_row('SELECT * FROM ' . db_table('business_relationship_types') . ' WHERE slug = ? LIMIT 1', array((string) $relSlug));
    if (!$rel) {
        throw new InvalidArgumentException('Relationship type not found.');
    }
    if (business_relationship_type_get((int) $rel['id'])['rel_type'] === 'one_to_one') {
        $dup = db_row('SELECT id FROM ' . db_table('business_relationships')
            . ' WHERE relationship_type_id = ? AND (source_record_id = ? OR target_record_id = ?) LIMIT 1',
            array((int) $rel['id'], (int) $fromId, (int) $fromId));
        if ($dup) {
            throw new InvalidArgumentException('This record already has a one-to-one relationship of this type.');
        }
    }
    return db_insert('business_relationships', array(
        'relationship_type_id' => (int) $rel['id'],
        'source_record_id'     => (int) $fromId,
        'target_record_id'     => (int) $toId,
        'created_by'           => current_user() ? (int) current_user()['id'] : null,
        'created_at'           => now(),
    ));
}

/**
 * Remove a relationship link.
 *
 * @param int $relationshipId
 * @return void
 */
function business_unrelate($relationshipId)
{
    db_delete('business_relationships', 'id = ?', array((int) $relationshipId));
}

/**
 * Records related to a given record (both directions), with labels.
 *
 * @param int $recordId
 * @return array  each: ['relationship', 'record', 'direction' => in|out, 'label']
 */
function business_related_records($recordId)
{
    $rows = db_rows(
        'SELECT r.*, rt.slug AS rel_slug, rt.name_en AS rel_name_en, rt.name_ar AS rel_name_ar,'
        . ' rt.label_en, rt.label_ar, rt.reverse_label_en, rt.reverse_label_ar,'
        . ' CASE WHEN r.source_record_id = ? THEN \'out\' ELSE \'in\' END AS direction'
        . ' FROM ' . db_table('business_relationships') . ' r'
        . ' JOIN ' . db_table('business_relationship_types') . ' rt ON rt.id = r.relationship_type_id'
        . ' WHERE r.source_record_id = ? OR r.target_record_id = ?'
        . ' ORDER BY r.id DESC',
        array((int) $recordId, (int) $recordId, (int) $recordId)
    );

    $lang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);
    $out = array();
    foreach ($rows as $rel) {
        $otherId = $rel['direction'] === 'out' ? (int) $rel['target_record_id'] : (int) $rel['source_record_id'];
        $label = $rel['direction'] === 'out'
            ? ($lang === 'ar' ? $rel['label_ar'] : $rel['label_en'])
            : ($lang === 'ar' ? $rel['reverse_label_ar'] : $rel['reverse_label_en']);
        $out[] = array(
            'relationship' => $rel,
            'record'       => business_record_get($otherId),
            'direction'    => $rel['direction'],
            'label'        => $label !== '' ? $label : ($lang === 'ar' ? $rel['rel_name_ar'] : $rel['rel_name_en']),
        );
    }
    return $out;
}

/* ==================================================================
 * COMMENTS
 * ================================================================== */

/**
 * Add a comment to a record.
 *
 * @param int    $recordId
 * @param string $body
 * @return int comment id
 */
function business_comment_add($recordId, $body)
{
    $body = trim((string) $body);
    if ($body === '') {
        throw new InvalidArgumentException('Comment cannot be empty.');
    }
    $id = db_insert('business_comments', array(
        'record_id'  => (int) $recordId,
        'user_id'    => current_user() ? (int) current_user()['id'] : null,
        'body'       => $body,
        'created_at' => now(),
    ));
    business_log('business.record', (int) $recordId, 'commented', 'business.audit.record_commented',
        array(), (int) $recordId);
    return (int) $id;
}

/**
 * Comments of a record (oldest first) with author names.
 *
 * @param int $recordId
 * @return array
 */
function business_comment_list($recordId)
{
    $rows = db_rows(
        'SELECT c.*, u.full_name AS user_name FROM ' . db_table('business_comments') . ' c'
        . ' LEFT JOIN ' . db_table('users') . ' u ON u.id = c.user_id'
        . ' WHERE c.record_id = ? ORDER BY c.created_at ASC',
        array((int) $recordId)
    );
    return $rows;
}

/* ==================================================================
 * ATTACHMENTS
 * ================================================================== */

/**
 * Attachments storage directory (created on demand).
 *
 * @return string
 */
function business_uploads_dir()
{
    $dir = OPENFRAME_PATH . '/uploads/business';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
        @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        @file_put_contents($dir . '/index.php', "<?php http_response_code(403); exit;\n");
    }
    return $dir;
}

/**
 * Allowed mime types for uploads.
 *
 * @return array
 */
function business_allowed_mimes()
{
    return array(
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'text/plain', 'text/csv',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip', 'application/x-zip-compressed',
    );
}

/**
 * Store an uploaded file ($_FILES entry) against a record.
 *
 * @param int   $recordId
 * @param array $file  $_FILES['attachment'] style array
 * @return int attachment id
 */
function business_attachment_add($recordId, array $file)
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('No file was uploaded.');
    }
    if (($file['size'] ?? 0) > 10485760) { // 10 MB
        throw new InvalidArgumentException('File exceeds the 10 MB limit.');
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string) finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    if ($mime === '') {
        $mime = (string) ($file['type'] ?? '');
    }
    if (!in_array(strtolower($mime), business_allowed_mimes(), true)) {
        throw new InvalidArgumentException('File type is not allowed.');
    }

    $dir = business_uploads_dir();
    $stored = bin2hex(random_bytes(16)) . '.bin';
    if (!is_uploaded_file($file['tmp_name']) || !move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        // CLI/tests may provide a plain temp path
        if (!rename($file['tmp_name'], $dir . '/' . $stored)) {
            throw new InvalidArgumentException('Could not store the uploaded file.');
        }
    }

    return (int) db_insert('business_attachments', array(
        'record_id'      => (int) $recordId,
        'stored_name'    => $stored,
        'original_name'  => basename((string) $file['name']),
        'mime'           => $mime !== '' ? $mime : 'application/octet-stream',
        'size'           => (int) $file['size'],
        'uploaded_by'    => current_user() ? (int) current_user()['id'] : null,
        'created_at'     => now(),
    ));
}

/**
 * Attachment metadata.
 *
 * @param int $id
 * @return array|null
 */
function business_attachment_meta($id)
{
    return db_find('business_attachments', (int) $id);
}

/**
 * Absolute path on disk + safe download name for an attachment.
 *
 * @param int $id
 * @return array|null ['path', 'name']
 */
function business_attachment_path($id)
{
    $meta = business_attachment_meta((int) $id);
    if (!$meta) {
        return null;
    }
    return array('path' => business_uploads_dir() . '/' . $meta['stored_name'], 'name' => $meta['original_name']);
}

/**
 * Delete an attachment (file + row).
 *
 * @param int $id
 * @return void
 */
function business_attachment_delete($id)
{
    $meta = business_attachment_meta((int) $id);
    if (!$meta) {
        return;
    }
    $p = business_uploads_dir() . '/' . $meta['stored_name'];
    if (is_file($p)) {
        @unlink($p);
    }
    db_delete('business_attachments', 'id = ?', array((int) $id));
}

/* ==================================================================
 * TAGS
 * ================================================================== */

/**
 * All tags.
 *
 * @return array
 */
function business_tags_all()
{
    return db_rows('SELECT * FROM ' . db_table('business_tags') . ' ORDER BY name_en');
}

/**
 * Create a tag (by English name; slug auto-generated).
 *
 * @param string $nameEn
 * @param string $nameAr
 * @return int
 */
function business_tag_add($nameEn, $nameAr = '')
{
    $nameEn = trim((string) $nameEn);
    if ($nameEn === '') {
        throw new InvalidArgumentException('Tag name is required.');
    }
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $nameEn));
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'tag-' . substr(md5($nameEn), 0, 8);
    }
    $existing = db_row('SELECT id FROM ' . db_table('business_tags') . ' WHERE slug = ?', array($slug));
    if ($existing) {
        return (int) $existing['id'];
    }
    return (int) db_insert('business_tags', array(
        'slug'       => $slug,
        'name_en'    => $nameEn,
        'name_ar'    => (string) $nameAr,
        'created_at' => now(),
    ));
}

/**
 * Attach a tag to a record.
 *
 * @param int    $recordId
 * @param string $tagSlug
 * @return void
 */
function business_record_tag($recordId, $tagSlug)
{
    $tag = db_row('SELECT id FROM ' . db_table('business_tags') . ' WHERE slug = ? LIMIT 1', array((string) $tagSlug));
    if (!$tag) {
        throw new InvalidArgumentException('Tag not found.');
    }
    $exists = db_row('SELECT record_id FROM ' . db_table('business_record_tags')
        . ' WHERE record_id = ? AND tag_id = ? LIMIT 1', array((int) $recordId, (int) $tag['id']));
    if (!$exists) {
        db_insert('business_record_tags', array('record_id' => (int) $recordId, 'tag_id' => (int) $tag['id']));
    }
}

/**
 * Remove a tag from a record.
 *
 * @param int $recordId
 * @param int $tagId
 * @return void
 */
function business_record_untag($recordId, $tagId)
{
    db_delete('business_record_tags', 'record_id = ? AND tag_id = ?', array((int) $recordId, (int) $tagId));
}

/**
 * Tags attached to a record.
 *
 * @param int $recordId
 * @return array
 */
function business_record_tags($recordId)
{
    return db_rows(
        'SELECT t.* FROM ' . db_table('business_record_tags') . ' rt'
        . ' JOIN ' . db_table('business_tags') . ' t ON t.id = rt.tag_id'
        . ' WHERE rt.record_id = ? ORDER BY t.name_en',
        array((int) $recordId)
    );
}

/* ==================================================================
 * AUDIT
 * ================================================================== */

/**
 * Write an audit log row (insert-only; never editable through the UI).
 *
 * @param string $subjectType
 * @param int    $subjectId
 * @param string $action
 * @param string $message     lang() key or plain text
 * @param array  $data        may contain old_state / new_state / details
 * @param int|null $recordId
 * @param int|null $instanceId
 * @param int|null $taskId
 * @param int|null $entityTypeId
 * @return int
 */
function business_log($subjectType, $subjectId, $action, $message, array $data = array(), $recordId = null, $instanceId = null, $taskId = null, $entityTypeId = null)
{
    $old = isset($data['old_state']) ? $data['old_state'] : null;
    $new = isset($data['new_state']) ? $data['new_state'] : null;
    unset($data['old_state'], $data['new_state']);

    return (int) db_insert('audit_logs', array(
        'subject_type'   => (string) $subjectType,
        'subject_id'     => $subjectId !== null ? (int) $subjectId : null,
        'entity_type_id' => $entityTypeId !== null ? (int) $entityTypeId : null,
        'record_id'      => $recordId !== null ? (int) $recordId : null,
        'instance_id'    => $instanceId !== null ? (int) $instanceId : null,
        'task_id'        => $taskId !== null ? (int) $taskId : null,
        'user_id'        => current_user() ? (int) current_user()['id'] : null,
        'action'         => (string) $action,
        'message'        => (string) $message,
        'old_state'      => $old !== null ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
        'new_state'      => $new !== null ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
        'details'        => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
        'created_at'     => now(),
    ));
}

/**
 * Audit rows related to a record (activity timeline).
 *
 * @param int $recordId
 * @param int $limit
 * @return array
 */
function business_activity($recordId, $limit = 50)
{
    return db_rows(
        'SELECT a.*, u.full_name AS user_name FROM ' . db_table('audit_logs') . ' a'
        . ' LEFT JOIN ' . db_table('users') . ' u ON u.id = a.user_id'
        . ' WHERE a.record_id = ? ORDER BY a.created_at DESC LIMIT ' . (int) $limit,
        array((int) $recordId)
    );
}

/**
 * Generic audit query (workflow history module).
 *
 * @param array $filters  subject_type, subject_id, record_id, instance_id, task_id, user_id, action, q
 * @param int   $page
 * @param int   $perPage
 * @return array
 */
function business_audit_logs(array $filters = array(), $page = 1, $perPage = 20)
{
    $t = db_table('audit_logs');
    $where = array('1 = 1');
    $params = array();

    foreach (array('subject_type', 'subject_id', 'record_id', 'instance_id', 'task_id', 'user_id', 'action') as $k) {
        if (isset($filters[$k]) && $filters[$k] !== '') {
            $where[] = 'a.' . db_ident($k) . ' = ?';
            $params[] = (int) $filters[$k];
        }
    }
    if (!empty($filters['q'])) {
        $where[] = 'a.message LIKE ?';
        $params[] = '%' . (string) $filters['q'] . '%';
    }

    $sql = 'SELECT a.*, u.full_name AS user_name FROM ' . $t . ' a'
        . ' LEFT JOIN ' . db_table('users') . ' u ON u.id = a.user_id'
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY a.created_at DESC';

    return db_paginate($sql, $params, (int) $page, (int) $perPage);
}
