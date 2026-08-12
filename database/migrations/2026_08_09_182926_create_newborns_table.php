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
        Schema::create('newborns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->string('first_name')->nullable();
            $table->enum('sex', ['male', 'female']);
            $table->unsignedInteger('birth_weight_grams')->nullable();
            $table->unsignedTinyInteger('apgar_score_1min')->nullable();
            $table->unsignedTinyInteger('apgar_score_5min')->nullable();
            $table->enum('status', ['alive', 'deceased'])->default('alive');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('newborns');
    }
};
