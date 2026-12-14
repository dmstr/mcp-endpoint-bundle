<?php

// file generated with AI assistance: Claude Code - 2026-12-14 02:23:01 UTC

declare(strict_types=1);

namespace Dmstr\McpEndpoint\Command;

use Dmstr\McpEndpoint\Entity\McpEndpoint;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Console twin of `GET /api/admin/mcp_endpoints`: every endpoint, ordered by
 * slug like the collection, optionally filtered by `--enabled` like the
 * collection's `enabled` filter. Not paginated.
 *
 * The table shows an overview; `--format=json` prints the full fields of
 * each endpoint as the collection's members carry them
 * ({@see EndpointOutput::fields()}).
 */
#[AsCommand(name: 'mcp-endpoint:list', description: 'List the MCP endpoints')]
final class EndpointListCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('enabled', null, InputOption::VALUE_REQUIRED, 'Only enabled (true) or only disabled (false) endpoints');
        EndpointOutput::addFormatOption($this);
        $this->setHelp(<<<'HELP'
            Lists the MCP endpoints ordered by slug, with the fields of
            <info>GET /api/admin/mcp_endpoints</info>. The table is an overview; use
            <info>--format=json</info> for every field.

              <info>%command.full_name%</info>
              <info>%command.full_name% --enabled=false --format=json</info>
            HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $format = EndpointOutput::format($input);
            $enabled = $input->getOption('enabled');
            $criteria = null === $enabled ? [] : ['enabled' => EndpointSeedCommand::parseBool($enabled, 'enabled')];
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $endpoints = array_map(
            EndpointOutput::fields(...),
            $this->entityManager->getRepository(McpEndpoint::class)->findBy($criteria, ['slug' => 'ASC']),
        );

        if (EndpointOutput::FORMAT_JSON === $format) {
            $output->writeln(EndpointOutput::json($endpoints));

            return Command::SUCCESS;
        }

        if ([] === $endpoints) {
            $io->writeln('No MCP endpoints.');

            return Command::SUCCESS;
        }

        $io->table(
            ['slug', 'name', 'enabled', 'readOnly', 'requiredPermission', 'tools', 'id'],
            array_map(static fn (array $fields): array => [
                $fields['slug'],
                $fields['name'],
                EndpointOutput::cell($fields['enabled']),
                EndpointOutput::cell($fields['readOnly']),
                $fields['requiredPermission'],
                implode(', ', $fields['tools']),
                $fields['id'],
            ], $endpoints),
        );

        return Command::SUCCESS;
    }
}
