<?php

use App\Enums\AuthorGender;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Traducteurs, étape 13 (première partie) : la table "translators" n'est plus utilisée, les traducteurs sont des
 * fiches de la table auteurs reliées par "title_translator".
 *
 * Déjà jouée sur les trois bases par un script SQL équivalent, retiré depuis : sans effet là où la table n'existe plus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('translators');
    }

    /** Recrée la table, vide */
    public function down(): void
    {
        Schema::create('translators', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 128);
            $table->string('first_name', 32)->nullable();
            $table->string('slug', 128)->nullable();
            $table->string('legal_name', 128)->nullable();
            $table->string('alt_names', 512)->nullable();
            $table->string('gender')->default(AuthorGender::INCONNU->value);
            $table->unsignedInteger('author_id')->nullable();
            $table->foreign('author_id')->references('id')->on('authors')->onDelete('restrict');
            $table->text('information')->nullable();
            $table->text('private')->nullable();
            $table->timestamps();
            $table->unsignedSmallInteger('created_by')->nullable();
            $table->unsignedSmallInteger('updated_by')->nullable();
            $table->unsignedSmallInteger('deleted_by')->nullable();
            $table->softDeletes();
        });
    }
};
