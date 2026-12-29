<?php
/**
 * OpenFrame HL — Demo Data (Project Management)
 * ----------------------------------------------
 * Seeds the "Project Management" demo on a freshly installed app so new
 * users have a working module + approval workflow to explore right away.
 *
 * Idempotent: guarded by the `demo_data_seeded` setting so it runs once per
 * installation. Called automatically from of_engine_ensure() through
 * of_demo_data_ensure().
 *
 * Demo contents (menu group: "Project Management" / "إدارة المشاريع"):
 *   Module      Project Management  (project_management)
 *   Entities    Project  (project_management_projects)
 *               Task     (project_management_tasks)  — belongs to a project
 *   Projects    prj_name, prj_code, prj_description, prj_status, prj_priority,
 *               prj_start_date, prj_end_date, prj_budget
 *   Tasks       tsk_title, tsk_description, tsk_status, tsk_priority,
 *               tsk_due_date, tsk_project_id (relation → Project)
 *   Forms       create / edit / view for both entities
 *   Lists       All Projects, All Tasks
 *   Relation    Project 1 → many Tasks (foreign key tsk_project_id)
 *   Workflows   Project Approval — Start → Review → Management Approval →
 *                                      Approved / Rejected
 *               Task Approval    — Start → Task Approval →
 *                                      Done / Rejected
 *   Records     3 sample projects + 4 sample tasks
 *
 * The native module itself lives in modules/project_management/ and is
 * generated from this metadata by the Module Builder code generator
 * (CodeGenerator). The step-by-step guide for building the same module and
 * workflow by hand is in docs/DEMO_DATA_PROJECT_MANAGEMENT.md.
 *
 * Requires: config.php, helpers.php, db.php, engine.php (loaded first).
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!defined('OF_DEMO_DATA_VERSION')) {
    define('OF_DEMO_DATA_VERSION', '2.0.0');
}
if (!defined('OF_DEMO_MODULE_SLUG')) {
    define('OF_DEMO_MODULE_SLUG', 'project_management');
}
if (!defined('OF_DEMO_PROJECTS_ENTITY')) {
    define('OF_DEMO_PROJECTS_ENTITY', 'project_management_projects');
}
if (!defined('OF_DEMO_TASKS_ENTITY')) {
    define('OF_DEMO_TASKS_ENTITY', 'project_management_tasks');
}


/* ==================================================================
 * MODULE / ENTITY / FIELD DEFINITIONS
 * ================================================================== */

/**
 * The demo Module Builder module row.
 *
 * @return array
 */
function of_demo_data_module()
{
    return array(
        'slug'           => OF_DEMO_MODULE_SLUG,
        'name_en'        => 'Project Management',
        'name_ar'        => 'إدارة المشاريع',
        'description_en' => 'Plan projects, track their tasks and route project approvals through a workflow.',
        'description_ar' => 'تخطيط المشاريع ومتابعة مهامها وتمرير اعتماداتها عبر سير عمل.',
        'icon'           => 'bi-kanban',
        'version'        => '1.0.0',
        'author'         => 'OpenFrame',
        'enabled'        => 1,
        'group_en'       => 'Project Management',
        'group_ar'       => 'إدارة المشاريع',
        'menu'           => 1,
        'submenu'        => 1,
    );
}

/**
 * The demo entities: Project and Task.
 *
 * @return array<int,array>
 */
function of_demo_data_entities()
{
    return array(
        array(
            'module_slug'    => OF_DEMO_MODULE_SLUG,
            'slug'            => OF_DEMO_PROJECTS_ENTITY,
            'name_en'         => 'Project',
            'name_ar'         => 'مشروع',
            'description_en'  => 'A project with a schedule, budget and approval status.',
            'description_ar'  => 'مشروع بجدول زمني وميزانية وحالة اعتماد.',
            'icon'             => 'bi-kanban',
            'color'            => '#0d6efd',
            'sort_order'     => 1,
            'is_active'       => 1,
        ),
        array(
            'module_slug'    => OF_DEMO_MODULE_SLUG,
            'slug'            => OF_DEMO_TASKS_ENTITY,
            'name_en'         => 'Task',
            'name_ar'         => 'مهمة',
            'description_en'  => 'A task that belongs to a project.',
            'description_ar'  => 'مهمة تابعة لمشروع.',
            'icon'             => 'bi-check2-square',
            'color'            => '#198754',
            'sort_order'     => 2,
            'is_active'       => 1,
        ),
    );
}

