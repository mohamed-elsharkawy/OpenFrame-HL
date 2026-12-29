# Phase 0 — Architecture Proposal: Business Management & Workflow Engine

**Project:** OpenFrame
**Repo audited:** `D:\OpenCode\OpenFrame 2.0\codebase` (github.com/mohamed-elsharkawy/openframe)
**Scope:** Phase 0 only — repository audit, architecture, database design, public API design, implementation roadmap.
**Constraint honored:** No existing source file was modified. This document is the only new file.

---

## 1. Repository assessment

### 1.1 What OpenFrame is

OpenFrame is a deliberately tiny, module-driven PHP 8+ framework:

- One front controller (`index.php`), one folder per module, `info.php` (metadata) + `index.php` (view + actions) per module.
- No Composer, no ORM, no templating engine, no Node/npm, no build step. Plain PHP + PDO.
- Bootstrap 5.3 + Bootstrap Icons + jQuery + Select2, all bundled offline in `assets/`.
- Lazy PDO connection (`includes/db.php`), prefix `opf_` via `db_table()`, `utf8mb4_unicode_ci`.
- English/Arabic (`lang/en.php`, `lang/ar.php`, default **ar**), RTL layout, namespaced per-app session (`app_session_*`).
- Auth levels `superadmin` / `admin` / `user`, optional TOTP, CSRF, output escaping (`e()`).
- Module permissions (`opf_module_permissions`: `can_view`/`can_edit` per user per module) plus a CSV `permissions` column on `opf_users`.

### 1.2 Existing code inventory (verified)

| Area | Files / tables | Notes |
|---|---|---|
| Boot | `index.php`, `includes/config.php` | Load order: config → helpers → db → modules → routes → language gates → header → module → footer |
| Helpers | `includes/helpers.php` | `redirect, input, is_post, csrf_*, flash, abort, lang, now, current_user, require_login/level/any_level, encrypt/decrypt_password, otp_*` |
| DB | `includes/db.php` | `db(), db_table(), db_ident(), db_row(s), db_exec, db_column, db_insert/update/delete, db_find, db_exists, db_count, db_transaction, db_paginate, db_next_id, db_table_exists` |
| Modules | `includes/modules.php`, `routes.php` | Folder auto-discovery, DB overrides (`opf_modules`), groups from `includes/groups.php` |
| Layout | `header.php`, `footer.php`, `navbar(-rtl).php`, `sidemenu(-rtl).php` | Select2 initialized globally in footer |
| Cron | `cron.php` | Regenerates `includes/groups.php`; designed to be extended |
| Tables | `opf_users, opf_modules, opf_module_permissions, opf_countries, opf_cities, opf_genders` | Dump header is MySQL 9.1 but README targets MySQL 5.7+ / MariaDB 10.3+ |
| Modules | `home, login, otp, profile, users, appmodules, countries, cities` | `users`/`appmodules` show the canonical CRUD + `actions/<name>.php` dispatch pattern |

### 1.3 What already exists (reuse, don't reinvent)

- CRUD + raw SQL helpers (`db_*`), transactions (`db_transaction`), pagination (`db_paginate`).
- Auth + role gates (`require_login`, `require_any_level`), session helpers, CSRF, `e()`, `flash()`, `redirect()`.
- i18n (`lang()`), bilingual `*_en`/`*_ar` column convention, RTL layout.
- Select2 (searchable single/multi select) already loaded — ideal for entity selectors, multi-select custom fields, assignee pickers.
- `db_table_exists()` + the "ensure columns exist" pattern used inline in `index.php`/`users` — a proven idempotent upgrade mechanism.
- `cron.php` as the place for scheduled processing (overdue tasks, notification queue, event queue).

### 1.4 Gaps that must be filled (verified missing)

- **No organizational hierarchy** in `opf_users` (no `manager_id`, department, position, or group tables). Dynamic approvers need an extensible resolver interface, not an assumed hierarchy.
- **No uploads directory / attachment infrastructure** anywhere.
- **No event bus, no notification queue, no audit trail, no task inbox.**
- **No workflow/business tables or code** (grep confirmed zero matches).
- **PHP CLI not on PATH** in this environment — required later for `php -l` and `php cron.php`; will locate a WAMP/PHP binary during Phase 1.

---

## 2. Proposed architecture

