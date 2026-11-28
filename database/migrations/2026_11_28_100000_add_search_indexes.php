<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index de recherche et de tri pour les pages publiques :
 *  - slug : accès aux fiches (/auteurs/{slug}, /ouvrages/{slug}...)
 *  - name : index par initiale, recherches par début de nom, tris
 *  - publications : statut et dates utilisés par l'accueil, le programme et les listes
 * Index simples (non uniques) : quelques slugs d'auteurs existent en double.
 * Script SQL équivalent (test et production, sans artisan) : database/sql/2026_11_search_indexes.sql - les deux doivent rester identiques.
 */
return new class extends Migration
{
    /** table => colonnes indexées (un index par colonne) */
    private array $indexes = [
        'authors'      => ['slug', 'name'],
        'publications' => ['slug', 'name', 'status', 'approximate_parution', 'created_at', 'updated_at'],
        'titles'       => ['slug', 'name'],
        'collections'  => ['slug', 'name'],
        'publishers'   => ['slug', 'name'],
        'cycles'       => ['slug', 'name'],
        'awards'       => ['slug'],
        'events'       => ['slug'],
        'reprints'     => ['slug'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dropIndex([$column]);
                }
            });
        }
    }
};
