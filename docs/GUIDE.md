# Joseph guide

Installation, local development, and integration details. For the short version, see the [README](../README.md).

## Installing (production)

1. Download the `joseph-vX.Y.Z.zip` file from the project's
   [GitHub Releases](../../../releases) page — **do not** deploy a raw git
   checkout; it has no compiled frontend.
2. Unzip it into your hosting account. If your host lets you set the
   document root, point it at the `public/` directory; otherwise leave
   the root `index.php` and `.htaccess` in place — they forward requests
   to `public/` automatically.
3. Make `config/`, `storage/`, `storage/logs/`, `storage/cache/` and
   `storage/sessions/` writable by the web server.
4. Visit `install.php` in your browser and follow the five-step wizard:
   requirements check, database connection, site settings, admin account,
   done. It creates `config/config.php`, runs the database migrations,
   and seeds default settings.
5. **Delete `install.php`** when the wizard offers to (or manually) —
   it refuses to run again once an admin account exists, but removing
   the file is one less thing exposed.

Requirements: PHP 8.1+ with `pdo_mysql`, `mbstring`, `json`, `openssl`,
`ctype`, `filter` (curl recommended), and MySQL 5.7+ or MariaDB 10.3+.

## Developing locally

Joseph itself never needs Docker — production is plain PHP on shared
hosting (see [§15](TECHNICAL_PLAN.md#15-shared-hosting-constraints)
of the technical plan). But `docker-compose.yml` gives contributors a
one-command way to get PHP 8.1, MySQL, a database browser, and a test
mailbox running without installing any of it natively.

```bash
docker compose up -d                        # app, db, adminer, mail
docker compose run --rm node npm install
docker compose run --rm node npm run build  # production frontend build
docker compose exec app php cli/migrate.php up
open http://localhost:8000/install.php
```

| Service | URL | Notes |
|---|---|---|
| app | http://localhost:8000 | the application itself |
| db | `db:3306` inside the network | MySQL 8, not exposed to the host by default |
| adminer | http://localhost:8081 | database browser — system MySQL, server `db` |
| mail | http://localhost:8025 | catches every email the app sends |

In the installer's database step, use host `db`, port `3306`, database
`joseph`, user `joseph`, password `joseph` — set in `docker-compose.yml`.
The same credentials log into Adminer. In **Settings → Email**, point
SMTP at host `mail`, port `1025`, encryption `none`.

For frontend hot reload, set `app.debug` to `true` in
`config/config.php`, then:

```bash
docker compose --profile dev up vite        # Vite dev server on :5173
```

Pages then load their islands from the dev server with hot module
reload instead of the last production build.

### Without Docker

Everything above works the same with PHP 8.1+ and Node 22+ installed
natively:

```bash
npm install && npm run dev      # Vite dev server, http://localhost:5173
php -S localhost:8000 -t public # separate terminal
php cli/migrate.php up
```

### Building the production frontend

```bash
npm run build
```

This is normally done for you by the `release.yml` GitHub Actions
workflow when you push a tag (`git tag v1.0.0 && git push --tags`) —
it builds the frontend, lints the PHP, packages everything the installer
needs into a zip, and attaches it to a GitHub Release.

## Connecting an AI agent (MCP)

Joseph exposes a Streamable HTTP [MCP](https://modelcontextprotocol.io)
server at `/mcp`, stateless and HTTPS-only, so it works on the same
shared hosting as the rest of the app.

1. As an admin, go to **Settings → Agents** and enable MCP.
2. Create a personal access token for yourself (or for a dedicated
   "automation" user) under **Profile → Agent access**. Copy it —
   it is shown once.
3. Point your MCP client at `https://your-site.example/mcp` with header
   `Authorization: Bearer jp_mcp_...`. For Claude Code:

   ```bash
   claude mcp add --transport http joseph https://your-site.example/mcp \
     --header "Authorization: Bearer jp_mcp_..."
   ```

Every action the agent takes runs as that token's user — same roles,
same project membership, same emails and webhooks as if they'd clicked
in the browser. Admins can see per-user, per-tool usage and a full
request log under **Settings → Agents**, and the card activity tab marks
agent-made changes with a 🤖 badge.

## AI assistant

Joseph includes an optional chat assistant that can work inside a
project (task boards and CRM) on a user's behalf: create and update
tasks, contacts and deals, move cards, log interactions. It runs as the
signed-in user, so it can only do what that person is allowed to do, and
its changes are marked as made by the assistant in the activity log.

**Set it up (admin)**

1. Go to **Settings → AI assistant**, open **Connections** and add a
   provider: Anthropic, OpenRouter, or any OpenAI-compatible server
   (Ollama, LM Studio, vLLM). API keys are encrypted in the database and
   never sent to the browser. Use **Test** to verify it.
2. On **General**, choose the connection and model, set the reasoning
   effort, approvals (ask before destructive actions by default) and
   optional token limits, then turn on **Enable the AI assistant**.
3. Optional: add **Skills** (extra instructions, optionally with HTTP
   tools) and **MCP servers** (external tools over HTTP; stdio servers
   are not supported on shared hosting).
4. Projects can override the model, effort, approvals, instructions and
   limits from **Project → AI assistant**.

**Keep it running without an open browser**

Requests are stored in the database and survive closing the tab. Where
the host allows it they finish right after the response is sent;
otherwise add a cron job (**Settings → AI assistant → Health** shows
the exact line):

```
* * * * * php /path/to/joseph/cli/agent-worker.php --max-seconds=50
```

Hosts that only offer URL cron can call `/agent/cron?key=...` instead.
A work in progress that is interrupted is never repeated blindly, so
records are not duplicated.

**For users**: the sparkle button at the bottom-left of a project opens
the chat (a bottom sheet on phones). You can switch tabs or close the
page; allow browser notifications to be told when it finishes. Limit
messages are shown in the chat with when they reset.

## Webhooks

Admins and project owners can configure outgoing webhooks (**Settings →
Webhooks**, or per-project) for events like `task.moved`,
`column.wip_reached`, `deal.won`. Each delivery is signed:

```
X-Joseph-Signature: sha256=<hex hmac_sha256(webhook_secret, raw_body)>
```

Verify it to confirm a request genuinely came from your Joseph instance.

## REST API and Swagger

Every action available in the UI is available over HTTP at `/api/v1/*`, authenticated with a bearer token
(**Profile → Agent access**). Tokens can be limited by scope (`read`, `write`, `crm`, `admin`) and restricted to
specific task boards or CRM pipelines. Interactive docs live at `/api/docs` (OpenAPI spec at `/api/v1/openapi`).
The same token also works for the MCP server at `/api/v1/mcp`.

## Language

Each user picks English, Spanish or Portuguese on their profile page. Translations live in `lang/<locale>/`;
run `php cli/check-i18n.php` to verify that every key exists in every language.

## Environment variables (Docker)

Ports and database credentials in `docker-compose.yml` can be overridden from a `.env` file (see `.env.example`).
