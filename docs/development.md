<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

## Tests

The PHPUnit configuration `phpunit.dist.xml` has two suites:

- `unit` (`tests/Unit`): no kernel, no database.
- `integration` (`tests/Integration`): boots `tests/Kernel/TestKernel.php`, a minimal host application with API Platform, `symfony/mcp-bundle` (one server, `file` sessions, literal DNS rebinding lists), the route `/mcp/{slug}`, header-based test authentication (`X-Test-Roles`, `X-Test-User`, `X-Test-Auth: anonymous`), a test permission voter, the audit log and test-only MCP tools (`tests/Fixtures/Tool`). The MCP protocol tests take their endpoints from an in-memory provider and need no database. Tests in the group `database` need PostgreSQL from `DATABASE_URL`; their schema comes from the migrations.

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpunit --testsuite integration --exclude-group database
# with a PostgreSQL server:
DATABASE_URL='postgresql://app:app@127.0.0.1:5432/mcp_endpoint_test?serverVersion=18&charset=utf8' vendor/bin/phpunit
```

The test runs need PHP 8.5 with `pdo_pgsql`. `phpunit.dist.xml` sets the `DATABASE_URL` above as default; an existing environment variable takes precedence. A throwaway server for the `database` group:

```bash
docker run --rm -d --name mcp-endpoint-test-db -p 5432:5432 \
  -e POSTGRES_USER=app -e POSTGRES_PASSWORD=app -e POSTGRES_DB=mcp_endpoint_test postgres:18
```

The kernel variants are selected by the kernel environment:

| Environment | Variant |
|---|---|
| `test` | the default kernel |
| `test_no_voter` | no permission voter, for the fail-closed tests |
| `test_no_call_guard` | `call_guard: false`, to prove that the handler decorator blocks unlisted tools |
| `test_paging` | `pagination_limit` 1 on the MCP server |
| `test_host_app` | no `api_platform.mapping.paths`, with a resource in the host's default directory |

`tests/Kernel/TestKernel.php` and `tests/Kernel/TestPermissionVoter.php` are a complete minimal implementation of the voter contract in [permissions.md](permissions.md).

## CI

The GitHub Action `.github/workflows/tests.yml` runs `composer validate --strict` and both suites on PHP 8.5 with a PostgreSQL 18 service container, for pushes to `main`, `master` and `feature/**` and for pull requests.

## Upgrading the MCP packages

`mcp/sdk` and `symfony/mcp-bundle` are experimental, so upgrades stay deliberate. `McpEndpointController` repeats `McpController::handle()` of `symfony/mcp-bundle` (0.15.0) and has to be compared on every upgrade of that package. `mcp/sdk` 0.10 splits namespaces and is not supported yet.

`api-platform/core` 4.4.8 is the first 4.4 release that supports `mcp/sdk` 0.9, hence the lower bound `^4.4.8`. Its MCP layer needs `symfony/object-mapper`, which the bundle installs as a dependency.

See also: [architecture.md](architecture.md), [permissions.md](permissions.md)
