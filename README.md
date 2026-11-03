# Joseph

A self-hosted Kanban board and lightweight CRM for small teams. Vanilla PHP
backend, Svelte frontend compiled ahead of time, MySQL database, and a
built-in MCP server so AI agents can work the board too. Designed to run
on ordinary shared hosting — no Composer, no Node, no background workers
required on the server.

The full architecture is documented in [`docs/TECHNICAL_PLAN.md`](docs/TECHNICAL_PLAN.md).

## Installing (production)

1. Download the `joseph-vX.Y.Z.zip` file from the project's
   [GitHub Releases](../../releases) page — **do not** deploy a raw git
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

This repo has no native-PHP or native-Node requirement for you either —
everything below can run through Docker if you don't have PHP/Node
installed, by swapping `php`/`npm` for `docker run php:8.3-cli php` /
`docker run node:22 npm` etc.

```bash
# Frontend toolchain
npm install
npm run dev          # Vite dev server with hot reload, http://localhost:5173

# Backend (separate terminal)
php -S localhost:8000 -t public

# Database migrations
php cli/migrate.php status
php cli/migrate.php up
```

With `app.debug` set to `true` in `config/config.php` and the Vite dev
server running, pages load their islands from the dev server with hot
module reload. Without it, PHP serves whatever `npm run build` last
produced in `public/assets/build/`.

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

## Webhooks

Admins and project owners can configure outgoing webhooks (**Settings →
Webhooks**, or per-project) for events like `task.moved`,
`column.wip_reached`, `deal.won`. Each delivery is signed:

```
X-Joseph-Signature: sha256=<hex hmac_sha256(webhook_secret, raw_body)>
```

Verify it to confirm a request genuinely came from your Joseph instance.

## License

Not yet decided — add one before distributing.