/**
 * Build one field definition with the framework defaults.
 *
 * @param string $slug
 * @param string $nameEn
 * @param string $nameAr
 * @param string $type
 * @param string $column
 * @param array  $overrides
 * @return array
 */
function of_demo_data_field($slug, $nameEn, $nameAr, $type, $column, array $overrides = array())
{
    return array_merge(array(
        'slug'              => $slug,
        'name_en'           => $nameEn,
        'name_ar'           => $nameAr,
        'field_type'        => $type,
        'db_column'         => $column,
        'required'          => 0,
        'default_value'     => '',
        'validation'        => '',
        'options_json'      => null,
        'is_visible'        => 1,
        'show_in_form'      => 1,
        'is_searchable'     => 0,
        'is_filterable'     => 0,
        'sort_order'        => 0,
        'help_text_en'      => '',
        'help_text_ar'      => '',
        'placeholder_en'    => '',
        'placeholder_ar'    => '',
        'min_value'         => null,
        'max_value'         => null,
        'decimal_places'    => 2,
        'date_format'       => null,
        'relation_entity'   => null,
        'relation_field'    => null,
        'formula_expression' => null,
        'depends_on'        => null,
        'show_conditions'   => null,
    ), $overrides);
}

/**
 * Fields per entity (keyed by entity slug).
 *
 * Select options use the plain list form (["a","b"]) which the runtime
 * renders as the option value and label.
 *
 * @return array<string,array<int,array>>
 */
