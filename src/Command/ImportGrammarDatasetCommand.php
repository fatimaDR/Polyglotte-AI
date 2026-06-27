<?php

namespace App\Command;

use App\Service\GrammarDatasetImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'dataset:import',
    description: 'Download and normalize Phase 1 grammar correction datasets from Hugging Face.',
)]
final class ImportGrammarDatasetCommand extends Command
{
    public function __construct(
        private readonly GrammarDatasetImportService $importService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'Limit import to fr or en.')
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Limit import to one configured source key.')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum rows per source/split/language.')
            ->addOption('page-size', null, InputOption::VALUE_REQUIRED, 'Rows requested per Hugging Face API page, max 100.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $language = $this->optionalString($input->getOption('language'));
        $source = $this->optionalString($input->getOption('source'));
        $limit = $this->optionalPositiveInt($input->getOption('limit'));
        $pageSize = $this->optionalPositiveInt($input->getOption('page-size'));

        if ($language !== null && !in_array($language, ['fr', 'en'], true)) {
            $io->error('The --language option must be "fr" or "en".');
            return Command::INVALID;
        }

        $result = $this->importService->import($language, $source, $limit, $pageSize);

        foreach ($result['imported'] as $summary) {
            $io->writeln(sprintf(
                'Imported %d raw rows and wrote %d processed records for %s (%s) into %s',
                $summary['raw_rows'] ?? 0,
                $summary['processed_records'] ?? 0,
                $summary['source'] ?? 'unknown',
                $summary['language'] ?? 'unknown',
                $summary['processed_path'] ?? 'unknown',
            ));
        }

        foreach ($result['skipped'] as $summary) {
            $io->writeln(sprintf('Skipped %s: %s', $summary['source'] ?? 'unknown', $summary['reason'] ?? 'no reason provided'));
        }

        foreach ($result['failed'] as $summary) {
            $io->error(sprintf('Failed %s: %s', $summary['source'] ?? 'unknown', $summary['message'] ?? 'unknown failure'));
        }

        return $result['failed'] === [] ? Command::SUCCESS : Command::FAILURE;
    }

    private function optionalString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function optionalPositiveInt(mixed $value): ?int
    {
        if (!is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        $intValue = (int) $value;

        return $intValue > 0 ? $intValue : null;
    }
}
