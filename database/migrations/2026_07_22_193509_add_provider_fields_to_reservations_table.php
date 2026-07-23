<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // ID du prestataire propriétaire du matériel concerné
            $table->unsignedBigInteger('provider_id')->nullable()->after('user_id');
            
            // Numéro séquentiel de la réservation (commence à 1 pour chaque prestataire)
            $table->unsignedBigInteger('provider_reservation_id')->nullable()->after('provider_id');

            // Optionnel : Ajout d'une contrainte de clé étrangère vers la table users si elle existe
            $table->foreign('provider_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropColumn(['provider_id', 'provider_reservation_id']);
        });
    }
};