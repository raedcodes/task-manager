# Task Manager: Interview Project Brief

**Full Stack Developer interview** · Based on commit `50a7837`, 25 December 2026

> **How to read this.** Everything here was checked in the source code unless it is tagged. **[Assumption]** marks a reasonable interpretation that the code does not state. **[Not implemented]** marks something the project does not have. File references use `file:line`.

## 1. Project overview

**What it does.** A web app for organising tasks into projects and ranking them by dragging. Each project has its own order: 1, 2, 3 and so on, with 1 at the top.

**Problem it solves.** [Assumption] A plain to-do list does not show what to work on first. This app keeps one clear, ordered list per project.

**Main features**

- Create, edit and delete tasks, and move a task to another project
- Create and delete projects (deleting one also deletes its tasks)
- View all tasks grouped by project, or open a single project
- Drag tasks to reorder them, saved without a page reload

**User roles.** [Not implemented] There are no users, login or roles. Anyone who can open the app can use every feature.

| Technology | Version | Why it is used here |
| --- | --- | --- |
| PHP / Laravel | 8.3+ / 12.78 | Routing, validation, ORM, migrations and CSRF protection in one framework |
| MySQL | 8 | Relational data, foreign keys and row locks |
| Blade | with Laravel | Server-rendered pages, so no separate frontend app is needed |
| Tailwind CSS / Vite | 4.3 / 7.3 | Styling in the templates / bundles CSS and JavaScript |
| SortableJS / Axios | 1.15 / 1.22 | Drag and drop / sends the new order in the background |
| Pest | 3.8 | Automated feature tests |

The versions come from the installed packages. The reasons are [Assumption]: they describe the role each tool plays in the code.

## 2. System architecture

It is a **server-rendered monolith**: one Laravel app handles the pages, logic and data. JavaScript is used only where it adds something, mainly drag and drop.

```mermaid
flowchart LR
  B[Browser: Blade HTML, tasks.js] -->|HTTP| R[routes/web.php]
  R --> F[Form Requests: validation]
  F --> C[Controllers]
  C --> S[Services]
  S --> A[ReorderTasks action]
  S --> M[Models and events]
  A --> M
  M --> D[(MySQL)]
  C -->|HTML, redirect or 204| B
```

**Two ways the frontend talks to the backend**

| | Forms and links | Drag and drop |
| --- | --- | --- |
| Sent by | The browser | Axios, in `resources/js/tasks.js:23` |
| Response | HTML page or a redirect | `204 No Content` |
| Page reload | Yes | No |

**Request lifecycle, using "Add task"**

1. The form sends `POST /tasks` with a CSRF token.
2. `routes/web.php:12` matches it to `TaskController@store`.
3. `TaskRequest` validates the input **before** the controller method runs.
4. The controller calls `TaskService::createTask()`.
5. The service opens a transaction, locks the project and saves the task.
6. The `creating` event in `Task.php:33` sets the priority.
7. The controller redirects to the project page with a one-time "Task created." message.

This is the **Post/Redirect/Get** pattern: refreshing the page does not submit the form again.

## 3. Backend deep dive

| Folder or file | Responsibility |
| --- | --- |
| `routes/web.php` | All application routes |
| `app/Http/Controllers/` | Take the request, call a service, return a response |
| `app/Http/Requests/` | Validation rules |
| `app/Services/` | Task and project operations, transactions and locks |
| `app/Actions/ReorderTasks.php` | The reordering algorithm |
| `app/Models/` | Relationships, query scopes and priority rules |

**Design patterns**

- **Service layer:** `TaskService` and `ProjectService` keep controllers thin.
- **Action class:** `ReorderTasks` does one job through `handle()`.
- **Dependency injection:** services arrive through constructors (`TaskController.php:17`).
- **Model events:** `Task::booted()` maintains priorities automatically (`Task.php:30`).
- **Query scopes:** `inProject()` and `ordered()` are reusable query parts (`Task.php:75-83`).
- **Route model binding:** `{project}` in the URL becomes a `Project` object, or a 404.

**Routes and REST**

| Method and URL | Action | Success |
| --- | --- | --- |
| `GET /tasks` | List all tasks | 200 |
| `GET /projects/{project}/tasks` | List one project's tasks | 200 |
| `POST /tasks` | Create a task | 302 |
| `GET /tasks/{task}/edit` | Edit form | 200 |
| `PUT /tasks/{task}` | Update or move a task | 302 |
| `DELETE /tasks/{task}` | Delete a task | 302 |
| `PATCH /projects/{project}/tasks/reorder` | Save a new order | 204 |
| `POST /projects` | Create a project | 302 |
| `DELETE /projects/{project}` | Delete a project and its tasks | 302 |

