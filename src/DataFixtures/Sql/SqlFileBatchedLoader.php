<?php

namespace App\DataFixtures\Sql;

use Doctrine\DBAL\Connection;

// powered by AI
final class SqlFileBatchedLoader
{
    private const int BATCH_SIZE = 1000;

    public function load(Connection $connection, string $filePath, string $label = ''): void
    {
        $handle = fopen($filePath, 'r');

        if (false === $handle) {
            throw new \Exception('Fixture file not found by route : '.$filePath);
        }

        $progress = new SqlImportProgressReporter();
        $progress->start('' !== $label ? $label : basename($filePath), $this->countNonEmptyLines($filePath));

        $batch = [];

        try {
            while (($line = fgets($handle)) !== false) {
                $line = trim($line);

                if ('' === $line) {
                    continue;
                }

                $batch[] = $line;

                if (count($batch) >= self::BATCH_SIZE) {
                    $connection->executeStatement(implode("\n", $batch));
                    $progress->advance(count($batch));
                    $batch = [];
                }
            }

            if ([] !== $batch) {
                $connection->executeStatement(implode("\n", $batch));
                $progress->advance(count($batch));
            }
        } finally {
            fclose($handle);
            $progress->finish();
        }
    }

    private function countNonEmptyLines(string $filePath): int
    {
        $handle = fopen($filePath, 'r');

        if (false === $handle) {
            return 0;
        }

        $count = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                if ('' !== trim($line)) {
                    ++$count;
                }
            }
        } finally {
            fclose($handle);
        }

        return $count;
    }
}
