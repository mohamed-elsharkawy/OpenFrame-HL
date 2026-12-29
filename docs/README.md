# OpenFrame HL documentation

**OpenFrame HL (High Level)** is the full-featured edition of OpenFrame: a module-driven PHP
framework for building complete business applications with the visual **Module Builder**,
the **Business Engine** and the **Workflow Engine** (approvals, tasks, triggers) — bilingual
English / Arabic (RTL/LTR), no Composer, no ORM, no build step.

| File | Audience | Contents |
|---|---|---|
| [../README.md](../README.md) | Everyone | GitHub landing page: install, modules, actions, function index |
| [../INSTALL.md](../INSTALL.md) | Administrators | Installing OpenFrame HL (web installer or manual) |
| [OpenFrame-HL-User-Manual.md](OpenFrame-HL-User-Manual.md) | Users & admins | **Full user manual** - Module Builder and Workflow in depth, field/step references, examples |
| [DEMO_DATA_PROJECT_MANAGEMENT.md](DEMO_DATA_PROJECT_MANAGEMENT.md) | Developers | **Bundled demo data** - the Project Management module + approval workflows, and how to build them step by step |
| [OpenFrame-User-Guide.md](OpenFrame-User-Guide.md) | Beginners | Tutorial walkthrough (install, first module, CRUD, exports) |
| [DEVELOPER.md](DEVELOPER.md) | Developers | Full function reference (CRUD, helpers, routing, OTP, QR, permissions) with examples |
| [WORKFLOW_ENGINE_PHASE0_ARCHITECTURE.md](WORKFLOW_ENGINE_PHASE0_ARCHITECTURE.md) | Developers | Workflow engine architecture notes |
| [PROJECT_MANAGEMENT_WORKFLOW.md](PROJECT_MANAGEMENT_WORKFLOW.md) | Developers | Worked example: a project-management workflow |
| [examples/notes_crud](examples/notes_crud) | Developers | Copy this folder into `modules/` for a working CRUD screen |

## Start here

1. Install with the web installer (`/installer/`) or follow [INSTALL.md](../INSTALL.md).
2. Sign in with the administrator account you created during installation.
3. Explore the bundled **Project Management** demo (menu group *Project Management*) —
   read [DEMO_DATA_PROJECT_MANAGEMENT.md](DEMO_DATA_PROJECT_MANAGEMENT.md) to see how it was
   built.
4. Read the [full user manual](OpenFrame-HL-User-Manual.md) to build your first module
   and workflow.
5. Create a module by hand: folder + `info.php` + `index.php` — see
   [README §7](../README.md#7-create-a-new-module).
6. Add POST actions with `input('action')` — see
   [README §8](../README.md#8-create-an-action-inside-a-module).
7. Look up any function in [DEVELOPER.md](DEVELOPER.md).
