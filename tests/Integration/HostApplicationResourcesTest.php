<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:57:10 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Tests\Integration;

use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use Dmstr\McpEndpoint\Entity\McpEndpoint;
use Dmstr\McpEndpoint\Tests\Fixtures\HostApp\src\ApiResource\HostNote;
use Dmstr\McpEndpoint\Tests\Kernel\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * The bundle must not take API Platform's default resource directories away
 * from the host application. API Platform scans
 * `%kernel.project_dir%/src/ApiResource` and `src/Entity` only while
 * `api_platform.mapping.paths` is empty, so a path prepended by the bundle
 * would drop every resource of an application that relies on the defaults.
 *
 * Kernel variant {@see TestKernel::ENV_HOST_APP}: its own resource
 * {@see HostNote} in `src/ApiResource`, no `mapping.paths`. No database.
 */
final class HostApplicationResourcesTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function setUp(): void
    {
        self::bootKernel(['environment' => TestKernel::ENV_HOST_APP]);
    }

    public function testTheDefaultDirectoriesOfTheApplicationAndTheBundleAreScanned(): void
    {
        $paths = [];
        /** @var list<string> $directories */
        $directories = self::getContainer()->getParameter('api_platform.resource_class_directories');
        foreach ($directories as $directory) {
            $paths[] = realpath($directory) ?: $directory;
        }

        $kernel = self::$kernel;
        self::assertInstanceOf(TestKernel::class, $kernel);
        self::assertContains(realpath($kernel->getProjectDir().'/src/ApiResource'), $paths, 'Default directory of the application');
        self::assertContains(realpath(\dirname(__DIR__, 2).'/src/Entity'), $paths, 'Entity directory of the bundle');
    }

    public function testResourcesOfTheApplicationAndTheBundleAreRegistered(): void
    {
        /** @var ResourceNameCollectionFactoryInterface $factory */
        $factory = self::getContainer()->get('api_platform.metadata.resource.name_collection_factory');
        $classes = iterator_to_array($factory->create());

        self::assertContains(HostNote::class, $classes);
        self::assertContains(McpEndpoint::class, $classes);
    }

    public function testRoutesOfTheApplicationAndTheBundleExist(): void
    {
        /** @var RouterInterface $router */
        $router = self::getContainer()->get('router');
        $paths = array_map(static fn ($route): string => $route->getPath(), iterator_to_array($router->getRouteCollection()));

        self::assertContains('/api/host_notes.{_format}', $paths);
        self::assertContains('/api/host_notes/{id}.{_format}', $paths);
        self::assertContains('/api/admin/mcp_endpoints.{_format}', $paths);
        self::assertContains('/api/admin/mcp_endpoints/{id}.{_format}', $paths);
    }
}
