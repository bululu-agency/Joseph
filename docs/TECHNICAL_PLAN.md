# Joseph — Technical Implementation Blueprint

> **Audience:** This document is written for an AI coding model (Claude Sonnet) that will implement the application. Every section is prescriptive. Where a decision could go several ways, the decision has already been made here. Follow it exactly unless it is physically impossible.
>
> **Product summary:** Joseph is a self-hosted Kanban + lightweight CRM application for small teams. The backend is vanilla PHP. The interactive frontend is written in **Svelte** and compiled ahead of time by a **GitHub Actions release workflow**, so the deployable zip contains only PHP, HTML, CSS and plain compiled JS. It installs like WordPress, runs on shared hosting, and needs nothing on the server beyond PHP 8.1+, MySQL 5.7+/MariaDB 10.3+, and Apache/LiteSpeed with `mod_rewrite` (with a graceful fallback when rewrite is unavailable). **Node.js is never required on the host.** Any AI agent can operate the app through a built-in, HTTPS-only **MCP server** (§17) that works on the same shared hosting and attributes every action to a specific user.

---

## Table of Contents

1. [Global Conventions](#1-global-conventions)
2. [Directory Structure](#2-directory-structure)
3. [Request Lifecycle & Routing](#3-request-lifecycle--routing)
4. [Database Schema](#4-database-schema)
5. [Custom Migration System](#5-custom-migration-system)
6. [Installer Flow (WordPress-style)](#6-installer-flow-wordpress-style)
7. [Core Class / Component Design](#7-core-class--component-design)
8. [RBAC & Authorization Matrix](#8-rbac--authorization-matrix)
9. [Kanban Core Logic](#9-kanban-core-logic)
10. [WIP Limits, Events & Webhooks](#10-wip-limits-events--webhooks)
11. [SMTP Mailer & Notifications](#11-smtp-mailer--notifications)
12. [CRM Mode](#12-crm-mode)
13. [Frontend Architecture (Svelte + Vite)](#13-frontend-architecture-svelte--vite)
14. [Security Checklist](#14-security-checklist)
15. [Shared-Hosting Constraints](#15-shared-hosting-constraints)
16. [Implementation Phases (Roadmap)](#16-implementation-phases-roadmap)
17. [MCP Server (Agent Access)](#17-mcp-server-agent-access)
18. [Appendix A — Route Table](#appendix-a--route-table)
19. [Appendix B — JSON API Contracts](#appendix-b--json-api-contracts)
20. [Appendix C — Event Catalogue & Webhook Payloads](#appendix-c--event-catalogue--webhook-payloads)
21. [Appendix D — Email Templates](#appendix-d--email-templates)
22. [Appendix E — MCP Tool Catalogue](#appendix-e--mcp-tool-catalogue)

---

## 1. Global Conventions

These rules apply to every file. They exist so that the generated code is uniform and predictable.

| Topic | Rule |
|---|---|
| PHP version | Target **PHP 8.1**. Use `declare(strict_types=1);` at the top of every PHP class file. Use typed properties, union types, `readonly` where sensible, `match`, named arguments. No PHP 8.2+-only features (no `readonly` classes, no DNF types). |
| Namespacing | Root namespace `Joseph\`. Directory `app/` maps to `Joseph\`. One class per file, filename = class name. PSR-4 style, loaded by a **hand-written autoloader** (`app/Core/Autoloader.php`). **No Composer.** |
| Dependencies | **Zero PHP dependencies at runtime.** SMTP, routing, templating, migrations, HTTP client, CSRF, sessions — all hand-written. No Composer. Frontend build-time dependencies (Svelte, Vite) are declared in `package.json` and installed only in CI or on a developer machine. The server receives compiled files only. |
| Frontend | **Svelte 5** (runes syntax) compiled by **Vite** into `public/assets/build/`. Server-rendered PHP pages host Svelte "islands" (§13). Compiled output is **never committed**; the GitHub release workflow builds it and ships it inside the release zip (§13.6–13.7). |
| Database access | **PDO + MySQL only**, prepared statements for 100% of queries. No string interpolation of user data into SQL, ever. |
| Table prefix | All tables are prefixed with a configurable prefix (default `jp_`). Every SQL string obtains table names via `$db->table('users')` which returns `jp_users`. Never hard-code a prefixed name. |
| IDs | `INT UNSIGNED AUTO_INCREMENT` primary keys everywhere. Public-facing identifiers that should not be guessable (webhook secrets, password reset tokens, API tokens) use `bin2hex(random_bytes(32))`. |
| Timestamps | Every table has `created_at DATETIME NOT NULL` and (where rows mutate) `updated_at DATETIME NULL`. Stored in **UTC**. The app sets `date_default_timezone_set('UTC')` and the PDO session runs `SET time_zone = '+00:00'`. Display conversion to the user's timezone happens only in views via `Helpers::localDate()`. |
| Soft delete | Not used. Deletes are real deletes with `ON DELETE CASCADE` in FKs. Simplicity over audit trail. (Task history is kept separately in `task_activity`.) |
| Error handling | Controllers throw `Joseph\Core\HttpException($statusCode, $message)`. The front controller catches it and renders `views/errors/{code}.php` or JSON `{ "error": "..." }` for API routes. All other `Throwable`s → 500, logged to `storage/logs/app-YYYY-MM-DD.log`, generic message shown unless `APP_DEBUG=true`. |
| Output escaping | All HTML output goes through `e($string)` (alias for `htmlspecialchars($s, ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`). Never echo raw user data. |
| JSON responses | `Response::json(array $data, int $status = 200)`. Shape is always `{ "ok": true, "data": {...} }` or `{ "ok": false, "error": "message", "fields": {...optional} }`. |
| CSRF | Every state-changing request (POST/PUT/PATCH/DELETE) must include a CSRF token: hidden `_token` field for forms, `X-CSRF-Token` header for fetch. Validated in `Csrf::verify()` by the router before the controller runs. |
| Config | Produced by the installer as `config/config.php` returning a PHP array. **Not** a `.env` file (a `.env` is readable by the web server on misconfigured shared hosts; a `.php` file that returns an array is never served as text). |
| Naming | Classes `PascalCase`, methods/variables `camelCase`, DB tables/columns `snake_case`, routes `kebab-case`, Svelte components `PascalCase.svelte`, plain JS modules `kebab-case.js`, global CSS classes BEM-ish `block__element--modifier` (component-scoped styles inside `.svelte` files need no prefix). |
| Views | Plain PHP templates. No template engine. Layout via `View::render('layout', ['content' => ...])` using output buffering. |
| Comments | Every class gets a 2–5 line docblock explaining its responsibility. Every public method gets a one-line docblock. Non-obvious logic gets inline comments. |

---

## 2. Directory Structure

```
joseph/
├── public/                         ← DOCUMENT ROOT when possible (see §15 for fallback)
│   ├── index.php                   ← Front controller. All requests enter here.
│   ├── install.php                 ← Installer wizard (self-disables after install)
│   ├── .htaccess                   ← Rewrite everything (except real files) to index.php
│   ├── assets/
│   │   ├── build/                  ← GENERATED by the Vite build (gitignored; present in release zip)
│   │   │   ├── .vite/manifest.json ← entry → hashed-file map, read by app/Core/Vite.php
│   │   │   ├── app-[hash].js       ← single entry; lazy-loads island chunks
│   │   │   ├── app-[hash].css      ← global styles + extracted component styles
│   │   │   └── Board-[hash].js …   ← one code-split chunk per island
│   │   └── static/                 ← Committed, never built; used by installer & error pages
│   │       ├── install.css
│   │       └── logo.svg
│   └── uploads/                    ← (reserved; not used in v1)
│
├── app/                            ← Namespace Joseph\
│   ├── Core/
│   │   ├── Autoloader.php          ← PSR-4-style class loader for Joseph\ → app/
│   │   ├── App.php                 ← Bootstraps config, DB, session, router; runs request
│   │   ├── Config.php              ← Reads config/config.php; get('db.host')
│   │   ├── Database.php            ← PDO wrapper, table prefix, query helpers, transactions
│   │   ├── Router.php              ← Route registration + dispatch (method + path pattern)
│   │   ├── Request.php             ← Wraps $_GET/$_POST/$_SERVER/php://input
│   │   ├── Response.php            ← HTML/JSON/redirect responses
│   │   ├── Session.php             ← Secure session start, flash messages
│   │   ├── Csrf.php                ← Token generate / verify
│   │   ├── View.php                ← Template rendering with layouts
│   │   ├── Validator.php           ← Tiny rule-based validator (required, email, max, in, int…)
│   │   ├── HttpException.php       ← Exception carrying an HTTP status
│   │   ├── Logger.php              ← Append-only file logger
│   │   ├── Helpers.php             ← Global functions: e(), url(), asset(), redirect(), old()
│   │   └── Vite.php                ← Reads build manifest; emits script/link tags; dev-server mode
│   │
│   ├── Auth/
│   │   ├── Auth.php                ← Login/logout, current user, password hashing, remember-me
│   │   ├── Gate.php                ← Authorization checks (role + project membership)
│   │   └── Role.php                ← Enum-like constants: ADMIN, COLLABORATOR, VIEWER
│   │
│   ├── Models/                     ← Thin data mappers (static-ish, one per table group)
│   │   ├── Model.php               ← Base: find(), all(), insert(), update(), delete()
│   │   ├── User.php
│   │   ├── Project.php
│   │   ├── ProjectMember.php
│   │   ├── Column.php
│   │   ├── Task.php
│   │   ├── TaskActivity.php
│   │   ├── Comment.php
│   │   ├── Label.php
│   │   ├── CrmContact.php
│   │   ├── CrmInteraction.php
│   │   ├── Webhook.php
│   │   ├── WebhookDelivery.php
│   │   ├── Notification.php
│   │   ├── Setting.php
│   │   └── PasswordReset.php
│   │
│   ├── Services/                   ← Business logic (controllers stay thin)
│   │   ├── ProjectService.php      ← Create project w/ default columns, membership mgmt
│   │   ├── BoardService.php        ← Fetch full board state as one array
│   │   ├── TaskService.php         ← Create/update/move/reorder tasks; emits events
│   │   ├── ColumnService.php       ← CRUD columns, reorder, WIP checks
│   │   ├── CrmService.php          ← Interactions, deal metrics, pipeline summary
│   │   ├── EventBus.php            ← In-process event dispatcher (string event → listeners)
│   │   ├── WebhookDispatcher.php   ← Listener: matches events to webhooks, sends HTTP
│   │   ├── NotificationService.php ← Listener: decides who to email, queues/sends
│   │   ├── Mailer.php              ← Raw SMTP client (AUTH LOGIN/PLAIN, STARTTLS, SSL)
│   │   ├── HttpClient.php          ← cURL wrapper with stream_context fallback
│   │   └── SettingsService.php     ← Typed get/set over the settings table, cache in-request
│   │
│   ├── Controllers/
│   │   ├── Controller.php          ← Base: $request, $auth, helper render()/json()
│   │   ├── AuthController.php      ← login, logout, forgot/reset password
│   │   ├── DashboardController.php ← Landing: list of projects user can see
│   │   ├── ProjectController.php   ← CRUD projects, members, settings per project
│   │   ├── BoardController.php     ← Board page (HTML) + GET /api/board/{id} (JSON)
│   │   ├── ColumnController.php    ← JSON API: columns CRUD, reorder
│   │   ├── TaskController.php      ← JSON API: tasks CRUD, move, reorder, assign, comments
│   │   ├── CrmController.php       ← JSON API: interactions, deal fields, pipeline metrics
│   │   ├── UserController.php      ← Admin: list/create/edit/disable users
│   │   ├── SettingsController.php  ← Admin: general, SMTP (+test), webhooks CRUD (+test)
│   │   ├── ProfileController.php   ← Self: name, password, timezone, notif prefs
│   │   ├── NotificationController.php ← In-app notifications list / mark read
│   │   └── McpTokenController.php  ← Admin + self-service: create/revoke tokens, usage pages
│   │
│   ├── Mcp/                        ← MCP server (§17). Pure PHP, stateless, JSON over HTTPS.
│   │   ├── McpController.php       ← Single endpoint /mcp: auth, protocol checks, JSON-RPC in/out
│   │   ├── JsonRpc.php             ← Parse/validate JSON-RPC 2.0, build result/error envelopes
│   │   ├── McpServer.php           ← Dispatch: initialize, ping, tools/*, resources/*, prompts/*
│   │   ├── McpAuth.php             ← Bearer token → user + scopes + project restriction
│   │   ├── McpContext.php          ← Value object: user, token, scopes, client info, request id
│   │   ├── McpLogger.php           ← Writes mcp_requests rows; usage aggregation helpers
│   │   ├── RateLimiter.php         ← Per-token sliding window (file cache)
│   │   ├── ToolRegistry.php        ← Lists tools, validates input against schema, invokes
│   │   ├── Tool.php                ← Abstract: name, description, inputSchema, annotations, handle()
│   │   └── Tools/                  ← One class per tool (see Appendix E)
│   │       ├── ListProjects.php
│   │       ├── GetBoard.php
│   │       ├── SearchTasks.php
│   │       ├── GetTask.php
│   │       ├── CreateTask.php
│   │       ├── UpdateTask.php
│   │       ├── MoveTask.php
│   │       ├── AssignTask.php
│   │       ├── AddComment.php
│   │       ├── ListColumns.php
│   │       ├── CreateColumn.php
│   │       ├── ListMembers.php
│   │       ├── ListContacts.php
│   │       ├── CreateContact.php
│   │       ├── LogInteraction.php
│   │       ├── ListInteractions.php
│   │       ├── GetPipelineMetrics.php
│   │       └── WhoAmI.php
│   │
│   └── routes.php                  ← All routes registered here (see Appendix A)
│
├── views/
│   ├── layouts/
│   │   ├── app.php                 ← Authenticated shell (topbar, sidebar, flash, content)
│   │   ├── guest.php               ← Login / reset pages
│   │   └── install.php             ← Installer shell
│   ├── partials/
│   │   ├── topbar.php
│   │   ├── sidebar.php
│   │   ├── flash.php
│   │   ├── pagination.php
│   │   └── modal-shell.php
│   ├── auth/
│   │   ├── login.php
│   │   ├── forgot.php
│   │   └── reset.php
│   ├── dashboard/index.php
│   ├── projects/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── members.php
│   ├── board/
│   │   └── show.php                ← Board page shell: a single island mount point with JSON props
│   ├── users/
│   │   ├── index.php
│   │   └── form.php
│   ├── settings/
│   │   ├── general.php
│   │   ├── smtp.php
│   │   ├── webhooks.php
│   │   ├── webhook-form.php
│   │   ├── mcp.php                 ← Admin: enable MCP, policy settings, all tokens, usage overview
│   │   └── mcp-log.php             ← Admin: filterable request log
│   ├── profile/edit.php
│   ├── profile/agents.php          ← Self-service: my agent tokens + my usage
│   ├── notifications/index.php
│   ├── emails/                     ← Email bodies (HTML + plain text), rendered via View
│   │   ├── layout.php
│   │   ├── task-assigned.php
│   │   ├── task-moved.php
│   │   ├── password-reset.php
│   │   └── welcome.php
│   ├── install/
│   │   ├── step1-requirements.php
│   │   ├── step2-database.php
│   │   ├── step3-site.php
│   │   ├── step4-admin.php
│   │   └── step5-done.php
│   └── errors/
│       ├── 403.php
│       ├── 404.php
│       └── 500.php
│
├── database/
│   ├── Migrator.php                ← Migration engine (see §5)
│   ├── Migration.php               ← Abstract base class for PHP migrations
│   ├── migrations/
│   │   ├── 0001_create_users.php
│   │   ├── 0002_create_settings.php
│   │   ├── 0003_create_projects.php
│   │   ├── 0004_create_project_members.php
│   │   ├── 0005_create_columns.php
│   │   ├── 0006_create_tasks.php
│   │   ├── 0007_create_task_activity.php
│   │   ├── 0008_create_comments.php
│   │   ├── 0009_create_labels.php
│   │   ├── 0010_create_crm_contacts.php
│   │   ├── 0011_create_crm_interactions.php
│   │   ├── 0012_create_webhooks.php
│   │   ├── 0013_create_webhook_deliveries.php
│   │   ├── 0014_create_notifications.php
│   │   ├── 0015_create_password_resets.php
│   │   ├── 0016_create_remember_tokens.php
│   │   ├── 0017_create_mcp_tokens.php
│   │   ├── 0018_create_mcp_requests.php
│   │   └── 0019_add_source_to_task_activity.php  ← adds source + mcp_token_id columns
│   └── seeds/
│       └── DefaultSettings.php     ← Inserts default settings rows on install
│
├── config/
│   ├── config.sample.php           ← Documented template; installer writes config.php
│   └── config.php                  ← GENERATED BY INSTALLER. In .gitignore.
│
├── storage/                        ← Must be writable by PHP
│   ├── logs/
│   ├── cache/
│   └── sessions/                   ← Custom session save path (avoids shared /tmp)
│
├── cli/
│   └── migrate.php                 ← `php cli/migrate.php [status|up|down|fresh]`
│
├── frontend/                       ← Svelte source. NOT shipped to the server.
│   ├── main.js                     ← Vite entry: island mounter (finds [data-island], lazy-imports it)
│   ├── app.css                     ← Global styles: reset, design tokens, layout, form/button classes
│   ├── lib/
│   │   ├── api.js                  ← fetch() wrapper: CSRF header, JSON, error normalisation
│   │   ├── stores.svelte.js        ← Shared state: current user, toasts, app URL, url mode
│   │   ├── dnd.js                  ← Svelte action: pointer-based drag & drop (cards + columns)
│   │   ├── format.js               ← dates, money, initials
│   │   └── url.js                  ← builds links honouring url_mode (mirrors PHP url())
│   ├── islands/                    ← One mountable root component per interactive page region
│   │   ├── Board.svelte            ← Kanban/CRM board (columns, cards, metrics strip)
│   │   ├── UsersTable.svelte       ← Admin users list with inline active/role controls
│   │   ├── SmtpSettings.svelte     ← SMTP form + "send test" with transcript
│   │   ├── WebhookForm.svelte      ← Event checkboxes, transition filter, "send test"
│   │   ├── WebhookDeliveries.svelte← Delivery log + redeliver
│   │   ├── ProjectMembers.svelte   ← Member picker + per-project role
│   │   ├── NotificationBell.svelte ← Topbar unread badge + dropdown
│   │   ├── SystemStatus.svelte     ← Pending migrations + run button + version
│   │   ├── McpTokens.svelte        ← Token list, create (shows secret once), revoke, scopes
│   │   └── McpUsage.svelte         ← Usage table + per-day bar chart, filters by user/token/tool
│   └── components/                 ← Reusable pieces used by islands
│       ├── board/
│       │   ├── Column.svelte
│       │   ├── Card.svelte
│       │   ├── ColumnModal.svelte
│       │   ├── CardModal.svelte    ← Tabs: Details / Activity / Deal / Interactions
│       │   ├── MetricsStrip.svelte ← CRM only
│       │   └── crm/
│       │       ├── DealFields.svelte
│       │       ├── ContactPicker.svelte
│       │       └── InteractionTimeline.svelte
│       └── ui/
│           ├── Modal.svelte
│           ├── Toast.svelte
│           ├── Dropdown.svelte
│           ├── Avatar.svelte
│           ├── ColorPicker.svelte
│           └── ConfirmDialog.svelte
│
├── .github/
│   └── workflows/
│       ├── ci.yml                  ← On push/PR: PHP lint + frontend build (no artifact)
│       └── release.yml             ← On tag v*: build assets, package zip, attach to GitHub Release
│
├── docs/
│   └── TECHNICAL_PLAN.md           ← This file
│
├── package.json                    ← devDependencies only: svelte, vite, @sveltejs/vite-plugin-svelte
├── package-lock.json
├── vite.config.js                  ← root=frontend, outDir=public/assets/build, manifest on
├── .releaseignore                  ← Paths excluded from the release zip
├── VERSION                         ← Plain-text semver; "dev" in git, stamped by the release workflow
├── .htaccess                       ← Root fallback: deny access to app/, config/, storage/, database/, frontend/
├── .gitignore                      ← node_modules/, public/assets/build/, config/config.php, storage/*
└── README.md
```

### Why this layout

* `public/` as document root keeps PHP sources outside the web tree. Shared hosts that **cannot** change the document root use the root `.htaccess` + the root `index.php` shim described in §15.
* `Services/` holds all business logic so that controllers (HTML) and API endpoints (JSON) share one code path. The board is driven by JSON; the pages around it are plain server-rendered HTML.
* `EventBus` decouples task changes from webhooks and email. `TaskService` only ever says `$events->emit('task.moved', $payload)`; the two listeners do the rest.
* `frontend/` is a build input, never a runtime directory. The only frontend files the web server ever reads are under `public/assets/build/` (compiled) and `public/assets/static/` (installer and error pages, which must work even when no build exists).

---

## 3. Request Lifecycle & Routing

### 3.1 Front controller (`public/index.php`)

```
1. require __DIR__.'/../app/Core/Autoloader.php'; Autoloader::register()
2. If config/config.php does NOT exist → redirect to install.php and exit.
3. $app = new Joseph\Core\App(dirname(__DIR__));
4. $app->run();   // builds Request, dispatches Router, sends Response
```

### 3.2 `App::run()` sequence

```
Config::load()
date_default_timezone_set('UTC')
error/exception handlers → Logger
Session::start()           (custom save_path = storage/sessions, httponly, samesite=Lax, secure if https)
Database::connect()
Auth::boot()               (resolve current user from session or remember-me cookie)
require app/routes.php     (registers routes on $router)
$router->dispatch($request)
   ├─ match method + path (supports {id} placeholders, converted to named regex groups)
   ├─ if route is not in the "guest" group and no user → redirect /login (HTML) or 401 JSON
   ├─ if method is state-changing → Csrf::verify() else 419 JSON / HTML error
   ├─ instantiate controller, call action with path params
   └─ action returns Response → Response::send()
```

### 3.3 Router API

```php
$router->get('/projects/{id}', [ProjectController::class, 'show']);
$router->post('/api/tasks/{id}/move', [TaskController::class, 'move']);
$router->group(['prefix' => '/admin', 'role' => Role::ADMIN], function ($r) { ... });
$router->group(['guest' => true], function ($r) { /* login, forgot, reset */ });
```

* Path matching: convert `{id}` → `(?P<id>[^/]+)`, anchor with `^…$`.
* Routes starting with `/api/` always respond JSON (errors included).
* Route `role` option is enforced by the router **before** the controller: if the user's role is below the required one → 403.
* Fine-grained checks (is the user a member of *this* project?) are done inside controllers via `Gate`.

### 3.4 URL handling without mod_rewrite

`Helpers::url('/projects/1')` reads `Config::get('app.url_mode')`:

* `rewrite` → `/projects/1`
* `query` → `/index.php?r=/projects/1`

The installer detects which mode works (it makes an HTTP self-request to `/__rewrite_test`) and stores the mode. `Request::path()` reads from `$_GET['r']` when present, else from `REQUEST_URI`. **All links must go through `url()`.**

---

## 4. Database Schema

All tables: `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`. Prefix `{p}` is replaced at runtime.

### 4.1 Entity overview

```
users ──< project_members >── projects ──< columns ──< tasks ──< comments
  │                              │                      │  │
  │                              ├──< labels ──< task_labels (M:N with tasks)
  │                              ├──< webhooks ──< webhook_deliveries
  │                              └──< crm_contacts ──< tasks (crm_contact_id, nullable)
  │                                                     └──< crm_interactions
  ├──< task_activity (actor)
  ├──< notifications (recipient)
  ├──< password_resets
  └──< remember_tokens
settings (key/value, global)
migrations (engine bookkeeping)
```

### 4.2 Table definitions

#### `{p}migrations`
```sql
CREATE TABLE {p}migrations (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version     VARCHAR(64)  NOT NULL,          -- e.g. '0006_create_tasks'
  batch       INT UNSIGNED NOT NULL,
  executed_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}users`
```sql
CREATE TABLE {p}users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(100)  NOT NULL,
  email          VARCHAR(190)  NOT NULL,
  password_hash  VARCHAR(255)  NOT NULL,       -- password_hash(PASSWORD_DEFAULT)
  role           ENUM('admin','collaborator','viewer') NOT NULL DEFAULT 'viewer',
  timezone       VARCHAR(64)   NOT NULL DEFAULT 'UTC',
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  notify_email   TINYINT(1)    NOT NULL DEFAULT 1,  -- user-level opt-out for email notifs
  last_login_at  DATETIME      NULL,
  created_at     DATETIME      NOT NULL,
  updated_at     DATETIME      NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}remember_tokens`
```sql
CREATE TABLE {p}remember_tokens (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  selector   CHAR(24)     NOT NULL,            -- public half, in cookie
  validator_hash CHAR(64) NOT NULL,            -- sha256 of secret half
  expires_at DATETIME     NOT NULL,
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_selector (selector),
  KEY idx_rt_user (user_id),
  CONSTRAINT fk_rt_user FOREIGN KEY (user_id) REFERENCES {p}users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}password_resets`
```sql
CREATE TABLE {p}password_resets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,            -- sha256(raw token sent by email)
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     NULL,
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pr_token (token_hash),
  KEY idx_pr_user (user_id),
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES {p}users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}settings`
```sql
CREATE TABLE {p}settings (
  `key`      VARCHAR(100) NOT NULL,            -- dotted: 'smtp.host', 'app.name'
  `value`    TEXT         NULL,
  is_secret  TINYINT(1)   NOT NULL DEFAULT 0,  -- if 1, value is encrypted (see §7.13)
  updated_at DATETIME     NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
Default keys (seeded): `app.name`, `app.url`, `mail.from_name`, `mail.from_email`, `smtp.enabled`, `smtp.host`, `smtp.port`, `smtp.encryption` (`none|tls|ssl`), `smtp.username`, `smtp.password` (secret), `smtp.timeout`, `notifications.task_assigned`, `notifications.task_moved`, `webhooks.enabled`, `webhooks.timeout`, `mcp.enabled`, `mcp.allow_user_tokens`, `mcp.default_scopes`, `mcp.max_token_days`, `mcp.rate_limit_per_minute`, `mcp.log_retention_days`, `mcp.log_bodies`.

#### `{p}projects`
```sql
CREATE TABLE {p}projects (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150) NOT NULL,
  slug          VARCHAR(160) NOT NULL,
  description   TEXT         NULL,
  type          ENUM('task','crm') NOT NULL DEFAULT 'task',
  currency      CHAR(3)      NOT NULL DEFAULT 'USD',   -- used by CRM mode
  color         CHAR(7)      NOT NULL DEFAULT '#3B82F6',
  is_archived   TINYINT(1)   NOT NULL DEFAULT 0,
  owner_id      INT UNSIGNED NOT NULL,
  created_at    DATETIME     NOT NULL,
  updated_at    DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_projects_slug (slug),
  KEY idx_projects_owner (owner_id),
  KEY idx_projects_type (type),
  CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES {p}users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}project_members`
```sql
CREATE TABLE {p}project_members (
  project_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  -- Per-project override; NULL means "use the user's global role".
  -- Allows e.g. a global collaborator to be a viewer on one project.
  role        ENUM('collaborator','viewer') NULL,
  added_by    INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL,
  PRIMARY KEY (project_id, user_id),
  KEY idx_pm_user (user_id),
  CONSTRAINT fk_pm_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pm_user    FOREIGN KEY (user_id)    REFERENCES {p}users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_pm_added   FOREIGN KEY (added_by)   REFERENCES {p}users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
> Admins are implicit members of every project and are never inserted here.

#### `{p}columns`
```sql
CREATE TABLE {p}columns (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(100) NOT NULL,
  color       CHAR(7)      NOT NULL DEFAULT '#9CA3AF',   -- hex, validated
  position    INT UNSIGNED NOT NULL DEFAULT 0,           -- left→right order
  wip_limit   INT UNSIGNED NULL,                         -- NULL = no limit
  wip_mode    ENUM('soft','hard') NOT NULL DEFAULT 'soft', -- soft = warn+webhook, hard = block move
  is_done     TINYINT(1)   NOT NULL DEFAULT 0,           -- marks "done"/"won" column for metrics
  crm_stage   ENUM('open','won','lost') NOT NULL DEFAULT 'open', -- CRM only; drives win/loss metrics
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_columns_project_pos (project_id, position),
  CONSTRAINT fk_columns_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}tasks`
```sql
CREATE TABLE {p}tasks (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id      INT UNSIGNED NOT NULL,
  column_id       INT UNSIGNED NOT NULL,
  title           VARCHAR(255) NOT NULL,
  description     MEDIUMTEXT   NULL,
  -- Ordering inside a column. Lower = higher on the board = higher priority.
  -- Stored as gapped integers (1000, 2000, 3000…) so a single move usually
  -- updates one row. Renormalised when gap < 2. See §9.3.
  position        INT          NOT NULL DEFAULT 0,
  -- Visual priority badge, independent of position (user-settable)
  priority        ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  assignee_id     INT UNSIGNED NULL,
  creator_id      INT UNSIGNED NOT NULL,
  due_date        DATE         NULL,
  completed_at    DATETIME     NULL,            -- set when moved into an is_done column
  -- ---- CRM-only fields (NULL/0 for task projects) ----
  crm_contact_id  INT UNSIGNED NULL,
  deal_value      DECIMAL(14,2) NULL,           -- expected revenue
  opportunity_cost DECIMAL(14,2) NULL,          -- cost of pursuing / cost of losing
  probability     TINYINT UNSIGNED NULL,        -- 0..100 win probability
  expected_close  DATE         NULL,
  closed_at       DATETIME     NULL,            -- set when moved into won/lost column
  created_at      DATETIME     NOT NULL,
  updated_at      DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_tasks_column_pos (column_id, position),
  KEY idx_tasks_project (project_id),
  KEY idx_tasks_assignee (assignee_id),
  KEY idx_tasks_contact (crm_contact_id),
  KEY idx_tasks_due (due_date),
  CONSTRAINT fk_tasks_project  FOREIGN KEY (project_id)     REFERENCES {p}projects(id)     ON DELETE CASCADE,
  CONSTRAINT fk_tasks_column   FOREIGN KEY (column_id)      REFERENCES {p}columns(id)      ON DELETE CASCADE,
  CONSTRAINT fk_tasks_assignee FOREIGN KEY (assignee_id)    REFERENCES {p}users(id)        ON DELETE SET NULL,
  CONSTRAINT fk_tasks_creator  FOREIGN KEY (creator_id)     REFERENCES {p}users(id)        ON DELETE RESTRICT,
  CONSTRAINT fk_tasks_contact  FOREIGN KEY (crm_contact_id) REFERENCES {p}crm_contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
> Migration order note: `crm_contacts` must be created **before** `tasks`, or the FK must be added in a later migration. The migration list in §2 numbers `crm_contacts` as 0010, after tasks (0006). **Resolution:** migration `0006_create_tasks` creates the table **without** `fk_tasks_contact`; migration `0010_create_crm_contacts` creates its table and then runs `ALTER TABLE {p}tasks ADD CONSTRAINT fk_tasks_contact …`. Its `down()` drops the FK first.

#### `{p}task_activity`
```sql
CREATE TABLE {p}task_activity (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  task_id     INT UNSIGNED NOT NULL,
  actor_id    INT UNSIGNED NULL,
  type        VARCHAR(40)  NOT NULL,   -- 'created','moved','assigned','unassigned','updated','commented','deal_updated'
  -- JSON blob with before/after, e.g. {"from_column":3,"to_column":4} or {"field":"title","from":"a","to":"b"}
  payload     JSON         NULL,       -- use TEXT if MySQL < 5.7.8 (installer checks and migration adapts)
  created_at  DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_activity_task (task_id, created_at),
  CONSTRAINT fk_activity_task  FOREIGN KEY (task_id)  REFERENCES {p}tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_activity_actor FOREIGN KEY (actor_id) REFERENCES {p}users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}comments`
```sql
CREATE TABLE {p}comments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  task_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  body       TEXT         NOT NULL,
  created_at DATETIME     NOT NULL,
  updated_at DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_comments_task (task_id, created_at),
  CONSTRAINT fk_comments_task FOREIGN KEY (task_id) REFERENCES {p}tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES {p}users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}labels` and `{p}task_labels`
```sql
CREATE TABLE {p}labels (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  name       VARCHAR(60)  NOT NULL,
  color      CHAR(7)      NOT NULL DEFAULT '#6B7280',
  created_at DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_labels_project_name (project_id, name),
  CONSTRAINT fk_labels_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE {p}task_labels (
  task_id  INT UNSIGNED NOT NULL,
  label_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (task_id, label_id),
  KEY idx_tl_label (label_id),
  CONSTRAINT fk_tl_task  FOREIGN KEY (task_id)  REFERENCES {p}tasks(id)  ON DELETE CASCADE,
  CONSTRAINT fk_tl_label FOREIGN KEY (label_id) REFERENCES {p}labels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}crm_contacts`
```sql
CREATE TABLE {p}crm_contacts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NOT NULL,
  company     VARCHAR(150) NULL,
  name        VARCHAR(150) NOT NULL,
  email       VARCHAR(190) NULL,
  phone       VARCHAR(50)  NULL,
  notes       TEXT         NULL,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_contacts_project (project_id),
  KEY idx_contacts_email (email),
  CONSTRAINT fk_contacts_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_contacts_creator FOREIGN KEY (created_by) REFERENCES {p}users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}crm_interactions`
```sql
CREATE TABLE {p}crm_interactions (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  task_id      INT UNSIGNED NOT NULL,              -- the deal card
  user_id      INT UNSIGNED NULL,                  -- sales rep who logged it
  type         ENUM('call','email','meeting','note','other') NOT NULL DEFAULT 'note',
  subject      VARCHAR(200) NULL,
  body         TEXT         NULL,
  outcome      ENUM('positive','neutral','negative') NULL,
  duration_min SMALLINT UNSIGNED NULL,             -- calls/meetings
  occurred_at  DATETIME     NOT NULL,              -- when the interaction happened (user-entered)
  next_action  VARCHAR(200) NULL,
  next_action_at DATETIME   NULL,
  created_at   DATETIME     NOT NULL,
  updated_at   DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_inter_task (task_id, occurred_at),
  KEY idx_inter_next (next_action_at),
  CONSTRAINT fk_inter_task FOREIGN KEY (task_id) REFERENCES {p}tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_inter_user FOREIGN KEY (user_id) REFERENCES {p}users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}webhooks`
```sql
CREATE TABLE {p}webhooks (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NULL,          -- NULL = global (fires for all projects)
  name        VARCHAR(100) NOT NULL,
  url         VARCHAR(500) NOT NULL,
  secret      VARCHAR(64)  NOT NULL,      -- used for HMAC-SHA256 signature header
  -- JSON array of event names, e.g. ["task.moved","column.wip_reached"]. "*" = all.
  events      TEXT         NOT NULL,
  -- Optional filter: only fire for transitions into/out of specific columns (JSON or NULL)
  -- {"from_column_id": 3, "to_column_id": 5}  (either may be omitted)
  filters     TEXT         NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_webhooks_project (project_id),
  KEY idx_webhooks_active (is_active),
  CONSTRAINT fk_webhooks_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_webhooks_creator FOREIGN KEY (created_by) REFERENCES {p}users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}webhook_deliveries`
```sql
CREATE TABLE {p}webhook_deliveries (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  webhook_id     INT UNSIGNED NOT NULL,
  event          VARCHAR(60)  NOT NULL,
  payload        MEDIUMTEXT   NOT NULL,     -- JSON sent
  status         ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
  attempts       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  response_code  SMALLINT     NULL,
  response_body  TEXT         NULL,         -- truncated to 4 KB
  error          VARCHAR(500) NULL,
  next_retry_at  DATETIME     NULL,
  created_at     DATETIME     NOT NULL,
  delivered_at   DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_wd_webhook (webhook_id, created_at),
  KEY idx_wd_retry (status, next_retry_at),
  CONSTRAINT fk_wd_webhook FOREIGN KEY (webhook_id) REFERENCES {p}webhooks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}notifications`
```sql
CREATE TABLE {p}notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  type        VARCHAR(40)  NOT NULL,       -- 'task.assigned', 'task.moved', 'comment.added'
  task_id     INT UNSIGNED NULL,
  project_id  INT UNSIGNED NULL,
  message     VARCHAR(255) NOT NULL,       -- pre-rendered short text
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  email_status ENUM('skipped','pending','sent','failed') NOT NULL DEFAULT 'skipped',
  email_error  VARCHAR(255) NULL,
  created_at  DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_notif_user_read (user_id, is_read, created_at),
  KEY idx_notif_email (email_status),
  CONSTRAINT fk_notif_user    FOREIGN KEY (user_id)    REFERENCES {p}users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_notif_task    FOREIGN KEY (task_id)    REFERENCES {p}tasks(id)    ON DELETE CASCADE,
  CONSTRAINT fk_notif_project FOREIGN KEY (project_id) REFERENCES {p}projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4.3 Index rationale (quick reference)

| Index | Serves |
|---|---|
| `tasks(column_id, position)` | Board render: `ORDER BY position` per column; move/renormalise |
| `tasks(project_id)` | Project-wide queries, metrics |
| `columns(project_id, position)` | Column render order |
| `task_activity(task_id, created_at)` | Activity timeline in card modal |
| `crm_interactions(task_id, occurred_at)` | Interaction timeline |
| `notifications(user_id, is_read, created_at)` | Unread badge + list |
| `webhook_deliveries(status, next_retry_at)` | Retry sweep |

---

## 5. Custom Migration System

### 5.1 Design

* Migrations are **PHP classes**, one per file, in `database/migrations/`.
* Filename: `NNNN_snake_description.php`. `NNNN` is a zero-padded sequence; the **filename stem** (`0006_create_tasks`) is the `version` recorded in `{p}migrations`.
* Each file returns an **anonymous class** extending `Joseph\Database\Migration` (avoids class-name collisions and keeps files self-contained):

```php
<?php
declare(strict_types=1);

use Joseph\Database\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->exec("CREATE TABLE {$this->t('tasks')} ( ... )");
    }

    public function down(): void
    {
        $this->exec("DROP TABLE IF EXISTS {$this->t('tasks')}");
    }
};
```

* `Migration` base provides:
  * `protected Database $db` (injected by Migrator)
  * `t(string $name): string` → prefixed, backtick-quoted table name
  * `exec(string $sql): void` → runs raw SQL (for DDL)
  * `hasTable(string)`, `hasColumn(string $table, string $col)` → information_schema helpers for idempotent/defensive migrations
  * `jsonType(): string` → returns `'JSON'` or `'TEXT'` depending on server version (used by task_activity)

### 5.2 `Migrator` algorithm

```
class Migrator {
    __construct(Database $db, string $migrationsDir)

    ensureTable():          CREATE TABLE IF NOT EXISTS {p}migrations …
    available(): string[]   scandir(dir), filter /^\d{4}_[a-z0-9_]+\.php$/, sort natural ascending
    applied(): string[]     SELECT version FROM {p}migrations ORDER BY version
    pending(): string[]     array_diff(available, applied)

    up(?callable $log): int
        ensureTable()
        $batch = (SELECT MAX(batch)) + 1
        foreach pending as $version:
            $migration = require "$dir/$version.php"   // returns anon class instance
            $migration->setDatabase($db)
            $db->beginTransaction()   // NOTE: MySQL DDL auto-commits; transaction only protects
                                      // the bookkeeping INSERT + any DML in the migration.
            try:
                $migration->up()
                INSERT INTO migrations (version, batch, executed_at)
                $db->commit()
                $log("Migrated: $version")
            catch Throwable $e:
                $db->rollBack()
                throw new RuntimeException("Migration $version failed: " . $e->getMessage(), 0, $e)
        return count

    down(int $steps = 1): int
        $lastBatch = SELECT MAX(batch)
        $versions = SELECT version WHERE batch = $lastBatch ORDER BY version DESC
        foreach: require, ->down(), DELETE FROM migrations WHERE version = ?
        (repeat for $steps batches)

    status(): array   [{version, applied: bool, batch?, executed_at?}]
    fresh():          down() all batches then up()   — CLI only, guarded by confirmation
}
```

### 5.3 Entry points

* **Installer** (step 4): `(new Migrator($db, $dir))->up()` then runs `database/seeds/DefaultSettings.php`.
* **CLI**: `php cli/migrate.php status|up|down [--steps=N]|fresh`. Loads config, builds `Database`, runs the Migrator, prints lines. Exit code 1 on failure.
* **Admin UI**: `Settings → System` shows pending migrations (from `status()`) with a "Run pending migrations" button (POST, admin-only, CSRF). This is how upgrades happen on shared hosting with no shell access.
* **Auto-check**: `App::run()` does **not** auto-migrate (too risky). Instead, `Config` stores `app.schema_version` = last applied version at install time; on each admin page load, if `Migrator::pending()` is non-empty (cached in session for 10 minutes), a banner says "Database update required".

### 5.4 Rules for writing migrations

1. Never edit a migration that has shipped. Add a new one.
2. `down()` must fully reverse `up()`.
3. DDL only, except seed data that is schema-dependent (e.g. default settings keys) which goes in `database/seeds/` and is run explicitly.
4. Use `hasTable()/hasColumn()` to make `up()` safe to re-run after a partial failure (since MySQL DDL cannot be rolled back).

---

## 6. Installer Flow (WordPress-style)

`public/install.php` is a **standalone script** (it includes `Autoloader`, `Database`, `Migrator`, `Validator`, `View` manually but does **not** boot `App`). State between steps is kept in `$_SESSION['install']`.

### 6.1 Guard

```
if (file_exists(config/config.php) && !isset($_GET['force'])) {
    show "Joseph is already installed. Delete config/config.php to reinstall." + link to /login
    exit;
}
```
Also: if `config/config.php` exists AND the `{p}users` table has ≥1 admin, `?force` is ignored (prevents takeover). After successful install, the script writes `storage/.installed` and `index.php` additionally checks that file; `install.php` refuses to run if both exist.

### 6.2 Steps

**Step 1 — Requirements check** (`?step=1`)
Table of checks, each ✅/❌:
* PHP ≥ 8.1
* Extensions: `pdo_mysql`, `mbstring`, `json`, `openssl`, `ctype`, `filter`; optional: `curl` (warn if missing: webhooks will use streams)
* Writable: `config/`, `storage/`, `storage/logs`, `storage/sessions`, `storage/cache`
* `allow_url_fopen` or `curl` (one needed for webhooks)
* mod_rewrite detection result (informational)
* Compiled frontend present (the Vite manifest exists) — **warning only**, with the text "Download the release zip from GitHub instead of cloning the repository"
"Continue" is enabled only when all required checks pass.

**Step 2 — Database** (`?step=2`)
Form: host (default `localhost`), port (3306), database name, username, password, table prefix (default `jp_`, regex `^[a-z0-9_]{1,10}$`).
On POST:
1. Try `new PDO(...)`. On failure show error inline, stay on step.
2. `SELECT VERSION()`; require ≥ 5.7 / MariaDB ≥ 10.3.
3. Check that no table named `{prefix}users` exists (else: "Tables already exist with this prefix. Choose another prefix or ?force").
4. Store in session, go to step 3.

**Step 3 — Site settings** (`?step=3`)
Form: app name, app URL (auto-detected from `$_SERVER`, editable), default timezone (select), URL mode (auto-detected: rewrite/query, shown read-only with explanation).
Store in session, go to step 4.

**Step 4 — Admin account** (`?step=4`)
Form: name, email, password (min 10 chars), confirm password.
On POST (this is the **commit** step), in order:
1. Validate.
2. Generate `app.key` = `bin2hex(random_bytes(32))` (used for secret encryption, HMAC of remember tokens).
3. **Write `config/config.php`** from `config.sample.php` template with values substituted (use `var_export` of an array → `<?php return [...]`). Write to `config/config.php.tmp` then `rename()` (atomic).
4. Connect `Database` with that config.
5. `Migrator::up()`.
6. Run `DefaultSettings` seed (app.name, app.url, mail.from_*, smtp.enabled=0, …).
7. Insert admin user (`role='admin'`, `is_active=1`, `password_hash`).
8. Touch `storage/.installed`.
9. Clear `$_SESSION['install']`.
10. If any step 4–8 fails: delete `config/config.php` and show the error with a "Retry" button (user fixes DB and tries again). Tables created by a partial migration run remain; migrations are idempotent via `hasTable()` so retry works.

**Step 5 — Done** (`?step=5`)
Shows: "Installed successfully", a security notice ("For safety, delete `public/install.php`" — plus a button that attempts `unlink()` on itself and reports result), and a "Log in" button.

### 6.3 `config/config.php` shape

```php
<?php
return [
    'app' => [
        'name'     => 'Joseph',
        'url'      => 'https://example.com',
        'url_mode' => 'rewrite',          // 'rewrite' | 'query'
        'key'      => '…64 hex chars…',
        'debug'    => false,
        'timezone' => 'UTC',              // default for new users
    ],
    'db' => [
        'host' => 'localhost', 'port' => 3306, 'name' => 'joseph',
        'user' => 'joseph', 'pass' => 'secret', 'prefix' => 'jp_',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'joseph_sid',
        'lifetime' => 7200,               // seconds of inactivity
        'path'     => __DIR__ . '/../storage/sessions',
    ],
];
```
SMTP and webhook settings are **not** in this file; they live in the `settings` table so the admin UI can edit them.

---

## 7. Core Class / Component Design

Each class below lists its public API. Implement exactly these signatures; add private helpers freely.

### 7.1 `Joseph\Core\Autoloader`
```php
public static function register(string $baseDir): void
// spl_autoload_register: 'Joseph\Core\Database' → {baseDir}/app/Core/Database.php
// Also maps 'Joseph\Database\*' → {baseDir}/database/*
```

### 7.2 `Joseph\Core\Config`
```php
public static function load(string $file): void
public static function get(string $dottedKey, mixed $default = null): mixed
public static function has(string $dottedKey): bool
```

### 7.3 `Joseph\Core\Database`
```php
public function __construct(array $dbConfig)          // builds DSN, PDO with ERRMODE_EXCEPTION, FETCH_ASSOC, emulate=false
public function pdo(): PDO
public function table(string $name): string           // "`jp_users`"
public function query(string $sql, array $params = []): PDOStatement
public function fetchOne(string $sql, array $params = []): ?array
public function fetchAll(string $sql, array $params = []): array
public function fetchColumn(string $sql, array $params = []): mixed
public function insert(string $table, array $data): int        // returns lastInsertId
public function update(string $table, array $data, string $where, array $whereParams): int
public function delete(string $table, string $where, array $params): int
public function beginTransaction(): void
public function commit(): void
public function rollBack(): void
public function transaction(callable $fn): mixed      // wraps fn in begin/commit/rollback
public function serverVersion(): string
```
`insert/update/delete` build SQL with backticked column names from array keys (keys are developer-controlled, never user input) and bind values.

### 7.4 `Joseph\Core\Request`
```php
public function method(): string             // honours _method override for PUT/DELETE in forms
public function path(): string               // normalized, no trailing slash, from ?r= or REQUEST_URI
public function isApi(): bool                // path starts with /api/
public function wantsJson(): bool            // isApi() || Accept: application/json
public function get(string $k, mixed $d = null): mixed
public function post(string $k, mixed $d = null): mixed
public function input(string $k, mixed $d = null): mixed   // POST → JSON body → GET
public function json(): array                // decoded php://input (cached)
public function all(): array
public function header(string $name): ?string
public function ip(): string
public function isSecure(): bool
```

### 7.5 `Joseph\Core\Response`
```php
public static function html(string $body, int $status = 200): self
public static function json(array $data, int $status = 200): self
public static function redirect(string $url, int $status = 302): self
public function withHeader(string $k, string $v): self
public function send(): void
```

### 7.6 `Joseph\Core\Router`
```php
public function get(string $path, array $handler, array $opts = []): void
public function post(string $path, array $handler, array $opts = []): void
public function put(...) / delete(...) / patch(...)
public function group(array $opts, callable $fn): void   // opts: prefix, role, guest
public function dispatch(Request $r, Auth $auth): Response
```

### 7.7 `Joseph\Core\Session`
```php
public static function start(array $cfg): void
public static function get/set/remove/has
public static function flash(string $key, ?string $msg = null): ?string   // set when msg given, else get+clear
public static function regenerate(): void
public static function destroy(): void
```

### 7.8 `Joseph\Core\Csrf`
```php
public static function token(): string      // creates once per session
public static function verify(?string $token): bool   // hash_equals
public static function field(): string      // <input type="hidden" name="_token" …>
```

### 7.9 `Joseph\Core\View`
```php
public function __construct(string $viewsDir)
public function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
public function partial(string $view, array $data = []): string
```
Rendering: `extract($data, EXTR_SKIP)`, `ob_start`, include, `ob_get_clean`. If a layout is given, the view's output is passed as `$content` to the layout. Views receive `$auth` (current user), `$csrf`, `$flash` automatically.

### 7.10 `Joseph\Core\Validator`
```php
public static function make(array $data, array $rules): self
public function fails(): bool
public function errors(): array           // ['field' => 'first error message']
public function validated(): array        // only keys that had rules
```
Rule string syntax: `'title' => 'required|string|max:255'`, `'email' => 'required|email'`, `'role' => 'required|in:admin,collaborator,viewer'`, `'wip_limit' => 'nullable|int|min:1'`, `'color' => 'required|hex_color'`, `'deal_value' => 'nullable|decimal'`, `'due_date' => 'nullable|date'`.

### 7.11 `Joseph\Auth\Auth`
```php
public function __construct(Database $db, Session, Config)
public function boot(): void                               // session user → remember cookie → null
public function user(): ?array
public function id(): ?int
public function check(): bool
public function attempt(string $email, string $password, bool $remember): bool  // rate-limited: 5 fails / 15 min per email+IP (stored in session+cache file)
public function logout(): void
public function loginAs(array $user): void                 // used by installer? No. Used by reset-password flow.
public static function hash(string $pw): string
public static function verify(string $pw, string $hash): bool
```
Remember-me: cookie `joseph_rm` = `selector:validator`; DB stores `selector` + `sha256(validator)`; 30-day expiry; rotated on each use.

### 7.12 `Joseph\Auth\Gate`
```php
public function __construct(Auth $auth, Database $db)
public function isAdmin(): bool
public function canViewProject(int $projectId): bool
public function canEditProject(int $projectId): bool      // collaborator (effective) or admin
public function canManageProject(int $projectId): bool    // owner or admin (settings, members, columns, webhooks)
public function effectiveRole(int $projectId): ?string    // admin | collaborator | viewer | null(not member)
public function authorize(bool $condition, string $msg = 'Forbidden'): void  // throws HttpException(403)
```
`effectiveRole` logic: admin → `admin`; else find membership row; none → `null`; `role` column non-null → that; else user's global role (`collaborator`/`viewer`).

### 7.13 `Joseph\Services\SettingsService`
```php
public function get(string $key, mixed $default = null): mixed   // decrypts if is_secret
public function set(string $key, mixed $value, bool $secret = false): void
public function all(string $prefix = ''): array
public function smtp(): array        // convenience: host, port, encryption, username, password, from…
```
Encryption of secrets: `openssl_encrypt(AES-256-CBC, key = hash('sha256', app.key), iv random 16 bytes)`, stored as `base64(iv . ciphertext)`.

### 7.14 `Joseph\Services\EventBus`
```php
public function on(string $event, callable $listener): void
public function emit(string $event, array $payload): void   // calls each listener; catches+logs listener exceptions so one failing listener never breaks the request
```
Listeners are registered in `App::boot()`:
```php
$bus->on('*', [$webhookDispatcher, 'handle']);
$bus->on('task.assigned', [$notifier, 'onTaskAssigned']);
$bus->on('task.moved',    [$notifier, 'onTaskMoved']);
$bus->on('comment.added', [$notifier, 'onCommentAdded']);
```

### 7.15 `Joseph\Services\HttpClient`
```php
public function post(string $url, string $body, array $headers = [], int $timeoutSec = 5): array
// returns ['ok'=>bool,'status'=>int|null,'body'=>string,'error'=>?string]
// Uses curl if available, else file_get_contents with stream_context_create. Follows no redirects. Verifies TLS.
```

### 7.16 `Joseph\Services\WebhookDispatcher`
```php
public function __construct(Database $db, SettingsService $settings, HttpClient $http, Logger $log)
public function handle(string $event, array $payload): void
    // 1. if settings webhooks.enabled == 0 → return
    // 2. SELECT active webhooks WHERE project_id IS NULL OR project_id = payload.project_id
    // 3. filter: events contains event or "*"; filters JSON matches payload (from_column_id/to_column_id)
    // 4. for each: INSERT webhook_deliveries(pending) → deliver() immediately
public function deliver(int $deliveryId): void
    // builds body = json_encode({event, timestamp, project, data})
    // headers: Content-Type: application/json, X-Joseph-Event, X-Joseph-Delivery, X-Joseph-Signature: sha256=HMAC(secret, body)
    // POST via HttpClient; update row: status, attempts++, response_code, body (4KB), error
    // on failure: next_retry_at = now + (attempts==1 ? 1min : attempts==2 ? 10min : 1h); after 3 attempts → failed
public function retryPending(int $limit = 20): int
    // SELECT WHERE status='pending' AND next_retry_at <= NOW() LIMIT … → deliver()
public function test(int $webhookId): array   // sends event 'webhook.test' synchronously, returns result
```
**Shared-hosting delivery strategy:** deliveries are sent synchronously at the end of the request *after* the response has been flushed (`fastcgi_finish_request()` if available; else `ignore_user_abort(true)` + output flush). Retries run opportunistically: every authenticated page load has a 1-in-20 chance (plus admin pages always) to call `retryPending(5)`. Optionally `cli/cron.php` (webhooks retry + queued emails) can be scheduled by the host's cron panel.

### 7.17 `Joseph\Services\Mailer`
```php
public function __construct(SettingsService $settings, Logger $log)
public function isConfigured(): bool
public function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
public function test(string $toEmail): array    // ['ok'=>bool,'log'=>string] – used by Settings "Send test email"
```
Implementation: raw socket SMTP client.
* `fsockopen` (`ssl://host` when encryption = ssl) with timeout.
* Read greeting; `EHLO`; if `tls` → `STARTTLS` → `stream_socket_enable_crypto(STREAM_CRYPTO_METHOD_TLS_CLIENT)` → `EHLO` again.
* `AUTH LOGIN` (base64 user, base64 pass); fall back to `AUTH PLAIN` if advertised only.
* `MAIL FROM`, `RCPT TO`, `DATA`, headers (`From`, `To`, `Subject` RFC2047-encoded, `Date`, `Message-ID`, `MIME-Version`, `Content-Type: multipart/alternative`), body with text + html parts, dot-stuffing, `.`, `QUIT`.
* Every command/response is appended to an internal transcript (passwords redacted) returned by `test()`.
* If SMTP is disabled in settings, `send()` falls back to PHP `mail()` **only if** `mail.fallback_to_php_mail` setting is 1; otherwise returns false and logs.

### 7.18 `Joseph\Services\NotificationService`
```php
public function onTaskAssigned(string $event, array $p): void
public function onTaskMoved(string $event, array $p): void
public function onCommentAdded(string $event, array $p): void
private function notify(int $userId, string $type, string $message, array $ctx, string $emailView): void
    // 1. skip if userId == actor (don't notify yourself)
    // 2. INSERT notifications (in-app always)
    // 3. if settings notifications.{type} == 1 AND user.notify_email == 1 AND user.email valid AND mailer configured:
    //       render views/emails/{view}.php (html + text), Mailer::send(), update email_status
public function unreadCount(int $userId): int
public function recent(int $userId, int $limit = 20): array
public function markAllRead(int $userId): void
```
Recipients: `task.assigned` → new assignee. `task.moved` → assignee + task creator (deduped). `comment.added` → assignee + creator + previous commenters (deduped, max 10).
Email sending also happens after response flush (same mechanism as webhooks) to keep the UI snappy.

### 7.19 `Joseph\Services\TaskService`, `ColumnService`, `BoardService`, `ProjectService`, `CrmService`
Detailed in §9, §10, §12.

### 7.20 `Joseph\Core\Vite`
```php
public function __construct(string $publicDir, string $buildPath = '/assets/build')
public function tags(): string       // stylesheet <link>, modulepreload <link>s and the entry <script type="module">
public function isBuilt(): bool      // manifest exists and is readable
public function version(): string    // contents of VERSION (fallback 'dev')
```
Behaviour:
* **Production:** reads `public/assets/build/.vite/manifest.json` once per request, resolves the `main.js` entry to its hashed JS file, its CSS files and its imported chunks, and emits the tags. Every URL passes through `asset()` so the `/public` prefix and `url_mode` are honoured.
* **Development:** if `storage/vite.hot` exists **and** `app.debug` is true, it emits the Vite client script and the entry served from the dev server URL stored in that file, enabling hot reload inside PHP-rendered pages. This branch can never run in production because `app.debug` is false there.
* **Missing build:** if `isBuilt()` is false, `layouts/app.php` shows an admin-only banner: "Frontend assets are missing. Deploy the release zip, not the git checkout." Pages still render; only islands stay empty.

### 7.21 `Joseph\Models\Model` (base)
```php
protected static string $table;
public static function find(int $id): ?array
public static function where(string $where, array $params, string $order = 'id ASC'): array
public static function create(array $data): int          // adds created_at
public static function update(int $id, array $data): int // adds updated_at
public static function delete(int $id): int
```
Models are intentionally thin: static methods that take/return arrays. No ORM magic, no relations — joins are written explicitly in Services.

---

## 8. RBAC & Authorization Matrix

| Capability | Admin | Collaborator | Viewer |
|---|:-:|:-:|:-:|
| Log in, view own profile, change own password | ✅ | ✅ | ✅ |
| Create / edit / disable users, change roles | ✅ | ❌ | ❌ |
| Edit global settings (SMTP, general) | ✅ | ❌ | ❌ |
| Manage **global** webhooks | ✅ | ❌ | ❌ |
| Run migrations from UI | ✅ | ❌ | ❌ |
| See all projects | ✅ | only member projects | only member projects |
| Create project (becomes owner) | ✅ | ✅ | ❌ |
| Edit project settings, archive, delete | ✅ | owner only | ❌ |
| Manage project members | ✅ | owner only | ❌ |
| Manage **project** webhooks | ✅ | owner only | ❌ |
| Create / edit / delete / reorder columns, set WIP & color | ✅ | ✅ (effective collaborator) | ❌ |
| Create / edit / delete tasks, move, reorder, assign | ✅ | ✅ (effective collaborator) | ❌ |
| Comment on tasks | ✅ | ✅ | ❌ |
| Log CRM interactions, edit deal fields | ✅ | ✅ | ❌ |
| View board, tasks, activity, CRM data, metrics | ✅ | ✅ | ✅ (member) |

"Effective collaborator" = `Gate::effectiveRole($projectId) === 'collaborator'` (see §7.12 for override logic). A global Collaborator added to a project with `role='viewer'` is read-only there.

**Enforcement points:**
1. Router `role` option for `/admin/*` routes.
2. Every controller action touching a project calls `$this->gate->authorize($this->gate->canViewProject($id))` (or `canEdit`/`canManage`).
3. Views hide buttons the user cannot use (`$canEdit` passed to view / JSON board payload has `permissions: {edit: bool, manage: bool}`), but the **server check is the authority**.

---

## 9. Kanban Core Logic

### 9.1 Project creation (`ProjectService::create`)

```
input: name, type ('task'|'crm'), description, color, currency(if crm)
1. slug = unique slugify(name) (append -2, -3… on collision)
2. INSERT project (owner = current user)
3. INSERT default columns:
     task: Backlog(#9CA3AF), To Do(#3B82F6), In Progress(#F59E0B), Done(#10B981, is_done=1)
     crm:  Lead(#9CA3AF), Contacted(#3B82F6), Proposal(#8B5CF6), Negotiation(#F59E0B),
           Won(#10B981, is_done=1, crm_stage=won), Lost(#EF4444, crm_stage=lost)
   positions 0..n
4. If creator is not admin, INSERT project_members(owner) so listing queries are uniform.
5. emit('project.created')
```

### 9.2 Board payload (`BoardService::load(int $projectId): array`)

Single endpoint `GET /api/projects/{id}/board` returns everything the JS needs:

```json
{
  "project": { "id":1, "name":"…", "type":"task|crm", "currency":"USD", "color":"#…" },
  "permissions": { "edit": true, "manage": false },
  "members": [ { "id":2, "name":"Ana", "initials":"AN" } ],
  "labels":  [ { "id":1, "name":"Bug", "color":"#…" } ],
  "columns": [
    { "id":3, "name":"In Progress", "color":"#F59E0B", "position":2,
      "wip_limit":3, "wip_mode":"soft", "is_done":false, "crm_stage":"open",
      "task_count": 4, "wip_state": "ok|warning|exceeded" }
  ],
  "tasks": [
    { "id":17, "column_id":3, "position":2000, "title":"…", "priority":"high",
      "assignee_id":2, "due_date":"2026-11-10", "label_ids":[1],
      "comment_count":2, "is_overdue":false,
      "deal_value": 1200.00, "probability": 60, "crm_contact": {"id":4,"name":"ACME / John"} }
  ]
}
```
Queries: 1 project, 1 members (join users), 1 labels, 1 columns (+ `COUNT(tasks)` subquery), 1 tasks (`ORDER BY column_id, position`), 1 task_labels, 1 comment counts (`GROUP BY task_id`). Seven queries, no N+1.

### 9.3 Ordering & "priority by drag" (`TaskService::move`)

**Model:** `tasks.position` is a gapped integer. Top of column = lowest position = highest priority.

**Endpoint:** `POST /api/tasks/{id}/move` body `{ "column_id": 3, "before_task_id": 21 | null, "after_task_id": 18 | null }`.
The client sends the IDs of the neighbours at the drop location (null if dropped at top/bottom). The server computes the new position — the client never sends raw positions.

```
move(taskId, toColumnId, beforeId, afterId, actorId):
  transaction:
    task = SELECT … FOR UPDATE
    gate: task.project_id == column.project_id (else 422)
    fromColumnId = task.column_id
    isColumnChange = (fromColumnId != toColumnId)

    if isColumnChange and toColumn.wip_limit !== null and toColumn.wip_mode == 'hard':
        count = COUNT(tasks WHERE column_id = toColumnId)
        if count >= wip_limit → throw HttpException(422, "Column '{name}' has reached its WIP limit ({n})")

    // compute position
    prevPos = afterId  ? SELECT position WHERE id=afterId  AND column_id=toColumnId : null
    nextPos = beforeId ? SELECT position WHERE id=beforeId AND column_id=toColumnId : null
    if prevPos === null and nextPos === null:  newPos = 1000           (empty column)
    elif prevPos === null:                      newPos = nextPos - 1000 (top)
    elif nextPos === null:                      newPos = prevPos + 1000 (bottom)
    else:                                       newPos = intdiv(prevPos + nextPos, 2)

    if (prevPos !== null and nextPos !== null and nextPos - prevPos < 2):
        renormalize(toColumnId)       // UPDATE each task in column to 1000, 2000, … (ORDER BY position, id)
        recompute newPos as above

    UPDATE tasks SET column_id, position, updated_at,
        completed_at = (toColumn.is_done ? NOW() : (fromColumn.is_done ? NULL : completed_at)),
        closed_at    = (project.type == 'crm' and toColumn.crm_stage != 'open' ? NOW() : (toColumn.crm_stage=='open' ? NULL : closed_at))

    if isColumnChange:
        INSERT task_activity(type='moved', payload={from_column_id, to_column_id})
        emit('task.moved', {project_id, task, from_column, to_column, actor_id})
        // WIP checks on destination (soft+hard both emit; hard already blocked exceed)
        newCount = COUNT(tasks in toColumn)
        if toColumn.wip_limit !== null:
            if newCount == wip_limit → emit('column.wip_reached',  {project_id, column, count})
            if newCount >  wip_limit → emit('column.wip_exceeded', {project_id, column, count})
        if project.type == 'crm' and toColumn.crm_stage == 'won'  → emit('deal.won',  …)
        if project.type == 'crm' and toColumn.crm_stage == 'lost' → emit('deal.lost', …)
    else:
        INSERT task_activity(type='reordered', payload={position: newPos})   // no event, no email
  return fresh task row + column counts for both columns
```

Why gapped integers: drag within a column (the "priority" gesture) touches exactly one row in the common case; renormalisation is rare and column-local. Positions are `INT` (signed) so moving to top repeatedly can go negative without issue.

### 9.4 Column operations (`ColumnService`)

* `create(projectId, name, color, wipLimit, wipMode, isDone, crmStage)` → position = MAX+1.
* `update(columnId, …)` — if `wip_limit` lowered below current count, allow it but return `wip_state='exceeded'` (soft) — never reject.
* `reorder(projectId, orderedIds[])` — validate every id belongs to project, `UPDATE position = index` in a transaction.
* `delete(columnId, moveTasksToColumnId|null)` — if column has tasks and no target → 422 "Column is not empty"; if target given → move tasks to bottom of target (append positions), then delete. A project must keep ≥1 column.

### 9.5 Task CRUD

* `create(projectId, columnId, title, …)` → position = (MAX in column) + 1000 (bottom), or top if `?at=top`. Activity `created`. If assignee set → emit `task.assigned`.
* `update(taskId, fields)` — diff each changed field; one activity row per changed field group; assignee change → activity `assigned/unassigned` + emit `task.assigned` (only when new assignee not null and differs).
* `delete(taskId)` — cascade handles children. emit `task.deleted`.
* `addComment(taskId, body)` → activity `commented`, emit `comment.added`.

---

## 10. WIP Limits, Events & Webhooks

### 10.1 WIP semantics

| `wip_mode` | Behaviour when limit reached / exceeded |
|---|---|
| `soft` (default) | Move allowed. Column header turns amber at `count == limit`, red at `count > limit`. Events `column.wip_reached` / `column.wip_exceeded` fire. |
| `hard` | Move into a full column is rejected (422). UI shows toast "WIP limit reached" and snaps the card back. `column.wip_reached` still fires when the count hits the limit. |

Count includes all tasks in the column (no exclusions in v1).

### 10.2 Event catalogue

See Appendix C for payloads. Events: `project.created`, `task.created`, `task.updated`, `task.moved`, `task.assigned`, `task.deleted`, `comment.added`, `column.wip_reached`, `column.wip_exceeded`, `deal.won`, `deal.lost`, `crm.interaction_logged`, `webhook.test`.

### 10.3 Webhook configuration UI

* Admin → Settings → Webhooks (global) and Project → Settings → Webhooks (project-scoped).
* Form: name, URL (must be `http(s)://`, not pointing at private IP ranges — validate with `filter_var` + reject `127.*`, `10.*`, `192.168.*`, `172.16-31.*`, `localhost`), events (checkbox list + "All"), optional transition filter (from column, to column dropdowns — only for project webhooks), active toggle. Secret is auto-generated and shown once with a copy button; can be regenerated.
* Delivery log page per webhook: last 50 deliveries with status, code, time, "Redeliver" button.
* "Send test" button → `WebhookDispatcher::test()` → shows status code & body inline.

### 10.4 Signature verification (documented for receivers, in README)

```
X-Joseph-Signature: sha256=<hex hmac_sha256(secret, raw_body)>
```

---

## 11. SMTP Mailer & Notifications

### 11.1 Settings page (Admin → Settings → Email)

Fields: Enable SMTP (toggle), Host, Port (default 587), Encryption (None / STARTTLS / SSL), Username, Password (write-only; shows "••••" if set, blank keeps existing), From name, From email, Timeout (sec, default 10), Fallback to PHP mail() (toggle), **Send test email to:** [input] [button].

Test button calls `POST /admin/settings/smtp/test` (fetch), which returns the SMTP transcript; it is shown in a `<pre>` for debugging. Settings are saved first, then tested, so what is tested is what is saved.

### 11.2 Notification settings (same page, section "Notifications")

Toggles: "Email when a task is assigned", "Email when a task changes column", "Email on new comment". Users additionally have a personal "Receive email notifications" toggle in their profile.

### 11.3 Email content

`views/emails/layout.php` wraps a simple HTML table layout (inline CSS, 600px, safe for clients). Each template produces both `$html` and `$text`. Subject patterns:
* `[Joseph] You were assigned: {task title}`
* `[Joseph] "{task title}" moved to {column}`
* `[Joseph] New comment on "{task title}"`
* `[Joseph] Reset your password`
* `[Joseph] Your account on {app name}` (welcome, includes a set-password link using the password_resets mechanism — admins never type user passwords)

All emails include a direct link to the task (`{app.url}/projects/{id}/board?task={taskId}`; the Board island opens the modal if `?task=` is present).

---

## 12. CRM Mode

CRM mode **reuses the same board, columns and tasks**. A project with `type='crm'` changes: labels in the UI ("Deals" instead of "Tasks", "Pipeline" instead of "Board", "Stage" instead of "Column"), extra fields on the card and modal, an interactions timeline, and a metrics bar.

### 12.1 Deal card (task) extra fields

`crm_contact_id`, `deal_value`, `opportunity_cost`, `probability`, `expected_close`. Shown in the modal under a "Deal" section; `deal_value` and company/contact shown on the card face. Weighted value = `deal_value * probability / 100`.

### 12.2 Contacts (`CrmContact`)

Minimal contact book per project: company, name, email, phone, notes. The card modal has a contact picker (search by name/company via `GET /api/projects/{id}/contacts?q=`) with "Create new contact" inline.

### 12.3 Interactions (`CrmService::logInteraction`)

`POST /api/tasks/{id}/interactions` body `{type, subject, body, outcome, duration_min, occurred_at, next_action, next_action_at}`.
* Inserts `crm_interactions`, activity `interaction`, emit `crm.interaction_logged`.
* Timeline in modal: newest first, grouped by day, icon per type (📞 ✉️ 🗓️ 📝), outcome badge, "next action" shown highlighted at the top if `next_action_at` is set and in the future (or overdue in red).
* Edit/delete own interactions (collaborator) or any (admin / project owner).

### 12.4 Metrics (`CrmService::pipelineMetrics(projectId)`)

Returned with the board payload as `metrics` when `type='crm'`, and on a dedicated `GET /api/projects/{id}/crm/metrics`:

```json
{
  "currency": "USD",
  "open_deals": 12, "open_value": 48000.00, "weighted_value": 21300.00,
  "won_count_30d": 3, "won_value_30d": 15000.00,
  "lost_count_30d": 2, "lost_value_30d": 4000.00,
  "win_rate_30d": 0.6,
  "avg_deal_value": 5000.00,
  "total_opportunity_cost_open": 3200.00,
  "by_stage": [ {"column_id":5,"name":"Proposal","count":4,"value":16000.00} ],
  "overdue_next_actions": 2
}
```
SQL: aggregate over `tasks JOIN columns` grouped by `crm_stage`/`column_id`, with `closed_at >= NOW() - INTERVAL 30 DAY` for the 30-day figures. Win rate = won / (won + lost) in window, `null` if denominator is 0.

The board page shows a metrics strip above the columns in CRM mode (open value, weighted, won 30d, win rate, overdue follow-ups).

---

## 13. Frontend Architecture (Svelte + Vite)

### 13.1 Principles

* **Islands, not a single-page app.** PHP keeps rendering every page, layout, navigation, form and auth flow. Svelte takes over only the interactive regions: the board, the card modal, settings test buttons, the users table, webhook forms, the notification bell. Routing, auth and RBAC stay entirely server-side, and every page except the board remains usable without JavaScript.
* **One entry, lazy islands.** `frontend/main.js` is the only Vite entry. On page load it finds every element with a `data-island` attribute, dynamically imports the matching component from `frontend/islands/`, parses the `data-props` JSON that PHP wrote, and mounts the component there. Vite code-splits each island into its own chunk, so a settings page never downloads board code.
* **PHP passes data in; Svelte talks to the JSON API.** Initial props are rendered inline so the first paint needs no spinner and no extra request. All mutations go through `lib/api.js` to the endpoints in Appendix A/B. The server response is the source of truth; the island applies it to local state.
* **No TypeScript, no UI library, no CSS framework.** Svelte 5 with runes, scoped component styles, and one global `app.css` holding the design tokens. The toolchain is exactly three dev dependencies: `svelte`, `vite`, `@sveltejs/vite-plugin-svelte`.
* **Runes only.** Use `$state`, `$derived`, `$props`, `$effect`. Do not use legacy `export let` or `$:` syntax. Cross-component shared state lives in `lib/stores.svelte.js` as exported `$state` objects.

### 13.2 Island mounting contract

* PHP view emits a `div` with `data-island="<ComponentName>"` and `data-props` containing JSON encoded with the `JSON_HEX_*` flags and passed through `e()`.
* `layouts/app.php` emits `<meta>` tags for: CSRF token, app URL, `url_mode`, current user id/name/role. `lib/stores.svelte.js` reads them once at startup.
* `Board` receives the full board payload from §9.2 as props. Other islands receive only what they need (for example `SmtpSettings` gets the current settings without the password; `UsersTable` gets the users array).
* Unknown island names log a console warning and are skipped, never thrown.

### 13.3 `lib/api.js`

Exposes `get`, `post`, `patch`, `del`. Each call: prefixes the app URL and honours `url_mode`; sets the `X-CSRF-Token`, `Accept` and `Content-Type` headers; resolves with the `data` object on success; rejects with `{status, error, fields}` on failure; on 401 redirects to the login page.

### 13.4 Board island

`Board.svelte` holds the board state and derives tasks-per-column. It renders one `Column.svelte` per column, which renders one `Card.svelte` per task. The `permissions.edit` flag gates every control; a viewer gets a read-only board with all modal inputs disabled.

**Drag & drop** is a Svelte action in `lib/dnd.js`, used as `use:draggable` on cards and column headers and `use:dropzone` on column bodies and the column strip. It is built on **pointer events** rather than HTML5 drag-and-drop so mouse and touch share one code path (a long-press of 200 ms lifts a card on touch). Behaviour:

1. Pointer down followed by movement past 6 px lifts the card: a fixed-position ghost follows the pointer, the original gets a dragging class, and a placeholder of equal height takes its place.
2. During movement the action finds the dropzone under the pointer, computes the insertion index from pointer Y against card midpoints, and moves the placeholder. If the target column is in `hard` WIP mode, is full, and the card comes from another column, the column shows a blocked state and the placeholder is hidden.
3. On release the action reads the placeholder's neighbours and posts to the move endpoint with `column_id`, `before_task_id` and `after_task_id`. The state is updated optimistically; on rejection it reverts and shows the server error as a toast.
4. On success the task object and both columns' `task_count` and `wip_state` are replaced from the response.
5. Column headers use the same action with a column type and post to the reorder endpoint.

Dragging a card **up or down within its own column** is the "change priority" gesture. It uses the same endpoint and needs no extra UI. The `priority` badge is edited in the modal and is purely informational.

### 13.5 Card modal

`CardModal.svelte` opens on card click or when `?task=ID` is present in the URL on mount. Tabs: **Details**, **Activity** (loaded lazily from the task detail endpoint), and in CRM mode **Deal** and **Interactions**. Each field saves on blur or change by patching only the changed key, then shows a brief "Saved" indicator. `Modal.svelte` traps focus and closes on Escape.

### 13.6 Build pipeline (Vite)

* `vite.config.js` sets the project root to `frontend/`, the output directory to `public/assets/build/`, enables the manifest, uses `frontend/main.js` as the single input, targets ES2020, and empties the output directory on every build.
* A tiny inline Vite plugin writes `storage/vite.hot` (containing the dev server URL) when the dev server starts and removes it on exit. This is how `Joseph\Core\Vite` detects development mode.
* `package.json` has exactly two scripts: `dev` and `build`. It has no runtime `dependencies`, only `devDependencies`.
* Output: the manifest, one hashed entry JS, one hashed CSS file, and one hashed chunk per island plus shared chunks. Hashed names give automatic cache-busting; the manifest is the only file PHP reads.
* **Local development:** run the Vite dev server in one terminal and PHP's built-in server pointed at `public/` in another. With `app.debug` on and `storage/vite.hot` present, pages load from the dev server with hot reload. Without the dev server, PHP serves whatever a previous build left in `public/assets/build/`.

### 13.7 GitHub release workflow

Compiled assets are produced **only in CI**. Developers never commit `public/assets/build/`. The deployable artifact is the zip attached to a GitHub Release. Two workflows:

**`ci.yml`** runs on every push and pull request with two jobs:
1. *PHP lint*: check out, set up PHP at the **minimum supported version**, run `php -l` over `app/`, `database/`, `public/`, `cli/`.
2. *Frontend build*: check out, set up Node 22 with npm cache, `npm ci`, `npm run build`, then assert the manifest file exists. No artifact is uploaded.

**`release.yml`** runs when a tag matching `v*` is pushed and needs `contents: write` permission. Steps, in order:
1. Check out the tagged commit.
2. Set up Node 22 and PHP (minimum version).
3. Lint PHP (same command as CI).
4. `npm ci` then `npm run build`.
5. Write the tag name without the `v` prefix into `VERSION`.
6. Stage a `dist/joseph/` directory by copying the repository while excluding everything listed in `.releaseignore`.
7. Create empty `storage/logs`, `storage/cache`, `storage/sessions` directories inside the staged tree so the zip unpacks with the writable folders already present.
8. Zip the staged tree as `joseph-<tag>.zip` and write a `.sha256` checksum file next to it.
9. Create the GitHub Release for the tag with auto-generated release notes and attach both files.

**`.releaseignore`** excludes: `.git/`, `.github/`, `frontend/`, `node_modules/`, `dist/`, `docs/`, `config/config.php`, the contents of `storage/*`, `storage/vite.hot`, `package.json`, `package-lock.json`, `vite.config.js`, `.releaseignore`, `.gitignore`.

The zip therefore contains `public/` (with the compiled `assets/build/`), `app/`, `views/`, `database/`, `cli/`, `config/config.sample.php`, empty `storage/` folders, `VERSION`, the root `.htaccess` and `index.php` shim, and `README.md`. A user unzips it into their hosting account and opens `install.php`.

**Versioning:** `VERSION` in git always reads `dev`. Admin → System displays the stamped version. Optionally, when the `app.update_check` setting is on, it compares against the latest GitHub release tag using one cached request per day through `HttpClient`. There is no auto-update.

**Release procedure for maintainers:** merge to `main`, create and push a `vX.Y.Z` tag, wait for the workflow, download the zip from the Releases page. Nothing else.

### 13.8 CSS

Design tokens live in `frontend/app.css` as custom properties: `--color-bg`, `--color-surface`, `--color-border`, `--color-text`, `--color-muted`, `--color-primary`, `--color-danger`, `--radius`, `--shadow`, and the spacing scale `--sp-1` to `--sp-8`. Non-island pages (forms, lists, auth) are styled by global classes in the same file. Island internals use Svelte scoped styles. Column colour is applied through an inline custom property on the column root. Responsive rules: the board scrolls horizontally, columns have a 280 px minimum width, and below 768 px the sidebar collapses into a top menu. `public/assets/static/install.css` is a separate committed file because the installer must work before any build is guaranteed to exist.

---

## 14. Security Checklist

Implement all of these; they are not optional.

1. Passwords: `password_hash()` / `password_verify()`, `PASSWORD_DEFAULT`. Minimum 10 chars.
2. Login rate limit: 5 failures per email+IP per 15 min (file cache in `storage/cache/ratelimit-{hash}.json`).
3. Session: `cookie_httponly=1`, `cookie_samesite=Lax`, `cookie_secure` when HTTPS, `use_strict_mode=1`, regenerate ID on login, custom save path.
4. CSRF on every non-GET route (router-level).
5. All SQL via prepared statements; identifiers only from code.
6. All output escaped via `e()`. JSON responses use `json_encode` with `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT` when embedded in HTML.
7. Headers: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: same-origin`, basic CSP `default-src 'self'; script-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'` (inline styles needed for column colours; compiled Svelte needs no `unsafe-eval`). Only when `storage/vite.hot` exists and `app.debug` is true, the dev server origin is added to `script-src` and `connect-src` so hot reload works. That branch never runs in production.
8. Webhook URLs: block private/loopback ranges (SSRF). Resolve hostname and check the IP too.
9. Secrets at rest (SMTP password, webhook secrets are shown once then only HMAC-used) encrypted with app key.
10. `install.php` self-locks (`storage/.installed`), and `.htaccess` denies `config/`, `storage/`, `app/`, `database/` if they end up under the web root.
11. Password reset tokens: 64 hex chars, hashed in DB, 60-minute expiry, single use.
12. Admin cannot disable or demote themselves if they are the last active admin (service-level check).
13. Uploads: none in v1 (removes a whole class of risk).
14. Error pages never leak stack traces unless `app.debug=true`.
15. MCP tokens are stored as SHA-256 hashes and shown exactly once; the endpoint rejects any request with a browser `Origin` header that does not match the app URL; tokens are never accepted in the query string; every tool call runs through `Gate`, so a token can never do more than its user could in the browser.

---

## 15. Shared-Hosting Constraints

| Constraint | Handling |
|---|---|
| Cannot change document root | Ship a root-level `index.php` that does `require __DIR__.'/public/index.php';` and a root `.htaccess` that rewrites everything to `public/`. `asset()` helper prefixes `/public` automatically when `Config app.public_prefix` is set by the installer (detected by comparing `SCRIPT_NAME`). |
| No `mod_rewrite` | `url_mode=query` → `index.php?r=/path`. All links built via `url()`. |
| No shell / no cron | Migrations runnable from admin UI; webhook retries & email sending piggy-back on requests after flush; optional `cli/cron.php` documented for hosts with cron panels. |
| No Composer | Hand-written autoloader; zero PHP dependencies. |
| No Node.js on the host | Svelte is compiled by the GitHub release workflow (§13.7). Users deploy the release zip, which already contains `public/assets/build/`. A bare git checkout deployed without a build shows an admin banner and empty islands, never a fatal error. |
| `max_execution_time` ~30 s | Webhook timeout default 5 s, max 3 webhooks delivered synchronously per request; the rest stay `pending` and are picked up by `retryPending()`. SMTP timeout 10 s. |
| `open_basedir`, no `/tmp` | Sessions in `storage/sessions`, cache in `storage/cache`. |
| Old MySQL without JSON type | `Migration::jsonType()` returns `TEXT`; `payload` columns are always read/written with `json_encode/json_decode` in PHP, never with JSON SQL functions. |
| No `curl` | `HttpClient` falls back to `file_get_contents` with `stream_context_create`. |
| No `fastcgi_finish_request` (Apache mod_php) | `ignore_user_abort(true); ob_end_flush(); flush();` then run post-response jobs; set `Connection: close` + `Content-Length` so the browser stops waiting. |
| Case-sensitive filesystems | Class names and file names match exactly. |
| PHP `mail()` only | Fallback toggle (§7.17). |
| No long-lived connections (MCP) | The MCP endpoint is stateless and answers every request with a single JSON body. It never opens Server-Sent Events streams and never requires a session, so it survives proxies, execution-time limits and process recycling on shared hosts (§17.2). |

---

## 16. Implementation Phases (Roadmap)

Each phase ends with a **checkpoint**: a concrete thing that must work before moving on. Build in this order; later phases depend on earlier ones. Do not skip ahead to the board before auth and migrations are solid.

### Phase 0 — Skeleton, toolchain & CI
**Files:** directory tree (§2), `.gitignore`, `.releaseignore`, `README.md`, `VERSION` (containing `dev`), `config/config.sample.php`, `public/.htaccess`, root `.htaccess`, root `index.php` shim, `app/Core/Helpers.php` (`e()`, `url()`, `asset()`, `redirect()`), `app/Core/Autoloader.php`, `package.json`, `vite.config.js`, `frontend/main.js` (island mounter), `frontend/app.css` (tokens only), one placeholder island `frontend/islands/Hello.svelte`, `.github/workflows/ci.yml`, `.github/workflows/release.yml`.
**Checkpoint:** `php -l` passes on all files; `npm ci && npm run build` produces the manifest under `public/assets/build/`; requesting `/` with no config redirects to `install.php`; pushing tag `v0.0.1` to a test repository produces a GitHub Release with `joseph-v0.0.1.zip` attached, and the zip contains `public/assets/build/` but neither `frontend/` nor `node_modules/`.

### Phase 1 — Core runtime
**Files:** `Config`, `Database`, `Request`, `Response`, `Session`, `Csrf`, `View`, `Validator`, `Logger`, `HttpException`, `Router`, `App`, `Vite`, `routes.php` (with a single `/ping` route), `views/layouts/*` (emitting the meta tags of §13.2 and the Vite tags), `views/errors/*`, global layout and component styles in `frontend/app.css`, `lib/api.js`, `lib/stores.svelte.js`, `ui/Toast.svelte`, `ui/Modal.svelte`.
**Checkpoint:** With a hand-written `config.php`, `/ping` renders a layout page that mounts the `Hello` island from the compiled manifest; with the Vite dev server running and `app.debug` on, editing `Hello.svelte` hot-reloads inside the PHP page; `/api/ping` returns JSON; unknown route → 404 page / JSON; POST without CSRF → 419; deleting `public/assets/build/` shows the "assets missing" banner instead of an error.

### Phase 2 — Migration engine + all migrations
**Files:** `database/Migration.php`, `database/Migrator.php`, all 16 migration files (§4 DDL exactly), `database/seeds/DefaultSettings.php`, `cli/migrate.php`.
**Checkpoint:** `php cli/migrate.php up` creates every table; `status` lists them applied; `down` drops the last batch; `up` again recreates. Running `up` twice is a no-op.

### Phase 3 — Installer
**Files:** `public/install.php`, `views/install/*`, `install.css`.
**Checkpoint:** Fresh DB → walk through 5 steps in a browser → `config/config.php` exists, tables exist, admin row exists, `storage/.installed` exists, `install.php` refuses to run again.

### Phase 4 — Authentication & users
**Files:** `Auth`, `Role`, `Gate`, `Models/User`, `Models/RememberToken`, `Models/PasswordReset`, `AuthController`, `ProfileController`, `UserController` (admin CRUD), `views/auth/*`, `views/users/*`, `views/profile/*`, `partials/topbar.php`, `partials/sidebar.php`, `islands/UsersTable.svelte`.
**Checkpoint:** Login/logout, remember-me survives browser restart, 6th wrong password is rate-limited, admin creates a collaborator and a viewer, viewer cannot open `/admin/users` (403), last admin cannot demote self, forgot-password generates a token (log the link to `storage/logs` since SMTP isn't built yet).

### Phase 5 — Settings & SMTP
**Files:** `SettingsService` (with encryption), `Mailer`, `SettingsController` (general + smtp + test), `views/settings/general.php`, `views/settings/smtp.php`, `islands/SmtpSettings.svelte`.
**Checkpoint:** Admin enters SMTP creds, clicks "Send test", receives the email, transcript shown; password is stored encrypted; forgot-password email now actually sends.

### Phase 6 — Projects & membership
**Files:** `ProjectService`, `Models/Project`, `Models/ProjectMember`, `Models/Column`, `Models/Label`, `ProjectController`, `DashboardController`, `views/dashboard/*`, `views/projects/*`, `islands/ProjectMembers.svelte`.
**Checkpoint:** Collaborator creates a Task project and a CRM project (default columns appear in DB), adds a viewer as member with a per-project role override; dashboard lists only accessible projects; archive hides project.

### Phase 7 — Kanban board (read + columns)
**Files:** `BoardService`, `ColumnService`, `ColumnController`, `BoardController`, `views/board/show.php`, `islands/Board.svelte`, `components/board/Column.svelte`, `Card.svelte` (static render only), `ColumnModal.svelte`, `ui/ColorPicker.svelte`, `ui/Dropdown.svelte`, `ui/ConfirmDialog.svelte`, `lib/dnd.js` (column reorder only at this point).
**Checkpoint:** Board renders columns from JSON; create/rename/recolour/delete columns; set WIP limit and mode; reorder columns by dragging headers; viewer sees no edit controls and API rejects their POSTs with 403.

### Phase 8 — Tasks, drag & drop, priority ordering
**Files:** `TaskService` (create/update/delete/move/renormalize/comments), `Models/Task`, `Models/TaskActivity`, `Models/Comment`, `TaskController`, `lib/dnd.js` (card drag between and within columns, touch long-press), `components/board/CardModal.svelte`, `ui/Avatar.svelte`, `EventBus` (events emitted but no listeners yet).
**Checkpoint:** Create tasks, open modal, edit fields with autosave, assign users, add labels, comment; drag cards between columns and up/down within a column; refresh page and order persists; hard WIP column rejects a 4th card with a toast and snap-back; soft WIP column turns amber/red; activity tab shows moves/assignments.

### Phase 9 — Notifications (in-app + email)
**Files:** `NotificationService`, `Models/Notification`, `NotificationController`, `views/notifications/*`, `views/emails/*`, topbar unread badge, post-response job runner in `App`.
**Checkpoint:** Assigning a task to another user creates an in-app notification and sends an email with a working deep link; moving a task emails assignee + creator (not the actor); per-user and per-admin toggles are respected; response time of the move request is unaffected by SMTP latency.

### Phase 10 — Webhooks
**Files:** `HttpClient`, `WebhookDispatcher`, `Models/Webhook`, `Models/WebhookDelivery`, webhook sections in `SettingsController` and `ProjectController`, `views/settings/webhooks.php`, `webhook-form.php`, `islands/WebhookForm.svelte`, `islands/WebhookDeliveries.svelte`, `cli/cron.php`.
**Checkpoint:** Create a global webhook for `task.moved` + `column.wip_reached` pointing to a request-bin; move a task → delivery row `success` with 2xx; signature header verifies against the secret; a project webhook with `to_column_id` filter fires only for that transition; an unreachable URL → `pending` with `next_retry_at`, then `failed` after 3 attempts; "Send test" works; private IP URL rejected on save.

### Phase 11 — CRM mode
**Files:** `CrmService`, `Models/CrmContact`, `Models/CrmInteraction`, `CrmController`, `components/board/crm/DealFields.svelte`, `ContactPicker.svelte`, `InteractionTimeline.svelte`, `MetricsStrip.svelte`, CRM wording switch (a `labels` map in Board props such as Deal / Stage / Pipeline).
**Checkpoint:** In a CRM project: card shows deal value & contact; modal has Deal and Interactions tabs; log a call with outcome and next action; overdue next action shows red; move deal to Won → `closed_at` set, `deal.won` webhook fires, metrics strip updates (open value, weighted, won 30d, win rate).

### Phase 12 — Hardening & polish
Security checklist (§14) audit, HTTP headers including the dev-only CSP exception, 403/404/500 pages, mobile layout, touch DnD polish, `islands/SystemStatus.svelte` ("Database update required" banner, run-migrations button, version display), `NotificationBell.svelte`, README with install instructions (download the release zip, not the repository), webhook signature docs, and a `docs/CHANGELOG.md`.
**Checkpoint:** Tag `v1.0.0` → the release workflow produces the zip → unzip on a clean shared-hosting-like setup (Apache + mod_php, no shell, no Node, `public/` not the docroot, `url_mode=query`) → full walkthrough from `install.php` to a CRM deal marked Won succeeds end-to-end with hashed asset URLs resolving correctly.

### Phase 13 — MCP server with personal access tokens
**Files:** migrations 0017–0019, `Models/McpToken`, `Models/McpRequest`, everything under `app/Mcp/` (§17), `McpTokenController`, `views/settings/mcp.php`, `views/settings/mcp-log.php`, `views/profile/agents.php`, `islands/McpTokens.svelte`, `islands/McpUsage.svelte`, the `source` field in `task_activity` writes and in webhook payloads, README section "Connecting an AI agent".
**Checkpoint:** Admin enables MCP and creates a token for a collaborator; Claude Code (or any client that sends a bearer header) connects to the endpoint, lists tools, creates a task and moves it; the task's activity shows the collaborator as actor with source "mcp"; the assignee receives the normal email; the webhook payload carries `source: "mcp"`; a viewer's token gets a tool error on write tools but succeeds on reads; a revoked token gets 401; the admin usage page shows the calls per user, per tool and per day; the request log filters by user; a token restricted to project A cannot read project B; exceeding the per-minute limit returns 429 with a `Retry-After` header.

### Phase 14 — OAuth 2.1 for discovery-based MCP clients (optional)
**Files:** `app/Mcp/OAuth/` (metadata, registration, authorize, token endpoints), `views/mcp/consent.php`, migration `0020_create_oauth_clients_and_codes.php`.
**Checkpoint:** A client that only supports the MCP authorization flow (for example a claude.ai custom connector) is pointed at the MCP URL, gets redirected to the Joseph login and consent page, and ends up with a working token that appears in the user's token list with kind "oauth"; refresh works; revoking from the UI invalidates it within one request.

---

## 17. MCP Server (Agent Access)

### 17.1 Goal

Let any AI agent (Claude Code, Claude Desktop, Cursor, a custom script, an automation platform) operate Joseph through the **Model Context Protocol** without a separate service, a daemon, Node, or websockets. The server is part of the same PHP app, lives at one URL, and runs on the same shared hosting. Every call is executed **as a specific Joseph user**, so existing roles, project membership and events apply unchanged, and the admin can see exactly who did what through which agent.

### 17.2 Transport decisions (shared-hosting constraints)

| Decision | Choice | Why |
|---|---|---|
| Transport | MCP **Streamable HTTP**, HTTPS only | The only MCP transport that works over a plain web request. stdio is impossible on a remote host. |
| Endpoint | Single path `/mcp` (or `index.php?r=/mcp` when `url_mode=query`) | Spec requires one endpoint supporting POST and GET. |
| Response style | Always `Content-Type: application/json`, one JSON-RPC message per response | The spec allows a server to answer a POST with a single JSON object instead of an SSE stream. No streaming means no long-lived connection, no buffering problems behind shared-host proxies, no `max_execution_time` risk. |
| GET on the endpoint | Returns **405 Method Not Allowed** | The spec allows servers that do not offer a server-initiated SSE stream. Joseph has no server-initiated messages. |
| DELETE on the endpoint | Returns **405** | No sessions to terminate. |
| Sessions | **Stateless.** No `Mcp-Session-Id` is issued | Every request carries the bearer token, which is all the context needed. Nothing to store between requests. |
| Protocol version | Accept `MCP-Protocol-Version` values `2025-06-18` and `2025-03-26`; reject others with 400; assume `2025-03-26` when the header is absent | Matches the spec's negotiation and backward-compatibility rules. |
| HTTPS | Required. Plain HTTP requests to `/mcp` are refused with 403 and a message, unless `app.debug` is true | Bearer tokens must never travel in clear text. |
| Origin check | If an `Origin` header is present and does not match `app.url`, respond 403 | Spec requirement against DNS rebinding. Agents normally send no Origin; browsers do. |
| CSRF | The `/mcp` route is **exempt** from the session CSRF check | Authentication is the bearer token; there is no cookie session involved. The route also never reads cookies. |
| Rate limit | Per token, sliding window, default 120 requests per minute, configurable; 429 with `Retry-After` | Protects a shared host from a runaway agent loop. |
| Payload size | Reject bodies over 1 MB with 413 | Agents never need more. |

### 17.3 Authentication and identity

Two credential kinds, both resolving to **one Joseph user**:

**Personal access tokens (Phase 13, required).**
* Format `jp_mcp_` + 48 random hex characters. Only the SHA-256 hash is stored. The clear value is displayed once at creation with a copy button.
* Sent as `Authorization: Bearer <token>` on every request. Tokens in the URL are rejected.
* Each token belongs to exactly one user (`user_id`). The MCP request runs with that user loaded into `Auth`, so `Gate`, `Services`, `EventBus`, notifications and webhooks behave exactly as if the user clicked in the browser.
* Who can create them is a policy (§17.5): admins always can, for themselves or **on behalf of any user**; ordinary users can create their own only when the admin allows it.
* Optional restrictions per token: **scopes** (`read`, `write`, `crm`), an **allowed project list** (empty = all projects the user can see), and an **expiry date** capped by `mcp.max_token_days`. A viewer's token effectively has `read` only, regardless of scopes, because `Gate` denies writes.
* Revocation is immediate: the row gets `revoked_at` and the next request returns 401.
* Missing or invalid token → `401` with `WWW-Authenticate: Bearer realm="Joseph MCP"`.

**OAuth 2.1 (Phase 14, optional).** Some hosted clients cannot be given a static header and instead follow the MCP authorization flow: protected-resource metadata, authorization-server metadata, dynamic client registration, authorization code with PKCE, token endpoint, refresh tokens with rotation. Joseph can host this minimal authorization server itself at `/.well-known/oauth-protected-resource`, `/.well-known/oauth-authorization-server`, `/oauth/register`, `/oauth/authorize` (reuses the normal login, then shows a consent page listing the scopes), and `/oauth/token`. Access tokens issued this way are stored in the same `mcp_tokens` table with `kind = 'oauth'`, so usage tracking, revocation and the admin UI are identical. The `resource` parameter must equal the canonical MCP URL, and tokens are only accepted when issued for it. Until Phase 14 ships, the 401 response carries no `resource_metadata` hint and the README lists which clients work with a static bearer header.

### 17.4 Attribution and usage tracking

Every MCP request is attributable to a user and a token at three levels:

1. **Request log** (`mcp_requests`): one row per JSON-RPC request with token, user, method, tool name, target project and task when known, outcome (ok / tool_error / auth_error / rate_limited / protocol_error), duration in milliseconds, client IP, and the client name and version announced in `initialize` (cached per token in `mcp_tokens.last_client`). Request and response bodies are stored only when `mcp.log_bodies` is on, truncated to 8 KB each. Rows older than `mcp.log_retention_days` are pruned opportunistically (same mechanism as webhook retries).
2. **Domain activity** (`task_activity`): migration 0019 adds `source` (`web` | `mcp`) and `mcp_token_id`. Every activity row written during an MCP request is stamped. The card's Activity tab shows a small robot badge and the token name next to the actor, for example "Ana via agent token *Claude Code laptop*".
3. **Outbound events**: webhook payloads and notification emails gain a `source` field (`web` or `mcp`) and, for MCP, the token name. Receivers can filter or route accordingly.

Aggregation views, built from `mcp_requests` with grouped queries:
* **Admin → Settings → Agents**: totals for the last 24 hours, 7 days and 30 days; requests per user; requests per tool; error rate; a per-day bar chart for the selected range; the token list for all users with last-used time and request count; a filterable log (user, token, tool, outcome, date range, project).
* **Profile → Agent access**: the user's own tokens and their own usage, same shape, scoped to their id.
* Optional **daily digest** to admins (uses the existing Mailer) when `mcp.daily_digest` is on: calls per user and any error spikes.

### 17.5 Configuration (global, by admin) and self-service (by user)

Settings table keys, all editable on **Admin → Settings → Agents**:

| Key | Default | Meaning |
|---|---|---|
| `mcp.enabled` | `0` | Master switch. When off, `/mcp` answers 404 and the well-known endpoints disappear. |
| `mcp.allow_user_tokens` | `0` | Whether collaborators and viewers may create their own tokens. Admins can always create tokens for anyone. |
| `mcp.default_scopes` | `read,write` | Scopes pre-selected in the create form. |
| `mcp.max_token_days` | `365` | Upper bound for expiry; `0` means tokens may be non-expiring. |
| `mcp.rate_limit_per_minute` | `120` | Per-token limit. |
| `mcp.log_retention_days` | `90` | Request log pruning horizon. |
| `mcp.log_bodies` | `0` | Store truncated request/response bodies for debugging. |
| `mcp.daily_digest` | `0` | Email admins a daily usage summary. |

Self-service page **Profile → Agent access** (visible only when `mcp.enabled` and `mcp.allow_user_tokens`, or always for admins): create a token (name, scopes, projects, expiry), see the secret once, revoke, view own usage.

Admin token management additionally supports creating a token **on behalf of** another user, which is the recommended way to give an automation its own identity: create a dedicated user such as "Sales bot" with role collaborator, then issue its token. All actions then appear under that user, never under the admin.

### 17.6 Request lifecycle inside `McpController`

1. Refuse if `mcp.enabled` is off (404) or the request is not HTTPS (403).
2. Validate `Origin` if present; validate `MCP-Protocol-Version`; require `Accept` to include `application/json`.
3. `McpAuth::resolve()` reads the bearer token, hashes it, loads the token row joined to the user, checks `revoked_at`, `expires_at`, `is_active` on the user. Failure → 401, logged with outcome `auth_error` and no user.
4. `RateLimiter::hit(tokenId)`; over limit → 429, logged.
5. `JsonRpc::parse()` the single body message. Batches are rejected (the current spec removed them). Malformed → JSON-RPC error `-32700`/`-32600` with HTTP 400.
6. Notifications (`notifications/initialized`, `notifications/cancelled`) → HTTP 202 with empty body.
7. Build `McpContext` (user, token, scopes, allowed projects, client info) and set the user into `Auth` for the remainder of the request so every service sees a normal logged-in user.
8. `McpServer::handle(method, params, ctx)` dispatches:
   * `initialize` → server info (`name: "joseph"`, `version` from `VERSION`), negotiated protocol version, capabilities `{ tools: {}, resources: {}, prompts: {} }`, and an `instructions` string summarizing what the server is for and which project types exist. Records client name/version on the token row.
   * `ping` → empty result.
   * `tools/list` → every tool whose required scope is included in the token's scopes; each with name, description, JSON input schema, and annotations (`readOnlyHint`, `destructiveHint`, `idempotentHint`).
   * `tools/call` → `ToolRegistry::call()`: validate arguments against the tool's schema (`-32602` on mismatch), check scope, then invoke. Domain failures (`HttpException` 403/404/422 from services) become a **tool result with `isError: true`** and a human-readable message, not a JSON-RPC error, so the agent can read and recover. Unexpected exceptions become `-32603` and are logged with a stack trace.
   * `resources/list` → one resource per project the user can see: `joseph://projects/{id}` (JSON board snapshot) and `joseph://projects/{id}/metrics` for CRM projects.
   * `resources/read` → the board payload of §9.2 or the metrics of §12.4, as `application/json` text.
   * `prompts/list` → two prompts: `daily_standup` (summarize what moved in a project since yesterday) and `pipeline_review` (CRM: list stale deals and overdue next actions). `prompts/get` fills them with live data.
   * Unknown method → `-32601`.
9. `McpLogger::record()` writes the request row with duration and outcome, then the JSON response is sent.

Tool handlers never contain business logic. Each one maps arguments to a call on `ProjectService`, `BoardService`, `TaskService`, `ColumnService` or `CrmService` and formats the return value as text content (a compact JSON document) plus, where useful, a short natural-language line first. This guarantees that the browser UI and agents can never diverge in behaviour or permissions.

### 17.7 Database additions

#### `{p}mcp_tokens`
```sql
CREATE TABLE {p}mcp_tokens (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  created_by    INT UNSIGNED NULL,             -- admin who issued it on behalf, or same as user_id
  name          VARCHAR(100) NOT NULL,         -- "Claude Code laptop", "Zapier sales bot"
  kind          ENUM('pat','oauth') NOT NULL DEFAULT 'pat',
  token_hash    CHAR(64)     NOT NULL,         -- sha256 of the clear token
  token_prefix  CHAR(12)     NOT NULL,         -- first chars shown in lists for recognition
  scopes        VARCHAR(100) NOT NULL DEFAULT 'read,write',
  project_ids   TEXT         NULL,             -- JSON array or NULL = all accessible projects
  oauth_client_id VARCHAR(100) NULL,           -- Phase 14
  refresh_hash  CHAR(64)     NULL,             -- Phase 14
  last_client   VARCHAR(150) NULL,             -- "claude-code/2.1.0" from initialize
  last_used_at  DATETIME     NULL,
  last_ip       VARCHAR(45)  NULL,
  request_count INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at    DATETIME     NULL,
  revoked_at    DATETIME     NULL,
  created_at    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mcp_token_hash (token_hash),
  KEY idx_mcp_tokens_user (user_id),
  CONSTRAINT fk_mcp_tokens_user    FOREIGN KEY (user_id)    REFERENCES {p}users(id) ON DELETE CASCADE,
  CONSTRAINT fk_mcp_tokens_creator FOREIGN KEY (created_by) REFERENCES {p}users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### `{p}mcp_requests`
```sql
CREATE TABLE {p}mcp_requests (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_id     INT UNSIGNED NULL,              -- NULL when auth failed
  user_id      INT UNSIGNED NULL,
  method       VARCHAR(40)  NOT NULL,          -- 'tools/call', 'initialize', ...
  tool_name    VARCHAR(60)  NULL,              -- for tools/call
  project_id   INT UNSIGNED NULL,
  task_id      INT UNSIGNED NULL,
  outcome      ENUM('ok','tool_error','auth_error','rate_limited','protocol_error','server_error') NOT NULL,
  error_message VARCHAR(255) NULL,
  duration_ms  INT UNSIGNED NOT NULL DEFAULT 0,
  ip           VARCHAR(45)  NULL,
  client       VARCHAR(150) NULL,
  request_body  TEXT NULL,                     -- only when mcp.log_bodies = 1, truncated 8 KB
  response_body TEXT NULL,
  created_at   DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_mcpreq_user_time (user_id, created_at),
  KEY idx_mcpreq_token_time (token_id, created_at),
  KEY idx_mcpreq_tool (tool_name, created_at),
  KEY idx_mcpreq_time (created_at),
  CONSTRAINT fk_mcpreq_token FOREIGN KEY (token_id) REFERENCES {p}mcp_tokens(id) ON DELETE SET NULL,
  CONSTRAINT fk_mcpreq_user  FOREIGN KEY (user_id)  REFERENCES {p}users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
Project and task foreign keys are deliberately omitted so the log survives deletions.

#### Migration `0019_add_source_to_task_activity`
Adds `source ENUM('web','mcp') NOT NULL DEFAULT 'web'` and `mcp_token_id INT UNSIGNED NULL` (FK to `mcp_tokens`, `ON DELETE SET NULL`) to `{p}task_activity`. Its `down()` drops the FK and both columns. This migration also serves as the first real test of the upgrade path on an already-installed site.

### 17.8 Core classes

```php
// Joseph\Mcp\McpAuth
public function resolve(Request $r): McpContext        // throws HttpException(401) on failure
// Joseph\Mcp\McpServer
public function handle(string $method, array $params, McpContext $ctx): array   // JSON-RPC result
// Joseph\Mcp\ToolRegistry
public function all(McpContext $ctx): array            // tools visible for these scopes
public function call(string $name, array $args, McpContext $ctx): array   // MCP tool result shape
// Joseph\Mcp\Tool (abstract)
abstract public function name(): string;
abstract public function description(): string;
abstract public function inputSchema(): array;         // JSON Schema object
public function annotations(): array;                   // readOnlyHint etc. (default: read-only false)
public function requiredScope(): string;                // 'read' | 'write' | 'crm'
abstract public function handle(array $args, McpContext $ctx): array;   // returns ['text' => ..., 'data' => [...]]
// Joseph\Mcp\McpLogger
public function record(McpContext|null $ctx, string $method, ?string $tool, string $outcome, int $ms, array $extra): void
public function usageByUser(DateTime $from, DateTime $to): array
public function usageByTool(...): array
public function usagePerDay(...): array
public function prune(int $days): int
// Joseph\Mcp\RateLimiter
public function hit(int $tokenId, int $limitPerMinute): ?int   // returns seconds to wait, or null if allowed
```

### 17.9 Client setup (what the README will say)

* **URL:** `https://your-site.example/mcp` (or `https://your-site.example/index.php?r=/mcp` without rewrite).
* **Header:** `Authorization: Bearer jp_mcp_…`.
* Claude Code: `claude mcp add --transport http joseph https://your-site.example/mcp --header "Authorization: Bearer jp_mcp_…"`.
* Other clients: any client that supports Streamable HTTP with a custom header. Clients that require the OAuth discovery flow need Phase 14.
* The README includes a short list of example instructions an agent can be given, such as "Move every task assigned to me that is overdue into the Blocked column and comment why".

---

## Appendix A — Route Table

`[G]` = guest only, `[A]` = admin role required at router, `[J]` = JSON. All others require login; project-level permission is checked in the controller.

| Method | Path | Controller@action | Notes |
|---|---|---|---|
| GET | `/login` | Auth@showLogin | [G] |
| POST | `/login` | Auth@login | [G] |
| POST | `/logout` | Auth@logout | |
| GET | `/forgot-password` | Auth@showForgot | [G] |
| POST | `/forgot-password` | Auth@sendReset | [G] |
| GET | `/reset-password/{token}` | Auth@showReset | [G] |
| POST | `/reset-password` | Auth@reset | [G] |
| GET | `/` | Dashboard@index | |
| GET | `/profile` | Profile@edit | |
| POST | `/profile` | Profile@update | |
| GET | `/notifications` | Notification@index | |
| POST | `/notifications/read-all` | Notification@readAll | |
| GET | `/api/notifications/unread-count` | Notification@unreadCount | [J] |
| GET | `/projects` | Project@index | |
| GET | `/projects/create` | Project@create | collaborator+ |
| POST | `/projects` | Project@store | collaborator+ |
| GET | `/projects/{id}` | Board@show | board page |
| GET | `/projects/{id}/edit` | Project@edit | manage |
| POST | `/projects/{id}` | Project@update | manage |
| POST | `/projects/{id}/archive` | Project@archive | manage |
| POST | `/projects/{id}/delete` | Project@destroy | manage |
| GET | `/projects/{id}/members` | Project@members | manage |
| POST | `/projects/{id}/members` | Project@addMember | manage |
| POST | `/projects/{id}/members/{userId}/remove` | Project@removeMember | manage |
| GET | `/projects/{id}/webhooks` | Project@webhooks | manage |
| POST | `/projects/{id}/webhooks` | Project@storeWebhook | manage |
| POST | `/projects/{id}/webhooks/{wid}` | Project@updateWebhook | manage |
| POST | `/projects/{id}/webhooks/{wid}/delete` | Project@deleteWebhook | manage |
| GET | `/api/projects/{id}/board` | Board@data | [J] view |
| POST | `/api/projects/{id}/columns` | Column@store | [J] edit |
| PATCH | `/api/columns/{id}` | Column@update | [J] edit |
| DELETE | `/api/columns/{id}` | Column@destroy | [J] edit, body `{move_to}` |
| POST | `/api/projects/{id}/columns/reorder` | Column@reorder | [J] edit |
| POST | `/api/projects/{id}/tasks` | Task@store | [J] edit |
| GET | `/api/tasks/{id}` | Task@show | [J] view, full detail + activity |
| PATCH | `/api/tasks/{id}` | Task@update | [J] edit |
| DELETE | `/api/tasks/{id}` | Task@destroy | [J] edit |
| POST | `/api/tasks/{id}/move` | Task@move | [J] edit |
| POST | `/api/tasks/{id}/comments` | Task@comment | [J] edit |
| POST | `/api/projects/{id}/labels` | Task@storeLabel | [J] edit |
| GET | `/api/projects/{id}/contacts` | Crm@contacts | [J] view, `?q=` |
| POST | `/api/projects/{id}/contacts` | Crm@storeContact | [J] edit |
| GET | `/api/tasks/{id}/interactions` | Crm@interactions | [J] view |
| POST | `/api/tasks/{id}/interactions` | Crm@storeInteraction | [J] edit |
| PATCH | `/api/interactions/{id}` | Crm@updateInteraction | [J] edit |
| DELETE | `/api/interactions/{id}` | Crm@deleteInteraction | [J] edit |
| GET | `/api/projects/{id}/crm/metrics` | Crm@metrics | [J] view |
| GET | `/admin/users` | User@index | [A] |
| GET | `/admin/users/create` | User@create | [A] |
| POST | `/admin/users` | User@store | [A] |
| GET | `/admin/users/{id}/edit` | User@edit | [A] |
| POST | `/admin/users/{id}` | User@update | [A] |
| POST | `/admin/users/{id}/toggle` | User@toggleActive | [A] |
| GET | `/admin/settings` | Settings@general | [A] |
| POST | `/admin/settings` | Settings@saveGeneral | [A] |
| GET | `/admin/settings/smtp` | Settings@smtp | [A] |
| POST | `/admin/settings/smtp` | Settings@saveSmtp | [A] |
| POST | `/admin/settings/smtp/test` | Settings@testSmtp | [A][J] |
| GET | `/admin/settings/webhooks` | Settings@webhooks | [A] |
| POST | `/admin/settings/webhooks` | Settings@storeWebhook | [A] |
| POST | `/admin/settings/webhooks/{id}` | Settings@updateWebhook | [A] |
| POST | `/admin/settings/webhooks/{id}/delete` | Settings@deleteWebhook | [A] |
| POST | `/admin/settings/webhooks/{id}/test` | Settings@testWebhook | [A][J] |
| GET | `/admin/settings/webhooks/{id}/deliveries` | Settings@deliveries | [A] |
| POST | `/admin/deliveries/{id}/redeliver` | Settings@redeliver | [A][J] |
| GET | `/admin/system` | Settings@system | [A] migrations status |
| POST | `/admin/system/migrate` | Settings@migrate | [A] |
| POST | `/mcp` | Mcp@handle | bearer auth, CSRF-exempt, JSON only (§17) |
| GET | `/mcp` | Mcp@methodNotAllowed | 405 |
| DELETE | `/mcp` | Mcp@methodNotAllowed | 405 |
| GET | `/profile/agents` | McpToken@mine | own tokens + usage |
| POST | `/api/mcp-tokens` | McpToken@store | [J] self (if allowed) or admin for any user |
| POST | `/api/mcp-tokens/{id}/revoke` | McpToken@revoke | [J] owner or admin |
| GET | `/api/mcp-usage` | McpToken@usage | [J] own usage; admin may pass `user_id`, `token_id`, `tool`, `from`, `to` |
| GET | `/admin/settings/mcp` | Settings@mcp | [A] policy settings, all tokens, usage overview |
| POST | `/admin/settings/mcp` | Settings@saveMcp | [A] |
| GET | `/admin/settings/mcp/log` | Settings@mcpLog | [A] filterable request log |
| GET | `/.well-known/oauth-protected-resource` | OAuth@resourceMetadata | Phase 14 |
| GET | `/.well-known/oauth-authorization-server` | OAuth@serverMetadata | Phase 14 |
| POST | `/oauth/register` | OAuth@register | Phase 14 |
| GET/POST | `/oauth/authorize` | OAuth@authorize | Phase 14, login + consent |
| POST | `/oauth/token` | OAuth@token | Phase 14 |

---

## Appendix B — JSON API Contracts

**Common error shape**
```json
{ "ok": false, "error": "Validation failed", "fields": { "title": "Title is required" } }
```
Status codes: 400 malformed JSON, 401 not logged in, 403 forbidden, 404 not found, 419 CSRF, 422 validation/business rule, 500 server.

**`POST /api/projects/{id}/tasks`**
```json
{ "column_id": 3, "title": "Write spec", "description": "", "assignee_id": 2,
  "priority": "high", "due_date": "2026-11-20", "label_ids": [1], "at": "bottom" }
→ { "ok": true, "data": { "task": {…board task shape…}, "column": { "id":3, "task_count":5, "wip_state":"ok" } } }
```

**`POST /api/tasks/{id}/move`**
```json
{ "column_id": 4, "before_task_id": null, "after_task_id": 22 }
→ { "ok": true, "data": { "task": {…}, "columns": [ {"id":3,"task_count":4,"wip_state":"ok"}, {"id":4,"task_count":3,"wip_state":"warning"} ] } }
422 → { "ok": false, "error": "Column 'In Progress' has reached its WIP limit (3)" }
```

**`PATCH /api/tasks/{id}`** — any subset of: `title, description, assignee_id, priority, due_date, column_id, label_ids, crm_contact_id, deal_value, opportunity_cost, probability, expected_close`.
Returns updated task.

**`GET /api/tasks/{id}`**
```json
{ "ok": true, "data": { "task": {…}, "comments": [ {"id":1,"user":{"id":2,"name":"Ana"},"body":"…","created_at":"…"} ],
  "activity": [ {"id":9,"type":"moved","actor":{"id":2,"name":"Ana"},"payload":{"from_column_id":3,"to_column_id":4},"created_at":"…"} ],
  "interactions": [ … ] } }
```

**`POST /api/projects/{id}/columns`**
```json
{ "name": "Review", "color": "#8B5CF6", "wip_limit": 2, "wip_mode": "soft", "is_done": false, "crm_stage": "open" }
```

**`POST /api/tasks/{id}/interactions`**
```json
{ "type": "call", "subject": "Follow-up", "body": "Discussed pricing", "outcome": "positive",
  "duration_min": 20, "occurred_at": "2026-11-03 14:30:00", "next_action": "Send proposal", "next_action_at": "2026-11-05 09:00:00" }
```

---

## Appendix C — Event Catalogue & Webhook Payloads

Every webhook body:
```json
{
  "event": "task.moved",
  "timestamp": "2026-11-03T15:04:05Z",
  "delivery_id": 123,
  "project": { "id": 1, "name": "Website", "type": "task" },
  "actor": { "id": 2, "name": "Ana" },
  "source": "web",
  "agent_token": null,
  "data": { …event-specific… }
}
```

| Event | `data` |
|---|---|
| `project.created` | `{ project }` |
| `task.created` | `{ task, column }` |
| `task.updated` | `{ task, changes: { field: {from,to} } }` |
| `task.moved` | `{ task, from_column: {id,name}, to_column: {id,name,task_count,wip_limit} }` |
| `task.assigned` | `{ task, assignee: {id,name,email}, previous_assignee_id }` |
| `task.deleted` | `{ task_id, title, column_id }` |
| `comment.added` | `{ task, comment: {id, body, user} }` |
| `column.wip_reached` | `{ column: {id,name,wip_limit,wip_mode}, task_count }` |
| `column.wip_exceeded` | `{ column: {…}, task_count }` |
| `deal.won` / `deal.lost` | `{ task (deal), deal_value, probability, contact, column }` |
| `crm.interaction_logged` | `{ task, interaction }` |
| `webhook.test` | `{ message: "Test delivery from Joseph" }` |

`task` object in payloads = the board task shape (§9.2) plus `description` and `url`. `source` is `web` or `mcp`; when `mcp`, `agent_token` carries `{ id, name }` of the token used (§17.4).

---

## Appendix D — Email Templates

| Template | Trigger | Variables |
|---|---|---|
| `welcome.php` | Admin creates user | `name, app_name, set_password_url` |
| `password-reset.php` | Forgot password | `name, reset_url, expires_minutes` |
| `task-assigned.php` | `task.assigned` | `name, actor_name, task_title, project_name, column_name, due_date, task_url` |
| `task-moved.php` | `task.moved` | `name, actor_name, task_title, project_name, from_column, to_column, task_url` |
| `comment-added.php` | `comment.added` | `name, actor_name, task_title, comment_excerpt, task_url` |

Each template file sets two variables for the layout: `$subject` and `$text`, and echoes the HTML body. `Mailer` is handed both parts.

---

## Appendix E — MCP Tool Catalogue

All tools take a JSON object. IDs are integers. Every tool that targets a project first checks `Gate::canViewProject` (and `canEditProject` for writes) and the token's allowed project list. Results are returned as a text content block containing JSON, preceded by one plain sentence.

| Tool | Scope | Annotations | Input | Returns |
|---|---|---|---|---|
| `whoami` | read | read-only | none | user id, name, role, scopes, allowed projects |
| `list_projects` | read | read-only | `type?` (`task`\|`crm`), `include_archived?` | projects the user can see with type, column names, counts |
| `get_board` | read | read-only | `project_id` | the §9.2 board payload |
| `list_columns` | read | read-only | `project_id` | columns with WIP info and counts |
| `search_tasks` | read | read-only | `project_id?`, `query?`, `assignee_id?`, `column_id?`, `priority?`, `due_before?`, `overdue?`, `limit?` (max 100) | matching tasks |
| `get_task` | read | read-only | `task_id` | task, comments, activity, interactions (CRM) |
| `list_members` | read | read-only | `project_id` | members with effective role |
| `create_task` | write | — | `project_id`, `title`, `column_id?`, `description?`, `assignee_id?`, `priority?`, `due_date?`, `label_ids?`, `at?` | created task |
| `update_task` | write | idempotent | `task_id` + any editable fields of `PATCH /api/tasks/{id}` | updated task |
| `move_task` | write | — | `task_id`, `column_id`, `position?` (`top`\|`bottom`\|`after:<task_id>`) | task + both columns' WIP state; WIP hard-limit rejection is returned as a tool error |
| `assign_task` | write | idempotent | `task_id`, `assignee_id` (null to unassign) | updated task |
| `add_comment` | write | — | `task_id`, `body` | comment |
| `create_column` | write | — | `project_id`, `name`, `color?`, `wip_limit?`, `wip_mode?`, `is_done?`, `crm_stage?` | column |
| `list_contacts` | crm | read-only | `project_id`, `query?` | contacts |
| `create_contact` | crm | — | `project_id`, `name`, `company?`, `email?`, `phone?`, `notes?` | contact |
| `log_interaction` | crm | — | `task_id`, `type`, `subject?`, `body?`, `outcome?`, `duration_min?`, `occurred_at?`, `next_action?`, `next_action_at?` | interaction |
| `list_interactions` | crm | read-only | `task_id` | interactions newest first |
| `get_pipeline_metrics` | crm | read-only | `project_id` | the §12.4 metrics object |

Deliberately **not** exposed in v1: deleting projects, columns or tasks, user management, settings, webhooks, and token management. Destructive actions stay in the browser UI. Adding a tool later is one class in `app/Mcp/Tools/` plus a row in this table.

---

*End of blueprint.*
