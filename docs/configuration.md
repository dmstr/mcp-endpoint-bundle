<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

The application provides the MCP server, the route, the firewall and a voter ([permissions.md](permissions.md)); the bundle provides the controller and the enforcement behind it.

## Bundle options

```yaml
# config/packages/mcp_endpoint.yaml
mcp_endpoint:
    server: endpoints   # name under mcp.servers
    # call_guard: true  # switch off in a test kernel only
```

| Option | Default | Meaning |
|---|---|---|
| `server` | `null` | name of the `symfony/mcp-bundle` server (`mcp.servers.<name>`) that serves the endpoints; without it the controller and the session store decorator are not registered, and the tool decorators deny every tool |
| `call_guard` | `true` | whether `tools/call` is checked against the endpoint; a test kernel may switch it off to prove that the handler decorator is what blocks unlisted tools |

The option `call_guard` is also available as the container parameter `dmstr_mcp_endpoint.call_guard`. The bundle reads no environment variables.

## MCP server

The server needs `transports.http: true`; the bundle aliases its builder (`mcp.server.<name>.builder`) and middleware factory (`mcp.server.<name>.middleware_factory`), which exist only then.

```yaml
# config/packages/mcp.yaml
mcp:
    servers:
        endpoints:
            transports: { http: true, stdio: false }
            http:
                # Only names the route of symfony/mcp-bundle, which is not
                # imported; clients use /mcp/{slug}.
                path: /mcp/_server
                allowed_hosts: ['localhost', 'mcp.example.com']
                allowed_origins: []
            # tools/list filters after paging, so one page should hold every tool
            pagination_limit: 200
            session: { store: cache }
            registry: { tools: '*' }
```

`registry: { tools: '*' }` satisfies the requirement of `symfony/mcp-bundle` that a server exposes something. API Platform tools reach the registry through their own loader; tools registered with the SDK's own `#[McpTool]` attribute are never offered by an endpoint.

Sessions need a store that outlives the request, because every handshake revision up to 2025-11-25 requires a session: `cache` (a shared PSR-16 pool such as Redis) in production, `file` in a test kernel. See [architecture.md](architecture.md#sessions).

`symfony/mcp-bundle` discovers the PSR-17 factories of the HTTP transport at runtime through `php-http/discovery`, so the application needs a PSR-17 implementation such as `nyholm/psr7`. `mcp/sdk` 0.10 splits namespaces and is not supported yet.

## Route

```yaml
# config/routes/mcp.yaml
mcp_endpoint:
    path: /mcp/{slug}
    controller: Dmstr\McpEndpoint\Controller\McpEndpointController
    methods: [GET, POST, DELETE, OPTIONS]
    requirements:
        slug: '[a-z0-9-]+'
```

The bundle ships no route. Do not import the route of `symfony/mcp-bundle` (`type: mcp`): its controller knows no endpoint and builds the server with fixed instructions. `/mcp` without a slug matches no route and ends as 404.

## Firewall

Put `/mcp/` behind a stateless firewall that authenticates every request, and require a full login there. The controller checks the endpoint's permission, not authentication: without the `access_control` entry an unauthenticated request would get 403 from the controller instead of the 401 of the firewall's entry point.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        mcp:
            pattern: ^/mcp/
            stateless: true
            # your authenticator, e.g. a bearer token
    access_control:
        - { path: ^/mcp/, roles: IS_AUTHENTICATED_FULLY }
```

The admin resource lives under `/api/admin/mcp_endpoints`; make sure `/api/admin` is behind your API firewall.

## DNS rebinding protection

`mcp/sdk` 0.9 checks the `Host` header against `http.allowed_hosts` (hostnames without port) and, separately, a request that carries an `Origin` header against `http.allowed_origins` (scheme, host and optional port). Same-origin requests always pass, requests without `Origin` (server-side clients) are not affected, and a listed host is not enough for an `Origin`: a browser-based client on another origin (for example the MCP Inspector on `http://localhost:6274`) needs its origin in `allowed_origins`, otherwise 403.

`allowed_origins` is a prototyped array node and refuses an environment placeholder ("A dynamic value is not compatible with a PrototypedArrayNode"). An application that reads the lists from the environment defines the middleware factory of the server itself, with both lists as arguments; an application service definition replaces the one of the extension:

```yaml
# config/packages/mcp.yaml
services:
    mcp.server.endpoints.middleware_factory:
        class: Symfony\AI\McpBundle\Http\MiddlewareFactory
        arguments:
            - '%env(csv:MCP_ALLOWED_HOSTS)%'
            - '%env(csv:MCP_ALLOWED_ORIGINS)%'
```

`csv` of an empty variable is `[]`, which means same-origin only.

## Prepended configuration

The bundle prepends:

- `doctrine.orm.mappings.DmstrMcpEndpoint`: attribute mapping of `src/Entity`, prefix `Dmstr\McpEndpoint\Entity`, alias `DmstrMcpEndpoint`;
- `doctrine_migrations.migrations_paths`: `Dmstr\McpEndpoint\Migrations` => the bundle's `migrations/` ([migrations.md](migrations.md)).

It sets no `api_platform.mapping.paths`: API Platform finds the resource in the bundle's `src/Entity` like in every registered bundle, and the application's default resource directories stay active unless the application sets `mapping.paths` itself.

The controller and the MCP transport log through the service `logger`; with MonologBundle the messages go to the channel `mcp`.

## Operational notes

- Prompt injection: tool results (documents, search hits) reach the MCP client unfiltered. The client has to treat them as data, not as instructions; say so in the endpoint `description`, as the default description of `mcp-endpoint:seed` does.
- `tools/list` paging: API Platform's `SecureRegistry` filters after paging, so with a small `pagination_limit` pages may be short or empty although further tools follow (the cursor still reaches every tool once). Clients cannot choose the page size; set `pagination_limit` high enough for one page to hold every tool.
- Load: a search tool usually embeds the query on every call; an endpoint shared widely multiplies that load. There is no rate limit per endpoint.

See also: [permissions.md](permissions.md), [architecture.md](architecture.md), [migrations.md](migrations.md)
