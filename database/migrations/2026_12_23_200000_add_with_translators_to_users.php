<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Préférence utilisateur "with_translators" : zone Traducteurs présente dans le menu latéral (non par défaut).
 *
 * Équivalent "à la main" (phpMyAdmin, sans artisan) : database/sql/2026_12_users_with_translators.sql
 * Les deux doivent rester strictement identiques.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'with_translators')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('with_translators')->default(false)->after('with_icons');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'with_translators')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('with_translators');
            });
        }
    }
};
