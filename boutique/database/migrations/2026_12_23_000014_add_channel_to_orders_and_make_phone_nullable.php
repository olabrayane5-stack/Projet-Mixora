<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ventes au comptoir : même table que les commandes en ligne.
     * - channel : online ou counter ;
     * - phone : facultatif (un client de passage peut ne pas donner son numéro).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->change();
            $table->string('channel', 20)->default('online')->after('reference')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['channel']);
            $table->dropColumn('channel');
            $table->string('phone', 20)->nullable(false)->change();
        });
    }
};
