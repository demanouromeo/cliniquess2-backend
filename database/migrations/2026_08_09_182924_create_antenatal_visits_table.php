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
        Schema::create('antenatal_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->date('visit_date');
            $table->unsignedSmallInteger('gestational_age_weeks')->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('blood_pressure')->nullable();
            $table->decimal('fundal_height_cm', 4, 1)->nullable();
            $table->enum('fetal_heartbeat', ['present', 'absent', 'not_checked'])->nullable();
            $table->date('next_visit_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('patient_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('antenatal_visits');
    }
};
