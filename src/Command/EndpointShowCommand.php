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
 * Console twin of `GET /api/admin/mcp_endpoints/{id}`, keyed by the slug:
 * every field of the item ({@see EndpointOutput::fields()}), as a table or,
 * with `--format=json`, as the item's JSON without the JSON-LD keys. An
 * unknown slug is an error (exit code 1), like the 404 of the item.
 */
#[AsCommand(name: 'mcp-endpoint:show', description: 'Show one MCP endpoint')]
final class EndpointShowCommand extends Command
{
    /** Width at which the value column of the table wraps. */
    public const int VALUE_WIDTH = 100;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('slug', InputArgument::REQUIRED, 'Slug of the endpoint, served at /mcp/<slug>');
        EndpointOutput::addFormatOption($this);
        $this->setHelp(<<<'HELP'
            Shows the MCP endpoint <info>slug</info> with the fields of
            <info>GET /api/admin/mcp_endpoints/{id}</info>.

              <info>%command.full_name% docs</info>
              <info>%command.full_name% docs --format=json</info>
            HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $slug = (string) $input->getArgument('slug');

        try {
            $format = EndpointOutput::format($input);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $endpoint = $this->entityManager->getRepository(McpEndpoint::class)->findOneBy(['slug' => $slug]);
        if (null === $endpoint) {
            $io->error(\sprintf(EndpointOutput::NOT_FOUND, $slug));

            return Command::FAILURE;
        }

        $fields = EndpointOutput::fields($endpoint);

        if (EndpointOutput::FORMAT_JSON === $format) {
            $output->writeln(EndpointOutput::json($fields));

            return Command::SUCCESS;
        }

        // Long values (the description) wrap instead of widening the table.
        $io->createTable()
            ->setHeaders(['field', 'value'])
            ->setRows(array_map(static fn (string $field, string|bool|array $value): array => [$field, EndpointOutput::cell($value)], array_keys($fields), $fields))
            ->setColumnMaxWidth(1, self::VALUE_WIDTH)
            ->render();
        $io->newLine();

        return Command::SUCCESS;
    }
}
