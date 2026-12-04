<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * T-18 · Moves into the database two invariants that were "domain only" (article VI):
 * total units is at least 1 and the role is admin or archivist.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE archive.dossier
                ADD CONSTRAINT ck_dossier_total_positive CHECK (total_units >= 1);
            ALTER TABLE archive."user"
                ADD CONSTRAINT ck_user_role CHECK (role IN ('admin', 'archivist'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE archive.dossier DROP CONSTRAINT IF EXISTS ck_dossier_total_positive;
            ALTER TABLE archive."user" DROP CONSTRAINT IF EXISTS ck_user_role;
        SQL);
    }
};
