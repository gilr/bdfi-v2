<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Traducteurs dans la table auteurs (étape 2 : schéma seul, aucune donnée).
 *
 *  - "title_translator" relie une œuvre à ses traducteurs, sur le modèle de author_title.
 *    "stage" : 1 = traduction, 2 = première révision, 3 = deuxième... ; "order" : rang dans l'étape.
 *  - "authors.titles_count" et "authors.translations_count" : compteurs (œuvres, traductions et révisions),
 *    indexés, tenus à jour à l'écriture (étape 3).
 *  - "authors.is_author" : vrai par défaut, donc vrai pour toutes les fiches existantes ; faux pour une
 *    fiche créée pour un traducteur, jusqu'à ce qu'une œuvre lui soit reliée.
 *
 * Déjà jouée sur les trois bases par un script SQL équivalent, retiré depuis : les vérifications
 * d'existence rendent la migration sans effet là où le schéma est déjà en place.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('title_translator')) {
            Schema::create('title_translator', function (Blueprint $table) {
                $table->increments('id');

                $table->unsignedInteger('author_id');
                $table->foreign('author_id')
                    ->references('id')
                    ->on('authors')
                    ->onDelete('restrict');

                $table->unsignedInteger('title_id');
                $table->foreign('title_id')
                    ->references('id')
                    ->on('titles')
                    ->onDelete('restrict');

                $table->unsignedTinyInteger('stage')->default(1);
                $table->unsignedTinyInteger('order')->default(1);

                $table->timestamps();
                $table->unsignedSmallInteger('created_by')->nullable();
                $table->unsignedSmallInteger('updated_by')->nullable();
                $table->unsignedSmallInteger('deleted_by')->nullable();
                $table->softDeletes();
            });
        }

        if (! Schema::hasColumn('authors', 'is_author')) {
            Schema::table('authors', function (Blueprint $table) {
                $table->boolean('is_author')->default(true)->after('is_pseudonym');
                $table->unsignedInteger('titles_count')->default(0)->after('is_author');
                $table->unsignedInteger('translations_count')->default(0)->after('titles_count');
                $table->index('titles_count');
                $table->index('translations_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('authors', 'is_author')) {
            Schema::table('authors', function (Blueprint $table) {
                $table->dropIndex(['titles_count']);
                $table->dropIndex(['translations_count']);
                $table->dropColumn(['is_author', 'titles_count', 'translations_count']);
            });
        }

        Schema::dropIfExists('title_translator');
    }
};
