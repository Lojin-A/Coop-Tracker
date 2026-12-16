# Coop Tracker

Coop Tracker is a Laravel-based system for managing the full student
cooperative (coop) training cycle in one place: placing students with
companies, tracking daily attendance and hours, collecting weekly reports,
and recording final evaluations.

Built for CS383/481 (Enterprise Web Application Development), Yanbu
Industrial College.

## Architecture

The system is split into four independently built microservices, plus one
third-party mobile client, all talking to each other over REST with bearer
tokens. Each service owns its own MySQL database; there are no foreign keys
across service boundaries.

| Folder | Service | Port | Owner | Responsibility |
|---|---|---|---|---|
| `auth-service` | Auth and Placements | 8001 | Jana Alsahafi | Login, roles, RBAC, company and student placement management |
| `attendance-service` | Attendance | 8002 | Lojin Ayesh | Daily check-in and check-out, supervisor approval, hours calculation, REST API |
| `reports-service` | Reports and Evaluation | 8003 | Raneem Alfraidi | Weekly reports, supervisor feedback, final evaluation, SOAP certificate |
| `dashboard-service` | Dashboard and Integrations | 8000 | Shahad Alromi | Statistics and charts, AI chatbot (MCP server), Telegram and WhatsApp integration |
| `attendance-pwa` | Attendance PWA | — | Lojin Ayesh | Installable mobile client for student check-in/check-out |

Auth and Placements issues the bearer token every other service verifies.
Dashboard and Integrations owns no database tables of its own; it reads
everything live from the other three services over their REST APIs.

## AI integration

`dashboard-service/mcp-server` is a small Node.js MCP (Model Context
Protocol) server that lets an AI assistant answer questions about the system
directly, such as training stats, overdue weekly reports, or sending a
reminder to a student. It holds no logic of its own; every tool call is
forwarded to a Laravel endpoint on the Dashboard service, which applies the
same role-based rules as the rest of the system.

## Running the project locally

Each service is a standalone Laravel app with its own `composer install`,
`.env`, and database. In short, for each service:

```bash
cd <service-folder>
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=<its port>
```

All cross-service URLs are read from `.env`, so the same code runs unchanged
whether every service is on `localhost` or spread across real machines on the
same network.

## Repository layout

```
Coop-Tracker/
├── auth-service/        # Auth and Placements (Jana)
├── attendance-service/  # Attendance (Lojin)
├── attendance-pwa/      # Attendance mobile client (Lojin)
├── reports-service/     # Reports and Evaluation (Raneem)
└── dashboard-service/   # Dashboard and Integrations (Shahad)
```
