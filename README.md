<!-- file generated with AI assistance: Claude Code - 2026-11-25 17:03:00 UTC -->

# dmstr/mcp-endpoint-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/mcp-endpoint-bundle)](https://packagist.org/packages/dmstr/mcp-endpoint-bundle) [![Tests](https://github.com/dmstr/mcp-endpoint-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/mcp-endpoint-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/mcp-endpoint-bundle)](LICENSE)

MCP endpoint profiles for Symfony applications that publish API Platform `McpTool` operations through `symfony/mcp-bundle`. One `McpEndpoint` record per URL slug decides which slice of the tools a client sees at `/mcp/<slug>`: a tool allowlist, a read-only flag, the permission a caller needs, a scope (for example the document collections a search may use) and retrieval limits. The bundle ships the entity with its admin CRUD and validation, console commands, the ports an application plugs into and the request-time enforcement, which denies every tool an endpoint does not allow.

## Installation

Requirements: PHP >= 8.5, Symfony 7.4 with SecurityBundle, API Platform >= 4.4.8 with its MCP layer, `symfony/mcp-bundle` ^0.15 and `mcp/sdk` ^0.9 (both experimental), a PSR-17 implementation such as `nyholm/psr7`, Doctrine ORM 3 with DBAL 3 and DoctrineMigrationsBundle, PostgreSQL, [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) ^0.7.0, and a security voter for the bundle's permissions.

```bash
composer require dmstr/mcp-endpoint-bundle nyholm/psr7
```

Symfony Flex registers the bundle. Without Flex, add it and the bundles it builds on to `config/bundles.php`, next to FrameworkBundle, SecurityBundle, DoctrineBundle, DoctrineMigrationsBundle and ApiPlatformBundle:

```php
Symfony\AI\McpBundle\McpBundle::class => ['all' => true],
Dmstr\OpenApiJsonSchema\OpenApiJsonSchemaBundle::class => ['all' => true],
Dmstr\McpEndpoint\McpEndpointBundle::class => ['all' => true],
```

The bundle registers its Doctrine mapping and its migrations path; the application's migrations create the table `mcp_endpoint` ([docs/migrations.md](docs/migrations.md)):

```bash
php bin/console doctrine:migrations:migrate
```

## Configuration

Name the `symfony/mcp-bundle` server the endpoints run on:

```yaml
# config/packages/mcp.yaml
mcp:
    servers:
        endpoints:
            transports: { http: true, stdio: false }
            http: { path: /mcp/_server, allowed_hosts: ['mcp.example.com'] }
            pagination_limit: 200   # one tools/list page should hold every tool
            session: { store: cache }
            registry: { tools: '*' }

mcp_endpoint:
    server: endpoints
```

Route `/mcp/{slug}` to the bundle's controller, and do not import the route of `symfony/mcp-bundle` (`type: mcp`), whose controller knows no endpoint:

```yaml
# config/routes/mcp.yaml
mcp_endpoint:
    path: /mcp/{slug}
    controller: Dmstr\McpEndpoint\Controller\McpEndpointController
    methods: [GET, POST, DELETE, OPTIONS]
    requirements: { slug: '[a-z0-9-]+' }
```

`/mcp/` belongs behind a stateless firewall with `IS_AUTHENTICATED_FULLY`. The firewall, the DNS rebinding lists and both bundle options are in [docs/configuration.md](docs/configuration.md).

| Permission | Grants |
|---|---|
| `mcpendpoint:endpoint:manage` | every operation of the admin resource `/api/admin/mcp_endpoints` |
| `mcpendpoint:endpoint:use` | calling an endpoint; the default `requiredPermission` of a new endpoint |

The application needs a security voter that decides these attributes. Without one, every authenticated request gets 403, administrators included. [docs/permissions.md](docs/permissions.md) describes the voter contract and shows a minimal voter.

## Usage

```bash
# Create or update the endpoint /mcp/docs with two read-only tools
php bin/console mcp-endpoint:seed docs --tools=search_documents,get_document --scope-collections=handbook --max-k=10
php bin/console mcp-endpoint:list

# Connect an MCP client, e.g. Claude Code
claude mcp add --transport http docs https://mcp.example.com/mcp/docs --header "Authorization: Bearer $TOKEN"
```

A tool that needs a scope declares its key in the MCP `meta` and reads the ids of the current endpoint from `Dmstr\McpEndpoint\Context\McpEndpointContext`:

```php
new McpTool(name: 'search_documents', annotations: ['readOnlyHint' => true], meta: ['de.dmstr/scope' => 'collections'] /* ... */);

$collectionIds = $endpointContext->get()?->getScopeIds('collections') ?? [];
```

| Entry point | Purpose |
|---|---|
| `/mcp/{slug}` (route of the application) | MCP server of one endpoint |
| `/api/admin/mcp_endpoints` (`GET`, `POST`), `/api/admin/mcp_endpoints/{id}` (`GET`, `PATCH`, `DELETE`) | admin CRUD of the endpoints |
| `mcp-endpoint:seed`, `mcp-endpoint:list`, `mcp-endpoint:show`, `mcp-endpoint:delete` | console twins of the admin operations |
| `ScopeResolverInterface` (tag `dmstr_mcp_endpoint.scope_resolver`) | resolves scope references to ids |
| `McpEndpointPolicyInterface` | application-wide write switch and retrieval defaults |
| `ScopePruner` | removes the id of a deleted target from every endpoint |

## Features

- Endpoints as an admin resource, validated against the registered API Platform MCP tools ([docs/resources.md](docs/resources.md))
- Idempotent seed command and console twins of every admin operation ([docs/console-commands.md](docs/console-commands.md))
- Default deny: one tool gate decides listing and calling, prompts and resources are not served ([docs/architecture.md](docs/architecture.md))
- Sessions bound to the slug they were opened on ([docs/architecture.md](docs/architecture.md))
- Scopes per key with pluggable resolvers, tolerant of deleted targets ([docs/scope.md](docs/scope.md))
- Policy port for the write kill switch and retrieval defaults, replaceable endpoint lookup ([docs/extension-points.md](docs/extension-points.md))
- Permission attributes instead of roles, declared at a container tag ([docs/permissions.md](docs/permissions.md))
- Every configuration change audited when a Gedmo loggable listener is registered ([docs/resources.md](docs/resources.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
