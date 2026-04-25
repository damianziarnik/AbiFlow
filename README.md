# AbiFlow – Team Task API

A REST API for team task management built with **Laravel 13**, following **SOLID** principles, featuring a **caching layer** and **PHP 8.1+** language features.

---

## Table of Contents

- [Requirements](#requirements)
- [Getting Started](#getting-started)
- [Architecture](#architecture)
- [Models](#models)
- [API Endpoints](#api-endpoints)
  - [Projects](#projects)
  - [Tasks](#tasks)
  - [Comments](#comments)
- [API Responses](#api-responses)
- [Filtering & Pagination](#filtering--pagination)
- [Caching](#caching)
- [PHP 8.1+ Features](#php-81-features)
- [Directory Structure](#directory-structure)

---

## Requirements

| Tool    | Version |
|---------|---------|
| PHP     | ^8.3    |
| Laravel | ^13.0   |
| MySQL   | 8.4     |
| Docker  | any     |

---

## Getting Started

```bash
# 1. Clone the repository and enter the project directory
cd AbiFlow

# 2. Copy the environment file
cp .env.example .env

# 3. Start Docker containers
docker-compose up -d

# 4. Install PHP dependencies
docker exec abiflow_app composer install

# 5. Run migrations and seeders (demo data included)
docker exec abiflow_app php artisan migrate:fresh --seed

# 6. API is available at
http://localhost:8080/api
```

---

## Architecture

The application follows the **Repository + Service Layer** pattern with full adherence to **SOLID** principles:

```
HTTP Request
    └── Controller          (receives request, returns response)
            └── Service     (business logic + caching)
                    └── Repository  (data access)
                            └── Eloquent Model
```

### SOLID Principles

| Principle | Implementation |
|-----------|---------------|
| **S** – Single Responsibility | Controller / Service / Repository each have one responsibility |
| **O** – Open/Closed | New repositories added by implementing interfaces, without modifying existing code |
| **L** – Liskov Substitution | Repository implementations are fully interchangeable |
| **I** – Interface Segregation | Separate interfaces: `ProjectRepositoryInterface`, `TaskRepositoryInterface`, `CommentRepositoryInterface` |
| **D** – Dependency Inversion | `RepositoryServiceProvider` binds interfaces – higher-level classes depend on abstractions |

---

## Models

### Project

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Primary key |
| `owner_id` | FK → users | Project owner |
| `name` | string | Project name |
| `description` | text\|null | Description |
| `status` | enum | `active`, `on_hold`, `completed`, `archived` |
| `deadline` | date\|null | Deadline date |
| `deleted_at` | timestamp | Soft delete |

### Task

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Primary key |
| `project_id` | FK → projects | Parent project |
| `assigned_to` | FK → users\|null | Assigned user |
| `created_by` | FK → users | Task creator |
| `title` | string | Task title |
| `description` | text\|null | Description |
| `status` | enum | `todo`, `in_progress`, `in_review`, `done`, `cancelled` |
| `priority` | enum | `low`, `medium`, `high`, `urgent` |
| `due_date` | date\|null | Due date |
| `estimated_hours` | integer\|null | Estimated time (hours) |
| `logged_hours` | integer | Logged time (hours) |
| `deleted_at` | timestamp | Soft delete |

### Comment

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Primary key |
| `task_id` | FK → tasks | Parent task |
| `user_id` | FK → users | Comment author |
| `content` | text | Content |
| `deleted_at` | timestamp | Soft delete |

---

## API Endpoints

Base URL: `http://localhost:8080/api`

All requests and responses use **JSON** format.
Required header: `Accept: application/json`

---

### Projects

#### `GET /api/projects`

Returns a paginated list of projects with task statistics, table column configuration and filter options.

**Query parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by status (`active`, `on_hold`, `completed`, `archived`) |
| `search` | string | Search by project name |
| `owner_id` | integer | Filter by owner |
| `per_page` | integer | Results per page (default: 15) |
| `page` | integer | Page number |

**Example response:**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Q2 Sprint",
      "status": { "value": "active", "label": "Active", "color": "green" },
      "deadline": "2026-06-30",
      "deadline_human": "2 months from now",
      "is_overdue": false,
      "owner": {
        "id": 1,
        "name": "John Smith",
        "email": "john@example.com",
        "avatar": "https://www.gravatar.com/avatar/..."
      },
      "tasks_stats": { "total": 10, "todo": 3, "in_progress": 4, "done": 3 },
      "created_at": "2026-04-25T08:00:00+00:00",
      "updated_at": "2026-04-25T08:00:00+00:00"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 50,
    "filters_available": {
      "status": [
        { "value": "active",    "label": "Active",    "color": "green"  },
        { "value": "on_hold",   "label": "On Hold",   "color": "yellow" },
        { "value": "completed", "label": "Completed", "color": "blue"   },
        { "value": "archived",  "label": "Archived",  "color": "gray"   }
      ]
    },
    "columns": [
      { "key": "name",        "label": "Project Name", "sortable": true  },
      { "key": "status",      "label": "Status",       "sortable": true  },
      { "key": "owner",       "label": "Owner",        "sortable": false },
      { "key": "tasks_stats", "label": "Tasks",        "sortable": false },
      { "key": "deadline",    "label": "Deadline",     "sortable": true  }
    ]
  }
}
```

---

#### `POST /api/projects`

Creates a new project.

**Request body:**

```json
{
  "name": "New Project",
  "description": "Project description",
  "status": "active",
  "deadline": "2026-12-31"
}
```

| Field | Required | Validation |
|-------|----------|------------|
| `name` | ✅ | string, max:255 |
| `description` | ❌ | string, max:5000 |
| `status` | ❌ | enum ProjectStatus |
| `deadline` | ❌ | date, after_or_equal:today |

**Response:** `201 Created` + project object

---

#### `GET /api/projects/{id}`

Returns full project details with a nested task list and owner.

**Response:** `200 OK`

---

#### `PUT/PATCH /api/projects/{id}`

Updates a project. All fields are optional for PATCH.

**Response:** `200 OK` + updated project object

---

#### `DELETE /api/projects/{id}`

Soft-deletes a project (cascades to tasks and comments).

**Response:** `204 No Content`

---

### Tasks

#### `GET /api/projects/{project}/tasks`

Returns a paginated list of tasks for a project. Tasks are sorted descending by priority (urgent → low).

**Query parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by status |
| `priority` | string | Filter by priority |
| `assigned_to` | integer | Filter by assigned user |
| `search` | string | Search by task title |
| `overdue` | boolean | Only overdue tasks |
| `due_date_from` | date | Due date from |
| `due_date_to` | date | Due date to |
| `per_page` | integer | Results per page (default: 15) |

**Example response:**

```json
{
  "data": [
    {
      "id": 5,
      "title": "Implement login page",
      "status": { "value": "in_progress", "label": "In Progress", "color": "blue" },
      "priority": { "value": "high", "label": "High", "color": "orange", "weight": 3 },
      "due_date": "2026-05-15",
      "due_date_human": "2 weeks from now",
      "is_overdue": false,
      "estimated_hours": 8,
      "logged_hours": 3,
      "completion_percentage": 38,
      "assignee": { "id": 2, "name": "Anna Smith",  "avatar": "https://..." },
      "creator":  { "id": 1, "name": "John Doe",    "avatar": "https://..." },
      "comments_count": 4,
      "created_at": "2026-04-25T08:00:00+00:00",
      "updated_at": "2026-04-25T10:00:00+00:00"
    }
  ],
  "meta": {
    "filters_available": {
      "status": [
        { "value": "todo",        "label": "To Do",       "color": "gray"   },
        { "value": "in_progress", "label": "In Progress", "color": "blue"   },
        { "value": "in_review",   "label": "In Review",   "color": "yellow" },
        { "value": "done",        "label": "Done",        "color": "green"  },
        { "value": "cancelled",   "label": "Cancelled",   "color": "red"    }
      ],
      "priority": [
        { "value": "low",    "label": "Low",    "color": "green",  "weight": 1 },
        { "value": "medium", "label": "Medium", "color": "yellow", "weight": 2 },
        { "value": "high",   "label": "High",   "color": "orange", "weight": 3 },
        { "value": "urgent", "label": "Urgent", "color": "red",    "weight": 4 }
      ]
    },
    "columns": [
      { "key": "title",          "label": "Task",     "sortable": true  },
      { "key": "status",         "label": "Status",   "sortable": true  },
      { "key": "priority",       "label": "Priority", "sortable": true  },
      { "key": "assignee",       "label": "Assignee", "sortable": false },
      { "key": "due_date",       "label": "Due Date", "sortable": true  },
      { "key": "comments_count", "label": "Comments", "sortable": false }
    ]
  }
}
```

---

#### `POST /api/projects/{project}/tasks`

Creates a new task inside a project.

**Request body:**

```json
{
  "title": "Implement login page",
  "description": "Task description",
  "status": "todo",
  "priority": "high",
  "assigned_to": 2,
  "due_date": "2026-05-15",
  "estimated_hours": 8
}
```

| Field | Required | Validation |
|-------|----------|------------|
| `title` | ✅ | string, max:255 |
| `description` | ❌ | string, max:10000 |
| `status` | ❌ | enum TaskStatus |
| `priority` | ❌ | enum TaskPriority |
| `assigned_to` | ❌ | integer, exists:users |
| `due_date` | ❌ | date |
| `estimated_hours` | ❌ | integer, 1–9999 |

**Response:** `201 Created` + task object

---

#### `GET /api/projects/{project}/tasks/{task}`

Returns full task details including project, creator, assignee and comments.

**Response:** `200 OK`

---

#### `PUT/PATCH /api/projects/{project}/tasks/{task}`

Updates a task. All fields are optional for PATCH.

Additional field available on update:

| Field | Validation |
|-------|------------|
| `logged_hours` | integer, min:0 |

**Response:** `200 OK` + updated task object

---

#### `DELETE /api/projects/{project}/tasks/{task}`

Soft-deletes a task (cascades to comments).

**Response:** `204 No Content`

---

#### `GET /api/projects/{project}/tasks/widget/status`

Returns task counts grouped by status — ready to use in dashboard widget components.

**Example response:**

```json
{
  "data": {
    "todo": 3,
    "in_progress": 2,
    "in_review": 1,
    "done": 5,
    "cancelled": 0
  },
  "meta": {
    "project_id": 1,
    "status_options": [
      { "value": "todo",        "label": "To Do",       "color": "gray"   },
      { "value": "in_progress", "label": "In Progress", "color": "blue"   },
      { "value": "in_review",   "label": "In Review",   "color": "yellow" },
      { "value": "done",        "label": "Done",        "color": "green"  },
      { "value": "cancelled",   "label": "Cancelled",   "color": "red"    }
    ]
  }
}
```

---

### Comments

#### `GET /api/tasks/{task}/comments`

Returns a paginated list of comments for a task (default: 20 per page), sorted newest first.

**Example response:**

```json
{
  "data": [
    {
      "id": 12,
      "content": "Please assign this task to me.",
      "task_id": 5,
      "author": {
        "id": 3,
        "name": "Peter Wilson",
        "avatar": "https://www.gravatar.com/avatar/..."
      },
      "created_at": "2026-04-25T09:15:00+00:00",
      "updated_at": "2026-04-25T09:15:00+00:00",
      "created_human": "5 minutes ago"
    }
  ]
}
```

---

#### `POST /api/tasks/{task}/comments`

Adds a comment to a task.

**Request body:**

```json
{
  "content": "Comment content"
}
```

| Field | Required | Validation |
|-------|----------|------------|
| `content` | ✅ | string, min:1, max:10000 |

**Response:** `201 Created` + comment object

---

#### `GET /api/tasks/{task}/comments/{comment}`

Returns a single comment with its author.

**Response:** `200 OK`

---

#### `PUT/PATCH /api/tasks/{task}/comments/{comment}`

Updates comment content.

**Request body:** `{ "content": "Updated content" }`

**Response:** `200 OK` + updated comment object

---

#### `DELETE /api/tasks/{task}/comments/{comment}`

Soft-deletes a comment.

**Response:** `204 No Content`

---

## API Responses

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200 OK` | Success (GET, PUT/PATCH) |
| `201 Created` | Resource created (POST) |
| `204 No Content` | Resource deleted (DELETE) |
| `422 Unprocessable Entity` | Validation error |
| `404 Not Found` | Resource does not exist |
| `500 Internal Server Error` | Server error |

### Validation Error (422)

```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The name field is required."],
    "status": ["The selected status is invalid."]
  }
}
```

---

## Filtering & Pagination

Every collection response includes a `meta` object with pagination data and ready-made configuration for building frontend components:

```json
"meta": {
  "current_page": 1,
  "last_page": 5,
  "per_page": 15,
  "total": 73,
  "links": [...],
  "filters_available": {
    "status":   [{ "value": "todo", "label": "To Do", "color": "gray" }],
    "priority": [{ "value": "low",  "label": "Low",   "color": "green", "weight": 1 }]
  },
  "columns": [
    { "key": "name", "label": "Project Name", "sortable": true }
  ]
}
```

- **`filters_available`** — full enum options (`value` + `label` + `color`) ready to render dropdowns and status badges
- **`columns`** — table header definitions with `sortable` flag — frontend can build table headers without any hardcoding

---

## Caching

Responses are cached automatically in the service layer:

| Resource | TTL | Cache Invalidation |
|----------|-----|--------------------|
| Projects list | 5 min | On project create/update/delete |
| Project detail | 5 min | On update/delete of that project |
| Tasks list (per project) | 3 min | On task create/update/delete in the project |
| Task status widget | 3 min | On any task change in the project |
| Comments (per page) | 2 min | On comment add/edit/delete |

Cache driver configuration in `.env`:

```env
CACHE_STORE=database   # default (uses cache table from migrations)
# CACHE_STORE=redis    # recommended for production
```

---

## PHP 8.1+ Features

### Backed Enums

```php
// TaskStatus with frontend-helper methods
TaskStatus::InProgress->label();   // "In Progress"
TaskStatus::InProgress->color();   // "blue"
TaskStatus::options();             // array of all values with label + color

// TaskPriority with sort weight
TaskPriority::Urgent->weight();    // 4

// ProjectStatus
ProjectStatus::Active->color();    // "green"
```

### Readonly Constructor Promotion

```php
public function __construct(
    private readonly ProjectRepositoryInterface $repository
) {}
```

### `Rule::enum()` Validation

```php
'status' => ['required', Rule::enum(TaskStatus::class)]
```

---

## Directory Structure

```
app/
├── Enums/
│   ├── ProjectStatus.php         # Backed enum – project statuses
│   ├── TaskStatus.php            # Backed enum – task statuses
│   └── TaskPriority.php          # Backed enum – task priorities
├── Models/
│   ├── Project.php
│   ├── Task.php
│   ├── Comment.php
│   └── User.php
├── Repositories/
│   ├── Contracts/
│   │   ├── RepositoryInterface.php          # Base CRUD contract
│   │   ├── ProjectRepositoryInterface.php
│   │   ├── TaskRepositoryInterface.php
│   │   └── CommentRepositoryInterface.php
│   ├── ProjectRepository.php
│   ├── TaskRepository.php
│   └── CommentRepository.php
├── Services/
│   ├── ProjectService.php        # Business logic + project caching
│   ├── TaskService.php           # Business logic + task caching
│   └── CommentService.php        # Business logic + comment caching
├── Http/
│   ├── Controllers/Api/
│   │   ├── ProjectController.php
│   │   ├── TaskController.php
│   │   └── CommentController.php
│   ├── Requests/
│   │   ├── Project/{Store,Update}ProjectRequest.php
│   │   ├── Task/{Store,Update}TaskRequest.php
│   │   └── Comment/{Store,Update}CommentRequest.php
│   └── Resources/
│       ├── ProjectResource.php
│       ├── ProjectCollection.php   # includes meta: columns, filters
│       ├── TaskResource.php
│       ├── TaskCollection.php      # includes meta: columns, filters
│       ├── CommentResource.php
│       └── UserResource.php
└── Providers/
    └── RepositoryServiceProvider.php   # DI interface bindings

database/
├── migrations/
│   ├── ..._create_projects_table.php
│   ├── ..._create_tasks_table.php
│   └── ..._create_comments_table.php
├── factories/
│   ├── ProjectFactory.php
│   ├── TaskFactory.php
│   └── CommentFactory.php
└── seeders/
    └── DatabaseSeeder.php

routes/
├── api.php    # 16 REST API endpoints
└── web.php
```