### 2.1 Design decisions

1. **Follow the module mechanism exactly.** Four new modules discovered automatically; screen switching inside a module uses OpenFrame's own query-parameter idiom (`?module=business&view=entities&type=customers`), and writes go through POST `action` files in `modules/<slug>/actions/` — identical to `users`/`appmodules`.
2. **Services live in `includes/` as small, well-documented extensions** (the prompt's "small, well-documented extensions" clause). Modules stay thin; all logic is testable/reusable from other modules and from `cron.php`.
3. **Definition vs. instance separation.** Workflow *definitions* are versioned documents (validated JSON stored as `LONGTEXT`); running *instances* pin their version. This makes versioning, validation, and comparison trivial and keeps the runtime honest.
4. **Consolidate tables.** The prompt's suggested list is treated as logical groups, not a mandate. `workflow_steps/transitions/conditions` fold into the versioned `definition` document; `workflow_instance_variables` fold into the instance row; delegations/reassignments are recorded as typed `workflow_task_actions`; `business_activity_logs` and `business_audit_logs` merge into one `audit_logs` table. Result: 22 tables instead of ~26.
5. **JSON compatibility.** No `JSON` SQL type — payloads are stored as `LONGTEXT` and handled with `json_encode()`/`json_decode()` in PHP. Works identically on MySQL 5.7 and MariaDB 10.3, and avoids MariaDB's JSON-as-LONGTEXT quirk. No CHECK constraints, no window functions, no CTEs in runtime SQL (MySQL 5.7 lacks them); sequence/counter logic runs in PHP.
6. **Custom fields via a metadata/value architecture.** One `business_entity_fields` row per field; values in `business_field_values` with a generic `value` column plus typed helper columns (`value_number`, `value_date`, `value_ref`) for indexed filtering/sorting. No per-field columns, so new field types are added by registry, not DDL.
7. **No arbitrary code execution.** Rules, conditions, and automated actions are declarative data evaluated by whitelist operators / registered handlers. Never `eval()`, never SQL from admin input.
8. **Permissions reuse the existing CSV `permissions` column** on `opf_users` (no schema change) with documented engine keys; `superadmin` bypasses everything. Task-level authorization is enforced by checking `workflow_tasks.assigned_user_id` (and delegation chain), not by hiding buttons.

### 2.2 Proposed directory structure

```text
modules/
    business/                 # Entity types, custom fields, records, relationships, statuses, comments, tags, attachments
        info.php
        index.php             # GET screens via ?view=..., POST via actions/
        actions/              # entity_type_save|delete, field_save|delete|reorder, record_save|delete, relate,
                              # comment_add, attachment_upload, attachment_download, tag_add, set_status, ...
    workflows/                # Workflow designer, definition CRUD, versioning, publishing, instance monitor
        info.php
        index.php
        actions/
    my_tasks/                 # User inbox: assigned, awaiting approval, delegated, reassigned, completed, overdue
        info.php
        index.php
        actions/              # task_approve, task_reject, task_return, task_info, task_delegate,
                              # task_reassign, task_escalate, task_cancel, task_detail (GET)
    workflow_history/         # Audit + execution timeline viewer
        info.php
        index.php

includes/
    engine.php                # Bootstrap: require-once for the engine, constants, lazy idempotent installer
    business.php              # Business services: entity types, fields, records, values, relationships,
                              # attachments, comments, tags, statuses, audit log
    workflow.php              # Definitions: CRUD, versioned documents, validation, publishing, triggers
    workflow_runtime.php      # Instances, steps, tasks, sequential/parallel/conditional routing,
                              # dynamic approvers, approval actions, concurrency guards
    rules.php                 # Declarative rules engine (operators, AND/OR/nesting) — no eval()
    events.php                # workflow_on() / business_event() listeners + durable event queue
    notifications.php         # notification_queue + channel adapters (in-app now, e-mail stub, future SMS)

uploads/
    business/                 # Attachments (guarded: index.php/deny + randomized stored names; served only
                              # through modules/business/actions/attachment_download.php)

lang/
    en.php  /  ar.php         # Add business.*, workflow.*, tasks.*, notify.* key groups (existing files extended)

cron.php                      # Add cron_process_engine(): event queue, notification queue,
                              # overdue/escalation pass, wait/delay steps (existing file extended)

docs/
    WORKFLOW_ENGINE_PHASE0_ARCHITECTURE.md   # this document
    WORKFLOW_ENGINE.md                       # later: developer API + integration guide (Phase 8)
```

**Loading strategy:** engine includes are loaded from the modules with `require_once OPENFRAME_PATH . '/includes/engine.php';` (after `require_framework()`), and from `cron.php` for scheduled work. **No change to `index.php` is required.** `engine.php` runs an idempotent `CREATE TABLE IF NOT EXISTS …` installer on first load (same pattern as the OTP-column migration already in `index.php`).

**Only two existing files need small, non-breaking edits later:** `cron.php` (append engine processing task) and, in Phase 6, `navbar.php`/`navbar-rtl.php` (a notifications bell showing the unread count). Everything else is additive.

---

## 3. Database design (22 tables, all `DB_PREFIX`-prefixed, InnoDB, utf8mb4_unicode_ci)

Conventions: `id` `INT UNSIGNED AUTO_INCREMENT`; `*_at` `DATETIME NULL`; JSON payloads as `LONGTEXT`; `*_en`/`*_ar` columns for every user-visible name; foreign keys `ON DELETE CASCADE` for child data (audit log and task actions are deliberately **not** cascaded — see §5).

### Business group

**`business_entity_types`**
| column | type | notes |
|---|---|---|
| id | PK | |
| slug | varchar(60) | UNIQUE, `[a-z0-9_-]+`, e.g. `customers` |
| name_en, name_ar | varchar(120) | |
| description_en, description_ar | text | |
| icon | varchar(60) | Bootstrap Icons class |
| ref_prefix | varchar(20) | reference-number prefix, e.g. `CUST` |
| last_ref_seq | int | sequence for `ref_prefix-000123` |
| access_mode | enum('all','restricted') | `restricted` → requires `biz.records.<slug>` permission |
| allow_comments, allow_attachments, allow_tags | tinyint(1) | per-entity feature flags |
| is_active | tinyint(1) | |
| created_by, created_at, updated_at | | |

**`business_entity_fields`**
| column | type | notes |
|---|---|---|
| id | PK | |
| entity_type_id | FK → business_entity_types | CASCADE |
| field_key | varchar(60) | UNIQUE(entity_type_id, field_key), `[a-z0-9_]+` |
| label_en, label_ar | varchar(120) | |
| field_type | varchar(30) | registry key: text, textarea, integer, decimal, currency, date, datetime, time, checkbox, radio, select, multiselect, email, phone, url, file, image, user, entity |
| is_required | tinyint(1) | |
| default_value | text | |
| placeholder_en, placeholder_ar | varchar(200) | |
| options | LONGTEXT | JSON `{en:[..], ar:[..]}` for select/radio/multiselect |
| validation | LONGTEXT | JSON rules (min, max, pattern, min_items…) |
| min_value, max_value | decimal(20,4) NULL | |
| display_order | int | |
| is_visible, is_editable, is_searchable | tinyint(1) | |
| conditional_visibility | LONGTEXT | JSON rule (rules.php format) |
| created_at, updated_at | | |

**`business_statuses`** — id PK; `entity_type_id` FK (NULL = shared defaults); `status_key` varchar(40) (`draft`, `active`, …); `name_en`, `name_ar`; `badge_class` varchar(40) (`success`, `warning`, `danger`, `secondary`, `info`); `is_default` tinyint; `is_terminal` tinyint; `sort_order` int; `created_at`, `updated_at`. UNIQUE(entity_type_id, status_key).

**`business_records`** — id PK; `entity_type_id` FK; `ref_number` varchar(40) (UNIQUE(entity_type_id, ref_number)); `title` varchar(200); `description` text; `status_key` varchar(40); `created_by` int; `assigned_to` int NULL; `workflow_instance_id` int NULL (link, no FK to avoid cross-table cycle on delete); `created_at`, `updated_at`, `archived_at` NULL. KEY(entity_type_id, status_key), KEY(entity_type_id, created_at), KEY(assigned_to), KEY(workflow_instance_id).

**`business_field_values`** — id PK; `record_id` FK CASCADE; `field_id` FK CASCADE; `value` LONGTEXT (raw: strings, JSON arrays for multiselect/checkbox/user/entity); `value_number` decimal(20,4) NULL; `value_date` datetime NULL; `value_ref` int NULL (user/entity ids). UNIQUE(record_id, field_id); KEY(field_id), KEY(value_number), KEY(value_date), KEY(value_ref). Typed helpers let the record list filter/sort on custom fields efficiently.

**`business_relationship_types`** — id PK; `slug` UNIQUE; `name_en`, `name_ar`; `source_entity_type_id` FK, `target_entity_type_id` FK; `rel_type` enum('one_to_one','one_to_many','many_to_many'); `label_en`, `label_ar`, `reverse_label_en`, `reverse_label_ar`; `created_at`, `updated_at`.

**`business_relationships`** — id PK; `relationship_type_id` FK CASCADE; `source_record_id` FK CASCADE; `target_record_id` FK CASCADE; `created_by`; `created_at`. KEY(source_record_id), KEY(target_record_id), KEY(relationship_type_id). Many-to-many = one row per direction; one-to-one enforced by a UNIQUE(source_record_id, relationship_type_id).

**`business_attachments`** — id PK; `record_id` FK CASCADE; `stored_name` varchar(80) UNIQUE (random name on disk); `original_name` varchar(200); `mime` varchar(120); `size` int; `uploaded_by`; `created_at`.

**`business_comments`** — id PK; `record_id` FK CASCADE; `user_id`; `body` text; `created_at`. KEY(record_id).

**`business_tags`** — id PK; `slug` UNIQUE; `name_en`, `name_ar`; `created_at`.
**`business_record_tags`** — `record_id` FK CASCADE, `tag_id` FK CASCADE, PK(record_id, tag_id).

### Workflow group

**`workflow_definitions`** — id PK; `slug` varchar(60) UNIQUE; `name_en`, `name_ar`; `description_en`, `description_ar`; `module` varchar(60) NULL (associated module slug); `entity_type_id` FK NULL; `enabled` tinyint; `created_by`; `created_at`, `updated_at`.

**`workflow_versions`** — id PK; `workflow_id` FK CASCADE; `version` int; `status` enum('draft','published','archived'); `definition` LONGTEXT (validated JSON: steps, transitions, conditions, settings, approver rules); `published_by`, `published_at`; `created_at`. UNIQUE(workflow_id, version). **Running instances pin `version_id` here.** Editing a published workflow = create a new version; the old one stays untouched (comparison = diff two `definition` documents).

**`workflow_triggers`** — id PK; `workflow_id` FK CASCADE; `event` varchar(80) (e.g. `business.record.created`); `filters` LONGTEXT (JSON rule, optional); `enabled` tinyint; `created_at`. KEY(event).

**`workflow_instances`** — id PK; `workflow_id` FK; `version_id` FK (pinned); `entity_type_id` int NULL; `record_id` int NULL; `status` enum('running','waiting','completed','rejected','cancelled','failed','suspended'); `variables` LONGTEXT (JSON); `started_by`; `started_at`, `completed_at`; `cancelled_by`, `cancel_reason`. KEY(workflow_id, status), KEY(record_id), KEY(version_id), KEY(status, updated_at) for cron sweeps.

**`workflow_step_executions`** — id PK; `instance_id` FK CASCADE; `step_key` varchar(60); `step_type` varchar(30); `status` enum('pending','active','completed','skipped','failed','waiting'); `entered_at`, `exited_at`; `data` LONGTEXT (JSON: route taken, result, notes). KEY(instance_id), UNIQUE(instance_id, step_key) — one row per step per instance for a clean timeline.

**`workflow_tasks`** — id PK; `instance_id` FK CASCADE; `step_execution_id` int NULL; `task_type` enum('approval','review','assignment','input'); `title_en`, `title_ar`; `description` text; `assignee_type` varchar(20) (user, role, group, dept, position, creator, creator_manager, record_owner, dynamic, everyone); `assignee_value` varchar(120) NULL; `assigned_user_id` int NULL (resolved); `assigned_by`; `status` enum('pending','approved','rejected','returned','completed','cancelled','delegated','expired'); `priority` tinyint; `due_at` datetime NULL; `completed_at`, `completed_by`; `result` varchar(40) NULL; `comment` text; `parent_task_id` int NULL (parallel groups / return-for-correction loops); `created_at`. KEY(assigned_user_id, status), KEY(instance_id), KEY(due_at), KEY(status, due_at) for overdue sweeps.

**`workflow_task_actions`** — id PK; `task_id` FK (no cascade — history is immutable); `user_id`; `action` enum('approve','reject','return','info_request','delegate','reassign','escalate','cancel','skip'); `comment` text; `data` LONGTEXT (JSON: previous assignee, new assignee, escalation target, decision values); `created_at`. KEY(task_id), KEY(user_id). Every action recorded; delegation/reassignment are rows here (no separate delegations table).

**`workflow_events`** (automation/durable event queue) — id PK; `event` varchar(80); `payload` LONGTEXT (JSON); `status` enum('pending','processed','failed'); `attempts` tinyint; `last_error` text; `processed_at`; `created_at`. KEY(status), KEY(event).

**`workflow_logs`** (runtime diagnostics) — id PK; `instance_id` int NULL; `level` enum('debug','info','warning','error'); `message` text; `data` LONGTEXT NULL; `created_at`. KEY(instance_id).

### Infrastructure group

**`audit_logs`** — id PK; `subject_type` varchar(40) (`business.record`, `workflow.instance`, `workflow.task`, `workflow.definition`, `business.entity_type`…); `subject_id` int; `entity_type_id` int NULL; `record_id` int NULL; `instance_id` int NULL; `task_id` int NULL; `user_id`; `action` varchar(40) (`created`, `updated`, `approved`, `rejected`, `started`, …); `message` text (localized key + params convention, or stored per-lang message); `old_state` LONGTEXT NULL; `new_state` LONGTEXT NULL; `details` LONGTEXT NULL; `created_at`. KEY(subject_type, subject_id), KEY(record_id), KEY(instance_id), KEY(task_id), KEY(user_id), KEY(created_at). **No cascade, no update/delete through normal UI.** Powers the record timeline, workflow timeline, and audit screens.

**`notification_queue`** — id PK; `user_id` int NULL; `channel` varchar(20) (`in_app`, `email`); `type` varchar(60) (`task.assigned`, `approval.required`, `record.approved`, …); `title_en`, `title_ar`; `message_en`, `message_ar`; `data` LONGTEXT NULL (JSON, e.g. task/record links); `status` enum('pending','sent','failed'); `read_at`; `sent_at`; `created_at`. KEY(user_id, status), KEY(status).

> **Consolidations vs. the prompt's list:** `workflow_steps`, `workflow_transitions`, `workflow_conditions` → JSON inside `workflow_versions.definition`; `workflow_instance_variables` → `workflow_instances.variables`; `workflow_delegations` → `workflow_task_actions`; `business_activity_logs` + `business_audit_logs` → single `audit_logs`; `workflow_action_types` → PHP action registry (not a table); `business_record_tags` kept as a pure link table.

**Upgrade safety:** the installer uses `CREATE TABLE IF NOT EXISTS` only; it never alters or drops existing tables, so re-running is harmless and existing application data is untouched (consistent with the OTP-column migration pattern already in `index.php`).

---

## 4. Public developer API (OpenFrame-style plain functions)

Services are plain functions, prefixed for discoverability, loaded via `require_once OPENFRAME_PATH.'/includes/engine.php'`.

### Business module

```php
// Entity types
business_entity_types($filters = []);                       // list
business_entity_type_get($id);                              // one
business_entity_type_by_slug($slug);
business_entity_type_save($data, $id = 0);                  // create/update
business_entity_type_delete($id);                           // guarded: refuses when records exist

// Custom fields
business_entity_fields($typeId);                            // ordered fields
business_field_save($typeId, $data, $id = 0);
business_field_delete($id);
business_field_types();                                     // registry of supported types + renderers

// Records
business_record_create($typeSlug, $title, array $values = [], $opts = []);   // returns record (ref_number generated)
business_record_get($id);
business_record_update($id, array $values);
business_record_delete($id);                                // soft-delete (archive)
business_record_field($record, $fieldKey);                  // typed value (int, float, date, array, user)
business_records($typeSlug, $filters = [], $page = 1, $perPage = 20);  // search/filter/sort/paginate via db_paginate
business_set_status($recordId, $statusKey);                 // validates against business_statuses

// Relationships, comments, tags, attachments
business_relate($fromId, $toId, $relTypeSlug);
business_unrelate($relationshipId);
business_related_records($recordId);
business_comment_add($recordId, $body);
business_comment_list($recordId);
business_attachment_add($recordId, array $file);            // validates, stores randomized name in uploads/business/
business_attachment_meta($attachmentId);
business_attachment_path($attachmentId);                    // absolute path for guarded download
business_tag_add($nameEn, $nameAr);  business_record_tag($recordId, $tagSlug);
business_statuses($typeId = null);

// Audit
business_log($subjectType, $subjectId, $action, $message, $data = [], $recordId = null, $instanceId = null, $taskId = null);
business_activity($recordId);                               // timeline rows (audit_logs filtered)
```

### Workflow engine

```php
// Definitions & designer
workflow_definition_save($slug, $nameEn, $nameAr, $opts = []);        // create/update header
workflow_definition_get($idOrSlug);
workflow_save_draft($workflowId, array $definition);                  // validates + stores draft version
workflow_publish($workflowId, $comment = '');                         // validate → new published version
workflow_validate_definition(array $definition);                      // returns error list (refs, dead ends, operators)
workflow_versions($workflowId);  workflow_version_get($versionId);    // history + pinned documents
workflow_definition_diff($v1, $v2);

// Triggers & instances
workflow_start($workflowSlug, $entityType = null, $recordId = null, array $vars = [], $opts = []);
workflow_status($instanceId);                                         // instance status string
workflow_instances($filters = [], $page = 1, $perPage = 20);
workflow_cancel($instanceId, $comment = '');
workflow_resume($instanceId);                                         // suspended → running

// Tasks & approvals (server-enforced authorization)
workflow_my_tasks($scope = 'pending', $page = 1, $perPage = 20);      // assigned / awaiting approval / overdue / completed
workflow_task_get($taskId);
workflow_approve($taskId, $comment = '', array $data = []);           // guards: ownership + duplicate submission
workflow_reject($taskId, $comment = '');
workflow_return($taskId, $comment = '');                              // return for correction
workflow_request_info($taskId, $comment = '');
workflow_delegate($taskId, $toUserId, $comment = '');
workflow_reassign($taskId, $toUserId, $comment = '');
workflow_escalate($taskId, $comment = '');
workflow_skip($taskId, $comment = '');                                // only when step allows
workflow_task_actions($taskId);                                       // audit rows for the task

// Events & rules
workflow_on($event, callable $listener);                              // in-process listener registry
business_event($event, array $context = []);                          // fire listeners + enqueue matching triggers
rules_evaluate($rule, array $context);                                // declarative rules (no eval)
workflow_register_approver_resolver($key, callable $resolver);        // extensible dynamic-approver interface
workflow_resolve_approvers($rule, array $context);                    // returns user-id list (with fallback policy)

// Notifications
notify_user($userId, $type, $titleEn, $titleAr, $messageEn, $messageAr, $data = []);
notify_inbox($userId);  notify_mark_read($notificationId);

// Access
of_user_can($permission);   // superadmin → true; else checks opf_users.permissions CSV (engine keys)
```

Integration example for any module:

```php
require_once OPENFRAME_PATH . '/includes/engine.php';

if (is_post()) {
    csrf_check();
    // ... build $record, then:
    $recordId = business_record_create('leave_requests', $title, $values)['id'];
    $instanceId = workflow_start('leave_request', 'leave_requests', $recordId, [
        'requester_id' => current_user()['id'],
        'request_amount' => (float) $values['amount'],
    ]);
    business_log('business.record', $recordId, 'created', 'biz.msg.record_created');
    flash('success', lang('wf.msg.started', 'Workflow started.'));
    redirect(url('index.php?module=home'));
}
```

### Permission keys (stored in the existing `users.permissions` CSV; documented; `superadmin` bypasses)

| Key | Grants |
|---|---|
| `workflow.manage` | view/create/edit/publish/archive workflow definitions (default: admin+) |
| `workflow.instances.view` | view any instance + audit |
| `workflow.start` | start workflows from module code |
| `workflow.approve` | act on tasks beyond own assignment (explicit grant) |
| `business.entities.manage` | entity types, fields, statuses, relationships (default: admin+) |
| `business.records.manage` | edit/delete any record, manage attachments |
| `business.records.create` | create records of any/allowed entity |
| `biz.records.<entity_slug>` | create/view restricted-entity records |
| `business.audit.view` | view audit screens |

**Task authorization rule (enforced server-side, cannot be bypassed via UI):** `workflow_approve()/reject()/…` re-load the task inside a transaction, verify `assigned_user_id === current_user()->id` **or** `workflow.approve` permission **or** an active delegation to the current user, and verify the task is still `pending`. Then it performs a conditional `UPDATE … WHERE id = ? AND status = 'pending'` and treats `rowCount === 0` as a duplicate/concurrent submission — the atomic guard against double approval.

---

## 5. Security model

1. Every state-changing request: `is_post()` + `csrf_check()` (existing helpers).
2. All SQL through prepared statements / `db_*` helpers; identifiers through `db_ident()` only.
3. All output through `e()`.
4. All protected operations re-verified server-side (`require_login`, `require_any_level`, `of_user_can`, ownership/task checks). UI hiding is cosmetic only.
5. **IDOR prevention:** record/attachment/task lookups always scope by current-user ownership or explicit permission; attachment downloads go through a controller that checks `business_records.created_by`, `assigned_to`, or `business.records.manage`.
6. **No arbitrary PHP/SQL from admins:** rules, conditions, and automated actions are declarative JSON evaluated by whitelisted operators and registered callbacks. Automated actions execute only registered handler names (`update_status`, `set_field`, `create_task`, `notify`, `start_workflow`, `api_call` via adapter) — never inline code.
7. Attachments stored under `uploads/business/` with randomized names and a deny-access guard; served only via the download action (checks auth + permission + record ownership).
8. Audit log rows are insert-only: no update/delete paths exist in the application.
9. CSRF + session helpers reused; no new session surface beyond the existing namespaced helpers.

---

## 6. Compatibility issues and constraints (verified in code)

1. **`input()` returns a trimmed string and ignores arrays.** Multi-select custom fields, tags, and parallel-assignee pickers must read `$_POST['name']` directly (pattern already used by `modules/users` for `permissions[]`).
2. **`db_paginate()` wraps the query in a COUNT subquery** and appends `LIMIT` — runtime search SQL must not itself contain `LIMIT`/`OFFSET`, and must be subquery-safe.
3. **MySQL 5.7 has no CTEs/window functions; MariaDB 10.3 is inconsistent** — avoid them in runtime SQL; do sequencing/ranking in PHP or with simple `ORDER BY … LIMIT`.
4. **No `manager_id`/department on users.** Dynamic approvers rely on the resolver registry; default resolvers cover *record creator, record assignee, record owner, specific user, role/position by value, group*, plus a documented hook for an application's own hierarchy. Missing approver ⇒ configurable fallback (escalate to admin, auto-approve, pause instance) — never a silent skip.
5. **`require_framework()` redirects anything under `modules/`** — action files and attachment download handlers must call it (as `users/actions/*` do) and the download endpoint must be `POST`-or-`GET` with its own authorization.
6. **`e()` + output buffering** — modules must redirect before printing; keep the POST/Redirect/Get pattern.
7. **Default language is Arabic** — every new key must exist in both `lang/en.php` and `lang/ar.php`; RTL verified per screen (Bootstrap RTL build + existing `rtl.css`).
8. **Select2 is globally loaded** (jQuery + Select2 in `footer.php`) — reuse for entity/user pickers; the workflow designer must use lightweight vanilla JS + Bootstrap (no framework), per the prompt.
9. **`schema.sql` is a full dump** — fresh-install DDL for the engine will be appended there *and* kept as the single source of truth in the PHP installer, so live upgrades are PHP-driven and never destructive.
10. **PHP CLI not on PATH** in this environment — Phase 1 will locate the WAMP/PHP binary for `php -l` and `cron.php` runs.

---

## 7. Implementation roadmap

### Phase 1 — Core infrastructure (files: new `includes/engine.php`, `events.php`, `notifications.php`, `rules.php`; append DDL to `schema.sql`; extend `cron.php` with `cron_process_engine()`)
- `engine.php`: constants, lazy installer (`CREATE TABLE IF NOT EXISTS`), `of_user_can()`, audit helper, event registry.
- `events.php`: `workflow_on()`/`business_event()` + durable `workflow_events` queue.
- `notifications.php`: queue + in-app adapter + e-mail adapter stub (extensible registry; nothing mandatory).
- `rules.php`: operator whitelist (`eq, ne, gt, lt, gte, lte, contains, ncontains, starts, ends, empty, nempty, in, nin, between, date_*`), AND/OR/nesting, validation of rules before save.
- Validation: `php -l` on all new files, schema idempotency re-run, boot smoke test on existing modules.

### Phase 2 — Business module (files: `includes/business.php`, `modules/business/*`, lang keys `business.*`)
- Entity type CRUD + custom-field designer (all 19 field types), records + typed value storage/filtering, statuses, relationships, attachments (guarded upload/download), comments, tags, activity timeline.
- Reference-number generation from `ref_prefix` + `last_ref_seq`.

### Phase 3 — Workflow definition engine (files: `includes/workflow.php`, `modules/workflows/*`, lang keys `workflow.*`)
- Definition CRUD, structured workflow builder (start/end/approval/review/assignment/notification/action/branch/parallel/wait/input/webhook step types), transitions + conditions, `workflow_validate_definition()` (unreachable steps, invalid refs, dead ends, bad operators), publish → version, version history/comparison, triggers.

### Phase 4 — Workflow execution engine (files: `includes/workflow_runtime.php`, lang keys `wf.*`)
- `workflow_start`, instance lifecycle (running/waiting/completed/rejected/cancelled/failed/suspended), sequential + parallel approvals (all/any/min/threshold policies), conditional routing, dynamic approvers + resolvers + fallback, step executions, tasks, transaction + conditional-update concurrency guards, execution timeline, `business_event` hooks (`workflow.started`, `workflow.step.completed`, `workflow.approved/rejected/completed`).

### Phase 5 — Task management (files: `modules/my_tasks/*`, lang keys `tasks.*`)
- Inbox (assigned / awaiting approval / delegated to me / reassigned by me / completed / overdue), task detail + all approval actions with server-side authorization, reassignment/delegation, due dates.

### Phase 6 — Notifications & automation (files: `notifications.php` completion, `cron.php` processing, navbar bell in `navbar.php`/`navbar-rtl.php`, lang keys `notify.*`)
- Notification bell + unread count, e-mail adapter optional, event-driven notifications for all listed events, overdue/escalation cron sweep, event queue processing, automated actions via registered handlers.

### Phase 7 — Administration & UX (files: `modules/workflow_history/*`, workflow monitor in `modules/workflows/*`, audit screens, RTL pass)
- Instance monitoring, execution timeline, audit screens, workflow designer UX polish, Arabic/English parity + RTL verification.

### Phase 8 — Testing & documentation (files: `tests/engine_tests.php` CLI harness, README.md, docs/DEVELOPER.md, new docs/WORKFLOW_ENGINE.md)
- All 26 mandatory test scenarios (duplicate/concurrent approval, version pinning while running, rollback, RTL/LTR, existing-module regression).
- Developer API reference + integration examples; README/DEVELOPER updates.

**Quality gates after every phase:** `php -l` syntax check → idempotent installer re-run → targeted functional test → regression pass on the 8 existing modules → documentation update → summary of completed work + remaining items.

---

## 8. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Scope creep vs. OpenFrame's "lightweight" philosophy | Services are small plain-PHP files; no DI, no classes required; modules stay thin; consolidation keeps it to 22 tables / 7 include files |
| Concurrent/duplicate approvals | Conditional `UPDATE … WHERE status='pending'` inside `db_transaction`; `rowCount` guard; instance state transitions re-checked |
| Version drift on schema | PHP installer is the source of truth; `schema.sql` receives identical DDL for fresh installs; installer is append-only (`IF NOT EXISTS`) |
| Dynamic approver edge cases | Resolver registry + explicit fallback policy; never silently skip |
| Language parity gaps | Dual-language keys reviewed each phase; RTL pass in Phase 7 |
| MySQL 5.7 vs MariaDB syntax | No window functions/CTEs/CHECK; JSON as `LONGTEXT`; sequence logic in PHP |
| Attachments exposure | Randomized stored names + deny guard + authorized download action only |
| Automation escapes (arbitrary code) | Declarative actions, whitelist operators, registered-handler-only automated actions |
