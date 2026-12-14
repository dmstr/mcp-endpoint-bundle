<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Permissions

[Documentation index](README.md) · [Package README](../README.md)

Every check is a permission attribute with `is_granted()` (subject `null`), not a role. Which roles hold a permission is decided by the application, so the bundle ships no default.

| Permission | Constant on `Dmstr\McpEndpoint\Security\McpEndpointPermissions` | Operations |
|---|---|---|
| `mcpendpoint:endpoint:manage` | `ENDPOINT_MANAGE` | every operation of `/api/admin/mcp_endpoints` |
| `mcpendpoint:endpoint:use` | `ENDPOINT_USE` | `/mcp/{slug}` of every endpoint whose `requiredPermission` is the default |

An endpoint may require any other permission of the application in `requiredPermission`; the controller checks it before the MCP transport runs. The application declares such permissions the same way as the bundle below. The console commands check no permission.

The bundle requires Symfony SecurityBundle: API Platform evaluates the `security` expression of the admin resource only with it, and the controller uses its service `security.authorization_checker`.

## The voter contract

The bundle declares its permission strings via the container tag `za7_core.permission` (attribute `permission`) on the carrier service `McpEndpointPermissions`. A platform bundle can collect this tag and map the permissions to roles in its configuration. The tag is a plain string, so the bundle depends on no such package: without a collector the tag has no effect. For example, a voter configured under `za7_core.permissions` takes:

```yaml
za7_core:
    permissions:
        mcpendpoint:endpoint:manage: [ROLE_ADMIN]
        mcpendpoint:endpoint:use: [ROLE_ADMIN]
```

The bundle reads one container parameter of such a platform: when `za7_core.permissions.registered` (a list of the collected permission strings) exists, `RegisteredPermissionValidator` refuses a `requiredPermission` that is not in it (422); without it only the format is checked.

Without any voter that supports the attributes, all access is denied: 403 for authenticated requests, administrators included, and 401 or a login redirect for anonymous ones. This is deliberate: a missing voter fails closed. On `/mcp/<slug>` the 403 comes before the MCP transport runs, so there is no session, no tool list and no tool call.

## A minimal voter

Without such a platform bundle, the smallest voter grants both permissions to one role:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class McpEndpointVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'mcpendpoint:');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
```

With autoconfiguration the voter is registered automatically. `getRoleNames()` does not resolve the role hierarchy; inject `RoleHierarchyInterface` if a parent role should grant the permissions too. An endpoint with a `requiredPermission` of another prefix needs a voter that supports that prefix as well.

See also: [resources.md](resources.md), [architecture.md](architecture.md)
