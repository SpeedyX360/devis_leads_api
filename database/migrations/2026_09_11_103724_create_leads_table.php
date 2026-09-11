<?php

use App\Enums\StatutCrm;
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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->dateTime('recu_le', 3)->useCurrent()->index();
            $table->string('provenance', 255)->index();
            $table->string('origine', 16);
            $table->string('nom', 200);
            $table->string('telephone', 40);
            $table->string('email', 254)->index();
            $table->string('societe', 200)->nullable();
            $table->char('siren', 9)->nullable()->index();
            $table->string('activite', 120)->nullable();
            $table->string('code_postal', 10)->nullable();
            // La demande entière, telle que le site l'a reçue.
            $table->json('donnees');
            $table->enum('statut_crm', array_column(StatutCrm::cases(), 'value'))
                ->default(StatutCrm::EnCours->value)
                ->index();
            $table->string('motif_crm', 500)->nullable();
            $table->dateTime('traite_le', 3)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
