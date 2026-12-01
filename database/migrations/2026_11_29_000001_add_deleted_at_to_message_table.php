<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message', function (Blueprint $table) {
            // Suppression « douce » d'un message envoyé : la ligne reste en base
            // pour que la conversation affiche un espace réservé aux deux parties.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('message', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
