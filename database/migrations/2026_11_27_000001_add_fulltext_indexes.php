<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Index FULLTEXT MySQL pour la recherche plein texte (fr/en).
 *
 * PostgreSQL et SQLite n'utilisent pas ces index : `RechercheService` se
 * replie sur `ILIKE` (PostgreSQL) ou `LIKE` (SQLite). Certains hébergements
 * MySQL/MariaDB anciens ne supportent pas FULLTEXT ; la migration l'ignore
 * alors et la recherche bascule automatiquement sur le repli `LIKE`.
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
