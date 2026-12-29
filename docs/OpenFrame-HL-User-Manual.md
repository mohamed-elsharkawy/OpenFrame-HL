# OpenFrame HL — User Manual

**OpenFrame HL (High Level)** is the full-featured edition of OpenFrame: a module-driven PHP
application framework for building complete business applications, with a visual Module
Builder, a Business Engine, a Workflow engine and a permission-profile system. This manual
walks through every screen you need, with extra depth on the two most powerful tools:

- **Module Builder** — design data entities, fields, forms, lists, relationships and workflows,
  then generate or publish a working module.
- **Workflow** — approve, review, assign and automate records with human tasks and triggers.

> Every screen is available in **English (LTR)** and **Arabic (RTL)**. Use the globe menu in
> the top-right corner to switch language at any time.

---

## Table of contents

1. [Getting started](#1-getting-started)
2. [Navigating the interface](#2-navigating-the-interface)
3. [Users, roles, permission profiles and departments](#3-users-roles-permission-profiles-and-departments)
4. [Module Builder](#4-module-builder)
5. [Workflow Builder (inside Module Builder)](#5-workflow-builder-inside-module-builder)
6. [Workflow engine (Workflows, My Tasks, History)](#6-workflow-engine-workflows-my-tasks-history)
7. [Complete examples](#7-complete-examples)
8. [Appendix A — Field types](#appendix-a--field-types)
9. [Appendix B — Workflow step types](#appendix-b--workflow-step-types)
10. [Appendix C — Permission keys](#appendix-c--permission-keys)
11. [Troubleshooting & FAQ](#troubleshooting--faq)
12. [Glossary](#glossary)

---

## 1. Getting started

### 1.1 Signing in

> **Fresh installation?** Open `installer/` in the app folder first
> (e.g. `http://localhost/openframe-hl/installer/`) and follow the setup wizard -
> it configures the database and creates your administrator account. See
> `INSTALL.md` for details.

1. Open the application URL (for example `http://127.0.0.1/openframe-hl/`).
2. You are redirected to the **Login** page.
3. Enter your **username** and **password**.
4. If your account has TOTP enabled (you can turn it on or off in your Profile), you are asked for the
   **6-digit code** from your authenticator app.
5. After login you land on the **Home** page.

### 1.2 Choosing your language

- Click the **globe icon** in the top-right corner.
- Pick **English** or **العربية**. Arabic switches the whole layout to **right-to-left (RTL)**,
  including menus, tables and forms.

### 1.3 The three account levels

| Level | What it means |
|-------|----------------|
| `superadmin` | Full access to everything, no restrictions. |
| `admin` | Manages modules, workflows, business entities, permissions, users and the Module Builder. |
| `user` | Day-to-day use: sees the modules granted to them and works on their tasks. |

---

## 2. Navigating the interface

Every page is wrapped in the same layout:

- **Top navbar** (fixed) — module links grouped into dropdowns, language menu, user menu.
- **Side menu** (toggle with the ☰ button) — the same modules as a collapsible tree.
- **Main content** — the current module's screen.
- **Footer** (fixed) — application name and version, About dialog.

### 2.1 Menu groups

Modules are grouped; groups come from each module's `info.php`:

| Group | Typical modules |
|-------|-----------------|
| **System Configuration** | Profile, Users, Countries, Cities, App Modules, Permissions, Departments |
| **Business** | My Tasks, Business, Workflows, Workflow History |
| **Development** | Module Builder, plus every module you generate and publish |
| **Project Management** | Project Management (bundled demo module — see §4.12) |

> A module only appears in the menus when it is **enabled**. Modules you build in the
> Module Builder appear after you **Publish** them (see §4.11).

### 2.2 Common controls

- **Breadcrumbs** at the top of Module Builder screens show where you are
  (Modules → Entities → Fields → …).
- **Action buttons** are grouped at the top-right of each screen.
- **Tables** have an Actions column at the end with icon buttons (pencil = edit,
  trash = delete, eye = view).
- **Badges** show status: green = enabled/active, grey = disabled/inactive.

---

## 3. Users, roles, permission profiles and departments

Access is decided in layers. From strongest to most specific:

1. **Account level** (`superadmin` / `admin` / `user`) — see §1.3.
2. **Permission profile** (module `Permissions`) — a bundle of permissions applied to users
   **or entire departments**.
3. **Per-user module permission** (App Modules screen) — an explicit allow/deny for one module.

### 3.1 Permission profiles

Open **System Configuration → Permissions**.

The list shows every profile with its slug, how many modules and permissions it grants, how
many assignees use it, and whether it is active.

**Create a profile:**

1. Click **New profile**.
2. Fill in:
   - **Name (English)** *(required)*, **Name (Arabic)**.
   - **Slug** *(optional)* — URL-ish identifier; auto-derived from the English name.
   - **Description (English/Arabic)**.
   - **Active** switch.
3. In **Module access**, tick **View** and/or **Edit** for each scanned module.
   Use the **Select all / Unselect all** buttons, or the header checkboxes to toggle a whole
   column (all View or all Edit at once).
4. In **Permissions**, tick the fine-grained permission keys discovered from the code
   (e.g. `workflow.manage`, `module_builder.access`). Add any custom key under
   **Additional permissions**, one per line.
5. In the right column, assign the profile:
   - **Assign to users** — Ctrl/Cmd-click to select several users.
   - **Assign to departments** — every member of the department inherits the profile.
6. Click **Save**.

> A profile can both grant and restrict: if a module is listed in the profile with
> *View* unticked, the user will not see that module, even though it is enabled.

### 3.2 Departments

Open **System Configuration → Departments** (system module).

Each department row shows its **3-letter code**, name, **parent** department, member count
and status.

**Create a department:**

1. Click **New department**.
2. **Name (English)** *(required)* and **Name (Arabic)**.
3. **Code** — 3 letters derived from the English name (`Finance` → `FIN`,
   `Project Management` → `PMR`). It auto-fills as you type the name; press the
   ↻ button to re-derive, or type your own code. Duplicate auto-derived codes are
   automatically resolved to the next free one.
4. **Parent department** *(optional)* — a searchable Select2 list of all departments.
   Leave it empty for a top-level department. You can never select the department itself
   or one of its children (cycle protection).
5. **Active** switch.
6. **Members** *(right column)* — a searchable multi-select of users.
7. Click **Save**.

Departments form a tree: a department with children cannot be deleted until the children are
moved or removed.

---

## 4. Module Builder

Open **Development → Module Builder**.

The Module Builder lets you design an entire module visually:

```
Module ──► Entities ──► Fields
                 │         └──► Forms   (how fields are arranged when creating/editing)
                 │         └──► Lists   (table columns, order, sort, page size)
                 └──► Relationships (entity ↔ entity)
                 └──► Workflow      (approval / automation rules)
                 └──► Generate / Publish
```

### 4.1 The module list screen

Each row is a module with its **name, slug, version, group and status badge**, and these
buttons:

| Button | Icon | What it does |
|--------|------|--------------|
| Manage entities | ▣ boxes | Open the entity list of the module |
| Manage relationships | ⧉ diagram | Open the relationship designer |
| Edit | ✏ pencil | Change the module header data |
| Preview | 👁 eye | Preview the module's screens in EN/AR |
| Generate code | ⤓ download | Open the generation screen (runtime or native PHP) |
| Publish | 🚀 rocket | Write the module to the `modules/` folder, enable it and show it in the menus |
| Delete | 🗑 trash | Delete the module (only when it has no entities) |

### 4.2 Create a module

1. Click **Create Module** (top-right).
2. Fill in the form:

| Field | Required | Meaning |
|-------|----------|---------|
| **Slug** | ✅ | Unique machine name: lowercase letters, digits, `_` and `-`. Used as the module folder name and in URLs. |
| **Name (English)** | ✅ | Menu and page title in English. |
| **Name (Arabic)** | | Menu and page title in Arabic. |
| **Description (English/Arabic)** | | Shown in the module list and the About panel. |
| **Icon** | | Bootstrap Icons class, e.g. `bi-box`, `bi-shop`, `bi-kanban`. |
| **Version** | | Free text, e.g. `1.0.0`. |
| **Author** | | Shown in generated `info.php`. |
| **Enabled** | | If off, the published module stays hidden from the menu. |
| **Group (English/Arabic)** | | The menu group (e.g. `Development`). New groups are added automatically to the menu. |
| **Show in Menu** | | Put the module in the top navbar. |
| **Has Submenu** | | Put the module in the side menu tree. |

3. Click **Save**. You are taken to the module's **Entities** screen.

### 4.3 Create an entity

An entity is one thing your module stores (e.g. *Product*, *Invoice*, *Project*) and becomes
one database table.

1. From the Entities screen, click **New Entity**.
2. Fill in:

| Field | Required | Meaning |
|-------|----------|---------|
| **Slug** | ✅ | Lowercase letters, digits and `_`. Becomes the table name and URL parameter (`entity=<slug>`). Cannot be changed lightly because fields/forms refer to it. |
| **Name (English)** | ✅ | Singular name shown in menus and pages. |
| **Name (Arabic)** | | Arabic name. |
| **Description (English/Arabic)** | | Optional text shown in lists. |
| **Icon** | | Bootstrap Icons class for the entity card. |
| **Color** | | Accent color used on the card border. |
| **Sort order** | | Position among the module's entities. |
| **Active** | | Disabled entities are hidden from the dashboard. |

3. Click **Save**. You are taken to the entity's **Fields** screen.

### 4.4 Add fields

A field is one column of the entity table plus its UI metadata.

1. From the Fields screen, click **New Field**.
2. Fill in the form. Fields marked with a red `*` are required.

**Main properties**

| Field | Meaning |
|-------|---------|
| **Slug** * | Unique field identifier inside the entity (letters, digits, `_`). |
| **Name (English/Arabic)** | Labels shown in forms, lists and views. |
| **Field type** * | What the field stores and how it is rendered. See §4.5. |
| **Database column** * | The actual column name in the table. Usually the same as the slug. |
| **Required** | The form and validation enforce a value. |
| **Default value** | Pre-filled value for new records. |
| **Validation rules** | Optional constraint, e.g. regex or max length. |
| **Options (JSON)** | For select/radio/checkbox types: `[{"value":"a","label":"A"}, ...]` or a plain list `["a","b"]`. |
| **Visible in lists** | Show the field as a list column. |
| **Show in forms** | Include the field in create/edit forms. Formula, Auto Increment and computed fields are hidden by default (tick to show them). |
| **Searchable** | Include it in the list's search/filter behaviour. |
| **Filterable** | Offer it as a list filter. |
| **Sort order** | Field order in forms and lists. |

**Display and behavior**

| Field | Meaning |
|-------|---------|
| **Help text (English/Arabic)** | Small hint below the input. |
| **Placeholder (English/Arabic)** | Grey hint inside empty inputs. |
| **Min / Max value** | Numeric bounds for number fields. |
| **Decimal places** | For decimal/currency fields. |
| **Date format** | e.g. `Y-m-d` for date fields. |

**Relations and computed values**

| Field | Meaning |
|-------|---------|
| **Related entity** | For a *Relation* field: the entity (or core table such as `users`) the value points to. |
| **Related field** | Which column of the related table is shown in the dropdown (e.g. `full_name`). |
| **Formula expression** | For *Formula* fields. |
| **Depends on field** | Recalculate when another field changes. |
| **Show conditions (JSON)** | Conditions that control visibility in the form. |

3. Click **Save**. Repeat for every field.

### 4.5 Field types at a glance

| Type | Stored as | UI behaviour |
|------|-----------|--------------|
| Text | `VARCHAR(255)` | Single-line input |
| Text Area | `TEXT` | Multi-line input |
| Rich Text | `TEXT` | HTML content |
| Number | `INT` | Numeric input |
| Decimal | `DECIMAL(15,2)` | Decimal input |
| Date / Date & Time / Time | `DATE` / `DATETIME` / `TIME` | Native pickers |
| Boolean | `TINYINT(1)` | Switch |
| Select / Multi-select / Radio / Checkbox | `VARCHAR` / `JSON` | Options-driven inputs |
| Email / URL / Phone | `VARCHAR(255)` | Validated inputs |
| File / Image | `VARCHAR(500)` | Upload input |
| Relation | `INT` | Dropdown of related records (label from *Related field*) |
| Lookup | `INT` | External lookup |
| Formula / Computed | `VARCHAR(255)` | Calculated display value |
| **GUID (Computed)** | `CHAR(36)` | Read-only: a fresh UUID v4 is assigned on create and never changes |
| **Auto Increment (Number)** | `INT AUTO_INCREMENT` | Read-only: the table's auto-number primary key (see note below) |
| JSON | `TEXT` | JSON editor/input |
| Tags / Autocomplete | `VARCHAR` | Free tags / suggestions |
| Encrypted | `VARCHAR` | Encrypted at rest |
| Hidden | `VARCHAR` | Not rendered |

> **Auto Increment note:** MySQL allows only one AUTO_INCREMENT column per table. When an
> entity has an Auto Increment field, that field becomes the table's primary key instead of
> the implicit `id`. Existing tables are upgraded automatically (the old `id` column is kept,
> made nullable, and its data preserved).

### 4.6 Design a form

A form defines which fields appear when creating or editing a record, and in what order.

1. From the Fields screen, open **Forms** (breadcrumb) and click **New Form**.
2. Left column settings:
   - **Name** *(required)*, **Description**.
   - **Form type**: `Create`, `Edit` or `View`.
3. **Available fields** (bottom-left): each field has a **+** button.
4. Click **+** to add a field to the layout; it appears in the **Form Layout** area on the right.
5. Reorder the fields by dragging the **⋮⋮ grip handle**.
6. Remove a field with the **✕** button on its row, or tune field properties with the **⚙ gear**.
7. Click **Save**.

> If an entity has no form, the generated screens simply use all visible fields.

### 4.7 Design a list view

1. Open **List Views** from the Fields screen and click **New List View**.
2. Settings (left):
   - **Name** *(required)*, **Description**.
   - **Default sort** — e.g. `name_en ASC` or `created_at DESC`.
   - **Page size** — 10 / 20 / 50 / 100.
3. **Available columns** (bottom-left): tick a field to include it. Ticked columns move to
   the **Column Order** panel on the right.
4. Drag the rows in **Column Order** by their grip to set display order.
5. Remove a column with **✕** (it is also unticked above).
6. Click **Save**.

### 4.8 Design relationships

1. From the module list click **Manage relationships** (or open it from the entity screen).
2. Click **New Relationship**.
3. Fill in:
   - **Source entity** and **Target entity** (required; may not be equal unless One-to-One).
   - **Relationship type**: One-to-One, One-to-Many, Many-to-One, Many-to-Many.
   - **Foreign key column** and, for many-to-many, **Junction table**.
   - **On delete / On update** behaviour: Cascade, Set Null, Restrict.
4. Click **Save**. The list shows the relationship with a preview of the two entities.

### 4.9 Preview

Click the **eye** icon on the module list. The Preview page shows:

- module information (name, slug, version, group),
- an entity sidebar,
- preview screens for **List**, **Create form**, **Edit form** and **View**,
- a language switch **English (LTR) / العربية (RTL)** to see both languages before generating.

### 4.10 Export & import entity data

Every generated module's entity list has two extra buttons:

- **Export** (dropdown) - downloads the entity's records as **CSV**, **XLSX**, **DOCX** or **PDF**.
  - CSV includes a UTF-8 BOM so Excel opens Arabic correctly.
  - PDF uses the standard PDF fonts (single byte): Arabic text is not shown there - use
    XLSX, DOCX or CSV for Arabic.
- **Import** - uploads data from a **CSV**, **XLSX** or **DOCX** file:
  1. Click **Import**, choose the file, press **Preview**.
  2. The first row must contain the column names - either the field names
     (`title`, `amount`) or their labels (`Title`, `Amount`).
  3. The preview shows **Matched columns** as green badges (`Header → column`), lists
     **Ignored columns**, and displays the first rows.
  4. Press **Import N rows**. A summary reports how many rows were inserted or failed.
  5. Empty cells become `NULL` for numbers and dates; `yes/no`, `true/false` become 1/0 for
     boolean columns.

The standalone **Data Export & Import** module (System Configuration) offers the same
transfer for **every table** of the database, including modules you did not build.

### 4.11 Generate and Publish

Click the **download** icon on the module list to open the Generate screen.

**Generation mode**

| Option | What it does |
|--------|--------------|
| **Runtime (metadata-driven)** | Saves the whole module definition as metadata in the database (`module_builder_generated`). No files are written. |
| **Code Generation (Native PHP)** | Produces real PHP files: `info.php`, `index.php`, `dashboard.php`, one folder per entity (`list/create/edit/view/delete.php`), a `migrations/` schema descriptor, `lang/en.php` + `lang/ar.php`, and the workflow files when enabled. |

**Code generation options**

| Option | Meaning |
|--------|---------|
| **Download as ZIP** | The files are packed into a ZIP you download. |
| **Write to modules folder** | The files are written directly into `modules/<slug>`. |
| **Include SQL Migrations** | Generate the schema descriptors used to create/upgrade the entity tables. |
| **Include Language Files** | Generate the module's English/Arabic strings. |
| **Include Workflows** | Export the saved workflows and add a workflow importer page to the module. |
| **Entities to generate** | Tick the entities to include (all by default). |

Buttons:

- **Preview Code** — shows every generated file in tabs before writing anything.
- **Generate** — runs the generation with the selected options.

> **Publish** (the rocket button on the module list) is the one-click path to a live module:
> it generates all files into `modules/<slug>`, enables the module in `info.php` and in the
> modules registry, and refreshes the menu groups. After publishing, the module appears in
> the navbar and side menu.

### 4.12 Demo data: the Project Management module

A fresh OpenFrame HL install ships with a ready-made **Project Management** demo, seeded
automatically on first use of the engine by `includes/demo_data.php`:

| Item | Value |
|------|-------|
| Menu group | **Project Management** (إدارة المشاريع) |
| Module | **Project Management** — slug `project_management`, icon `bi-kanban` |
| Entities | **Project** (project_management_projects) and **Task** (project_management_tasks) |
| Project fields | Project Name, Project Code, Description, Status, Priority, Start Date, End Date, Budget |
| Task fields | Task Title, Description, Status, Priority, Due Date, Project (relation) |
| Forms / lists | create / edit / view forms for both entities — lists *All Projects* and *All Tasks* |
| Relationship | Project (1) → many Tasks |
| Workflows | **Project Approval** (Start → Project Review → Management Approval → Approved / Rejected) and **Task Approval** (Start → Task Approval → Approved / Rejected) |
| Sample records | 3 projects (Website Redesign, ERP Implementation, Mobile App Launch) and 4 tasks |

You can open it from **Project Management → Project Management** in the navbar. The Module
Builder still contains its full definition: **Development → Module Builder → Project
Management** lets you review/edit the entities, fields, forms, lists, relationship and the
workflow of each entity (the workflow canvas preloads the saved definition).

Creating a new **Project** record fires `business.record.created`; the *Project Approval*
workflow is queued and starts when the engine cron runs (`php cron.php`). The *Project Review*
task then appears in **Business → My Tasks** for the assignee.

> The complete technical walkthrough — every field, step, transition and trigger, both in
> the visual designer and in `includes/demo_data.php` — is in
> [DEMO_DATA_PROJECT_MANAGEMENT.md](DEMO_DATA_PROJECT_MANAGEMENT.md).

---

## 5. Workflow Builder (inside Module Builder)

The workflow designer attaches approval/automation rules to **one entity** of your module.
Open it from the entity's Fields screen via the **Workflow** breadcrumb tab.

### 5.1 The screen

```
┌──────────────────────────────────────────────┬────────────────────┐
│ [+ Add Start] [+ Add Approval] [+ Add Review] │  Step Properties   │
│ [+ Add Branch] [+ Add End]        [Save][🚀]  │  (right panel)     │
│ ┌──────────────────────────────────────────┐ │                    │
│ │                                          │ │  Workflow Settings │
│ │             Workflow Canvas              │ │  - Name            │
│ │   (steps as cards, arrows as transitions) │ │  - Description     │
│ │                                          │ │  - Trigger event   │
│ └──────────────────────────────────────────┘ │                    │
└──────────────────────────────────────────────┴────────────────────┘
```

- **Canvas** (left): each step is a card showing its icon, English title and type.
- **Step Properties** panel (right): settings for the step you click.
- **Workflow Settings** card (right): name, description and trigger event.
- **Save** stores a draft; **Publish** saves *and* publishes the workflow so it can actually
  start instances.

### 5.2 Add and arrange steps

1. Click one of the palette buttons: **Add Start**, **Add Approval**, **Add Review**,
   **Add Branch** or **Add End**. The step appears on the canvas.
2. Drag a step card to move it.
3. Click a step to edit it in the right panel.
4. Connect steps: drag from a step's **output connector** (the circle at the bottom-right of
   the card) onto the connector of the target step. The connection is drawn as an arrow.
5. Delete a step with the **✕** on its card.

### 5.3 Step Properties

Every step has:

| Property | Meaning |
|----------|---------|
| **Title (English / Arabic)** | Label used in tasks and history. |

Type-specific properties:

| Step type | Extra fields |
|-----------|--------------|
| Approval / Review / Assignment | **Assignee type** (`User`, `Role`, `Resolver`), the matching **value** (user id, role name, or resolver: record owner, record creator, entity manager, supervisor, department head), **Due (hours)**, and for approvals a **Completion policy** (`All must approve`, `Any one approval`, `Minimum approvals`) with **Min approvals**. |
| Branch | **Conditions**: Field (e.g. `record.amount`), operator (`=`, `!=`, `>`, `<`, contains), value. Add several with **Add condition**. |
| Automated Action | A list of actions: `Update Status`, `Set Field`, `Send Notification`, `Send Email`, each with a **Parameters (JSON)** box. |
| Wait | **Duration** + **Unit** (minutes / hours / days). |
| Webhook | URL, method (POST default), headers. |

**Transitions** are listed at the bottom of the properties panel. Each transition has:

- **Target Step ID** — where to go,
- **Event** — `complete` (default), `approve`, `reject`, `return`, `skip`, `default`.

Add one with **Add transition**, remove with **✕**. Connections drawn on the canvas become
`complete` transitions automatically.

### 5.4 Workflow Settings

| Setting | Meaning |
|---------|---------|
| **Workflow name** | Shown in the Workflows module and on tasks. |
| **Description** | Free text. |
| **Trigger event** | `Record created`, `Record updated`, `Record deleted` or `Manual`. Only records of this module's entity will start the workflow (the trigger is scoped automatically). |

### 5.5 Step-by-step: build an approval workflow

Example: *a Project record must be approved by its owner, then by a supervisor.*

1. Open **Module Builder → your module → Entities → Project → Fields → Workflow**.
2. Click **Add Start**. It appears on the canvas as `Start`.
3. Click **Add Approval**. Click the new card and set:
   - Title (English): `Owner review`, Title (Arabic): `مراجعة المالك`.
   - Assignee type: `Resolver`, value `Record owner`.
   - Due: `24` hours.
   - Completion policy: `All must approve`.
4. Click **Add Approval** again for `Supervisor approval`:
   - Assignee type: `Resolver`, value `Supervisor`.
   - Due: `48` hours.
5. Click **Add End**.
6. Connect: `Start → Owner review → Supervisor approval → End`
   (drag from each card's output connector to the next).
7. In **Workflow Settings** set Name `Project approval` and trigger
   `Record created`.
8. Click **Save** to store a draft, then **Publish** to make it live (confirm the dialog).

> Publishing is required. A workflow that is only saved as a draft never starts.

---

## 6. Workflow engine (Workflows, My Tasks, History)

The **Workflows** module manages the workflow definitions that run inside OpenFrame. The
Module Builder designer writes to the same engine.

### 6.1 Concepts

| Term | Meaning |
|------|---------|
| **Definition** | The workflow header (slug, names, associated entity type, enabled flag). |
| **Version** | An immutable snapshot of the definition document. You edit a draft, then **Publish** it. |
| **Trigger** | An event (`business.record.created`, `...updated`, `workflow.completed`, `workflow.started`, `task.completed`) with optional filter rules that starts the workflow. |
| **Instance** | One running copy of a published workflow, tied to a record. |
| **Task** | A human step waiting for someone (approval, review, input…). |
| **My Tasks** | Your inbox of tasks. |

### 6.2 Create a workflow definition step by step

1. Open **Business → Workflows**.
2. Click **New workflow**.
3. **Header fields**:
   - **Slug** *(required)*: lowercase identifier.
   - **Name (English/Arabic)**, **Description**.
   - **Associated entity type** *(optional)*: links the workflow to a business entity type.
4. **Triggers** card: choose an event and click **Add trigger**. Triggers can be deleted later.
5. Click **Save**. You are taken to the **Workflow builder** screen for this workflow.
6. **Add steps**:
   - Click **Add step**.
   - **Step key** *(required)*: identifier used in transitions (e.g. `manager_approval`).
   - **Type**: start, end, approval, review, assignment, notification, action, branch,
     parallel, wait, input, webhook.
   - Depending on the type: **Assignee type** (`user`, `role`, `resolver`), **Value**,
     **Fallback** (`Escalate to admins` or `Auto-approve`), **Completion policy**
     (all / any / minimum), **Min approvals**, **Due after (hours)** or **Wait (hours)**,
     plus **Transitions** rows (`target step` + `on event`).
   - Save the step.
7. Repeat until the workflow has a `start` step, at least one `end` step and a connected path.
8. Click **Publish** (green rocket). The engine validates the graph:
   every step must be reachable from the start and able to reach an end.

### 6.3 What happens when a workflow runs

1. A trigger (or a manual start) creates an **instance** tied to a record.
2. The engine walks the steps:
   - **approval / review / input / assignment** create **tasks** for the resolved assignee.
   - **branch** evaluates conditions and picks a path.
   - **parallel** runs branches together and joins them.
   - **wait** pauses until the duration passes (processed by cron).
   - **action / notification / webhook** run automatically.
3. When a task is completed, the step's outcome decides the next transition
   (`approve → next`, `reject → end`, …).
4. When the instance reaches an end step it is **completed**.

### 6.4 Working your tasks

Open **Business → My Tasks**.

- The table lists Workflow, Task, Type, Due, Priority and Status. Overdue tasks are
  highlighted in red. Use the page numbers to browse.
- Click a task to open its detail page. There you see the workflow, assignee, due date,
  priority, the linked record, the step history and the available actions:

| Action | Effect |
|--------|--------|
| **Approve** | Positive decision → follows the `approve` transition. |
| **Reject** | Negative decision → follows the `reject` transition. |
| **Return** | Send back for changes. |
| **Request info** | Ask for more information before deciding. |
| **Complete** | Finish an assignment/input task. |
| **Skip** | Bypass the step. |
| **Delegate** | Hand your task to another user temporarily. |
| **Reassign** | Permanently move the task to another user. |
| **Escalate** | Raise it to the next level. |

Each action can carry a comment.

### 6.5 History

**Business → Workflow History** lists workflow instances with their status
(running, completed, cancelled) so you can audit what happened and when.

---

## 7. Complete examples

### Example A — Build an "Inventory" module

**Goal:** a module with a *Product* entity (name, SKU GUID, price, stock, category), a form, a
list, and an approval workflow.

**Step 1 — create the module**

1. Module Builder → **Create Module**.
2. Fill: Slug `inventory`, Name (English) `Inventory`, Name (Arabic) `المخزون`,
   Icon `bi-box-seam`, Group `Development`, Show in Menu ✅, Has Submenu ✅.
3. **Save** → you land on Entities.

**Step 2 — create the entity**

1. **New Entity**.
2. Slug `product`, Name (English) `Product`, Name (Arabic) `منتج`, Icon `bi-box`,
   Color `#0d6efd`.
3. **Save** → you land on Fields.

**Step 3 — add fields** (repeat *New Field* for each row)

| Slug | Name EN | Type | Column | Extra settings |
|------|---------|------|--------|----------------|
| `name` | Product Name | Text | `name` | Required ✅ |
| `sku` | SKU | **GUID (Computed)** | `sku` | Read-only; a UUID is assigned on create |
| `price` | Price | Decimal | `price` | Decimal places 2 |
| `stock` | Stock | Number | `stock` | Min 0 |
| `active` | Active | Boolean | `active` | |
| `category` | Category | Relation | `category` | Related entity `categories`, Related field `name_en` |

**Step 4 — create a form**

1. Fields screen → **Forms** → **New Form**.
2. Name `Product form`, Form type `Create`.
3. Click **+** next to `name`, `sku`, `price`, `stock`, `category`, `active`.
4. Drag to order: name, sku, category, price, stock, active.
5. **Save**.

**Step 5 — create a list**

1. Fields screen → **List Views** → **New List View**.
2. Name `Products`, Default sort `name ASC`, Page size `20`.
3. Tick `name`, `sku`, `price`, `stock`, `active` as available columns.
4. Drag them into order in **Column Order**.
5. **Save**.

**Step 6 — workflow** (see Example B).

**Step 7 — preview**

Module list → **eye**: switch between English and Arabic to check labels and the RTL layout.

**Step 8 — publish**

Module list → **rocket**. Confirm. The *Inventory* module appears in the Development menu
and its *Product* screen is ready for data entry.

---

### Example B — Approval workflow for a record

**Goal:** every new Project record is approved by its owner and then by a supervisor.

**In Module Builder:**

1. Go to **Module Builder → Project Management → Entities → Project → Fields → Workflow**.
2. **Add Start**.
3. **Add Approval** → click the card → set:
   - Title EN `Owner review`, AR `مراجعة المالك`;
   - Assignee type `Resolver`, value `Record owner`;
   - Due `24` hours; Completion policy `All must approve`.
4. **Add Approval** again → Title `Supervisor approval`, Assignee `Resolver → Supervisor`,
   Due `48`.
5. **Add End**.
6. Drag connections: `Start → Owner review → Supervisor approval → End`.
7. Workflow Settings: Name `Project approval`, Trigger `Record created`.
8. **Save**, then **Publish**.

**What the user sees at runtime:**

1. A Project record is created (in the module's records screen).
2. The trigger matches and queues an event; cron starts the workflow instance.
3. The owner gets a task in **My Tasks** → opens it → **Approve**.
4. The supervisor gets the next task → **Approve**.
5. The instance reaches the End step and shows **completed** in **Workflow History**.

**In the Workflows module (alternative path):**

1. **Workflows → New workflow**: Slug `project_approval`, Name `Project approval`.
2. Add trigger `Record created` → **Add trigger** → **Save**.
3. **Add step** `start` (type start), `manager_approval` (approval, assignee role `manager`,
   due 24, transitions: on approve → `end_ok`, on reject → `end_no`), `end_ok` and `end_no`
   (type end).
4. **Publish**.

---

### Example C — Department-based access

**Goal:** everyone in *Finance* can open the *Invoices* module.

1. **Department**: System Configuration → Departments → **New department**
   `Finance` → code auto-fills `FIN` → add members → **Save**.
2. **Profile**: Permissions → **New profile** `Finance team`:
   - Module access: `invoices` → View ✅, Edit ✅.
   - Assign to departments: `Finance`.
   - **Save**.
3. A Finance member now sees *Invoices* in their menu; a user outside the department
   does not (unless another profile grants it).

---

## Appendix A — Field types

| Type | Storage | Notes |
|------|---------|-------|
| `text` | VARCHAR(255) | Default short text |
| `textarea` | TEXT | Multi-line |
| `richtext` | TEXT | HTML content |
| `number` | INT | Whole number |
| `decimal` | DECIMAL(15,dp) | Money/measure |
| `date` / `datetime` / `time` | DATE / DATETIME / TIME | Native pickers |
| `boolean` | TINYINT(1) | Switch |
| `select` / `radio` | VARCHAR(255) | Uses *Options (JSON)* |
| `multiselect` / `checkbox` | JSON | Multiple values |
| `email` / `url` / `phone` | VARCHAR(255) | Validated inputs |
| `file` / `image` | VARCHAR(500) | Upload |
| `relation` | INT | Dropdown from *Related entity*, label from *Related field* |
| `lookup` | INT | External lookup |
| `formula` / `computed` | VARCHAR(255) | Calculated value |
| `guid` | CHAR(36) | UUID v4, assigned on create, never edited |
| `auto_increment` | INT AUTO_INCREMENT | The table's auto-number primary key |
| `json` | TEXT | JSON payload |
| `tags` / `autocomplete` | VARCHAR(255) | Free-form |
| `encrypted` | VARCHAR(255) | Encrypted at rest |
| `hidden` | VARCHAR(255) | Not rendered |

## Appendix B — Workflow step types

| Type | Purpose | Key properties |
|------|---------|----------------|
| `start` | Entry point (exactly one, required) | transitions |
| `end` | Terminal (at least one required) | outcome |
| `approval` | Human approve/reject decision | assignee, completion policy, min approvals, due |
| `review` | Human review | assignee, due |
| `assignment` | Human work item | assignee, due |
| `input` | Collect form data | fields, assignee, due |
| `notification` | Send a message | channel, template |
| `action` | Automated server action | actions[] |
| `branch` | Conditional split | conditions[] |
| `parallel` | Run branches concurrently | branches[] |
| `wait` | Delay | duration, unit |
| `webhook` | Call an external API | url, method, headers |

Transition events: `complete`, `approve`, `reject`, `return`, `skip`, `default`.

## Appendix C — Permission keys

Permission keys are strings checked with `of_user_can('key')`. Discovered keys include:

| Key | Grants |
|-----|--------|
| `module_builder.access` | Use the Module Builder |
| `permissions.manage` | Manage permission profiles |
| `departments.manage` | Manage departments |
| `workflow.manage` / `workflow.publish` | Edit / publish workflows |
| `workflow.instances.view` / `workflow.start` / `workflow.approve` | Instances / start / approve |
| `business.entities.manage` / `business.records.manage` | Business entity / record administration |
| `business.records.create` / `business.audit.view` | Create records / view audit log |

The **Permissions** module lists every key found in the code automatically.

---

## Troubleshooting & FAQ

**The menu item for my module doesn't appear.**
Publish the module (§4.11). Also check that *Enabled* is on and *Show in Menu* / *Has Submenu*
are ticked in the module form. Refresh the page after publishing.

**"Generation failed" / the Generate button spins forever.**
Open the server error log. Common causes: the `modules/` folder is not writable, or you
selected *Write to modules folder* while a file is locked.

**A relation dropdown is empty.**
Check *Related entity* (it must match a table/entity slug) and *Related field* (it must be a
column that exists on the related table, e.g. `full_name` for users).

**My workflow never starts.**
It must be **published** (not just saved), the trigger event must match, and the record's
module/entity must match the trigger's scope. Check **Workflow History** and the event queue.

**The workflow won't publish.**
The engine validates the graph: ensure a `start` step, at least one `end` step, every step
reachable from start, and every step able to reach an end.

**I get "Permission denied".**
Ask an administrator for a permission profile that grants the module/permission, or check
your level (§3).

**A department can't be deleted.**
It has sub-departments. Move or delete them first, then delete the parent.

**I added a field to an existing entity but the column is missing.**
Republish the module; the schema sync creates missing tables and adds missing columns on the
next module request (existing data is preserved).

---

## Glossary

| Term | Meaning |
|------|---------|
| **Module** | A folder with `info.php` and `index.php` registered in the menu. |
| **Entity** | A data object of a module; one database table. |
| **Field** | One column of an entity plus UI metadata. |
| **Record** | One row of an entity table. |
| **Form / List** | Saved layouts for entering and browsing records. |
| **Relationship** | A link between two entities. |
| **Workflow** | A definition of steps and rules for a record. |
| **Instance** | One running copy of a workflow for one record. |
| **Task** | A human step waiting in someone's inbox. |
| **Trigger** | The event that starts a workflow. |
| **Profile** | A bundle of permissions assigned to users/departments. |
| **Department** | A group of users with an optional parent and a 3-letter code. |
| **Publish** | Make the current thing live (module files/menu, workflow version). |
