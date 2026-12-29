<?php
/**
 * Module Builder - Module activation (workflow) readiness
 *
 * A module cannot be fully activated (published) unless every active
 * entity has a defined AND published workflow describing its required
 * procedures / approvals - a Dynamics-style process-first rule.
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Workflow slug used by the Module Builder designer for an entity.
 */
function mb_entity_workflow_slug($moduleSlug, $entitySlug)
{
    return substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower($moduleSlug . '_' . $entitySlug . '_workflow')), 0, 60);
}

/**
 * Readiness of one entity: is a workflow defined and is it published?
 *
 * @param string $moduleSlug
 * @param string $entitySlug
 * @return array{defined:bool, published:bool, workflow_id:int}
 */
function mb_entity_workflow_status($moduleSlug, $entitySlug)
{
    $slug = mb_entity_workflow_slug($moduleSlug, $entitySlug);

    $workflow = db_row('SELECT * FROM ' . db_table('workflow_definitions') . ' WHERE slug = ? LIMIT 1', array($slug));
    if (!$workflow) {
        return array('defined' => false, 'published' => false, 'workflow_id' => 0);
    }

    $published = db_row(
        'SELECT id FROM ' . db_table('workflow_versions') . ' WHERE workflow_id = ? AND status = ? LIMIT 1',
        array((int) $workflow['id'], 'published')
    );

    return array(
        'defined'     => true,
        'published'   => $published !== null,
        'workflow_id' => (int) $workflow['id'],
    );
}

/**
 * Readiness of a whole module: entities missing a defined/published workflow.
 *
 * @param string $moduleSlug
 * @return array{ready:bool, missing:array<int,array{slug:string,name_en:string,name_ar:string,defined:bool,published:bool}>}
 */
function mb_module_workflow_readiness($moduleSlug)
{
    $entities = db_find_all('module_builder_entities', array('module_slug' => $moduleSlug));
    $missing = array();

    foreach ($entities as $entity) {
        if (empty($entity['is_active'])) {
            continue;
        }
        $status = mb_entity_workflow_status($moduleSlug, $entity['slug']);
        if (!$status['defined'] || !$status['published']) {
            $missing[] = array(
                'slug'      => $entity['slug'],
                'name_en'   => $entity['name_en'],
                'name_ar'   => $entity['name_ar'],
                'defined'   => $status['defined'],
                'published' => $status['published'],
            );
        }
    }

    return array('ready' => empty($missing), 'missing' => $missing);
}
