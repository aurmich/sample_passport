<?php

declare(strict_types=1);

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
        Schema::table('surveys', function (Blueprint $table): void {
            // Rimuovi foreign key esistente
            $table->dropForeign(['client_id']);

            // Modifica colonna a nullable
            $table->uuid('client_id')->nullable()->change();

            // Ricrea foreign key
            $table->foreign('client_id')
                ->references('id')
                ->on('oauth_clients')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surveys', function (Blueprint $table): void {
            $table->dropForeign(['client_id']);
            $table->uuid('client_id')->nullable(false)->change();
            $table->foreign('client_id')
                ->references('id')
                ->on('oauth_clients')
                ->onDelete('cascade');
        });
    }
};
