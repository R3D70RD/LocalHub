<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Index FULLTEXT MySQL pour la recherche plein texte (fr/en).
 *
 * Certains hébergements (FreeSQLDatabase) utilisent un ancien MySQL/MariaDB
 * dont InnoDB ne supporte pas FULLTEXT. La migration l'ignore alors et la
 * recherche bascule automatiquement sur le repli `LIKE` de `RechercheService`.
 */
return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = [
        'publication',
        'outil',
        'demande_aide',
        'annonce',
        'evenement',
        'rencontre',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            try {
                DB::statement("ALTER TABLE `{$table}` ADD FULLTEXT `{$table}_texte_fulltext` (`titre`, `description`)");
            } catch (QueryException $e) {
                Log::warning("Index FULLTEXT indisponible pour {$table} : {$e->getMessage()}");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            try {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$table}_texte_fulltext`");
            } catch (QueryException) {
                // Index absent (serveur sans support FULLTEXT) : rien à faire.
            }
        }
    }
};
