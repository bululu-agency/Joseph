<p align="center">
  <img src="docs/logo.png" alt="Joseph" width="140">
</p>

<h1 align="center">JOSEPH</h1>
<p align="center"><em>Simple tool for team organization</em></p>

Joseph is a self-hosted Kanban board and lightweight CRM for small teams. Plain PHP and MySQL on the server, a compiled Svelte frontend, and no Composer, Node or background workers needed in production, so it runs on ordinary shared hosting.

- **Task boards and CRM pipelines** with columns, WIP limits, custom properties, comments and deal tracking
- **Webhooks** (signed, per project or global) and **email notifications** over SMTP
- **REST API with Swagger docs** and an **MCP server**, using scoped tokens that can be limited to specific projects
- **English, Spanish and Portuguese**, chosen per user

| | |
|---|---|
| ![Dashboard](docs/screenshots/01-dashboard.png) | ![Task details](docs/screenshots/03-task-details.png) |
| ![CRM deal](docs/screenshots/05-crm-deal.png) | ![Webhooks](docs/screenshots/07-webhooks.png) |

![Task board](docs/screenshots/02-task-board.png)
![CRM pipeline](docs/screenshots/04-crm-pipeline.png)
![API tokens](docs/screenshots/06-api-tokens.png)
![API docs](docs/screenshots/08-api-docs.png)

## Install

1. Download `joseph-vX.Y.Z.zip` from the [Releases](../../releases) page. Don't deploy a raw git checkout, because it has no compiled frontend.
2. Unzip it on your host (PHP 8.1+, MySQL 5.7+ or MariaDB 10.3+) and make `config/` and `storage/` writable.
3. Open `/install.php` and follow the wizard. Delete `install.php` when it finishes.

Local development with Docker, the API, MCP and webhook details are in the [guide](docs/GUIDE.md).

## License and owner

Joseph is owned by **[Bululu Agency](https://bululu.agency)** and released under the [PolyForm Noncommercial License 1.0.0](LICENSE). You may use, study and modify it for noncommercial purposes. Selling it, offering it as a paid service, or any other commercial use requires written authorization from Bululu Agency.
