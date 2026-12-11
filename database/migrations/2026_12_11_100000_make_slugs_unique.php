<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Slugs uniques sur les tables dont le slug sert d'URL publique : seule vraie garantie contre les doublons
 * (y compris ceux d'un futur import). L'index simple <table>_slug_index devient <table>_slug_unique.
 *
 * Avant l'index : les doublons portés par des fiches supprimées (corbeille) reçoivent le slug "slug-id",
 * la fiche active garde le sien (aucune URL active ne change). Des doublons entre fiches actives
 * bloqueraient la migration : ils sont à corriger à la main avant.
 *
 * Équivalent "à la main" (phpMyAdmin, sans artisan) : database/sql/2026_12_slugs_unique.sql
 * Les deux doivent rester strictement identiques (mêmes noms d'index, même règle de renommage).
 */
return new class extends Migration
{
    /** table => longueur de la colonne slug */
    private array $tables = [
        'authors'      => 64,
        'publications' => 128,
        'titles'       => 256,
        'collections'  => 128,
        'publishers'   => 128,
        'cycles'       => 128,
        'awards'       => 128,
        'events'       => 128,
        'reprints'     => 256,
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $length) {
            $this->renameTrashedDuplicates($table, $length);

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropIndex(['slug']);
                $blueprint->unique('slug');
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tables) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropUnique(['slug']);
                $blueprint->index('slug');
            });
        }
    }

    /** Doublons de slug (hors vides) : les fiches supprimées passent à "slug-id", tronqué pour tenir dans la colonne */
    private function renameTrashedDuplicates(string $table, int $length): void
    {
        $duplicates = DB::table($table)
            ->whereNotNull('slug')->where('slug', '<>', '')
            ->groupBy('slug')->havingRaw('COUNT(*) > 1')
            ->pluck('slug');

        DB::table($table)
            ->whereIn('slug', $duplicates)
            ->whereNotNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'slug'])
            ->each(fn ($row) => DB::table($table)->where('id', $row->id)
                ->update(['slug' => mb_substr($row->slug, 0, $length - 11) . '-' . $row->id]));
    }
};
