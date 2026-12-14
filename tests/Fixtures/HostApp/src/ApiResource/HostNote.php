<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:57:10 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Tests\Fixtures\HostApp\src\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * A resource of the host application in one of API Platform's default
 * directories (`%kernel.project_dir%/src/ApiResource`), found only because
 * the host application does not set `api_platform.mapping.paths`.
 *
 * Project directory of the kernel variant
 * {@see \Dmstr\McpEndpoint\Tests\Kernel\TestKernel::ENV_HOST_APP}. The
 * namespace follows the PSR-4 mapping of `tests/`, hence the segment `src`.
 * No provider: the tests only look at metadata and routes.
 */
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
    ],
)]
final class HostNote
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
