# Coop Tracker - MCP Server

An MCP (Model Context Protocol) server for the **Dashboard & Integrations Service**.
It lets an AI assistant read the cooperative training data and send a reminder,
without ever reaching the databases or the students' contact details directly.

Module: Dashboard & Integrations - Shahad Alromi
Course: CS383 Enterprise Web Application Development, Yanbu Industrial College

---

## Architecture

```
Claude Desktop                MCP host (the AI application)
  |  MCP over stdio (JSON-RPC)
Coop Tracker MCP server       this folder - Node.js
  |  REST + X-MCP-Key
dashboard-service :8000       /mcp/* endpoints
  |  REST + bearer token
:8001 Auth  :8002 Attendance  :8003 Reports
```

The MCP server holds no business logic. Each tool calls one JSON endpoint
on the Laravel service, which aggregates the three data owners.

---

## What it offers

### Tools (actions - the model decides)

| Tool | Input | Returns |
|---|---|---|
| `get_training_stats` | none | active students, partner companies, average approved hours of 640, late report count, students per company, which services are online |
| `list_late_reports` | none | overdue weekly reports: placement id, student, company, week, days late, `can_remind` |
| `send_reminder` | `placement_id` | sends a Telegram reminder to that student |

### Resource (read-only - the application decides)

| URI | Returns |
|---|---|
| `coop://placements` | every placement visible to the caller's role |

### Prompt (a ready-made task - the user decides)

| Name | Does |
|---|---|
| `weekly_follow_up` | reviews overdue reports and drafts a follow-up plan |

---

## Security

- **Shared key.** Every call carries `X-MCP-Key`. The key lives in `.env` and is not committed.
- **No contact details reach the model.** `list_late_reports` returns `can_remind: true/false`,
  never a phone number or a Telegram chat id.
- **The server composes the message.** `send_reminder` accepts only a placement id; the Laravel
  service looks up the student's own contact details and writes the text. A wrong decision by the
  model cannot message the wrong person or change the wording.
- **No privileged path.** The server signs in to the Auth Service as an ordinary coordinator
  account, so every role filter that applies to the web interface applies here too.

---

## Setup

1. Install dependencies:

   ```
   cd mcp-server
   npm install
   ```

2. `mcp-server/.env` (created automatically; recreate if missing):

   ```
   DASHBOARD_URL=http://127.0.0.1:8000
   MCP_API_KEY=<same value as MCP_API_KEY in ../.env>
   ```

3. Register the server with the AI application. Add to its config file
   (`claude_desktop_config.json`), keeping everything already in it:

   ```json
   {
     "mcpServers": {
       "coop-tracker": {
         "command": "node",
         "args": ["C:\\laragon\\webapp\\Coop-Tracker\\dashboard-service\\mcp-server\\index.js"]
       }
     }
   }
   ```

4. Quit the application from the system tray and reopen it.

---

## Running

All four services must be running:

```
dashboard-service   php artisan serve
auth-service        php artisan serve --port=8001
attendance-service  php artisan serve --port=8002
reports-service     php artisan serve --port=8003
```

Then ask the assistant, for example:
*"How many active trainees do I have, and who is behind on their weekly report?"*

---

## Testing the endpoints without the AI

From the `dashboard-service` folder:

```
powershell -Command "$k=(Select-String -Path .env -Pattern '^MCP_API_KEY=').Line.Split('=')[1]; Invoke-RestMethod -Uri http://127.0.0.1:8000/mcp/stats -Headers @{'X-MCP-Key'=$k} | ConvertTo-Json -Depth 5"
```

## Troubleshooting

| Symptom | Cause |
|---|---|
| Tools do not appear | the application cannot find `node` - use the full path from `where node`, with `\\` |
| `401 Unauthorized` | key mismatch between `.env` files, or `php artisan config:clear` not run |
| All services `false` | the service account in `../.env` cannot sign in - check `AUTH_SERVICE_EMAIL` / `AUTH_SERVICE_PASSWORD`, then `php artisan cache:clear` |
| `404` | routes not registered - restart `php artisan serve` |

Logs: `%LOCALAPPDATA%\Claude-Data\<profile>\logs\mcp-server-coop-tracker.log`
