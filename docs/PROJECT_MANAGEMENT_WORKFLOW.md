# OpenFrame Project Management Workflow Example

This document provides a **step-by-step guide** to creating a complete Project Management workflow using the OpenFrame Business & Workflow Engine. All APIs and concepts illustrated here are based on the engine implementation live on your WAMP at `D:\wamp64\www\openframe-hl`.

---

## Overview

We will build a complete project management system consisting of:

1. **A business entity type** `projects` — to store project records with fields like client name, budget, start date, status
2. **A workflow definition** `project_lifecycle` — to orchestrate the project lifecycle: planning → approval → execution → review → closure
3. **Starting instances** — creating workflow instances for specific projects
4. **Task management** — users acting on approval/rejection tasks
5. **Cron processing** — engine cron processing for waits, parallel joins, notifications

---

## Step 1: Bootstrap the Engine

In your `index.php` (or any bootstrap file), load the framework and ensure the engine schema:

```php
<?php
define('OPENFRAME', true);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/engine.php';

of_engine_ensure(); // Creates all 22 engine tables if missing
```

**Verification:** Visit `http://127.0.0.1/openframe-hl/` — the engine is ready when no errors appear.

---

## Step 2: Create the Entity Type `projects`

### 2.1 Via SQL (one-time admin task)

```sql
INSERT INTO opf_business_entity_types (slug, name_en, name_ar, description_en, description_ar, ref_prefix, access_mode)
VALUES ('projects', 'Project', 'مشروع', 'Client project tracking', 'تتبع مشاريع العملاء', 'PRJ', 'all');
```

### 2.2 Add Custom Fields (via engine APIs)

We need four custom fields for the project entity:

```php
// client_name (text, required)
business_field_save(7, ['field_key'=>'client_name','label_en'=>'Client Name','label_ar'=>'اسم العميل','field_type'=>'text','is_required'=>1]);

// budget (decimal, required, min 0)
business_field_save(7, ['field_key'=>'budget','label_en'=>'Budget','label_ar'=>'الميزانية','field_type'=>'decimal','is_required'=>1,'min_value'=>0]);

// start_date (date)
business_field_save(7, ['field_key'=>'start_date','label_en'=>'Start Date','label_ar'=>'تاريخ البداية','field_type'=>'date']);

// status (select with options: draft, planning, execution, closed)
business_field_save(7, ['field_key'=>'status','label_en'=>'Status','label_ar'=>'الحالة','field_type'=>'select','options'=>'{"en":["draft","planning","execution","closed"],"ar":["مسودة","تم planning","تنفيذ","مغلقة"]}']);
```

### 2.3 Define Statuses

Define the project statuses using `business_status_save()`:

```php
// draft (default, primary, non-terminal)
business_status_save(7, ['status_key'=>'draft','name_en'=>'Draft','name_ar'=>'مسودة','badge_class'=>'secondary','is_default'=>1,'is_terminal'=>0]);

// planning
business_status_save(7, ['status_key'=>'planning','name_en'=>'Planning','name_ar'=>' planning','badge_class'=>'success','is_default'=>0,'is_terminal'=>0]);

// execution
business_status_save(7, ['status_key'=>'execution','name_en'=>'Execution','name_ar'=>'تنفيذ','badge_class'=>'info','is_default'=>0,'is_terminal'=>0]);

// closed (terminal)
business_status_save(7, ['status_key'=>'closed','name_en'=>'Closed','name_ar'=>'مغلقة','badge_class'=>'danger','is_default'=>0,'is_terminal'=>1]);
```

### 2.4 Verify

```php
// List entity types
$types = business_entity_types(true);
foreach ($types as $tk => $tv) {
    echo $tk . ': ' . $tv['name_en'] . ' / ' . $tv['name_ar'] . PHP_EOL;
}
// Output: 7: Project / مشروع
```

---

## Step 3: Define the Workflow `project_lifecycle`

### 3.1 Workflow Definition JSON

Create the workflow definition as a JSON document. This defines all steps, transitions, conditions, and automations.