`/` redirects to `/tasks`, and `/up` is Laravel's health check. The URLs follow **REST conventions** (plural nouns, with the HTTP method as the verb) and **shallow nesting**: the project appears in the URL only when the request concerns its list. This is **not a JSON API**: pages return HTML and changes return redirects.

**Validation**

| Class | Rules |
| --- | --- |
| `TaskRequest` | `name` required, up to 255 characters; `project_id` must exist |
| `StoreProjectRequest` | `name` required, up to 100 characters, unique; uses its own `project` error bag |
| `ReorderTasksRequest` | `ids` must be distinct and **belong to the project in the URL** (line 26) |

**Error handling.** It relies on Laravel's defaults: invalid forms go back with messages, invalid Axios requests get a 422, and missing records get a 404. There are no custom handlers in `bootstrap/app.php`.

**ORM.** All queries use Eloquent, with no raw SQL. Outside production, `Model::shouldBeStrict()` throws an error on lazy loading, silently discarded attributes and missing attributes (`AppServiceProvider.php:18`).

**Authentication and authorization.** [Not implemented] Every `authorize()` method returns `true`.

**Third-party services.** [Not implemented] There are no external services such as payment, email or storage, only libraries.

## 4. Database design

```mermaid
erDiagram
  PROJECTS ||--o{ TASKS : "has many"
  PROJECTS { bigint id PK
    varchar(100) name UK
    timestamps created_updated }
  TASKS { bigint id PK
    bigint project_id FK
    varchar(255) name
    int_unsigned priority
    timestamps created_updated }
```

**One-to-many** is the only relationship: `Project::tasks()` is a `hasMany` (`Project.php:17`) and `Task::project()` is a `belongsTo` (`Task.php:70`). There are no one-to-one or many-to-many relationships.

| Constraint or index | Why it matters |
| --- | --- |
| `projects.name` unique | The database blocks duplicates even if two requests pass validation together |
| `tasks.project_id` foreign key, `cascadeOnDelete` | No task can exist without a project; deleting a project deletes its tasks |
| Index on (`project_id`, `priority`) | Matches the main query: filter by project, sort by priority |

**How data flows between the tables**

- **Creating a task** reads the project's highest priority, then inserts the task with the next number.
- **Moving a task** changes its `project_id`, puts it at the bottom of the new project and renumbers the old one.
- **Deleting a project** is one `DELETE`. The database removes the tasks, so the `Task` events do not run. They are not needed, because the whole list is gone.

**Known limitation:** the index on (`project_id`, `priority`) is not unique, so the application code keeps priorities unique, not the database.

## 5. Frontend deep dive

| File in `resources/` | Role |
| --- | --- |
| `views/components/layout.blade.php` | Page shell and the green status message, used as `<x-layout>` |
| `views/tasks/index.blade.php` | Main page: project dropdown, add forms and task lists |
| `views/tasks/edit.blade.php` | Edit page |
| `views/tasks/partials/form.blade.php` | Task fields, **shared by create and edit** |
| `views/tasks/partials/list.blade.php` | Task list; draggable only when it receives a `reorderUrl` |
| `js/tasks.js` | Drag and drop, saving and updating the numbers |

- **State management:** there is no client-side store. The database is the source of truth, and the URL holds the selected project.
- **Data fetching:** the controller passes data to the view. The only background request is the reorder `PATCH`.
- **Forms:** HTML attributes such as `required` and `maxlength` give quick feedback, and the server always validates again. `old()` keeps what the user typed after an error.
- **Routing:** handled by the server. The dropdown opens the chosen project's URL (`index.blade.php:7`).
- **Authentication handling:** [Not implemented]

## 6. Important technical implementations

### 6.1 Drag-and-drop reordering

1. The user drops a task. SortableJS calls `saveOrder()`, but only if the position changed (`tasks.js:9-13`).
2. Axios sends the IDs in their new order: `{ ids: [12, 10, 11] }`.
3. `ReorderTasksRequest` checks that every ID belongs to this project.
4. `TaskService::reorderTasks()` opens a transaction and locks the project.
5. `ReorderTasks::handle()` reads the priorities those tasks already have (the **slots**) and hands them out again in the new order.
6. The server returns 204, and `refreshPriorityLabels()` updates the numbers on the page. If it fails, the user sees an alert and the page reloads.

**Why reuse the slots?** Suppose A, B and C are on your screen, and someone else adds D and drags it to the top. D is now #1 and yours are 2, 3 and 4. Numbering your list from 1 would create two #1 tasks. Reusing 2, 3 and 4 does not.

