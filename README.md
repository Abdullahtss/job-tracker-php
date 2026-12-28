# Job Tracker (PHP, MySQL, CoffeeScript)

A small web app for tracking job applications. It's built with plain PHP in the MVC pattern, stores data in MySQL, and has a CoffeeScript front end.

- **Model** (`src/Models/Job.php`): validation and all SQL, using PDO prepared statements
- **View** (`views/jobs/index.php`): the HTML page, with all output escaped
- **Controller** (`src/Controllers/JobController.php`): turns requests into model calls and returns HTML or JSON
- **Router** (`src/Core/Router.php`): maps URLs such as `/api/jobs/{id}` to controller actions
- **Front end** (`assets/app.coffee`): adds, filters, updates and deletes jobs without reloading the page

## API

| Request | What it does |
|---|---|
| `GET /api/jobs?status=applied` | Lists jobs, optionally by status |
| `GET /api/jobs/counts` | Counts jobs by status |
| `POST /api/jobs` | Adds a job (`company`, `title`, `location`, `status`, `applied_on`, `notes`) |
| `PATCH /api/jobs/{id}` | Changes a job's status. Moving to "applied" records today's date once |
| `DELETE /api/jobs/{id}` | Deletes a job |

Invalid input returns status 422 with every problem listed.

## Run it

Needs PHP 8.2 or newer with `pdo_mysql`, MySQL 8, and Node.js (only to compile the CoffeeScript).

```bash
mysql -u root -e "CREATE DATABASE job_tracker"
mysql -u root job_tracker < database/schema.sql
npm install && npm run build
php -S 127.0.0.1:8000 -t public public/index.php
```

Then open http://127.0.0.1:8000. Database settings come from `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD`, and default to a local MySQL as `root`.

## Test it

```bash
phpunit
```

14 tests cover validation, routing, and the full request flow against a real MySQL database (`job_tracker_test`, created automatically).

## Note

I used an AI coding assistant while building this project.
