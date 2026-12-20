<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->string('editor_type', 20)->default('structured')->after('status');
            $table->json('canvas_data')->nullable()->after('design_config');
        });
    }

    public function down(): void
    {
        Schema::table('project_structure_versions', function (Blueprint $table) {
            $table->dropColumn(['editor_type', 'canvas_data']);
        });
    }
};