### 6.2 Safe numbering with simultaneous users

Two users adding a task at once could both read "highest is 3" and both save #4. This is a **race condition**. `TaskService::lockProjects()` (line 73) prevents it:

1. **Transaction:** all changes succeed or none do, and the lock is held until the end.
2. **Row lock:** `lockForUpdate()` on the project makes the second request wait.
3. **Refresh:** update and delete re-read the task after the lock, because its priority may have changed while waiting (lines 40 and 51).
4. **Fixed lock order:** locking projects by ID stops two opposite moves from causing a **deadlock**.

### 6.3 Moving a task to another project

Example: task B is #2 in Website and moves to Mobile App, which has 3 tasks.

| Step | Code | Result |
| --- | --- | --- |
| 1. Lock both projects | `TaskService.php:38` | Nobody else can renumber them |
| 2. Before saving | `updating` event, `Task.php:38` | B gets priority 4 |
| 3. Save | One `UPDATE` | Project and priority change together |
| 4. After saving | `updated` event, `Task.php:45` | `closeGap()` moves the tasks below B up in Website |

### 6.4 Deleting a project

The page asks for confirmation and shows how many tasks will be deleted (`index.blade.php:19`). `ProjectService::deleteProject()` deletes the project, the foreign key cascade removes its tasks, and the user returns to `/tasks` with a message.

## 7. Security and performance

| Protection | How it works here |
| --- | --- |
| **CSRF** | `@csrf` in every form. Axios sends Laravel's `XSRF-TOKEN` cookie back as a header |
| **SQL injection** | Eloquent uses bound parameters |
| **XSS** | Blade's `{{ }}` escapes output, and no unescaped output is used |
| **Mass assignment** | `$fillable` leaves out `priority`, and controllers pass only `validated()` data |
| **Changing IDs by hand** | Reordering rejects tasks from other projects |

**Main gap:** no login or ownership checks. Say this openly, because it is the first thing to add before going public.

**Queries per action** (measured on SQLite, excluding transaction statements)

| Action | Queries | Note |
| --- | --- | --- |
| All tasks page | 2 | Stays at 2 however many tasks there are, so **no N+1 problem** |
| Project page | 3 | Uses the (`project_id`, `priority`) index |
| Create a task | 4 | Includes validation and the lock |
| Move a task | 7 | The old project is renumbered in **one** query |
| Reorder *n* tasks | 2*n* + 3 | One check and one update per task. This figure is counted from the code |

- **Caching:** [Not implemented] No application data is cached. The README's deployment steps cache config, routes and views.
- **Pagination:** [Not implemented] All tasks load at once, which is fine for small lists but not for thousands.

## 8. Testing and deployment

**Tests.** 26 Pest feature tests, all passing on this commit. They send real HTTP requests through the app using an in-memory SQLite database (`phpunit.xml`). The most important ones in `tests/Feature/` are:

- Priorities start at 1 in each project
- Moving a task closes the gap in the old project
- Deleting a task renumbers its own project only
- Tasks from another project are rejected when reordering

**Not covered:** the drag-and-drop JavaScript, and real simultaneous requests. SQLite ignores `lockForUpdate()`, so the tests cannot prove the locking works.

| Topic | Status |
| --- | --- |
| Environment | `.env.example` lists the settings, and `.env` is ignored by Git |
| Build | `npm run build` runs Vite |
| Deployment | Manual steps in `README.md` for Nginx or Apache. No evidence in the code of a live deployment |
| Sample data | `ProjectSeeder` and `TaskSeeder` |
| Manual API testing | Bruno collection in `bruno/` |
| Docker and CI/CD | [Not implemented] |

## 9. Interview preparation

### 60-second introduction

> "This is a task manager built with Laravel, MySQL and Blade. You organise tasks into projects and drag them to set their priority. The interesting part is keeping the priorities correct. When a task is added, moved, deleted or reordered, its project stays numbered 1, 2, 3. I used a service layer to keep controllers simple, and transactions with row locks, designed to prevent duplicate numbers when two people make changes at the same time. It has 26 automated tests. It doesn't have login yet, and that's the first thing I would add."

### Technical walkthrough (3 to 5 minutes)

| Time | Show | Say |
| --- | --- | --- |
| 0:00 | The app: add, drag, refresh | "The order is saved in the background, with no page reload." |
| 0:45 | `routes/web.php` | "REST-style routes. A project is in the URL only when I need its list." |
| 1:15 | `TaskController.php` | "Controllers only handle the request and response." |
| 1:45 | `TaskService.php` | "Each change runs in a transaction, and I lock the project first." |
| 2:45 | `Task.php` events | "The model keeps the numbering correct, so seeders and tests follow the same rules." |
| 3:30 | Tasks migration | "The foreign key cascades, and the index matches my main query." |
| 4:00 | `TaskTest.php` | "This test moves a task and checks both projects." |
| 4:30 | Finish | "Next I would add login, then test the locking on MySQL." |

