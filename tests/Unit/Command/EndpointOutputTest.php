<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:23:01 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Tests\Unit\Command;

use Dmstr\McpEndpoint\Command\EndpointOutput;
use Dmstr\McpEndpoint\Entity\McpEndpoint;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Kernel- and database-free test of the output shared by
 * `mcp-endpoint:list` and `mcp-endpoint:show`.
 */
final class EndpointOutputTest extends TestCase
{
    /** The fields are exactly the properties in the read group of the resource, in declaration order. */
    public function testFieldsAreTheReadGroupOfTheResource(): void
    {
        $readProperties = [];
        foreach ((new \ReflectionClass(McpEndpoint::class))->getProperties() as $property) {
            foreach ($property->getAttributes(Groups::class) as $attribute) {
                if (\in_array(McpEndpoint::GROUP_READ, $attribute->newInstance()->groups, true)) {
                    $readProperties[] = $property->getName();
                }
            }
        }

        self::assertSame($readProperties, array_keys(EndpointOutput::fields(new McpEndpoint())));
    }

    public function testFieldValues(): void
    {
        $endpoint = (new McpEndpoint())
            ->setSlug('docs')
            ->setName('Docs')
            ->setDescription('Product documentation.')
            ->setEnabled(false)
            ->setTools(['search_documents'])
            ->setReadOnly(true)
            ->setScope(['collections' => ['c1']])
            ->setRetrieval(['maxK' => 20, 'hybridWeight' => 0.3]);

        $fields = EndpointOutput::fields($endpoint);

        self::assertSame($endpoint->getId()->toRfc4122(), $fields['id']);
        self::assertSame('docs', $fields['slug']);
        self::assertFalse($fields['enabled']);
        self::assertSame(['search_documents'], $fields['tools']);
        self::assertSame('mcpendpoint:endpoint:use', $fields['requiredPermission']);
        self::assertSame(['collections' => ['c1']], $fields['scope']);
        self::assertSame(['maxK' => 20, 'hybridWeight' => 0.3], $fields['retrieval']);
        self::assertSame($endpoint->getCreatedAt()->format(\DateTimeInterface::RFC3339), $fields['createdAt']);
    }

    public function testCells(): void
    {
        self::assertSame('true', EndpointOutput::cell(true));
        self::assertSame('false', EndpointOutput::cell(false));
        self::assertSame('["a","b"]', EndpointOutput::cell(['a', 'b']));
        self::assertSame('{"collections":["c1"]}', EndpointOutput::cell(['collections' => ['c1']]));
        self::assertSame('[]', EndpointOutput::cell([]));
        self::assertSame('docs', EndpointOutput::cell('docs'));
    }

    public function testFormatDefaultsToTableAndAcceptsJson(): void
    {
        self::assertSame(EndpointOutput::FORMAT_TABLE, EndpointOutput::format(self::input([])));
        self::assertSame(EndpointOutput::FORMAT_JSON, EndpointOutput::format(self::input(['--format' => 'json'])));
    }

    public function testUnknownFormatIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('--format must be table or json.');

        EndpointOutput::format(self::input(['--format' => 'xml']));
    }

    /**
     * @param array<string, string> $parameters
     */
    private static function input(array $parameters): ArrayInput
    {
        $command = new Command('test');
        EndpointOutput::addFormatOption($command);

        return new ArrayInput($parameters, $command->getDefinition());
    }
}
