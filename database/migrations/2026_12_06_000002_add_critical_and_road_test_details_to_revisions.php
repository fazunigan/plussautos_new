<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revision_checks', function (Blueprint $table) {
            // Punto crítico de garantía: una falla ahí pesa más que el resto.
            $table->boolean('critical')->default(false)->after('label');
        });

        Schema::table('revisions', function (Blueprint $table) {
            $table->string('road_test_max_gear', 20)->nullable()->after('road_test_max_speed');
            $table->string('road_test_surface', 40)->nullable()->after('road_test_route');
        });
    }

    public function down(): void
    {
        Schema::table('revision_checks', fn (Blueprint $table) => $table->dropColumn('critical'));
        Schema::table('revisions', fn (Blueprint $table) => $table->dropColumn(['road_test_max_gear', 'road_test_surface']));
    }
};
