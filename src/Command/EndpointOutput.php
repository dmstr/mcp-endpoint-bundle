<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:23:01 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Command;

use Dmstr\McpEndpoint\Entity\McpEndpoint;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Output shared by the read commands `mcp-endpoint:list` and
 * `mcp-endpoint:show`: the fields of an endpoint as a client of
 * `/api/admin/mcp_endpoints` sees them (serializer group
 * {@see McpEndpoint::GROUP_READ}, same names, same order, dates in RFC 3339
 * like API Platform's date normalizer), and the `--format` option.
 */
final class EndpointOutput
{
    public const string FORMAT_TABLE = 'table';
    public const string FORMAT_JSON = 'json';
    public const array FORMATS = [self::FORMAT_TABLE, self::FORMAT_JSON];

    public const string NOT_FOUND = 'MCP endpoint "%s" not found.';

    /**
     * The fields of the REST representation, without the JSON-LD keys
     * (`@id`, `@type`, `@context`).
     *
     * @return array{id: string, slug: string, name: string, description: string, enabled: bool, tools: list<string>, readOnly: bool, requiredPermission: string, scope: array<string, list<string>>, retrieval: array<string, mixed>, createdAt: string, updatedAt: string}
     */
    public static function fields(McpEndpoint $endpoint): array
    {
        return [
            'id' => $endpoint->getId()->toRfc4122(),
            'slug' => $endpoint->getSlug(),
            'name' => $endpoint->getName(),
            'description' => $endpoint->getDescription(),
            'enabled' => $endpoint->isEnabled(),
            'tools' => $endpoint->getTools(),
            'readOnly' => $endpoint->isReadOnly(),
            'requiredPermission' => $endpoint->getRequiredPermission(),
            'scope' => $endpoint->getScope(),
            'retrieval' => $endpoint->getRetrieval(),
            'createdAt' => $endpoint->getCreatedAt()->format(\DateTimeInterface::RFC3339),
            'updatedAt' => $endpoint->getUpdatedAt()->format(\DateTimeInterface::RFC3339),
        ];
    }

    /** Pretty-printed JSON of the `json` format. */
    public static function json(mixed $data): string
    {
        return json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }

    /**
     * A field value as a table cell: booleans as true/false, lists and
     * objects as compact JSON.
     *
     * @param string|int|float|bool|array<mixed> $value
     */
    public static function cell(string|int|float|bool|array $value): string
    {
        return match (true) {
            \is_bool($value) => $value ? 'true' : 'false',
            \is_array($value) => json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR),
            default => (string) $value,
        };
    }

    public static function addFormatOption(Command $command): void
    {
        $command->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output format: '.implode(' or ', self::FORMATS), self::FORMAT_TABLE);
    }

    /**
     * @throws \InvalidArgumentException for a format other than table or json
     */
    public static function format(InputInterface $input): string
    {
        $format = $input->getOption('format');
        if (!\in_array($format, self::FORMATS, true)) {
            throw new \InvalidArgumentException(\sprintf('--format must be %s.', implode(' or ', self::FORMATS)));
        }

        return $format;
    }
}
