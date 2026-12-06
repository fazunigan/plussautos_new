<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();

            // El informe se comparte por un enlace que no se puede adivinar.
            $table->string('token', 40)->unique();
            $table->string('status')->default('en_curso')->index();
            // Paso del asistente donde quedó la toma, para retomarla ahí.
            $table->string('current_step', 30)->nullable();

            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('inspector_name')->nullable();

            // Cliente
            $table->string('client_name')->nullable();
            $table->string('client_rut', 20)->nullable();
            $table->string('client_phone', 30)->nullable();
            $table->string('client_email')->nullable();

            // Vehículo revisado
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('version')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate', 12)->nullable()->index();
            $table->string('vin', 30)->nullable();
            $table->string('color')->nullable();
            $table->unsignedInteger('mileage_km')->nullable();
            $table->string('fuel')->nullable();
            $table->string('transmission')->nullable();
            $table->string('engine')->nullable();
            $table->unsignedTinyInteger('keys_count')->nullable();

            // Visita
            $table->string('location')->nullable();
            $table->dateTime('inspected_at')->nullable();

            // Mediciones
            $table->json('paint')->nullable();
            $table->json('tires')->nullable();
            $table->decimal('battery_voltage', 4, 2)->nullable();
            $table->decimal('charging_voltage', 4, 2)->nullable();
            $table->boolean('obd_scanned')->default(false);
            $table->json('obd_codes')->nullable();
            $table->unsignedSmallInteger('road_test_km')->nullable();
            $table->unsignedSmallInteger('road_test_max_speed')->nullable();
            $table->string('road_test_route')->nullable();

            // Conclusión
            $table->string('verdict')->nullable();
            $table->text('summary')->nullable();
            $table->json('repairs')->nullable();

            $table->boolean('is_sample')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('revision_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained()->cascadeOnDelete();
            $table->string('section');
            $table->string('label');
            $table->string('result')->default('pendiente');
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['revision_id', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revision_checks');
        Schema::dropIfExists('revisions');
    }
};
