<!-- file generated with AI assistance: Claude Code - 2026-11-25 17:03:00 UTC -->

# Changelog

All notable changes to this bundle. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/) and come from the Git tags.

## [Unreleased]

### Added

- `docs/permissions.md` with the voter contract and a minimal voter, and `docs/development.md` with the test kernel variants.

### Changed

- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (configuration, resources, console commands, scope, extension points, permissions, architecture, migrations, development).
- The documentation states that the bundle stores and validates `retrieval` but applies no policy defaults: a search tool falls back to `McpEndpointPolicyInterface` for unset keys. The README named `dmstr/openapi-json-schema-bundle` ^0.5; it now names the `^0.7.0` that `composer.json` requires, and the docs no longer repeat the range.
- The package description mentions the list, show and delete commands next to the idempotent seed command.

## [0.2.1] - 2026-12-15

### Changed

- Requires `dmstr/openapi-json-schema-bundle` `^0.7.0`; `^0.5` and `^0.6` are no longer allowed. The bundle's own code is unchanged: it does not call the dependency's `InputSchemaValidator`, whose exception classes changed in 0.7.0.

## [0.2.0] - 2026-12-14

### Added

- Console twins of the remaining operations of `/api/admin/mcp_endpoints`, next to `mcp-endpoint:seed` (create and update): `mcp-endpoint:list` (the collection, ordered by slug, option `--enabled=true|false` like the `enabled` filter), `mcp-endpoint:show <slug>` (the item) and `mcp-endpoint:delete <slug>` (the delete). `list` and `show` print a table or, with `--format=json`, the fields of the REST representation without the JSON-LD keys. `delete` removes the entity through the EntityManager like the REST delete, so the audit log gets the same `remove` entry. An unknown slug ends `show` and `delete` with exit code 1.

### Fixed

- The bundle no longer prepends its entity directory to `api_platform.mapping.paths`. API Platform scans the application's default resource directories (`src/ApiResource`, `src/Entity`, `config/api_platform`) only while that list is empty, so in an application without its own `mapping.paths` every resource of the application disappeared from the router. API Platform maps `src/Entity` of every registered bundle by itself, so `/api/admin/mcp_endpoints` stays registered without the prepend.

## [0.1.1] - 2026-12-08

### Changed

- `dmstr/openapi-json-schema-bundle` may be `^0.5 || ^0.6`. The bundle uses only the `JsonSchema` attribute and `JsonSchemaProviderInterface`, which 0.6 did not change; unit and integration suites pass on 0.5.0 and 0.6.1. Hosts on 0.6 (e.g. next to `dmstr/api-configuration-bundle` 0.9) can install the bundle now.

## [0.1.0] - 2026-11-25

Initial public release.

### Added

- The entity `McpEndpoint` (slug, tool allowlist, read-only flag, required permission, scope, retrieval limits) with its admin-only API Platform resource under `/api/admin/mcp_endpoints` and the class constraint `ValidMcpEndpoint` against the registered API Platform MCP tools.
- Request-time enforcement per `/mcp/{slug}`: `McpEndpointController`, the tool gate behind decorators of API Platform's MCP access checker and handler, the default-deny `UnservedRequestHandler` and the slug-bound `EndpointSessionStore`.
- Ports: scope resolvers (`ScopeResolverInterface`, autoconfigured), the policy `McpEndpointPolicyInterface` with the fail-closed `DefaultMcpEndpointPolicy`, the endpoint lookup `McpEndpointProviderInterface`, and `ScopePruner` for deleted scope targets.
- The seed command `mcp-endpoint:seed`.
- The permissions `mcpendpoint:endpoint:manage` and `mcpendpoint:endpoint:use`, announced at the container tag `za7_core.permission`; the host application provides the voter.
- The migrations `Dmstr\McpEndpoint\Migrations\Version20261008223000` and `Dmstr\McpEndpoint\Migrations\Version20261031200000` (table `mcp_endpoint`, PostgreSQL).
- PHPUnit suites `unit` and `integration` (test kernel with an MCP server, PostgreSQL for the group `database`) and a GitHub Action.

### Requirements

- Licence: MIT.
- PHP >= 8.5, Symfony 7.4, `mcp/sdk` ^0.9, `symfony/mcp-bundle` ^0.15, `api-platform/core` >=4.4.8 (^4.4.8), Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL.

[Unreleased]: https://github.com/dmstr/mcp-endpoint-bundle/compare/0.2.1...HEAD
[0.2.1]: https://github.com/dmstr/mcp-endpoint-bundle/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/dmstr/mcp-endpoint-bundle/compare/0.1.1...0.2.0
[0.1.1]: https://github.com/dmstr/mcp-endpoint-bundle/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/dmstr/mcp-endpoint-bundle/releases/tag/0.1.0
