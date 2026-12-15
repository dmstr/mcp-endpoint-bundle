<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [configuration.md](configuration.md) | Bundle options, MCP server, route, firewall, DNS rebinding protection, prepended configuration, operational notes |
| [resources.md](resources.md) | The admin resource `/api/admin/mcp_endpoints`: fields, filters, pagination, validation, audit |
| [console-commands.md](console-commands.md) | `mcp-endpoint:seed`, `list`, `show` and `delete` with their options |
| [scope.md](scope.md) | Scope keys of tools, scope resolvers, deleted targets |
| [extension-points.md](extension-points.md) | Policy, endpoint lookup, request context |
| [permissions.md](permissions.md) | Permission attributes, the container tag, writing a voter |
| [architecture.md](architecture.md) | Request flow from the controller to the tool, sessions |
| [migrations.md](migrations.md) | Table, migration classes |
| [development.md](development.md) | Running the tests, kernel variants, CI, upgrading `symfony/mcp-bundle` |

Where to start: [configuration.md](configuration.md) for the server, route and firewall, then [permissions.md](permissions.md), because without a voter every request is denied.
