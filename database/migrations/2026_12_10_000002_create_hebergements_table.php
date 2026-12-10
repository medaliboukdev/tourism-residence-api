<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hebergements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('residence_id')->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->string('type', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('stock');
            $table->unsignedSmallInteger('capacite_maximale');
            $table->timestamps();

            $table->index(['residence_id', 'type']);
        });

        DB::statement('ALTER TABLE hebergements ADD CONSTRAINT hebergements_capacite_maximale_positive CHECK (capacite_maximale > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('hebergements');
    }
};