```json
{
  "start_step": "start",
  "steps": {
    "start": {
      "type": "start",
      "title_en": "Project Start",
      "title_ar": "بداية المشروع",
      "transitions": [{"to": "planning", "on": "init"}]
    },
    "planning": {
      "type": "user_input",
      "title_en": "Planning",
      "title_ar": "التخطيط",
      "fields": [
        {"key": "client_name", "label_en": "Client Name", "label_ar": "اسم العميل", "required": true},
        {"key": "budget", "label_en": "Budget", "label_ar": "الميزانية", "type": "decimal", "required": true},
        {"key": "start_date", "label_en": "Start Date", "label_ar": "تاريخ البداية", "type": "date", "required": true}
      ],
      "transitions": [{"to": "approval", "on": "submit"}]
    },
    "approval": {
      "type": "approval",
      "title_en": "Manager Approval",
      "title_ar": "موافقة المدير",
      "assignee": {"type": "creator_manager"},
      "completion": {"policy": "all", "min_approvals": 1, "due": 48},
      "transitions": [
        {"to": "execution", "on": "approve"},
        {"to": "rejected", "on": "reject"}
      ]
    },
    "execution": {
      "type": "parallel",
      "title_en": "Execution",
      "title_ar": "تنفيذ",
      "siblings": [
        {"key": "kickoff", "title_en": "Team Kickoff", "title_ar": "انطلاق فريق العمل", "actions": ["assign_tasks"]},
        {"key": "planning", "title_en": "Resource Planning", "title_ar": "تخطيط الموارد", "actions": ["order_resources"]}
      ],
      "join": "any",
      "transitions": [{"to": "review", "on": "any_complete"}]
    },
    "review": {
      "type": "approval",
      "title_en": "Final Review",
      "title_ar": "مراجعة نهائية",
      "assignee": {"type": "project_manager"},
      "completion": {"policy": "all", "min_approvals": 1, "due": 72},
      "transitions": [
        {"to": "closed", "on": "complete"},
        {"to": "returned", "on": "return"}
      ]
    },
    "closed": {
      "type": "end",
      "title_en": "Closed",
      "title_ar": "مغلق",
      "outcome": "completed"
    }
  }
}
```

### 3.2 Save the Workflow Definition

Save this JSON to a file (e.g., `project_lifecycle.json`) and import it via the UI, or create it programmatically:

```php
$definition = json_decode(file_get_contents('project_lifecycle.json'), true);
workflow_save_draft('project_lifecycle', $definition);
```

Or via the UI: `?module=workflows&view=edit&id=project_lifecycle` — use the definition editor to paste the JSON, then click **Validate** and **Save as Draft**.

### 3.3 Publish the Workflow

```php
$definition = json_decode(file_get_contents('project_lifecycle.json'), true);
workflow_publish('project_lifecycle', $definition);
```

This archives any previous version and makes the new version active. All new instances will use this latest published version.

**Verification:** Visit `?module=workflows` — you should see `project_lifecycle` listed with version `1 (published)`.

---

## Step 4: Start a Workflow Instance

### 4.1 Create a Project Record First

Before starting the workflow, create a business record for the project:

```php
$recordId = business_record_create('projects', 'Website Redesign', 
    ['client_name' => 'Acme Corp', 'budget' => 25000.00, 'start_date' => '2025-03-01'],
    ['status_key' => 'draft']);
```

**Output:** `Record created. ID: 15, Ref: PRJ-00015`

### 4.2 Start the Workflow Instance

```php
$instanceId = workflow_start('project_lifecycle', 'projects', $recordId, ['started_by' => 3]);
```

**Parameters:**
- `workflowSlug` — `project_lifecycle`
- `entityType` — `projects` (the entity type id or slug)
- `recordId` — the project record id (15 in this example)
- `startedBy` — optional: id of the user starting the workflow (3 in this example)

**Output:** `$instanceId` is the new row in `opf_workflow_instances`. The instance is now `running`, and the first step `start` is active.

