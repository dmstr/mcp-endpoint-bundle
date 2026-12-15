<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Extension points

[Documentation index](README.md) · [Package README](../README.md)

Besides the scope resolvers ([scope.md](scope.md)) the application replaces two services by aliasing their interfaces, and reads one.

## Policy

`Dmstr\McpEndpoint\Policy\McpEndpointPolicyInterface` holds the application-wide rules and defaults:

| Method | Bundle default (`DefaultMcpEndpointPolicy`) |
|---|---|
| `allowWrite(): bool` | `false`: tools without `readOnlyHint: true` stay hidden and uncallable, even on endpoints with `readOnly: false` |
| `defaultMaxK(): int` | `10` (hard cap `McpEndpointPolicyInterface::MAX_K_LIMIT`, 50) |
| `defaultHybrid(): bool` | `false` |
| `defaultHybridWeight(): float` | `0.5` |

`allowWrite()` is the kill switch for write tools across all endpoints; the tool gate reads it on every request ([architecture.md](architecture.md)). The bundle itself never reads the three retrieval defaults: they are the fallback for a search tool when the endpoint leaves a key of `retrieval` unset.

```php
$retrieval = $endpointContext->get()?->getRetrieval() ?? [];
$maxK = $retrieval['maxK'] ?? $policy->defaultMaxK();
$k = min($requestedK, $maxK);
```

An application replaces the default by aliasing the interface, for example to an implementation that reads runtime settings:

```yaml
# config/services.yaml
Dmstr\McpEndpoint\Policy\McpEndpointPolicyInterface: '@App\Mcp\SettingsEndpointPolicy'
```

## Endpoint lookup

`Dmstr\McpEndpoint\Endpoint\McpEndpointProviderInterface::findEnabledBySlug(string $slug): ?McpEndpoint` returns the enabled endpoint of a slug and null for an unknown and a disabled one alike (both answer 404). The bundle aliases it to `DoctrineMcpEndpointProvider`, which also returns null for a slug that does not match `^[a-z0-9-]+$`. A test kernel may alias it to an in-memory implementation to test the protocol without a database.

## Request context

`Dmstr\McpEndpoint\Context\McpEndpointContext::get(): ?McpEndpoint` is the endpoint of the current MCP request. Only the controller fills it, after the slug lookup and the permission check, and it is reset after every request (tag `kernel.reset`). Empty means "not an endpoint request"; the tool gate, the decorators and the session store deny or isolate then, and a tool should see nothing. Useful methods of the endpoint for a tool: `getScopeIds(string $key)`, `getRetrieval()`, `allowsTool(string $name)`, `getSlug()`.

See also: [scope.md](scope.md), [architecture.md](architecture.md)
