<?php
// file generated with AI assistance: Claude Code - 2026-12-08 13:03:03 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Tests\Migrations;

use Dmstr\DoctrineAuditLog\Migrations\Version20260516000001;
use Dmstr\DoctrineAuditLog\Migrations\Version20261208130000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SqlitePlatform;
use Doctrine\DBAL\Schema\Comparator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Sequence;
use Doctrine\DBAL\Schema\Table;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The SERIAL sequence of the id column keeps its name `ext_log_entries_id_seq`
 * when PostgreSQL renames the table. DBAL recognizes the sequence of an
 * autoincrement column only as `<table>_<column>_seq` and would drop the old
 * one (`DROP SEQUENCE … CASCADE` removes the id default). These tests need no
 * database: they compare schemas on the PostgreSQL platform and check the SQL
 * of the rename migration per platform.
 */
final class PostgreSQLSequenceRenameTest extends TestCase
{
    /**
     * @return iterable<string, array{?string}>
     */
    public static function targetSequences(): iterable
    {
        // ORM IDENTITY strategy: the mapped schema has no sequence of its own.
        yield 'identity strategy' => [null];
        // ORM SEQUENCE strategy (DBAL 3 default on PostgreSQL): `<table>_<column>_seq`.
        yield 'sequence strategy' => ['dmstr_log_entries_id_seq'];
    }

    #[DataProvider('targetSequences')]
    public function testOldSequenceNameIsDroppedBySchemaDiff(?string $targetSequence): void
    {
        $sql = $this->diffSql('ext_log_entries_id_seq', $targetSequence);

        self::assertContains('DROP SEQUENCE ext_log_entries_id_seq CASCADE', $sql);
    }

    #[DataProvider('targetSequences')]
    public function testRenamedSequenceYieldsNoSchemaDiff(?string $targetSequence): void
    {
        self::assertSame([], $this->diffSql('dmstr_log_entries_id_seq', $targetSequence));
    }

    public function testMigrationRenamesSequenceAndPrimaryKeyOnPostgreSQL(): void
    {
        $up = $this->migrationSql(new PostgreSQLPlatform(), 'up');
        self::assertCount(1, $up);
        self::assertSame(self::expectedSql('ext_log_entries', 'dmstr_log_entries'), $up[0]);

        $down = $this->migrationSql(new PostgreSQLPlatform(), 'down');
        self::assertCount(1, $down);
        self::assertSame(self::expectedSql('dmstr_log_entries', 'ext_log_entries'), $down[0]);
    }

    /**
     * @return iterable<string, array{AbstractPlatform}>
     */
    public static function otherPlatforms(): iterable
    {
        yield 'MySQL' => [new MySQLPlatform()];
        yield 'MySQL 8.0' => [new MySQL80Platform()];
        yield 'SQLite' => [new SqlitePlatform()];
    }

    #[DataProvider('otherPlatforms')]
    public function testMigrationEmitsNoSqlOnOtherPlatforms(AbstractPlatform $platform): void
    {
        self::assertSame([], $this->migrationSql($platform, 'up'));
        self::assertSame([], $this->migrationSql($platform, 'down'));
    }

    /**
     * SQL that DBAL generates to turn the database (as the migrations leave it on
     * PostgreSQL, with the sequence under `$databaseSequence`) into the mapped
     * schema (with `$targetSequence`, if any).
     *
     * @return list<string>
     */
    private function diffSql(string $databaseSequence, ?string $targetSequence): array
    {
        $platform = new PostgreSQLPlatform();

        $from = new Schema([self::renamedTable()], [new Sequence($databaseSequence)]);
        $to = new Schema(
            [self::renamedTable()],
            $targetSequence === null ? [] : [new Sequence($targetSequence)],
        );

        return $platform->getAlterSchemaSQL((new Comparator($platform))->compareSchemas($from, $to));
    }

    /**
     * The table of Version20260516000001 under its name after Version20260713120000.
     */
    private static function renamedTable(): Table
    {
        $schema = new Schema();
        $connection = self::connectionStub(new PostgreSQLPlatform());
        (new Version20260516000001($connection, new NullLogger()))->up($schema);
        $created = $schema->getTable('ext_log_entries');

        return new Table(
            'dmstr_log_entries',
            $created->getColumns(),
            $created->getIndexes(),
            [],
            $created->getForeignKeys(),
            $created->getOptions(),
        );
    }

    /**
     * @return list<string>
     */
    private function migrationSql(AbstractPlatform $platform, string $direction): array
    {
        $migration = new Version20261208130000(self::connectionStub($platform), new NullLogger());
        $migration->{$direction}(new Schema());

        return array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
    }

    private static function connectionStub(AbstractPlatform $platform): Connection
    {
        $connection = self::createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);

        return $connection;
    }

    private static function expectedSql(string $from, string $to): string
    {
        return <<<SQL
            DO \$\$
            DECLARE
                seq regclass := to_regclass(pg_get_serial_sequence('dmstr_log_entries', 'id'));
                seq_schema name;
                seq_name name;
            BEGIN
                IF seq IS NOT NULL THEN
                    SELECT n.nspname, c.relname INTO seq_schema, seq_name
                    FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                    WHERE c.oid = seq;
                    IF seq_name = '{$from}_id_seq' THEN
                        IF to_regclass(format('%I.%I', seq_schema, '{$to}_id_seq')) IS NOT NULL THEN
                            RAISE EXCEPTION 'Cannot rename sequence %.{$from}_id_seq of dmstr_log_entries.id: a relation %.{$to}_id_seq already exists', seq_schema, seq_schema;
                        END IF;
                        EXECUTE format('ALTER SEQUENCE %I.%I RENAME TO %I', seq_schema, seq_name, '{$to}_id_seq');
                    END IF;
                END IF;
                IF EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conrelid = to_regclass('dmstr_log_entries') AND contype = 'p' AND conname = '{$from}_pkey'
                ) THEN
                    ALTER TABLE dmstr_log_entries RENAME CONSTRAINT {$from}_pkey TO {$to}_pkey;
                END IF;
            END \$\$
            SQL;
    }
}
