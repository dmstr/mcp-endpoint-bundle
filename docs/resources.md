<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Resources

[Documentation index](README.md) · [Package README](../README.md)

## McpEndpoint

| | |
|---|---|
| Routes | `GET /admin/mcp_endpoints`, `POST /admin/mcp_endpoints`, `GET /admin/mcp_endpoints/{id}`, `PATCH /admin/mcp_endpoints/{id}` (merge patch), `DELETE /admin/mcp_endpoints/{id}` |
| Table | `mcp_endpoint` ([migrations.md](migrations.md)) |
| Permission | `mcpendpoint:endpoint:manage` on every operation ([permissions.md](permissions.md)) |
| Pagination | 30 items per page, ordered by `slug` |
| OpenAPI tag | `MCP endpoints` |

The resource uses the route prefix `/admin`; with API Platform's usual `/api` prefix the routes are `/api/admin/mcp_endpoints`. `POST` answers 201.

| Field | Type | Default | Meaning |
|---|---|---|---|
| `id` | UUID | generated (v4) | read-only |
| `slug` | string, max. 100 | - | URL segment, `^[a-z0-9-]+$`, unique |
| `name` | string, max. 190 | - | display name |
| `description` | string, max. 4000 | `''` | sent to MCP clients as `instructions` of the `initialize` answer |
| `enabled` | bool | `true` | a disabled endpoint answers 404 like an unknown slug |
| `tools` | list of strings | `[]` | allowlist: names of API Platform `McpTool` operations |
| `readOnly` | bool | `true` | only tools with the annotation `readOnlyHint: true` may be listed |
| `requiredPermission` | string, max. 100 | `mcpendpoint:endpoint:use` | permission a caller needs, `^[a-z][a-z0-9]*(?::[a-z][a-z0-9_]*){1,2}$`; a role name never matches |
| `scope` | object | `{}` | per scope key a list of ids, e.g. `{"collections": ["<uuid>"]}` ([scope.md](scope.md)) |
| `retrieval` | object | `{}` | `maxK` (1 to 50), `hybrid`, `hybridWeight` (0 to 1) |
| `createdAt`, `updatedAt` | datetime | set by the entity | read-only |

Filters:

- `slug`: exact match, e.g. `?slug=docs`
- `enabled`: boolean, e.g. `?enabled=false`

The JSON fields have their own schemas, published in the OpenAPI document through [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) and used by the validator: [`scope.json`](../src/Entity/McpEndpoint/scope.json) (keys `^[a-z][a-z0-9_]*$`, at most 200 references of at most 190 characters per key) and [`retrieval.json`](../src/Entity/McpEndpoint/retrieval.json) (no other keys).

The bundle stores `retrieval` and checks its structure, nothing more: it applies no defaults and no clamping. A search tool reads the limits from the endpoint and falls back to the policy defaults for unset keys ([extension-points.md](extension-points.md#policy)).

## Validation

The class constraint `ValidMcpEndpoint` answers 422 with JSON-pointer-like property paths:

- `tools/<i>`: the name is not an MCP tool (looked up through `api_platform.mcp.metadata.operation.mcp_factory`), is listed twice, is not a string, or the tool lacks `readOnlyHint: true` while `readOnly` is true (a missing hint counts as writing, the MCP default);
- `scope/<key>`: an allowed tool declares the scope key `<key>` in its MCP `meta` and `scope.<key>` is empty, or no scope resolver handles `<key>` while it holds references;
- `scope/<key>/<i>`: the resolver of `<key>` does not know the reference and it is new, i.e. not already in the stored scope ([scope.md](scope.md#deleted-targets));
- `scope...`, `retrieval/<key>`: the structure does not match the schema files (for example `maxK` above 50);
- `slug`, `name`, `description`, `requiredPermission`: pattern, length, uniqueness of the slug, and registration of the permission.

`requiredPermission` must be a registered permission when the application publishes the container parameter `za7_core.permissions.registered` (a list of strings); without the parameter only the format is checked ([permissions.md](permissions.md)).

When every scope reference resolves, the validator replaces the references with the resolved ids, so the ids are what is stored. Resolving an id again yields the id, so validation is idempotent. `mcp-endpoint:seed` runs the same validation.

## Audit

The entity is Gedmo `Loggable` and every configuration field is `Versioned`. When the application registers a loggable listener, for example through [dmstr/doctrine-audit-log-bundle](https://github.com/dmstr/doctrine-audit-log-bundle), creation, every change and deletion are recorded, through the API, the console commands and the `ScopePruner` alike. Without a listener nothing is recorded.

See also: [console-commands.md](console-commands.md), [scope.md](scope.md), [permissions.md](permissions.md)
