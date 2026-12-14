<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:30:49 UTC -->

# Scope

[Documentation index](README.md) · [Package README](../README.md)

The scope of an endpoint says what its tools may see, per scope key: `{"collections": ["<uuid>", "<uuid>"]}`. The bundle knows no scope key itself; tools declare them and resolvers of the application or another bundle fill them.

## Scope keys of tools

A tool that only makes sense with a scope declares the scope key in its MCP `meta` (key `de.dmstr/scope`, constant `Dmstr\McpEndpoint\Tool\ToolInspector::SCOPE_META_KEY`):

```php
new McpTool(
    name: 'search_documents',
    annotations: ['readOnlyHint' => true],
    meta: ['de.dmstr/scope' => 'collections'],
    // ...
)
```

An endpoint that allows such a tool needs a non-empty `scope.collections` (422 at `scope/collections` otherwise). The tool reads the ids of the current endpoint from `Dmstr\McpEndpoint\Context\McpEndpointContext` and is expected to see nothing for an empty list:

```php
$ids = $this->endpointContext->get()?->getScopeIds('collections') ?? [];
```

`getScopeIds()` returns an empty list for a key that is not set. The context is empty outside an endpoint request ([extension-points.md](extension-points.md#request-context)).

## Scope resolvers

References of a scope key, for example names or UUIDs of document collections, are resolved to the ids that are stored by a service implementing `Dmstr\McpEndpoint\Scope\ScopeResolverInterface`:

```php
<?php

declare(strict_types=1);

namespace App\Mcp;

use Dmstr\McpEndpoint\Scope\ScopeResolverInterface;
use Dmstr\McpEndpoint\Scope\UnknownScopeReferenceException;

final class CollectionScopeResolver implements ScopeResolverInterface
{
    public function __construct(private readonly CollectionRepository $collections)
    {
    }

    public function scopeKey(): string
    {
        return 'collections';
    }

    /**
     * @param list<string> $refs
     *
     * @return list<string> one id per reference, in the order of $refs
     */
    public function resolve(array $refs): array
    {
        $ids = [];
        $unknown = [];
        foreach ($refs as $ref) {
            $collection = $this->collections->findOneByNameOrId($ref);
            if (null === $collection) {
                $unknown[] = $ref;
                continue;
            }
            $ids[] = (string) $collection->getId();
        }
        if ([] !== $unknown) {
            throw new UnknownScopeReferenceException($unknown);
        }

        return $ids;
    }
}
```

`CollectionRepository` stands for the application's own lookup. A resolver must resolve an id to itself, so that validating a stored scope again changes nothing. It throws `UnknownScopeReferenceException` with every reference that resolves to nothing or to more than one target; duplicates in the result are removed by the caller.

With autoconfiguration the service is tagged `dmstr_mcp_endpoint.scope_resolver` (constant `Dmstr\McpEndpoint\McpEndpointBundle::SCOPE_RESOLVER_TAG`) automatically; a service defined in another bundle with autoconfigure off adds the tag itself. One resolver per scope key: two resolvers for the same key throw a `LogicException` on the first lookup. A scope key without resolver accepts no references (422 at `scope/<key>`).

## Deleted targets

There is no foreign key between an endpoint and the ids in its scope, because the scope is a JSON object of id lists for any scope key of any bundle. Two mechanisms keep a deleted target from blocking an endpoint:

- **Pruning on delete.** `Dmstr\McpEndpoint\Scope\ScopePruner` removes an id from the scope of every endpoint (`removeId(<key>, <id>)`, for the key `collections` also `removeCollection(<id>)`) and returns the number of changed endpoints. The owner of the target calls it when it deletes one, ideally in the same transaction. The pruner changes the endpoints through the EntityManager, so the change is audited and rolls back with the caller's transaction. It does not validate: an endpoint whose scope loses its last id keeps working with an empty scope (its tools see nothing) and needs a new scope on its next save. The emptied key stays as an empty list, and ids are compared case-insensitively.
- **Tolerant validation.** An id that no longer resolves but is already in the stored scope (the original data of the unit of work) is dropped silently on the next save instead of answering 422, so a target deleted past the pruner (for example by SQL) does not block an unrelated change to the endpoint. A new unknown reference is still a 422 at `scope/<key>/<i>`. When dropping leaves a scope empty that an allowed tool requires, the 422 at `scope/<key>` names the deleted ids (`its last reference(s) "<id>" no longer exist (deleted)`), so the caller sees why the scope became empty.

Tools are still expected to skip a dead id silently, because an endpoint may hold one until its next save.

See also: [resources.md](resources.md), [extension-points.md](extension-points.md)
