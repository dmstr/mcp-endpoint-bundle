<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:23:01 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Tests\Integration;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use Dmstr\McpEndpoint\Entity\McpEndpoint;
use Dmstr\McpEndpoint\Tests\Fixtures\TestItemsScopeResolver;
use Dmstr\McpEndpoint\Tests\Fixtures\Tool\TestTools;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The console twins of the admin resource against the database:
 * `mcp-endpoint:list` and `mcp-endpoint:show` print what
 * `GET /api/admin/mcp_endpoints` and `GET /api/admin/mcp_endpoints/{id}`
 * return, `mcp-endpoint:delete` removes the row and writes the same `remove`
 * audit entry as `DELETE /api/admin/mcp_endpoints/{id}`, and an unknown slug
 * fails.
 *
 * Endpoints are created and read through the REST helpers of
 * {@see McpEndpointResourceTest}; rows carry its slug prefix plus
 * `console-`. Needs the PostgreSQL database from `DATABASE_URL`.
 */
#[Group('database')]
final class EndpointConsoleCommandsTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private const string SUB_PREFIX = 'console-';
    private const string PREFIX = McpEndpointResourceTest::PREFIX.self::SUB_PREFIX;

    protected function setUp(): void
    {
        McpEndpointResourceTest::cleanUp();
    }

    protected function tearDown(): void
    {
        McpEndpointResourceTest::cleanUp();
        parent::tearDown();
    }

    public function testListJsonMatchesTheRestCollection(): void
    {
        self::create('beta', ['enabled' => false]);
        self::create('alpha', ['description' => 'Product documentation.', 'tools' => [TestTools::SCOPED_TOOL], 'scope' => [TestItemsScopeResolver::KEY => ['alpha']], 'retrieval' => ['maxK' => 20, 'hybrid' => true, 'hybridWeight' => 0.3]]);
        $rest = McpEndpointResourceTest::request('GET', McpEndpointResourceTest::COLLECTION, null)->toArray();

        $tester = self::console('mcp-endpoint:list', ['--format' => 'json']);

        $expected = self::ours(array_map(self::withoutJsonLd(...), $rest['hydra:member']));
        self::assertSame([self::PREFIX.'alpha', self::PREFIX.'beta'], array_column($expected, 'slug'));
        self::assertSame($expected, self::ours(self::decode($tester)));
    }

    public function testListFiltersByEnabled(): void
    {
        self::create('on');
        self::create('off', ['enabled' => false]);

        $enabled = self::ours(self::decode(self::console('mcp-endpoint:list', ['--format' => 'json', '--enabled' => 'true'])));
        $disabled = self::ours(self::decode(self::console('mcp-endpoint:list', ['--format' => 'json', '--enabled' => 'false'])));

        self::assertSame([self::PREFIX.'on'], array_column($enabled, 'slug'));
        self::assertSame([self::PREFIX.'off'], array_column($disabled, 'slug'));
    }

    public function testListTableShowsTheStoredEndpoints(): void
    {
        $id = self::create('table', ['name' => 'Table endpoint', 'enabled' => false]);

        $display = self::console('mcp-endpoint:list')->getDisplay();

        $line = self::lineWith($display, self::PREFIX.'table');
        foreach (['Table endpoint', 'false', 'true', 'mcpendpoint:endpoint:use', TestTools::READ_TOOL, $id] as $expected) {
            self::assertStringContainsString($expected, $line);
        }
    }

    public function testShowJsonMatchesTheRestItem(): void
    {
        $id = self::create('show', ['description' => 'Product documentation.', 'tools' => [TestTools::SCOPED_TOOL], 'scope' => [TestItemsScopeResolver::KEY => ['alpha', 'beta']], 'retrieval' => ['maxK' => 20, 'hybridWeight' => 0.3]]);
        $rest = McpEndpointResourceTest::request('GET', McpEndpointResourceTest::COLLECTION.'/'.$id, null)->toArray();

        $tester = self::console('mcp-endpoint:show', ['slug' => self::PREFIX.'show', '--format' => 'json']);

        self::assertSame(self::withoutJsonLd($rest), self::decode($tester));
    }

    public function testShowTableShowsEveryField(): void
    {
        $id = self::create('fields', ['description' => 'Product documentation.', 'retrieval' => ['maxK' => 20]]);

        $display = self::console('mcp-endpoint:show', ['slug' => self::PREFIX.'fields'])->getDisplay();

        self::assertStringContainsString($id, self::lineWith($display, ' id '));
        self::assertStringContainsString('Product documentation.', self::lineWith($display, ' description '));
        self::assertStringContainsString('["'.TestTools::READ_TOOL.'"]', self::lineWith($display, ' tools '));
        self::assertStringContainsString('{"maxK":20}', self::lineWith($display, ' retrieval '));
        foreach (['slug', 'name', 'enabled', 'readOnly', 'requiredPermission', 'scope', 'createdAt', 'updatedAt'] as $field) {
            self::assertStringContainsString(' '.$field.' ', $display);
        }
    }

    public function testShowUnknownSlugFails(): void
    {
        $tester = self::console('mcp-endpoint:show', ['slug' => self::PREFIX.'missing'], Command::FAILURE);

        self::assertStringContainsString('not found', $tester->getDisplay());
    }

    public function testUnknownFormatFails(): void
    {
        self::create('format');

        self::console('mcp-endpoint:show', ['slug' => self::PREFIX.'format', '--format' => 'xml'], Command::FAILURE);
        self::console('mcp-endpoint:list', ['--format' => 'xml'], Command::FAILURE);
    }

    public function testDeleteRemovesTheRowAndIsAuditedLikeTheRestDelete(): void
    {
        $id = self::create('delete');
        $restId = self::create('rest-delete');

        $tester = self::console('mcp-endpoint:delete', ['slug' => self::PREFIX.'delete']);
        McpEndpointResourceTest::request('DELETE', McpEndpointResourceTest::COLLECTION.'/'.$restId, null);
        self::assertResponseStatusCodeSame(204);

        self::assertStringContainsString('deleted', $tester->getDisplay());
        self::assertFalse(self::dbal()->fetchOne('SELECT 1 FROM mcp_endpoint WHERE id = :id', ['id' => $id]));
        self::assertSame(['create', 'remove'], self::auditActions($id));
        self::assertSame(self::auditActions($restId), self::auditActions($id));
    }

    public function testDeleteUnknownSlugFails(): void
    {
        $id = self::create('kept');

        $tester = self::console('mcp-endpoint:delete', ['slug' => self::PREFIX.'missing'], Command::FAILURE);

        self::assertStringContainsString('not found', $tester->getDisplay());
        self::assertSame(1, (int) self::dbal()->fetchOne('SELECT COUNT(*) FROM mcp_endpoint WHERE id = :id', ['id' => $id]));
        self::assertSame(['create'], self::auditActions($id));
    }

    /**
     * Creates `<prefix>console-<slug>` through the REST resource; returns its id.
     *
     * @param array<string, mixed> $fields
     */
    private static function create(string $slug, array $fields = []): string
    {
        return McpEndpointResourceTest::create(self::SUB_PREFIX.$slug, $fields);
    }

    /**
     * Runs a command on a freshly booted kernel (empty identity map, so the
     * command reads what the database holds).
     *
     * @param array<string, mixed> $input
     */
    private static function console(string $name, array $input = [], int $expected = Command::SUCCESS): CommandTester
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find($name));
        self::assertSame($expected, $tester->execute($input), $tester->getDisplay());

        return $tester;
    }

    /**
     * @return array<mixed>
     */
    private static function decode(CommandTester $tester): array
    {
        $data = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return array<string, mixed>
     */
    private static function withoutJsonLd(array $item): array
    {
        return array_filter($item, static fn (string $key): bool => !str_starts_with($key, '@'), \ARRAY_FILTER_USE_KEY);
    }

    /**
     * Only the endpoints of this test, in their order.
     *
     * @param array<mixed> $endpoints
     *
     * @return list<array<string, mixed>>
     */
    private static function ours(array $endpoints): array
    {
        return array_values(array_filter($endpoints, static fn (array $endpoint): bool => str_starts_with((string) $endpoint['slug'], self::PREFIX)));
    }

    private static function lineWith(string $display, string $needle): string
    {
        foreach (explode("\n", $display) as $line) {
            if (str_contains($line, $needle)) {
                return $line;
            }
        }
        self::fail(\sprintf('No line contains "%s":%s%s', $needle, \PHP_EOL, $display));
    }

    /**
     * @return list<string> the audit actions of an endpoint, oldest first
     */
    private static function auditActions(string $id): array
    {
        /** @var list<string> $actions */
        $actions = self::dbal()->fetchFirstColumn('SELECT action FROM dmstr_log_entries WHERE object_class = :class AND object_id = :id ORDER BY version', ['class' => McpEndpoint::class, 'id' => $id]);

        return $actions;
    }

    private static function dbal(): Connection
    {
        /** @var Connection $connection */
        $connection = self::getContainer()->get('doctrine.dbal.default_connection');

        return $connection;
    }
}
