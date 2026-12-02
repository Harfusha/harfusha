<?php
declare(strict_types=1);

namespace App\Test\Support;

use Migrations\Db\Adapter\AdapterInterface;
use Migrations\Db\Adapter\AdapterWrapper;
use Migrations\MigrationInterface;

/** Makes Phinx treat the connection-local tables as existing during schema updates. */
final class TemporaryTableAdapter extends AdapterWrapper
{
    public function __construct(AdapterInterface $adapter)
    {
        parent::__construct($adapter);
    }

    public function getAdapterType(): string
    {
        return $this->getAdapter()->getAdapterType();
    }

    public function hasTable(string $tableName): bool
    {
        return in_array($tableName, ['editorial_audit', 'journal_entries', 'project_overrides'], true)
            || parent::hasTable($tableName);
    }

    public function migrated(
        MigrationInterface $migration,
        string $direction,
        string $startTime,
        string $endTime,
    ): AdapterInterface {
        return $this;
    }
}
