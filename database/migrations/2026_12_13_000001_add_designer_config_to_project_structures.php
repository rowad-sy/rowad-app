<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->json('design_config')->nullable()->after('suggested_locations');
        });

        Schema::table('project_structure_nodes', function (Blueprint $table) {
            $table->json('visual_config')->nullable()->after('display_order');
        });
    }

    public function down(): void
    {
        Schema::table('project_structure_nodes', function (Blueprint $table) {
            $table->dropColumn('visual_config');
        });

        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->dropColumn('design_config');
        });
    }
};
