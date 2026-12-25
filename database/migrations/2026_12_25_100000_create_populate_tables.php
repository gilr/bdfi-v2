<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi des données V2 (page /admin/suivi-enrichissement-base-v2, qui remplace la feuille Google "Fichiers").
 *
 *  - "populate_items" : une ligne de suivi par collection, ou par éditeur. Un seul des deux liens est rempli ;
 *    "publisher_scope" dit ce que couvre une ligne d'éditeur (voir enum PopulateScope).
 *  - "populate_comments" : les échanges sur une ligne, ouverts ou réglés.
 *
 * Pas de clé étrangère vers "users" : la table des utilisateurs n'est pas recopiée de la production vers les
 * bases locale et de test, un auteur ou une personne en action peut donc y manquer.
 * Script SQL équivalent : database/sql/2026_12_populate_1_tables.sql.
 */
return new class extends Migration
{
    /** États de détail, dans l'ordre d'affichage (valeurs : voir enum PopulateStatus) */
    private const STATUSES = [
        'import_status', 'control_status', 'check_status', 'publications_status', 'price_status', 'contents_status',
        'infos_status', 'cover_scans_status', 'cover_1000px_status', 'cover_3d_status', 'paratexts_status',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('populate_items')) {
            Schema::create('populate_items', function (Blueprint $table) {
                $table->increments('id');

                $table->unsignedInteger('collection_id')->nullable()->unique();
                $table->foreign('collection_id')->references('id')->on('collections')->onDelete('restrict');
                $table->unsignedInteger('publisher_id')->nullable()->unique();
                $table->foreign('publisher_id')->references('id')->on('publishers')->onDelete('restrict');
                $table->string('publisher_scope', 16)->nullable();

                $table->boolean('is_active')->nullable();
                $table->string('global_status', 16)->nullable();
                $table->unsignedSmallInteger('global_year')->nullable();
                foreach (self::STATUSES as $status) {
                    $table->string($status, 16)->nullable();
                }

                $table->text('excel_files')->nullable();
                $table->text('v1_files')->nullable();
                $table->unsignedBigInteger('assigned_user_id')->nullable()->index();

                // Site V1 : à supprimer un jour
                $table->string('v1_status', 16)->nullable();
                $table->unsignedSmallInteger('v1_year')->nullable();

                $table->timestamps();
                $table->unsignedSmallInteger('created_by')->nullable();
                $table->unsignedSmallInteger('updated_by')->nullable();
            });
        }

        if (! Schema::hasTable('populate_comments')) {
            Schema::create('populate_comments', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('populate_item_id');
                $table->foreign('populate_item_id')->references('id')->on('populate_items')->onDelete('cascade');
                $table->unsignedBigInteger('user_id')->nullable();   // vide : repris de la feuille
                $table->text('content');
                $table->boolean('is_settled')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('populate_comments');
        Schema::dropIfExists('populate_items');
    }
};