### 15 likely questions

**Architecture**

1. **Why use a service layer?** Changing a task needs a transaction, a lock and renumbering. Keeping that out of the controller makes it reusable, for example by a future API.
2. **Isn't that too much for a small app?** For simple CRUD, it can be. Here the priority logic justifies it. `ProjectService` is thin and is there mainly for consistency.
3. **Why Blade and not React?** Most pages are forms and lists, so server rendering is simpler. React would make sense with much more interaction or a separate API.
4. **Why put the priority rules in model events?** They run however a task is saved through Eloquent. The downside is that they are less visible, and bulk queries skip them.

**Database**

5. **How are the tables related?** One project has many tasks. The foreign key is required and cascades on delete.
6. **Why that composite index?** The main query filters by `project_id` and sorts by `priority`, so one index serves both.
7. **What is the difference between a transaction and a lock?** A transaction makes changes all or nothing. A lock makes other requests wait. Preventing duplicate numbers needs the lock.
8. **How do you avoid deadlocks?** I always lock projects in ID order, so two opposite moves cannot each hold what the other needs.

**API**

9. **Is this a REST API?** The URLs and methods follow REST conventions, but it returns HTML and redirects. For a mobile app, I would add JSON routes that reuse the services.
10. **Why PUT for updating and PATCH for reordering?** PUT sends all the editable fields of a task. PATCH changes only the order of a list.

**Security**

11. **How do you protect against common attacks?** CSRF tokens, escaped output, bound query parameters, server-side validation and a limited `$fillable`.
12. **What is the biggest security gap?** There is no login. I would link projects to users and use Laravel policies to check ownership, not just login.

**Performance and testing**

13. **What would you change for thousands of tasks?** Add pagination, and replace the one-update-per-task reorder with a single query.
14. **How do you avoid N+1 queries?** The list page needs two queries in total, and strict mode throws an error on lazy loading during development.
15. **What don't your tests cover?** The drag-and-drop JavaScript and real simultaneous requests. I would add browser tests and a concurrency test on MySQL.

### Trade-offs and alternatives

| Decision | Benefit | Cost | Alternative |
| --- | --- | --- | --- |
| Whole-number priorities 1, 2, 3 | Easy to read and show | Several rows change on each move | Gaps or fractional ranks, so only one row changes |
| Locking the project row | Simple and safe | Changes to one project wait in line | Optimistic locking with a version number |
| Priority per project | Each list starts at 1 | No ranking across projects | One global ranking (the first version) |
| Permanent deletes | Simple | No undo | Soft deletes |

### Challenges and solutions

- **Priorities were global at first**, so a new project's first task could be #5. They were changed to be per project, including the index, routes and tests (commit `70c6ffe`).
- **Simultaneous changes could create duplicate numbers.** Project locks and `refresh()` were added (commit `c2234c3`).
- **An outdated page could overwrite the numbering.** Reordering reuses the existing priorities.

## 10. Quick revision

| Topic | Remember |
| --- | --- |
| **Stack** | Laravel 12, PHP 8.3, MySQL, Blade, Tailwind, Vite, SortableJS, Axios, Pest |
| **Architecture** | Route → Form Request → Controller → Service → Model → MySQL |
| **Key files** | `TaskService.php`, `Task.php`, `ReorderTasks.php`, `TaskController.php`, `tasks.js` |
| **Database** | One project has many tasks; cascade delete; index on (`project_id`, `priority`) |
| **Main endpoints** | `GET` and `POST /tasks`, `PUT` and `DELETE /tasks/{task}`, `GET /projects/{project}/tasks`, `PATCH /projects/{project}/tasks/reorder` |
| **Key decisions** | Service layer, priority per project, project locks, reused slots, server rendering |
| **Not there yet** | Login, JSON API, pagination, Docker, CI/CD |

### Five things to remember

1. **The core challenge** is keeping each project numbered 1, 2, 3 through every change.
2. **Lock → refresh → change.** The lock makes others wait, and the refresh gets the latest data.
3. **A transaction is all or nothing.** On its own, it does not prevent duplicate numbers.
4. **Controllers handle HTTP, services handle operations, models handle the numbering rules.**
5. **Be honest about the gaps:** no login, and the locking has not been tested with real simultaneous requests.
