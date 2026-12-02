<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->json('suggested_locations')->nullable()->after('change_notes');
        });

        Schema::table('project_structure_nodes', function (Blueprint $table) {
            $table->string('display_column', 30)->nullable()->after('sort_order');
            $table->unsignedInteger('display_order')->nullable()->after('display_column');
        });
    }

    public function down(): void
    {
        Schema::table('project_structure_nodes', function (Blueprint $table) {
            $table->dropColumn(['display_column', 'display_order']);
        });

        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->dropColumn('suggested_locations');
        });
    }
};
