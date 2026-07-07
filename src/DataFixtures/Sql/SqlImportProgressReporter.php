<?php

namespace App\DataFixtures\Sql;

use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\ConsoleOutput;


// powered by AI
final class SqlImportProgressReporter
{
    private ?ConsoleOutput $output = null;

    private ?ProgressBar $progressBar = null;

    public function start(string $label, int $total): void
    {
        if ('cli' !== \PHP_SAPI) {
            return;
        }

        $this->output = new ConsoleOutput();
        $this->output->writeln(sprintf('<info>Importing %s (%d rows)...</info>', $label, $total));

        $this->progressBar = new ProgressBar($this->output, $total);
        $this->progressBar->start();
    }

    public function advance(int $count): void
    {
        $this->progressBar?->advance($count);
    }

    public function finish(): void
    {
        if (null === $this->progressBar) {
            return;
        }

        $this->progressBar->finish();
        $this->output?->writeln('');

        $this->progressBar = null;
        $this->output = null;
    }
}
