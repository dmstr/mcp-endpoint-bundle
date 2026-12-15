<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Architecture

[Documentation index](README.md) · [Package README](../README.md)

The bundle does not run its own MCP server. It wraps the server of `symfony/mcp-bundle` and the MCP layer of API Platform: a controller in front, decorators of two API Platform services and one low-priority request handler behind, all sharing one decision, the tool gate.

## Request flow

```mermaid
flowchart TD
    R["Request /mcp/{slug}"] --> F["Firewall: 401 without login"]
    F --> C["McpEndpointController"]
    C -->|"unknown or disabled"| N404["404"]
    C -->|"requiredPermission denied"| N403["403"]
    C -->|"endpoint into McpEndpointContext"| S["MCP server, built per request"]
    S -->|"tools/list, resources/list"| A["EndpointAccessChecker"]
    S -->|"tools/call of API Platform tools"| H["EndpointHandler"]
    S -->|"prompts, resources/read, other tools"| U["UnservedRequestHandler"]
    A --> G{"EndpointToolGate"}
    H --> G
    G -->|"allowed"| T["API Platform tool, own security applies"]
    G -->|"denied"| X["hidden or method not found"]
```

A request to `/mcp/<slug>` passes these steps:

1. **Controller** (`Controller\McpEndpointController`): looks the slug up through `McpEndpointProviderInterface` (unknown or disabled: 404), checks `requiredPermission` with `isGranted()` (403 before the MCP transport runs; the permission voter decides), puts the endpoint into the request-scoped `Context\McpEndpointContext` (only the controller fills it) and builds the configured server per request from a clone of its builder, with the endpoint's `description` as `instructions`. The SDK builder memoizes its configuration on the first `build()`, and the controller of `symfony/mcp-bundle` offers no hook before it, so the controller repeats its few lines of transport handling.
2. **Tool gate** (`Security\EndpointToolGate`), one decision for listing and calling. Default deny: no endpoint in the context, a name off the allowlist, a name that is no API Platform `McpTool`, and a tool without `readOnlyHint: true` while the endpoint is `readOnly` or `McpEndpointPolicyInterface::allowWrite()` is false are all denied.
3. **Listing** (`Security\EndpointAccessChecker`, decorates `api_platform.mcp.security.expression_access_checker`): `tools/list` and `resources/list` show what the gate allows and the operation's `security` grants.
4. **Calling** (`Server\EndpointHandler`, decorates `api_platform.mcp.handler`): `supports()` answers like API Platform's handler (answering false would hand the call to the SDK's unfiltered `CallToolHandler`); `handle()` returns JSON-RPC "method not found" for every tool the gate denies and for `resources/read`, before any provider runs. With `call_guard: false` it passes every call through ([configuration.md](configuration.md#bundle-options)).
5. **Everything else** (`Server\UnservedRequestHandler`, tag `mcp.request_handler` with priority -1000, after the handler above and before the SDK's own handlers, which read the registry unfiltered): `tools/call` of names API Platform does not know, `resources/read`, `prompts/get`, `completion/complete` and resource subscriptions answer "method not found"; `prompts/list` and `resources/templates/list` answer an empty list. Endpoints publish tools only.

The operation's own `security` still applies when a tool runs (API Platform's `AccessCheckerProvider`).

## Sessions

`Session\EndpointSessionStore` decorates `mcp.server.<server>.session.store`. The SDK's store interface takes UUIDs, so each session id is mapped to a name-based UUID (v5) of the slug and the id under a fixed namespace; the client keeps seeing the id the SDK generated. A session opened on `/mcp/a` is unknown on `/mcp/b` (404), an invented session id is 404 as well, and `gc()` delegates. A missing session id after `initialize` answers 400, which is SDK behaviour. Since `mcp/sdk` 0.9 the session saves only the keys it changed, and `exists()` may throw `Mcp\Exception\SessionStoreException` for an unreachable store, which the SDK answers with 503; both pass through the decorator unchanged.

Every handshake revision up to 2025-11-25 requires a session, so the server needs a store that outlives the request: `cache` (a shared PSR-16 pool such as Redis) in production, `file` in a test kernel, where the array cache pool is reset between two requests of the test client.

## Services

| Service | Role |
|---|---|
| `McpEndpointController` | target of the application's route; registered only with the option `server` |
| `EndpointSessionStore` | decorator of `mcp.server.<server>.session.store`; registered only with the option `server` |
| `McpEndpointContext` | the endpoint of the current request, reset per request |
| `EndpointToolGate` | allow or deny one tool for the current endpoint |
| `EndpointAccessChecker`, `EndpointHandler` | decorators of API Platform's MCP access checker and handler |
| `UnservedRequestHandler` | default deny for everything that is not an API Platform tool |
| `ToolInspector` | finds an `McpTool` by name, reads its read-only hint and scope key |
| `ValidMcpEndpointValidator`, `RegisteredPermissionValidator` | validation of the entity ([resources.md](resources.md#validation)) |
| `ScopeResolverRegistry`, `ScopePruner` | scope ports ([scope.md](scope.md)) |

The services are defined in [`config/services.yaml`](../config/services.yaml) with autoconfigure off; the server-specific ones come from `McpEndpointBundle::loadExtension()`.

See also: [configuration.md](configuration.md), [extension-points.md](extension-points.md), [permissions.md](permissions.md)
