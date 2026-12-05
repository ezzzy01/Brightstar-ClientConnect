# ClientConnect CRM: technical documentation

| | |
|---|---|
| **Product** | ClientConnect CRM: customers, interactions, helpdesk tickets, reports, dashboard |
| **Stack** | Laravel 13 · PHP 8.4 · MySQL 8.4 · Blade · Tailwind CSS 3 · Alpine.js 3 · Chart.js 4.6 · Docker Compose |
| **Repository** | github.com/ezzzy01/Brightstar-ClientConnect |
| **Status** | Feature-complete demo, 144 automated tests passing in CI |
| **Audience** | Developers who will run, change, review or deploy the application |

The top-level [README](../README.md) is the short version: what the app does and how to start it.
These documents are the full reference.

## Contents

| # | Document | What it answers |
|---|---|---|
| 1 | [Overview and requirements](01-overview.md) | What the system is for, who uses it, and where each requirement of the brief is met |
| 2 | [Architecture](02-architecture.md) | How the parts fit, the request lifecycle, back end and front end structure |
| 3 | [Data model](03-data-model.md) | Tables, columns, constraints, indexes, enums and delete behaviour |
| 4 | [Routes and endpoints](04-routes-and-endpoints.md) | Every route with its middleware and authorization, and the JSON endpoints |
| 5 | [Authorization](05-authorization.md) | Roles, the permission matrix, policies, gates and the sensitive-data rules |
| 6 | [Setup and configuration](06-setup-and-configuration.md) | Installing for development, every environment variable, troubleshooting |
| 7 | [Deployment and operations](07-deployment-and-operations.md) | Public mode, a production checklist, backups, logs, resets |
| 8 | [Testing and quality](08-testing-and-quality.md) | Test strategy, what each suite covers, CI, code style, conventions |
| 9 | [Security](09-security.md) | Threats considered, the control for each, and known limits |
| 10 | [User guide](10-user-guide.md) | How staff use each screen, by task |
| 11 | [Design decisions](11-design-decisions.md) | Architecture decision records: the choices made and their trade-offs |

## Conventions in these documents

- File paths are relative to the repository root, for example `app/Http/Controllers/TicketController.php`.
- Commands assume the Docker setup and run from the repository root (`docker compose exec app ...`).
- "Staff" is the role stored as `user`; the interface calls it Staff.
