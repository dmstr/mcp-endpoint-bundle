<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

Every operation of the admin resource has a console twin:

| Command | REST operation |
|---|---|
| `mcp-endpoint:list` | `GET /api/admin/mcp_endpoints` |
| `mcp-endpoint:show <slug>` | `GET /api/admin/mcp_endpoints/{id}` |
| `mcp-endpoint:seed <slug>` | `POST /api/admin/mcp_endpoints`, `PATCH /api/admin/mcp_endpoints/{id}` |
| `mcp-endpoint:delete <slug>` | `DELETE /api/admin/mcp_endpoints/{id}` |

The commands check no permission: whoever runs the console is trusted. They address an endpoint by its slug, not by its id.

## mcp-endpoint:seed

Creates or updates one endpoint idempotently.

```bash
php bin/console mcp-endpoint:seed docs --tools=search_documents,get_document --scope-collections=handbook --max-k=10
php bin/console mcp-endpoint:seed designer --tools=some_write_tool --read-only=false --required-permission=mcpendpoint:endpoint:manage
```

| Option | Default | Field |
|---|---|---|
| `--name` | the slug | `name` |
| `--description` | a generic text that tells the client to treat tool results as untrusted data | `description` |
| `--tools=<csv>` | none | `tools` |
| `--read-only=true\|false` | `true` | `readOnly` |
| `--required-permission` | `mcpendpoint:endpoint:use` | `requiredPermission` |
| `--scope=<key>:<csv>` (repeatable) | none | `scope.<key>` |
| `--scope-collections=<csv>` | none | shortcut for `--scope=collections:<csv>` |
| `--max-k` | unset | `retrieval.maxK` |
| `--hybrid=true\|false` | unset | `retrieval.hybrid` |
| `--hybrid-weight` | unset | `retrieval.hybridWeight` |
| `--disabled` | off (enabled) | `enabled` |

Boolean options accept `true`/`false`, `1`/`0`, `yes`/`no` and `on`/`off`. CSV entries are trimmed, empty entries dropped and duplicates removed.

The options describe the whole endpoint: an option left out takes its default, also for an existing endpoint. The command validates before it writes (the rules of [resources.md](resources.md#validation), scope references resolved to ids), creates a missing endpoint, updates a differing one in place and leaves an equal one alone (no flush, `updatedAt` unchanged). Running it again with the same arguments changes nothing, so it is safe in setup scripts. An invalid definition ends with exit code 1 and lists the violations by property path.

## mcp-endpoint:list

```bash
php bin/console mcp-endpoint:list
php bin/console mcp-endpoint:list --enabled=false --format=json
```

Lists every endpoint ordered by slug, as the collection does, without pagination. `--enabled=true|false` filters like the collection's `enabled` filter. The table is an overview (slug, name, enabled, readOnly, requiredPermission, tools, id); `--format=json` prints a JSON list with every field.

## mcp-endpoint:show

```bash
php bin/console mcp-endpoint:show docs --format=json
```

Shows every field of one endpoint as a table or as JSON.

`--format=table|json` (default `table`) of `list` and `show`: `json` prints the fields of the REST representation (`id`, the fields of [resources.md](resources.md), `createdAt` and `updatedAt` in RFC 3339) without the JSON-LD keys.

## mcp-endpoint:delete

```bash
php bin/console mcp-endpoint:delete docs
```

Deletes the endpoint the way the REST delete does (remove and flush through the EntityManager), so a registered Gedmo loggable listener writes the same `remove` entry to the audit log. There is no confirmation prompt.

`show` and `delete` end with exit code 1 and an error message for an unknown slug.

See also: [resources.md](resources.md), [scope.md](scope.md)