function of_demo_data_module_fields()
{
    $fields = array();

    /* ---------------- Project ---------------- */
    $fields[OF_DEMO_PROJECTS_ENTITY] = array(
        of_demo_data_field('name', 'Project Name', 'اسم المشروع', 'text', 'prj_name', array(
            'required'       => 1,
            'is_searchable'  => 1,
            'sort_order'    => 1,
            'help_text_en'   => 'The name shown for the project.',
            'help_text_ar'   => 'الاسم الظاهر للمشروع.',
            'placeholder_en' => 'Enter project name',
            'placeholder_ar' => 'أدخل اسم المشروع',
        )),
        of_demo_data_field('code', 'Project Code', 'رمز المشروع', 'text', 'prj_code', array(
            'is_searchable'  => 1,
            'sort_order'    => 2,
            'help_text_en'   => 'Short reference code, e.g. PRJ-001.',
            'help_text_ar'   => 'رمز مرجعي مختصر، مثل PRJ-001.',
            'placeholder_en' => 'PRJ-001',
            'placeholder_ar' => 'PRJ-001',
        )),
        of_demo_data_field('description', 'Description', 'الوصف', 'textarea', 'prj_description', array(
            'is_searchable'  => 1,
            'sort_order'    => 3,
            'help_text_en'   => 'What the project is about.',
            'help_text_ar'   => 'نبذة عن المشروع.',
            'placeholder_en' => 'Describe the project',
            'placeholder_ar' => 'وصف المشروع',
        )),
        of_demo_data_field('status', 'Status', 'الحالة', 'select', 'prj_status', array(
            'required'       => 1,
            'default_value'  => 'planning',
            'options_json'   => json_encode(array('planning', 'active', 'on_hold', 'completed', 'cancelled')),
            'is_filterable'  => 1,
            'sort_order'    => 4,
            'help_text_en'   => 'Current project status.',
            'help_text_ar'   => 'حالة المشروع الحالية.',
        )),
        of_demo_data_field('priority', 'Priority', 'الأولوية', 'select', 'prj_priority', array(
            'required'       => 1,
            'default_value'  => 'medium',
            'options_json'   => json_encode(array('low', 'medium', 'high')),
            'is_filterable'  => 1,
            'sort_order'    => 5,
            'help_text_en'   => 'Project priority.',
            'help_text_ar'   => 'أولوية المشروع.',
        )),
        of_demo_data_field('start_date', 'Start Date', 'تاريخ البدء', 'date', 'prj_start_date', array(
            'sort_order'    => 6,
            'date_format'   => 'Y-m-d',
            'help_text_en'   => 'Planned start date.',
            'help_text_ar'   => 'تاريخ البدء المخطط.',
        )),
        of_demo_data_field('end_date', 'End Date', 'تاريخ الانتهاء', 'date', 'prj_end_date', array(
            'sort_order'    => 7,
            'date_format'   => 'Y-m-d',
            'help_text_en'   => 'Planned completion date.',
            'help_text_ar'   => 'تاريخ الانتهاء المخطط.',
        )),
        of_demo_data_field('budget', 'Budget', 'الميزانية', 'decimal', 'prj_budget', array(
            'sort_order'    => 8,
            'decimal_places' => 2,
            'help_text_en'   => 'Approved project budget.',
            'help_text_ar'   => 'الميزانية المعتمدة للمشروع.',
        )),
    );

    /* ---------------- Task ---------------- */
    $fields[OF_DEMO_TASKS_ENTITY] = array(
        of_demo_data_field('title', 'Task Title', 'عنوان المهمة', 'text', 'tsk_title', array(
            'required'       => 1,
            'is_searchable'  => 1,
            'sort_order'    => 1,
            'help_text_en'   => 'Short task title.',
            'help_text_ar'   => 'عنوان مختصر للمهمة.',
            'placeholder_en' => 'Enter task title',
            'placeholder_ar' => 'أدخل عنوان المهمة',
        )),
        of_demo_data_field('description', 'Description', 'الوصف', 'textarea', 'tsk_description', array(
            'is_searchable'  => 1,
            'sort_order'    => 2,
            'help_text_en'   => 'Detailed task description.',
            'help_text_ar'   => 'وصف تفصيلي للمهمة.',
            'placeholder_en' => 'Describe the task',
            'placeholder_ar' => 'وصف المهمة',
        )),
        of_demo_data_field('status', 'Status', 'الحالة', 'select', 'tsk_status', array(
            'required'       => 1,
            'default_value'  => 'todo',
            'options_json'   => json_encode(array('todo', 'in_progress', 'done')),
            'is_filterable'  => 1,
            'sort_order'    => 3,
            'help_text_en'   => 'Current task status.',
            'help_text_ar'   => 'حالة المهمة الحالية.',
        )),
        of_demo_data_field('priority', 'Priority', 'الأولوية', 'select', 'tsk_priority', array(
            'required'       => 1,
            'default_value'  => 'medium',
            'options_json'   => json_encode(array('low', 'medium', 'high')),
            'is_filterable'  => 1,
            'sort_order'    => 4,
            'help_text_en'   => 'Task priority.',
            'help_text_ar'   => 'أولوية المهمة.',
        )),
        of_demo_data_field('due_date', 'Due Date', 'تاريخ الاستحقاق', 'date', 'tsk_due_date', array(
            'sort_order'    => 5,
            'date_format'   => 'Y-m-d',
            'help_text_en'   => 'Date the task is due.',
            'help_text_ar'   => 'تاريخ استحقاق المهمة.',
        )),
        of_demo_data_field('project', 'Project', 'المشروع', 'relation', 'tsk_project_id', array(
            'is_filterable'  => 1,
            'sort_order'    => 6,
            'relation_entity' => OF_DEMO_PROJECTS_ENTITY,
            'relation_field'  => 'prj_name',
            'help_text_en'   => 'The project this task belongs to.',
            'help_text_ar'   => 'المشروع الذي تتبعه هذه المهمة.',
        )),
    );

    return $fields;
}

/**
 * Forms per entity: create / edit / view, each listing its field slugs in order.
 *
 * @return array<int,array>
 */
function of_demo_data_forms()
{
    $projectFields = array('name', 'code', 'description', 'status', 'priority', 'start_date', 'end_date', 'budget');
    $taskFields    = array('title', 'description', 'status', 'priority', 'due_date', 'project');

    $forms = array();

    foreach (array('create' => 'Create Project Form', 'edit' => 'Edit Project Form', 'view' => 'View Project Form') as $type => $name) {
        $forms[] = array(
            'entity_slug' => OF_DEMO_PROJECTS_ENTITY,
            'form_type'   => $type,
            'name'        => $name,
            'description' => ucfirst($type) . ' form for a project.',
            'fields'      => $projectFields,
        );
    }

    foreach (array('create' => 'Create Task Form', 'edit' => 'Edit Task Form', 'view' => 'View Task Form') as $type => $name) {
        $forms[] = array(
            'entity_slug' => OF_DEMO_TASKS_ENTITY,
            'form_type'   => $type,
            'name'        => $name,
            'description' => ucfirst($type) . ' form for a task.',
            'fields'      => $taskFields,
        );
    }

    return $forms;
}

