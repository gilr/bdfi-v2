<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Textes : "merged_into_id" garde, sur un texte supprimé par fusion de doublons, le numéro du texte conservé.
 * Sert à rediriger l'ancienne URL /oeuvres/{slug} vers le texte conservé.
 *
 * Équivalent "à la main" (phpMyAdmin, sans artisan) : database/sql/2026_12_titles_merged_into.sql
 * Les deux doivent rester strictement identiques.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('titles', 'merged_into_id')) {
            Schema::table('titles', function (Blueprint $table) {
                $table->unsignedBigInteger('merged_into_id')->nullable()->after('parent_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('titles', 'merged_into_id')) {
            Schema::table('titles', function (Blueprint $table) {
                $table->dropColumn('merged_into_id');
            });
        }
    }
};
