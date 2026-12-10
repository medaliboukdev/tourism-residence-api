<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residences', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('destination');
            $table->text('description');
            $table->unsignedInteger('indice_popularite');
            $table->decimal('prix', 10, 2);
            $table->decimal('prix_promo', 10, 2)->nullable();
            $table->timestamps();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE residences
                ADD CONSTRAINT residences_prix_non_negatif CHECK (prix >= 0),
                ADD CONSTRAINT residences_prix_promo_non_negatif CHECK (prix_promo >= 0),
                ADD INDEX residences_indice_popularite_id_index (indice_popularite DESC, id ASC)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('residences');
    }
};