/**
 * Lists per entity.
 *
 * @return array<int,array>
 */
function of_demo_data_lists()
{
    return array(
        array(
            'entity_slug'   => OF_DEMO_PROJECTS_ENTITY,
            'name'          => 'All Projects',
            'description'   => 'List of all projects with filtering and sorting.',
            'columns'       => array('name', 'code', 'status', 'priority', 'start_date', 'end_date', 'budget'),
            'default_sort'  => 'created_at DESC',
            'page_size'     => 20,
        ),
        array(
            'entity_slug'   => OF_DEMO_TASKS_ENTITY,
            'name'          => 'All Tasks',
            'description'   => 'List of all project tasks.',
            'columns'       => array('title', 'status', 'priority', 'due_date', 'project'),
            'default_sort'  => 'created_at DESC',
            'page_size'     => 20,
        ),
    );
}

/**
 * Entity relationships.
 *
 * @return array<int,array>
 */
function of_demo_data_relationships()
{
    return array(
        array(
            'source_entity'     => OF_DEMO_PROJECTS_ENTITY,
            'target_entity'     => OF_DEMO_TASKS_ENTITY,
            'relationship_type' => 'one_to_many',
            'foreign_key'       => 'tsk_project_id',
            'junction_table'    => null,
            'delete_behavior'   => 'cascade',
            'update_behavior'   => 'cascade',
        ),
    );
}

/**
 * Workflow documents for the demo entities.
 *
 * The workflow slug follows the Module Builder convention
 * (mb_entity_workflow_slug(): <module>_<entity>_workflow, max 60 chars) so
 * the workflow reads as "defined and published" in the readiness check.
 *
 * @return array<int,array>
 */
function of_demo_data_workflows()
{
    $workflows = array();

    /* ---------------- Project Approval ---------------- */
    $workflows[] = array(
        'entity_slug'   => OF_DEMO_PROJECTS_ENTITY,
        'slug'           => substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower(OF_DEMO_MODULE_SLUG . '_' . OF_DEMO_PROJECTS_ENTITY . '_workflow')), 0, 60),
        'name_en'        => 'Project Approval',
        'name_ar'        => 'اعتماد المشروع',
        'description_en' => 'Review a new project, then approve or reject it.',
        'description_ar' => 'مراجعة المشروع الجديد ثم اعتماده أو رفضه.',
        'event'          => 'business.record.created',
        'definition'     => array(
            'name'        => 'Project Approval',
            'description' => 'Review a new project, then approve or reject it.',
            'trigger'     => 'business.record.created',
            'start_step'  => 'start',
            'steps'       => array(
                'start' => array(
                    'type'         => 'start',
                    'title_en'     => 'Start',
                    'title_ar'     => 'بداية',
                    'transitions' => array(
                        array('to' => 'review', 'on' => 'complete', 'label' => ''),
                    ),
                ),
                'review' => array(
                    'type'      => 'review',
                    'title_en'  => 'Project Review',
                    'title_ar'  => 'مراجعة المشروع',
                    'assignee'  => array('type' => 'user', 'value' => '1', 'fallback' => 'escalate_admin'),
                    'completion' => array('policy' => 'all', 'min_approvals' => 1),
                    'due'       => 24,
                    'transitions' => array(
                        array('to' => 'approval', 'on' => 'approve', 'label' => ''),
                        array('to' => 'rejected', 'on' => 'reject', 'label' => ''),
                    ),
                ),
                'approval' => array(
                    'type'      => 'approval',
                    'title_en'  => 'Management Approval',
                    'title_ar'  => 'اعتماد الإدارة',
                    'assignee'  => array('type' => 'user', 'value' => '1', 'fallback' => 'escalate_admin'),
                    'completion' => array('policy' => 'all', 'min_approvals' => 1),
                    'due'       => 48,
                    'transitions' => array(
                        array('to' => 'approved', 'on' => 'approve', 'label' => ''),
                        array('to' => 'review', 'on' => 'return', 'label' => ''),
                        array('to' => 'rejected', 'on' => 'reject', 'label' => ''),
                    ),
                ),
                'approved' => array(
                    'type'     => 'end',
                    'title_en' => 'Approved',
                    'title_ar' => 'معتمد',
                    'outcome'  => 'completed',
                ),
                'rejected' => array(
                    'type'     => 'end',
                    'title_en' => 'Rejected',
                    'title_ar' => 'مرفوض',
                    'outcome'  => 'rejected',
                ),
            ),
        ),
    );

    /* ---------------- Task Approval ---------------- */
    $workflows[] = array(
        'entity_slug'   => OF_DEMO_TASKS_ENTITY,
        'slug'           => substr(preg_replace('/[^a-z0-9_\-]/', '', strtolower(OF_DEMO_MODULE_SLUG . '_' . OF_DEMO_TASKS_ENTITY . '_workflow')), 0, 60),
        'name_en'        => 'Task Approval',
        'name_ar'        => 'اعتماد المهمة',
        'description_en' => 'Approve or reject a new project task.',
        'description_ar' => 'اعتماد مهمة المشروع الجديدة أو رفضها.',
        'event'          => 'business.record.created',
        'definition'     => array(
            'name'        => 'Task Approval',
            'description' => 'Approve or reject a new project task.',
            'trigger'     => 'business.record.created',
            'start_step'  => 'start',
            'steps'       => array(
                'start' => array(
                    'type'         => 'start',
                    'title_en'     => 'Start',
                    'title_ar'     => 'بداية',
                    'transitions' => array(
                        array('to' => 'approval', 'on' => 'complete', 'label' => ''),
                    ),
                ),
                'approval' => array(
                    'type'      => 'approval',
                    'title_en'  => 'Task Approval',
                    'title_ar'  => 'اعتماد المهمة',
                    'assignee'  => array('type' => 'user', 'value' => '1', 'fallback' => 'escalate_admin'),
                    'completion' => array('policy' => 'all', 'min_approvals' => 1),
                    'due'       => 24,
                    'transitions' => array(
                        array('to' => 'approved', 'on' => 'approve', 'label' => ''),
                        array('to' => 'rejected', 'on' => 'reject', 'label' => ''),
                    ),
                ),
                'approved' => array(
                    'type'     => 'end',
                    'title_en' => 'Approved',
                    'title_ar' => 'معتمد',
                    'outcome'  => 'completed',
                ),
                'rejected' => array(
                    'type'     => 'end',
                    'title_en' => 'Rejected',
                    'title_ar' => 'مرفوض',
                    'outcome'  => 'rejected',
                ),
            ),
        ),
    );

    return $workflows;
}