**Verification:** Visit `?module=workflows&view=instance&id=$instanceId` — you should see the instance detail, current step, and task list.

### 4.3 What Happens Internally

When `workflow_start()` runs, the engine:

1. Creates `opf_workflow_instances` row (status `running`, version id pinned to published v1)
2. Creates `opf_workflow_tasks` rows for human tasks (approvals, assignments)
3. Queues notification entries in `notification_queue` for assignees
4. Advances the instance to the first active step

---

## Step 5: Users Act on Tasks

### 5.1 View Pending Tasks

Each user visits `?module=my_tasks` — they see their task inbox with scopes:
- `pending` — tasks assigned to me
- `approval` — tasks awaiting my approval
- `delegated` — tasks I've delegated to others
- `completed` — finished tasks

### 5.2 Example: Approving a Task

Suppose user id=3 has task id=42 awaiting approval:

```php
$result = workflow_approve(42, 'Approved — proceeding to execution.', ['note' => 'client signed off']);
```

**What happens:**
- The task is marked `approved`
- The instance advances to the next step
- If the transition was `approve` from `approval` → `execution`, the instance moves to the `execution` step
- Since `execution` is a `parallel` step with `join: any`, the engine creates two sibling tasks (Team Kickoff + Resource Planning) and marks them `pending`
- Notification emails are dispatched via the email adapter (if configured)
- Cron `wf_process_event_queue()` and `wf_process_waits()` will process any waits or parallel joins

### 5.3 Example: Rejecting a Task

```php
workflow_reject(42, 'Rejected — budget insufficient.', ['note' => 'finance team review']);
```

**Flow:** Transition `reject` → `rejected` end step → instance status becomes `rejected` → audit log written → notifications sent.

### 5.4 Example: Skipping a Step

```php
workflow_skip(42, 'Skipping — task no longer needed.');
```

**Flow:** Step is marked `skipped` → instance advances past this step → any parallel siblings may be cancelled depending on join type.

---

## Step 6: Parallel Join Behavior

The `execution` step in our workflow uses `parallel` with `join: any`. This means:

- **Parallel ANY**: The instance proceeds when **any** sibling task completes
- When one sibling completes, the other is automatically **cancelled**
- The `review` step starts as soon as either Team Kickoff or Resource Planning is done

**Cron involvement:** `wf_process_waits()` monitors waiting steps; `wf_process_event_queue()` processes event-triggered transitions; `wf_check_parallel_join()` verifies if all parallel siblings are done (for `ALL` join type).

---

## Step 7: Wait Step & Cron Processing

### 7.1 Setting a Due Date

In the `approval` step, we set `due: 48` (hours). If the assignee doesn't act within 48 hours:

### 7.2 Cron Processing

Run the engine cron:

```bash
php cron.php
```

**What it processes:**
- **Overdue waits:** If the approval wait is overdue, the instance is suspended; when cron runs again and the wait is still overdue, the task may be auto-rejected or flagged
- **Event queue:** Pending events are processed (max 3 attempts per event)
- **Parallel joins:** Checks if all/any parallel siblings are completed
- **Notification email adapter:** Dispatches any queued email rows

**Output example:**
```
Generated includes/groups.php with 2 group(s).
Engine tasks: {"events_processed":0,"waits_resumed":1,"overdue_notified":0,"notifications_sent":2}
```

### 7.3 Resuming a Wait

If the approval was suspended due to a wait, and the user later acts on the task:

1. User clicks **Approve** after the due date
2. Cron runs `wf_process_waits()` — the wait is resolved, instance resumes
3. The approval proceeds, instance advances to the next step

---

## Step 8: Completion & Audit

### 7.1 Instance Completion

When the workflow reaches the `closed` step (end), the instance status becomes `completed`. All tasks are resolved, audit logs are written, and notifications are sent.

### 7.2 Audit Trail

Every state change writes to:
- `opf_audit_logs` — business record audit events
- `opf_workflow_logs` — workflow instance events (step entries, exits, transitions, comments)
- `opf_notification_queue` — queued notifications (in-app + email)

