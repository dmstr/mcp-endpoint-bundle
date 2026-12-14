<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:23:01 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Command;

use Dmstr\McpEndpoint\Entity\McpEndpoint;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Console twin of `DELETE /api/admin/mcp_endpoints/{id}`, keyed by the slug.
 *
 * Removes the entity through the EntityManager and flushes, as API
 * Platform's Doctrine remove processor does, so the Gedmo loggable listener
 * writes the same `remove` entry to the audit log. An unknown slug is an
 * error (exit code 1), like the 404 of the item.
 */
#[AsCommand(name: 'mcp-endpoint:delete', description: 'Delete one MCP endpoint')]
final class EndpointDeleteCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('slug', InputArgument::REQUIRED, 'Slug of the endpoint, served at /mcp/<slug>')
            ->setHelp(<<<'HELP'
                Deletes the MCP endpoint <info>slug</info>, as
                <info>DELETE /api/admin/mcp_endpoints/{id}</info> does; the deletion is
                audited when a Gedmo loggable listener is registered. From then on
                its URL /mcp/<slug> answers 404.

                  <info>%command.full_name% docs</info>
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $slug = (string) $input->getArgument('slug');

        $endpoint = $this->entityManager->getRepository(McpEndpoint::class)->findOneBy(['slug' => $slug]);
        if (null === $endpoint) {
            $io->error(\sprintf(EndpointOutput::NOT_FOUND, $slug));

            return Command::FAILURE;
        }

        $id = $endpoint->getId()->toRfc4122();
        $this->entityManager->remove($endpoint);
        $this->entityManager->flush();

        $io->success(\sprintf('MCP endpoint "%s" deleted (%s).', $slug, $id));

        return Command::SUCCESS;
    }
}