/**
 * Sample records for the generated module tables.
 *
 * @return array{projects:array<int,array>,tasks:array<int,array>}
 */
function of_demo_data_samples()
{
    $today = strtotime(date('Y-m-d'));

    return array(
        'projects' => array(
            array(
                'prj_name'        => 'Website Redesign',
                'prj_code'        => 'PRJ-001',
                'prj_description' => 'Redesign the company website with a modern responsive layout.',
                'prj_status'      => 'active',
                'prj_priority'    => 'high',
                'prj_start_date'  => date('Y-m-d', $today - 10 * 86400),
                'prj_end_date'    => date('Y-m-d', $today + 20 * 86400),
                'prj_budget'      => 25000.00,
            ),
            array(
                'prj_name'        => 'ERP Implementation',
                'prj_code'        => 'PRJ-002',
                'prj_description' => 'Roll out the ERP system across finance and human resources.',
                'prj_status'      => 'planning',
                'prj_priority'    => 'medium',
                'prj_start_date'  => date('Y-m-d', $today + 5 * 86400),
                'prj_end_date'    => date('Y-m-d', $today + 90 * 86400),
                'prj_budget'      => 120000.00,
            ),
            array(
                'prj_name'        => 'Mobile App Launch',
                'prj_code'        => 'PRJ-003',
                'prj_description' => 'Launch the new mobile application for customers.',
                'prj_status'      => 'planning',
                'prj_priority'    => 'high',
                'prj_start_date'  => date('Y-m-d', $today),
                'prj_end_date'    => date('Y-m-d', $today + 45 * 86400),
                'prj_budget'      => 45000.00,
            ),
        ),
        'tasks' => array(
            array(
                'tsk_title'       => 'Gather requirements',
                'tsk_description' => 'Interview stakeholders and write the requirements document.',
                'tsk_status'      => 'done',
                'tsk_priority'    => 'high',
                'tsk_due_date'    => date('Y-m-d', $today - 5 * 86400),
                'project'         => 0,
            ),
            array(
                'tsk_title'       => 'Design the new home page',
                'tsk_description' => 'Create the wireframes and visual design for the new home page.',
                'tsk_status'      => 'in_progress',
                'tsk_priority'    => 'medium',
                'tsk_due_date'    => date('Y-m-d', $today + 3 * 86400),
                'project'         => 0,
            ),
            array(
                'tsk_title'       => 'Set up the development environment',
                'tsk_description' => 'Install and configure the development environment for the ERP project.',
                'tsk_status'      => 'todo',
                'tsk_priority'    => 'medium',
                'tsk_due_date'    => date('Y-m-d', $today + 10 * 86400),
                'project'         => 1,
            ),
            array(
                'tsk_title'       => 'Prepare the launch plan',
                'tsk_description' => 'Define the launch milestones, owners and communication plan.',
                'tsk_status'      => 'todo',
                'tsk_priority'    => 'high',
                'tsk_due_date'    => date('Y-m-d', $today + 7 * 86400),
                'project'         => 2,
            ),
        ),
    );
}


