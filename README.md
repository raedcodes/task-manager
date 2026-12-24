# Task Manager

A simple task management app built with Laravel 12.

## Features

- Create, edit and delete tasks (name, priority, timestamps)
- Reorder tasks with drag and drop. Priorities update automatically (#1 is at the top)
- **Bonus:** projects. Assign a task to a project and use the dropdown to see only that project's tasks
- Tasks and projects are stored in MySQL

## Tech stack

- PHP 8.3+
- Laravel 12
- MySQL 8
- Blade, Tailwind CSS 4, Vite
- [SortableJS](https://github.com/SortableJS/Sortable) for drag and drop
- Pest for tests

## Requirements

- PHP 8.3 or higher with the `pdo_mysql` extension (and `pdo_sqlite` to run the tests)
- Composer 2
- Node.js 20+ and npm
- MySQL 8 (MariaDB 10.6+ also works)

## Local setup

1. Install the dependencies:

   ```bash
   composer install
   npm install
   ```

2. Create your environment file and app key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Create the database:

   ```bash
   mysql -u root -p -e "CREATE DATABASE task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

   Then update the `DB_*` values in `.env` if your MySQL credentials differ from the defaults.

4. Run the migrations. `--seed` adds a few sample projects and tasks (optional):

   ```bash
   php artisan migrate --seed
   ```

5. Build the frontend and start the server:

   ```bash
   npm run build
   php artisan serve
   ```

   Open http://127.0.0.1:8000.

   For frontend development, run `npm run dev` in a second terminal instead of `npm run build`.

## Running the tests

```bash
php artisan test
```

The tests use an in-memory SQLite database, so they never touch your MySQL data.

## Deployment

These steps cover a typical Linux server running Nginx or Apache with PHP-FPM. The same steps apply when using a tool like Laravel Forge.

1. Get the code onto the server and install production dependencies:

   ```bash
   git clone <repository-url> task-manager
   cd task-manager
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

2. Configure the environment:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   In `.env`, set at least:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   DB_HOST=...
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   ```

3. Run the migrations and cache the configuration:

   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

4. Configure the web server:

   - Point the document root to the `public/` directory.
   - Make `storage/` and `bootstrap/cache/` writable by the web server user, for example:

     ```bash
     sudo chown -R www-data:www-data storage bootstrap/cache
     ```

   - For Nginx, route every request to `index.php`:

     ```nginx
     location / {
         try_files $uri $uri/ /index.php?$query_string;
     }
     ```

   Apache uses the included `public/.htaccess` (requires `mod_rewrite`).

To deploy an update, pull the latest code and repeat steps 1 and 3.

## How it works

### Project structure

| Path | Purpose |
| --- | --- |
| `app/Models/Task.php` | Task model. Sets a task's priority within its project and closes gaps after a move or delete |
| `app/Models/Project.php` | Project model |
| `app/Actions/ReorderTasks.php` | Saves a new order after a drag and drop |
| `app/Services/` | Task and project operations used by the controllers |
| `app/Http/Controllers/TaskController.php` | Task CRUD and the reorder endpoint |
| `app/Http/Controllers/ProjectController.php` | Creating and deleting projects |
| `app/Http/Requests/` | Validation (Form Requests) |
| `resources/views/tasks/` | Blade views |
| `resources/js/tasks.js` | Drag and drop with SortableJS |
| `tests/Feature/` | Feature tests |

### Priority

- Each project has its own ordering: 1 is the top of that project's list.
- A new task gets the next number in its project, so it appears at the bottom (`Task::creating` event).
- A task moved to another project goes to the bottom of that project, and the gap it left behind is closed (`Task::updating` and `Task::updated` events).
- When a task is deleted, the tasks below it in the same project move up one place so the numbers stay 1, 2, 3, ... (`Task::deleted` event).
- `priority` is not mass assignable. It can only change through the model events and drag and drop, never directly through the create or edit forms.

### Drag and drop

1. On a project's page, SortableJS lets you drag a task by its handle (☰). The "All projects" page groups tasks by project and has no drag and drop.
2. When you drop it, the browser sends the task IDs in their new order to `PATCH /projects/<id>/tasks/reorder`. IDs from other projects are rejected.
3. `ReorderTasks` takes the priority numbers those tasks already have and hands them out again in the new order, inside a database transaction.

### Projects

- Every task belongs to a project.
- The project dropdown opens `/projects/<id>/tasks`, which shows only that project's tasks. `/tasks` shows all of them.
- Creating a project switches the list to that project straight away.
- Deleting a project (from its page) also deletes its tasks, through the foreign key's `cascadeOnDelete`.

## Possible improvements

- Authentication, so each user has their own tasks
- Renaming projects
- Livewire or Inertia for updates without page reloads
- Soft deletes, so deleted tasks can be restored
