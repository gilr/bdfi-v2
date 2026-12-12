<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Publications : "approximate_pages" laisse la place à "number" (numéro de l'ouvrage chez son éditeur, même hors
 * collection, texte car peut être "54bis"). Le nombre de pages approximatif est désormais porté par "pagination"
 * (valeur approximative seule, ou, avec pages_dpi et pages_dpu, valeur effective ouvrage en main : deux groupes exclusifs).
 *
 * Avant suppression, l'ancienne valeur est reprise dans "pagination" uniquement si aucune des trois valeurs de
 * pagination n'est renseignée (sinon l'approximatif est abandonné, l'exact est déjà là).
 *
 * Équivalent "à la main" (phpMyAdmin, sans artisan) : database/sql/2026_12_publication_number.sql
 * Les deux doivent rester strictement identiques.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('publications', 'approximate_pages')) {
            DB::statement(
                "UPDATE publications SET pagination = approximate_pages
                 WHERE approximate_pages IS NOT NULL AND approximate_pages <> ''
                   AND (pagination IS NULL OR pagination = '')
                   AND (pages_dpi IS NULL OR pages_dpi = '')
                   AND (pages_dpu IS NULL OR pages_dpu = '')"
            );

            Schema::table('publications', function (Blueprint $table) {
                $table->dropColumn('approximate_pages');
            });
        }

        if (! Schema::hasColumn('publications', 'number')) {
            Schema::table('publications', function (Blueprint $table) {
                $table->string('number')->nullable()->after('isbn');
            });
        }
    }

    public function down(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->dropColumn('number');
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->string('approximate_pages')->nullable();
        });
    }
};