/* ==================================================================
 * SEEDING
 * ================================================================== */

/**
 * Create/upgrade the generated module tables from modules/project_management/migrations.
 *
 * Runs OUTSIDE the seed transaction: MySQL DDL commits implicitly.
 *
 * @return bool  TRUE when both generated tables exist
 */
function of_demo_data_sync_module_schema()
{
    $migrations = OPENFRAME_PATH . '/modules/' . OF_DEMO_MODULE_SLUG . '/migrations';
    $schemaSync = OPENFRAME_PATH . '/modules/module_builder/runtime/schema_sync.php';

    if (is_dir($migrations) && is_file($schemaSync)) {
        require_once $schemaSync;
        if (function_exists('of_generated_module_sync_schema')) {
            of_generated_module_sync_schema($migrations);
        }
    }

    return db_table_exists(OF_DEMO_PROJECTS_ENTITY) && db_table_exists(OF_DEMO_TASKS_ENTITY);
}

/**
 * Seed the demo module, entities, fields, forms, lists, relationship,
 * workflows and sample records. Wrapped in a transaction.
 *
 * @return bool  TRUE if seeded, FALSE if already seeded or on failure
 */
function of_demo_data_seed()
{
    static $seeding = false;
    if ($seeding) {
        return false; // recursion guard (of_engine_ensure → of_demo_data_ensure → here)
    }
    $seeding = true;

    // Guard: already seeded?
    $already = db_row(
        'SELECT setting_value FROM ' . db_table('settings') . ' WHERE setting_key = ?',
        array('demo_data_seeded')
    );
    if ($already !== null && (string) $already['setting_value'] !== '') {
        $seeding = false;
        return false;
    }

    // Make sure the engine and Module Builder tables exist.
    if (!db_table_exists('module_builder_modules')) {
        of_engine_ensure();
        of_module_builder_schema_ensure();
    }

    // The generated module's tables are created before the transaction
    // (DDL commits implicitly in MySQL).
    $moduleTablesReady = of_demo_data_sync_module_schema();

    $now = now();

    try {
        db_transaction(function () use ($now, $moduleTablesReady) {

            /* ---------- 1. Module ---------- */
            $module = of_demo_data_module();
            $module['created_at'] = $now;
            $module['updated_at'] = $now;
            db_insert('module_builder_modules', $module);

            /* ---------- 2. Entities ---------- */
            $entityIds = array();
            foreach (of_demo_data_entities() as $entity) {
                $entity['created_at'] = $now;
                $entity['updated_at'] = $now;
                $entityIds[$entity['slug']] = (int) db_insert('module_builder_entities', $entity);
            }

            /* ---------- 3. Fields ---------- */
            $fieldIds = array();
            foreach (of_demo_data_module_fields() as $entitySlug => $fields) {
                foreach ($fields as $field) {
                    $field['entity_slug'] = $entitySlug;
                    $field['created_at']  = $now;
                    $field['updated_at']  = $now;
                    $fieldIds[$entitySlug][$field['slug']] = (int) db_insert('module_builder_fields', $field);
                }
            }

            /* ---------- 4. Forms + form fields ---------- */
            foreach (of_demo_data_forms() as $form) {
                $formId = (int) db_insert('module_builder_forms', array(
                    'entity_id'  => $entityIds[$form['entity_slug']],
                    'form_type'  => $form['form_type'],
                    'name'       => $form['name'],
                    'description'=> $form['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                foreach ($form['fields'] as $idx => $fieldSlug) {
                    db_insert('module_builder_form_fields', array(
                        'form_id'    => $formId,
                        'field_slug' => $fieldSlug,
                        'sort_order' => $idx + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                }
            }

            /* ---------- 5. Lists ---------- */
            foreach (of_demo_data_lists() as $list) {
                $entitySlug = $list['entity_slug'];
                $visibleIds = array();
                foreach ($list['columns'] as $fieldSlug) {
                    if (isset($fieldIds[$entitySlug][$fieldSlug])) {
                        $visibleIds[] = $fieldIds[$entitySlug][$fieldSlug];
                    }
                }
                db_insert('module_builder_lists', array(
                    'entity_id'         => $entityIds[$entitySlug],
                    'name'              => $list['name'],
                    'description'       => $list['description'],
                    'column_order'      => json_encode($list['columns']),
                    'visible_column_ids' => json_encode($visibleIds),
                    'default_sort'      => $list['default_sort'],
                    'page_size'         => $list['page_size'],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ));
            }

            /* ---------- 6. Relationships ---------- */
            foreach (of_demo_data_relationships() as $rel) {
                $rel['created_at'] = $now;
                $rel['updated_at'] = $now;
                db_insert('module_builder_relationships', $rel);
            }

            /* ---------- 7. Workflows (through the workflow services) ---------- */
            foreach (of_demo_data_workflows() as $wf) {
                $workflowId = workflow_definition_save($wf['slug'], $wf['name_en'], $wf['name_ar'], array(
                    'description_en' => $wf['description_en'],
                    'description_ar' => $wf['description_ar'],
                    'module'         => OF_DEMO_MODULE_SLUG,
                    'entity_type_id' => $entityIds[$wf['entity_slug']],
                    'enabled'        => 1,
                ));

                workflow_publish($workflowId, $wf['definition']);

                workflow_trigger_save($workflowId, $wf['event'], array(
                    'op'    => 'and',
                    'rules' => array(
                        array('field' => 'module', 'operator' => 'eq', 'value' => OF_DEMO_MODULE_SLUG),
                        array('field' => 'entity', 'operator' => 'eq', 'value' => $wf['entity_slug']),
                    ),
                ));
            }

            /* ---------- 8. Sample records ---------- */
            if ($moduleTablesReady) {
                $samples = of_demo_data_samples();

                $projectIds = array();
                foreach ($samples['projects'] as $project) {
                    $project['created_at'] = $now;
                    $project['updated_at'] = $now;
                    $projectIds[] = (int) db_insert(OF_DEMO_PROJECTS_ENTITY, $project);
                }

                foreach ($samples['tasks'] as $task) {
                    $projectIndex = (int) $task['project'];
                    unset($task['project']);
                    $task['tsk_project_id'] = isset($projectIds[$projectIndex]) ? $projectIds[$projectIndex] : null;
                    $task['created_at'] = $now;
                    $task['updated_at'] = $now;
                    db_insert(OF_DEMO_TASKS_ENTITY, $task);
                }
            }

            /* ---------- 9. Mark the demo as seeded ---------- */
            $existing = db_row('SELECT setting_key FROM ' . db_table('settings') . ' WHERE setting_key = ?', array('demo_data_seeded'));
            if ($existing !== null) {
                db_update('settings', array('setting_value' => OF_DEMO_DATA_VERSION, 'updated_at' => $now), 'setting_key = ?', array('demo_data_seeded'));
            } else {
                db_insert('settings', array('setting_key' => 'demo_data_seeded', 'setting_value' => OF_DEMO_DATA_VERSION, 'updated_at' => $now));
            }

        }); // db_transaction

        $seeding = false;
        return true;

    } catch (Throwable $ex) {
        // Seed failed silently — do not mark as seeded so it can be retried.
        error_log('OpenFrame demo data seed failed: ' . $ex->getMessage());
        $seeding = false;
        return false;
    }
}

/**
 * Ensure demo data is seeded (idempotent, safe to call on every request).
 *
 * @return void
 */
function of_demo_data_ensure()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    // Only seed when the settings table exists (i.e. the database is installed).
    if (!db_table_exists('settings')) {
        return;
    }
    of_demo_data_seed();
}