### 7.3 Viewing the History

```php
// List all audit entries for this instance
$audit = business_audit_logs(['instance_id' => $instanceId], 1, 100);

// List workflow logs
$logs = workflow_logs($instanceId);
```

Visit `?module=workflow_history` to see a unified timeline with filters (subject_type, subject_id, action, q search).

---

## Step 8: Full Example — End-to-End

Here is a complete script you can run from the command line (or add to a custom action):

```php
<?php
define('OPENFRAME', true);
require 'includes/config.php';
require 'includes/helpers.php';
require 'includes/db.php';
require 'includes/engine.php';

of_engine_ensure();

// Step 1: Create project record
$recordId = business_record_create('projects', 'Website Redesign',
    ['client_name' => 'Acme Corp', 'budget' => 25000.00, 'start_date' => '2025-03-01'],
    ['status_key' => 'draft']);
echo "Project record created: ID=$recordId, Ref=PRJ-" . str_pad($recordId, 5, '0', STR_PAD_LEFT) . PHP_EOL;

// Step 2: Start workflow instance
$instanceId = workflow_start('project_lifecycle', 'projects', $recordId, ['started_by' => 1]);
echo "Workflow instance started: ID=$instanceId" . PHP_EOL;

// Step 3: User views their tasks
// (They visit ?module=my_tasks)

// Step 4: User approves task (task id determined by the system)
// workflow_approve($taskId, $comment, $data);

// Step 5: Cron processes engine
// php cron.php

echo "End-to-end setup complete." . PHP_EOL;
```

**Run:** `php setup_pm_workflow.php` (save as any `.php` file in your openframe directory, ensure `OPENFRAME` is defined, then execute with your WAMP PHP CLI).

---

## Summary of APIs Used

| Function | Purpose | Example |
|---|---|---|
| `business_record_create()` | Create a project record | `business_record_create('projects', 'Name', $values, $opts)` |
| `workflow_definition_save()` | Save a draft workflow definition | `workflow_save_draft('slug', $definition)` |
| `workflow_publish()` | Publish a workflow version | `workflow_publish('slug', $definition)` |
| `workflow_start()` | Start a new instance | `workflow_start('slug', 'entity_type', $recordId, $opts)` |
| `workflow_approve()` | Approve a task | `workflow_approve($taskId, $comment, $data)` |
| `workflow_reject()` | Reject a task | `workflow_reject($taskId, $comment, $data)` |
| `workflow_my_tasks()` | List user's tasks | `workflow_my_tasks('pending', 1, 20)` |
| `cron_process_engine()` | Process engine cron | `cron_process_engine()` returns counters |
| `business_record_create()` | Create project with ref number | generates `PRJ-00015` |

---

## Next Steps

- **Customize the workflow** — add more steps, change transition conditions, add automated actions
- **Add email notifications** — register an email adapter via `notify_register_email_adapter()`
- **Build the UI** — the `workflows`, `my_tasks`, and `workflow_history` modules already provide full screens; style/customize as needed
- **Add more entity types** — customers, tasks, issues, etc., using the same entity + workflow pattern
- **Explore the full API** — run `php engine_e2e.php` to see all 64 verified checks, or read `docs/DEVELOPER.md` for the complete function reference

---

## References

- `D:\OpenCode\OpenFrame 2.0\codebase\docs\DEVELOPER.md` — Complete function reference
- `D:\OpenCode\OpenFrame 2.0\codebase\docs\WORKFLOW_ENGINE_PHASE0_ARCHITECTURE.md` — Architecture proposal
- `D:\wamp64\www\openframe-hl\engine_e2e.php` — 64-check regression harness
- `D:\wamp64\www\openframe-hl\includes\*.php` — Engine source files
- Live demo: `http://127.0.0.1/openframe-hl`

---

*This example was generated as part of the OpenFrame Business & Workflow Engine implementation. All APIs are plain PHP, no Composer, no ORM, no build step required. The engine is idempotent and safe for repeated runs.*