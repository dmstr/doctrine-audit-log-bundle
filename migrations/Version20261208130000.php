<?php
// file generated with AI assistance: Claude Code - 2026-12-08 13:03:03 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Migrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * PostgreSQL only: rename the id sequence and the primary-key constraint that
 * Version20260713120000 left under the old table name.
 *
 * On PostgreSQL the id column of Version20260516000001 is a SERIAL backed by the
 * sequence `ext_log_entries_id_seq`, and its primary key is the constraint
 * `ext_log_entries_pkey`. `ALTER TABLE … RENAME TO` renames neither. Inserts keep
 * working, but DBAL associates a sequence with an autoincrement column only by
 * the name `<table>_<column>_seq`: it treats the old sequence as orphaned, so
 * `doctrine:schema:validate` reports `DROP SEQUENCE ext_log_entries_id_seq
 * CASCADE` and `doctrine:schema:update --force` would drop the id default. DBAL
 * also derives the constraint name `<table>_pkey` whenever it drops the primary
 * key of the table, which would fail against the old constraint name.
 *
 * The sequence is found through the column (`pg_get_serial_sequence`), not by
 * name, so a sequence `ext_log_entries_id_seq` of another table (e.g. Gedmo's
 * default `ext_log_entries` table) is never touched. Installations where the
 * objects already carry the new names (renamed by hand, or the table created
 * under the new name) are left unchanged. If the target name is taken by another
 * relation, the migration fails with an explicit error instead of guessing.
 *
 * On every other platform the migration emits no SQL and is still recorded as
 * executed.
 */
final class Version20261208130000 extends AbstractMigration
{
    private const TABLE = 'dmstr_log_entries';
    private const OLD_PREFIX = 'ext_log_entries';
    private const NEW_PREFIX = 'dmstr_log_entries';

    public function getDescription(): string
    {
        return 'PostgreSQL: rename the id sequence and primary key of dmstr_log_entries left over from ext_log_entries';
    }

    public function up(Schema $schema): void
    {
        if (!$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return;
        }

        $this->addSql(self::renameSql(self::OLD_PREFIX, self::NEW_PREFIX));
    }

    public function down(Schema $schema): void
    {
        if (!$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            return;
        }

        $this->addSql(self::renameSql(self::NEW_PREFIX, self::OLD_PREFIX));
    }

    /**
     * One PL/pgSQL block that renames `<from>_id_seq` and `<from>_pkey` of the
     * table to `<to>_id_seq` and `<to>_pkey`, each only if it carries the old name.
     */
    private static function renameSql(string $from, string $to): string
    {
        return strtr(<<<'SQL'
            DO $$
            DECLARE
                seq regclass := to_regclass(pg_get_serial_sequence('{table}', 'id'));
                seq_schema name;
                seq_name name;
            BEGIN
                IF seq IS NOT NULL THEN
                    SELECT n.nspname, c.relname INTO seq_schema, seq_name
                    FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                    WHERE c.oid = seq;
                    IF seq_name = '{from}_id_seq' THEN
                        IF to_regclass(format('%I.%I', seq_schema, '{to}_id_seq')) IS NOT NULL THEN
                            RAISE EXCEPTION 'Cannot rename sequence %.{from}_id_seq of {table}.id: a relation %.{to}_id_seq already exists', seq_schema, seq_schema;
                        END IF;
                        EXECUTE format('ALTER SEQUENCE %I.%I RENAME TO %I', seq_schema, seq_name, '{to}_id_seq');
                    END IF;
                END IF;
                IF EXISTS (
                    SELECT 1 FROM pg_constraint
                    WHERE conrelid = to_regclass('{table}') AND contype = 'p' AND conname = '{from}_pkey'
                ) THEN
                    ALTER TABLE {table} RENAME CONSTRAINT {from}_pkey TO {to}_pkey;
                END IF;
            END $$
            SQL, ['{table}' => self::TABLE, '{from}' => $from, '{to}' => $to]);
    }
}
