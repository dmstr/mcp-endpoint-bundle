<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Migrations

[Documentation index](README.md) · [Package README](../README.md)

The bundle registers its migrations path `migrations/` under the namespace `Dmstr\McpEndpoint\Migrations` (prepended `doctrine_migrations.migrations_paths`). Run them with the application's migrations:

```bash
php bin/console doctrine:migrations:migrate
```

| Migration | Change |
|---|---|
| `Dmstr\McpEndpoint\Migrations\Version20261008223000` | creates the table `mcp_endpoint` with the unique index `uniq_mcp_endpoint_slug` |
| `Dmstr\McpEndpoint\Migrations\Version20261031200000` | renames `required_role` to `required_permission`, default `mcpendpoint:endpoint:use`; the stored value `ROLE_USER` becomes `mcpendpoint:endpoint:use`, other role values stay and are for the application's own migration to map |

The migrations are written for PostgreSQL: they create `UUID`, `JSON` and `TIMESTAMP(0) WITH TIME ZONE` columns. Existing databases store these class names in their migrations table, so they never change.

See also: [resources.md](resources.md), [configuration.md](configuration.md#prepended-configuration)
